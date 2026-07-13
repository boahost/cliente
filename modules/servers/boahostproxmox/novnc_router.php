<?php
/**
 * Console noVNC (BoaHost Proxmox) — wrapper com ticket FRESCO via AJAX.
 *
 * A sessão VNC do Proxmox dura ~10s, então o ticket é gerado no ÚLTIMO instante:
 *  - GET ?s=<assinado>              -> serve a página do console (carrega noVNC)
 *  - GET ?s=<assinado>&action=ticket -> gera um vncproxy NOVO e devolve JSON
 *
 * O token assinado (HMAC) é emitido pelo módulo só para o dono do serviço logado.
 */

require_once __DIR__ . '/../../../init.php';

use WHMCS\Database\Capsule;

require_once __DIR__ . '/boahostproxmox.php';

// ---- valida o token assinado (serviceid.expiry.hmac) ----
$s = $_GET['s'] ?? '';
$parts = explode('.', $s);
$local = boahostproxmox_localCfg();
$secret = $local['consoleSecret'] ?? '';

$valid = false;
$serviceid = 0;
if (count($parts) === 3 && $secret !== '') {
    [$sid, $exp, $sig] = $parts;
    $calc = hash_hmac('sha256', $sid . '.' . $exp, $secret);
    if (hash_equals($calc, $sig) && (int) $exp > time()) {
        $valid = true;
        $serviceid = (int) $sid;
    }
}
if (!$valid) {
    http_response_code(403);
    header('Content-Type: application/json; charset=utf-8');
    die(json_encode(['ok' => false, 'error' => 'Sessão de console expirada. Abra o console novamente pelo painel.']));
}

// ---- action=ticket: gera um vncproxy NOVO e devolve JSON ----
if (($_GET['action'] ?? '') === 'ticket') {
    header('Content-Type: application/json; charset=utf-8');
    try {
        $rec = boahostproxmox_getVm($serviceid);
        if (!$rec) {
            throw new \Exception('VM não encontrada.');
        }
        $node = $rec->node;
        $vmid = (int) $rec->vmid;
        $vncApi = new \BoaHostProxmox\ProxmoxAPI([
            'host' => $local['host'] ?? '', 'port' => $local['port'] ?? 8006, 'verifySsl' => false,
            'tokenId' => $local['vncTokenId'] ?? '', 'tokenSecret' => $local['vncTokenSecret'] ?? '',
        ]);
        $vnc = (array) $vncApi->vncproxy($node, $vmid, true);
        $ticket = (string) ($vnc['ticket'] ?? '');
        $port   = (string) ($vnc['port'] ?? '');
        if ($ticket === '' || $port === '') {
            throw new \Exception('A VPS precisa estar ligada.');
        }
        echo json_encode([
            'ok'       => true,
            'host'     => $local['consoleHost'] ?? '',
            'port'     => (int) ($local['consolePort'] ?? 443),
            'path'     => 'api2/json/nodes/' . $node . '/qemu/' . $vmid . '/vncwebsocket?port=' . $port . '&vncticket=' . rawurlencode($ticket),
            'password' => $ticket,
        ]);
    } catch (\Throwable $e) {
        echo json_encode(['ok' => false, 'error' => $e->getMessage()]);
    }
    exit;
}

// ---- página do console (wrapper noVNC) ----
$sEsc = htmlspecialchars($s, ENT_QUOTES);
header('Content-Type: text/html; charset=utf-8');
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Pragma: no-cache');
?>
<!doctype html>
<html lang="pt-br">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, maximum-scale=1">
<title>Console da VPS — BoaHost</title>
<style>
    html,body{margin:0;height:100%;background:#1b1b1b;font-family:-apple-system,"Segoe UI",Roboto,sans-serif}
    body{display:flex;flex-direction:column}
    /* barra em fluxo normal (não fixed) — não cobre mais o topo da tela da VM */
    #bar{flex:0 0 auto;padding:8px 14px;color:#fff;font-size:14px;background:#222;border-bottom:1px solid #333;display:flex;gap:10px;align-items:center}
    #bar .dot{width:9px;height:9px;border-radius:50%;background:#e67e22}
    #bar.ok .dot{background:#27ae60}#bar.err .dot{background:#c0392b}
    #bar button{margin-left:auto;background:#1478e0;color:#fff;border:0;border-radius:6px;padding:6px 12px;cursor:pointer;font-size:13px}
    /* a tela preenche todo o espaço restante abaixo da barra */
    #screen{flex:1 1 auto;min-height:0;width:100%;overflow:hidden}
</style>
</head>
<body>
<div id="bar"><span class="dot"></span><span id="st">Conectando ao console...</span><button id="cad" style="display:none;background:#e67e22">Ctrl+Alt+Del</button><button id="rc" style="display:none">Reconectar</button></div>
<div id="screen"></div>
<script type="module">
    import RFB from './novnc/core/rfb.js';
    const S = '<?= $sEsc ?>';
    const bar = document.getElementById('bar'), st = document.getElementById('st'), rc = document.getElementById('rc'), cad = document.getElementById('cad');
    let rfb = null;
    function status(t, cls){ st.textContent = t; bar.className = cls || ''; }
    async function connect(){
        rc.style.display = 'none'; cad.style.display = 'none';
        status('Obtendo sessão segura...');
        let r;
        try {
            r = await fetch('novnc_router.php?action=ticket&s=' + encodeURIComponent(S), {cache:'no-store'}).then(x => x.json());
        } catch(e){ status('Falha ao obter sessão.', 'err'); rc.style.display='block'; return; }
        if(!r.ok){ status('Erro: ' + (r.error || 'sessão'), 'err'); rc.style.display='block'; return; }
        const url = 'wss://' + r.host + ':' + r.port + '/' + r.path;
        status('Conectando à sua VPS...');
        try {
            // wsProtocols:['binary'] é ESSENCIAL: o Proxmox responde
            // Sec-WebSocket-Protocol: binary; sem oferecê-lo, o navegador fecha a conexão.
            rfb = new RFB(document.getElementById('screen'), url, {
                credentials: { password: r.password },
                wsProtocols: ['binary'],
            });
        } catch(e){ status('Falha ao iniciar o console.', 'err'); rc.style.display='block'; return; }
        rfb.scaleViewport = true;
        rfb.addEventListener('connect', () => { status('Conectado', 'ok'); cad.style.display = 'block'; });
        rfb.addEventListener('credentialsrequired', () => rfb.sendCredentials({ password: r.password }));
        rfb.addEventListener('disconnect', (e) => {
            var clean = e && e.detail && e.detail.clean;
            status(clean ? 'Desconectado.' : 'Conexão encerrada (a VPS está ligada?).', 'err');
            cad.style.display = 'none'; rc.style.display = 'block';
        });
        rfb.addEventListener('securityfailure', () => { status('Falha de autenticação do console.', 'err'); cad.style.display = 'none'; rc.style.display = 'block'; });
    }
    rc.addEventListener('click', connect);
    cad.addEventListener('click', () => { if (rfb) rfb.sendCtrlAltDel(); });
    connect();
</script>
</body>
</html>
<?php
exit;
