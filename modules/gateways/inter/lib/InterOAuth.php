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
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($data));
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, true);
        curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, 2);
        
        // Se certificados foram fornecidos, usar autenticação mútua
        if ($this->certificadoPath && $this->chavePath && file_exists($this->certificadoPath) && file_exists($this->chavePath)) {
            curl_setopt($ch, CURLOPT_SSLCERT, $this->certificadoPath);
            curl_setopt($ch, CURLOPT_SSLKEY, $this->chavePath);
        }
        
        curl_setopt($ch, CURLOPT_HTTPHEADER, [
            'Content-Type: application/x-www-form-urlencoded'
        ]);
        
        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $error = curl_error($ch);
        curl_close($ch);
        
        // Log detalhado SEMPRE
        if (function_exists('logModuleCall')) {
            logModuleCall('inter', 'getToken_debug', $url, [
                'data' => $data,
                'curl_error' => $error,
                'http_code' => $httpCode,
                'response_length' => strlen($response),
                'response_preview' => substr($response, 0, 200)
            ], $response, ['http_code' => $httpCode, 'has_error' => !empty($error)]);
        }
        
        if ($error) {
            if (function_exists('logModuleCall')) {
                logModuleCall('inter', 'getToken', $url, $data, $error, ['http_code' => $httpCode]);
            } else {
                error_log("Inter OAuth Error: " . $error);
            }
            return false;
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
            // Retornar mais informações sobre o erro do token
            return [
                'success' => false,
                'http_code' => 0,
                'data' => [
                    'error' => 'Token OAuth não obtido',
                    'token_response' => $token,
                    'scope_used' => $scope
                ],
                'raw_response' => 'Token OAuth não disponível'
            ];
        }
        
        $url = $this->getBaseUrl() . $endpoint;
        
        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, true);
        curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, 2);
        
        // Se certificados foram fornecidos, usar autenticação mútua
        if ($this->certificadoPath && $this->chavePath && file_exists($this->certificadoPath) && file_exists($this->chavePath)) {
            curl_setopt($ch, CURLOPT_SSLCERT, $this->certificadoPath);
            curl_setopt($ch, CURLOPT_SSLKEY, $this->chavePath);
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
        $error = curl_error($ch);
        curl_close($ch);
        
        if ($error) {
            if (function_exists('logModuleCall')) {
                logModuleCall('inter', 'makeRequest', $url, $data, $error, ['http_code' => $httpCode, 'method' => $method]);
            } else {
                error_log("Inter OAuth Request Error: " . $error);
            }
            return false;
        }
        
        $result = json_decode($response, true);
        
        // Se não conseguiu decodificar JSON, retornar a resposta bruta
        if ($result === null && !empty($response)) {
            $result = ['raw_response' => $response];
        }
        
        if (function_exists('logModuleCall')) {
            logModuleCall('inter', 'makeRequest', $url, $data, $response, ['http_code' => $httpCode, 'method' => $method]);
        }
        
        return [
            'success' => $httpCode >= 200 && $httpCode < 300,
            'http_code' => $httpCode,
            'data' => $result,
            'raw_response' => $response // Manter resposta bruta para debug
        ];
    }
}

