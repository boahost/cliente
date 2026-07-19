<?php
/**
 * Callback / Webhook do Banco Inter.
 *
 * Duas funções:
 *  1) Webhook (POST JSON do Inter): confirma pagamento das cobranças.
 *     URL a cadastrar no Inter: {SystemURL}/modules/gateways/callback/bancointerpro.php
 *  2) Servir PDF do boleto:  ?acao=pdf&invoice=<id>  (usado pelo botão na fatura)
 */

require_once __DIR__ . '/../../../init.php';

use WHMCS\Database\Capsule;

require_once ROOTDIR . '/includes/gatewayfunctions.php';
require_once ROOTDIR . '/includes/invoicefunctions.php';
require_once ROOTDIR . '/modules/gateways/bancointerpro/functions.php';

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
    // Acesso por token não-adivinhável (preferido, abre direto). Se o token não
    // resolver, tenta pelo número da fatura — mas este caminho EXIGE verificação
    // do CPF/CNPJ do titular (anti-enumeração de dados pessoais).
    $token = $_GET['token'] ?? ($_GET['t'] ?? '');
    $cobPdf = null;
    $porNumero = false;
    if ($token) {
        $cobPdf = bancointerpro_get_cobranca_por_token($token);
    }
    if (!$cobPdf && (!empty($_GET['i']) || !empty($_GET['invoice']))) {
        $cobPdf = bancointerpro_get_cobranca((int) ($_GET['i'] ?? $_GET['invoice']));
        $porNumero = true;
    }
    if (!$cobPdf) {
        http_response_code(404);
        die('Boleto não encontrado.');
    }
    $invoiceId = (int) $cobPdf->invoiceid;

    // Anti-enumeração: acesso por número só libera após confirmar o CPF/CNPJ do
    // titular da fatura. (Acesso por token continua direto, sem fricção.)
    if ($porNumero) {
        $inv = Capsule::table('tblinvoices')->where('id', $invoiceId)->first();
        $docCorreto = $inv ? preg_replace('/\D/', '', (string) bancointerpro_get_cpf_cnpj($inv->userid)) : '';
        $docInformado = preg_replace('/\D/', '', (string) ($_POST['bancointerpro_doc'] ?? ''));
        $ok = ($docCorreto !== '' && strlen($docInformado) >= 11 && hash_equals($docCorreto, $docInformado));
        if (!$ok) {
            http_response_code($docCorreto === '' ? 403 : 200);
            header('Content-Type: text/html; charset=utf-8');
            $erro = isset($_POST['bancointerpro_doc']) ? '<p style="color:#c0392b;margin:0 0 12px">CPF/CNPJ não confere. Tente novamente.</p>' : '';
            if ($docCorreto === '') {
                echo '<!doctype html><meta charset="utf-8"><body style="font-family:Arial,sans-serif;text-align:center;padding:50px">'
                    . '<h3 style="color:#c0392b">Não foi possível validar o acesso a este boleto.</h3>'
                    . '<p>Use o link seguro enviado no seu e-mail (com token) ou entre em contato com o suporte.</p></body>';
                exit;
            }
            echo '<!doctype html><html lang="pt-br"><head><meta charset="utf-8">'
                . '<meta name="viewport" content="width=device-width,initial-scale=1"><title>Ver boleto</title></head>'
                . '<body style="font-family:Arial,Helvetica,sans-serif;background:#f4f6f9;margin:0;padding:40px 16px">'
                . '<div style="max-width:420px;margin:0 auto;background:#fff;border:1px solid #e6e9ee;border-radius:12px;padding:28px">'
                . '<h2 style="margin:0 0 6px;color:#FF7A00">Confirme para ver o boleto</h2>'
                . '<p style="color:#555;margin:0 0 16px">Por segurança, informe o <b>CPF ou CNPJ</b> do titular da fatura.</p>'
                . $erro
                . '<form method="post">'
                . '<input type="text" name="bancointerpro_doc" inputmode="numeric" autocomplete="off" placeholder="CPF ou CNPJ" required '
                . 'style="width:100%;box-sizing:border-box;padding:12px;font-size:16px;border:1px solid #cfd6df;border-radius:8px;margin-bottom:12px">'
                . '<button type="submit" style="width:100%;padding:12px;background:#FF7A00;color:#fff;border:0;border-radius:8px;font-size:16px;font-weight:600;cursor:pointer">Ver boleto</button>'
                . '</form></div></body></html>';
            exit;
        }
    }

    // Enquanto o Inter ainda processa, tenta atualizar os dados antes de servir o PDF.
    if (!empty($cobPdf->codigo_solicitacao) && empty($cobPdf->pdf_base64)) {
        bancointerpro_atualizar_dados_cobranca($invoiceId, $cobPdf->codigo_solicitacao);
    }

    $pdf = bancointerpro_pdf_para_email($invoiceId);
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
logModuleCall('bancointerpro', 'webhook_recebido', ['ip' => $_SERVER['REMOTE_ADDR'] ?? ''], $rawInput, '', '');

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
        $res = bancointerpro_confirmar_pagamento(null, $codigo);

        if ($res === 'pago') {
            $cob = Capsule::table('mod_bancointerpro_cobrancas')->where('codigo_solicitacao', $codigo)->first();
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
