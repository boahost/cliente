<?php

use WHMCS\Database\Capsule;

add_hook('EmailPreSend', 1, function($vars) {

    // e-mails que devem receber o link
    $emailsPermitidos = [
        'Invoice Created',
        'Invoice Payment Reminder',
        'Invoice Unpaid',
    ];

    if (!in_array($vars['messagename'], $emailsPermitidos)) {
        return;
    }

    $invoiceId = $vars['relid'];

    // Buscar cobrança
    $cobranca = Capsule::table('mod_inter_cobrancas')
        ->where('invoiceid', $invoiceId)
        ->first();

    if (!$cobranca) {
        return;
    }

    // Montar URL do PDF
    $systemUrl = rtrim(\WHMCS\Config\Setting::getValue('SystemURL'), '/');
    $pdfUrl = $systemUrl . "/boleto.php?invoice=" . $invoiceId;

    return [
        'linha_digitavel' => $cobranca->linha_digitavel,
        'boleto_pdf_url'  => $pdfUrl,
    ];
});
