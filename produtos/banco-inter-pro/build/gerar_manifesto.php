<?php

/**
 * Gera o MANIFESTO DE INTEGRIDADE assinado do pacote.
 *
 * Roda no build, DEPOIS da codificação ionCube (os hashes têm que ser os dos
 * arquivos JÁ codificados — que é o que o cliente recebe).
 *
 * Uso:
 *   php build/gerar_manifesto.php <dir-gateways> <chave-privada.pem> <versao>
 *
 * O <dir-gateways> é a pasta `modules/gateways` do pacote — e NÃO a pasta do
 * módulo. Isso é proposital: o arquivo de entrada (`bancointerpro.php`) e o
 * webhook (`callback/bancointerpro.php`) moram FORA da pasta do módulo, e são
 * justamente os dois pontos mais atraentes para patch. Manifesto que não os
 * cobre é manifesto com porta dos fundos.
 *
 * Produz, em <dir-gateways>/bancointerpro/:
 *   manifest.json  {version, generated_at, files:{caminho-relativo-a-gateways: sha256}}
 *   manifest.sig   assinatura RSA-SHA256 do manifest.json (base64)
 *
 * POR QUE ISSO EXISTE
 * -------------------
 * O ataque mais provável contra um plugin licenciado não é quebrar a cripto — é
 * abrir o arquivo e apagar a chamada que valida a licença. O manifesto detecta
 * exatamente isso: qualquer byte alterado muda o SHA-256.
 *
 * "Mas o atacante não pode reescrever o manifest.json também?" Pode — mas não
 * consegue ASSINÁ-LO (não tem a chave privada). E o verificador que confere a
 * assinatura mora dentro do código codificado pelo ionCube. É defesa em camadas:
 * nenhuma sozinha resolve, juntas encarecem muito o ataque.
 */

declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    exit("CLI apenas\n");
}

$dir     = rtrim($argv[1] ?? '', '/');
$chave   = $argv[2] ?? '';
$versao  = $argv[3] ?? '';

if ($dir === '' || !is_dir($dir) || $chave === '' || !is_readable($chave) || $versao === '') {
    exit("Uso: php build/gerar_manifesto.php <dir-gateways> <chave-privada.pem> <versao>\n");
}
// O manifesto vive dentro do módulo, mas cobre a árvore de gateways inteira.
$dirManifesto = $dir . '/bancointerpro';
if (!is_dir($dirManifesto)) {
    exit("ERRO: {$dirManifesto} não existe. Passe a pasta 'modules/gateways' do pacote.\n");
}

/**
 * O que entra no manifesto: só o que é CÓDIGO. Arquivos que o cliente
 * legitimamente edita ou cria (certificados, config) não podem entrar, senão o
 * uso normal dispararia alarme falso — e alarme falso treina o suporte a ignorar
 * o alarme, que é pior que não ter alarme.
 */
$incluir = ['php'];
$excluir = ['/certs/', '/db/', 'manifest.json', 'manifest.sig'];

$arquivos = [];
$it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($dir, FilesystemIterator::SKIP_DOTS));
foreach ($it as $f) {
    if (!$f->isFile()) {
        continue;
    }
    $abs = $f->getPathname();
    $rel = ltrim(substr($abs, strlen($dir)), '/');

    if (!in_array(strtolower($f->getExtension()), $incluir, true)) {
        continue;
    }
    foreach ($excluir as $ex) {
        if (strpos('/' . $rel, $ex) !== false) {
            continue 2;
        }
    }
    $arquivos[$rel] = hash_file('sha256', $abs);
}

if (!$arquivos) {
    exit("ERRO: nenhum arquivo elegível encontrado em {$dir}\n");
}
ksort($arquivos);

$manifesto = json_encode([
    'product'      => 'bancointerpro',
    'version'      => $versao,
    'generated_at' => gmdate('c'),
    'files'        => $arquivos,
], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);

$priv = openssl_pkey_get_private(file_get_contents($chave));
if ($priv === false) {
    exit("ERRO: chave privada inválida\n");
}
$sig = '';
if (!openssl_sign($manifesto, $sig, $priv, OPENSSL_ALGO_SHA256)) {
    exit("ERRO: falha ao assinar o manifesto\n");
}

file_put_contents($dirManifesto . '/manifest.json', $manifesto);
file_put_contents($dirManifesto . '/manifest.sig', base64_encode($sig));

printf("Manifesto gerado: %d arquivo(s), versão %s\n", count($arquivos), $versao);
foreach ($arquivos as $rel => $h) {
    printf("  %s  %s\n", substr($h, 0, 12), $rel);
}
