<?php

/**
 * License — cliente de licenciamento do Banco Inter Pro.
 *
 * Orquestra: fingerprint da instalação -> cache criptografado (grace offline)
 * -> chamada assinada à License API -> verificação RSA + nonce -> veredito.
 *
 * PRINCÍPIOS DE PROJETO
 * ---------------------
 * 1) FALHA FECHADA na cripto, ABERTA na rede (dentro do grace).
 *    Assinatura inválida = bloqueia SEMPRE (é sinal de ataque).
 *    Servidor fora do ar = continua liberado enquanto durar o grace (é sinal de
 *    problema NOSSO — seria injusto punir o cliente por isso).
 *
 * 2) NUNCA derrubar o WHMCS do cliente. Licença inválida bloqueia a EMISSÃO de
 *    novas cobranças e avisa o admin — mas não lança exceção fatal nem quebra
 *    página. Cobranças JÁ emitidas continuam sendo conciliadas: o pagador final
 *    não pode ser prejudicado por uma pendência comercial entre nós e o cliente.
 *
 * 3) Mensagem sempre acionável: o admin precisa saber o que fazer, não só que
 *    "falhou".
 *
 * @package BoaHost\BancoInterPro
 */

if (!defined('WHMCS') && !defined('BANCOINTERPRO_LICENSE_ALLOW_DIRECT')) {
    die('This file cannot be accessed directly');
}

require_once __DIR__ . '/Crypto.php';
require_once __DIR__ . '/Integrity.php';

class BancoInterProLicense
{
    /** Versão do produto (usada no gate de versão da licença). */
    const VERSION = '1.0.0';

    /** Endpoint da License API (implementado na Fase 3, no WHMCS da BoaHost). */
    const API_URL = 'https://cliente.boahost.com.br/licenca/verificar.php';

    /** Revalida a cada 12h. */
    const TTL = 43200;

    /** Grace offline: 5 dias sem conseguir falar com a API. */
    const GRACE = 432000;

    /** Timeout curto: licença NUNCA pode travar a página do cliente. */
    const TIMEOUT = 8;
    const CONNECT_TIMEOUT = 5;

    /** Tolerância de relógio na resposta assinada. */
    const CLOCK_SKEW = 300;

    const TABLE = 'mod_bancointerpro_license';

    /** Cache em memória por request (não bate no banco várias vezes). */
    private static $memo = null;

    /**
     * Veredito da licença.
     *
     * @param array|null $settings Configurações do gateway (evita reconsultar).
     * @return array{ok:bool,status:string,message:string,expires:?string,grace:bool}
     */
    public static function check($settings = null)
    {
        if (self::$memo !== null) {
            return self::$memo;
        }
        return self::$memo = self::doCheck($settings);
    }

    /** Atalho booleano. */
    public static function isValid($settings = null)
    {
        $r = self::check($settings);
        return !empty($r['ok']);
    }

    private static function doCheck($settings)
    {
        // 0) Ambiente tem a cripto necessária?
        $problemas = BancoInterProCrypto::selfCheck();
        if ($problemas) {
            return self::veredito(false, 'ambiente', implode(' ', $problemas));
        }

        // 0.1) Integridade dos arquivos.
        // Roda uma vez por request (o resultado de check() é memoizado) e custa
        // ~10 hashes de arquivos pequenos. Adulteração NÃO tem grace: se o
        // código foi mexido, bloqueia na hora — grace existe para falha de rede
        // nossa, não para pacote violado.
        $int = BancoInterProIntegrity::verify();
        if (!$int['ok']) {
            self::audit('integridade_' . $int['status'], $int['message']);
            return self::veredito(false, 'adulterado', $int['message']);
        }

        $s = $settings ?: (function_exists('bancointerpro_settings') ? bancointerpro_settings() : []);
        $licenca = trim((string) ($s['licenseKey'] ?? ''));

        if ($licenca === '') {
            return self::veredito(false, 'nao_configurada',
                'Informe a sua Chave de Licença nas configurações do módulo. '
                . 'Você a recebeu por e-mail na compra e ela também está na sua área do cliente.');
        }

        $fp = self::fingerprint($licenca);

        // 1) Cache válido e fresco? Resolve sem rede.
        $cache = self::readCache($fp);
        if ($cache !== null) {
            $idade = time() - (int) $cache['checked_at'];
            if ($idade < self::TTL) {
                return self::fromPayload($cache['payload'], false);
            }
        }

        // 2) Precisa revalidar na API.
        $nonce = BancoInterProCrypto::randomToken(16);
        $resp  = self::callApi($licenca, $nonce, $fp);

        if ($resp !== null) {
            $payload = self::verifyResponse($resp, $nonce, $licenca);
            if ($payload === null) {
                // Assinatura/nonce inválidos = possível ataque. FALHA FECHADA.
                self::audit('assinatura_invalida', 'Resposta da License API não pôde ser verificada (assinatura ou nonce inválidos).');
                return self::veredito(false, 'resposta_invalida',
                    'Não foi possível validar a licença com segurança (resposta não autenticada). '
                    . 'Se o problema persistir, contate o suporte — pode indicar interferência na conexão.');
            }
            self::writeCache($fp, $payload);
            return self::fromPayload($payload, false);
        }

        // 3) API inacessível. Vale o grace?
        if ($cache !== null) {
            $idade = time() - (int) $cache['checked_at'];
            if ($idade < self::GRACE) {
                $restam = (int) ceil((self::GRACE - $idade) / 86400);
                $r = self::fromPayload($cache['payload'], true);
                if ($r['ok']) {
                    $r['message'] = 'Não conseguimos falar com o servidor de licenças agora; '
                        . 'o módulo segue funcionando normalmente por mais ' . $restam . ' dia(s). '
                        . 'Nenhuma ação necessária — apenas confirme que o servidor tem acesso à internet.';
                }
                return $r;
            }
            self::audit('grace_expirado', 'Grace period esgotado sem revalidação.');
            return self::veredito(false, 'servidor_indisponivel',
                'Não foi possível revalidar a licença nos últimos ' . (int) (self::GRACE / 86400) . ' dias. '
                . 'Verifique se o servidor consegue acessar ' . parse_url(self::API_URL, PHP_URL_HOST) . ' (porta 443) e tente novamente.');
        }

        // Sem cache e sem rede: nunca validou nesta instalação.
        return self::veredito(false, 'servidor_indisponivel',
            'Não foi possível contatar o servidor de licenças para a primeira ativação. '
            . 'Confirme que o servidor tem acesso a ' . parse_url(self::API_URL, PHP_URL_HOST) . ' (HTTPS) e salve novamente.');
    }

    /**
     * Traduz o payload assinado em veredito + mensagem acionável.
     * Aqui vive o mapa de estados da licença.
     */
    private static function fromPayload(array $p, $grace)
    {
        $status = (string) ($p['status'] ?? 'invalida');
        $exp    = isset($p['expires']) ? (string) $p['expires'] : null;

        $mapa = [
            'active' => null, // ok
            'invalida' => 'Chave de licença não encontrada. Confira se copiou a chave completa, sem espaços.',
            'expired' => 'Sua licença expirou' . ($exp ? ' em ' . self::dataBr($exp) : '')
                . '. Renove na sua área do cliente para voltar a emitir boletos.',
            'suspended' => 'Sua licença está suspensa (normalmente por fatura em aberto). '
                . 'Regularize o pagamento na área do cliente e a liberação é automática.',
            'cancelled' => 'Sua licença foi cancelada. Fale com o suporte se acredita que isso é um engano.',
            'domain_mismatch' => 'Esta licença está registrada para outro domínio. '
                . 'Cada licença vale para 1 domínio — solicite a alteração do domínio na área do cliente.',
            'version_denied' => 'Esta versão do módulo (' . self::VERSION . ') não é permitida para a sua licença. '
                . 'Atualize o módulo ou renove seu período de atualizações.',
        ];

        if ($status === 'active') {
            $v = self::veredito(true, 'ok', '', $exp, $grace);
            // Aviso de atualização: 'latest' vem DENTRO do payload assinado, então
            // ninguém consegue induzir um "update disponível" falso para empurrar
            // um pacote adulterado.
            $latest = (string) ($p['latest'] ?? '');
            if ($latest !== '' && version_compare($latest, self::VERSION, '>')) {
                $v['update'] = $latest;
            }
            return $v;
        }

        $msg = $mapa[$status] ?? 'Licença inválida (' . htmlspecialchars($status) . '). Contate o suporte.';
        self::audit($status, $msg);
        return self::veredito(false, $status, $msg, $exp, $grace);
    }

    private static function veredito($ok, $status, $message, $expires = null, $grace = false)
    {
        return [
            'ok'      => (bool) $ok,
            'status'  => $status,
            'message' => $message,
            'expires' => $expires,
            'grace'   => (bool) $grace,
        ];
    }

    /**
     * Chama a License API. Devolve o array bruto da resposta ou null se a rede
     * falhou (o que é diferente de "licença inválida").
     */
    private static function callApi($licenca, $nonce, $fp)
    {
        $corpo = json_encode([
            'license'     => $licenca,
            'domain'      => self::domain(),
            'fingerprint' => $fp,
            'version'     => self::VERSION,
            'nonce'       => $nonce,
            'ts'          => time(),
            'php'         => PHP_VERSION,
        ], JSON_UNESCAPED_SLASHES);

        // HMAC com a própria chave de licença: prova que quem chama a conhece
        // (impede varredura cega da API) e protege a integridade do corpo.
        $assinatura = BancoInterProCrypto::hmac($corpo, $licenca);

        // 2 tentativas: falha de rede pontual não pode bloquear ninguém.
        for ($i = 0; $i < 2; $i++) {
            $ch = curl_init();
            curl_setopt_array($ch, [
                CURLOPT_URL            => self::API_URL,
                CURLOPT_POST           => true,
                CURLOPT_POSTFIELDS     => $corpo,
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_TIMEOUT        => self::TIMEOUT,
                CURLOPT_CONNECTTIMEOUT => self::CONNECT_TIMEOUT,
                // HTTPS obrigatório e verificado: sem isso, um DNS hostil forja "ok".
                CURLOPT_SSL_VERIFYPEER => true,
                CURLOPT_SSL_VERIFYHOST => 2,
                CURLOPT_HTTPHEADER     => [
                    'Content-Type: application/json',
                    'X-Signature: ' . $assinatura,
                    'X-Product: bancointerpro',
                    'X-Version: ' . self::VERSION,
                ],
            ]);
            $raw  = curl_exec($ch);
            $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
            curl_close($ch);

            if ($raw !== false && $code === 200) {
                $j = json_decode($raw, true);
                if (is_array($j) && isset($j['payload'], $j['signature'])) {
                    return $j;
                }
            }
            if ($i === 0) {
                usleep(300000);
            }
        }
        return null;
    }

    /**
     * Verifica a resposta: assinatura RSA, nonce (anti-replay), domínio e
     * frescor. Devolve o payload decodificado ou null se qualquer coisa falhar.
     */
    private static function verifyResponse(array $resp, $nonceEsperado, $licenca)
    {
        $payloadB64 = (string) $resp['payload'];
        $assinatura = (string) $resp['signature'];

        // A assinatura cobre exatamente os bytes recebidos em base64.
        if (!BancoInterProCrypto::verifySignature($payloadB64, $assinatura)) {
            return null;
        }
        $json = base64_decode($payloadB64, true);
        if ($json === false) {
            return null;
        }
        $p = json_decode($json, true);
        if (!is_array($p)) {
            return null;
        }

        // Anti-replay: o nonce assinado tem que ser o que ACABAMOS de sortear.
        if (!isset($p['nonce']) || !BancoInterProCrypto::equals($nonceEsperado, (string) $p['nonce'])) {
            return null;
        }
        // Frescor: impede reaproveitar uma resposta antiga capturada.
        if (!isset($p['issued_at']) || abs(time() - (int) $p['issued_at']) > self::CLOCK_SKEW) {
            return null;
        }
        // A resposta é para ESTA licença e ESTE domínio?
        if (!isset($p['license']) || !BancoInterProCrypto::equals($licenca, (string) $p['license'])) {
            return null;
        }
        if (isset($p['domain']) && $p['domain'] !== ''
            && !BancoInterProCrypto::equals(BancoInterProCrypto::normalizeDomain($p['domain']), self::domain())) {
            return null;
        }
        return $p;
    }

    /* ------------------------- Identidade / cache ------------------------- */

    /** Domínio normalizado desta instalação. */
    private static function domain()
    {
        $url = $GLOBALS['CONFIG']['SystemURL'] ?? ($_SERVER['HTTP_HOST'] ?? '');
        return BancoInterProCrypto::normalizeDomain($url);
    }

    /** Fingerprint desta instalação (amarra o cache a ela). */
    private static function fingerprint($licenca)
    {
        return BancoInterProCrypto::fingerprint([
            'installId'  => self::installId(),
            'domain'     => self::domain(),
            'path'       => defined('ROOTDIR') ? ROOTDIR : __DIR__,
            'licenseKey' => $licenca,
        ]);
    }

    /**
     * ID aleatório desta instalação, criado no 1º uso e persistido.
     * É o que impede que duas instalações no mesmo domínio compartilhem cache.
     */
    private static function installId()
    {
        self::ensureTable();
        try {
            $v = \WHMCS\Database\Capsule::table(self::TABLE)->where('k', 'install_id')->value('v');
            if ($v) {
                return (string) $v;
            }
            $novo = BancoInterProCrypto::randomToken(16);
            \WHMCS\Database\Capsule::table(self::TABLE)->insert(['k' => 'install_id', 'v' => $novo, 'updated_at' => time()]);
            return $novo;
        } catch (\Throwable $e) {
            // Sem banco: degrada para um id derivado do caminho (estável o bastante).
            return hash('sha256', 'fallback|' . (defined('ROOTDIR') ? ROOTDIR : __DIR__));
        }
    }

    /** Lê e decifra o cache. Null se ausente, corrompido ou de outra instalação. */
    private static function readCache($fp)
    {
        self::ensureTable();
        try {
            $blob = \WHMCS\Database\Capsule::table(self::TABLE)->where('k', 'cache')->value('v');
            if (!$blob) {
                return null;
            }
            $key  = BancoInterProCrypto::deriveKey($fp, BancoInterProCrypto::KDF_INFO_CACHE);
            $json = BancoInterProCrypto::decrypt($blob, $key);
            if ($json === null) {
                return null; // adulterado, ou cache de outra instalação/domínio
            }
            $d = json_decode($json, true);
            if (!is_array($d) || !isset($d['payload'], $d['checked_at'])) {
                return null;
            }
            return $d;
        } catch (\Throwable $e) {
            return null;
        }
    }

    /** Cifra e grava o cache (atado ao fingerprint). */
    private static function writeCache($fp, array $payload)
    {
        self::ensureTable();
        try {
            $key  = BancoInterProCrypto::deriveKey($fp, BancoInterProCrypto::KDF_INFO_CACHE);
            $blob = BancoInterProCrypto::encrypt(json_encode(['payload' => $payload, 'checked_at' => time()]), $key);
            if ($blob === null) {
                return;
            }
            \WHMCS\Database\Capsule::table(self::TABLE)->updateOrInsert(
                ['k' => 'cache'],
                ['v' => $blob, 'updated_at' => time()]
            );
        } catch (\Throwable $e) {
            // Sem cache o módulo só fica mais "conversador" com a API; não é fatal.
        }
    }

    private static function ensureTable()
    {
        static $feito = false;
        if ($feito) {
            return;
        }
        try {
            $sc = \WHMCS\Database\Capsule::schema();
            if (!$sc->hasTable(self::TABLE)) {
                $sc->create(self::TABLE, function ($t) {
                    $t->string('k', 40)->primary();
                    $t->longText('v');
                    $t->integer('updated_at');
                });
            }
            $feito = true;
        } catch (\Throwable $e) {
            // ignora: os métodos chamadores já degradam sozinhos
        }
    }

    /** Log de auditoria/segurança (fica no Activity Log do WHMCS). */
    private static function audit($evento, $detalhe)
    {
        if (function_exists('logActivity')) {
            try {
                logActivity('Banco Inter Pro - licença [' . $evento . ']: ' . $detalhe);
            } catch (\Throwable $e) {
                // silencioso
            }
        }
    }

    private static function dataBr($iso)
    {
        $ts = strtotime((string) $iso);
        return $ts ? date('d/m/Y', $ts) : (string) $iso;
    }
}
