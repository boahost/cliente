<?php
/**
 * Serve o PDF do Boleto Inter
 */

use WHMCS\Database\Capsule;

require_once 'init.php';

$invoiceId = $_GET['id'] ?? $_GET['invoice'] ?? 0;

if (!$invoiceId) {
    die('Invoice ID não informado');
}

// Buscar boleto do Inter
$boletoInter = Capsule::table('mod_inter_cobrancas')
    ->where('invoiceid', $invoiceId)
    ->first();

if (!$boletoInter || empty($boletoInter->pdf_base64)) {
    die('Boleto não encontrado ou não disponível');
}

// Decodificar PDF
$pdfContent = base64_decode($boletoInter->pdf_base64);

if (!$pdfContent || strlen($pdfContent) == 0) {
    die('Erro ao decodificar PDF');
}

// Servir o PDF
header('Content-Type: application/pdf');
header('Content-Disposition: inline; filename="Boleto-Inter-Fatura-' . $invoiceId . '.pdf"');
header('Content-Length: ' . strlen($pdfContent));
header('Cache-Control: private, max-age=0, must-revalidate');
header('Pragma: public');

echo $pdfContent;
exit;

