<?php

/**
 * Configuração da License API — copie para `config.php` e ajuste.
 *
 * `config.php` NÃO deve ir para o Git.
 */

/**
 * Caminho ABSOLUTO da chave privada de assinatura.
 *
 * ⚠️ OBRIGATORIAMENTE FORA DO WEBROOT. Se esta chave for servida por HTTP uma
 * única vez, o licenciamento inteiro está comprometido: quem a tiver assina
 * "licença válida" para qualquer domínio, sem tocar no seu servidor.
 *
 * Recomendado: /var/keys/bancointerpro/license_private.pem  (chmod 600,
 * dono = usuário do PHP-FPM deste site).
 */
define('BANCOINTERPRO_PRIVATE_KEY_PATH', '/var/keys/bancointerpro/license_private.pem');

/**
 * IDs dos produtos do WHMCS que emitem licença deste produto (separados por
 * vírgula). Preencha depois de criar o produto em Configurações > Produtos.
 * Vazio = o hook não emite licença para nenhum produto.
 */
define('BANCOINTERPRO_PIDS', '');

/**
 * Segredo do link de download assinado (HMAC). Gere um forte e único:
 *   php -r 'echo bin2hex(random_bytes(32));'
 * Trocá-lo invalida todos os links já emitidos (que expiram em minutos mesmo).
 */
define('BANCOINTERPRO_DOWNLOAD_SECRET', 'TROQUE-ME');

/**
 * Pasta dos pacotes .zip — OBRIGATORIAMENTE FORA DO WEBROOT.
 * Se o ZIP puder ser baixado por URL direta, todo o controle de licença do
 * download vira enfeite.
 */
define('BANCOINTERPRO_RELEASES_DIR', '/var/releases/bancointerpro');
