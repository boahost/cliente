<?php

/**
 * Download seguro do pacote — lado VENDEDOR.
 *
 * Exposto em https://cliente.boahost.com.br/download/baixar.php
 * NÃO vai no pacote do cliente.
 *
 * REGRAS
 * ------
 * 1) O ZIP NUNCA fica sob o webroot. Só este script o lê e faz stream.
 * 2) O acesso exige um link ASSINADO (HMAC), de curta duração e atado ao IP.
 * 3) A licença precisa estar ATIVA no momento do download (não basta ter
 *    comprado um dia).
 * 4) Todo download é registrado: quem, quando, de onde, qual versão.
 *
 * Por que HMAC e não a chave RSA aqui? O link é gerado e verificado pelo MESMO
 * servidor — é simetria pura. RSA só faz sentido quando o verificador é outra
 * parte (o plugin). Usar HMAC aqui é mais simples, mais rápido e não expõe a
 * chave de licenciamento a mais um caminho de código.
 */

declare(strict_types=1);

require_once __DIR__ . '/../../init.php';
require_once __DIR__ . '/../licenca/config.php';
require_once __DIR__ . '/../licenca/lib/LicenseStore.php';

use WHMCS\Database\Capsule;
use BoaHost\BancoInterPro\Server\LicenseStore;

function nega(int $http, string $msg): void
{
    http_response_code($http);
    header('Content-Type: text/plain; charset=utf-8');
    echo $msg;
    exit;
}

// ---------------------------------------------------------------------------
// 1) Link assinado
// ---------------------------------------------------------------------------
$licenca = (string) ($_GET['l'] ?? '');
$versao  = (string) ($_GET['v'] ?? '');
$expira  = (int) ($_GET['e'] ?? 0);
$assin   = (string) ($_GET['s'] ?? '');
$ip      = (string) ($_SERVER['REMOTE_ADDR'] ?? '');

if ($licenca === '' || $versao === '' || $expira === 0 || $assin === '') {
    nega(400, 'Link inválido.');
}
if (time() > $expira) {
    nega(410, 'Este link de download expirou. Volte à área do cliente e gere um novo.');
}

// A assinatura amarra o link ao IP: copiar a URL para outra máquina não funciona
// (é o anti-hotlink — e também impede o link vazar num fórum e virar mirror).
$base = $licenca . '|' . $versao . '|' . $expira . '|' . $ip;
$esperada = hash_hmac('sha256', $base, BANCOINTERPRO_DOWNLOAD_SECRET);
if (!hash_equals($esperada, $assin)) {
    nega(403, 'Link inválido para este dispositivo. Gere um novo na área do cliente.');
}

// ---------------------------------------------------------------------------
// 2) Licença precisa estar ATIVA agora
// ---------------------------------------------------------------------------
try {
    $r = LicenseStore::resolve($licenca, '', $versao, '');
} catch (\Throwable $e) {
    nega(500, 'Erro ao validar a licença. Tente novamente em instantes.');
}
if ($r['status'] !== LicenseStore::ST_ACTIVE) {
    nega(403, 'Sua licença não está ativa (' . $r['status'] . '). Regularize na área do cliente para baixar.');
}

// ---------------------------------------------------------------------------
// 3) Arquivo (fora do webroot) — nome nunca vem do usuário
// ---------------------------------------------------------------------------
if (!preg_match('/^\d+\.\d+\.\d+$/', $versao)) {
    nega(400, 'Versão inválida.');
}
$arquivo = rtrim(BANCOINTERPRO_RELEASES_DIR, '/') . '/banco-inter-pro-' . $versao . '.zip';
if (!is_readable($arquivo)) {
    nega(404, 'Versão indisponível.');
}

// ---------------------------------------------------------------------------
// 4) Auditoria
// ---------------------------------------------------------------------------
try {
    $tbl = 'mod_bancointerpro_downloads';
    $sc = Capsule::schema();
    if (!$sc->hasTable($tbl)) {
        $sc->create($tbl, function ($t) {
            $t->increments('id');
            $t->string('license_key', 64)->index();
            $t->string('versao', 20);
            $t->string('ip', 45);
            $t->string('user_agent', 255)->nullable();
            $t->dateTime('baixado_em');
        });
    }
    Capsule::table($tbl)->insert([
        'license_key' => $licenca,
        'versao'      => $versao,
        'ip'          => $ip,
        'user_agent'  => substr((string) ($_SERVER['HTTP_USER_AGENT'] ?? ''), 0, 255),
        'baixado_em'  => date('Y-m-d H:i:s'),
    ]);
} catch (\Throwable $e) {
    // auditoria não pode impedir um cliente legítimo de baixar
}

// ---------------------------------------------------------------------------
// 5) Stream
// ---------------------------------------------------------------------------
while (ob_get_level()) {
    ob_end_clean();
}
header('Content-Type: application/zip');
header('Content-Disposition: attachment; filename="banco-inter-pro-' . $versao . '.zip"');
header('Content-Length: ' . filesize($arquivo));
header('X-Content-Type-Options: nosniff');
header('Cache-Control: private, no-store');
readfile($arquivo);
