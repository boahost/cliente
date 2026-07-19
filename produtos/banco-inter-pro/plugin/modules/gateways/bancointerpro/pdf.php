<?php
/**
 * PDF fallback do boleto Banco Inter.
 *
 * Usado apenas enquanto o PDF oficial do Inter ainda não está disponível.
 * Gera um comprovante simples com linha digitável + QR Code PIX (via TCPDF),
 * sem depender de serviços externos.
 */

if (!defined("WHMCS")) {
    die("This file cannot be accessed directly");
}

use WHMCS\Database\Capsule;

/**
 * Renderiza o PDF fallback e retorna o binário (string).
 *
 * @param object $cobranca Linha de mod_bancointerpro_cobrancas
 * @param int    $invoiceid
 * @return string Conteúdo binário do PDF
 */
function bancointerpro_render_pdf_fallback($cobranca, $invoiceid)
{
    require_once ROOTDIR . '/vendor/tecnickcom/tcpdf/tcpdf.php';

    $invoice = Capsule::table('tblinvoices')->where('id', $invoiceid)->first();
    $client  = $invoice ? Capsule::table('tblclients')->where('id', $invoice->userid)->first() : null;

    $laranja = [255, 122, 0];
    $cinza   = [239, 239, 239];

    $pdf = new TCPDF(PDF_PAGE_ORIENTATION, PDF_UNIT, PDF_PAGE_FORMAT, true, 'UTF-8', false);
    $pdf->SetCreator('WHMCS - Banco Inter');
    $pdf->SetAuthor($GLOBALS['CONFIG']['CompanyName'] ?? 'Empresa');
    $pdf->SetTitle('Boleto Inter - Fatura #' . $invoiceid);
    $pdf->setPrintHeader(false);
    $pdf->setPrintFooter(false);
    $pdf->AddPage();

    // Cabeçalho
    $pdf->SetFillColor($laranja[0], $laranja[1], $laranja[2]);
    $pdf->SetTextColor(255, 255, 255);
    $pdf->SetFont('helvetica', 'B', 18);
    $pdf->Cell(0, 18, 'BANCO INTER', 0, 1, 'C', true);
    $pdf->Ln(4);
    $pdf->SetTextColor(0, 0, 0);

    // Beneficiário
    $pdf->SetFont('helvetica', 'B', 10);
    $pdf->Cell(0, 6, 'BENEFICIÁRIO', 0, 1, 'L');
    $pdf->SetFont('helvetica', '', 9);
    $pdf->Cell(0, 4, $GLOBALS['CONFIG']['CompanyName'] ?? 'Empresa', 0, 1, 'L');
    $pdf->Ln(2);

    // Pagador
    if ($client) {
        $nome = trim(($client->firstname ?? '') . ' ' . ($client->lastname ?? ''));
        if (!empty($client->companyname)) {
            $nome = $client->companyname;
        }
        $pdf->SetFont('helvetica', 'B', 10);
        $pdf->Cell(0, 6, 'PAGADOR', 0, 1, 'L');
        $pdf->SetFont('helvetica', '', 9);
        $pdf->Cell(0, 4, $nome, 0, 1, 'L');
        $pdf->Ln(2);
    }

    // Dados do boleto
    $pdf->SetFillColor($cinza[0], $cinza[1], $cinza[2]);
    $pdf->SetFont('helvetica', 'B', 9);
    $pdf->Cell(60, 6, 'VENCIMENTO', 1, 0, 'L', true);
    $pdf->Cell(60, 6, 'VALOR', 1, 0, 'L', true);
    $pdf->Cell(60, 6, 'NOSSO NÚMERO', 1, 1, 'L', true);
    $pdf->SetFont('helvetica', '', 9);
    $venc  = !empty($cobranca->data_vencimento) ? date('d/m/Y', strtotime($cobranca->data_vencimento)) : 'N/A';
    $valor = 'R$ ' . number_format((float) ($cobranca->valor ?? ($invoice->total ?? 0)), 2, ',', '.');
    $pdf->Cell(60, 6, $venc, 1, 0, 'L');
    $pdf->Cell(60, 6, $valor, 1, 0, 'L');
    $pdf->Cell(60, 6, $cobranca->nosso_numero ?? 'N/A', 1, 1, 'L');
    $pdf->Ln(6);

    // Linha digitável
    if (!empty($cobranca->linha_digitavel)) {
        $pdf->SetFont('helvetica', 'B', 10);
        $pdf->Cell(0, 6, 'LINHA DIGITÁVEL', 0, 1, 'L');
        $pdf->SetFont('courier', 'B', 12);
        $pdf->MultiCell(0, 6, $cobranca->linha_digitavel, 0, 'L');
        $pdf->Ln(4);
    }

    // PIX
    if (!empty($cobranca->qr_code)) {
        $pdf->SetFillColor($cinza[0], $cinza[1], $cinza[2]);
        $pdf->SetFont('helvetica', 'B', 11);
        $pdf->Cell(0, 8, 'PAGUE VIA PIX (recebimento instantâneo)', 0, 1, 'L', true);
        $pdf->Ln(2);
        // QR Code nativo do TCPDF
        $style = ['border' => false, 'padding' => 2, 'fgcolor' => [0, 0, 0], 'bgcolor' => [255, 255, 255]];
        $pdf->write2DBarcode($cobranca->qr_code, 'QRCODE,M', 15, $pdf->GetY(), 45, 45, $style);
        $pdf->Ln(48);
        $pdf->SetFont('helvetica', 'B', 9);
        $pdf->Cell(0, 5, 'PIX Copia e Cola:', 0, 1, 'L');
        $pdf->SetFont('courier', '', 8);
        $pdf->MultiCell(0, 4, $cobranca->qr_code, 0, 'L');
    }

    // Rodapé
    $pdf->SetY(-15);
    $pdf->SetFont('helvetica', 'I', 8);
    $pdf->SetTextColor(128, 128, 128);
    $pdf->Cell(0, 10, 'Documento auxiliar gerado em ' . date('d/m/Y H:i:s') . '. Boleto oficial disponível em instantes.', 0, 0, 'C');

    return $pdf->Output('boleto.pdf', 'S');
}
