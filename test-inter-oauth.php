<?php
/**
 * Script de teste para autenticação OAuth do Banco Inter
 * Acesse: http://localhost:8080/test-inter-oauth.php
 * 
 * IMPORTANTE: Remova este arquivo após os testes por questões de segurança!
 */

// Definir constantes para permitir acesso
if (!defined("WHMCS")) {
    define("WHMCS", true);
}
define("INTER_OAUTH_ALLOW_DIRECT", true);

require_once 'configuration.php';

// Carregar apenas o necessário sem o init.php completo
// Isso evita problemas com arquivos protegidos do WHMCS
require_once 'modules/gateways/inter/lib/InterOAuth.php';

?>
<!DOCTYPE html>
<html>
<head>
    <title>Teste OAuth Banco Inter</title>
    <style>
        body { font-family: Arial, sans-serif; margin: 20px; }
        .success { background: #d4edda; border: 1px solid #c3e6cb; color: #155724; padding: 15px; margin: 10px 0; border-radius: 5px; }
        .error { background: #f8d7da; border: 1px solid #f5c6cb; color: #721c24; padding: 15px; margin: 10px 0; border-radius: 5px; }
        .info { background: #d1ecf1; border: 1px solid #bee5eb; color: #0c5460; padding: 15px; margin: 10px 0; border-radius: 5px; }
        pre { background: #f4f4f4; padding: 10px; border-radius: 5px; overflow-x: auto; }
        .config { background: #fff3cd; border: 1px solid #ffeaa7; padding: 15px; margin: 10px 0; border-radius: 5px; }
    </style>
</head>
<body>
    <h1>Teste de Autenticação OAuth - Banco Inter</h1>
    
    <?php
    // Verificar configurações
    echo '<div class="config">';
    echo '<h3>Configurações Atuais:</h3>';
    echo '<ul>';
    echo '<li><strong>Client ID:</strong> ' . (isset($inter_cliente_id) ? $inter_cliente_id : 'NÃO CONFIGURADO') . '</li>';
    echo '<li><strong>Client Secret:</strong> ' . (isset($inter_secret) ? '***' . substr($inter_secret, -4) : 'NÃO CONFIGURADO') . '</li>';
    echo '<li><strong>Sandbox:</strong> ' . (isset($inter_sandbox) && $inter_sandbox ? 'SIM' : 'NÃO (Produção)') . '</li>';
    echo '<li><strong>Certificado:</strong> ' . (isset($inter_certificado_path) && file_exists($inter_certificado_path) ? 'ENCONTRADO' : 'NÃO ENCONTRADO') . '</li>';
    echo '<li><strong>Chave:</strong> ' . (isset($inter_chave_path) && file_exists($inter_chave_path) ? 'ENCONTRADO' : 'NÃO ENCONTRADO') . '</li>';
    echo '</ul>';
    echo '</div>';
    
    // Verificar se as configurações estão definidas
    if (!isset($inter_cliente_id) || !isset($inter_secret)) {
        echo '<div class="error">';
        echo '<strong>Erro:</strong> As configurações do Banco Inter não estão definidas no configuration.php';
        echo '</div>';
        exit;
    }
    
    // Testar autenticação OAuth
    echo '<div class="info">';
    echo '<h3>Testando Autenticação OAuth...</h3>';
    echo '</div>';
    
    try {
        $sandbox = isset($inter_sandbox) ? $inter_sandbox : true;
        $certificadoPath = isset($inter_certificado_path) ? $inter_certificado_path : null;
        $chavePath = isset($inter_chave_path) ? $inter_chave_path : null;
        
        $oauth = new InterOAuth(
            $inter_cliente_id,
            $inter_secret,
            $sandbox,
            $certificadoPath,
            $chavePath
        );
        
        $scope = "extrato.read boleto-cobranca.read pix.read";
        $token = $oauth->getToken($scope);
        
        if ($token && isset($token['access_token'])) {
            echo '<div class="success">';
            echo '<h3>✓ Token OAuth obtido com sucesso!</h3>';
            echo '<ul>';
            echo '<li><strong>Token Type:</strong> ' . ($token['token_type'] ?? 'N/A') . '</li>';
            echo '<li><strong>Expires In:</strong> ' . ($token['expires_in'] ?? 'N/A') . ' segundos (' . round(($token['expires_in'] ?? 3600) / 60) . ' minutos)</li>';
            echo '<li><strong>Scope:</strong> ' . ($token['scope'] ?? $scope) . '</li>';
            echo '<li><strong>Access Token:</strong> ' . substr($token['access_token'], 0, 50) . '... (truncado por segurança)</li>';
            echo '</ul>';
            echo '</div>';
            
            echo '<div class="info">';
            echo '<h3>Detalhes do Token:</h3>';
            echo '<pre>' . json_encode($token, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) . '</pre>';
            echo '</div>';
            
        } else {
            echo '<div class="error">';
            echo '<h3>✗ Falha ao obter token OAuth</h3>';
            echo '<p>Verifique:</p>';
            echo '<ul>';
            echo '<li>Se o Client ID e Client Secret estão corretos</li>';
            echo '<li>Se os certificados estão nos caminhos corretos</li>';
            echo '<li>Se os escopos estão configurados corretamente no Internet Banking do Inter</li>';
            echo '<li>Se está usando o ambiente correto (Sandbox/Produção)</li>';
            echo '</ul>';
            echo '</div>';
        }
        
    } catch (Exception $e) {
        echo '<div class="error">';
        echo '<h3>✗ Erro na execução:</h3>';
        echo '<p>' . htmlspecialchars($e->getMessage()) . '</p>';
        echo '</div>';
    }
    ?>
    
    <hr>
    <p style="color: red;"><strong>IMPORTANTE: Remova este arquivo (test-inter-oauth.php) após os testes por questões de segurança!</strong></p>
</body>
</html>

