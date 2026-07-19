<?php
/**
 * Teste de INTEGRAÇÃO do contrato License API <-> plugin.
 *
 * Reproduz EXATAMENTE o que o endpoint (server/licenca/verificar.php) monta e
 * assina, e entrega ao verificador real do plugin (lib/License.php). É o teste
 * que pega "drift de contrato": servidor assinando de um jeito e cliente
 * esperando outro — falha clássica que só aparece em produção.
 *
 * Uso: php tests/integration_test.php
 */
define('BANCOINTERPRO_CRYPTO_ALLOW_DIRECT', true);
define('BANCOINTERPRO_INTEGRITY_ALLOW_DIRECT', true);
define('BANCOINTERPRO_LICENSE_ALLOW_DIRECT', true);
require __DIR__ . '/../plugin/modules/gateways/bancointerpro/lib/License.php';

$PRIV = __DIR__ . '/../server/keys/license_private.pem';
$GLOBALS['CONFIG']['SystemURL'] = 'https://cliente.com/whmcs';
$ok=0; $fail=0;
function t($n,$c){ global $ok,$fail; if($c){$ok++; echo "  ✅ $n\n";} else {$fail++; echo "  ❌ $n\n";} }
function invoca($m,array $a){ $r=new ReflectionMethod('BancoInterProLicense',$m); $r->setAccessible(true); return $r->invokeArgs(null,$a); }

/** Reproduz o endpoint: monta payload, base64, assina o base64. */
function endpoint_responde(array $veredito, $chave, $dominio, $nonce, $priv) {
    $payload = [
        'status'    => $veredito['status'],
        'license'   => $chave,
        'domain'    => $dominio,
        'expires'   => $veredito['expires'],
        'nonce'     => $nonce,
        'issued_at' => time(),
        'product'   => 'bancointerpro',
    ];
    $b64 = base64_encode(json_encode($payload, JSON_UNESCAPED_SLASHES));
    openssl_sign($b64, $sig, openssl_pkey_get_private(file_get_contents($priv)), OPENSSL_ALGO_SHA256);
    return ['payload'=>$b64, 'signature'=>base64_encode($sig)];
}

$CHAVE='BIP-A2B3-C4D5-E6F7-G8H9'; $DOM='cliente.com';

echo "--- Contrato: servidor assina -> plugin aceita ---\n";
$nonce = 'nonce-teste-1';
$resp = endpoint_responde(['status'=>'active','expires'=>'2027-03-01'], $CHAVE, $DOM, $nonce, $PRIV);
$p = invoca('verifyResponse', [$resp, $nonce, $CHAVE]);
t('plugin ACEITA a resposta real do endpoint', is_array($p));
t('  -> status chega intacto', is_array($p) && $p['status']==='active');
t('  -> expires chega intacto', is_array($p) && $p['expires']==='2027-03-01');
$v = invoca('fromPayload', [$p, false]);
t('  -> veredito final = LIBERADO', $v['ok']===true && $v['status']==='ok');

echo "--- Todos os status do store passam pelo contrato ---\n";
foreach ([['active',true],['expired',false],['suspended',false],['cancelled',false],['domain_mismatch',false],['invalida',false],['version_denied',false]] as [$st,$lib]) {
    $n='n-'.$st;
    $r = endpoint_responde(['status'=>$st,'expires'=>'2027-03-01'], $CHAVE, $DOM, $n, $PRIV);
    $pp = invoca('verifyResponse', [$r, $n, $CHAVE]);
    $vv = is_array($pp) ? invoca('fromPayload',[$pp,false]) : ['ok'=>null,'message'=>''];
    t(sprintf('%-16s -> %s%s', $st, $vv['ok']?'liberado':'bloqueado', $vv['ok']===$lib?'':' (ERRADO!)'), $vv['ok']===$lib);
}

echo "--- HMAC da requisição (o servidor consegue verificar o que o plugin envia?) ---\n";
$corpo = json_encode(['license'=>$CHAVE,'domain'=>$DOM,'fingerprint'=>'fp','version'=>'1.0.0','nonce'=>'n','ts'=>time(),'php'=>PHP_VERSION], JSON_UNESCAPED_SLASHES);
$doPlugin  = BancoInterProCrypto::hmac($corpo, $CHAVE);           // como o plugin assina
$doServidor= hash_hmac('sha256', $corpo, $CHAVE);                 // como o endpoint confere
t('HMAC do plugin == HMAC esperado pelo servidor', hash_equals($doServidor, $doPlugin));
t('corpo adulterado quebra o HMAC', !hash_equals(hash_hmac('sha256',$corpo.'x',$CHAVE), $doPlugin));
t('chave errada quebra o HMAC', !hash_equals(hash_hmac('sha256',$corpo,'CHAVE-ERRADA'), $doPlugin));

echo "--- Normalização de domínio bate dos dois lados ---\n";
function norm_servidor($d){ $d=strtolower(trim((string)$d)); $d=preg_replace('#^https?://#','',$d); $d=preg_replace('#[/?].*$#','',$d); $d=preg_replace('#:\d+$#','',$d); $d=preg_replace('#^www\.#','',$d); return trim($d,'.'); }
foreach (['https://WWW.Cliente.com/whmcs','cliente.com:8443','http://cliente.com/','CLIENTE.COM'] as $entrada) {
    t("'$entrada' normaliza igual nos dois lados", norm_servidor($entrada) === BancoInterProCrypto::normalizeDomain($entrada));
}

echo "\n===== RESULTADO: $ok passou, $fail falhou =====\n";
exit($fail>0?1:0);
