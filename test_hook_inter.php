<?php
/**
 * Teste direto - Simula envio de e-mail Invoice Created
 */

require_once 'init.php';

use WHMCS\Database\Capsule;

echo "<h1>Teste do Hook Inter - EmailPreSend</h1>";
echo "<hr>";

$invoiceId = $_GET['invoice'] ?? 6947;

echo "<p><strong>Invoice ID para teste:</strong> {$invoiceId}</p>";

// Buscar fatura
$invoice = Capsule::table('tblinvoices')->where('id', $invoiceId)->first();

if (!$invoice) {
    die("<p style='color:red;'>❌ Fatura não encontrada!</p>");
}

echo "<p><strong>Gateway:</strong> {$invoice->paymentmethod}</p>";
echo "<p><strong>Total:</strong> R$ " . number_format($invoice->total, 2, ',', '.') . "</p>";

// Simular o array $vars do EmailPreSend
$vars = [
    'messagename' => 'Invoice Created',
    'relid' => $invoiceId,
    'subject' => 'Assunto Original',
    'message' => '<p>Mensagem original da fatura...</p>'
];

echo "<h3>🔍 Testando o hook EmailPreSend...</h3>";

// Executar hooks manualmente
$hooks = run_hook('EmailPreSend', $vars);

echo "<h3>📧 Resultado após hook:</h3>";
echo "<p><strong>Subject:</strong> " . htmlspecialchars($hooks['subject']) . "</p>";
echo "<p><strong>Tamanho da mensagem:</strong> " . strlen($hooks['message']) . " caracteres</p>";

if (strlen($hooks['message']) > 500) {
    echo "<p style='color:green;'>✅ <strong>Hook FUNCIONOU!</strong> A mensagem foi modificada!</p>";
    echo "<h3>Prévia do e-mail:</h3>";
    echo "<div style='border: 2px solid #4caf50; padding: 20px; background: #f5f5f5;'>";
    echo $hooks['message'];
    echo "</div>";
} else {
    echo "<p style='color:red;'>❌ <strong>Hook NÃO funcionou!</strong> A mensagem não foi modificada.</p>";
    echo "<p>Mensagem retornada: " . htmlspecialchars($hooks['message']) . "</p>";
}

echo "<hr>";
echo "<h3>🔧 Debug Info:</h3>";
echo "<pre>";
echo "Hook file exists: " . (file_exists(__DIR__ . '/includes/hooks/inter_email_invoice.php') ? 'YES' : 'NO') . "\n";
echo "Hook file size: " . filesize(__DIR__ . '/includes/hooks/inter_email_invoice.php') . " bytes\n";
echo "Hook file permissions: " . substr(sprintf('%o', fileperms(__DIR__ . '/includes/hooks/inter_email_invoice.php')), -4) . "\n";
echo "</pre>";

