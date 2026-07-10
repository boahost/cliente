<?php
/**
 * Callback / Webhook do Banco Inter.
 *
 * Duas funções:
 *  1) Webhook (POST JSON do Inter): confirma pagamento das cobranças.
 *     URL a cadastrar no Inter: {SystemURL}/modules/gateways/callback/inter.php
 *  2) Servir PDF do boleto:  ?acao=pdf&invoice=<id>  (usado pelo botão na fatura)
 */

require_once __DIR__ . '/../../../init.php';

use WHMCS\Database\Capsule;

require_once ROOTDIR . '/includes/gatewayfunctions.php';
require_once ROOTDIR . '/includes/invoicefunctions.php';
require_once ROOTDIR . '/modules/gateways/inter/functions.php';

$gatewayModuleName = 'inter';
try {
    $gateway = getGatewayVariables($gatewayModuleName);
} catch (\Throwable $e) {
    $gateway = [];
}

if (empty($gateway['type'])) {
    http_response_code(403);
    die("Módulo Banco Inter não está ativado.");
}

/* -------------------------------------------------------------------------
 * 1) Servir PDF do boleto
 * ---------------------------------------------------------------------- */
if (($_GET['acao'] ?? '') === 'pdf') {
    // Acesso por token não-adivinhável (preferido) OU por número da fatura
    // (link direto do e-mail, sem exigir login).
    $token = $_GET['token'] ?? ($_GET['t'] ?? '');
    if ($token) {
        $cobPdf = inter_get_cobranca_por_token($token);
    } elseif (!empty($_GET['i']) || !empty($_GET['invoice'])) {
        $cobPdf = inter_get_cobranca((int) ($_GET['i'] ?? $_GET['invoice']));
    } else {
        $cobPdf = null;
    }
    if (!$cobPdf) {
        http_response_code(404);
        die('Boleto não encontrado.');
    }
    $invoiceId = (int) $cobPdf->invoiceid;

    // Enquanto o Inter ainda processa, tenta atualizar os dados antes de servir o PDF.
    if (!empty($cobPdf->codigo_solicitacao) && empty($cobPdf->pdf_base64)) {
        inter_atualizar_dados_cobranca($invoiceId, $cobPdf->codigo_solicitacao);
    }

    $pdf = inter_pdf_para_email($invoiceId);
    if (!$pdf) {
        // Boleto ainda sendo emitido (assíncrono): página que atualiza sozinha.
        http_response_code(200);
        header('Content-Type: text/html; charset=utf-8');
        echo '<!doctype html><html lang="pt-br"><head><meta charset="utf-8">'
            . '<meta http-equiv="refresh" content="4"><title>Gerando boleto...</title></head>'
            . '<body style="font-family:Arial,Helvetica,sans-serif;text-align:center;padding:50px">'
            . '<h3 style="color:#FF7A00">Gerando seu boleto do Banco Inter...</h3>'
            . '<p>Esta página é atualizada automaticamente. Aguarde alguns instantes.</p>'
            . '</body></html>';
        exit;
    }
    header('Content-Type: application/pdf');
    header('Content-Disposition: inline; filename="' . $pdf['filename'] . '"');
    header('Content-Length: ' . strlen($pdf['data']));
    header('Cache-Control: private, max-age=0, must-revalidate');
    echo $pdf['data'];
    exit;
}

/* -------------------------------------------------------------------------
 * 2) Webhook de pagamento (POST JSON)
 * ---------------------------------------------------------------------- */
$rawInput = file_get_contents('php://input');
logModuleCall('inter', 'webhook_recebido', ['ip' => $_SERVER['REMOTE_ADDR'] ?? ''], $rawInput, '', '');

$callbacks = json_decode($rawInput, true);

// Sempre responde 200 (não vaza existência de código nem detalhes ao chamador).
if (!is_array($callbacks)) {
    http_response_code(200);
    echo json_encode(['success' => true]);
    exit;
}

// O Inter pode enviar objeto único, array puro, ou envelope {"cobrancas":[...]}.
if (isset($callbacks['codigoSolicitacao'])) {
    $callbacks = [$callbacks];
} elseif (isset($callbacks['cobrancas']) && is_array($callbacks['cobrancas'])) {
    $callbacks = $callbacks['cobrancas'];
}

foreach ($callbacks as $cb) {
    try {
        $codigo = is_array($cb) ? ($cb['codigoSolicitacao'] ?? null) : null;
        if (!$codigo) {
            continue;
        }

        // SEGURANÇA: nunca confia no corpo do POST. Consulta a API do Inter e
        // só dá baixa se o próprio banco confirmar o recebimento. Também não
        // aborta o lote em duplicatas (usa dedup por tblaccounts, não checkCbTransID).
        $res = inter_confirmar_pagamento(null, $codigo);

        if ($res === 'pago') {
            $cob = Capsule::table('mod_inter_cobrancas')->where('codigo_solicitacao', $codigo)->first();
            if ($cob) {
                logTransaction($gateway['name'], $cb, 'Pagamento confirmado (verificado via API do Inter)');
            }
        } elseif ($res === 'sem_cobranca') {
            logActivity('Banco Inter - webhook: código não encontrado no banco (' . $codigo . ')');
        }
    } catch (\Throwable $e) {
        logActivity('Banco Inter - erro no webhook: ' . $e->getMessage());
    }
}

http_response_code(200);
echo json_encode(['success' => true]);
exit;
