<?php
/**
 * Adiciona o "Relatório Financeiro" ao menu Relatórios do admin (e um atalho
 * no topo). Injeta via JS no cabeçalho de todas as páginas admin, localizando
 * o dropdown "Relatórios" pelo texto (funciona em qualquer tema/idioma).
 */

if (!defined("WHMCS")) {
    die("This file cannot be accessed directly");
}

add_hook('AdminAreaHeaderOutput', 1, function ($vars) {
    $url = 'addonmodules.php?module=relatoriofinanceiro';
    return <<<HTML
<script>
(function () {
    function addItem() {
        if (document.getElementById('rf-menu-item')) { return; }
        var href = '{$url}';
        if (window.csrfToken) { href += '&token=' + window.csrfToken; }

        // Localiza o dropdown "Relatórios" pelo texto do toggle.
        var toggles = document.querySelectorAll('.dropdown-toggle, a[data-toggle="dropdown"]');
        var alvo = null;
        for (var i = 0; i < toggles.length; i++) {
            var t = (toggles[i].textContent || '').trim().toLowerCase();
            if (t.indexOf('relat') === 0 || t.indexOf('report') === 0) {
                var ul = toggles[i].parentNode.querySelector('ul.dropdown-menu, ul');
                if (ul) { alvo = ul; break; }
            }
        }
        var link = '<a href="' + href + '"><i class="fa fa-line-chart"></i> Relatório Financeiro</a>';
        if (alvo) {
            var li = document.createElement('li');
            li.id = 'rf-menu-item';
            li.innerHTML = link;
            alvo.appendChild(li);
        }
    }
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', addItem);
    } else {
        addItem();
    }
})();
</script>
HTML;
});
