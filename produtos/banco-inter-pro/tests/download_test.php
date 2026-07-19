<?php
/**
 * Testes do link de download assinado e do aviso de atualização.
 * Reproduz a assinatura do gerar_link.php e a verificação do baixar.php.
 * Uso: php tests/download_test.php
 */
define('BANCOINTERPRO_CRYPTO_ALLOW_DIRECT', true);
define('BANCOINTERPRO_INTEGRITY_ALLOW_DIRECT', true);
define('BANCOINTERPRO_LICENSE_ALLOW_DIRECT', true);
require __DIR__ . '/../plugin/modules/gateways/bancointerpro/lib/License.php';

$SEGREDO = 'segredo-de-teste';
$ok=0;$fail=0; function t($n,$c){global $ok,$fail; if($c){$ok++;echo "  ✅ $n\n";}else{$fail++;echo "  ❌ $n\n";}}

/** Assina como o gerar_link.php. */
function assina($lic,$ver,$exp,$ip,$seg){ return hash_hmac('sha256', "$lic|$ver|$exp|$ip", $seg); }
/** Valida como o baixar.php. */
function valida($lic,$ver,$exp,$ip,$sig,$seg){
    if (time() > $exp) return 'expirado';
    if (!hash_equals(assina($lic,$ver,$exp,$ip,$seg), $sig)) return 'assinatura';
    return 'ok';
}
$L='BIP-A2B3-C4D5-E6F7-G8H9'; $V='1.0.0'; $IP='203.0.113.9';

echo "--- Link legítimo ---\n";
$exp = time()+300; $sig = assina($L,$V,$exp,$IP,$SEGREDO);
t('link válido é aceito', valida($L,$V,$exp,$IP,$sig,$SEGREDO)==='ok');

echo "--- Anti-hotlink (link atado ao IP) ---\n";
t('mesmo link em OUTRO IP é recusado', valida($L,$V,$exp,'198.51.100.7',$sig,$SEGREDO)==='assinatura');

echo "--- Expiração ---\n";
$expOld = time()-1; $sigOld = assina($L,$V,$expOld,$IP,$SEGREDO);
t('link expirado é recusado', valida($L,$V,$expOld,$IP,$sigOld,$SEGREDO)==='expirado');
t('esticar a validade na URL quebra a assinatura', valida($L,$V,time()+99999,$IP,$sigOld,$SEGREDO)==='assinatura');

echo "--- Adulteração dos parâmetros ---\n";
t('trocar a VERSÃO na URL é recusado', valida($L,'9.9.9',$exp,$IP,$sig,$SEGREDO)==='assinatura');
t('trocar a LICENÇA na URL é recusado', valida('BIP-0000-0000-0000-0000',$V,$exp,$IP,$sig,$SEGREDO)==='assinatura');
t('segredo errado não gera link válido', valida($L,$V,$exp,$IP,assina($L,$V,$exp,$IP,'outro'),$SEGREDO)==='assinatura');

echo "--- Path traversal na versão (o baixar.php monta nome de arquivo) ---\n";
foreach (['../../etc/passwd','1.0.0/../../x','%2e%2e%2f','1.0.0; rm -rf /'] as $mau) {
    t("versão '$mau' é rejeitada pelo regex", !preg_match('/^\d+\.\d+\.\d+$/', $mau));
}
t("versão legítima '1.2.3' passa", (bool)preg_match('/^\d+\.\d+\.\d+$/', '1.2.3'));

echo "--- Updater: aviso vem do payload ASSINADO ---\n";
function invoca($m,array $a){ $r=new ReflectionMethod('BancoInterProLicense',$m); $r->setAccessible(true); return $r->invokeArgs(null,$a); }
$base=['status'=>'active','license'=>$L,'domain'=>'cliente.com','nonce'=>'n','issued_at'=>time(),'expires'=>'2027-01-01'];
$v = invoca('fromPayload', [array_merge($base,['latest'=>'2.0.0']), false]);
t('versão maior => avisa atualização', ($v['update'] ?? null) === '2.0.0');
$v = invoca('fromPayload', [array_merge($base,['latest'=>'1.0.0']), false]);
t('mesma versão => NÃO avisa', !isset($v['update']));
$v = invoca('fromPayload', [array_merge($base,['latest'=>'0.9.0']), false]);
t('versão menor => NÃO avisa (não faz downgrade)', !isset($v['update']));
$v = invoca('fromPayload', [$base, false]);
t('sem campo latest => NÃO avisa', !isset($v['update']));

echo "\n===== RESULTADO: $ok passou, $fail falhou =====\n";
exit($fail>0?1:0);
