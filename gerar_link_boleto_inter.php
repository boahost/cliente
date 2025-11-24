<?php
/**
 * Gera link para download do boleto Inter
 * Este arquivo será usado como URL do boleto
 */

require_once __DIR__ . '/init.php';

use WHMCS\Database\Capsule;

$invoiceId = $_GET['invoice'] ?? null;

if (!$invoiceId) {
    die("ID da fatura não fornecido");
}

// Buscar cobrança
$cobranca = Capsule::table('mod_inter_cobrancas')
    ->where('invoiceid', $invoiceId)
    ->first();

if (!$cobranca) {
    die("Cobrança não encontrada");
}

if (empty($cobranca->pdf_base64)) {
    die("PDF do boleto não disponível");
}

// Buscar número da fatura
$invoice = Capsule::table('tblinvoices')->where('id', $invoiceId)->first();
$fileName = $invoice ? "boleto-fatura-{$invoice->invoicenum}.pdf" : "boleto-fatura-{$invoiceId}.pdf";

// Decodificar e enviar PDF
$pdfContent = base64_decode($cobranca->pdf_base64);

header('Content-Type: application/pdf');
header('Content-Disposition: inline; filename="' . $fileName . '"');
header('Content-Length: ' . strlen($pdfContent));
header('Cache-Control: private, max-age=0, must-revalidate');
header('Pragma: public');

echo $pdfContent;
exit;

