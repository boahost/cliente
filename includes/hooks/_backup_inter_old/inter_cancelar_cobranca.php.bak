<?php
/**
 * Hook Banco Inter - Cancelar Cobrança
 * Adiciona botão para cancelar cobrança diretamente na página da fatura
 */

use WHMCS\Database\Capsule;

if (!defined("WHMCS")) {
    die("This file cannot be accessed directly");
}

/**
 * Adiciona botão de cancelar na página da fatura
 */
add_hook('AdminInvoicesControlsOutput', 1, function($vars) {
    $invoiceId = $vars['invoiceid'] ?? null;
    if (!$invoiceId) return '';
    
    try {
        // Buscar fatura
        $invoice = Capsule::table('tblinvoices')->where('id', $invoiceId)->first();
        if (!$invoice || strtolower($invoice->paymentmethod) !== 'inter') {
            return '';
        }
        
        // Buscar cobrança
        $cobranca = Capsule::table('mod_inter_cobrancas')->where('invoiceid', $invoiceId)->first();
        if (!$cobranca) {
            return '';
        }
        
        // Se já cancelada
        if (strtoupper($cobranca->status) === 'CANCELADO') {
            return '<span class="label label-success" style="margin-left: 5px;">✅ Cancelada no Inter</span>';
        }
        
        // Formulário com botão
        return '
        <form method="post" action="" style="display: inline-block; margin-left: 5px;" onsubmit="return confirm(\'⚠️ TEM CERTEZA que deseja cancelar esta cobrança no Banco Inter?\\n\\nEsta ação NÃO pode ser desfeita!\');">
            <input type="hidden" name="inter_cancelar_cobranca" value="1">
            <input type="hidden" name="invoice_id" value="' . $invoiceId . '">
            <button type="submit" class="btn btn-danger btn-sm">
                <i class="fas fa-ban"></i> Cancelar Cobrança Inter
            </button>
        </form>';
        
    } catch (Exception $e) {
        return '';
    }
});

/**
 * Processa o cancelamento quando o formulário é submetido
 */
add_hook('AdminAreaPage', 1, function($vars) {
    if (!isset($_POST['inter_cancelar_cobranca']) || !isset($_POST['invoice_id'])) {
        return;
    }
    
    $invoiceId = (int)$_POST['invoice_id'];
    
    try {
        logActivity("🔄 Iniciando cancelamento de cobrança Inter - Fatura #{$invoiceId}");
        
        // Buscar fatura
        $invoice = Capsule::table('tblinvoices')->where('id', $invoiceId)->first();
        if (!$invoice || strtolower($invoice->paymentmethod) !== 'inter') {
            logActivity("❌ Fatura #{$invoiceId} não é do Inter");
            $_SESSION['inter_msg'] = 'error|Fatura não é do Banco Inter';
            return;
        }
        
        // Buscar cobrança
        $cobranca = Capsule::table('mod_inter_cobrancas')->where('invoiceid', $invoiceId)->first();
        if (!$cobranca) {
            logActivity("❌ Cobrança não encontrada para fatura #{$invoiceId}");
            $_SESSION['inter_msg'] = 'error|Cobrança não encontrada';
            return;
        }
        
        if (strtoupper($cobranca->status) === 'CANCELADO') {
            logActivity("⚠️ Cobrança da fatura #{$invoiceId} já está cancelada");
            $_SESSION['inter_msg'] = 'warning|Cobrança já está cancelada';
            return;
        }
        
        // Buscar configurações
        $gatewayParams = getGatewayVariables('inter');
        if (!$gatewayParams) {
            logActivity("❌ Gateway Inter não configurado");
            $_SESSION['inter_msg'] = 'error|Gateway Inter não configurado';
            return;
        }
        
        // Carregar credenciais DIRETAMENTE do configuration.php
        require ROOTDIR . '/configuration.php';
        
        logActivity("🔄 Iniciando cancelamento - Código: {$cobranca->codigo_solicitacao}");
        logActivity("🔑 Credenciais carregadas - Client ID: " . (empty($inter_cliente_id) ? 'VAZIO!' : substr($inter_cliente_id, 0, 10) . '...'));
        
        // MUDAR PARA O DIRETÓRIO CORRETO (onde estão os certificados)
        $oldDir = getcwd();
        chdir(ROOTDIR);
        logActivity("📂 Diretório alterado de '{$oldDir}' para '" . getcwd() . "'");
        
        // Verificar se certificados existem no diretório atual
        $certExists = file_exists("Inter API_Certificado.crt");
        $keyExists = file_exists("Inter API_Chave.key");
        logActivity("🔍 Certificados - CRT: " . ($certExists ? 'EXISTE' : 'NÃO EXISTE') . " | KEY: " . ($keyExists ? 'EXISTE' : 'NÃO EXISTE'));
        
        // USAR cURL DIRETO - IGUAL AO SCRIPT QUE FUNCIONA!
        $url_token = $inter_sandbox ? 'https://cdpj-sandbox.partners.uatinter.co/oauth/v2/token' : 'https://cdpj.partners.bancointer.com.br/oauth/v2/token';
        
        logActivity("🌐 URL OAuth: {$url_token}");
        logActivity("🔑 Client ID: " . substr($inter_cliente_id, 0, 15) . "...");
        
        // 1. Obter token
        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $url_token);
        curl_setopt($ch, CURLOPT_POST, 1);
        curl_setopt($ch, CURLOPT_SSLCERT, "Inter API_Certificado.crt");
        curl_setopt($ch, CURLOPT_SSLKEY, "Inter API_Chave.key");
        curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query([
            'client_id' => $inter_cliente_id,
            'client_secret' => $inter_secret,
            'scope' => 'boleto-cobranca.write',
            'grant_type' => 'client_credentials'
        ]));
        curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/x-www-form-urlencoded']);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        
        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $curlError = curl_error($ch);
        $curlErrno = curl_errno($ch);
        curl_close($ch);
        
        logActivity("📊 Token Response - HTTP: {$httpCode} | cURL Errno: {$curlErrno} | cURL Error: {$curlError}");
        
        if ($httpCode !== 200) {
            logActivity("❌ Erro ao obter token - HTTP {$httpCode} - Resposta: " . substr($response, 0, 200));
            chdir($oldDir); // Voltar ao diretório original
            $_SESSION['inter_msg'] = 'error|Erro ao obter token OAuth - HTTP ' . $httpCode;
            return;
        }
        
        $tokenData = json_decode($response, true);
        if (!isset($tokenData['access_token'])) {
            logActivity("❌ Token não obtido - Resposta: " . substr($response, 0, 300));
            chdir($oldDir); // Voltar ao diretório original
            $_SESSION['inter_msg'] = 'error|Token OAuth não obtido';
            return;
        }
        
        logActivity("✅ Token obtido");
        
        // 2. Cancelar cobrança
        $base_url = $inter_sandbox ? 'https://cdpj-sandbox.partners.uatinter.co' : 'https://cdpj.partners.bancointer.com.br';
        $url_cancelar = $base_url . '/cobranca/v3/cobrancas/' . $cobranca->codigo_solicitacao . '/cancelar';
        
        $data = json_encode(['motivoCancelamento' => 'Cancelado pelo administrador']);
        
        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $url_cancelar);
        curl_setopt($ch, CURLOPT_CUSTOMREQUEST, 'POST');
        curl_setopt($ch, CURLOPT_SSLVERSION, CURL_SSLVERSION_TLSv1_2);
        curl_setopt($ch, CURLOPT_HTTPHEADER, [
            'Authorization: Bearer ' . $tokenData['access_token'],
            'Content-Type: application/json'
        ]);
        curl_setopt($ch, CURLOPT_SSLCERT, "Inter API_Certificado.crt");
        curl_setopt($ch, CURLOPT_SSLKEY, "Inter API_Chave.key");
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, $data);
        
        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $curlError = curl_error($ch);
        curl_close($ch);
        
        logActivity("📋 Resposta cancelamento - HTTP {$httpCode}");
        
        if ($httpCode >= 200 && $httpCode < 300) {
            // Sucesso!
            Capsule::table('mod_inter_cobrancas')
                ->where('invoiceid', $invoiceId)
                ->update([
                    'status' => 'CANCELADO',
                    'updated_at' => date('Y-m-d H:i:s')
                ]);
            
            // CANCELAR A FATURA NO WHMCS TAMBÉM
            Capsule::table('tblinvoices')
                ->where('id', $invoiceId)
                ->update([
                    'status' => 'Cancelled'
                ]);
            
            logActivity("✅ Cobrança cancelada no Inter + Fatura cancelada no WHMCS - Fatura #{$invoiceId}");
            
            localAPI('AddInvoiceNote', [
                'invoiceid' => $invoiceId,
                'notes' => "✅ Cobrança cancelada no Banco Inter e fatura marcada como Cancelada\nCódigo: {$cobranca->codigo_solicitacao}\nCancelado em: " . date('d/m/Y H:i:s')
            ]);
            
            // ENVIAR E-MAIL PARA O CLIENTE
            $invoice = Capsule::table('tblinvoices')->where('id', $invoiceId)->first();
            $client = Capsule::table('tblclients')->where('id', $invoice->userid)->first();
            
            if ($client && $client->email) {
                $postData = [
                    'messagename' => 'Invoice Cancelled',
                    'id' => $invoiceId,
                    'customtype' => 'invoice',
                    'customsubject' => 'Fatura #' . $invoiceId . ' Cancelada',
                    'custommessage' => 
                        "Olá {$client->firstname},\n\n" .
                        "Informamos que a fatura #{$invoiceId} foi cancelada no sistema.\n\n" .
                        "Detalhes:\n" .
                        "- Número da Fatura: #{$invoiceId}\n" .
                        "- Valor: R$ " . number_format($invoice->total, 2, ',', '.') . "\n" .
                        "- Data de Cancelamento: " . date('d/m/Y H:i:s') . "\n\n" .
                        "Caso tenha alguma dúvida, entre em contato conosco.\n\n" .
                        "Atenciosamente,\n" .
                        "Equipe de Suporte"
                ];
                
                try {
                    localAPI('SendEmail', $postData);
                    logActivity("📧 E-mail de cancelamento enviado para {$client->email} - Fatura #{$invoiceId}");
                } catch (Exception $e) {
                    logActivity("⚠️ Erro ao enviar e-mail de cancelamento: " . $e->getMessage());
                }
            }
            
            $_SESSION['inter_msg'] = 'success|Cobrança cancelada no Inter e fatura cancelada no WHMCS!';
            
            // Voltar ao diretório original
            chdir($oldDir);
            
        } else {
            // Erro
            $errorMsg = $curlError ?: 'HTTP ' . $httpCode;
            if ($response) {
                $responseData = json_decode($response, true);
                if ($responseData && isset($responseData['title'])) {
                    $errorMsg = $responseData['title'];
                }
            }
            
            logActivity("❌ ERRO ao cancelar cobrança Inter - Fatura #{$invoiceId} - {$errorMsg}");
            
            localAPI('AddInvoiceNote', [
                'invoiceid' => $invoiceId,
                'notes' => "❌ ERRO ao cancelar no Banco Inter\nHTTP Code: {$httpCode}\nErro: {$errorMsg}\nCódigo: {$cobranca->codigo_solicitacao}"
            ]);
            
            $_SESSION['inter_msg'] = 'error|Erro ao cancelar: ' . $errorMsg;
            
            // Voltar ao diretório original
            chdir($oldDir);
        }
        
    } catch (Exception $e) {
        logActivity("❌ EXCEPTION ao cancelar cobrança - Fatura #{$invoiceId}: " . $e->getMessage());
        $_SESSION['inter_msg'] = 'error|Exceção: ' . $e->getMessage();
    }
});

/**
 * Mostra mensagens de sucesso/erro
 */
add_hook('AdminAreaHeaderOutput', 1, function($vars) {
    if (!isset($_SESSION['inter_msg'])) {
        return '';
    }
    
    list($type, $message) = explode('|', $_SESSION['inter_msg'], 2);
    unset($_SESSION['inter_msg']);
    
    $alertClass = [
        'success' => 'success',
        'error' => 'danger',
        'warning' => 'warning'
    ][$type] ?? 'info';
    
    $icon = [
        'success' => '✅',
        'error' => '❌',
        'warning' => '⚠️'
    ][$type] ?? 'ℹ️';
    
    return '<script>
    $(document).ready(function() {
        $(".contentarea:first").prepend(\'<div class="alert alert-' . $alertClass . ' alert-dismissible fade in"><button type="button" class="close" data-dismiss="alert">×</button><strong>' . $icon . ' ' . addslashes(htmlspecialchars($message)) . '</strong></div>\');
    });
    </script>';
});

/**
 * Cancela automaticamente quando marca fatura como cancelada
 */
add_hook('InvoiceCancelled', 1, function($vars) {
    $invoiceId = $vars['invoiceid'] ?? null;
    if (!$invoiceId) return;
    
    try {
        $invoice = Capsule::table('tblinvoices')->where('id', $invoiceId)->first();
        if (!$invoice || strtolower($invoice->paymentmethod) !== 'inter') {
            return;
        }
        
        $cobranca = Capsule::table('mod_inter_cobrancas')->where('invoiceid', $invoiceId)->first();
        if (!$cobranca || strtoupper($cobranca->status) === 'CANCELADO') {
            return;
        }
        
        logActivity("🔄 Auto-cancelamento ativado pela marcação de fatura cancelada - Fatura #{$invoiceId}");
        
        // Simula POST para usar a mesma lógica
        $_POST['inter_cancelar_cobranca'] = '1';
        $_POST['invoice_id'] = $invoiceId;
        
    } catch (Exception $e) {
        logActivity("❌ Erro no auto-cancelamento: " . $e->getMessage());
    }
});
