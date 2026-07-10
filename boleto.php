<?php
/**
 * URL amigável do boleto Banco Inter (por token, não-adivinhável).
 *
 *   https://SEU-DOMINIO/boleto.php?t=<token>
 *   https://SEU-DOMINIO/boleto/<token>        (com o rewrite do .htaccess)
 *
 * Apenas encaminha para o endpoint que serve o PDF por token.
 */

$_GET['acao'] = 'pdf';
if (!isset($_GET['token']) && isset($_GET['t'])) {
    $_GET['token'] = $_GET['t'];
}

require __DIR__ . '/modules/gateways/callback/inter.php';
