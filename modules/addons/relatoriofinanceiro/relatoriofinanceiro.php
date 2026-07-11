<?php
/**
 * Relatório Financeiro - Addon administrativo do WHMCS (Chart.js)
 *
 * Visão completa dos recebíveis: a receber, vencido, recebido, inadimplência,
 * quem mais paga, quem mais atrasa, faturamento por mês, aging, cobranças Inter
 * e saldo em conta do Banco Inter.
 */

if (!defined("WHMCS")) {
    die("This file cannot be accessed directly");
}

use WHMCS\Database\Capsule;

function relatoriofinanceiro_config()
{
    return [
        'name'        => 'Relatório Financeiro',
        'description' => 'Dashboard financeiro completo (Chart.js): recebíveis, inadimplência, quem mais paga/atrasa, faturamento, cobranças e saldo do Banco Inter.',
        'version'     => '1.1',
        'author'      => 'BoaHost',
        'fields'      => [
            'bank_clientid' => [
                'FriendlyName' => 'Inter Banking - Client ID',
                'Type'         => 'text',
                'Size'         => '50',
                'Description'  => 'Credencial da aplicação Inter com o escopo <b>extrato.read</b> (produto Saldo e Extrato). Se em branco, usa a credencial do gateway de cobrança.',
            ],
            'bank_secret' => [
                'FriendlyName' => 'Inter Banking - Client Secret',
                'Type'         => 'password',
                'Size'         => '50',
                'Description'  => 'Segredo da aplicação de Internet Banking.',
            ],
            'bank_conta' => [
                'FriendlyName' => 'Inter Banking - Conta Corrente',
                'Type'         => 'text',
                'Size'         => '25',
                'Description'  => 'Número da conta (só dígitos). Se em branco, usa a conta do gateway.',
            ],
            'bank_cert' => [
                'FriendlyName' => 'Inter Banking - Caminho do Certificado (.crt)',
                'Type'         => 'text',
                'Size'         => '80',
                'Default'      => 'modules/addons/relatoriofinanceiro/certs/inter_bank.crt',
                'Description'  => 'Caminho do certificado (.crt/.pem). Relativo à raiz do WHMCS ou absoluto. Se em branco, usa o do gateway.',
            ],
            'bank_key' => [
                'FriendlyName' => 'Inter Banking - Caminho da Chave (.key)',
                'Type'         => 'text',
                'Size'         => '80',
                'Default'      => 'modules/addons/relatoriofinanceiro/certs/inter_bank.key',
                'Description'  => 'Caminho da chave privada (.key). Relativo à raiz do WHMCS ou absoluto. Se em branco, usa a do gateway.',
            ],
        ],
    ];
}

function relatoriofinanceiro_activate()
{
    return ['status' => 'success', 'description' => 'Relatório Financeiro ativado.'];
}

function relatoriofinanceiro_deactivate()
{
    return ['status' => 'success', 'description' => 'Relatório Financeiro desativado.'];
}

/** Formata moeda BR. */
function relfin_moeda($v)
{
    return 'R$ ' . number_format((float) $v, 2, ',', '.');
}

/** Nome de exibição do cliente. */
function relfin_nome($row)
{
    $nome = trim(($row->firstname ?? '') . ' ' . ($row->lastname ?? ''));
    if (!empty($row->companyname)) {
        $nome = $row->companyname . ($nome ? ' (' . $nome . ')' : '');
    }
    return $nome !== '' ? $nome : ('Cliente #' . ($row->id ?? '?'));
}

/**
 * Lê uma variável do configuration.php (ex.: $inter_bankClientId).
 * Tenta o escopo global; se não estiver disponível, faz parse do arquivo.
 */
function relfin_cfg($name)
{
    if (isset($GLOBALS[$name]) && $GLOBALS[$name] !== '') {
        return (string) $GLOBALS[$name];
    }
    static $parsed = null;
    if ($parsed === null) {
        $parsed = [];
        $f = ROOTDIR . '/configuration.php';
        if (is_readable($f)) {
            $txt = file_get_contents($f);
            if (preg_match_all('/\$(\w+)\s*=\s*"([^"]*)"/', $txt, $m, PREG_SET_ORDER)) {
                foreach ($m as $mm) {
                    $parsed[$mm[1]] = $mm[2];
                }
            }
        }
    }
    return $parsed[$name] ?? '';
}

/** Resolve caminho de certificado (relativo à raiz do WHMCS ou absoluto). */
function relfin_resolver_path($p)
{
    $p = trim((string) $p);
    if ($p === '') {
        return '';
    }
    if ($p[0] === '/' || preg_match('/^[A-Za-z]:\\\\/', $p)) {
        return $p; // absoluto
    }
    return rtrim(ROOTDIR, '/') . '/' . ltrim($p, '/');
}

/**
 * Consulta o saldo em conta do Banco Inter (ou null + erro).
 * Usa as credenciais de Internet Banking configuradas no addon ($vars) quando
 * preenchidas; senão, cai para as credenciais do gateway de cobrança.
 */
function relfin_saldo_inter($vars = [])
{
    $out = ['saldo' => null, 'erro' => null, 'origem' => null];
    $fn = ROOTDIR . '/modules/gateways/inter/functions.php';
    if (!file_exists($fn)) {
        $out['erro'] = 'Gateway Inter não instalado.';
        return $out;
    }
    require_once $fn;

    // Monta a lista de credenciais a tentar (banking primeiro, gateway como fallback).
    $tentativas = [];

    $bankId = trim($vars['bank_clientid'] ?? '');
    if ($bankId !== '') {
        $g = inter_settings();
        $cert = relfin_resolver_path($vars['bank_cert'] ?? '');
        $key  = relfin_resolver_path($vars['bank_key'] ?? '');
        // Se o caminho do cert/chave não foi informado (ou não existe), reaproveita o do gateway.
        if ($cert === '' || !file_exists($cert)) {
            $cert = $g['certPath'] ?? '';
        }
        if ($key === '' || !file_exists($key)) {
            $key = $g['keyPath'] ?? '';
        }
        $conta = trim($vars['bank_conta'] ?? '') !== '' ? trim($vars['bank_conta']) : ($g['contaCorrente'] ?? '');
        $sandbox = isset($g['sandbox']) && $g['sandbox'] === 'Sandbox';
        $tentativas[] = [
            'origem' => 'Internet Banking',
            'oauth'  => new InterOAuth($bankId, trim($vars['bank_secret'] ?? ''), $sandbox, $cert, $key, $conta),
            'conta'  => $conta,
        ];
    }

    // Credenciais de Internet Banking no configuration.php ($inter_bankClientId / $inter_bankSecretId).
    $cfgId = relfin_cfg('inter_bankClientId');
    $cfgSecret = relfin_cfg('inter_bankSecretId');
    if ($cfgId !== '' && $cfgSecret !== '') {
        $cert = ROOTDIR . '/modules/addons/relatoriofinanceiro/certs/inter_bank.crt';
        $key  = ROOTDIR . '/modules/addons/relatoriofinanceiro/certs/inter_bank.key';
        if (!file_exists($cert)) {
            $cert = relfin_cfg('inter_certificado_path') ?: (inter_settings()['certPath'] ?? '');
        }
        if (!file_exists($key)) {
            $key = relfin_cfg('inter_chave_path') ?: (inter_settings()['keyPath'] ?? '');
        }
        $sandbox = relfin_cfg('inter_sandbox') === '1' || relfin_cfg('inter_sandbox') === 'true';
        $tentativas[] = [
            'origem' => 'Internet Banking',
            'oauth'  => new InterOAuth($cfgId, $cfgSecret, $sandbox, $cert, $key, ''),
            'conta'  => null,
        ];
    }

    if (function_exists('inter_esta_ativo') && inter_esta_ativo()) {
        $g = inter_settings();
        $tentativas[] = [
            'origem' => 'Gateway de cobrança',
            'oauth'  => inter_oauth($g),
            'conta'  => $g['contaCorrente'] ?? null,
        ];
    }

    if (!$tentativas) {
        $out['erro'] = 'Configure as credenciais de Internet Banking do Inter (ou ative o gateway de cobrança).';
        return $out;
    }

    $ultimoErro = 'indisponível';
    foreach ($tentativas as $t) {
        try {
            $r = $t['oauth']->makeRequest('/banking/v2/saldo', 'GET', [], 'extrato.read', $t['conta']);
            if (!empty($r['success']) && isset($r['data']) && (isset($r['data']['disponivel']) || isset($r['data']['saldo']))) {
                $out['saldo'] = $r['data'];
                $out['origem'] = $t['origem'];
                return $out;
            }
            $ultimoErro = $r['error'] ?? 'indisponível';
        } catch (\Throwable $e) {
            $ultimoErro = $e->getMessage();
        }
    }

    $out['erro'] = 'Habilite o escopo "extrato.read" (produto Saldo e Extrato) na aplicação Inter '
        . 'configurada acima. Detalhe técnico: ' . $ultimoErro;
    return $out;
}

function relatoriofinanceiro_output($vars)
{
    $hoje = date('Y-m-d');

    // ------------------------------------------------------ Filtro por período
    // ?de=YYYY-MM-DD & ?ate=YYYY-MM-DD  -> escopa recebíveis (por vencimento) e
    // recebimentos (por data de pagamento). Aceita intervalo aberto (só de / só até).
    $val = function ($v) {
        $v = trim((string) $v);
        return preg_match('/^\d{4}-\d{2}-\d{2}$/', $v) ? $v : '';
    };
    $de  = $val($_GET['de'] ?? '');
    $ate = $val($_GET['ate'] ?? '');
    // Se vierem invertidas, troca.
    if ($de !== '' && $ate !== '' && $de > $ate) {
        $tmp = $de; $de = $ate; $ate = $tmp;
    }
    $temFiltro = ($de !== '' || $ate !== '');

    // Gera a cláusula segura para uma coluna de data ($de/$ate validados por regex).
    $clausula = function ($col) use ($de, $ate) {
        if ($de !== '' && $ate !== '') {
            return " AND {$col} BETWEEN '{$de}' AND '{$ate}' ";
        }
        if ($de !== '') {
            return " AND {$col} >= '{$de}' ";
        }
        if ($ate !== '') {
            return " AND {$col} <= '{$ate}' ";
        }
        return '';
    };
    $fVenc  = $clausula('duedate');
    $fVencI = $clausula('i.duedate');
    $fPag   = $clausula('a.date');

    // Rótulo do período (dd/mm/aaaa).
    $fmtBr = function ($d) { return $d !== '' ? date('d/m/Y', strtotime($d)) : ''; };
    if (!$temFiltro) {
        $mesLabel = 'Todo o período';
    } elseif ($de !== '' && $ate !== '') {
        $mesLabel = $fmtBr($de) . ' até ' . $fmtBr($ate);
    } elseif ($de !== '') {
        $mesLabel = 'a partir de ' . $fmtBr($de);
    } else {
        $mesLabel = 'até ' . $fmtBr($ate);
    }

    // ---------------------------------------------------------------- KPIs
    $kpi = Capsule::select("SELECT
        COALESCE(SUM(CASE WHEN status='Unpaid' THEN total END),0) areceber,
        COALESCE(SUM(CASE WHEN status='Unpaid' AND duedate < CURDATE() THEN total END),0) vencido,
        COUNT(CASE WHEN status='Unpaid' THEN 1 END) naberto,
        COUNT(CASE WHEN status='Unpaid' AND duedate < CURDATE() THEN 1 END) nvencidas,
        COUNT(DISTINCT CASE WHEN status='Unpaid' AND duedate < CURDATE() THEN userid END) ninadimp
        FROM tblinvoices WHERE 1=1 {$fVenc}")[0];
    $aReceber  = (float) $kpi->areceber;
    $vencido   = (float) $kpi->vencido;
    $aVencer   = max(0, $aReceber - $vencido);
    $nAberto   = (int) $kpi->naberto;
    $nVencidas = (int) $kpi->nvencidas;
    $nInadimp  = (int) $kpi->ninadimp;

    // Recebido: no mês filtrado (se houver) ou no mês/ano corrente.
    $recMesAtual = (float) Capsule::table('tblaccounts')->whereRaw('YEAR(date)=YEAR(CURDATE()) AND MONTH(date)=MONTH(CURDATE())')->sum('amountin');
    $recAno   = (float) Capsule::table('tblaccounts')->whereRaw('YEAR(date)=YEAR(CURDATE())')->sum('amountin');
    if ($temFiltro) {
        $recPeriodo = (float) Capsule::select("SELECT COALESCE(SUM(amountin),0) v FROM tblaccounts a WHERE 1=1 {$fPag}")[0]->v;
        $recInter = (float) Capsule::select("SELECT COALESCE(SUM(amountin),0) v FROM tblaccounts a WHERE a.gateway='inter' {$fPag}")[0]->v;
    } else {
        $recPeriodo = $recMesAtual;
        $recInter = (float) Capsule::table('tblaccounts')->where('gateway', 'inter')->sum('amountin');
    }

    // Taxa de inadimplência (vencido / (vencido + recebido últimos 12m))
    $rec12 = (float) Capsule::table('tblaccounts')->whereRaw('date >= DATE_SUB(CURDATE(), INTERVAL 12 MONTH)')->sum('amountin');
    $taxaInad = ($vencido + $rec12) > 0 ? ($vencido / ($vencido + $rec12) * 100) : 0;

    // -------------------------------------------------- Séries mensais (12m)
    $labels = [];
    $mapRec = [];
    $mapEmit = [];
    for ($i = 11; $i >= 0; $i--) {
        $ym = date('Y-m', strtotime(date('Y-m-01') . " -$i month"));
        $labels[] = $ym;
        $mapRec[$ym] = 0;
        $mapEmit[$ym] = 0;
    }
    foreach (Capsule::select("SELECT DATE_FORMAT(date,'%Y-%m') ym, SUM(amountin) v FROM tblaccounts WHERE date >= DATE_SUB(CURDATE(), INTERVAL 12 MONTH) GROUP BY ym") as $r) {
        if (isset($mapRec[$r->ym])) {
            $mapRec[$r->ym] = round((float) $r->v, 2);
        }
    }
    foreach (Capsule::select("SELECT DATE_FORMAT(date,'%Y-%m') ym, SUM(total) v FROM tblinvoices WHERE status<>'Cancelled' AND date >= DATE_SUB(CURDATE(), INTERVAL 12 MONTH) GROUP BY ym") as $r) {
        if (isset($mapEmit[$r->ym])) {
            $mapEmit[$r->ym] = round((float) $r->v, 2);
        }
    }

    // -------------------------------------------------- Faturas por status
    $statusLabels = [];
    $statusVals = [];
    foreach (Capsule::select("SELECT status, COUNT(*) n, SUM(total) v FROM tblinvoices GROUP BY status ORDER BY v DESC") as $r) {
        $statusLabels[] = $r->status . ' (' . $r->n . ')';
        $statusVals[] = round((float) $r->v, 2);
    }

    // -------------------------------------------------- Aging da inadimplência
    $aging = Capsule::select("SELECT
        SUM(CASE WHEN DATEDIFF(CURDATE(),duedate) BETWEEN 1 AND 30 THEN total ELSE 0 END) d1,
        SUM(CASE WHEN DATEDIFF(CURDATE(),duedate) BETWEEN 31 AND 60 THEN total ELSE 0 END) d2,
        SUM(CASE WHEN DATEDIFF(CURDATE(),duedate) BETWEEN 61 AND 90 THEN total ELSE 0 END) d3,
        SUM(CASE WHEN DATEDIFF(CURDATE(),duedate) > 90 THEN total ELSE 0 END) d4
        FROM tblinvoices WHERE status='Unpaid' AND duedate < CURDATE() {$fVenc}")[0] ?? null;
    $agingVals = $aging ? [round((float) $aging->d1, 2), round((float) $aging->d2, 2), round((float) $aging->d3, 2), round((float) $aging->d4, 2)] : [0, 0, 0, 0];

    // -------------------------------------------------- Top pagadores
    $topPagam = Capsule::select("SELECT c.id, c.firstname, c.lastname, c.companyname, COUNT(a.id) qtd, SUM(a.amountin) total
        FROM tblaccounts a JOIN tblclients c ON c.id=a.userid
        WHERE 1=1 {$fPag}
        GROUP BY c.id ORDER BY total DESC LIMIT 10");

    // -------------------------------------------------- Top inadimplentes
    $topInad = Capsule::select("SELECT c.id, c.firstname, c.lastname, c.companyname, COUNT(i.id) qtd, SUM(i.total) total, MAX(DATEDIFF(CURDATE(),i.duedate)) maxdias
        FROM tblinvoices i JOIN tblclients c ON c.id=i.userid
        WHERE i.status='Unpaid' AND i.duedate < CURDATE() {$fVencI}
        GROUP BY c.id ORDER BY total DESC LIMIT 15");

    // -------------------------------------------------- Cobranças Inter por status
    $interStatusLabels = [];
    $interStatusVals = [];
    if (Capsule::schema()->hasTable('mod_inter_cobrancas')) {
        foreach (Capsule::select("SELECT status, COUNT(*) n, SUM(valor) v FROM mod_inter_cobrancas GROUP BY status ORDER BY n DESC") as $r) {
            $interStatusLabels[] = $r->status . ' (' . $r->n . ')';
            $interStatusVals[] = round((float) $r->v, 2);
        }
    }

    // -------------------------------------------------- Saldo Inter
    $interSaldo = relfin_saldo_inter($vars);

    // ============================================================ HTML
    $adminUrl = $vars['modulelink'] ?? '';
    $c = [
        'blue' => '#1478e0', 'green' => '#27ae60', 'red' => '#c0392b', 'orange' => '#FF7A00',
        'gray' => '#8b93a0', 'purple' => '#8e44ad', 'teal' => '#16a085',
    ];

    $json = function ($v) { return json_encode($v, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES); };

    $tok = htmlspecialchars($_GET['token'] ?? '');

    ?>
    <style>
        .rf-wrap { font-family: -apple-system, "Segoe UI", Roboto, sans-serif; color: #1b1f26; }
        .rf-kpis { display: grid; grid-template-columns: repeat(4, 1fr); gap: 14px; margin: 8px 0 22px; }
        @media (max-width: 1100px) { .rf-kpis { grid-template-columns: repeat(2, 1fr); } }
        .rf-kpi { background: #fff; border: 1px solid #e6e9ee; border-radius: 12px; padding: 16px 18px; box-shadow: 0 1px 3px rgba(0,0,0,.04); }
        .rf-kpi .lbl { font-size: 11px; letter-spacing: .6px; text-transform: uppercase; color: #8b93a0; font-weight: 600; }
        .rf-kpi .val { font-size: 24px; font-weight: 700; margin-top: 6px; }
        .rf-kpi .sub { font-size: 12px; color: #8b93a0; margin-top: 3px; }
        .rf-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 18px; margin-bottom: 22px; }
        @media (max-width: 1100px) { .rf-grid { grid-template-columns: 1fr; } }
        .rf-card { background: #fff; border: 1px solid #e6e9ee; border-radius: 12px; padding: 16px 18px; }
        .rf-card h3 { margin: 0 0 12px; font-size: 15px; }
        .rf-card canvas { max-height: 300px; }
        .rf-tables { display: grid; grid-template-columns: 1fr 1fr; gap: 18px; }
        @media (max-width: 1100px) { .rf-tables { grid-template-columns: 1fr; } }
        .rf-table { width: 100%; border-collapse: collapse; font-size: 13px; }
        .rf-table th { text-align: left; color: #8b93a0; font-size: 11px; text-transform: uppercase; letter-spacing: .5px; border-bottom: 1px solid #e6e9ee; padding: 8px 6px; }
        .rf-table td { padding: 8px 6px; border-bottom: 1px solid #f0f2f5; }
        .rf-badge { display: inline-block; padding: 2px 8px; border-radius: 999px; font-size: 11px; font-weight: 600; }
        .rf-saldo { background: linear-gradient(135deg,#FF7A00,#ff9838); color: #fff; }
        .rf-filtro { display:flex; align-items:center; gap:10px; flex-wrap:wrap; background:#f4f6f9; border:1px solid #e6e9ee; border-radius:10px; padding:10px 14px; margin:0 0 18px; }
        .rf-filtro label { font-size:13px; font-weight:600; color:#4a5261; margin:0; }
        .rf-filtro select { padding:6px 10px; border:1px solid #cfd6df; border-radius:8px; font-size:14px; background:#fff; }
        .rf-filtro .rf-atual { margin-left:auto; font-size:13px; color:#8b93a0; }
        .rf-filtro .rf-atual b { color:#1478e0; }
    </style>

    <div class="rf-wrap">
        <h2 style="margin:0 0 4px;">Relatório Financeiro</h2>
        <p style="color:#8b93a0;margin:0 0 14px;">Visão completa dos recebíveis, inadimplência e recebimentos.</p>

        <form method="get" class="rf-filtro">
            <input type="hidden" name="module" value="relatoriofinanceiro">
            <?php if ($tok): ?><input type="hidden" name="token" value="<?= $tok ?>"><?php endif; ?>
            <label><i class="fa fa-calendar"></i> Período (vencimento / recebimento):</label>
            <span>De <input type="date" name="de" value="<?= htmlspecialchars($de) ?>"></span>
            <span>até <input type="date" name="ate" value="<?= htmlspecialchars($ate) ?>"></span>
            <button type="submit" class="btn btn-sm btn-primary"><i class="fa fa-search"></i> Filtrar</button>
            <?php if ($temFiltro): ?>
                <a href="addonmodules.php?module=relatoriofinanceiro<?= $tok ? '&token=' . $tok : '' ?>" class="btn btn-sm btn-default">Limpar</a>
            <?php endif; ?>
            <span class="rf-atual">Exibindo: <b><?= htmlspecialchars($mesLabel) ?></b></span>
        </form>

        <div class="rf-kpis">
            <div class="rf-kpi"><div class="lbl">A Receber<?= $temFiltro ? '' : ' (em aberto)' ?></div><div class="val" style="color:<?= $c['blue'] ?>"><?= relfin_moeda($aReceber) ?></div><div class="sub"><?= $nAberto ?> faturas<?= $temFiltro ? ' vencendo no período' : '' ?></div></div>
            <div class="rf-kpi"><div class="lbl">Vencido</div><div class="val" style="color:<?= $c['red'] ?>"><?= relfin_moeda($vencido) ?></div><div class="sub"><?= $nVencidas ?> faturas &middot; <?= $nInadimp ?> clientes</div></div>
            <div class="rf-kpi"><div class="lbl">A Vencer</div><div class="val" style="color:<?= $c['orange'] ?>"><?= relfin_moeda($aVencer) ?></div><div class="sub">ainda no prazo</div></div>
            <div class="rf-kpi"><div class="lbl"><?= $temFiltro ? 'Recebido no período' : 'Recebido no mês' ?></div><div class="val" style="color:<?= $c['green'] ?>"><?= relfin_moeda($recPeriodo) ?></div><div class="sub"><?= $temFiltro ? 'pagamentos no período' : relfin_moeda($recAno) . ' no ano' ?></div></div>
            <div class="rf-kpi"><div class="lbl">Taxa de inadimplência</div><div class="val" style="color:<?= $c['red'] ?>"><?= number_format($taxaInad, 1, ',', '.') ?>%</div><div class="sub">vencido vs recebido (12m)</div></div>
            <div class="rf-kpi"><div class="lbl">Recebido via Banco Inter</div><div class="val" style="color:<?= $c['orange'] ?>"><?= relfin_moeda($recInter) ?></div><div class="sub"><?= $temFiltro ? 'no período' : 'total histórico' ?></div></div>
            <?php if ($interSaldo['saldo'] !== null): $sd = $interSaldo['saldo']; $disp = $sd['disponivel'] ?? $sd['saldo'] ?? 0; ?>
                <div class="rf-kpi rf-saldo"><div class="lbl" style="color:#ffe6d2">Saldo em conta (Inter)</div><div class="val" style="color:#fff"><?= relfin_moeda($disp) ?></div><div class="sub" style="color:#ffe6d2">disponível agora<?= $interSaldo['origem'] ? ' · ' . htmlspecialchars($interSaldo['origem']) : '' ?></div></div>
            <?php else: ?>
                <div class="rf-kpi"><div class="lbl">Saldo em conta (Inter)</div><div class="val" style="color:<?= $c['gray'] ?>;font-size:15px;">indisponível</div><div class="sub" title="<?= htmlspecialchars($interSaldo['erro'] ?? '') ?>"><?= htmlspecialchars(mb_strimwidth($interSaldo['erro'] ?? '', 0, 60, '…')) ?></div></div>
            <?php endif; ?>
        </div>

        <div class="rf-grid">
            <div class="rf-card"><h3>Recebido por mês (últimos 12 meses)</h3><canvas id="rfRec"></canvas></div>
            <div class="rf-card"><h3>Emitido x Recebido por mês</h3><canvas id="rfEmitRec"></canvas></div>
            <div class="rf-card"><h3>Recebíveis: a vencer x vencido</h3><canvas id="rfReceb"></canvas></div>
            <div class="rf-card"><h3>Aging da inadimplência (dias de atraso)</h3><canvas id="rfAging"></canvas></div>
            <div class="rf-card"><h3>Faturas por situação (valor)</h3><canvas id="rfStatus"></canvas></div>
            <div class="rf-card"><h3>Cobranças Banco Inter por status</h3><canvas id="rfInter"></canvas></div>
        </div>

        <div class="rf-tables">
            <div class="rf-card">
                <h3>🏆 Quem mais paga (Top 10)</h3>
                <table class="rf-table">
                    <thead><tr><th>Cliente</th><th style="text-align:center">Pagamentos</th><th style="text-align:right">Total pago</th></tr></thead>
                    <tbody>
                    <?php foreach ($topPagam as $t): ?>
                        <tr>
                            <td><a href="clientssummary.php?userid=<?= (int) $t->id ?>" target="_blank"><?= htmlspecialchars(relfin_nome($t)) ?></a></td>
                            <td style="text-align:center"><?= (int) $t->qtd ?></td>
                            <td style="text-align:right;font-weight:600;color:<?= $c['green'] ?>"><?= relfin_moeda($t->total) ?></td>
                        </tr>
                    <?php endforeach; ?>
                    <?php if (!count($topPagam)): ?><tr><td colspan="3" style="color:#8b93a0">Sem dados.</td></tr><?php endif; ?>
                    </tbody>
                </table>
            </div>
            <div class="rf-card">
                <h3>⚠️ Quem mais atrasa / inadimplentes (Top 15)</h3>
                <table class="rf-table">
                    <thead><tr><th>Cliente</th><th style="text-align:center">Vencidas</th><th style="text-align:center">Atraso máx.</th><th style="text-align:right">Em aberto</th></tr></thead>
                    <tbody>
                    <?php foreach ($topInad as $t): ?>
                        <tr>
                            <td><a href="clientssummary.php?userid=<?= (int) $t->id ?>" target="_blank"><?= htmlspecialchars(relfin_nome($t)) ?></a></td>
                            <td style="text-align:center"><?= (int) $t->qtd ?></td>
                            <td style="text-align:center"><span class="rf-badge" style="background:#fdecea;color:<?= $c['red'] ?>"><?= (int) $t->maxdias ?>d</span></td>
                            <td style="text-align:right;font-weight:600;color:<?= $c['red'] ?>"><?= relfin_moeda($t->total) ?></td>
                        </tr>
                    <?php endforeach; ?>
                    <?php if (!count($topInad)): ?><tr><td colspan="4" style="color:#8b93a0">Nenhum inadimplente. 🎉</td></tr><?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <?php
    // Chart.js embutido localmente (sem depender de CDN no admin). Fallback: CDN.
    $chartjs = @file_get_contents(__DIR__ . '/assets/chart.umd.min.js');
    if ($chartjs !== false && strlen($chartjs) > 1000) {
        echo "<script>\n" . $chartjs . "\n</script>\n";
    } else {
        echo '<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>' . "\n";
    }
    ?>
    <script>
    (function () {
        function money(v){ return 'R$ ' + Number(v).toLocaleString('pt-BR',{minimumFractionDigits:2,maximumFractionDigits:2}); }
        if (typeof Chart === 'undefined') { return; }
        Chart.defaults.font.family = "-apple-system, Segoe UI, Roboto, sans-serif";
        var moneyTick = { callback: function(v){ return money(v); } };
        var moneyTip = { callbacks: { label: function(ctx){ return (ctx.dataset.label ? ctx.dataset.label+': ' : '') + money(ctx.parsed.y != null ? ctx.parsed.y : ctx.parsed); } } };

        new Chart(document.getElementById('rfRec'), {
            type: 'line',
            data: { labels: <?= $json($labels) ?>, datasets: [{ label: 'Recebido', data: <?= $json(array_values($mapRec)) ?>, borderColor: '<?= $c['green'] ?>', backgroundColor: 'rgba(39,174,96,.12)', fill: true, tension: .3 }] },
            options: { plugins: { legend: { display: false }, tooltip: moneyTip }, scales: { y: { ticks: moneyTick, beginAtZero: true } } }
        });
        new Chart(document.getElementById('rfEmitRec'), {
            type: 'bar',
            data: { labels: <?= $json($labels) ?>, datasets: [
                { label: 'Emitido', data: <?= $json(array_values($mapEmit)) ?>, backgroundColor: '<?= $c['blue'] ?>' },
                { label: 'Recebido', data: <?= $json(array_values($mapRec)) ?>, backgroundColor: '<?= $c['green'] ?>' }
            ] },
            options: { plugins: { tooltip: moneyTip }, scales: { y: { ticks: moneyTick, beginAtZero: true } } }
        });
        new Chart(document.getElementById('rfReceb'), {
            type: 'doughnut',
            data: { labels: ['A vencer','Vencido'], datasets: [{ data: [<?= round($aVencer,2) ?>, <?= round($vencido,2) ?>], backgroundColor: ['<?= $c['orange'] ?>','<?= $c['red'] ?>'] }] },
            options: { plugins: { tooltip: moneyTip } }
        });
        new Chart(document.getElementById('rfAging'), {
            type: 'bar',
            data: { labels: ['1-30 dias','31-60','61-90','90+'], datasets: [{ label: 'Vencido', data: <?= $json($agingVals) ?>, backgroundColor: ['#f39c12','#e67e22','#d35400','#c0392b'] }] },
            options: { plugins: { legend: { display: false }, tooltip: moneyTip }, scales: { y: { ticks: moneyTick, beginAtZero: true } } }
        });
        new Chart(document.getElementById('rfStatus'), {
            type: 'pie',
            data: { labels: <?= $json($statusLabels) ?>, datasets: [{ data: <?= $json($statusVals) ?>, backgroundColor: ['<?= $c['green'] ?>','<?= $c['red'] ?>','<?= $c['gray'] ?>','<?= $c['blue'] ?>','<?= $c['purple'] ?>','<?= $c['teal'] ?>'] }] },
            options: { plugins: { tooltip: moneyTip } }
        });
        new Chart(document.getElementById('rfInter'), {
            type: 'bar',
            data: { labels: <?= $json($interStatusLabels) ?>, datasets: [{ label: 'Valor', data: <?= $json($interStatusVals) ?>, backgroundColor: '<?= $c['orange'] ?>' }] },
            options: { indexAxis: 'y', plugins: { legend: { display: false }, tooltip: moneyTip }, scales: { x: { ticks: moneyTick, beginAtZero: true } } }
        });
    })();
    </script>
    <?php
}
