<?php
/**
 * Hooks do gateway Banco Inter (carregados automaticamente pelo WHMCS).
 *
 * Nada é executado enquanto o gateway não estiver ATIVADO e configurado
 * (guarda inter_esta_ativo()), tornando este arquivo seguro em produção.
 */

if (!defined("WHMCS")) {
    die("This file cannot be accessed directly");
}

use WHMCS\Database\Capsule;

require_once __DIR__ . '/functions.php';
require_once __DIR__ . '/pdf.php';

/** A fatura usa o método de pagamento Banco Inter? */
function inter_fatura_e_inter($invoiceid)
{
    $pm = Capsule::table('tblinvoices')->where('id', $invoiceid)->value('paymentmethod');
    return $pm === 'inter';
}

/**
 * Ao abrir a fatura (área do cliente), redireciona DIRETO para o PDF do boleto,
 * antes da página montar — sem tela intermediária.
 * Bypass: adicione ?boleto=no na URL para ver a fatura normalmente (suporte/admin).
 */
add_hook('ClientAreaPageViewInvoice', 1, function ($vars) {
    if (!inter_esta_ativo()) {
        return;
    }
    if (isset($_GET['boleto']) && $_GET['boleto'] === 'no') {
        return;
    }
    $invoiceid = $vars['invoiceid'] ?? ($_GET['id'] ?? null);
    if (!$invoiceid) {
        return;
    }
    $invoice = Capsule::table('tblinvoices')->where('id', $invoiceid)->first();
    if (!$invoice || $invoice->paymentmethod !== 'inter'
        || in_array($invoice->status, ['Paid', 'Cancelled', 'Refunded'])) {
        return;
    }
    $cob = inter_get_cobranca($invoiceid);
    if (!$cob || empty($cob->codigo_solicitacao) || inter_status_final($cob->status)) {
        return; // boleto ainda não pronto -> deixa a página abrir normalmente
    }
    if (headers_sent()) {
        return;
    }
    $url = inter_boleto_url($cob); // URL amigável por token
    if ($url === '') {
        return;
    }
    header('Location: ' . $url);
    exit;
});

/**
 * Gera o boleto assim que a fatura é criada (se o método for Inter).
 */
add_hook('InvoiceCreation', 1, function ($vars) {
    if (!inter_esta_ativo()) {
        return;
    }
    $invoiceid = $vars['invoiceid'] ?? ($vars['invoiceId'] ?? null);
    if (!$invoiceid || !inter_fatura_e_inter($invoiceid)) {
        return;
    }
    try {
        inter_gerar_cobranca($invoiceid);
    } catch (\Throwable $e) {
        logActivity('Banco Inter - erro InvoiceCreation #' . $invoiceid . ': ' . $e->getMessage());
    }
});

/*
 * OBS: o anexo do boleto (PDF) no e-mail é feito pelo mecanismo NATIVO do WHMCS
 * (EnablePDFInvoices + templates/<tema>/invoicepdf.tpl -> modules/gateways/inter/
 * invoicepdf.php). NÃO usamos EmailPreSend aqui: retornar dele pode interferir
 * no anexo nativo, e este WHMCS descarta merge fields customizados do e-mail.
 *
 * SEGURANÇA do link no e-mail: o link usa ?i=<num>, que agora NÃO abre o boleto
 * direto — exige verificação do CPF/CNPJ do titular (ver callback/inter.php),
 * fechando a enumeração. O caminho por token (?t=) continua abrindo direto.
 */

/**
 * Cancela a cobrança no Inter quando a fatura é cancelada no WHMCS.
 */
add_hook('InvoiceCancelled', 1, function ($vars) {
    if (!inter_esta_ativo()) {
        return;
    }
    $invoiceid = $vars['invoiceid'] ?? null;
    if (!$invoiceid) {
        return;
    }
    $cob = inter_get_cobranca($invoiceid);
    if (!$cob || empty($cob->codigo_solicitacao) || inter_status_final($cob->status)) {
        return;
    }
    try {
        inter_cancelar_cobranca($invoiceid, 'A_PEDIDO_DO_CLIENTE');
    } catch (\Throwable $e) {
        logActivity('Banco Inter - erro ao cancelar #' . $invoiceid . ': ' . $e->getMessage());
    }
});

/**
 * Processa ações administrativas (gerar/cancelar) na página da fatura.
 */
add_hook('AdminAreaPage', 1, function ($vars) {
    if (!inter_esta_ativo() || empty($_POST['inter_acao']) || empty($_POST['inter_invoiceid'])) {
        return;
    }
    $invoiceid = (int) $_POST['inter_invoiceid'];
    $acao = $_POST['inter_acao'];

    // Proteção CSRF: exige o token da sessão emitido no formulário do painel.
    if (empty($_POST['inter_csrf']) || empty($_SESSION['inter_csrf'])
        || !hash_equals((string) $_SESSION['inter_csrf'], (string) $_POST['inter_csrf'])) {
        $_SESSION['inter_msg'] = ['tipo' => 'danger', 'texto' => 'Sessão expirada (proteção CSRF). Recarregue a página e tente novamente.'];
        $url = $GLOBALS['CONFIG']['SystemURL'] . '/' . ($GLOBALS['customadminpath'] ?? 'admin')
            . '/invoices.php?action=edit&id=' . $invoiceid;
        header('Location: ' . $url);
        exit;
    }

    if ($acao === 'gerar') {
        $cob = inter_get_cobranca($invoiceid);
        if ($cob && !empty($cob->codigo_solicitacao)) {
            // Se o valor da fatura mudou, cancela e regenera com o novo valor.
            if (inter_sincronizar_valor($invoiceid)) {
                $_SESSION['inter_msg'] = ['tipo' => 'success', 'texto' => 'Valor mudou: boleto cancelado e regenerado com o novo valor.'];
            } else {
                inter_atualizar_dados_cobranca($invoiceid, $cob->codigo_solicitacao, null, true);
                $_SESSION['inter_msg'] = ['tipo' => 'success', 'texto' => 'Dados do boleto atualizados.'];
            }
        } else {
            $r = inter_gerar_cobranca($invoiceid);
            $_SESSION['inter_msg'] = $r['success']
                ? ['tipo' => 'success', 'texto' => 'Boleto gerado com sucesso.']
                : ['tipo' => 'danger', 'texto' => 'Erro: ' . $r['error']];
        }
    } elseif ($acao === 'cancelar') {
        $r = inter_cancelar_cobranca($invoiceid, 'A_PEDIDO_DO_CLIENTE');
        $_SESSION['inter_msg'] = $r['success']
            ? ['tipo' => 'success', 'texto' => 'Cobrança cancelada no Banco Inter.']
            : ['tipo' => 'danger', 'texto' => 'Erro ao cancelar: ' . $r['error']];
    }

    // Redireciona de volta para a fatura (evita reenvio do POST)
    $url = $GLOBALS['CONFIG']['SystemURL'] . '/' . ($GLOBALS['customadminpath'] ?? 'admin')
        . '/invoices.php?action=edit&id=' . $invoiceid;
    header('Location: ' . $url);
    exit;
});

/**
 * Painel do boleto Inter na página de edição da fatura (admin).
 */
add_hook('AdminInvoicesControlsOutput', 1, function ($vars) {
    if (!inter_esta_ativo()) {
        return '';
    }
    $invoiceid = $vars['invoiceid'] ?? null;
    if (!$invoiceid || !inter_fatura_e_inter($invoiceid)) {
        return '';
    }
    $cob = inter_get_cobranca($invoiceid);

    $flash = '';
    if (!empty($_SESSION['inter_msg'])) {
        $m = $_SESSION['inter_msg'];
        unset($_SESSION['inter_msg']);
        $flash = '<div class="alert alert-' . htmlspecialchars($m['tipo']) . '" style="margin:6px 0">' . htmlspecialchars($m['texto']) . '</div>';
    }

    $status = $cob->status ?? 'SEM COBRANÇA';
    $erro   = (!empty($cob->ultimo_erro)) ? '<div class="alert alert-warning" style="margin:6px 0">Último erro: ' . htmlspecialchars($cob->ultimo_erro) . '</div>' : '';
    $linha  = !empty($cob->linha_digitavel) ? '<div style="font-family:monospace;font-size:12px;word-break:break-all;background:#f6f6f6;padding:6px;border-radius:4px">' . htmlspecialchars($cob->linha_digitavel) . '</div>' : '';

    $btnCancelar = '';
    if ($cob && !empty($cob->codigo_solicitacao) && !inter_status_final($cob->status)) {
        $btnCancelar = '<button type="submit" name="inter_acao" value="cancelar" class="btn btn-danger btn-sm" '
            . 'onclick="return confirm(\'Cancelar a cobrança no Banco Inter?\')">Cancelar Cobrança</button> ';
    }

    // Token CSRF da sessão (validado no handler AdminAreaPage).
    if (empty($_SESSION['inter_csrf'])) {
        $_SESSION['inter_csrf'] = bin2hex(random_bytes(16));
    }
    $csrf = htmlspecialchars($_SESSION['inter_csrf']);

    return '<div class="inter-admin" style="border:1px solid #FF7A00;border-radius:6px;padding:10px;margin-top:10px">'
        . '<b style="color:#FF7A00">Banco Inter</b> — Status: <b>' . htmlspecialchars($status) . '</b>'
        . $flash . $erro . $linha
        . '<form method="post" style="margin-top:8px">'
        . '<input type="hidden" name="inter_invoiceid" value="' . (int) $invoiceid . '">'
        . '<input type="hidden" name="inter_csrf" value="' . $csrf . '">'
        . '<button type="submit" name="inter_acao" value="gerar" class="btn btn-default btn-sm">'
        . ($cob && !empty($cob->codigo_solicitacao) ? 'Atualizar Boleto' : 'Gerar Boleto') . '</button> '
        . $btnCancelar
        . '</form></div>';
});

/**
 * Cron diário (backstop): baixa PDFs oficiais pendentes e reconcilia pagamentos
 * caso algum webhook não tenha chegado.
 */
add_hook('DailyCronJob', 1, function ($vars) {
    if (!inter_esta_ativo()) {
        return;
    }
    try {
        // 1) Pendentes: consulta a API e dá baixa se o Inter confirmar (seguro/idempotente).
        $pendentes = Capsule::table('mod_inter_cobrancas')
            ->whereNotNull('codigo_solicitacao')
            ->where('codigo_solicitacao', '!=', '')          // ignora placeholders
            ->whereNotIn('status', ['CANCELADO', 'EXPIRADO', 'RECEBIDO', 'MARCADO_RECEBIDO', 'PAGO'])
            ->where('created_at', '>=', date('Y-m-d H:i:s', strtotime('-45 days')))
            ->orderBy('data_vencimento', 'asc')
            ->limit(400)
            ->get();

        foreach ($pendentes as $cob) {
            // Se o valor da fatura mudou (ex.: juros/multa adicionados), regenera.
            if (inter_sincronizar_valor($cob->invoiceid)) {
                usleep(250000);
                continue; // regenerado; confirma pagamento na próxima passada
            }
            inter_confirmar_pagamento($cob->invoiceid, $cob->codigo_solicitacao);
            usleep(250000); // ~0,25s entre chamadas (rate limit)
        }

        // 2) Rede de segurança: cobranças marcadas RECEBIDO mas cuja fatura NÃO
        //    está paga (ex.: falha ao lançar pagamento) — reprocessa a baixa.
        $presos = Capsule::table('mod_inter_cobrancas as c')
            ->join('tblinvoices as i', 'i.id', '=', 'c.invoiceid')
            ->whereIn('c.status', ['RECEBIDO', 'MARCADO_RECEBIDO'])
            ->where('i.status', '!=', 'Paid')
            ->where('i.status', '!=', 'Cancelled')
            ->where('c.codigo_solicitacao', '!=', '')
            ->limit(200)
            ->get(['c.invoiceid', 'c.codigo_solicitacao']);

        foreach ($presos as $cob) {
            inter_confirmar_pagamento($cob->invoiceid, $cob->codigo_solicitacao);
            usleep(250000);
        }

        // 2b) Rede de segurança: faturas Unpaid com método 'inter' que NÃO têm
        //     cobrança ainda (ex.: migração, ou falha na criação) — gera o boleto.
        $semCobranca = Capsule::table('tblinvoices as i')
            ->where('i.status', 'Unpaid')
            ->where('i.paymentmethod', 'inter')
            ->where('i.total', '>=', 2.5)
            ->where('i.duedate', '>=', date('Y-m-d', strtotime('-60 days')))
            ->whereNotExists(function ($q) {
                $q->select(Capsule::raw(1))
                  ->from('mod_inter_cobrancas as c')
                  ->whereRaw('c.invoiceid = i.id')
                  ->where('c.codigo_solicitacao', '!=', '');
            })
            ->limit(200)
            ->get(['i.id']);
        foreach ($semCobranca as $inv) {
            inter_gerar_cobranca($inv->id);
            usleep(300000);
        }

        // 3) Baixa PDFs oficiais que ainda faltam (não bloqueia pagamento).
        $semPdf = Capsule::table('mod_inter_cobrancas')
            ->whereNotNull('codigo_solicitacao')->where('codigo_solicitacao', '!=', '')
            ->whereNull('pdf_base64')
            ->whereNotIn('status', ['CANCELADO', 'EXPIRADO'])
            ->where('created_at', '>=', date('Y-m-d H:i:s', strtotime('-15 days')))
            ->limit(100)->get();
        foreach ($semPdf as $cob) {
            $pdf = inter_buscar_pdf_oficial($cob->codigo_solicitacao);
            if ($pdf) {
                Capsule::table('mod_inter_cobrancas')->where('invoiceid', $cob->invoiceid)
                    ->update(['pdf_base64' => $pdf, 'updated_at' => date('Y-m-d H:i:s')]);
            }
            usleep(250000);
        }
    } catch (\Throwable $e) {
        logActivity('Banco Inter - erro no DailyCronJob: ' . $e->getMessage());
    }
});
