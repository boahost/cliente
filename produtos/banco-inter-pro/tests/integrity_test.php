<?php

/**
 * Testes de integridade do pacote (manifesto assinado).
 * Uso: php tests/integrity_test.php
 */
define('BANCOINTERPRO_CRYPTO_ALLOW_DIRECT', true);
define('BANCOINTERPRO_INTEGRITY_ALLOW_DIRECT', true);
require '/root/jtla/produtos/banco-inter-pro/plugin/modules/gateways/bancointerpro/lib/Integrity.php';

/**
 * O manifesto é artefato de BUILD: na árvore de desenvolvimento ele vence a cada
 * edição de código. Se o teste dependesse do manifesto que está no disco, ele
 * acusaria "adulterado" a cada alteração legítima — alarme falso, e alarme falso
 * treina todo mundo a ignorar o alarme. Por isso o teste gera o seu próprio
 * manifesto, do zero, antes de começar.
 */
$_raiz = '/root/jtla/produtos/banco-inter-pro';
exec(sprintf(
    '%s %s %s %s 1.0.0 2>&1',
    escapeshellarg(PHP_BINARY),
    escapeshellarg($_raiz . '/build/gerar_manifesto.php'),
    escapeshellarg($_raiz . '/plugin/modules/gateways'),
    escapeshellarg($_raiz . '/server/keys/license_private.pem')
), $_o, $_rc);
if ($_rc !== 0) {
    echo "ERRO: não foi possível gerar o manifesto de teste:\n" . implode("\n", $_o) . "\n";
    exit(1);
}

$ok=0;$fail=0; function t($n,$c){global $ok,$fail; if($c){$ok++;echo "  ✅ $n\n";}else{$fail++;echo "  ❌ $n\n";}}
$R='/root/jtla/produtos/banco-inter-pro/plugin/modules/gateways/bancointerpro';

$r = BancoInterProIntegrity::verify();
t('pacote íntegro é aprovado', $r['ok'] === true && $r['status']==='ok');
t('versão lida do manifesto', BancoInterProIntegrity::packageVersion() === '1.0.0');

echo "--- Ataque: apagar a verificação de licença do código ---\n";
$alvo = $R.'/functions.php'; $orig = file_get_contents($alvo);
file_put_contents($alvo, str_replace('$lic = BancoInterProLicense::check($s);', '$lic = ["ok"=>true];', $orig));
$r = BancoInterProIntegrity::verify();
t('ADULTERAÇÃO do código é DETECTADA', $r['ok']===false && $r['status']==='adulterado');
t('  -> aponta o arquivo alterado', strpos($r['message'],'functions.php') !== false);
file_put_contents($alvo, $orig);
t('  -> restaurado o arquivo, volta a aprovar', BancoInterProIntegrity::verify()['ok'] === true);

echo "--- Ataque: forjar o manifesto (sem a chave privada) ---\n";
$m = file_get_contents($R.'/manifest.json'); $s = file_get_contents($R.'/manifest.sig');
$falso = json_decode($m,true); $falso['files'] = []; // "nenhum arquivo pra conferir"
file_put_contents($R.'/manifest.json', json_encode($falso));
$r = BancoInterProIntegrity::verify();
t('manifesto FORJADO é rejeitado (assinatura não bate)', $r['ok']===false && $r['status']==='assinatura_invalida');
file_put_contents($R.'/manifest.json', $m);

echo "--- Ataque: apagar um arquivo ---\n";
$cp = file_get_contents($R.'/lib/License.php'); unlink($R.'/lib/License.php');
$r = BancoInterProIntegrity::verify();
t('arquivo REMOVIDO é detectado', $r['ok']===false && strpos($r['message'],'ausente')!==false);
file_put_contents($R.'/lib/License.php', $cp);

echo "--- Build de desenvolvimento (sem manifesto) não bloqueia ---\n";
rename($R.'/manifest.json', '/tmp/m.json'); rename($R.'/manifest.sig', '/tmp/m.sig');
$r = BancoInterProIntegrity::verify();
t('sem manifesto = liberado (não é adulteração)', $r['ok']===true && $r['status']==='sem_manifesto');
rename('/tmp/m.json', $R.'/manifest.json'); rename('/tmp/m.sig', $R.'/manifest.sig');

echo "\n===== RESULTADO: $ok passou, $fail falhou =====\n";
exit($fail>0?1:0);
