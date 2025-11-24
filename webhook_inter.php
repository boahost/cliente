<?php
/**
 * Webhook Banco Inter - Recebe notificações de pagamento
 * URL: https://app.boahost.net/cliente/webhook_inter.php
 */

require_once __DIR__ . '/init.php';

use WHMCS\Database\Capsule;

// Log da requisição recebida
$rawInput = file_get_contents('php://input');
$headers = getallheaders();

logActivity("🔔 Webhook Inter recebido - IP: " . $_SERVER['REMOTE_ADDR']);
logActivity("📦 Payload recebido: " . substr($rawInput, 0, 500));

// Decodificar JSON
$callbacks = json_decode($rawInput, true);

if (!$callbacks || !is_array($callbacks)) {
    logActivity("❌ Webhook Inter - JSON inválido");
    http_response_code(400);
    echo json_encode(['error' => 'Invalid JSON']);
    exit;
}

// Processar cada callback
foreach ($callbacks as $callback) {
    try {
        $codigoSolicitacao = $callback['codigoSolicitacao'] ?? null;
        $situacao = $callback['situacao'] ?? null;
        $valorRecebido = $callback['valorTotalRecebido'] ?? null;
        $origemRecebimento = $callback['origemRecebimento'] ?? null; // BOLETO ou PIX
        $dataHoraSituacao = $callback['dataHoraSituacao'] ?? null;
        
        if (!$codigoSolicitacao) {
            logActivity("⚠️ Webhook Inter - Código de solicitação ausente");
            continue;
        }
        
        logActivity("🔍 Processando callback - Código: {$codigoSolicitacao} | Situação: {$situacao} | Origem: {$origemRecebimento}");
        
        // Buscar cobrança no banco
        $cobranca = Capsule::table('mod_inter_cobrancas')
            ->where('codigo_solicitacao', $codigoSolicitacao)
            ->first();
        
        if (!$cobranca) {
            logActivity("⚠️ Webhook Inter - Cobrança não encontrada: {$codigoSolicitacao}");
            continue;
        }
        
        $invoiceId = $cobranca->invoiceid;
        
        // Verificar situação
        if ($situacao === 'RECEBIDO' || $situacao === 'PAGO') {
            // PAGAMENTO CONFIRMADO! 💰
            
            // Atualizar status na tabela de cobranças
            Capsule::table('mod_inter_cobrancas')
                ->where('codigo_solicitacao', $codigoSolicitacao)
                ->update([
                    'status' => 'PAGO',
                    'data_pagamento' => date('Y-m-d H:i:s'),
                    'valor_pago' => $valorRecebido,
                    'forma_pagamento' => $origemRecebimento,
                    'updated_at' => date('Y-m-d H:i:s')
                ]);
            
            // Buscar fatura
            $invoice = Capsule::table('tblinvoices')->where('id', $invoiceId)->first();
            
            if ($invoice && $invoice->status !== 'Paid') {
                // Adicionar pagamento na fatura
                $paymentResult = localAPI('AddInvoicePayment', [
                    'invoiceid' => $invoiceId,
                    'transid' => $codigoSolicitacao,
                    'gateway' => 'inter',
                    'date' => date('Y-m-d H:i:s'),
                    'amount' => str_replace(',', '.', $valorRecebido)
                ]);
                
                if ($paymentResult['result'] === 'success') {
                    logActivity("✅ Pagamento registrado via webhook - Fatura #{$invoiceId} | Valor: R$ {$valorRecebido} | Origem: {$origemRecebimento}");
                    
                    // Adicionar nota na fatura
                    localAPI('AddInvoiceNote', [
                        'invoiceid' => $invoiceId,
                        'notes' => "✅ Pagamento confirmado via Webhook Banco Inter\n" .
                                   "Forma: {$origemRecebimento}\n" .
                                   "Valor: R$ {$valorRecebido}\n" .
                                   "Data: " . date('d/m/Y H:i:s', strtotime($dataHoraSituacao)) . "\n" .
                                   "Código: {$codigoSolicitacao}"
                    ]);
                    
                    // Enviar e-mail de confirmação ao cliente
                    $client = Capsule::table('tblclients')->where('id', $invoice->userid)->first();
                    
                    if ($client && $client->email) {
                        try {
                            localAPI('SendEmail', [
                                'messagename' => 'Invoice Payment Confirmation',
                                'id' => $invoiceId
                            ]);
                            logActivity("📧 E-mail de confirmação enviado - Fatura #{$invoiceId}");
                        } catch (Exception $e) {
                            logActivity("⚠️ Erro ao enviar e-mail de confirmação: " . $e->getMessage());
                        }
                    }
                    
                } else {
                    logActivity("❌ Erro ao registrar pagamento - Fatura #{$invoiceId}: " . ($paymentResult['message'] ?? 'Erro desconhecido'));
                }
                
            } else {
                logActivity("ℹ️ Fatura #{$invoiceId} já está paga ou não encontrada");
            }
            
        } elseif ($situacao === 'EXPIRADO' || $situacao === 'CANCELADO') {
            // Cobrança expirada ou cancelada
            Capsule::table('mod_inter_cobrancas')
                ->where('codigo_solicitacao', $codigoSolicitacao)
                ->update([
                    'status' => $situacao,
                    'updated_at' => date('Y-m-d H:i:s')
                ]);
            
            logActivity("ℹ️ Cobrança {$situacao} - Código: {$codigoSolicitacao} | Fatura #{$invoiceId}");
            
            localAPI('AddInvoiceNote', [
                'invoiceid' => $invoiceId,
                'notes' => "ℹ️ Cobrança {$situacao} no Banco Inter\n" .
                           "Data: " . date('d/m/Y H:i:s', strtotime($dataHoraSituacao)) . "\n" .
                           "Código: {$codigoSolicitacao}"
            ]);
        }
        
    } catch (Exception $e) {
        logActivity("❌ Erro ao processar callback webhook: " . $e->getMessage());
        continue;
    }
}

// Retornar sucesso
http_response_code(200);
echo json_encode(['success' => true, 'message' => 'Callbacks processados']);
logActivity("✅ Webhook Inter processado com sucesso");
exit;

