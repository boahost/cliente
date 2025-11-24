<?php
/**
 * Gera link para download do boleto Inter
 * Este arquivo será usado como URL do boleto
 */
if (realpath(__FILE__) !== realpath($_SERVER['SCRIPT_FILENAME'])) {
    return;
}

// Carrega o ambiente do WHMCS
// De includes/hooks/ para a raiz: sobe 2 níveis
require_once dirname(dirname(__DIR__)) . '/init.php';

use WHMCS\Database\Capsule;


// Pega o ID da fatura da URL
$invoiceId = isset($_GET['invoice']) ? (int) $_GET['invoice'] : 0;

if ($invoiceId <= 0) {
    die("ID da fatura não fornecido");
}

// Buscar cobrança no módulo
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
$fileName = $invoice && !empty($invoice->invoicenum)
    ? "boleto-fatura-{$invoice->invoicenum}.pdf"
    : "boleto-fatura-{$invoiceId}.pdf";

// Decodificar PDF
$pdfContent = base64_decode($cobranca->pdf_base64);

if (!$pdfContent) {
    die("Erro ao decodificar PDF");
}

// Enviar cabeçalhos corretos
header('Content-Type: application/pdf');
header('Content-Disposition: inline; filename="' . $fileName . '"');
header('Accept-Ranges: bytes');
header('Content-Length: ' . strlen($pdfContent));
header('Cache-Control: private, max-age=0, must-revalidate');
header('Pragma: public');

// Exibir PDF
echo $pdfContent;
exit;
