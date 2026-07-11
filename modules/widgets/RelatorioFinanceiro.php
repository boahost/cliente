<?php

namespace WHMCS\Module\Widget;

use WHMCS\Module\AbstractWidget;
use WHMCS\Database\Capsule;

/**
 * Widget do Painel da Administração: resumo financeiro (recebíveis, vencido,
 * recebido) + saldo em conta do Banco Inter, com filtro por mês (via cookie
 * rf_widget_mes, para o filtro funcionar dentro do carregamento AJAX do widget).
 */
class RelatorioFinanceiro extends AbstractWidget
{
    protected $title = 'Resumo Financeiro';
    protected $description = 'Recebíveis, inadimplência e saldo do Banco Inter.';
    protected $weight = 150;
    protected $columns = 2;
    protected $cache = false;

    public function getData()
    {
        // Período (cookies enviados junto na requisição AJAX do widget).
        $val = function ($v) {
            $v = trim((string) $v);
            return preg_match('/^\d{4}-\d{2}-\d{2}$/', $v) ? $v : '';
        };
        $de  = $val($_COOKIE['rf_widget_de'] ?? '');
        $ate = $val($_COOKIE['rf_widget_ate'] ?? '');
        if ($de !== '' && $ate !== '' && $de > $ate) {
            $tmp = $de; $de = $ate; $ate = $tmp;
        }
        $temFiltro = ($de !== '' || $ate !== '');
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
        $fVenc = $clausula('duedate');
        $fPag  = $clausula('a.date');

        $kpi = Capsule::select("SELECT
            COALESCE(SUM(CASE WHEN status='Unpaid' THEN total END),0) areceber,
            COALESCE(SUM(CASE WHEN status='Unpaid' AND duedate < CURDATE() THEN total END),0) vencido,
            COUNT(CASE WHEN status='Unpaid' AND duedate < CURDATE() THEN 1 END) nvencidas
            FROM tblinvoices WHERE 1=1 {$fVenc}")[0];

        if ($temFiltro) {
            $recPeriodo = (float) Capsule::select("SELECT COALESCE(SUM(amountin),0) v FROM tblaccounts a WHERE 1=1 {$fPag}")[0]->v;
            $recAno = null;
        } else {
            $recPeriodo = (float) Capsule::table('tblaccounts')->whereRaw('YEAR(date)=YEAR(CURDATE()) AND MONTH(date)=MONTH(CURDATE())')->sum('amountin');
            $recAno = (float) Capsule::table('tblaccounts')->whereRaw('YEAR(date)=YEAR(CURDATE())')->sum('amountin');
        }

        // Saldo Inter (reutiliza a lógica do addon).
        $saldo = null;
        $saldoErro = null;
        $fn = ROOTDIR . '/modules/addons/relatoriofinanceiro/relatoriofinanceiro.php';
        if (file_exists($fn)) {
            require_once $fn;
            if (function_exists('relfin_saldo_inter')) {
                $r = \relfin_saldo_inter([]);
                $saldo = $r['saldo'];
                $saldoErro = $r['erro'];
            }
        }

        return [
            'de'         => $de,
            'ate'        => $ate,
            'temFiltro'  => $temFiltro,
            'aReceber'   => (float) $kpi->areceber,
            'vencido'    => (float) $kpi->vencido,
            'nVencidas'  => (int) $kpi->nvencidas,
            'recPeriodo' => $recPeriodo,
            'recAno'     => $recAno,
            'saldo'      => $saldo,
            'saldoErro'  => $saldoErro,
        ];
    }

    public function generateOutput($data)
    {
        $money = function ($v) {
            return 'R$ ' . number_format((float) $v, 2, ',', '.');
        };
        $deVal  = htmlspecialchars($data['de']);
        $ateVal = htmlspecialchars($data['ate']);

        // Saldo.
        if (!empty($data['saldo'])) {
            $disp = $data['saldo']['disponivel'] ?? $data['saldo']['saldo'] ?? 0;
            $saldoHtml = '<div class="rfw-card rfw-saldo"><div class="rfw-lbl">Saldo em conta (Inter)</div>'
                . '<div class="rfw-val">' . $money($disp) . '</div><div class="rfw-sub">disponível agora</div></div>';
        } else {
            $msg = htmlspecialchars(mb_strimwidth((string) ($data['saldoErro'] ?? 'indisponível'), 0, 90, '…'));
            $saldoHtml = '<div class="rfw-card"><div class="rfw-lbl">Saldo em conta (Inter)</div>'
                . '<div class="rfw-val" style="font-size:15px;color:#8b93a0">indisponível</div>'
                . '<div class="rfw-sub" title="' . htmlspecialchars((string) ($data['saldoErro'] ?? '')) . '">' . $msg . '</div></div>';
        }

        $aReceber = $money($data['aReceber']);
        $vencido  = $money($data['vencido']);
        $recPer   = $money($data['recPeriodo']);
        $nVenc    = (int) $data['nVencidas'];
        $recSub   = $data['temFiltro'] ? 'pagamentos no período' : ($money($data['recAno']) . ' no ano');
        $recLbl   = $data['temFiltro'] ? 'Recebido no período' : 'Recebido no mês';

        return <<<HTML
<style>
.rfw-top { display:flex; align-items:center; gap:8px; padding:4px 2px 10px; flex-wrap:wrap; }
.rfw-top label { font-size:12px; font-weight:600; color:#4a5261; margin:0; }
.rfw-top input { padding:4px 7px; border:1px solid #cfd6df; border-radius:7px; font-size:13px; background:#fff; }
.rfw-wrap { display:grid; grid-template-columns:repeat(4,1fr); gap:10px; padding:2px; }
@media (max-width:900px){ .rfw-wrap{ grid-template-columns:repeat(2,1fr);} }
.rfw-card { border:1px solid #e6e9ee; border-radius:10px; padding:12px 14px; background:#fff; }
.rfw-lbl { font-size:10px; letter-spacing:.5px; text-transform:uppercase; color:#8b93a0; font-weight:600; }
.rfw-val { font-size:20px; font-weight:700; margin-top:4px; }
.rfw-sub { font-size:11px; color:#8b93a0; margin-top:2px; }
.rfw-saldo { background:linear-gradient(135deg,#FF7A00,#ff9838); border:none; }
.rfw-saldo .rfw-lbl,.rfw-saldo .rfw-sub { color:#ffe6d2; }
.rfw-saldo .rfw-val { color:#fff; }
.rfw-foot { text-align:right; padding:8px 4px 2px; }
</style>
<div class="rfw-top">
    <label><i class="fa fa-calendar"></i> Período:</label>
    <span>De <input type="date" id="rfw-de" value="{$deVal}"></span>
    <span>até <input type="date" id="rfw-ate" value="{$ateVal}"></span>
    <button class="btn btn-xs btn-primary" onclick="var d=document.getElementById('rfw-de').value,a=document.getElementById('rfw-ate').value;document.cookie='rf_widget_de='+d+';path=/;max-age=31536000';document.cookie='rf_widget_ate='+a+';path=/;max-age=31536000';location.reload();">Aplicar</button>
    <button class="btn btn-xs btn-default" onclick="document.cookie='rf_widget_de=;path=/;max-age=0';document.cookie='rf_widget_ate=;path=/;max-age=0';location.reload();">Limpar</button>
</div>
<div class="rfw-wrap">
    <div class="rfw-card"><div class="rfw-lbl">A Receber</div><div class="rfw-val" style="color:#1478e0">{$aReceber}</div><div class="rfw-sub">em aberto</div></div>
    <div class="rfw-card"><div class="rfw-lbl">Vencido</div><div class="rfw-val" style="color:#c0392b">{$vencido}</div><div class="rfw-sub">{$nVenc} faturas</div></div>
    <div class="rfw-card"><div class="rfw-lbl">{$recLbl}</div><div class="rfw-val" style="color:#27ae60">{$recPer}</div><div class="rfw-sub">{$recSub}</div></div>
    {$saldoHtml}
</div>
<div class="rfw-foot">
    <a href="addonmodules.php?module=relatoriofinanceiro" class="btn btn-sm btn-default"><i class="fa fa-line-chart"></i> Ver relatório completo</a>
</div>
HTML;
    }
}
