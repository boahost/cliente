<?php
/**
 * BancoInterProOAuth - Cliente OAuth2 + mTLS para a API do Banco Inter (Cobrança Bolepix).
 *
 * Autenticação client_credentials com certificado mútuo (mTLS).
 * Documentação: https://developers.inter.co/references/cobranca-bolepix
 *
 * Uso:
 *   $oauth = new BancoInterProOAuth($clientId, $clientSecret, $sandbox, $certPath, $keyPath, $contaCorrente);
 *   $r = $oauth->makeRequest('/cobranca/v3/cobrancas', 'POST', $payload, 'boleto-cobranca.write');
 *   if ($r['success']) { ... } else { echo $r['error']; }
 */

if (!defined("WHMCS") && !defined("BANCOINTERPRO_OAUTH_ALLOW_DIRECT")) {
    die("This file cannot be accessed directly");
}

class BancoInterProOAuth
{
    /** URLs base da API por ambiente */
    const URL_PRODUCAO = 'https://cdpj.partners.bancointer.com.br';
    const URL_SANDBOX  = 'https://cdpj-sandbox.partners.uatinter.co';

    private $clientId;
    private $clientSecret;
    private $sandbox;
    private $certificadoPath;
    private $chavePath;
    private $contaCorrente;

    /** Cache de token em memória (por request) */
    private $tokenCache = null;
    private $tokenExpiry = null;

    public function __construct($clientId, $clientSecret, $sandbox = false, $certificadoPath = null, $chavePath = null, $contaCorrente = null)
    {
        $this->clientId        = trim($clientId);
        $this->clientSecret    = trim($clientSecret);
        $this->sandbox         = (bool) $sandbox;
        $this->certificadoPath = $certificadoPath;
        $this->chavePath       = $chavePath;
        $this->contaCorrente   = $contaCorrente ? preg_replace('/[^0-9]/', '', $contaCorrente) : null;
    }

    /** Retorna a URL base conforme ambiente. */
    public function getBaseUrl()
    {
        return $this->sandbox ? self::URL_SANDBOX : self::URL_PRODUCAO;
    }

    /**
     * Resolve o caminho absoluto do certificado/chave.
     * Aceita caminho absoluto, relativo ao ROOTDIR do WHMCS ou apenas o nome do arquivo.
     */
    private function resolvePath($path)
    {
        if (empty($path)) {
            return null;
        }
        // Caminho absoluto já existente
        if (file_exists($path)) {
            return $path;
        }
        // Relativo ao ROOTDIR do WHMCS
        if (defined('ROOTDIR')) {
            $candidate = rtrim(ROOTDIR, '/') . '/' . ltrim($path, '/');
            if (file_exists($candidate)) {
                return $candidate;
            }
        }
        // Relativo à raiz do módulo (…/modules/gateways/bancointerpro/lib -> raiz WHMCS)
        $whmcsRoot = dirname(dirname(dirname(dirname(__DIR__))));
        $candidate = $whmcsRoot . '/' . ltrim($path, '/');
        if (file_exists($candidate)) {
            return $candidate;
        }
        // Devolve o original (cURL reportará o erro de arquivo inexistente)
        return $path;
    }

    /** Verifica se certificado e chave existem e são legíveis. */
    public function verificarCertificados()
    {
        $cert = $this->resolvePath($this->certificadoPath);
        $key  = $this->resolvePath($this->chavePath);
        return [
            'cert_path'     => $cert,
            'key_path'      => $key,
            'cert_exists'   => $cert && file_exists($cert),
            'key_exists'    => $key && file_exists($key),
            'cert_readable' => $cert && is_readable($cert),
            'key_readable'  => $key && is_readable($key),
        ];
    }

    /** Aplica os certificados mTLS a um handle cURL. */
    private function aplicarCertificados($ch)
    {
        $cert = $this->resolvePath($this->certificadoPath);
        $key  = $this->resolvePath($this->chavePath);
        if ($cert) {
            curl_setopt($ch, CURLOPT_SSLCERT, $cert);
        }
        if ($key) {
            curl_setopt($ch, CURLOPT_SSLKEY, $key);
        }
    }

    /**
     * Obtém (e cacheia) o token OAuth2 para os escopos informados.
     * @return array Token com access_token, ou array com 'error' em caso de falha.
     */
    public function getToken($scope = "boleto-cobranca.read pix.read")
    {
        // Reaproveita token em cache (55 min) se o escopo bater.
        if ($this->tokenCache && $this->tokenExpiry && time() < $this->tokenExpiry
            && isset($this->tokenCache['scope']) && $this->tokenCache['scope'] === $scope) {
            return $this->tokenCache;
        }

        // Cache COMPARTILHADO no banco (evita 429 no endpoint de token em lote):
        // todos os processos/requests reusam o mesmo token enquanto válido.
        $cached = $this->dbTokenGet($scope);
        if ($cached) {
            $this->tokenCache  = $cached;
            $this->tokenExpiry = time() + (50 * 60);
            return $cached;
        }

        $url  = $this->getBaseUrl() . "/oauth/v2/token";
        $data = [
            'client_id'     => $this->clientId,
            'client_secret' => $this->clientSecret,
            'grant_type'    => 'client_credentials',
            'scope'         => $scope,
        ];

        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($data));
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_SSLVERSION, CURL_SSLVERSION_TLSv1_2);
        curl_setopt($ch, CURLOPT_TIMEOUT, 30);
        curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/x-www-form-urlencoded']);
        $this->aplicarCertificados($ch);

        $response  = curl_exec($ch);
        $httpCode  = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $curlError = curl_error($ch);
        $curlErrno = curl_errno($ch);
        curl_close($ch);

        $this->log('getToken', $url, $data, $response, [
            'http_code' => $httpCode, 'curl_errno' => $curlErrno, 'curl_error' => $curlError,
        ]);

        if ($curlErrno !== 0) {
            return ['error' => $this->descreverErroCurl($curlErrno, $curlError), 'errno' => $curlErrno, 'http_code' => $httpCode];
        }

        $result = json_decode($response, true);
        if ($httpCode === 200 && isset($result['access_token'])) {
            $result['scope']    = $scope;
            $this->tokenCache   = $result;
            $this->tokenExpiry  = time() + (55 * 60);
            $this->dbTokenStore($scope, $result);
            return $result;
        }

        $msg = 'Falha ao obter token OAuth (HTTP ' . $httpCode . ')';
        if (isset($result['error_description'])) {
            $msg .= ': ' . $result['error_description'];
        } elseif (isset($result['title'])) {
            $msg .= ': ' . $result['title'];
        }
        return ['error' => $msg, 'http_code' => $httpCode];
    }

    /**
     * Chave de cache do token (por cliente + escopo + ambiente).
     *
     * SHA-256 truncado em 40 hex: cabe na coluna e mantém 160 bits — folga de
     * sobra para uma chave de lookup. Não usamos md5 por higiene: em produto
     * comercial, md5 no código levanta bandeira em auditoria de segurança mesmo
     * quando o uso é inofensivo, e trocar por SHA-256 aqui custa zero.
     */
    private function cacheKey($scope)
    {
        return substr(hash('sha256', $this->clientId . '|' . $scope . '|' . ($this->sandbox ? 's' : 'p')), 0, 40);
    }

    /** Garante a tabela de cache de token. */
    private function ensureCacheTable()
    {
        static $done = false;
        if ($done || !class_exists('\WHMCS\Database\Capsule')) {
            return $done = ($done || class_exists('\WHMCS\Database\Capsule'));
        }
        try {
            $sc = \WHMCS\Database\Capsule::schema();
            if (!$sc->hasTable('mod_bancointerpro_oauth_cache')) {
                $sc->create('mod_bancointerpro_oauth_cache', function ($t) {
                    $t->string('chave', 40)->primary();
                    $t->longText('token');
                    $t->integer('expira_em');
                });
            }
            $done = true;
        } catch (\Throwable $e) {
            // ignora
        }
        return $done;
    }

    /** Lê token válido do cache no banco (ou null). */
    private function dbTokenGet($scope)
    {
        if (!$this->ensureCacheTable()) {
            return null;
        }
        try {
            $row = \WHMCS\Database\Capsule::table('mod_bancointerpro_oauth_cache')
                ->where('chave', $this->cacheKey($scope))
                ->where('expira_em', '>', time() + 30)
                ->first();
            if ($row) {
                $t = json_decode($row->token, true);
                if (isset($t['access_token'])) {
                    return $t;
                }
            }
        } catch (\Throwable $e) {
            // ignora
        }
        return null;
    }

    /** Grava token no cache do banco. */
    private function dbTokenStore($scope, $result)
    {
        if (!$this->ensureCacheTable()) {
            return;
        }
        try {
            $exp = time() + max(60, (int) ($result['expires_in'] ?? 3600) - 60);
            \WHMCS\Database\Capsule::table('mod_bancointerpro_oauth_cache')->updateOrInsert(
                ['chave' => $this->cacheKey($scope)],
                ['token' => json_encode($result), 'expira_em' => $exp]
            );
        } catch (\Throwable $e) {
            // ignora
        }
    }

    /**
     * Requisição autenticada à API do Inter.
     * @return array ['success'=>bool, 'http_code'=>int, 'data'=>mixed, 'error'=>string|null, 'raw_response'=>string]
     */
    public function makeRequest($endpoint, $method = 'GET', $data = [], $scope = "boleto-cobranca.read pix.read", $contaCorrente = null)
    {
        $token = $this->getToken($scope);
        if (!isset($token['access_token'])) {
            $err = isset($token['error']) ? $token['error'] : 'Token OAuth não obtido';
            return ['success' => false, 'http_code' => $token['http_code'] ?? 0, 'data' => null, 'error' => $err, 'raw_response' => null];
        }

        $url     = $this->getBaseUrl() . $endpoint;
        $conta   = $contaCorrente ?: $this->contaCorrente;
        $headers = [
            'Authorization: Bearer ' . $token['access_token'],
            'Content-Type: application/json',
            'Accept: application/json',
        ];
        if ($conta) {
            $headers[] = 'x-conta-corrente: ' . $conta;
        }

        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_SSLVERSION, CURL_SSLVERSION_TLSv1_2);
        curl_setopt($ch, CURLOPT_TIMEOUT, 45);
        $this->aplicarCertificados($ch);

        switch (strtoupper($method)) {
            case 'POST':
                curl_setopt($ch, CURLOPT_POST, true);
                if (!empty($data)) {
                    curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
                }
                break;
            case 'PUT':
                curl_setopt($ch, CURLOPT_CUSTOMREQUEST, 'PUT');
                if (!empty($data)) {
                    curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
                }
                break;
            case 'DELETE':
                curl_setopt($ch, CURLOPT_CUSTOMREQUEST, 'DELETE');
                break;
        }
        curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);

        $response  = curl_exec($ch);
        $httpCode  = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $curlError = curl_error($ch);
        $curlErrno = curl_errno($ch);
        curl_close($ch);

        $this->log('makeRequest ' . strtoupper($method) . ' ' . $endpoint, $url, $data, $response, [
            'http_code' => $httpCode, 'curl_errno' => $curlErrno, 'curl_error' => $curlError,
        ]);

        if ($curlErrno !== 0) {
            return ['success' => false, 'http_code' => $httpCode, 'data' => null, 'error' => $this->descreverErroCurl($curlErrno, $curlError), 'raw_response' => $response];
        }

        $result = json_decode($response, true);
        if ($result === null && $response !== '' && $response !== null) {
            // Resposta binária (ex: PDF) ou texto não-JSON
            $result = ['raw_response' => $response];
        }

        $success  = ($httpCode >= 200 && $httpCode < 300);
        $errorMsg = null;
        if (!$success) {
            if (isset($result['title'])) {
                $errorMsg = $result['title'] . (isset($result['detail']) ? ': ' . $result['detail'] : '');
                if (!empty($result['violacoes']) && is_array($result['violacoes'])) {
                    $viol = array_map(function ($v) {
                        return ($v['propriedade'] ?? '') . ' ' . ($v['razao'] ?? '');
                    }, $result['violacoes']);
                    $errorMsg .= ' [' . implode('; ', $viol) . ']';
                }
            } elseif (isset($result['message'])) {
                $errorMsg = $result['message'];
            } else {
                $errorMsg = 'HTTP ' . $httpCode;
            }
        }

        return [
            'success'      => $success,
            'http_code'    => $httpCode,
            'data'         => $result,
            'error'        => $errorMsg,
            'raw_response' => $response,
        ];
    }

    /** Mensagem amigável para erros de cURL comuns (SSL/conexão). */
    private function descreverErroCurl($errno, $error)
    {
        $ctx = '';
        switch ($errno) {
            case 35: case 51: case 58: case 59: case 60: case 77: case 83:
                $ctx = ' (Problema com o certificado SSL/mTLS - confira os arquivos .crt e .key e o caminho configurado)';
                break;
            case 6: case 7: case 28:
                $ctx = ' (Problema de conexão/timeout - verifique internet/firewall do servidor)';
                break;
        }
        return "cURL #{$errno}: {$error}{$ctx}";
    }

    /** Log via WHMCS (mascara o secret). */
    private function log($action, $url, $request, $response, $extra)
    {
        if (!function_exists('logModuleCall')) {
            return;
        }
        $replace = [$this->clientSecret];
        try {
            logModuleCall('bancointerpro', $action, ['url' => $url, 'request' => $request], $response, $extra, $replace);
        } catch (\Throwable $e) {
            // silencioso
        }
    }
}
