<?php
/**
 * Classe para autenticação OAuth do Banco Inter
 */

// Permitir acesso direto apenas se WHMCS não estiver definido mas estamos em contexto de teste
if (!defined("WHMCS") && !defined("INTER_OAUTH_ALLOW_DIRECT")) {
    // Se não estiver definido e não for um teste direto, bloquear
    if (basename($_SERVER['PHP_SELF']) !== 'test-inter-oauth.php') {
        die("This file cannot be accessed directly");
    }
}

class InterOAuth {
    
    private $clientId;
    private $clientSecret;
    private $sandbox;
    private $certificadoPath;
    private $chavePath;
    private $tokenCache = null;
    private $tokenExpiry = null;
    
    public function __construct($clientId, $clientSecret, $sandbox = true, $certificadoPath = null, $chavePath = null) {
        $this->clientId = $clientId;
        $this->clientSecret = $clientSecret;
        $this->sandbox = $sandbox;
        $this->certificadoPath = $certificadoPath;
        $this->chavePath = $chavePath;
    }
    
    /**
     * Obtém a URL base da API conforme ambiente (sandbox ou produção)
     */
    private function getBaseUrl() {
        if ($this->sandbox) {
            return "https://cdpj-sandbox.partners.uatinter.co";
        }
        return "https://cdpj.partners.bancointer.com.br";
    }
    
    /**
     * Obtém o token OAuth
     * @param string $scope Escopos necessários (ex: "extrato.read boleto-cobranca.read pix.read")
     * @return array|false Retorna array com token ou false em caso de erro
     */
    public function getToken($scope = "extrato.read boleto-cobranca.read pix.read") {
        // Verifica se há token em cache válido
        if ($this->tokenCache && $this->tokenExpiry && time() < $this->tokenExpiry) {
            return [
                'access_token' => $this->tokenCache,
                'token_type' => 'Bearer',
                'expires_in' => $this->tokenExpiry - time(),
                'scope' => $scope
            ];
        }
        
        $url = $this->getBaseUrl() . "/oauth/v2/token";
        
        $data = [
            'client_id' => $this->clientId,
            'client_secret' => $this->clientSecret,
            'grant_type' => 'client_credentials',
            'scope' => $scope
        ];
        
        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_POST, 1);
        curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($data));
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        
        // Usar APENAS o nome do arquivo relativo ao ROOTDIR
        if ($this->certificadoPath && $this->chavePath) {
            // Se começar com ROOTDIR, remover e usar caminho relativo
            $certPath = $this->certificadoPath;
            $keyPath = $this->chavePath;
            
            if (defined('ROOTDIR')) {
                $certPath = str_replace(ROOTDIR . '/', '', $certPath);
                $keyPath = str_replace(ROOTDIR . '/', '', $keyPath);
            }
            
            // Se ainda tem barra, usar apenas nome do arquivo
            if (strpos($certPath, '/') !== false) {
                $certPath = basename($certPath);
                $keyPath = basename($keyPath);
            }
            
            curl_setopt($ch, CURLOPT_SSLCERT, $certPath);
            curl_setopt($ch, CURLOPT_SSLKEY, $keyPath);
        }
        
        curl_setopt($ch, CURLOPT_HTTPHEADER, [
            'Content-Type: application/x-www-form-urlencoded'
        ]);
        
        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $curlError = curl_error($ch);
        $curlErrno = curl_errno($ch);
        curl_close($ch);
        
        // Log detalhado SEMPRE
        if (function_exists('logModuleCall')) {
            logModuleCall('inter', 'getToken_debug', $url, [
                'data' => $data,
                'curl_error' => $curlError,
                'curl_errno' => $curlErrno,
                'http_code' => $httpCode,
                'response_length' => strlen($response ?? ''),
                'response_preview' => substr($response ?? '', 0, 200),
                'ssl_cert' => $this->certificadoPath,
                'ssl_key' => $this->chavePath
            ], $response, ['http_code' => $httpCode, 'has_error' => !empty($curlError)]);
        }
        
        if ($curlError || $curlErrno !== 0) {
            $errorMsg = "cURL Error #{$curlErrno}: {$curlError}";
            
            if (function_exists('logModuleCall')) {
                logModuleCall('inter', 'getToken_error', $url, $data, $errorMsg, ['http_code' => $httpCode, 'errno' => $curlErrno]);
            } else {
                error_log("Inter OAuth Error: " . $errorMsg);
            }
            
            return [
                'error' => $errorMsg,
                'errno' => $curlErrno,
                'http_code' => $httpCode
            ];
        }
        
        if ($httpCode !== 200) {
            if (function_exists('logModuleCall')) {
                logModuleCall('inter', 'getToken', $url, $data, $response, ['http_code' => $httpCode]);
            } else {
                error_log("Inter OAuth Error - HTTP $httpCode: " . substr($response, 0, 200));
            }
            return false;
        }
        
        $result = json_decode($response, true);
        
        if (isset($result['access_token'])) {
            // Cache do token (válido por 1 hora, mas vamos usar 55 minutos para segurança)
            $this->tokenCache = $result['access_token'];
            $this->tokenExpiry = time() + (55 * 60); // 55 minutos
            
            return $result;
        }
        
        if (function_exists('logModuleCall')) {
            logModuleCall('inter', 'getToken', $url, $data, $response, ['http_code' => $httpCode]);
        } else {
            error_log("Inter OAuth Error - Token não obtido: " . substr($response, 0, 200));
        }
        return false;
    }
    
    /**
     * Faz uma requisição autenticada à API do Inter
     * @param string $endpoint Endpoint da API (sem a URL base)
     * @param string $method Método HTTP (GET, POST, PUT, DELETE)
     * @param array $data Dados para enviar no body (para POST/PUT)
     * @param string $scope Escopos necessários para o token
     * @param string $contaCorrente Conta corrente para o header x-conta-corrente
     * @return array|false
     */
    public function makeRequest($endpoint, $method = 'GET', $data = [], $scope = "extrato.read boleto-cobranca.read pix.read", $contaCorrente = null) {
        $token = $this->getToken($scope);
        
        if (!$token || !isset($token['access_token'])) {
            // Se getToken retornou array com erro
            if (is_array($token) && isset($token['error'])) {
                return [
                    'success' => false,
                    'http_code' => $token['http_code'] ?? 0,
                    'error' => 'Falha na autenticação OAuth: ' . $token['error'],
                    'message' => 'Falha na autenticação OAuth: ' . $token['error'],
                    'data' => $token,
                    'raw_response' => null
                ];
            }
            
            // Retornar mais informações sobre o erro do token
            return [
                'success' => false,
                'http_code' => 0,
                'error' => 'Token OAuth não obtido',
                'message' => 'Token OAuth não obtido - verifique credenciais e certificados',
                'data' => [
                    'token_response' => $token,
                    'scope_used' => $scope
                ],
                'raw_response' => null
            ];
        }
        
        $url = $this->getBaseUrl() . $endpoint;
        
        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        
        // Usar APENAS o nome do arquivo relativo ao ROOTDIR
        if ($this->certificadoPath && $this->chavePath) {
            $certPath = $this->certificadoPath;
            $keyPath = $this->chavePath;
            
            if (defined('ROOTDIR')) {
                $certPath = str_replace(ROOTDIR . '/', '', $certPath);
                $keyPath = str_replace(ROOTDIR . '/', '', $keyPath);
            }
            
            if (strpos($certPath, '/') !== false) {
                $certPath = basename($certPath);
                $keyPath = basename($keyPath);
            }
            
            curl_setopt($ch, CURLOPT_SSLCERT, $certPath);
            curl_setopt($ch, CURLOPT_SSLKEY, $keyPath);
        }
        
        // Usar TLS 1.2 como no exemplo do Inter
        if (strtoupper($method) === 'POST') {
            curl_setopt($ch, CURLOPT_SSLVERSION, CURL_SSLVERSION_TLSv1_2);
        }
        
        $headers = [
            'Authorization: Bearer ' . $token['access_token'],
            'Content-Type: application/json'
        ];
        
        // Adicionar header x-conta-corrente se fornecido
        if ($contaCorrente) {
            $headers[] = 'x-conta-corrente: ' . $contaCorrente;
        }
        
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
            default:
                // GET
                break;
        }
        
        curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
        
        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $curlError = curl_error($ch);
        $curlErrno = curl_errno($ch);
        
        // Informações detalhadas do cURL para debug
        $curlInfo = curl_getinfo($ch);
        curl_close($ch);
        
        if ($curlError || $curlErrno !== 0) {
            $errorDetails = "cURL Error #{$curlErrno}: {$curlError}";
            
            // Adicionar contexto específico baseado no código de erro
            $errorContext = '';
            switch ($curlErrno) {
                case 35: // SSL connect error
                case 51: // Peer certificate cannot be authenticated
                case 58: // Problem with the local SSL certificate
                case 59: // Couldn't set certificate
                case 60: // SSL certificate problem
                case 77: // Problem with reading the SSL CA cert
                    $errorContext = " (Problema com certificado SSL - verifique os arquivos .crt e .key)";
                    break;
                case 6:  // Couldn't resolve host
                case 7:  // Failed to connect
                    $errorContext = " (Problema de conexão - verifique internet/firewall)";
                    break;
            }
            
            $fullError = $errorDetails . $errorContext;
            
            if (function_exists('logModuleCall')) {
                logModuleCall('inter', 'makeRequest_curl_error', $url, [
                    'method' => $method,
                    'data' => $data,
                    'errno' => $curlErrno,
                    'error' => $curlError,
                    'ssl_cert' => $this->certificadoPath,
                    'ssl_key' => $this->chavePath,
                    'ssl_cert_exists' => file_exists($this->certificadoPath ?? ''),
                    'ssl_key_exists' => file_exists($this->chavePath ?? '')
                ], $fullError, [
                    'http_code' => $httpCode,
                    'curl_info' => $curlInfo
                ]);
            } else {
                error_log("Inter OAuth Request Error: " . $fullError);
            }
            
            // Retornar array estruturado com detalhes do erro
            return [
                'success' => false,
                'http_code' => $httpCode,
                'error' => $fullError,
                'message' => $fullError,
                'curl_errno' => $curlErrno,
                'data' => null,
                'raw_response' => null
            ];
        }
        
        $result = json_decode($response, true);
        
        // Se não conseguiu decodificar JSON, retornar a resposta bruta
        if ($result === null && !empty($response)) {
            $result = ['raw_response' => $response];
        }
        
        if (function_exists('logModuleCall')) {
            logModuleCall('inter', 'makeRequest', $url, $data, $response, ['http_code' => $httpCode, 'method' => $method]);
        }
        
        // Extrair mensagem de erro se houver
        $errorMessage = null;
        if ($httpCode < 200 || $httpCode >= 300) {
            if (isset($result['title'])) {
                $errorMessage = $result['title'];
                if (isset($result['detail'])) {
                    $errorMessage .= ': ' . $result['detail'];
                }
            } elseif (isset($result['message'])) {
                $errorMessage = $result['message'];
            } elseif (isset($result['error'])) {
                $errorMessage = $result['error'];
            } else {
                $errorMessage = 'HTTP ' . $httpCode;
            }
        }
        
        return [
            'success' => $httpCode >= 200 && $httpCode < 300,
            'http_code' => $httpCode,
            'data' => $result,
            'error' => $errorMessage,
            'message' => $errorMessage,
            'raw_response' => $response // Manter resposta bruta para debug
        ];
    }
}

