<?php

/**
 * Testes do núcleo criptográfico (BancoInterProCrypto).
 *
 * Sem dependência de PHPUnit de propósito: precisa rodar em qualquer servidor,
 * inclusive na hospedagem de um cliente, para diagnosticar ambiente.
 *
 * Uso:
 *   php tests/crypto_test.php                       (usa a chave privada local)
 *   php tests/crypto_test.php /caminho/priv.pem     (outra chave)
 *
 * Sai com código 0 se tudo passou, 1 se algo falhou (serve para CI).
 */

define('BANCOINTERPRO_CRYPTO_ALLOW_DIRECT', true);
require __DIR__ . '/../plugin/modules/gateways/bancointerpro/lib/Crypto.php';

$chavePrivada = $argv[1] ?? __DIR__ . '/../server/keys/license_private.pem';

$ok = 0;
$fail = 0;

function t($nome, $cond)
{
    global $ok, $fail;
    if ($cond) {
        $ok++;
        echo "  ✅ {$nome}\n";
    } else {
        $fail++;
        echo "  ❌ {$nome}\n";
    }
}

echo "--- Ambiente ---\n";
$problemas = BancoInterProCrypto::selfCheck();
t('ambiente suporta a cripto exigida', empty($problemas));
foreach ($problemas as $p) {
    echo "     ! {$p}\n";
}

if (!is_readable($chavePrivada)) {
    echo "\n⚠️  Chave privada não encontrada em {$chavePrivada}.\n";
    echo "   Os testes de assinatura foram pulados (o resto roda normalmente).\n\n";
} else {
    echo "--- Assinatura RSA (servidor assina, plugin verifica) ---\n";
    $payload = json_encode(['ok' => true, 'domain' => 'cliente.com', 'nonce' => 'n1', 'exp' => time() + 3600]);
    $priv = openssl_pkey_get_private(file_get_contents($chavePrivada));
    openssl_sign($payload, $sig, $priv, OPENSSL_ALGO_SHA256);
    $sigB64 = base64_encode($sig);

    t('assinatura LEGÍTIMA é aceita', BancoInterProCrypto::verifySignature($payload, $sigB64) === true);
    t('payload ADULTERADO é rejeitado', BancoInterProCrypto::verifySignature($payload . 'x', $sigB64) === false);
    t('assinatura ADULTERADA é rejeitada', BancoInterProCrypto::verifySignature($payload, base64_encode($sig . 'x')) === false);
    t('assinatura vazia é rejeitada', BancoInterProCrypto::verifySignature($payload, '') === false);
    t('base64 inválido é rejeitado', BancoInterProCrypto::verifySignature($payload, 'não-e-base64!!') === false);

    // Ataque realista: o atacante assina com a própria chave e tenta passar.
    $fakePriv = openssl_pkey_new(['private_key_bits' => 2048, 'private_key_type' => OPENSSL_KEYTYPE_RSA]);
    openssl_sign($payload, $fakeSig, $fakePriv, OPENSSL_ALGO_SHA256);
    t('assinatura de chave FORJADA é rejeitada', BancoInterProCrypto::verifySignature($payload, base64_encode($fakeSig)) === false);
}

echo "--- Cache AES-256-GCM ---\n";
$traits = ['installId' => 'abc', 'domain' => 'cliente.com', 'path' => '/var/www', 'licenseKey' => 'LIC-1'];
$fp1 = BancoInterProCrypto::fingerprint($traits);
$k1  = BancoInterProCrypto::deriveKey($fp1, BancoInterProCrypto::KDF_INFO_CACHE);
$blob = BancoInterProCrypto::encrypt('{"licenca":"ativa"}', $k1);

t('cifra e decifra (ida e volta)', BancoInterProCrypto::decrypt($blob, $k1) === '{"licenca":"ativa"}');

$raw = base64_decode($blob);
$raw[strlen($raw) - 1] = chr(ord($raw[strlen($raw) - 1]) ^ 0x01);
t('cache ADULTERADO é detectado (tag GCM)', BancoInterProCrypto::decrypt(base64_encode($raw), $k1) === null);

echo "--- Cache NÃO é portável (impede virar crack) ---\n";
$fp2 = BancoInterProCrypto::fingerprint(['installId' => 'abc', 'domain' => 'OUTRO.com', 'path' => '/var/www', 'licenseKey' => 'LIC-1']);
t(
    'cache copiado para OUTRO domínio não abre',
    BancoInterProCrypto::decrypt($blob, BancoInterProCrypto::deriveKey($fp2, BancoInterProCrypto::KDF_INFO_CACHE)) === null
);
$fp3 = BancoInterProCrypto::fingerprint(['installId' => 'XYZ', 'domain' => 'cliente.com', 'path' => '/var/www', 'licenseKey' => 'LIC-1']);
t(
    'cache copiado para OUTRA instalação não abre',
    BancoInterProCrypto::decrypt($blob, BancoInterProCrypto::deriveKey($fp3, BancoInterProCrypto::KDF_INFO_CACHE)) === null
);
t('fingerprints diferem entre instalações', $fp1 !== $fp2 && $fp1 !== $fp3);
t('fingerprint é estável', $fp1 === BancoInterProCrypto::fingerprint($traits));

echo "--- HKDF ---\n";
t('propósitos diferentes geram chaves diferentes', BancoInterProCrypto::deriveKey($fp1, 'uso-A') !== BancoInterProCrypto::deriveKey($fp1, 'uso-B'));
t('chave derivada tem 256 bits', strlen($k1) === 32);

echo "--- Normalização de domínio ---\n";
t('https://WWW.Cliente.com/ => cliente.com', BancoInterProCrypto::normalizeDomain('https://WWW.Cliente.com/') === 'cliente.com');
t('cliente.com:8443 => cliente.com', BancoInterProCrypto::normalizeDomain('cliente.com:8443') === 'cliente.com');
t('http://cliente.com/whmcs => cliente.com', BancoInterProCrypto::normalizeDomain('http://cliente.com/whmcs') === 'cliente.com');
t('domínio distinto não colide', BancoInterProCrypto::normalizeDomain('outrocliente.com') !== 'cliente.com');

echo "--- HMAC / tempo constante ---\n";
t('HMAC estável', BancoInterProCrypto::hmac('body', 'seg') === BancoInterProCrypto::hmac('body', 'seg'));
t('HMAC muda com o segredo', BancoInterProCrypto::hmac('body', 'seg') !== BancoInterProCrypto::hmac('body', 'outro'));
t('equals aceita igual', BancoInterProCrypto::equals('abc', 'abc') === true);
t('equals rejeita diferente', BancoInterProCrypto::equals('abc', 'abd') === false);
t('nonce não repete', BancoInterProCrypto::randomToken() !== BancoInterProCrypto::randomToken());

echo "\n===== RESULTADO: {$ok} passou, {$fail} falhou =====\n";
exit($fail > 0 ? 1 : 0);
