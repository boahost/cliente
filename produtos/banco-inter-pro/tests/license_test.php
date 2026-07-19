<?php
/**
 * Testes da verificação de resposta da License API (parte pura, sem DB/rede).
 * Exercita verifyResponse() e fromPayload() via Reflection.
 * Uso: php tests/license_test.php
 */
define('BANCOINTERPRO_CRYPTO_ALLOW_DIRECT', true);
define('BANCOINTERPRO_INTEGRITY_ALLOW_DIRECT', true);
define('BANCOINTERPRO_LICENSE_ALLOW_DIRECT', true);
require __DIR__ . '/../plugin/modules/gateways/bancointerpro/lib/License.php';

$PRIV = __DIR__ . '/../server/keys/license_private.pem';
$GLOBALS['CONFIG']['SystemURL'] = 'https://cliente.com/whmcs';
$ok = 0; $fail = 0;
function t($n, $c) { global $ok,$fail; if($c){$ok++; echo "  ✅ $n\n";} else {$fail++; echo "  ❌ $n\n";} }

function invoca($metodo, array $args) {
    $m = new ReflectionMethod('BancoInterProLicense', $metodo);
    $m->setAccessible(true);
    return $m->invokeArgs(null, $args);
}
function resposta(array $p, $chave = null) {
    $b64 = base64_encode(json_encode($p));
    $priv = openssl_pkey_get_private(file_get_contents($chave ?: __DIR__ . '/../server/keys/license_private.pem'));
    openssl_sign($b64, $sig, $priv, OPENSSL_ALGO_SHA256);
    return ['payload' => $b64, 'signature' => base64_encode($sig)];
}
$LIC = 'LIC-ABC-123';
$base = ['status'=>'active','license'=>$LIC,'domain'=>'cliente.com','nonce'=>'N1','issued_at'=>time(),'expires'=>'2027-01-01'];

echo "--- Resposta legítima ---\n";
$p = invoca('verifyResponse', [resposta($base), 'N1', $LIC]);
t('resposta válida é aceita', is_array($p) && $p['status'] === 'active');

echo "--- Anti-replay (nonce) ---\n";
t('nonce DIFERENTE do enviado é rejeitado', invoca('verifyResponse', [resposta($base), 'OUTRO', $LIC]) === null);
$velho = $base; $velho['issued_at'] = time() - 3600;
t('resposta ANTIGA (replay) é rejeitada', invoca('verifyResponse', [resposta($velho), 'N1', $LIC]) === null);

echo "--- Assinatura ---\n";
$r = resposta($base); $r['payload'] = base64_encode(json_encode(array_merge($base,['status'=>'active','license'=>'OUTRA'])));
t('payload trocado (assinatura não bate) é rejeitado', invoca('verifyResponse', [$r, 'N1', $LIC]) === null);
$fake = openssl_pkey_new(['private_key_bits'=>2048,'private_key_type'=>OPENSSL_KEYTYPE_RSA]);
openssl_pkey_export($fake, $fakePem); file_put_contents('/tmp/fake.pem', $fakePem);
t('servidor FALSO (outra chave) é rejeitado', invoca('verifyResponse', [resposta($base,'/tmp/fake.pem'), 'N1', $LIC]) === null);
@unlink('/tmp/fake.pem');

echo "--- Amarração a licença/domínio ---\n";
t('resposta para OUTRA licença é rejeitada', invoca('verifyResponse', [resposta(array_merge($base,['license'=>'LIC-XXX'])), 'N1', 'LIC-XXX']) !== null
   && invoca('verifyResponse', [resposta(array_merge($base,['license'=>'LIC-XXX'])), 'N1', $LIC]) === null);
t('resposta para OUTRO domínio é rejeitada', invoca('verifyResponse', [resposta(array_merge($base,['domain'=>'outro.com'])), 'N1', $LIC]) === null);

echo "--- Estados da licença (mensagem acionável ao admin) ---\n";
foreach ([['active',true],['expired',false],['suspended',false],['cancelled',false],['domain_mismatch',false],['version_denied',false],['invalida',false]] as [$st,$esperado]) {
    $v = invoca('fromPayload', [array_merge($base,['status'=>$st]), false]);
    $temMsg = $esperado ? true : (strlen($v['message']) > 30);
    t(sprintf('%-16s -> %-9s %s', $st, $v['ok']?'liberado':'bloqueado', $esperado===$v['ok'] ? '' : '(ERRADO)'), $v['ok'] === $esperado && $temMsg);
}

echo "--- Grace ---\n";
$g = invoca('fromPayload', [$base, true]);
t('em grace, licença ativa segue liberada', $g['ok'] === true && $g['grace'] === true);

echo "\n===== RESULTADO: $ok passou, $fail falhou =====\n";
exit($fail > 0 ? 1 : 0);
