<?php
/**
 * Script de teste - Enviar e-mail de boleto Inter usando API do WHMCS
 * Acesse: https://painel.boahost.net/test_email_inter.php?invoice=6947
 */

require_once 'init.php';

use WHMCS\Database\Capsule;

$invoiceId = $_GET['invoice'] ?? null;

if (!$invoiceId) {
    die("Informe o ID da fatura: ?invoice=ID");
}

try {
    // Buscar dados da fatura
    $invoice = Capsule::table('tblinvoices')->where('id', $invoiceId)->first();
    
    if (!$invoice) {
        die("Fatura não encontrada!");
    }
    
    if ($invoice->paymentmethod != 'inter') {
        die("Fatura não é do gateway Inter! Gateway atual: " . $invoice->paymentmethod);
    }
    
    // Buscar dados da cobrança Inter
    $cobranca = Capsule::table('mod_inter_cobrancas')->where('invoiceid', $invoiceId)->first();
    
    if (!$cobranca) {
        die("Cobrança Inter não encontrada para fatura #{$invoiceId}!");
    }
    
    // Buscar dados do cliente
    $client = Capsule::table('tblclients')->where('id', $invoice->userid)->first();
    
    if (!$client) {
        die("Cliente não encontrado!");
    }
    
    echo "<h2>✅ Dados encontrados!</h2>";
    echo "<p><strong>Cliente:</strong> {$client->firstname} {$client->lastname} ({$client->email})</p>";
    echo "<p><strong>Fatura:</strong> #{$invoice->invoicenum}</p>";
    echo "<p><strong>Valor:</strong> R$ " . number_format($invoice->total, 2, ',', '.') . "</p>";
    echo "<p><strong>Linha:</strong> " . substr($cobranca->linha_digitavel, 0, 20) . "...</p>";
    echo "<hr>";
    
    // Montar o e-mail HTML (design bonito e profissional)
    $assunto = "Dados para Pagamento - Fatura #{$invoice->invoicenum} - BoaHost";
    
    $corpo = "
    <html>
    <body style='font-family: Arial, sans-serif; background-color: #f5f5f5; margin: 0; padding: 20px;'>
        <div style='max-width: 600px; margin: 0 auto; background: #fff; padding: 30px; border-radius: 8px; box-shadow: 0 2px 4px rgba(0,0,0,0.1);'>
            
            <div style='text-align: center; margin-bottom: 25px;'>
                <img src='https://painel.boahost.net/images/logos/RI0aSn1TTsA.png' alt='BoaHost' style='max-width: 180px; height: auto;'>
            </div>
            
            <h2 style='color: #333; margin-bottom: 10px;'>Olá, {$client->firstname}!</h2>
            
            <p style='color: #666; line-height: 1.6; font-size: 15px;'>
                Sua fatura <strong style='color: #ff7a00;'>#{$invoice->invoicenum}</strong> foi gerada com sucesso!<br>
                Seguem os dados para pagamento via <strong>Banco Inter</strong>:
            </p>
            
            <div style='background: linear-gradient(135deg, #ff7a00 0%, #ff9f40 100%); padding: 25px; margin: 25px 0; border-radius: 10px; box-shadow: 0 4px 6px rgba(0,0,0,0.1);'>
                <h3 style='margin: 0 0 20px 0; font-size: 18px; color: #fff; text-align: center;'>💳 Dados para Pagamento</h3>
                
                <div style='background: rgba(255,255,255,0.95); padding: 15px; border-radius: 6px; margin-bottom: 15px;'>
                    <p style='margin: 0 0 8px 0; font-weight: bold; font-size: 11px; color: #666; text-transform: uppercase; letter-spacing: 1px;'>LINHA DIGITÁVEL DO BOLETO</p>
                    <div style='color: #000; font-family: Courier, monospace; font-size: 13px; font-weight: bold; word-break: break-all; line-height: 1.6;'>
                        {$cobranca->linha_digitavel}
                    </div>
                </div>
                
                <div style='background: rgba(255,255,255,0.95); padding: 15px; border-radius: 6px; margin-bottom: 20px;'>
                    <p style='margin: 0 0 8px 0; font-weight: bold; font-size: 11px; color: #666; text-transform: uppercase; letter-spacing: 1px;'>PIX COPIA E COLA</p>
                    <div style='color: #000; font-family: Courier, monospace; font-size: 10px; word-break: break-all; line-height: 1.4; max-height: 80px; overflow-y: auto; padding: 5px;'>
                        {$cobranca->qr_code}
                    </div>
                </div>
                
                <div style='text-align: center;'>
                    <a href='https://painel.boahost.net/viewinvoice.php?id={$invoiceId}' 
                       style='background: #000; color: #fff; padding: 14px 35px; text-decoration: none; border-radius: 50px; font-weight: bold; display: inline-block; font-size: 15px; box-shadow: 0 4px 8px rgba(0,0,0,0.3); transition: all 0.3s;'>
                        📄 VISUALIZAR BOLETO COMPLETO
                    </a>
                </div>
            </div>
            
            <div style='background: #f8f9fa; padding: 20px; border-radius: 8px; border-left: 4px solid #ff7a00; margin-bottom: 20px;'>
                <h4 style='margin: 0 0 12px 0; color: #333; font-size: 15px;'>📋 Resumo da Fatura</h4>
                <table style='width: 100%; font-size: 14px; color: #666;'>
                    <tr style='border-bottom: 1px solid #e0e0e0;'>
                        <td style='padding: 8px 0;'><strong>Número:</strong></td>
                        <td style='text-align: right; padding: 8px 0;'>#{$invoice->invoicenum}</td>
                    </tr>
                    <tr style='border-bottom: 1px solid #e0e0e0;'>
                        <td style='padding: 8px 0;'><strong>Valor:</strong></td>
                        <td style='text-align: right; padding: 8px 0; color: #ff7a00; font-weight: bold;'>R$ " . number_format($invoice->total, 2, ',', '.') . "</td>
                    </tr>
                    <tr>
                        <td style='padding: 8px 0;'><strong>Vencimento:</strong></td>
                        <td style='text-align: right; padding: 8px 0;'>" . date('d/m/Y', strtotime($invoice->duedate)) . "</td>
                    </tr>
                </table>
            </div>
            
            <div style='background: #e8f5e9; padding: 18px; border-radius: 8px; border-left: 4px solid #4caf50;'>
                <p style='margin: 0; font-size: 13px; color: #2e7d32; line-height: 1.7;'>
                    <strong>ℹ️ Importante:</strong><br>
                    • Pagamentos via <strong>PIX</strong> são confirmados em até <strong>1 minuto</strong><br>
                    • Pagamentos via <strong>Boleto</strong> podem levar até <strong>24 horas</strong> para confirmação
                </p>
            </div>
            
            <hr style='border: none; border-top: 1px solid #e0e0e0; margin: 30px 0;'>
            
            <p style='color: #999; font-size: 12px; text-align: center; line-height: 1.7; margin: 0;'>
                <strong style='color: #666;'>BoaHost - Soluções em Hospedagem</strong><br>
                <a href='https://www.boahost.net' style='color: #ff7a00; text-decoration: none;'>www.boahost.net</a> | 
                <a href='mailto:suporte@boahost.net' style='color: #ff7a00; text-decoration: none;'>suporte@boahost.net</a><br>
                <span style='color: #ccc; font-size: 11px;'>Este é um e-mail automático, por favor não responda.</span>
            </p>
        </div>
    </body>
    </html>
    ";
    
    echo "<h3>📧 Enviando e-mail via API do WHMCS...</h3>";
    
    // Usar a API SendEmail do WHMCS (mesma que envia Invoice Created)
    $result = localAPI('SendEmail', [
        'messagename' => 'general',
        'id' => $client->id,
        'customsubject' => $assunto,
        'custommessage' => $corpo,
        'customtype' => 'general'
    ]);
    
    echo "<pre>";
    print_r($result);
    echo "</pre>";
    
    if ($result['result'] == 'success') {
        echo "<h2 style='color: green;'>✅ E-MAIL ENVIADO COM SUCESSO!</h2>";
        echo "<p>Destinatário: <strong>{$client->email}</strong></p>";
        
        // Marca como enviado
        Capsule::table('mod_inter_cobrancas')
            ->where('invoiceid', $invoiceId)
            ->update(['email_enviado' => 1]);
        
        echo "<p>✅ Flag 'email_enviado' atualizado no banco de dados!</p>";
    } else {
        echo "<h2 style='color: red;'>❌ ERRO AO ENVIAR E-MAIL</h2>";
        echo "<p>Erro: " . ($result['message'] ?? 'Desconhecido') . "</p>";
    }
    
} catch (Exception $e) {
    echo "<h2 style='color: red;'>❌ EXCEÇÃO</h2>";
    echo "<pre>";
    echo $e->getMessage() . "\n\n";
    echo $e->getTraceAsString();
    echo "</pre>";
}
