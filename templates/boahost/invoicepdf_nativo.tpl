<?php

use WHMCS\Database\Capsule;

// ===== VERIFICAR SE É FATURA INTER E GERAR MINI BOLETO =====
if (strtolower($paymentmodule) == "inter" && $status == "Unpaid") {
    // Buscar dados da cobrança Inter
    $cobranca = Capsule::table('mod_inter_cobrancas')
        ->where('invoiceid', $invoiceid)
        ->first();
    
    // Buscar dados da fatura para pegar o valor total
    $invoice = Capsule::table('tblinvoices')
        ->where('id', $invoiceid)
        ->first();
    
    $totalInvoice = $invoice ? $invoice->total : 0;
    
    // Buscar dados do cliente
    $client = Capsule::table('tblclients')
        ->where('id', $invoice->userid)
        ->first();
    
    if ($cobranca && !empty($cobranca->linha_digitavel)) {
        // Limpar todas as páginas existentes e começar do zero
        $numPages = $pdf->getNumPages();
        for ($i = $numPages; $i > 0; $i--) {
            $pdf->deletePage($i);
        }
        
        // Configurações do documento
        $pdf->SetCreator('WHMCS - Banco Inter');
        $pdf->SetAuthor('Boahost');
        $pdf->SetTitle('Boleto Inter - Fatura #' . $invoiceid);
        $pdf->SetSubject('Boleto de Pagamento');
        
        // Remover header e footer padrão
        $pdf->setPrintHeader(false);
        $pdf->setPrintFooter(false);
        
        // Adicionar nova página
        $pdf->AddPage();
        
        // Configurar fonte
        $pdf->SetFont('helvetica', '', 10);
        
        // Cores (estilo Iugu)
        $corCinza = array(204, 204, 204);
        $corCinzaClaro = array(239, 239, 239);
        
        // ===== LAYOUT ESTILO IUGU =====
        
        // HEADER - Logo Inter + Código Banco + Linha Digitável
        // Logo Inter (simulada com retângulo laranja + texto branco)
        $pdf->SetFillColor(255, 122, 0); // Laranja Inter
        $pdf->Rect(15, 15, 35, 9, 'F');
        $pdf->SetTextColor(255, 255, 255);
        $pdf->SetFont('helvetica', 'B', 14);
        $pdf->SetXY(15, 15.5);
        $pdf->Cell(35, 9, 'inter', 0, 0, 'C');
        $pdf->SetTextColor(0, 0, 0);
        
        // Separador vertical
        $pdf->Line(52, 16, 52, 23);
        
        // Código do Banco
        $pdf->SetFont('helvetica', 'B', 16);
        $pdf->SetXY(54, 15.5);
        $pdf->Cell(20, 9, '077-9', 0, 0, 'C');
        
        // Linha Digitável (lado direito)
        $pdf->SetFont('courier', 'B', 10);
        $pdf->SetXY(76, 17);
        $pdf->Cell(0, 6, $cobranca->linha_digitavel ?? '', 0, 1, 'R');
        
        $pdf->Ln(2);
        
        // Tabela principal com 3 colunas (estilo Iugu)
        $pdf->SetDrawColor($corCinza[0], $corCinza[1], $corCinza[2]);
        $pdf->SetLineWidth(0.3);
        
        // Linha 1: LOCAL DE PAGAMENTO + VENCIMENTO
        $pdf->SetFont('helvetica', '', 7);
        $pdf->SetFillColor($corCinzaClaro[0], $corCinzaClaro[1], $corCinzaClaro[2]);
        $pdf->Cell(130, 5, 'LOCAL DE PAGAMENTO', 1, 0, 'L', true);
        $pdf->Cell(60, 5, 'VENCIMENTO', 1, 1, 'L', true);
        
        $pdf->SetFont('helvetica', '', 9);
        $vencimento = !empty($duedate) ? date('d/m/Y', strtotime($duedate)) : 'N/A';
        $pdf->Cell(130, 6, 'Pagável em qualquer banco ou lotérica.', 1, 0, 'L');
        $pdf->Cell(60, 6, $vencimento, 1, 1, 'R');
        
        // Linha 2: BENEFICIÁRIO + AGÊNCIA/CÓDIGO BENEFICIÁRIO
        $pdf->SetFont('helvetica', '', 7);
        $pdf->SetFillColor($corCinzaClaro[0], $corCinzaClaro[1], $corCinzaClaro[2]);
        $pdf->Cell(130, 5, 'BENEFICIÁRIO', 1, 0, 'L', true);
        $pdf->Cell(60, 5, 'SACADOR/AVALISTA', 1, 1, 'L', true);
        
        $pdf->SetFont('helvetica', '', 8);
        $pdf->Cell(130, 6, '30.519.157/0001-99 - JOSE ALVES DE SOUZA JUNIOR 05312755150', 1, 0, 'L');
        $pdf->Cell(60, 6, '', 1, 1, 'R');
        
        // INSTRUÇÕES + PIX
        $pdf->SetFont('helvetica', '', 7);
        $pdf->SetFillColor($corCinzaClaro[0], $corCinzaClaro[1], $corCinzaClaro[2]);
        
        // Verificar se tem PIX
        if (!empty($cobranca->qr_code)) {
            // Com PIX - 2 colunas
            $pdf->Cell(100, 5, 'INSTRUÇÕES', 1, 0, 'L', true);
            $pdf->Cell(30, 5, 'PIX', 1, 0, 'C', true);
            $pdf->Cell(60, 5, 'VALOR DO DOCUMENTO', 1, 1, 'L', true);
            
            // Conteúdo
            $pdf->SetFont('helvetica', '', 8);
            $yStart = $pdf->GetY();
            
            // Instruções (lado esquerdo)
            $pdf->SetXY(15, $yStart);
            $instrucoes = "Após o vencimento cobrar: Multa por atraso \nNão receber após o dia " . date('d/m/Y', strtotime($duedate));
            $pdf->MultiCell(100, 4, $instrucoes, 1, 'L', false, 0);
            
            // QR Code PIX (centro) - USANDO TCPDF NATIVO COM MÁXIMA QUALIDADE
            $yQr = $yStart;
            $pdf->SetXY(115, $yQr);
            // Estilo para QR Code mais nítido
            $style = array(
                'border' => 0,
                'vpadding' => 0,
                'hpadding' => 0,
                'fgcolor' => array(0,0,0), // Preto sólido
                'bgcolor' => array(255,255,255), // Branco sólido
                'module_width' => 1,
                'module_height' => 1
            );
            // Usar write2DBarcode do TCPDF com correção de erro HIGH
            $pdf->write2DBarcode($cobranca->qr_code, 'QRCODE,H', 116, $yQr + 1, 29, 29, $style, 'N');
            
            // Valor do documento (lado direito) - COM ALINHAMENTO CORRETO
            $heightInstrucoes = 30; // Mesma altura das instruções
            $pdf->SetXY(145, $yStart);
            $pdf->SetFont('helvetica', 'B', 14);
            $valor = 'R$ ' . number_format($totalInvoice, 2, ',', '.');
            $pdf->Cell(60, $heightInstrucoes, $valor, 1, 1, 'C');
            
        } else {
            // Sem PIX - layout normal
            $pdf->Cell(130, 5, 'INSTRUÇÕES', 1, 0, 'L', true);
            $pdf->Cell(60, 5, 'VALOR DO DOCUMENTO', 1, 1, 'L', true);
            
            $pdf->SetFont('helvetica', '', 8);
            $yStart = $pdf->GetY();
            $pdf->SetXY(15, $yStart);
            $instrucoes = "Após o vencimento cobrar: Multa por atraso de R\$ 0,08\nNão receber após o dia " . date('d/m/Y', strtotime($duedate));
            $pdf->MultiCell(130, 15, $instrucoes, 1, 'L', false, 0);
            
            $pdf->SetXY(145, $yStart);
            $pdf->SetFont('helvetica', 'B', 14);
            $valor = 'R$ ' . number_format($totalInvoice, 2, ',', '.');
            $pdf->Cell(60, 15, $valor, 1, 1, 'C');
        }
        
        // CLIENTE
        $pdf->SetFont('helvetica', '', 7);
        $pdf->SetFillColor($corCinzaClaro[0], $corCinzaClaro[1], $corCinzaClaro[2]);
        $pdf->Cell(0, 5, 'CLIENTE', 1, 1, 'L', true);
        
        $pdf->SetFont('helvetica', '', 8);
        
        // Montar nome completo do cliente com CPF/CNPJ em uma linha única
        $pagadorNome = trim($client->firstname . ' ' . $client->lastname);
        
        // Se tiver empresa, adicionar também
        if (!empty($client->companyname)) {
            if (!empty($pagadorNome)) {
                $pagadorNome = $client->companyname . ' - ' . $pagadorNome;
            } else {
                $pagadorNome = $client->companyname;
            }
        }
        
        // Adicionar CPF/CNPJ se existir (tudo em uma linha)
        if (!empty($client->tax_id)) {
            $pagadorNome .= ' - CPF/CNPJ: ' . $client->tax_id;
        }
        
        $pdf->Cell(0, 5, $pagadorNome, 1, 1, 'L');
        
        // Endereço completo
        if (!empty($client->address1)) {
            $endereco = $client->address1;
            if (!empty($client->address2)) {
                $endereco .= ', ' . $client->address2;
            }
            $pdf->Cell(0, 4, $endereco, 0, 1, 'L');
        }
        
        // Cidade, Estado e CEP
        if (!empty($client->city)) {
            $cidadeEstado = $client->city . ', ' . $client->state . ' - CEP: ' . $client->postcode;
            $pdf->Cell(0, 4, $cidadeEstado, 0, 1, 'L');
        }
        
        // Email
        if (!empty($client->email)) {
            $pdf->Cell(0, 4, 'Email: ' . $client->email, 0, 1, 'L');
        }
        
        // Telefone
        $telefone = '';
        if (!empty($client->phonenumber)) {
            $telefone = 'Tel: ' . $client->phonenumber;
        }
        if (!empty($telefone)) {
            $pdf->Cell(0, 4, $telefone, 0, 1, 'L');
        }
        
        $pdf->Ln(1);
        
        // CÓDIGO DE BARRAS - COM ALTA QUALIDADE
        if (!empty($cobranca->linha_digitavel)) {
            // Limpar linha digitável: remover TODOS os caracteres não numéricos
            $barcodeData = preg_replace('/[^0-9]/', '', $cobranca->linha_digitavel);
            
            // Garantir que são apenas números e tem pelo menos 2 dígitos
            if (ctype_digit($barcodeData) && strlen($barcodeData) >= 2) {
                // Estilo para código de barras mais nítido (similar ao QR Code)
                $styleBarcode = array(
                    'position' => 'C',
                    'align' => 'C',
                    'stretch' => false,
                    'fitwidth' => true,
                    'cellfitalign' => '',
                    'border' => false,
                    'hpadding' => 'auto',
                    'vpadding' => 'auto',
                    'fgcolor' => array(0,0,0), // Preto sólido
                    'bgcolor' => array(255,255,255), // Branco sólido
                    'text' => false,
                    'font' => 'helvetica',
                    'fontsize' => 8,
                    'stretchtext' => 4
                );
                
                // Usar I25 (Interleaved 2 of 5) - padrão oficial para boletos brasileiros
                // I25 requer número par de dígitos
                $barcodeType = 'I25';
                $barcodeValue = $barcodeData;
                
                // Garantir número par de dígitos (requisito do I25)
                if (strlen($barcodeData) % 2 != 0) {
                    // Se for ímpar, adicionar zero à esquerda
                    $barcodeValue = '0' . $barcodeData;
                }
                
                // Gerar código de barras com altura maior (20mm) e largura de barra padrão (0.4mm)
                // I25 é o formato padrão para boletos bancários brasileiros (FEBRABAN)
                // Largura 0.4mm é o padrão recomendado para leitura em bancos e lotéricas
                $pdf->write1DBarcode($barcodeValue, $barcodeType, '', '', '', 20, 0.4, $styleBarcode, 'N');
            }
        }
        
        // Rodapé
        $pdf->SetY(-15);
        $pdf->SetFont('helvetica', 'I', 8);
        $pdf->SetTextColor(128, 128, 128);
        $pdf->Cell(0, 10, 'Boleto gerado em ' . date('d/m/Y \à\s H:i:s'), 0, 0, 'C');
        
        // Não continuar com o PDF nativo - o WHMCS vai gerar o PDF automaticamente
        return;
    }
}
// ===== FIM DA LÓGICA INTER =====

# Logo
$logoFilename = 'placeholder.png';
if (file_exists(ROOTDIR . '/assets/img/logo.png')) {
    $logoFilename = 'logo.png';
} elseif (file_exists(ROOTDIR . '/assets/img/logo.jpg')) {
    $logoFilename = 'logo.jpg';
}
$pdf->Image(ROOTDIR . '/assets/img/' . $logoFilename, 15, 25, 75);

# Invoice Status
$pdf->SetXY(0, 0);
$pdf->SetFont($pdfFont, 'B', 28);
$pdf->SetTextColor(255);
$pdf->SetLineWidth(0.75);
$pdf->StartTransform();
$pdf->Rotate(-35, 100, 225);
if ($status == 'Draft') {
    $pdf->SetFillColor(200);
    $pdf->SetDrawColor(140);
} elseif ($status == 'Paid') {
    $pdf->SetFillColor(151, 223, 74);
    $pdf->SetDrawColor(110, 192, 70);
} elseif ($status == 'Cancelled') {
    $pdf->SetFillColor(200);
    $pdf->SetDrawColor(140);
} elseif ($status == 'Refunded') {
    $pdf->SetFillColor(131, 182, 218);
    $pdf->SetDrawColor(91, 136, 182);
} elseif ($status == 'Collections') {
    $pdf->SetFillColor(3, 3, 2);
    $pdf->SetDrawColor(127);
} else {
    $pdf->SetFillColor(223, 85, 74);
    $pdf->SetDrawColor(171, 49, 43);
}
if ($status == 'Payment Pending'){
$pdf->Cell(100, 18, strtoupper(Lang::trans('invoices' . str_replace(' ', '', $status))), 'TB', 0, 'C', '1');
} else {
$pdf->Cell(100, 18, strtoupper(Lang::trans('invoices' . strtolower($status))), 'TB', 0, 'C', '1');
}
$pdf->StopTransform();
$pdf->SetTextColor(0);

# Company Details
$pdf->SetXY(15, 42);
$pdf->SetFont($pdfFont, '', 13);
foreach ($companyaddress as $addressLine) {
    $pdf->Cell(180, 4, trim($addressLine), 0, 1, 'R');
    $pdf->SetFont($pdfFont, '', 9);
}
if ($taxCode) {
    $pdf->Cell(180, 4, $taxIdLabel . ': ' . trim($taxCode), 0, 1, 'R');
}
$pdf->Ln(5);

# Header Bar

/**
 * Invoice header
 *
 * You can optionally define a header/footer in a way that is repeated across page breaks.
 * For more information, see https://docs.whmcs.com/PDF_Invoice#Header.2FFooter
 */

$pdf->SetFont($pdfFont, 'B', 15);
$pdf->SetFillColor(239);
$pdf->Cell(0, 8, $pagetitle, 0, 1, 'L', '1');
$pdf->SetFont($pdfFont, '', 10);
$pdf->Cell(0, 6, Lang::trans('invoicesdatecreated') . ': ' . $datecreated, 0, 1, 'L', '1');
$pdf->Cell(0, 6, Lang::trans('invoicesdatedue') . ': ' . $duedate, 0, 1, 'L', '1');
$pdf->Ln(10);

$startpage = $pdf->GetPage();

# Clients Details
$addressypos = $pdf->GetY();
$pdf->SetFont($pdfFont, 'B', 10);
$pdf->Cell(0, 4, Lang::trans('invoicesinvoicedto'), 0, 1);
$pdf->SetFont($pdfFont, '', 9);
if ($clientsdetails["companyname"]) {
    $pdf->Cell(0, 4, $clientsdetails["companyname"], 0, 1, 'L');
    $pdf->Cell(0, 4, Lang::trans('invoicesattn') . ': ' . $clientsdetails["firstname"] . ' ' . $clientsdetails["lastname"], 0, 1, 'L');
} else {
    $pdf->Cell(0, 4, $clientsdetails["firstname"] . " " . $clientsdetails["lastname"], 0, 1, 'L');
}
$pdf->Cell(0, 4, $clientsdetails["address1"], 0, 1, 'L');
if ($clientsdetails["address2"]) {
    $pdf->Cell(0, 4, $clientsdetails["address2"], 0, 1, 'L');
}
$pdf->Cell(0, 4, $clientsdetails["city"] . ", " . $clientsdetails["state"] . ", " . $clientsdetails["postcode"], 0, 1, 'L');
$pdf->Cell(0, 4, $clientsdetails["country"], 0, 1, 'L');
if (array_key_exists('tax_id', $clientsdetails) && $clientsdetails['tax_id']) {
    $pdf->Cell(0, 4, $taxIdLabel . ': ' . $clientsdetails['tax_id'], 0, 1, 'L');
}
if ($customfields) {
    $pdf->Ln();
    foreach ($customfields as $customfield) {
        $pdf->Cell(0, 4, $customfield['fieldname'] . ': ' . $customfield['value'], 0, 1, 'L');
    }
}
$pdf->Ln(10);

# Invoice Items
$tblhtml = '<table width="100%" bgcolor="#ccc" cellspacing="1" cellpadding="2" border="0">
    <tr height="30" bgcolor="#efefef" style="font-weight:bold;text-align:center;">
        <td width="80%">' . Lang::trans('invoicesdescription') . '</td>
        <td width="20%">' . Lang::trans('quotelinetotal') . '</td>
    </tr>';
foreach ($invoiceitems as $item) {
    $tblhtml .= '
    <tr bgcolor="#fff">
        <td align="left">' . nl2br($item['description']) . '<br /></td>
        <td align="center">' . $item['amount'] . '</td>
    </tr>';
}
$tblhtml .= '
    <tr height="30" bgcolor="#efefef" style="font-weight:bold;">
        <td align="right">' . Lang::trans('invoicessubtotal') . '</td>
        <td align="center">' . $subtotal . '</td>
    </tr>';
if ($taxname) {
    $tblhtml .= '
    <tr height="30" bgcolor="#efefef" style="font-weight:bold;">
        <td align="right">' . $taxrate . '% ' . $taxname . '</td>
        <td align="center">' . $tax . '</td>
    </tr>';
}
if ($taxname2) {
    $tblhtml .= '
    <tr height="30" bgcolor="#efefef" style="font-weight:bold;">
        <td align="right">' . $taxrate2 . '% ' . $taxname2 . '</td>
        <td align="center">' . $tax2 . '</td>
    </tr>';
}
$tblhtml .= '
    <tr height="30" bgcolor="#efefef" style="font-weight:bold;">
        <td align="right">' . Lang::trans('invoicescredit') . '</td>
        <td align="center">' . $credit . '</td>
    </tr>
    <tr height="30" bgcolor="#efefef" style="font-weight:bold;">
        <td align="right">' . Lang::trans('invoicestotal') . '</td>
        <td align="center">' . $total . '</td>
    </tr>
</table>';

$pdf->writeHTML($tblhtml, true, false, false, false, '');

$pdf->Ln(5);

# Transactions
$pdf->SetFont($pdfFont, 'B', 12);
$pdf->Cell(0, 4, Lang::trans('invoicestransactions'), 0, 1);

$pdf->Ln(5);

$pdf->SetFont($pdfFont, '', 9);

$tblhtml = '<table width="100%" bgcolor="#ccc" cellspacing="1" cellpadding="2" border="0">
    <tr height="30" bgcolor="#efefef" style="font-weight:bold;text-align:center;">
        <td width="25%">' . Lang::trans('invoicestransdate') . '</td>
        <td width="25%">' . Lang::trans('invoicestransgateway') . '</td>
        <td width="30%">' . Lang::trans('invoicestransid') . '</td>
        <td width="20%">' . Lang::trans('invoicestransamount') . '</td>
    </tr>';

if (!count($transactions)) {
    $tblhtml .= '
    <tr bgcolor="#fff">
        <td colspan="4" align="center">' . Lang::trans('invoicestransnonefound') . '</td>
    </tr>';
} else {
    foreach ($transactions AS $trans) {
        $tblhtml .= '
        <tr bgcolor="#fff">
            <td align="center">' . $trans['date'] . '</td>
            <td align="center">' . $trans['gateway'] . '</td>
            <td align="center">' . $trans['transid'] . '</td>
            <td align="center">' . $trans['amount'] . '</td>
        </tr>';
    }
}
$tblhtml .= '
    <tr height="30" bgcolor="#efefef" style="font-weight:bold;">
        <td colspan="3" align="right">' . Lang::trans('invoicesbalance') . '</td>
        <td align="center">' . $balance . '</td>
    </tr>
</table>';

$pdf->writeHTML($tblhtml, true, false, false, false, '');

# Notes
if ($notes) {
    $pdf->Ln(5);
    $pdf->SetFont($pdfFont, '', 8);
    $pdf->MultiCell(170, 5, Lang::trans('invoicesnotes') . ': ' . $notes);
}

# Generation Date
$pdf->SetFont($pdfFont, '', 8);
$pdf->Ln(5);
$pdf->Cell(180, 4, Lang::trans('invoicepdfgenerated') . ' ' . getTodaysDate(1), '', '', 'C');

/**
 * Invoice footer
 */
