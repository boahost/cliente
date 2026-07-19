<?php

/**
 * Gerador de link de download assinado — lado VENDEDOR.
 *
 * Use a partir da área do cliente (hook/página) para montar o botão "Baixar".
 * O link vale poucos minutos e só funciona no IP de quem pediu.
 *
 * Exemplo de uso em um hook de client area:
 *
 *   require_once ROOTDIR . '/download/gerar_link.php';
 *   $url = bancointerpro_link_download('BIP-XXXX-...', '1.0.0');
 *   echo '<a href="'.htmlspecialchars($url).'">Baixar 1.0.0</a>';
 */

if (!defined('WHMCS')) {
    die('This file cannot be accessed directly');
}

require_once __DIR__ . '/../licenca/config.php';

/**
 * Monta o link assinado.
 *
 * @param string $licenca Chave da licença do cliente.
 * @param string $versao  Versão (x.y.z).
 * @param int    $ttl     Validade em segundos. Curto de propósito: o link é
 *                        para clicar agora, não para guardar/compartilhar.
 * @return string URL absoluta.
 */
function bancointerpro_link_download($licenca, $versao, $ttl = 300)
{
    $expira = time() + max(60, (int) $ttl);
    $ip     = (string) ($_SERVER['REMOTE_ADDR'] ?? '');

    // A assinatura cobre licença + versão + expiração + IP. Mudar qualquer um
    // invalida o link — é isso que impede hotlink e "empresta o link pro amigo".
    $base = $licenca . '|' . $versao . '|' . $expira . '|' . $ip;
    $sig  = hash_hmac('sha256', $base, BANCOINTERPRO_DOWNLOAD_SECRET);

    $raiz = rtrim($GLOBALS['CONFIG']['SystemURL'] ?? '', '/');
    return $raiz . '/download/baixar.php?' . http_build_query([
        'l' => $licenca,
        'v' => $versao,
        'e' => $expira,
        's' => $sig,
    ]);
}

/**
 * Última versão publicada (lê o diretório de releases).
 * @return string|null
 */
function bancointerpro_ultima_versao()
{
    $dir = rtrim(BANCOINTERPRO_RELEASES_DIR, '/');
    if (!is_dir($dir)) {
        return null;
    }
    $versoes = [];
    foreach (glob($dir . '/banco-inter-pro-*.zip') ?: [] as $f) {
        if (preg_match('/banco-inter-pro-(\d+\.\d+\.\d+)\.zip$/', basename($f), $m)) {
            $versoes[] = $m[1];
        }
    }
    if (!$versoes) {
        return null;
    }
    usort($versoes, 'version_compare');
    return end($versoes);
}
