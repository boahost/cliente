<?php
/**
 * Bloqueia qualquer domínio com extensão .xyz no carrinho (registro, transferência
 * ou domínio próprio). As demais extensões continuam permitidas.
 */

if (!defined("WHMCS")) {
    die("This file cannot be accessed directly");
}

/** True se o domínio (string) tem extensão .xyz. */
function block_xyz_e_xyz($dom)
{
    $dom = strtolower(trim((string) $dom));
    $dom = rtrim($dom, '.');
    return $dom !== '' && substr($dom, -4) === '.xyz';
}

/**
 * Verifica os domínios no carrinho (sessão) E nos dados submetidos ($_REQUEST)
 * e devolve mensagens de erro para qualquer domínio .xyz. Não depende de JS —
 * roda no SERVIDOR, então inspecionar/editar o HTML não burla.
 */
function block_xyz_erros()
{
    $erros = [];
    $vistos = [];

    // 1) Domínios já no carrinho (sessão).
    if (!empty($_SESSION['cart']['domains']) && is_array($_SESSION['cart']['domains'])) {
        foreach ($_SESSION['cart']['domains'] as $d) {
            $dom = is_array($d) ? ($d['domain'] ?? '') : (string) $d;
            if (block_xyz_e_xyz($dom) && !isset($vistos[$dom])) {
                $vistos[$dom] = 1;
                $erros[] = 'O domínio "' . htmlspecialchars($dom) . '" não é permitido: a extensão .xyz está bloqueada. Escolha outra extensão.';
            }
        }
    }

    // 2) Dados submetidos agora (registro/transferência/domínio próprio),
    //    cobrindo POST direto mesmo sem passar pelo JS do carrinho.
    $candidatos = [];
    foreach (['domain', 'sld', 'owndomainsld', 'registersld', 'transfersld'] as $k) {
        if (!empty($_REQUEST[$k])) {
            $candidatos[] = (string) $_REQUEST[$k];
        }
    }
    // SLD + TLD separados (campo de domínio próprio).
    $tld = trim((string) ($_REQUEST['owndomaintld'] ?? $_REQUEST['tld'] ?? ''), " \t.");
    if ($tld !== '') {
        foreach (['owndomainsld', 'sld', 'domain'] as $ks) {
            if (!empty($_REQUEST[$ks])) {
                $candidatos[] = $_REQUEST[$ks] . '.' . $tld;
            }
        }
        $candidatos[] = '.' . $tld; // caso só o TLD tenha vindo
    }
    // Arrays de domínios (ex.: domains[], domain[]).
    foreach (['domains', 'domain'] as $k) {
        if (!empty($_REQUEST[$k]) && is_array($_REQUEST[$k])) {
            foreach ($_REQUEST[$k] as $v) {
                $candidatos[] = (string) $v;
            }
        }
    }
    foreach ($candidatos as $c) {
        if (block_xyz_e_xyz($c) && !isset($vistos[strtolower(trim($c))])) {
            $vistos[strtolower(trim($c))] = 1;
            $erros[] = 'A extensão .xyz não é permitida. Por favor, escolha outra extensão de domínio.';
        }
    }

    return $erros;
}

// Barreiras no SERVIDOR (independentes do JS):
add_hook('ShoppingCartValidateDomain', 1, function ($vars) { return block_xyz_erros(); });        // ao adicionar domínio
add_hook('ShoppingCartValidateDomainsConfig', 1, function ($vars) { return block_xyz_erros(); });  // config de domínios
add_hook('ShoppingCartValidateProductUpdate', 1, function ($vars) { return block_xyz_erros(); });  // config do produto
add_hook('ShoppingCartValidateCheckout', 1, function ($vars) { return block_xyz_erros(); });       // checkout
add_hook('OrderValidation', 1, function ($vars) { return block_xyz_erros(); });                    // barreira final do pedido
