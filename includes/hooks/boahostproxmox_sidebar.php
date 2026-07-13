<?php
/**
 * BoaHost Proxmox — ajustes na sidebar "Ações" da página de detalhes do serviço.
 * Adiciona um botão "Início" (voltar pra Área do Cliente). Escopado apenas aos
 * serviços do módulo boahostproxmox (não afeta hospedagens Plesk/outros).
 */

use WHMCS\Database\Capsule;

if (!defined('WHMCS')) {
    die('This file cannot be accessed directly');
}

add_hook('ClientAreaPrimarySidebar', 1, function ($primarySidebar) {

    if (($_GET['action'] ?? '') !== 'productdetails') {
        return;
    }
    $serviceId = (int) ($_GET['id'] ?? 0);
    if ($serviceId <= 0) {
        return;
    }

    // Só nos serviços do módulo boahostproxmox.
    try {
        $servertype = Capsule::table('tblhosting')
            ->join('tblproducts', 'tblproducts.id', '=', 'tblhosting.packageid')
            ->where('tblhosting.id', $serviceId)
            ->value('tblproducts.servertype');
    } catch (\Throwable $e) {
        return;
    }
    if ($servertype !== 'boahostproxmox') {
        return;
    }

    $actions = $primarySidebar->getChild('Service Details Actions');
    if (!$actions) {
        return;
    }

    // Botão "Início" no topo do painel "Ações": volta pra página limpa DESTE serviço.
    $actions->addChild('bhpx-inicio', array(
        'label' => 'Início',
        'uri'   => 'clientarea.php?action=productdetails&id=' . $serviceId,
        'icon'  => 'fas fa-home',
        'order' => 1,
    ));
});
