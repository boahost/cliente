<?php

/**
 * Crypto — núcleo criptográfico do licenciamento do Banco Inter Pro.
 *
 * Primitivas PURAS (sem DB, sem WHMCS, sem I/O de rede) para serem testáveis
 * isoladamente. Quem orquestra é o LicenseClient.
 *
 * DECISÕES E JUSTIFICATIVAS
 * -------------------------
 * 1) Assinatura: RSA-3072 + SHA-256 (PKCS#1 v1.5) via ext/openssl.
 *    - Por que openssl e não libsodium/Ed25519? Este módulo JÁ exige openssl
 *      como dependência dura (mTLS do Inter + openssl_x509_parse). Usar openssl
 *      adiciona ZERO dependência nova. libsodium vem embutido desde o PHP 7.2,
 *      mas ainda pode ser desabilitado por hospedagens — openssl não pode, ou o
 *      módulo inteiro não funcionaria. Em produto vendido para terceiros,
 *      dependência que "às vezes não existe" vira ticket de suporte.
 *    - Por que 3072 bits? ~128 bits de segurança efetiva, confortável muito além
 *      de 2030 (NIST SP 800-57). A verificação é barata e roda no cliente.
 *    - A chave PRIVADA nunca sai do servidor. Aqui vive só a PÚBLICA.
 *
 * 2) Cache local: AES-256-GCM (AEAD).
 *    - AEAD (e não AES-CBC) porque precisamos DETECTAR adulteração, não só
 *      esconder. Com GCM, mexer 1 byte no cache invalida a tag e falha.
 *    - A chave é derivada do fingerprint da instalação (HKDF), então copiar o
 *      cache para outro servidor NÃO funciona — é o que impede o cache de virar
 *      um "crack portátil".
 *
 * 3) Comparações sempre com hash_equals() (tempo constante).
 *
 * AMEAÇA REAL: o ataque provável não é quebrar RSA — é (a) apagar a checagem de
 * licença ou (b) trocar a chave pública. Contra isso valem o ionCube (código
 * ilegível) + o manifesto de integridade assinado. Cripto sozinha não resolve.
 *
 * @package BoaHost\BancoInterPro
 */

if (!defined('WHMCS') && !defined('BANCOINTERPRO_CRYPTO_ALLOW_DIRECT')) {
    die('This file cannot be accessed directly');
}

class BancoInterProCrypto
{
    /**
     * Chave PÚBLICA de licenciamento (BoaHost). Verifica as respostas da
     * License API. Não é segredo — mas trocá-la é justamente o que o ionCube +
     * manifesto de integridade dificultam.
     */
    const PUBLIC_KEY = <<<'PEM'
-----BEGIN PUBLIC KEY-----
MIIBojANBgkqhkiG9w0BAQEFAAOCAY8AMIIBigKCAYEA3gIQbdTq+T6EQWhM1Bcz
sLOXPhrC668fm7dyOoimlUHNZ2HqT3KjTla6bT2cpcULMbybBdnK53Y6nVQ8ckLm
cvEIj6X/akrS5KUMCd0U4Am8wj4wcRpbPpwqgBSWmDfJFGOrvkksq3fmoQFJ6Hro
W2cBT389LnGFVDYwO68QEf/naFYGs76KQz8EnFMM/x07aOXyLCCziiYzrtgX4MF8
009UdgukJrQQqnRVZIjAa8E6l0ewyh8YHl4jwEoTjDfCo6AHvXI7XrRMKYplctiX
3dOj4DDB0UcUsjLT65bAJYVB+GD0ZJlr4ZxNM0btKlRyY8WEz+qRX/E462F8/QvY
/PmXkrUO/e9Hx1Q18OefR+kI0kJvEntmHRO2nxBLIzu/znLZEnXT1Psnasgz6ylK
B7ZcokqJ7Tky2UoiQHx14wPmp9svlktdea4e5FY245GtQkQKxMZ6EYGZWfmTdcFb
Xe+PDnxuqUV7aSiluG7n9yTBnCZt5NATSVjqymJDaMYLAgMBAAE=
-----END PUBLIC KEY-----
PEM;

    /** Rótulo de domínio do HKDF: separa a chave do cache de qualquer outro uso. */
    const KDF_INFO_CACHE = 'bancointerpro:license-cache:v1';

    /** AES-GCM: 12 bytes de IV (recomendação NIST) e 16 de tag. */
    const GCM_IV_LEN  = 12;
    const GCM_TAG_LEN = 16;

    /**
     * Verifica a assinatura RSA-SHA256 de um payload vindo da License API.
     * Falha fechada: qualquer erro/entrada inválida devolve false.
     *
     * @param string $payload      Bytes EXATOS que foram assinados.
     * @param string $signatureB64 Assinatura em base64.
     */
    public static function verifySignature($payload, $signatureB64)
    {
        if (!is_string($payload) || $payload === '' || !is_string($signatureB64) || $signatureB64 === '') {
            return false;
        }
        $signature = base64_decode($signatureB64, true);
        if ($signature === false || $signature === '') {
            return false;
        }
        $key = @openssl_pkey_get_public(self::PUBLIC_KEY);
        if ($key === false) {
            return false;
        }
        $ok = @openssl_verify($payload, $signature, $key, OPENSSL_ALGO_SHA256);

        // PHP < 8.0 exigia liberar o recurso; no 8+ é objeto e o GC cuida.
        if (PHP_VERSION_ID < 80000 && is_resource($key)) {
            @openssl_free_key($key);
        }

        return $ok === 1;
    }

    /**
     * Deriva uma chave de 256 bits (HKDF-SHA256).
     * Usar HKDF (e não hash direto) dá separação de domínio via $info: a mesma
     * origem nunca gera a mesma chave para propósitos diferentes.
     *
     * @param string $ikm  Material de origem (ex.: fingerprint).
     * @param string $info Rótulo do propósito.
     * @param string $salt Sal opcional.
     * @return string 32 bytes binários.
     */
    public static function deriveKey($ikm, $info, $salt = '')
    {
        if (!is_string($ikm) || $ikm === '') {
            // hash_hkdf() rejeita IKM vazio; nunca deixe virar chave previsível.
            $ikm = 'invalid-ikm-' . self::PUBLIC_KEY;
        }
        return hash_hkdf('sha256', $ikm, 32, (string) $info, (string) $salt);
    }

    /**
     * Cifra com AES-256-GCM (autenticado).
     *
     * @param string $plaintext
     * @param string $key 32 bytes.
     * @return string|null base64(iv | tag | ciphertext) ou null em falha.
     */
    public static function encrypt($plaintext, $key)
    {
        if (!is_string($key) || strlen($key) !== 32) {
            return null;
        }
        try {
            $iv  = random_bytes(self::GCM_IV_LEN);
            $tag = '';
            $ct  = openssl_encrypt(
                (string) $plaintext,
                'aes-256-gcm',
                $key,
                OPENSSL_RAW_DATA,
                $iv,
                $tag,
                '',
                self::GCM_TAG_LEN
            );
            if ($ct === false) {
                return null;
            }
            return base64_encode($iv . $tag . $ct);
        } catch (\Throwable $e) {
            return null;
        }
    }

    /**
     * Decifra AES-256-GCM. Devolve null se a tag não conferir — ou seja, se o
     * conteúdo foi adulterado OU se a chave (fingerprint) não é a mesma.
     *
     * @return string|null
     */
    public static function decrypt($blob, $key)
    {
        if (!is_string($blob) || $blob === '' || !is_string($key) || strlen($key) !== 32) {
            return null;
        }
        $raw = base64_decode($blob, true);
        if ($raw === false || strlen($raw) <= self::GCM_IV_LEN + self::GCM_TAG_LEN) {
            return null;
        }
        $iv  = substr($raw, 0, self::GCM_IV_LEN);
        $tag = substr($raw, self::GCM_IV_LEN, self::GCM_TAG_LEN);
        $ct  = substr($raw, self::GCM_IV_LEN + self::GCM_TAG_LEN);

        $pt = openssl_decrypt($ct, 'aes-256-gcm', $key, OPENSSL_RAW_DATA, $iv, $tag);
        return ($pt === false) ? null : $pt;
    }

    /**
     * Fingerprint da instalação: identidade estável e local.
     *
     * Combina traços que, juntos, identificam ESTA instalação. O installId
     * (aleatório, persistido no 1º uso) é o que impede que duas instalações no
     * mesmo domínio/caminho gerem o mesmo fingerprint — e é o que amarra o cache
     * criptografado a esta máquina.
     *
     * @param array $traits ['installId'=>, 'domain'=>, 'path'=>, 'licenseKey'=>]
     * @return string 64 hex.
     */
    public static function fingerprint(array $traits)
    {
        $parts = [
            'v1',
            strtolower(trim((string) ($traits['licenseKey'] ?? ''))),
            self::normalizeDomain($traits['domain'] ?? ''),
            rtrim((string) ($traits['path'] ?? ''), '/'),
            (string) ($traits['installId'] ?? ''),
        ];
        return hash('sha256', implode('|', $parts));
    }

    /**
     * Normaliza o domínio para comparação de licença: minúsculo, sem esquema,
     * sem porta, sem "www.", sem barra final. Evita que "WWW.Site.com/" e
     * "site.com" sejam tratados como domínios diferentes (fonte clássica de
     * ticket de suporte).
     */
    public static function normalizeDomain($domain)
    {
        $d = strtolower(trim((string) $domain));
        $d = preg_replace('#^https?://#', '', $d);
        $d = preg_replace('#[/?].*$#', '', $d);
        $d = preg_replace('#:\d+$#', '', $d);
        $d = preg_replace('#^www\.#', '', $d);
        return trim($d, '.');
    }

    /**
     * Assina a REQUISIÇÃO com HMAC-SHA256 usando a chave de licença como
     * segredo. Prova que quem chama conhece a licença (impede varredura cega da
     * API) e protege a integridade do corpo enviado.
     */
    public static function hmac($payload, $secret)
    {
        return hash_hmac('sha256', (string) $payload, (string) $secret);
    }

    /** Comparação em tempo constante (nunca use == para segredo/assinatura). */
    public static function equals($known, $given)
    {
        return hash_equals((string) $known, (string) $given);
    }

    /** Nonce/token aleatório criptograficamente seguro (hex). */
    public static function randomToken($bytes = 16)
    {
        $bytes = max(16, (int) $bytes);
        return bin2hex(random_bytes($bytes));
    }

    /**
     * Pré-voo: o ambiente tem o que a cripto precisa?
     * Melhor falhar com mensagem clara na instalação do que "não funciona".
     *
     * @return array Lista de problemas (vazio = tudo certo).
     */
    public static function selfCheck()
    {
        $problemas = [];
        if (!extension_loaded('openssl')) {
            $problemas[] = 'A extensão PHP "openssl" não está habilitada (necessária para o certificado do Inter e para a validação da licença).';
        }
        if (!function_exists('hash_hkdf')) {
            $problemas[] = 'A função "hash_hkdf" não está disponível (PHP 7.1+ com ext/hash).';
        }
        if (!in_array('aes-256-gcm', openssl_get_cipher_methods(true), true)) {
            $problemas[] = 'O OpenSSL do servidor não suporta AES-256-GCM.';
        }
        if (!function_exists('random_bytes')) {
            $problemas[] = 'A função "random_bytes" não está disponível.';
        }
        return $problemas;
    }
}
