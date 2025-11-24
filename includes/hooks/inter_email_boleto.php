<?php
/**
 * Hook Banco Inter - Adiciona dados do boleto ao e-mail de fatura
 * Versão simplificada - apenas ADICIONA informações ao e-mail existente
 */

use WHMCS\Database\Capsule;

if (!defined("WHMCS")) {
    die("This file cannot be accessed directly");
}

/**
 * Hook EmailPreSend - Adiciona dados do boleto e substitui o anexo PDF
 */
add_hook('EmailPreSend', 1, function($vars) {
    // PROTEÇÃO ABSOLUTA CONTRA LOOP
    if (defined('INTER_EMAIL_PROCESSING')) {
        return $vars;
    }
    define('INTER_EMAIL_PROCESSING', true);
    
    // Processar vários tipos de emails de fatura
    $emailsPermitidos = [
        'Invoice Created',
        'Invoice Payment Reminder',
        'First Overdue Invoice Notice',
        'Second Overdue Invoice Notice',
        'Third Overdue Invoice Notice',
    ];
    
    if (!isset($vars['messagename']) || !in_array($vars['messagename'], $emailsPermitidos)) {
        return $vars;
    }
    
    $invoiceId = $vars['relid'] ?? null;
    if (!$invoiceId) {
        return $vars;
    }
    
    try {
        // Buscar fatura
        $invoice = Capsule::table('tblinvoices')->where('id', $invoiceId)->first();
        if (!$invoice) {
            return $vars;
        }
        
        // Verificar se é Inter
        if (strtolower($invoice->paymentmethod) !== 'inter') {
            return $vars;
        }
        
        // Buscar cobrança
        $cobranca = Capsule::table('mod_inter_cobrancas')
            ->where('invoiceid', $invoiceId)
            ->first();
        
        if (!$cobranca || empty($cobranca->linha_digitavel)) {
            logActivity("⚠️ Hook Inter: Fatura #{$invoiceId} - Cobrança não disponível ainda");
            return $vars;
        }
        
        logActivity("✅ Hook Inter: Processando e-mail da fatura #{$invoiceId}");
        
        // URL do sistema
        $systemUrl = rtrim($GLOBALS['CONFIG']['SystemURL'] ?? 'https://app.boahost.net/cliente', '/');
        $boletoUrl = $systemUrl . '/boleto.php?invoice=' . $invoiceId;
        
        // ADICIONAR os dados do boleto ao corpo do e-mail
        $dadosBoleto = "
        
        <hr style='margin: 30px 0; border: none; border-top: 2px solid #ff7a00;'>
        
        <div style='background: #fff3cd; padding: 20px; border-radius: 8px; margin: 20px 0;'>
            <h3 style='color: #856404; margin-top: 0;'>💳 Dados para Pagamento - Banco Inter</h3>
            
            <div style='background: white; padding: 15px; border-radius: 5px; margin: 15px 0; text-align: center;'>
                <p style='margin: 0 0 15px 0; font-weight: bold; color: #666; font-size: 14px;'>📄 BAIXAR BOLETO EM PDF</p>
                <a href='{$boletoUrl}' target='_blank' style='display: inline-block; background: #ff7a00; color: white; padding: 12px 30px; text-decoration: none; border-radius: 5px; font-weight: bold; font-size: 14px;'>
                    BAIXAR BOLETO PDF
                </a>
            </div>
            
            <div style='background: white; padding: 15px; border-radius: 5px; margin: 15px 0;'>
                <p style='margin: 0 0 8px 0; font-weight: bold; color: #666; font-size: 12px;'>LINHA DIGITÁVEL DO BOLETO:</p>
                <p style='margin: 0; font-family: Courier, monospace; font-size: 14px; color: #000; word-break: break-all;'>
                    " . htmlspecialchars($cobranca->linha_digitavel) . "
                </p>
            </div>";
        
        if (!empty($cobranca->qr_code)) {
            $dadosBoleto .= "
            <div style='background: white; padding: 15px; border-radius: 5px; margin: 15px 0;'>
                <p style='margin: 0 0 8px 0; font-weight: bold; color: #666; font-size: 12px;'>PIX COPIA E COLA:</p>
                <p style='margin: 0; font-family: Courier, monospace; font-size: 11px; color: #000; word-break: break-all; max-height: 100px; overflow-y: auto;'>
                    " . htmlspecialchars($cobranca->qr_code) . "
                </p>
            </div>";
        }
        
        $dadosBoleto .= "
            <p style='margin: 15px 0 0 0; font-size: 13px; color: #856404;'>
                ℹ️ Pagamentos via PIX são confirmados instantaneamente!<br>
                Boletos podem levar até 24h para compensar.
            </p>
        </div>";
        
        $vars['message'] = $vars['message'] . $dadosBoleto;
        
        logActivity("✅ Hook Inter: Dados do boleto e link de download adicionados ao e-mail");
        
        return $vars;
        
    } catch (Exception $e) {
        logActivity("❌ Hook Inter: Erro - " . $e->getMessage());
        return $vars;
    }
});
