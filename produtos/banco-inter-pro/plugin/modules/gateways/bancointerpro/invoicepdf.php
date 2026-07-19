<?php
/**
 * Renderiza o boleto Banco Inter DENTRO do objeto $pdf (TCPDF) do WHMCS,
 * em layout configurável (white-label). Usado por templates/<tema>/invoicepdf.tpl
 * quando a fatura é do gateway "inter" e está Unpaid.
 *
 * Contexto (variáveis em escopo, vindas do WHMCS): $pdf, $invoiceid, $status,
 * $paymentmodule, $pdfFont, $CONFIG.
 */

if (!defined("WHMCS")) {
    die("This file cannot be accessed directly");
}

use WHMCS\Database\Capsule;

require_once __DIR__ . '/functions.php';

$cob = bancointerpro_get_cobranca($invoiceid);

// Emissão assíncrona: se ainda não veio a linha digitável, tenta atualizar 1x.
if ($cob && empty($cob->linha_digitavel) && !empty($cob->codigo_solicitacao)
    && !bancointerpro_status_final($cob->status)) {
    bancointerpro_atualizar_dados_cobranca($invoiceid, $cob->codigo_solicitacao);
    $cob = bancointerpro_get_cobranca($invoiceid);
}

// Sem boleto pronto (linha digitável) -> cai no PDF nativo da fatura.
if (!$cob || empty($cob->linha_digitavel)) {
    include ROOTDIR . '/templates/' . $CONFIG['Template'] . '/invoicepdf_nativo.tpl';
    return;
}

$invoice = Capsule::table('tblinvoices')->where('id', $invoiceid)->first();
$client  = $invoice ? Capsule::table('tblclients')->where('id', $invoice->userid)->first() : null;
$itens   = Capsule::table('tblinvoiceitems')->where('invoiceid', $invoiceid)->get();

$settings    = bancointerpro_settings();
$benefNome   = bancointerpro_beneficiario_nome($settings);
$benefLinha2 = ($settings['beneficiario2'] ?? '') ?: '';

$font = isset($pdfFont) && $pdfFont ? $pdfFont : 'helvetica';
$mono = 'courier';

// Paleta (configurável)
$cAccent = [20, 120, 224];
$cDark   = [27, 31, 38];
$cMuted  = [139, 147, 160];
$cMid    = [75, 84, 94];
$cBorder = [230, 233, 238];
$cLight  = [247, 248, 250];
$cTotal  = [233, 240, 251];
$cPill   = [223, 235, 251];

$moeda = function ($v) {
    return 'R$ ' . number_format((float) $v, 2, ',', '.');
};
$fmtDoc = function ($d) {
    $d = preg_replace('/\D/', '', (string) $d);
    if (strlen($d) === 11) {
        return substr($d, 0, 3) . '.' . substr($d, 3, 3) . '.' . substr($d, 6, 3) . '-' . substr($d, 9, 2);
    }
    if (strlen($d) === 14) {
        return substr($d, 0, 2) . '.' . substr($d, 2, 3) . '.' . substr($d, 5, 3) . '/' . substr($d, 8, 4) . '-' . substr($d, 12, 2);
    }
    return $d;
};

$mL = 15;
$mR = 15;
$W  = 210 - $mL - $mR; // 180
$xR = 210 - $mR;

$pdf->SetMargins($mL, 12, $mR);
$pdf->SetAutoPageBreak(true, 12);

// Helpers de desenho
$box = function ($x, $y, $w, $h, $fill = null) use ($pdf, $cBorder) {
    $pdf->SetLineWidth(0.2);
    $pdf->SetDrawColor($cBorder[0], $cBorder[1], $cBorder[2]);
    if ($fill) {
        $pdf->SetFillColor($fill[0], $fill[1], $fill[2]);
        $pdf->RoundedRect($x, $y, $w, $h, 2.6, '1111', 'DF');
    } else {
        $pdf->RoundedRect($x, $y, $w, $h, 2.6, '1111', 'D');
    }
};
$label = function ($x, $y, $w, $txt, $align = 'L') use ($pdf, $font, $cMuted) {
    $pdf->SetTextColor($cMuted[0], $cMuted[1], $cMuted[2]);
    $pdf->SetFont($font, 'B', 7);
    $pdf->setFontSpacing(0.35);
    $pdf->SetXY($x, $y);
    $up = function_exists('mb_strtoupper')
        ? mb_strtoupper($txt, 'UTF-8')
        : strtr(strtoupper($txt), ['á'=>'Á','à'=>'À','â'=>'Â','ã'=>'Ã','é'=>'É','ê'=>'Ê','í'=>'Í','ó'=>'Ó','ô'=>'Ô','õ'=>'Õ','ú'=>'Ú','ç'=>'Ç']);
    $pdf->Cell($w, 4, $up, 0, 0, $align);
    $pdf->setFontSpacing(0);
    $pdf->SetTextColor(0, 0, 0);
};

/* ============================================================ CABEÇALHO */
$yTop = 14;
$logo = null;
foreach ([__DIR__ . '/logo.png', ROOTDIR . '/assets/img/logo.png'] as $l) {
    if (file_exists($l)) {
        $logo = $l;
        break;
    }
}
if ($logo) {
    $pdf->Image($logo, $mL, $yTop, 44, 0, '', '', 'T');
}
$label($mL, $yTop + 10, 90, 'Soluções para Internet');

// Bloco direito
$pdf->SetTextColor($cMuted[0], $cMuted[1], $cMuted[2]);
$pdf->SetFont($font, 'B', 8);
$pdf->setFontSpacing(0.6);
$pdf->SetXY($xR - 80, $yTop);
$pdf->Cell(80, 4, 'FATURA', 0, 0, 'R');
$pdf->setFontSpacing(0);
$pdf->SetTextColor($cDark[0], $cDark[1], $cDark[2]);
$pdf->SetFont($mono, 'B', 20);
$pdf->SetXY($xR - 80, $yTop + 4.5);
$pdf->Cell(80, 8, 'Nº ' . ($invoice->invoicenum ?: $invoiceid), 0, 0, 'R');
$pdf->SetTextColor($cMuted[0], $cMuted[1], $cMuted[2]);
$pdf->SetFont($font, '', 8.5);
$emiss = !empty($invoice->date) ? date('d/m/Y', strtotime($invoice->date)) : '-';
$pdf->SetXY($xR - 80, $yTop + 13.5);
$pdf->Cell(80, 4, 'Emitida em ' . $emiss, 0, 0, 'R');
$pdf->SetTextColor(0, 0, 0);

// Linha azul
$pdf->SetLineWidth(0.6);
$pdf->SetDrawColor($cAccent[0], $cAccent[1], $cAccent[2]);
$pdf->Line($mL, $yTop + 20, $xR, $yTop + 20);

/* ==================================================== FAIXA DE RESUMO */
$y = $yTop + 25;
$hSum = 20;
$box($mL, $y, $W, $hSum, $cLight);
$c1 = $mL;
$w1 = 72;
$c2 = $mL + $w1;
$w2 = 54;
$c3 = $c2 + $w2;
$w3 = $W - $w1 - $w2;
// divisores
$pdf->SetLineWidth(0.2);
$pdf->SetDrawColor($cBorder[0], $cBorder[1], $cBorder[2]);
$pdf->Line($c2, $y + 3, $c2, $y + $hSum - 3);
$pdf->Line($c3, $y + 3, $c3, $y + $hSum - 3);
// col1 valor
$label($c1 + 6, $y + 5, $w1, 'Valor a pagar');
$pdf->SetTextColor($cAccent[0], $cAccent[1], $cAccent[2]);
$pdf->SetFont($mono, 'B', 18);
$pdf->SetXY($c1 + 6, $y + 9.5);
$pdf->Cell($w1 - 6, 8, $moeda($cob->valor ?: $invoice->total), 0, 0, 'L');
$pdf->SetTextColor(0, 0, 0);
// col2 vencimento
$label($c2 + 6, $y + 5, $w2, 'Vencimento');
$pdf->SetTextColor($cDark[0], $cDark[1], $cDark[2]);
$pdf->SetFont($mono, 'B', 13);
$venc = !empty($cob->data_vencimento) ? date('d/m/Y', strtotime($cob->data_vencimento)) : '-';
$pdf->SetXY($c2 + 6, $y + 10);
$pdf->Cell($w2 - 6, 6, $venc, 0, 0, 'L');
$pdf->SetTextColor(0, 0, 0);
// col3 situação (pill)
$label($c3 + 6, $y + 5, $w3, 'Situação');
$pdf->SetFillColor($cPill[0], $cPill[1], $cPill[2]);
$pdf->RoundedRect($c3 + 6, $y + 10.5, 26, 6, 3, '1111', 'F');
$pdf->SetTextColor($cAccent[0], $cAccent[1], $cAccent[2]);
$pdf->SetFont($font, 'B', 8);
$pdf->SetXY($c3 + 6, $y + 10.5);
$pdf->Cell(26, 6, 'EM ABERTO', 0, 0, 'C');
$pdf->SetTextColor(0, 0, 0);

/* =============================================== BENEFICIÁRIO x PAGADOR */
$y = $y + $hSum + 6;
$hP = 27;
$bw = ($W - 6) / 2;
$xB = $mL;
$xP = $mL + $bw + 6;
$box($xB, $y, $bw, $hP);
$box($xP, $y, $bw, $hP);

// Beneficiário
$label($xB + 5, $y + 5, $bw - 10, 'Beneficiário');
$pdf->SetFont($font, 'B', 11);
$pdf->SetTextColor($cDark[0], $cDark[1], $cDark[2]);
$pdf->SetXY($xB + 5, $y + 10);
$pdf->Cell($bw - 10, 5, $benefNome, 0, 0, 'L');
$pdf->SetFont($font, '', 9);
$pdf->SetTextColor($cMid[0], $cMid[1], $cMid[2]);
$pdf->SetXY($xB + 5, $y + 15.5);
$pdf->MultiCell($bw - 10, 4.4, $benefLinha2 . "\nRecebimento via boleto e PIX", 0, 'L');
$pdf->SetTextColor(0, 0, 0);

// Pagador
$nome = $client ? trim(($client->firstname ?? '') . ' ' . ($client->lastname ?? '')) : '';
$empresa = ($client && !empty($client->companyname)) ? $client->companyname : '';
$label($xP + 5, $y + 5, $bw - 10, 'Pagador');
$pdf->SetFont($font, 'B', 11);
$pdf->SetTextColor($cDark[0], $cDark[1], $cDark[2]);
$pdf->SetXY($xP + 5, $y + 10);
$pdf->Cell($bw - 10, 5, ($empresa ?: $nome), 0, 0, 'L');
$pdf->SetFont($font, '', 9);
$pdf->SetTextColor($cMid[0], $cMid[1], $cMid[2]);
$doc = $client ? bancointerpro_get_cpf_cnpj($client->id) : '';
$cep = $client ? preg_replace('/\D/', '', $client->postcode) : '';
$cepF = strlen($cep) === 8 ? substr($cep, 0, 5) . '-' . substr($cep, 5) : ($client->postcode ?? '');
$linhasPag = [];
if ($doc) {
    $linhasPag[] = 'CPF/CNPJ: ' . $fmtDoc($doc);
}
if ($client && !empty($client->address1)) {
    $linhasPag[] = $client->address1 . ($client->city ? ' - ' . $client->city : '') . ($client->state ? ' / ' . $client->state : '');
}
if ($cepF) {
    $linhasPag[] = 'CEP ' . $cepF;
}
$pdf->SetXY($xP + 5, $y + 15.5);
$pdf->MultiCell($bw - 10, 4.4, implode("\n", $linhasPag), 0, 'L');
$pdf->SetTextColor(0, 0, 0);

/* ==================================================== DESCRIÇÃO DOS ITENS */
$y = $y + $hP + 7;
$label($mL, $y, $W, 'Descrição dos itens');
$y += 6;
$linhas = [];
foreach ($itens as $it) {
    if (trim($it->description) !== '') {
        $linhas[] = $it;
    }
}
$rowH = 8;
$hHead = 7;
$hTot = 9;
$hItens = $hHead + (count($linhas) * $rowH) + $hTot;
$box($mL, $y, $W, $hItens);
// header
$pdf->SetFillColor($cLight[0], $cLight[1], $cLight[2]);
$pdf->RoundedRect($mL, $y, $W, $hHead, 2.6, '1001', 'F');
$label($mL + 6, $y + 1.7, 100, 'Descrição');
$label($xR - 46, $y + 1.7, 40, 'Valor', 'R');
$pdf->SetLineWidth(0.2);
$pdf->SetDrawColor($cBorder[0], $cBorder[1], $cBorder[2]);
$pdf->Line($mL, $y + $hHead, $xR, $y + $hHead);
// itens
$yy = $y + $hHead;
$pdf->SetFont($font, '', 10);
$pdf->SetTextColor($cDark[0], $cDark[1], $cDark[2]);
foreach ($linhas as $i => $it) {
    $pdf->SetXY($mL + 6, $yy);
    $pdf->Cell($W - 52, $rowH, $it->description, 0, 0, 'L');
    $pdf->SetFont($mono, '', 10);
    $pdf->SetXY($xR - 46, $yy);
    $pdf->Cell(40, $rowH, $moeda($it->amount), 0, 0, 'R');
    $pdf->SetFont($font, '', 10);
    if ($i < count($linhas) - 1) {
        $pdf->SetDrawColor(238, 240, 243);
        $pdf->Line($mL + 3, $yy + $rowH, $xR - 3, $yy + $rowH);
    }
    $yy += $rowH;
}
// total
$pdf->SetFillColor($cTotal[0], $cTotal[1], $cTotal[2]);
$pdf->RoundedRect($mL, $yy, $W, $hTot, 2.6, '0110', 'F');
$label($mL + 6, $yy + 2.6, 100, 'Total');
$pdf->SetTextColor($cAccent[0], $cAccent[1], $cAccent[2]);
$pdf->SetFont($mono, 'B', 13);
$pdf->SetXY($xR - 46, $yy + 1.5);
$pdf->Cell(40, 6, $moeda($cob->valor ?: $invoice->total), 0, 0, 'R');
$pdf->SetTextColor(0, 0, 0);

/* ==================================================== PAGAMENTO VIA BOLETO */
$y = $yy + $hTot + 7;
$label($mL, $y, $W, 'Pagamento via boleto');
$y += 6;
$pdf->SetFont($font, '', 9);
$pdf->SetTextColor($cMid[0], $cMid[1], $cMid[2]);
$pdf->SetXY($mL, $y);
$pdf->MultiCell($W / 2 - 3, 4.2, 'Pelo app ou internet banking, leia o código de barras ou informe a linha digitável abaixo.', 0, 'L');
$pdf->SetXY($mL + $W / 2 + 3, $y);
$pdf->MultiCell($W / 2 - 3, 4.2, 'Após o vencimento pode haver acréscimo de multa e juros.', 0, 'L');
$pdf->SetTextColor(0, 0, 0);
$y = max($pdf->GetY(), $y + 8) + 3;

$hBol = 40;
$box($mL, $y, $W, $hBol);
$barras = bancointerpro_linha_para_barras($cob->linha_digitavel);
if ($barras) {
    $estilo = ['position' => 'C', 'border' => false, 'padding' => 0, 'fgcolor' => [20, 26, 32], 'bgcolor' => false, 'text' => false];
    $pdf->write1DBarcode($barras, 'I25', $mL + 6, $y + 6, $W - 12, 16, 0.4, $estilo, 'N');
}
// separador tracejado
$pdf->SetDrawColor(223, 227, 232);
$pdf->SetLineStyle(['width' => 0.2, 'dash' => 1]);
$pdf->Line($mL + 6, $y + 25, $xR - 6, $y + 25);
$pdf->SetLineStyle(['dash' => 0]);
$label($mL + 6, $y + 28, 100, 'Linha digitável');
$pdf->SetFont($mono, 'B', 11);
$pdf->SetTextColor($cDark[0], $cDark[1], $cDark[2]);
$pdf->SetXY($mL + 6, $y + 32);
$pdf->Cell($W - 12, 5, bancointerpro_linha_formatada($cob->linha_digitavel), 0, 0, 'L');
$pdf->SetTextColor(0, 0, 0);

/* =============================================================== PIX */
$y = $y + $hBol + 7;
$label($mL, $y, $W, 'Pague via PIX  ·  recebimento instantâneo');
$y += 6;
$hPix = 46;
$box($mL, $y, $W, $hPix, $cLight);
// QR em caixa branca
$qrSize = 36;
$pdf->SetFillColor(255, 255, 255);
$pdf->SetDrawColor($cBorder[0], $cBorder[1], $cBorder[2]);
$pdf->RoundedRect($mL + 5, $y + 5, $qrSize + 6, $qrSize + 6, 2, '1111', 'DF');
$estiloQr = ['border' => false, 'padding' => 0, 'fgcolor' => [20, 26, 32], 'bgcolor' => [255, 255, 255]];
$pdf->write2DBarcode($cob->qr_code, 'QRCODE,M', $mL + 8, $y + 8, $qrSize, $qrSize, $estiloQr);
// texto à direita
$xTxt = $mL + $qrSize + 16;
$wTxt = $xR - $xTxt - 5;
$pdf->SetFont($font, '', 9);
$pdf->SetTextColor($cMid[0], $cMid[1], $cMid[2]);
$pdf->SetXY($xTxt, $y + 6);
$pdf->MultiCell($wTxt, 4.3, 'Abra o app do seu banco, escolha PIX e escaneie o QR Code ao lado — ou use o código Copia e Cola abaixo.', 0, 'L');
$label($xTxt, $y + 18, $wTxt, 'PIX Copia e Cola');
$pdf->SetFillColor(255, 255, 255);
$pdf->SetDrawColor($cBorder[0], $cBorder[1], $cBorder[2]);
$pdf->RoundedRect($xTxt, $y + 22, $wTxt, 18, 2, '1111', 'DF');
$pdf->SetFont($mono, '', 7);
$pdf->SetTextColor($cMid[0], $cMid[1], $cMid[2]);
$pdf->SetXY($xTxt + 2, $y + 23.5);
$pdf->MultiCell($wTxt - 4, 3, $cob->qr_code, 0, 'L');
$pdf->SetTextColor(0, 0, 0);

/* ============================================================== RODAPÉ */
$y = $y + $hPix + 6;
$pdf->SetDrawColor(238, 240, 243);
$pdf->SetLineWidth(0.2);
$pdf->Line($mL, $y, $xR, $y);
$pdf->SetFont($font, '', 8);
$pdf->SetTextColor(162, 169, 180);
$pdf->SetXY($mL, $y + 2);
$pdf->Cell($W, 4, 'Documento gerado em ' . date('d/m/Y \à\s H:i') . '  ·  ' . ($benefLinha2) . '', 0, 0, 'C');
$pdf->SetTextColor(0, 0, 0);
