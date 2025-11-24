<?php
/**
 * Gera PDF do Boleto Inter usando TCPDF
 * Similar ao modelo do Iugu, mas para Banco Inter
 */

if (!defined("WHMCS")) {
    die("This file cannot be accessed directly");
}

use WHMCS\Database\Capsule;

// Buscar dados da cobrança Inter
$cobranca = Capsule::table('mod_inter_cobrancas')
    ->where('invoiceid', $invoiceid)
    ->first();

if (!$cobranca || empty($cobranca->linha_digitavel)) {
    // Se não tiver cobrança, usar PDF nativo
    include ROOTDIR . '/templates/' . $GLOBALS['CONFIG']['Template'] . '/invoicepdf_nativo.tpl';
    exit;
}

// Buscar dados do cliente
$client = Capsule::table('tblclients')->where('id', $invoice->userid)->first();
$clientsdetails = [];
if ($client) {
    $clientsdetails = [
        'firstname' => $client->firstname ?? '',
        'lastname' => $client->lastname ?? '',
        'companyname' => $client->companyname ?? '',
        'address1' => $client->address1 ?? '',
        'address2' => $client->address2 ?? '',
        'city' => $client->city ?? '',
        'state' => $client->state ?? '',
        'postcode' => $client->postcode ?? '',
        'country' => $client->country ?? '',
    ];
}

// Incluir TCPDF
require_once ROOTDIR . '/vendor/tecnickcom/tcpdf/tcpdf.php';

// Criar novo PDF
$pdf = new TCPDF(PDF_PAGE_ORIENTATION, PDF_UNIT, PDF_PAGE_FORMAT, true, 'UTF-8', false);

// Configurações do documento
$pdf->SetCreator('WHMCS - Banco Inter');
$pdf->SetAuthor('Boahost');
$pdf->SetTitle('Boleto Inter - Fatura #' . $invoiceid);
$pdf->SetSubject('Boleto de Pagamento');

// Remover header e footer padrão
$pdf->setPrintHeader(false);
$pdf->setPrintFooter(false);

// Adicionar página
$pdf->AddPage();

// Configurar fonte
$pdf->SetFont('helvetica', '', 10);

// Cores
$corLaranja = array(255, 122, 0); // #FF7A00 (cor do Inter)
$corCinza = array(239, 239, 239);
$corBranco = array(255, 255, 255);

// ===== HEADER =====
$pdf->SetFillColor($corLaranja[0], $corLaranja[1], $corLaranja[2]);
$pdf->SetTextColor(255, 255, 255);
$pdf->SetFont('helvetica', 'B', 18);
$pdf->Cell(0, 20, 'BANCO INTER', 0, 1, 'C', true);

$pdf->Ln(5);

// ===== LINHA DIGITÁVEL =====
$pdf->SetTextColor(0, 0, 0);
$pdf->SetFont('helvetica', 'B', 10);
$pdf->Cell(0, 6, 'LINHA DIGITÁVEL', 0, 1, 'L');
$pdf->SetFont('courier', 'B', 14);
$pdf->Cell(0, 10, $cobranca->linha_digitavel ?? '', 0, 1, 'L');
$pdf->Ln(5);

// ===== SEÇÃO PIX COM QR CODE =====
if (!empty($cobranca->qr_code)) {
    $pdf->SetFillColor($corCinza[0], $corCinza[1], $corCinza[2]);
    $pdf->SetFont('helvetica', 'B', 12);
    $pdf->Cell(0, 8, 'PAGUE SUA COBRANÇA VIA PIX, O RECEBIMENTO É INSTANTÂNEO.', 0, 1, 'L', true);
    $pdf->Ln(3);
    
    $pdf->SetFont('helvetica', '', 10);
    $pdf->Cell(0, 6, 'Leia o QR Code no seu celular.', 0, 1, 'L');
    $pdf->Ln(5);
    
    // Gerar QR Code usando Google Charts API (mais confiável)
    $qrCodeUrl = 'https://chart.googleapis.com/chart?chs=150x150&cht=qr&chl=' . urlencode($cobranca->qr_code);
    
    // Tentar baixar e inserir o QR Code
    $qrCodeImage = @file_get_contents($qrCodeUrl);
    if ($qrCodeImage) {
        $tempQrFile = sys_get_temp_dir() . '/qr_inter_' . $invoiceid . '_' . time() . '.png';
        @file_put_contents($tempQrFile, $qrCodeImage);
        if (file_exists($tempQrFile)) {
            $pdf->Image($tempQrFile, 15, $pdf->GetY(), 50, 50, 'PNG');
            @unlink($tempQrFile);
        }
    }
    
    $pdf->Ln(55);
    
    // PIX Copia e Cola
    $pdf->SetFont('helvetica', 'B', 9);
    $pdf->Cell(0, 5, 'PIX COPIA E COLA:', 0, 1, 'L');
    $pdf->SetFont('courier', '', 7);
    $pdf->MultiCell(0, 3, $cobranca->qr_code, 0, 'L');
    $pdf->Ln(5);
}

// Linha separadora
$pdf->SetDrawColor(200, 200, 200);
$pdf->Line(15, $pdf->GetY(), 195, $pdf->GetY());
$pdf->Ln(5);

// ===== INFORMAÇÕES DO BOLETO =====
$pdf->SetFont('helvetica', 'B', 10);
$pdf->Cell(0, 6, 'BENEFICIÁRIO', 0, 1, 'L');
$pdf->SetFont('helvetica', '', 9);

// Buscar informações da empresa do WHMCS
$companyName = $GLOBALS['CONFIG']['CompanyName'] ?? 'Boahost';
$companyTaxId = $GLOBALS['CONFIG']['TaxID'] ?? '';
$companyAddress = $GLOBALS['CONFIG']['Address'] ?? '';

$pdf->Cell(0, 4, $companyName, 0, 1, 'L');
if ($companyTaxId) {
    $pdf->Cell(0, 4, 'CNPJ: ' . $companyTaxId, 0, 1, 'L');
}
if ($companyAddress) {
    $pdf->Cell(0, 4, 'Endereço: ' . $companyAddress, 0, 1, 'L');
}

$pdf->Ln(3);

// ===== PAGADOR =====
$pdf->SetFont('helvetica', 'B', 10);
$pdf->Cell(0, 6, 'PAGADOR', 0, 1, 'L');
$pdf->SetFont('helvetica', '', 9);

$pagadorNome = ($clientsdetails['firstname'] ?? '') . ' ' . ($clientsdetails['lastname'] ?? '');
if (!empty($clientsdetails['companyname'])) {
    $pagadorNome = $clientsdetails['companyname'];
}
$pdf->Cell(0, 4, trim($pagadorNome), 0, 1, 'L');

if (!empty($clientsdetails['address1'])) {
    $endereco = $clientsdetails['address1'];
    if (!empty($clientsdetails['address2'])) {
        $endereco .= ', ' . $clientsdetails['address2'];
    }
    if (!empty($clientsdetails['city'])) {
        $endereco .= ', ' . $clientsdetails['city'];
    }
    if (!empty($clientsdetails['state'])) {
        $endereco .= ' - ' . $clientsdetails['state'];
    }
    if (!empty($clientsdetails['postcode'])) {
        $endereco .= ', ' . $clientsdetails['postcode'];
    }
    $pdf->Cell(0, 4, $endereco, 0, 1, 'L');
}

$pdf->Ln(5);

// ===== DADOS DO BOLETO =====
$pdf->SetFillColor($corCinza[0], $corCinza[1], $corCinza[2]);

// Tabela com dados
$pdf->SetFont('helvetica', 'B', 9);
$pdf->Cell(60, 6, 'VENCIMENTO', 1, 0, 'L', true);
$pdf->Cell(60, 6, 'VALOR DO DOCUMENTO', 1, 0, 'L', true);
$pdf->Cell(60, 6, 'NOSSO NÚMERO', 1, 1, 'L', true);

$pdf->SetFont('helvetica', '', 9);
$vencimento = !empty($invoice->duedate) ? date('d/m/Y', strtotime($invoice->duedate)) : 'N/A';
$valor = 'R$ ' . number_format($invoice->total, 2, ',', '.');
$nossoNumero = $cobranca->nosso_numero ?? 'N/A';

$pdf->Cell(60, 6, $vencimento, 1, 0, 'L');
$pdf->Cell(60, 6, $valor, 1, 0, 'L');
$pdf->Cell(60, 6, $nossoNumero, 1, 1, 'L');

$pdf->Ln(5);

// ===== LOCAL DE PAGAMENTO =====
$pdf->SetFont('helvetica', 'B', 9);
$pdf->Cell(0, 5, 'LOCAL DE PAGAMENTO', 0, 1, 'L');
$pdf->SetFont('helvetica', '', 9);
$pdf->Cell(0, 5, 'Pagável em qualquer banco ou lotérica.', 0, 1, 'L');

$pdf->Ln(5);

// ===== LINHA DIGITÁVEL (REPETIDA) =====
$pdf->SetFont('helvetica', 'B', 9);
$pdf->Cell(0, 5, 'LINHA DIGITÁVEL', 0, 1, 'L');
$pdf->SetFont('courier', 'B', 12);
$pdf->Cell(0, 8, $cobranca->linha_digitavel ?? '', 0, 1, 'L');

// Rodapé
$pdf->SetY(-15);
$pdf->SetFont('helvetica', 'I', 8);
$pdf->SetTextColor(128, 128, 128);
$pdf->Cell(0, 10, 'Gerado em ' . date('d/m/Y H:i:s'), 0, 0, 'C');

// Sempre gerar PDF como string primeiro
$pdfContent = $pdf->Output('', 'S');

// Verificar se é acesso direto via navegador (visualização)
// e se podemos enviar headers (não foram enviados e não há output buffering)
$isDirectBrowserAccess = (
    php_sapi_name() !== 'cli' 
    && isset($_SERVER['REQUEST_METHOD']) 
    && $_SERVER['REQUEST_METHOD'] === 'GET'
    && (isset($_GET['id']) || isset($_GET['invoiceid']))
    && !headers_sent()
    && ob_get_level() == 0
);

if ($isDirectBrowserAccess) {
    // Acesso direto via navegador - enviar headers e PDF
    header('Content-Type: application/pdf');
    header('Content-Disposition: inline; filename="boleto-inter-' . $invoiceid . '.pdf"');
    header('Content-Length: ' . strlen($pdfContent));
    header('Cache-Control: private, max-age=0, must-revalidate');
    header('Pragma: public');
    echo $pdfContent;
    exit;
} else {
    // Geração para email ou output buffering ativo
    // Apenas fazer echo - o WHMCS captura via output buffering
    echo $pdfContent;
    exit;
}

