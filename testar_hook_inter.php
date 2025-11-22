<?php
/**
 * Script de Teste - Hook de E-mail do Banco Inter
 * Acesse: https://painel.boahost.net/testar_hook_inter.php?invoice=ID_DA_FATURA
 */

require_once 'init.php';

use WHMCS\Database\Capsule;

echo "<html><head><meta charset='UTF-8'><style>
body { font-family: Arial, sans-serif; padding: 20px; background: #f5f5f5; }
.success { color: green; background: #d4edda; padding: 10px; border-radius: 5px; margin: 10px 0; }
.error { color: #721c24; background: #f8d7da; padding: 10px; border-radius: 5px; margin: 10px 0; }
.info { color: #004085; background: #cce5ff; padding: 10px; border-radius: 5px; margin: 10px 0; }
.warning { color: #856404; background: #fff3cd; padding: 10px; border-radius: 5px; margin: 10px 0; }
pre { background: #fff; padding: 15px; border: 1px solid #ddd; border-radius: 5px; overflow-x: auto; }
.btn { display: inline-block; padding: 12px 24px; background: #ff7a00; color: white; text-decoration: none; border-radius: 5px; font-weight: bold; margin: 10px 5px; }
.btn:hover { background: #e66900; }
h1, h2, h3 { color: #333; }
</style></head><body>";

echo "<h1>🔧 Teste do Hook Inter - Envio de Boleto por E-mail</h1>";
echo "<hr>";

// Verificar se o hook está ativo
$hookFile = __DIR__ . '/includes/hooks/inter_email_boleto.php';
if (file_exists($hookFile)) {
    echo "<div class='success'><strong>✅ Hook ATIVO!</strong><br>";
    echo "Arquivo: <code>$hookFile</code><br>";
    echo "Tamanho: " . number_format(filesize($hookFile)) . " bytes<br>";
    echo "Última modificação: " . date('d/m/Y H:i:s', filemtime($hookFile)) . "</div>";
} else {
    echo "<div class='error'><strong>❌ Hook NÃO ENCONTRADO!</strong><br>";
    echo "Esperado em: <code>$hookFile</code></div>";
    echo "</body></html>";
    exit;
}

echo "<hr>";

// Verificar coluna email_enviado
try {
    $columns = Capsule::schema()->getColumnListing('mod_inter_cobrancas');
    if (in_array('email_enviado', $columns)) {
        echo "<div class='success'>✅ Coluna 'email_enviado' existe na tabela</div>";
    } else {
        echo "<div class='warning'>⚠️ Coluna 'email_enviado' não existe (opcional, mas recomendado)<br>";
        echo "<strong>Execute este SQL:</strong><br>";
        echo "<pre>ALTER TABLE mod_inter_cobrancas ADD COLUMN email_enviado TINYINT(1) DEFAULT 0;</pre></div>";
    }
} catch (Exception $e) {
    echo "<div class='error'>Erro ao verificar coluna: " . $e->getMessage() . "</div>";
}

echo "<hr>";

// Se não informou invoice, mostrar instruções
$invoiceId = $_GET['invoice'] ?? null;

if (!$invoiceId) {
    echo "<div class='info'>";
    echo "<h3>📋 Como usar este teste:</h3>";
    echo "<ol>";
    echo "<li>Crie uma fatura de teste no WHMCS com método de pagamento <strong>Inter</strong></li>";
    echo "<li>Visualize a fatura no painel do cliente (isso cria a cobrança no Inter)</li>";
    echo "<li>Anote o <strong>ID da fatura</strong> (exemplo: 6947)</li>";
    echo "<li>Acesse: <code>testar_hook_inter.php?invoice=ID_DA_FATURA</code></li>";
    echo "</ol>";
    echo "<p><strong>Exemplo:</strong> <a href='?invoice=6947'>testar_hook_inter.php?invoice=6947</a></p>";
    echo "</div>";
    echo "</body></html>";
    exit;
}

echo "<h2>🔍 Testando Fatura #{$invoiceId}</h2>";

try {
    // 1. Verificar se a fatura existe
    $invoice = Capsule::table('tblinvoices')->where('id', $invoiceId)->first();
    
    if (!$invoice) {
        echo "<div class='error'>❌ <strong>Fatura não encontrada!</strong><br>";
        echo "ID informado: {$invoiceId}</div>";
        echo "</body></html>";
        exit;
    }
    
    echo "<div class='success'>✅ <strong>Fatura encontrada!</strong><br>";
    echo "Número: #{$invoice->invoicenum}<br>";
    echo "Valor: R$ " . number_format($invoice->total, 2, ',', '.') . "<br>";
    echo "Método de Pagamento: <strong>{$invoice->paymentmethod}</strong><br>";
    echo "Status: {$invoice->status}</div>";
    
    // 2. Verificar se é Inter
    $paymentMethod = strtolower(str_replace([' ', '-', '_'], '', $invoice->paymentmethod));
    if ($paymentMethod !== 'inter' && $paymentMethod !== 'bancointer') {
        echo "<div class='error'>❌ <strong>Esta fatura NÃO usa o gateway Inter!</strong><br>";
        echo "Método atual: {$invoice->paymentmethod}<br>";
        echo "O hook só funciona para faturas com método 'Inter'</div>";
        echo "</body></html>";
        exit;
    }
    
    echo "<div class='success'>✅ <strong>Fatura usa gateway Inter!</strong></div>";
    
    // 3. Verificar cobrança Inter
    $cobranca = Capsule::table('mod_inter_cobrancas')->where('invoiceid', $invoiceId)->first();
    
    if (!$cobranca) {
        echo "<div class='warning'>⚠️ <strong>Cobrança não encontrada no banco de dados!</strong><br>";
        echo "<p>Isso significa que o boleto ainda não foi gerado no Banco Inter.</p>";
        echo "<p><strong>Solução:</strong> Visualize a fatura no painel do cliente primeiro:</p>";
        echo "<p><a href='viewinvoice.php?id={$invoiceId}' class='btn' target='_blank'>📄 Visualizar Fatura (Cliente)</a></p>";
        echo "<p>Ou no admin:</p>";
        echo "<p><a href='admin/invoices.php?action=edit&id={$invoiceId}' class='btn' target='_blank'>🔧 Abrir no Admin</a></p>";
        echo "</div>";
        echo "</body></html>";
        exit;
    }
    
    echo "<div class='success'>✅ <strong>Cobrança Inter encontrada!</strong><br>";
    echo "Código de Solicitação: {$cobranca->codigo_solicitacao}<br>";
    echo "Nosso Número: " . ($cobranca->nosso_numero ?? 'N/A') . "<br>";
    echo "Status: {$cobranca->status}</div>";
    
    // 4. Verificar dados do boleto
    if (empty($cobranca->linha_digitavel)) {
        echo "<div class='warning'>⚠️ <strong>Linha digitável ainda não disponível!</strong><br>";
        echo "A cobrança existe, mas os dados ainda não foram consultados.<br>";
        echo "Aguarde alguns segundos e atualize a página da fatura.</div>";
        echo "</body></html>";
        exit;
    }
    
    echo "<div class='success'>✅ <strong>Linha digitável disponível!</strong><br>";
    echo "Linha: <code>" . substr($cobranca->linha_digitavel, 0, 20) . "...</code></div>";
    
    // 5. Verificar PIX
    if (!empty($cobranca->qr_code)) {
        echo "<div class='success'>✅ <strong>Chave PIX disponível!</strong><br>";
        echo "Início: <code>" . substr($cobranca->qr_code, 0, 30) . "...</code></div>";
    } else {
        echo "<div class='info'>ℹ️ Chave PIX não disponível (isso é normal em alguns casos)</div>";
    }
    
    // 6. Verificar cliente
    $client = Capsule::table('tblclients')->where('id', $invoice->userid)->first();
    
    if (!$client) {
        echo "<div class='error'>❌ Cliente não encontrado!</div>";
        echo "</body></html>";
        exit;
    }
    
    echo "<div class='success'>✅ <strong>Cliente encontrado!</strong><br>";
    echo "Nome: {$client->firstname} {$client->lastname}<br>";
    echo "E-mail: {$client->email}</div>";
    
    echo "<hr>";
    echo "<h2>🎉 TUDO PRONTO!</h2>";
    echo "<div class='success'>";
    echo "<p><strong>Todos os requisitos foram atendidos!</strong></p>";
    echo "<p>O hook está ativo e funcionando. Quando você enviar um e-mail de fatura, ele será automaticamente customizado com os dados do boleto.</p>";
    echo "</div>";
    
    echo "<h3>🧪 Quer testar o envio agora?</h3>";
    
    // Função auxiliar para construir o e-mail de teste
    function construirEmailTeste($client, $invoice, $cobranca, $invoiceId) {
        $temPix = !empty($cobranca->qr_code);
        
        $html = "
        <html>
        <head><meta charset='UTF-8'></head>
        <body style='font-family: Arial, sans-serif; background-color: #f5f5f5; margin: 0; padding: 20px;'>
            <div style='max-width: 600px; margin: 0 auto; background: #fff; padding: 30px; border-radius: 8px; box-shadow: 0 2px 4px rgba(0,0,0,0.1);'>
                
                <div style='text-align: center; margin-bottom: 25px;'>
                    <img src='https://painel.boahost.net/images/logos/RI0aSn1TTsA.png' alt='BoaHost' style='max-width: 180px; height: auto;'>
                </div>
                
                <h2 style='color: #333; margin-bottom: 10px;'>Olá, " . htmlspecialchars($client->firstname) . "!</h2>
                
                <p style='color: #666; line-height: 1.6; font-size: 15px;'>
                    Sua fatura <strong style='color: #ff7a00;'>#" . htmlspecialchars($invoice->invoicenum) . "</strong> está disponível para pagamento!<br>
                    Seguem os dados para pagamento via <strong>Banco Inter</strong>:
                </p>
                
                <div style='background: linear-gradient(135deg, #ff7a00 0%, #ff9f40 100%); padding: 25px; margin: 25px 0; border-radius: 10px; box-shadow: 0 4px 6px rgba(0,0,0,0.1);'>
                    <h3 style='margin: 0 0 20px 0; font-size: 18px; color: #fff; text-align: center;'>💳 Dados para Pagamento</h3>
                    
                    <div style='background: rgba(255,255,255,0.95); padding: 15px; border-radius: 6px; margin-bottom: 15px;'>
                        <p style='margin: 0 0 8px 0; font-weight: bold; font-size: 11px; color: #666; text-transform: uppercase; letter-spacing: 1px;'>LINHA DIGITÁVEL DO BOLETO</p>
                        <div style='color: #000; font-family: Courier, monospace; font-size: 13px; font-weight: bold; word-break: break-all; line-height: 1.6;'>
                            " . htmlspecialchars($cobranca->linha_digitavel) . "
                        </div>
                    </div>";
        
        if ($temPix) {
            $html .= "
                    <div style='background: rgba(255,255,255,0.95); padding: 15px; border-radius: 6px; margin-bottom: 20px;'>
                        <p style='margin: 0 0 8px 0; font-weight: bold; font-size: 11px; color: #666; text-transform: uppercase; letter-spacing: 1px;'>PIX COPIA E COLA</p>
                        <div style='color: #000; font-family: Courier, monospace; font-size: 10px; word-break: break-all; line-height: 1.4; max-height: 80px; overflow-y: auto; padding: 5px;'>
                            " . htmlspecialchars($cobranca->qr_code) . "
                        </div>
                    </div>";
        }
        
        $html .= "
                    <div style='text-align: center;'>
                        <a href='https://painel.boahost.net/viewinvoice.php?id={$invoiceId}' 
                           style='background: #000; color: #fff; padding: 14px 35px; text-decoration: none; border-radius: 50px; font-weight: bold; display: inline-block; font-size: 15px; box-shadow: 0 4px 8px rgba(0,0,0,0.3);'>
                            📄 VISUALIZAR BOLETO COMPLETO
                        </a>
                    </div>
                </div>
                
                <div style='background: #f8f9fa; padding: 20px; border-radius: 8px; border-left: 4px solid #ff7a00; margin-bottom: 20px;'>
                    <h4 style='margin: 0 0 12px 0; color: #333; font-size: 15px;'>📋 Resumo da Fatura</h4>
                    <table style='width: 100%; font-size: 14px; color: #666;'>
                        <tr style='border-bottom: 1px solid #e0e0e0;'>
                            <td style='padding: 8px 0;'><strong>Número:</strong></td>
                            <td style='text-align: right; padding: 8px 0;'>#" . htmlspecialchars($invoice->invoicenum) . "</td>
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
                        <strong>ℹ️ Importante:</strong><br>";
        
        if ($temPix) {
            $html .= "
                        • Pagamentos via <strong>PIX</strong> são confirmados em até <strong>1 minuto</strong><br>
                        • Pagamentos via <strong>Boleto</strong> podem levar até <strong>24 horas</strong> para confirmação";
        } else {
            $html .= "
                        • Pagamentos via <strong>Boleto</strong> podem levar até <strong>24 horas</strong> para confirmação";
        }
        
        $html .= "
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
        </html>";
        
        return $html;
    }
    
    // Botão para testar envio
    if (isset($_POST['enviar_teste'])) {
        echo "<div class='info'><strong>📧 Enviando e-mail de teste...</strong></div>";
        
        try {
            // Enviar e-mail customizado direto
            $result = localAPI('SendEmail', [
                'messagename' => 'general',
                'id' => $client->id,
                'customtype' => 'invoice',
                'customsubject' => 'Dados para Pagamento - Fatura #' . $invoice->invoicenum . ' - BoaHost',
                'custommessage' => construirEmailTeste($client, $invoice, $cobranca, $invoiceId)
            ]);
            
            if ($result['result'] == 'success') {
                echo "<div class='success'><strong>✅ E-MAIL ENVIADO COM SUCESSO!</strong><br>";
                echo "Destinatário: <strong>{$client->email}</strong><br>";
                echo "<p>Verifique a caixa de entrada do cliente. O e-mail deve conter:</p>";
                echo "<ul>";
                echo "<li>✅ Linha digitável do boleto</li>";
                if (!empty($cobranca->qr_code)) {
                    echo "<li>✅ Chave PIX copia e cola</li>";
                }
                echo "<li>✅ Link para visualizar o boleto completo</li>";
                echo "<li>✅ Resumo da fatura (valor, vencimento)</li>";
                echo "</ul>";
                echo "</div>";
            } else {
                echo "<div class='error'><strong>❌ Erro ao enviar e-mail!</strong><br>";
                echo "Mensagem: " . ($result['message'] ?? 'Desconhecido') . "</div>";
            }
            
            echo "<pre>" . print_r($result, true) . "</pre>";
            
        } catch (Exception $e) {
            echo "<div class='error'><strong>❌ Exceção ao enviar:</strong><br>";
            echo $e->getMessage() . "</div>";
        }
    } else {
        echo "<form method='post'>";
        echo "<input type='hidden' name='enviar_teste' value='1'>";
        echo "<button type='submit' class='btn' style='border: none; cursor: pointer;'>📧 ENVIAR E-MAIL DE TESTE AGORA</button>";
        echo "</form>";
        echo "<p><small><strong>⚠️ Atenção:</strong> Isso enviará um e-mail REAL para {$client->email}</small></p>";
    }
    
    echo "<hr>";
    echo "<h3>📊 Logs do Sistema</h3>";
    echo "<p>Para verificar se o hook está sendo executado, vá em:</p>";
    echo "<p><strong>Admin WHMCS > Utilities > System > Activity Log</strong></p>";
    echo "<p>Filtre por: <code>Hook Inter</code></p>";
    
    echo "<h3>🔗 Links Úteis</h3>";
    echo "<p>";
    echo "<a href='viewinvoice.php?id={$invoiceId}' class='btn' target='_blank'>📄 Ver Fatura (Cliente)</a>";
    echo "<a href='admin/invoices.php?action=edit&id={$invoiceId}' class='btn' target='_blank'>🔧 Editar no Admin</a>";
    echo "</p>";
    
} catch (Exception $e) {
    echo "<div class='error'><strong>❌ ERRO:</strong><br>";
    echo $e->getMessage() . "<br><br>";
    echo "<pre>" . $e->getTraceAsString() . "</pre>";
    echo "</div>";
}

echo "<hr>";
echo "<p style='text-align: center; color: #999; font-size: 12px;'>";
echo "Hook Banco Inter v2.0 | BoaHost<br>";
echo "<strong>⚠️ Após testar, delete este arquivo por segurança!</strong>";
echo "</p>";

echo "</body></html>";

