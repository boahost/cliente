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
 * Hook EmailPreSend - Apenas adiciona dados do boleto ao email, sem substituir
 */
add_hook('EmailPreSend', 1, function($vars) {
    // PROTEÇÃO ABSOLUTA CONTRA LOOP
    if (defined('INTER_EMAIL_PROCESSING')) {
        return $vars; // JÁ ESTÁ PROCESSANDO, NÃO PROCESSAR NOVAMENTE
    }
    define('INTER_EMAIL_PROCESSING', true);
    
    // Só processar Invoice Created
    if (!isset($vars['messagename']) || $vars['messagename'] !== 'Invoice Created') {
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
        
        logActivity("✅ Hook Inter: Adicionando dados do boleto ao e-mail da fatura #{$invoiceId}");
        
        // APENAS ADICIONAR os dados ao final do e-mail existente
        $dadosBoleto = "
        
        <hr style='margin: 30px 0; border: none; border-top: 2px solid #ff7a00;'>
        
        <div style='background: #fff3cd; padding: 20px; border-radius: 8px; margin: 20px 0;'>
            <h3 style='color: #856404; margin-top: 0;'>💳 Dados para Pagamento - Banco Inter</h3>
            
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
        
        // ADICIONAR ao final da mensagem existente (não substituir!)
        $vars['message'] = $vars['message'] . $dadosBoleto;
        
        logActivity("✅ Hook Inter: Dados adicionados com sucesso");
        
        return $vars;
        
    } catch (Exception $e) {
        logActivity("❌ Hook Inter: Erro - " . $e->getMessage());
        return $vars;
    }
});
