<?php

/**
 * License API — endpoint de validação do Banco Inter Pro.
 *
 * Roda no WHMCS da BoaHost, exposto em https://cliente.boahost.com.br/licenca/verificar.php
 * NÃO faz parte do pacote entregue ao cliente.
 *
 * Contrato (tem que casar com plugin/.../lib/License.php):
 *   Requisição : POST JSON {license, domain, fingerprint, version, nonce, ts, php}
 *                Header X-Signature = HMAC-SHA256(corpo, chave_da_licenca)
 *   Resposta   : 200 JSON {payload: base64(json), signature: base64(RSA-SHA256 do base64)}
 *
 * O payload assinado devolve: {status, license, domain, expires, nonce, issued_at}
 *
 * REGRA DE OURO: toda resposta de veredito é ASSINADA — inclusive as negativas.
 * Se respondêssemos erro "cru" para licença inválida, um proxy hostil poderia
 * transformar um "invalida" em "active". Só erro de PROTOCOLO (corpo malformado)
 * sai sem assinatura, e o cliente trata isso como "rede falhou" (entra no grace).
 */

declare(strict_types=1);

// ---------------------------------------------------------------------------
// Bootstrap do WHMCS (dá acesso ao Capsule e à config).
// ---------------------------------------------------------------------------
require_once __DIR__ . '/../../init.php';
require_once __DIR__ . '/config.php';           // define BANCOINTERPRO_PRIVATE_KEY_PATH
require_once __DIR__ . '/lib/LicenseStore.php';
require_once __DIR__ . '/../download/gerar_link.php';

use BoaHost\BancoInterPro\Server\LicenseStore;

header('Content-Type: application/json; charset=utf-8');
header('X-Content-Type-Options: nosniff');
header('Cache-Control: no-store');

/** Erro de PROTOCOLO (não é veredito). Cliente trata como rede -> grace. */
function protocolo_erro(int $http, string $msg): void
{
    http_response_code($http);
    echo json_encode(['error' => $msg]);
    exit;
}

/** Normaliza domínio igual ao cliente (senão a comparação nunca bate). */
function norm_dominio($d): string
{
    $d = strtolower(trim((string) $d));
    $d = preg_replace('#^https?://#', '', $d);
    $d = preg_replace('#[/?].*$#', '', $d);
    $d = preg_replace('#:\d+$#', '', $d);
    $d = preg_replace('#^www\.#', '', $d);
    return trim($d, '.');
}

/** IP real do requisitante (respeita proxy só se confiável). */
function ip_cliente(): string
{
    return (string) ($_SERVER['REMOTE_ADDR'] ?? '0.0.0.0');
}

// ---------------------------------------------------------------------------
// 1) Requisição
// ---------------------------------------------------------------------------
if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    protocolo_erro(405, 'Method not allowed');
}
$corpo = file_get_contents('php://input');
if ($corpo === false || strlen($corpo) === 0 || strlen($corpo) > 8192) {
    protocolo_erro(400, 'Corpo inválido');
}
$req = json_decode($corpo, true);
if (!is_array($req) || empty($req['license']) || empty($req['nonce'])) {
    protocolo_erro(400, 'JSON inválido');
}

$chave   = trim((string) $req['license']);
$dominio = norm_dominio($req['domain'] ?? '');
$nonce   = (string) $req['nonce'];
$versao  = (string) ($req['version'] ?? '');
$fp      = (string) ($req['fingerprint'] ?? '');

// ---------------------------------------------------------------------------
// 2) Rate limit simples por IP (anti-abuso/enumeração).
//    Keyspace da chave é 32^16 — enumerar é inviável — mas limitar é barato.
// ---------------------------------------------------------------------------
try {
    $janela = 60;
    $limite = 60;
    $ip = ip_cliente();
    $tbl = 'mod_bancointerpro_ratelimit';
    $sc = WHMCS\Database\Capsule::schema();
    if (!$sc->hasTable($tbl)) {
        $sc->create($tbl, function ($t) {
            $t->string('ip', 45)->primary();
            $t->integer('janela');
            $t->integer('hits');
        });
    }
    $agora = time();
    $row = WHMCS\Database\Capsule::table($tbl)->where('ip', $ip)->first();
    if ($row && ($agora - (int) $row->janela) < $janela) {
        if ((int) $row->hits >= $limite) {
            protocolo_erro(429, 'Too many requests');
        }
        WHMCS\Database\Capsule::table($tbl)->where('ip', $ip)->increment('hits');
    } else {
        WHMCS\Database\Capsule::table($tbl)->updateOrInsert(['ip' => $ip], ['janela' => $agora, 'hits' => 1]);
    }
} catch (\Throwable $e) {
    // Rate limit é defesa em profundidade; se falhar, não bloqueia a validação.
}

// ---------------------------------------------------------------------------
// 3) Veredito
// ---------------------------------------------------------------------------
try {
    $r = LicenseStore::resolve($chave, $dominio, $versao, $fp);
} catch (\Throwable $e) {
    // Falha NOSSA (banco fora, etc.): não é veredito. Cliente entra em grace.
    protocolo_erro(500, 'Erro interno');
}
$lic = $r['license'];

// 4) HMAC: só dá para verificar se a licença existe (o segredo é a própria
//    chave). Licença inexistente pula a verificação e recebe "invalida"
//    assinada — resposta autenticada é sempre melhor que erro cru.
if ($lic !== null) {
    $enviada  = (string) ($_SERVER['HTTP_X_SIGNATURE'] ?? '');
    $esperada = hash_hmac('sha256', $corpo, $chave);
    if (!hash_equals($esperada, $enviada)) {
        // Conhece a chave mas o corpo não confere: adulteração em trânsito.
        protocolo_erro(401, 'Assinatura da requisição inválida');
    }
    LicenseStore::recordCheck($lic->id, ip_cliente(), $versao, $fp);
}

// ---------------------------------------------------------------------------
// 5) Payload assinado
// ---------------------------------------------------------------------------
$payload = [
    'status'    => $r['status'],
    'license'   => $chave,
    'domain'    => $dominio,
    'expires'   => $r['expires'],
    'nonce'     => $nonce,        // ecoado: é o anti-replay do cliente
    'issued_at' => time(),
    'product'   => 'bancointerpro',
    // Última versão publicada. Viaja DENTRO do payload assinado: o updater do
    // cliente não precisa de outro endpoint nem confia em resposta não
    // autenticada (senão daria para induzir um "update" falso).
    'latest'    => bancointerpro_ultima_versao(),
];
$payloadB64 = base64_encode(json_encode($payload, JSON_UNESCAPED_SLASHES));

$pem = @file_get_contents(BANCOINTERPRO_PRIVATE_KEY_PATH);
if ($pem === false) {
    protocolo_erro(500, 'Chave de assinatura indisponível');
}
$priv = @openssl_pkey_get_private($pem);
if ($priv === false) {
    protocolo_erro(500, 'Chave de assinatura inválida');
}
$assinatura = '';
if (!openssl_sign($payloadB64, $assinatura, $priv, OPENSSL_ALGO_SHA256)) {
    protocolo_erro(500, 'Falha ao assinar');
}

echo json_encode([
    'payload'   => $payloadB64,
    'signature' => base64_encode($assinatura),
], JSON_UNESCAPED_SLASHES);
