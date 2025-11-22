<?php
/**
 * Script de Teste - Hook Inter Email
 * 
 * Para testar:
 * 1. Acesse: https://painel.boahost.net/test_inter_hook.php?invoiceid=NUMERO_DA_FATURA
 * 2. Verifique os logs em Utilities > System > Activity Log
 */

use WHMCS\Database\Capsule;

require_once 'init.php';

if (!isset($_GET['invoiceid'])) {
    die('❌ Use: test_inter_hook.php?invoiceid=NUMERO_DA_FATURA');
}

$invoiceId = (int)$_GET['invoiceid'];

echo "<h1>🧪 Teste do Hook Inter - Fatura #{$invoiceId}</h1>";
echo "<hr>";

// 1. Verificar se a fatura existe
echo "<h2>1️⃣ Verificando Fatura...</h2>";
$invoice = Capsule::table('tblinvoices')->where('id', $invoiceId)->first();

if (!$invoice) {
    die("<p style='color:red'>❌ Fatura #{$invoiceId} não encontrada!</p>");
}

echo "<p style='color:green'>✅ Fatura encontrada!</p>";
echo "<ul>";
echo "<li><strong>ID:</strong> {$invoice->id}</li>";
echo "<li><strong>Número:</strong> {$invoice->invoicenum}</li>";
echo "<li><strong>Método de Pagamento:</strong> <span style='background:yellow;padding:3px;font-weight:bold'>{$invoice->paymentmethod}</span></li>";
echo "<li><strong>Total:</strong> R$ " . number_format($invoice->total, 2, ',', '.') . "</li>";
echo "<li><strong>Vencimento:</strong> " . date('d/m/Y', strtotime($invoice->duedate)) . "</li>";
echo "<li><strong>Status:</strong> {$invoice->status}</li>";
echo "</ul>";

if ($invoice->paymentmethod != 'inter') {
    die("<p style='color:orange'>⚠️ Esta fatura não usa o método de pagamento 'inter'. O hook não será acionado.</p>");
}

// 2. Verificar se existe cobrança Inter
echo "<h2>2️⃣ Verificando Cobrança Inter...</h2>";
$cobranca = Capsule::table('mod_inter_cobrancas')->where('invoiceid', $invoiceId)->first();

if (!$cobranca) {
    die("<p style='color:red'>❌ Cobrança não encontrada na tabela mod_inter_cobrancas!</p><p>O boleto/PIX ainda não foi gerado no Banco Inter.</p>");
}

echo "<p style='color:green'>✅ Cobrança encontrada!</p>";
echo "<ul>";
echo "<li><strong>Nosso Número:</strong> {$cobranca->nosso_numero}</li>";
echo "<li><strong>Linha Digitável:</strong> " . (empty($cobranca->linha_digitavel) ? '<span style="color:red">❌ VAZIO</span>' : '<span style="color:green">✅ OK</span>') . "</li>";
echo "<li><strong>QR Code PIX:</strong> " . (empty($cobranca->qr_code) ? '<span style="color:red">❌ VAZIO</span>' : '<span style="color:green">✅ OK (' . strlen($cobranca->qr_code) . ' caracteres)</span>') . "</li>";
echo "<li><strong>Status:</strong> {$cobranca->status}</li>";
echo "<li><strong>Criado em:</strong> {$cobranca->created_at}</li>";
echo "</ul>";

if (empty($cobranca->linha_digitavel) && empty($cobranca->qr_code)) {
    die("<p style='color:red'>❌ A cobrança não tem linha digitável nem QR Code! O hook não poderá gerar o e-mail.</p>");
}

// 3. Verificar dados do cliente
echo "<h2>3️⃣ Verificando Cliente...</h2>";
$client = Capsule::table('tblclients')->where('id', $invoice->userid)->first();

if (!$client) {
    die("<p style='color:red'>❌ Cliente não encontrado!</p>");
}

echo "<p style='color:green'>✅ Cliente encontrado!</p>";
echo "<ul>";
echo "<li><strong>Nome:</strong> {$client->firstname} {$client->lastname}</li>";
echo "<li><strong>Email:</strong> {$client->email}</li>";
echo "</ul>";

// 4. Simular o hook
echo "<h2>4️⃣ Simulando Hook...</h2>";
echo "<div style='background:#f0f0f0; padding:15px; border-radius:5px; font-family:monospace; font-size:12px;'>";
echo "<strong>📋 O hook será acionado quando:</strong><br>";
echo "• Um e-mail de fatura for enviado (Invoice Created, Invoice Payment Request, etc.)<br>";
echo "• A fatura usar o método de pagamento 'inter'<br>";
echo "• A cobrança existir na tabela mod_inter_cobrancas<br><br>";
echo "<strong>✅ Todos os requisitos foram atendidos!</strong><br><br>";
echo "O e-mail será enviado com:<br>";
echo "• <strong>Subject:</strong> Dados para Pagamento - Fatura #{$invoice->invoicenum} - BoaHost<br>";
echo "• <strong>Linha Digitável:</strong> " . substr($cobranca->linha_digitavel, 0, 50) . "...<br>";
echo "• <strong>PIX Copia e Cola:</strong> " . substr($cobranca->qr_code, 0, 50) . "...<br>";
echo "</div>";

// 5. Teste de envio REAL
echo "<h2>5️⃣ Enviar E-mail de Teste (REAL)</h2>";
echo "<form method='post' style='background:#fffacd;padding:15px;border-radius:5px;'>";
echo "<p><strong>⚠️ ATENÇÃO:</strong> Isso enviará um e-mail REAL para o cliente!</p>";
echo "<input type='hidden' name='send_test_email' value='1'>";
echo "<button type='submit' style='background:#ff7a00;color:white;border:none;padding:10px 20px;border-radius:5px;cursor:pointer;font-weight:bold;'>📧 ENVIAR E-MAIL DE TESTE</button>";
echo "</form>";

if (isset($_POST['send_test_email'])) {
    echo "<div style='background:#e8f5e9;padding:15px;margin-top:10px;border-radius:5px;'>";
    echo "<h3>Enviando e-mail...</h3>";
    
    try {
        // Usar a função sendMessage do WHMCS
        $command = 'SendEmail';
        $postData = [
            'messagename' => 'Invoice Created',
            'id' => $invoiceId,
        ];
        
        $results = localAPI($command, $postData);
        
        if ($results['result'] == 'success') {
            echo "<p style='color:green;font-weight:bold;'>✅ E-mail enviado com sucesso!</p>";
            echo "<p>Verifique o Activity Log em: <strong>Utilities > System > Activity Log</strong></p>";
            echo "<p>Procure por: <code>Hook Inter:</code></p>";
        } else {
            echo "<p style='color:red;font-weight:bold;'>❌ Erro ao enviar: " . ($results['message'] ?? 'Erro desconhecido') . "</p>";
        }
        
        echo "<pre>" . print_r($results, true) . "</pre>";
        
    } catch (Exception $e) {
        echo "<p style='color:red;font-weight:bold;'>❌ Exceção: " . $e->getMessage() . "</p>";
    }
    
    echo "</div>";
}

echo "<hr>";
echo "<h2>📊 Próximos Passos</h2>";
echo "<ol>";
echo "<li>Verifique o <strong>Activity Log</strong> (Utilities > System > Activity Log) procurando por <code>Hook Inter:</code></li>";
echo "<li>Se não aparecer nenhum log, o hook NÃO está sendo carregado pelo WHMCS</li>";
echo "<li>Se aparecer logs mas o e-mail não for customizado, pode ser um problema de template</li>";
echo "<li>Use o hook de debug (<code>debug_email_templates.php</code>) para ver qual template está sendo usado</li>";
echo "</ol>";

echo "<p style='color:#666;font-size:12px;margin-top:30px;'>";
echo "💡 <strong>Dica:</strong> Para ver TODOS os e-mails sendo enviados, verifique o arquivo <code>includes/hooks/debug_email_templates.php</code><br>";
echo "Ele registrará todos os templates de e-mail no Activity Log.";
echo "</p>";

