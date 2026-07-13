{if $error}
    <div class="alert alert-danger">Não foi possível carregar os dados da VPS: {$error}</div>
{else}
<style>
{literal}
    .bhpx-wrap{font-family:-apple-system,"Segoe UI",Roboto,sans-serif;color:#1b1f26}
    .bhpx-head{display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:12px;margin-bottom:18px}
    .bhpx-title{font-size:20px;font-weight:700;margin:0}
    .bhpx-badge{display:inline-block;padding:4px 12px;border-radius:999px;font-size:12px;font-weight:700;text-transform:uppercase;letter-spacing:.5px}
    .bhpx-on{background:#e7f7ee;color:#1e9e57}.bhpx-off{background:#fdecea;color:#c0392b}
    .bhpx-actions{display:flex;gap:8px;flex-wrap:wrap}
    .bhpx-btn{border:0;border-radius:8px;padding:9px 16px;font-size:14px;font-weight:600;cursor:pointer;color:#fff;text-decoration:none;display:inline-flex;align-items:center;gap:6px}
    .bhpx-green{background:#27ae60}.bhpx-blue{background:#1478e0}.bhpx-orange{background:#e67e22}.bhpx-red{background:#c0392b}.bhpx-dark{background:#34495e}
    .bhpx-grid{display:grid;grid-template-columns:repeat(3,1fr);gap:14px;margin-bottom:18px}
    @media(max-width:800px){.bhpx-grid{grid-template-columns:1fr}}
    .bhpx-card{background:#fff;border:1px solid #e6e9ee;border-radius:12px;padding:16px 18px}
    .bhpx-card .lbl{font-size:11px;text-transform:uppercase;letter-spacing:.5px;color:#8b93a0;font-weight:600}
    .bhpx-card .val{font-size:22px;font-weight:700;margin-top:4px}
    .bhpx-bar{height:8px;border-radius:6px;background:#eef1f5;margin-top:8px;overflow:hidden}
    .bhpx-bar>span{display:block;height:100%;border-radius:6px;background:#1478e0}
    .bhpx-table{width:100%;border-collapse:collapse;font-size:14px}
    .bhpx-table th{text-align:left;font-size:11px;text-transform:uppercase;color:#8b93a0;padding:8px 6px;border-bottom:1px solid #e6e9ee}
    .bhpx-table td{padding:8px 6px;border-bottom:1px solid #f0f2f5;font-family:monospace}
    /* --- Move o painel "Gerenciar" (esta VPS) para ACIMA do card de status/ATIVO. ---
       Escopado a #tabOverview e enviado só no output deste módulo, então afeta
       apenas a página desta VPS (não as hospedagens Plesk). Usa flex+order:
       mantém o comportamento das abs (só reordena; só vale com a aba ativa). */
    #tabOverview.active{display:flex;flex-direction:column}
    #tabOverview>*{order:1}
    #tabOverview>.nav-tabs,
    #tabOverview>.responsive-tabs-sm-connector,
    #tabOverview>.product-details-tab-container{order:0}
    #tabOverview>.card{order:2}
{/literal}
</style>
<div class="bhpx-wrap">
    {if $flash}
        <div class="alert alert-{$flash.tipo}" style="margin-bottom:14px">{$flash.msg}</div>
    {/if}
    <div class="bhpx-head">
        <div>
            <h3 class="bhpx-title">{if $hostname}{$hostname}{else}VPS #{$vmid}{/if}</h3>
            <span class="bhpx-badge {if $status eq 'running'}bhpx-on{else}bhpx-off{/if}">
                {if $status eq 'running'}● Ligada{elseif $status eq 'stopped'}● Desligada{else}{$status}{/if}
            </span>
            <small style="color:#8b93a0;margin-left:8px">VMID {$vmid} · {$node}</small>
        </div>
        <div class="bhpx-actions">
            <a class="bhpx-btn bhpx-dark" href="{$consoleUrl}" onclick="return bhpxOpenConsole(this.href);">🖥️ Console</a>
            {if $status eq 'running'}
                <a class="bhpx-btn bhpx-orange" href="{$moduleLink}&bhpx_do=reboot" onclick="return confirm('Reiniciar a VPS agora?')">↻ Reiniciar</a>
                <a class="bhpx-btn bhpx-blue" href="{$moduleLink}&bhpx_do=shutdown" onclick="return confirm('Desligar a VPS agora?')">⏻ Desligar</a>
                <a class="bhpx-btn bhpx-red" href="{$moduleLink}&bhpx_do=stop" onclick="return confirm('Forçar o desligamento da VPS?')">■ Forçar</a>
            {else}
                <a class="bhpx-btn bhpx-green" href="{$moduleLink}&bhpx_do=start" onclick="return confirm('Ligar a VPS agora?')">▶ Ligar</a>
            {/if}
        </div>
    </div>

    <div class="bhpx-grid">
        <div class="bhpx-card">
            <div class="lbl">CPU</div>
            <div class="val">{$cpuPct}%</div>
            <div class="bhpx-bar"><span style="width:{$cpuPct}%;background:#27ae60"></span></div>
            <small style="color:#8b93a0">{$cores} vCPU</small>
        </div>
        <div class="bhpx-card">
            <div class="lbl">Memória</div>
            <div class="val">{$memUsed} <small style="font-size:14px;color:#8b93a0">/ {$memTotal} MB</small></div>
            <div class="bhpx-bar"><span style="width:{$memPct}%;background:#1478e0"></span></div>
            <small style="color:#8b93a0">{$memPct}% em uso</small>
        </div>
        <div class="bhpx-card">
            <div class="lbl">Disco</div>
            <div class="val">{$diskTotal} <small style="font-size:14px;color:#8b93a0">GB</small></div>
            <small style="color:#8b93a0">
                {if $uptime}Uptime: {$uptime/86400|floor}d {($uptime%86400)/3600|floor}h{else}—{/if}
            </small>
        </div>
    </div>

    {if $ips}
    <div class="bhpx-card" style="margin-bottom:18px">
        <div class="lbl" style="margin-bottom:8px">Endereços IP</div>
        <table class="bhpx-table">
            <thead><tr><th>IP</th></tr></thead>
            <tbody>
            {foreach $ips as $ip}<tr><td>{$ip}</td></tr>{/foreach}
            </tbody>
        </table>
    </div>
    {/if}

    {* -------- Gráficos de uso (última hora) -------- *}
    <div class="bhpx-grid" style="grid-template-columns:1fr 1fr">
        <div class="bhpx-card"><div class="lbl" style="margin-bottom:8px">CPU (%) e Memória (MB)</div><div style="position:relative;height:240px"><canvas id="bhpxCpuMem"></canvas></div></div>
        <div class="bhpx-card"><div class="lbl" style="margin-bottom:8px">Rede (KB/s)</div><div style="position:relative;height:240px"><canvas id="bhpxNet"></canvas></div></div>
    </div>

    {* -------- Snapshots -------- *}
    <div class="bhpx-card" style="margin-bottom:18px">
        <div style="display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:8px;margin-bottom:10px">
            <div class="lbl">Snapshots</div>
            <form method="get" action="clientarea.php" style="display:flex;gap:6px" onsubmit="return confirm('Criar um snapshot agora?')">
                <input type="hidden" name="action" value="productdetails">
                <input type="hidden" name="id" value="{$serviceid}">
                <input type="hidden" name="bhpx_do" value="snapcreate">
                <input type="text" name="snapname" placeholder="nome (ex: antes-update)" maxlength="40"
                       style="padding:6px 10px;border:1px solid #cfd6df;border-radius:8px;font-size:13px">
                <button type="submit" class="bhpx-btn bhpx-green" style="padding:7px 14px">+ Criar</button>
            </form>
        </div>
        {if $snapshots}
        <table class="bhpx-table">
            <thead><tr><th>Nome</th><th>Descrição</th><th>Data</th><th style="text-align:right">Ações</th></tr></thead>
            <tbody>
            {foreach $snapshots as $snap}
                <tr>
                    <td style="font-family:inherit;font-weight:600">{$snap.name}</td>
                    <td style="font-family:inherit;color:#8b93a0">{$snap.desc}</td>
                    <td style="font-family:inherit">{$snap.time}</td>
                    <td style="text-align:right">
                        <a href="{$moduleLink}&bhpx_do=snaprollback&snapname={$snap.name}" onclick="return confirm('Restaurar a VPS para o snapshot {$snap.name}? O estado atual será perdido.')" style="color:#1478e0;margin-right:12px;text-decoration:none">↺ Restaurar</a>
                        <a href="{$moduleLink}&bhpx_do=snapdelete&snapname={$snap.name}" onclick="return confirm('Apagar o snapshot {$snap.name}?')" style="color:#c0392b;text-decoration:none">🗑 Apagar</a>
                    </td>
                </tr>
            {/foreach}
            </tbody>
        </table>
        {else}
            <p style="color:#8b93a0;margin:0">Nenhum snapshot. Crie um antes de mudanças importantes.</p>
        {/if}
    </div>

    {* -------- Redirecionamento de portas (NAT) -------- *}
    <div class="bhpx-card" style="margin-bottom:18px">
        <div style="display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:8px;margin-bottom:8px">
            <div class="lbl">Acesso externo (redirecionamento de portas)</div>
        </div>
        <p style="font-size:13px;color:#555;margin:0 0 12px">
            Exponha serviços da sua VPS (SSH 22, RDP 3389, etc.) para a internet.
            Acesse por <b>{$natPublicIp}:&lt;porta externa&gt;</b>. A porta interna é a do serviço na sua VPS.
        </p>
        <form method="get" action="clientarea.php" style="display:flex;gap:8px;flex-wrap:wrap;align-items:end;margin-bottom:12px">
            <input type="hidden" name="action" value="productdetails">
            <input type="hidden" name="id" value="{$serviceid}">
            <input type="hidden" name="bhpx_do" value="addpf">
            <div>
                <label style="display:block;font-size:11px;color:#8b93a0;text-transform:uppercase">Protocolo</label>
                <select name="protocol" style="padding:8px;border:1px solid #cfd6df;border-radius:8px"><option value="tcp">TCP</option><option value="udp">UDP</option></select>
            </div>
            <div>
                <label style="display:block;font-size:11px;color:#8b93a0;text-transform:uppercase">Porta interna (na VPS)</label>
                <input type="number" name="internal_port" min="1" max="65535" required placeholder="ex: 22 (SSH) / 3389 (RDP)" style="padding:8px;border:1px solid #cfd6df;border-radius:8px;width:200px">
            </div>
            <button type="submit" class="bhpx-btn bhpx-green" style="padding:9px 16px">+ Adicionar</button>
        </form>
        {if $natRules}
        <table class="bhpx-table">
            <thead><tr><th>Protocolo</th><th>Acesso externo</th><th>→ Porta na VPS</th><th style="text-align:right">Ação</th></tr></thead>
            <tbody>
            {foreach $natRules as $rule}
                <tr>
                    <td>{$rule.protocol}</td>
                    <td style="font-weight:600">{$natPublicIp}:{$rule.external}</td>
                    <td>{$rule.internal}</td>
                    <td style="text-align:right"><a href="{$moduleLink}&bhpx_do=delpf&natid={$rule.natid}" onclick="return confirm('Remover este redirecionamento?')" style="color:#c0392b;text-decoration:none">🗑 Remover</a></td>
                </tr>
            {/foreach}
            </tbody>
        </table>
        {else}
            <p style="color:#8b93a0;margin:0">Nenhum redirecionamento. Adicione um para acessar sua VPS de fora (ex.: SSH/RDP).</p>
        {/if}
    </div>

    {* -------- Reinstalar -------- *}
    <div class="bhpx-card" style="border-color:#f5c6cb;background:#fff8f8;margin-bottom:18px">
        <div class="lbl" style="color:#c0392b">Zona de risco</div>
        <div style="display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:10px;margin-top:6px">
            <div style="font-size:13px;color:#555">Reinstalar recria a VPS do zero{if $osName} ({$osName}){/if}. <b>Todos os dados serão apagados.</b></div>
            <a class="bhpx-btn bhpx-red" href="{$moduleLink}&bhpx_do=reinstall" onclick="return confirm('REINSTALAR a VPS? TODOS os dados serão perdidos e a máquina volta ao estado inicial. Confirma?')">⟳ Reinstalar VPS</a>
        </div>
    </div>

    {* -------- Assinatura / cobrança -------- *}
    <div class="bhpx-card">
        <div class="bhpx-grid" style="grid-template-columns:repeat(3,1fr);margin:0">
            {if $nextduedate}<div><div class="lbl">Próximo vencimento</div><div style="font-weight:600;margin-top:4px">{$nextduedate}</div></div>{/if}
            {if $recurringamount}<div><div class="lbl">Valor</div><div style="font-weight:600;margin-top:4px">{$recurringamount} / {$billingcycle}</div></div>{/if}
            <div style="text-align:right;align-self:center">
                {if $showcancelbutton}<a href="clientarea.php?action=cancel&id={$id}" class="bhpx-btn bhpx-red" style="background:#8b93a0">Solicitar Cancelamento</a>{/if}
            </div>
        </div>
    </div>
</div>

<script>
{literal}
// Console em modal (criado no <body> p/ não ser recortado pelo tema).
function bhpxOpenConsole(href){
    var ov = document.getElementById('bhpx-ov');
    if(!ov){
        ov = document.createElement('div');
        ov.id = 'bhpx-ov';
        ov.style.cssText = 'position:fixed;inset:0;background:rgba(0,0,0,.8);z-index:2147483647;display:none';
        ov.innerHTML =
            '<div style="position:absolute;inset:2.5%;background:#1b1b1b;border-radius:12px;display:flex;flex-direction:column;overflow:hidden;box-shadow:0 20px 60px rgba(0,0,0,.6)">'
          + '<div style="display:flex;align-items:center;gap:8px;padding:10px 16px;background:#222;color:#fff;font-family:sans-serif;font-size:14px">'
          + '<b>🖥️ Console da VPS</b><span style="margin-left:auto"></span>'
          + '<button type="button" id="bhpx-fs" style="background:#34495e;color:#fff;border:0;border-radius:7px;padding:7px 14px;cursor:pointer">⛶ Tela cheia</button>'
          + '<button type="button" id="bhpx-cl" style="background:#c0392b;color:#fff;border:0;border-radius:7px;padding:7px 14px;cursor:pointer">✕ Fechar</button>'
          + '</div><iframe id="bhpx-if" style="border:0;flex:1;width:100%;background:#000" allow="fullscreen"></iframe></div>';
        document.body.appendChild(ov);
        ov.addEventListener('click', function(e){ if(e.target===ov) bhpxCloseConsole(); });
        ov.querySelector('#bhpx-cl').addEventListener('click', bhpxCloseConsole);
        ov.querySelector('#bhpx-fs').addEventListener('click', function(){ var f=document.getElementById('bhpx-if'); (f.requestFullscreen||f.webkitRequestFullscreen||function(){}).call(f); });
        document.addEventListener('keydown', function(e){ if(e.key==='Escape') bhpxCloseConsole(); });
    }
    document.getElementById('bhpx-if').src = href;
    ov.style.display = 'block';
    document.body.style.overflow = 'hidden';
    return false;
}
function bhpxCloseConsole(){
    var ov = document.getElementById('bhpx-ov');
    if(ov){ document.getElementById('bhpx-if').src = 'about:blank'; ov.style.display='none'; }
    document.body.style.overflow = '';
}
{/literal}
</script>
<script src="{$WEB_ROOT}/modules/servers/boahostproxmox/assets/chart.umd.min.js"></script>
<script>
var bhpxLabels = {$gLabels};
var bhpxCpu    = {$gCpu};
var bhpxMem    = {$gMem};
var bhpxNetIn  = {$gNetIn};
var bhpxNetOut = {$gNetOut};
</script>
<script>
{literal}
(function(){
    if (typeof Chart === 'undefined') return;
    new Chart(document.getElementById('bhpxCpuMem'), {
        type:'line',
        data:{labels:bhpxLabels,datasets:[
            {label:'CPU %',data:bhpxCpu,borderColor:'#27ae60',backgroundColor:'rgba(39,174,96,.12)',fill:true,tension:.3,yAxisID:'y'},
            {label:'Mem MB',data:bhpxMem,borderColor:'#1478e0',backgroundColor:'rgba(20,120,224,.10)',fill:true,tension:.3,yAxisID:'y1'}
        ]},
        options:{responsive:true,maintainAspectRatio:false,interaction:{mode:'index',intersect:false},
            scales:{y:{position:'left',beginAtZero:true,title:{display:true,text:'CPU %'}},
                    y1:{position:'right',beginAtZero:true,grid:{drawOnChartArea:false},title:{display:true,text:'MB'}}}}
    });
    new Chart(document.getElementById('bhpxNet'), {
        type:'line',
        data:{labels:bhpxLabels,datasets:[
            {label:'Entrada',data:bhpxNetIn,borderColor:'#8e44ad',backgroundColor:'rgba(142,68,173,.10)',fill:true,tension:.3},
            {label:'Saída',data:bhpxNetOut,borderColor:'#e67e22',backgroundColor:'rgba(230,126,34,.10)',fill:true,tension:.3}
        ]},
        options:{responsive:true,maintainAspectRatio:false,scales:{y:{beginAtZero:true}}}
    });
})();
{/literal}
</script>
{/if}
