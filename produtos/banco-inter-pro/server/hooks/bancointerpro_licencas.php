<?php

/**
 * Hooks do produto Banco Inter Pro (lado VENDEDOR).
 *
 * Instalar em: <whmcs>/includes/hooks/bancointerpro_licencas.php
 * NÃO faz parte do pacote entregue ao cliente.
 *
 * Responsabilidade: emitir a chave de licença quando o cliente compra o produto
 * e publicá-la onde ele consiga ver (campo customizado do serviço).
 *
 * O status da licença NÃO é gerido aqui de propósito — ele é derivado do próprio
 * serviço no WHMCS em tempo de validação (ver server/lib/LicenseStore.php). Ou
 * seja: suspender/cancelar/reativar o serviço já reflete na licença sozinho,
 * sem hook nenhum e sem risco de dessincronizar.
 */

if (!defined('WHMCS')) {
    die('This file cannot be accessed directly');
}

use WHMCS\Database\Capsule;
use BoaHost\BancoInterPro\Server\LicenseStore;

require_once __DIR__ . '/../../licenca/config.php';
require_once __DIR__ . '/../../licenca/lib/LicenseStore.php';

/**
 * IDs dos produtos que emitem licença deste produto.
 * Ajuste após criar o produto no WHMCS (Configurações > Produtos/Serviços).
 */
function bancointerpro_produtos_licenciados()
{
    return defined('BANCOINTERPRO_PIDS') ? array_map('intval', array_filter(explode(',', BANCOINTERPRO_PIDS))) : [];
}

/**
 * Nome do campo customizado (no produto) onde a chave fica visível ao cliente.
 * Crie-o como: Tipo "Text Box", marcado "Admin Only" = NÃO (cliente precisa ver)
 * e "Show on Order Form" = NÃO.
 */
const BANCOINTERPRO_CF_NOME = 'Chave de Licença';

/**
 * Emite a licença e grava no campo customizado do serviço.
 * Idempotente: rodar de novo não gera chave nova.
 */
function bancointerpro_emitir_licenca($serviceId)
{
    try {
        $svc = Capsule::table('tblhosting')->where('id', (int) $serviceId)->first();
        if (!$svc) {
            return;
        }
        $pids = bancointerpro_produtos_licenciados();
        if ($pids && !in_array((int) $svc->packageid, $pids, true)) {
            return; // não é um produto licenciado
        }

        $chave = LicenseStore::createForService((int) $svc->id, (int) $svc->userid);

        // Publica no campo customizado, se ele existir.
        $fieldId = Capsule::table('tblcustomfields')
            ->where('type', 'product')
            ->where('relid', (int) $svc->packageid)
            ->where('fieldname', 'LIKE', BANCOINTERPRO_CF_NOME . '%')
            ->value('id');

        if ($fieldId) {
            Capsule::table('tblcustomfieldsvalues')->updateOrInsert(
                ['fieldid' => $fieldId, 'relid' => (int) $svc->id],
                ['value' => $chave]
            );
        }

        logActivity('Banco Inter Pro: licença ' . $chave . ' emitida para o serviço #' . $svc->id);
    } catch (\Throwable $e) {
        logActivity('Banco Inter Pro: falha ao emitir licença do serviço #' . $serviceId . ': ' . $e->getMessage());
    }
}

// Pedido aceito -> emite. Cobre o fluxo normal de compra.
add_hook('AcceptOrder', 1, function ($vars) {
    try {
        $ids = Capsule::table('tblhosting')->where('orderid', (int) $vars['orderid'])->pluck('id');
        foreach ($ids as $id) {
            bancointerpro_emitir_licenca($id);
        }
    } catch (\Throwable $e) {
        // silencioso: nunca quebrar a aceitação do pedido
    }
});

// Serviço criado/alterado pelo admin -> rede de segurança (idempotente).
add_hook('AfterModuleCreate', 1, function ($vars) {
    if (!empty($vars['serviceid'])) {
        bancointerpro_emitir_licenca($vars['serviceid']);
    }
});
