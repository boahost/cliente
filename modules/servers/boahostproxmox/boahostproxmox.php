<?php
/**
 * BoaHost Proxmox VE — Módulo de provisionamento de VPS KVM para WHMCS.
 *
 * Provisiona VMs no Proxmox VE clonando um template cloud-init, com controle de
 * energia, console noVNC, uso de recursos e IPs na área do cliente.
 *
 * @author BoaHost
 */

if (!defined('WHMCS')) {
    die('This file cannot be accessed directly');
}

use WHMCS\Database\Capsule;
use BoaHostProxmox\ProxmoxAPI;
use BoaHostProxmox\ProxmoxException;
use BoaHostProxmox\PfSenseAPI;

require_once __DIR__ . '/lib/ProxmoxAPI.php';
require_once __DIR__ . '/lib/PfSenseAPI.php';

/** Carrega config.local.php do módulo (credenciais internas). */
function boahostproxmox_localCfg(): array
{
    $lf = __DIR__ . '/config.local.php';
    return is_file($lf) ? (array) include $lf : [];
}

/** Cliente da API pfSense a partir do config.local. */
function boahostproxmox_pf(array $local = null): PfSenseAPI
{
    $local = $local ?? boahostproxmox_localCfg();
    return new PfSenseAPI([
        'host'      => $local['pfHost'] ?? '',
        'apiKey'    => $local['pfApiKey'] ?? '',
        'verifySsl' => (bool) ($local['pfVerifySsl'] ?? false),
        'iface'     => $local['pfIface'] ?? 'wan',
    ]);
}

function boahostproxmox_ensureNatTable(): void
{
    if (!Capsule::schema()->hasTable('mod_boahostproxmox_nat')) {
        Capsule::schema()->create('mod_boahostproxmox_nat', function ($t) {
            $t->increments('id');
            $t->integer('serviceid')->index();
            $t->integer('vmid');
            $t->integer('natid');
            $t->string('protocol', 8);
            $t->integer('external_port');
            $t->integer('internal_port');
            $t->string('target_ip', 45);
            $t->timestamp('created_at')->nullable();
        });
    }
}

/**
 * Reserva um IP fixo (DHCP static mapping por MAC) no pfSense, garantindo que a
 * VM sempre pegue o mesmo IP — mantém o NAT estável.
 * @return array|null ['ip','mac','staticmap_id']
 */
function boahostproxmox_reserveIp(ProxmoxAPI $api, string $node, int $vmid, array $local, string $hostname): ?array
{
    $cfg = (array) $api->getConfig($node, $vmid);
    if (!preg_match('/([0-9A-Fa-f]{2}(?::[0-9A-Fa-f]{2}){5})/', $cfg['net0'] ?? '', $m)) {
        return null;
    }
    $mac = strtolower($m[1]);
    $parent = $local['lanParent'] ?? 'lan';
    $pf = boahostproxmox_pf($local);

    // Reservas existentes: se o MAC já tem, reaproveita; senão coleta IPs usados.
    $used = [];
    foreach ($pf->listStaticMappings($parent) as $sm) {
        if (!empty($sm['ipaddr'])) {
            $used[$sm['ipaddr']] = 1;
        }
        if (!empty($sm['mac']) && strtolower($sm['mac']) === $mac) {
            return ['ip' => $sm['ipaddr'] ?? '', 'mac' => $mac, 'staticmap_id' => (int) ($sm['id'] ?? 0)];
        }
    }

    $start = ip2long($local['staticIpMin'] ?? '192.168.1.201');
    $end   = ip2long($local['staticIpMax'] ?? '192.168.1.254');
    $chosen = '';
    for ($i = $start; $i <= $end; $i++) {
        $cand = long2ip($i);
        if (!isset($used[$cand])) {
            $chosen = $cand;
            break;
        }
    }
    if ($chosen === '') {
        return null;
    }
    $res = $pf->createStaticMapping($parent, $mac, $chosen, substr(preg_replace('/[^a-zA-Z0-9\-]/', '-', $hostname), 0, 60), 'WHMCS VM ' . $vmid);
    return ['ip' => $chosen, 'mac' => $mac, 'staticmap_id' => (int) ($res['id'] ?? 0)];
}

/* ====================================================================== */
/* Metadados e configuração                                               */
/* ====================================================================== */

function boahostproxmox_MetaData()
{
    return [
        'DisplayName' => 'BoaHost Proxmox VE (KVM VPS)',
        'APIVersion'  => '1.1',
        'RequiresServer' => true,
        'DefaultNonSSLPort' => '8006',
        'DefaultSSLPort'    => '8006',
        'ServiceSingleSignOnLabel' => 'Abrir Console',
    ];
}

/**
 * Opções configuráveis do produto (aba "Configuração do Módulo").
 */
function boahostproxmox_ConfigOptions()
{
    return [
        'node' => [
            'FriendlyName' => 'Node (deixe vazio = primeiro online)',
            'Type' => 'text', 'Size' => '20', 'Default' => '',
            'Description' => 'Ex.: pve01',
        ],
        'templateid' => [
            'FriendlyName' => 'Template VMID (cloud-init) para clonar',
            'Type' => 'text', 'Size' => '10',
            'Description' => 'ID do template cloud-init que será clonado a cada VPS.',
        ],
        'storage' => [
            'FriendlyName' => 'Storage do disco',
            'Type' => 'text', 'Size' => '20', 'Default' => 'VMS',
        ],
        'bridge' => [
            'FriendlyName' => 'Bridge de rede',
            'Type' => 'text', 'Size' => '15', 'Default' => 'vmbr2',
        ],
        'cores' => [
            'FriendlyName' => 'vCPU (cores)',
            'Type' => 'text', 'Size' => '5', 'Default' => '1',
        ],
        'memory' => [
            'FriendlyName' => 'Memória (MB)',
            'Type' => 'text', 'Size' => '8', 'Default' => '1024',
        ],
        'disk' => [
            'FriendlyName' => 'Disco (GB)',
            'Type' => 'text', 'Size' => '6', 'Default' => '20',
        ],
        'netrate' => [
            'FriendlyName' => 'Limite de rede (MB/s, vazio = ilimitado)',
            'Type' => 'text', 'Size' => '6', 'Default' => '',
        ],
        'ciuser' => [
            'FriendlyName' => 'Usuário cloud-init',
            'Type' => 'text', 'Size' => '12', 'Default' => 'root',
        ],
        'ipconfig' => [
            'FriendlyName' => 'Rede da VM',
            'Type' => 'dropdown',
            'Options' => 'dhcp,static',
            'Default' => 'dhcp',
            'Description' => 'DHCP: pega IP automático. Static: usa o "IP Dedicado" do serviço.',
        ],
        'gateway' => [
            'FriendlyName' => 'Gateway (modo static)',
            'Type' => 'text', 'Size' => '16', 'Default' => '',
        ],
        'nameserver' => [
            'FriendlyName' => 'DNS',
            'Type' => 'text', 'Size' => '24', 'Default' => '1.1.1.1 8.8.8.8',
        ],
    ];
}

/* ====================================================================== */
/* Conexão                                                                */
/* ====================================================================== */

/**
 * Constrói o cliente da API a partir dos dados do Servidor (WHMCS).
 * Usuário com '!' => API Token (senha = secret). Senão, usuário/senha (ticket).
 */
function boahostproxmox_api(array $params): ProxmoxAPI
{
    $host = $params['serverhostname'] ?: ($params['serverip'] ?? '');
    $port = (int) ($params['serverport'] ?? 0) ?: 8006;
    $user = $params['serverusername'] ?? '';
    $pass = $params['serverpassword'] ?? '';
    $hash = $params['serveraccesshash'] ?? '';

    $cfg = ['host' => $host, 'port' => $port, 'verifySsl' => false];

    if (strpos($user, '!') !== false) {
        // API Token: username = "root@pam!whmcs", secret = access hash (ou senha)
        $cfg['tokenId'] = $user;
        $cfg['tokenSecret'] = $hash !== '' ? $hash : $pass;
    } else {
        // Ticket: usuário/realm/senha
        $realm = 'pam';
        if (strpos($user, '@') !== false) {
            [$user, $realm] = explode('@', $user, 2);
        }
        $cfg['username'] = $user;
        $cfg['realm'] = $realm;
        $cfg['password'] = $pass;
    }

    // Override por config local (contorna a criptografia de credenciais do WHMCS
    // e/ou aponta para o Proxmox interno). Valores não-vazios têm precedência.
    $local = __DIR__ . '/config.local.php';
    if (is_file($local)) {
        $lc = include $local;
        if (is_array($lc)) {
            foreach ($lc as $k => $v) {
                if ($v !== '' && $v !== null) {
                    $cfg[$k] = $v;
                }
            }
        }
    }
    return new ProxmoxAPI($cfg);
}

/** Node configurado ou primeiro online. */
function boahostproxmox_node(ProxmoxAPI $api, array $params): string
{
    $node = trim($params['configoption1'] ?? '');
    return $node !== '' ? $node : $api->firstNode();
}

/** Testa a conexão (botão na config do servidor). */
function boahostproxmox_TestConnection(array $params)
{
    try {
        $api = boahostproxmox_api($params);
        $v = $api->version();
        $nodes = array_map(function ($n) { return $n['node']; }, (array) $api->nodes());
        logActivity('BoaHost Proxmox: conexão OK (v' . ($v['version'] ?? '?') . ', nodes: ' . implode(',', $nodes) . ')');
        return ['success' => true, 'error' => ''];
    } catch (\Throwable $e) {
        return ['success' => false, 'error' => $e->getMessage()];
    }
}

/* ====================================================================== */
/* Mapa serviço -> VMID                                                   */
/* ====================================================================== */

function boahostproxmox_ensureTable(): void
{
    $sc = Capsule::schema();
    if (!$sc->hasTable('mod_boahostproxmox')) {
        $sc->create('mod_boahostproxmox', function ($t) {
            $t->integer('serviceid')->primary();
            $t->integer('vmid');
            $t->string('node', 64);
            $t->string('ip', 45)->nullable();
            $t->string('mac', 32)->nullable();
            $t->integer('staticmap_id')->nullable();
            $t->timestamp('created_at')->nullable();
        });
    } else {
        // Colunas de IP fixo (adicionadas em versão posterior).
        foreach (['ip' => 'string', 'mac' => 'string', 'staticmap_id' => 'integer'] as $col => $type) {
            if (!$sc->hasColumn('mod_boahostproxmox', $col)) {
                $sc->table('mod_boahostproxmox', function ($t) use ($col, $type) {
                    if ($type === 'integer') {
                        $t->integer($col)->nullable();
                    } else {
                        $t->string($col, 45)->nullable();
                    }
                });
            }
        }
    }
}

function boahostproxmox_getVm(int $serviceid)
{
    boahostproxmox_ensureTable();
    return Capsule::table('mod_boahostproxmox')->where('serviceid', $serviceid)->first();
}

function boahostproxmox_saveVm(int $serviceid, int $vmid, string $node): void
{
    boahostproxmox_ensureTable();
    Capsule::table('mod_boahostproxmox')->updateOrInsert(
        ['serviceid' => $serviceid],
        ['vmid' => $vmid, 'node' => $node, 'created_at' => date('Y-m-d H:i:s')]
    );
}

/**
 * Resolve node+vmid do serviço. Prioriza o mapa; cai para o "username" (vmXXX).
 * @return array{0:string,1:int}
 * @throws ProxmoxException
 */
function boahostproxmox_resolve(ProxmoxAPI $api, array $params): array
{
    $rec = boahostproxmox_getVm((int) $params['serviceid']);
    if ($rec) {
        return [$rec->node, (int) $rec->vmid];
    }
    if (preg_match('/(\d+)/', (string) ($params['username'] ?? ''), $m)) {
        return [boahostproxmox_node($api, $params), (int) $m[1]];
    }
    throw new ProxmoxException('VMID do serviço não encontrado.');
}

/**
 * Habilita login SSH por senha (PasswordAuthentication + PermitRootLogin) na VM,
 * via qemu-guest-agent, logo após o provisionamento — o produto entrega root+senha
 * e as imagens cloud do Ubuntu vêm com senha desabilitada por padrão.
 * Best-effort: espera o agent subir e NUNCA lança (não interrompe o provisionamento).
 */
function boahostproxmox_enableSshPassword(ProxmoxAPI $api, string $node, int $vmid): void
{
    try {
        // Espera o guest-agent subir (cloud-init no 1º boot leva ~20-60s).
        $ready = false;
        for ($i = 0; $i < 20; $i++) {
            if ($api->agentReady($node, $vmid)) {
                $ready = true;
                break;
            }
            sleep(3);
        }
        if (!$ready) {
            return;
        }
        // Windows usa cloudbase-init + RDP — nada de sshd. Auto-detecta e pula.
        if ($api->agentIsWindows($node, $vmid)) {
            return;
        }
        $script = "printf 'PasswordAuthentication yes\\nPermitRootLogin yes\\n' > /etc/ssh/sshd_config.d/00-boahost.conf; "
            . "for f in /etc/ssh/sshd_config.d/*.conf /etc/ssh/sshd_config; do "
            . "[ -f \"\$f\" ] && sed -i -E 's/^[[:space:]]*PasswordAuthentication[[:space:]]+no/PasswordAuthentication yes/I; "
            . "s/^[[:space:]]*PermitRootLogin[[:space:]]+(no|prohibit-password)/PermitRootLogin yes/I' \"\$f\"; "
            . "done; "
            . "systemctl restart ssh 2>/dev/null || systemctl restart sshd 2>/dev/null || service ssh restart 2>/dev/null || true";
        $api->agentExecWait($node, $vmid, ['/bin/bash', '-c', $script], 25);
    } catch (\Throwable $e) {
        logActivity('BoaHost Proxmox: aviso ao habilitar SSH por senha VM ' . $vmid . ': ' . $e->getMessage());
    }
}

/* ====================================================================== */
/* Provisionamento                                                        */
/* ====================================================================== */

function boahostproxmox_CreateAccount(array $params)
{
    try {
        $api  = boahostproxmox_api($params);
        $node = boahostproxmox_node($api, $params);

        $templateId = (int) trim($params['configoption2'] ?? '');
        if ($templateId <= 0) {
            return 'Configuração inválida: informe o Template VMID (cloud-init) no produto.';
        }

        $storage = trim($params['configoption3'] ?? 'VMS');
        $bridge  = trim($params['configoption4'] ?? 'vmbr0');
        $cores   = (int) ($params['configoption5'] ?? 1) ?: 1;
        $memory  = (int) ($params['configoption6'] ?? 1024) ?: 1024;
        $diskGb  = (int) ($params['configoption7'] ?? 20) ?: 20;
        $netrate = trim($params['configoption8'] ?? '');
        $ciuser  = trim($params['configoption9'] ?? 'root') ?: 'root';
        $ipmode  = trim($params['configoption10'] ?? 'dhcp') ?: 'dhcp';
        $gateway = trim($params['configoption11'] ?? '');
        $dns     = trim($params['configoption12'] ?? '1.1.1.1 8.8.8.8');

        // Já existe? (idempotência)
        if ($rec = boahostproxmox_getVm((int) $params['serviceid'])) {
            return 'VM já provisionada (VMID ' . $rec->vmid . ').';
        }

        $vmid = $api->nextId();
        $hostname = $params['domain'] ?: ('vps-' . $params['serviceid']);
        $hostname = preg_replace('/[^a-zA-Z0-9\-\.]/', '-', $hostname);
        $password = $params['password'] ?: '';

        // 1) Clonar o template (full clone) no mesmo node.
        $upid = $api->cloneVM($node, $templateId, [
            'newid'   => $vmid,
            'name'    => substr($hostname, 0, 60),
            'full'    => 1,
            'storage' => $storage,
            'target'  => $node,
        ]);
        if (is_string($upid) && strpos($upid, 'UPID') === 0) {
            $api->waitTask($node, $upid, 300);
        }

        // 2) Ajustar recursos + cloud-init.
        $net = 'virtio,bridge=' . $bridge;
        if ($netrate !== '') {
            $net .= ',rate=' . (int) $netrate;
        }
        $conf = [
            'cores'   => $cores,
            'sockets' => 1,
            'memory'  => $memory,
            'net0'    => $net,
            'ciuser'  => $ciuser,
            'nameserver' => $dns,
            'agent'   => 1,
        ];
        if ($password !== '') {
            $conf['cipassword'] = $password;
        }
        if ($ipmode === 'static' && !empty($params['dedicatedip'])) {
            $ip = $params['dedicatedip'];
            $cidr = strpos($ip, '/') !== false ? $ip : ($ip . '/24');
            $conf['ipconfig0'] = 'ip=' . $cidr . ($gateway !== '' ? ',gw=' . $gateway : '');
        } else {
            $conf['ipconfig0'] = 'ip=dhcp';
        }
        $api->setConfig($node, $vmid, $conf);

        // 3) Redimensionar o disco para o tamanho do plano (o disco do template
        //    costuma ser "scsi0"; se o template usar outro, ajuste aqui).
        try {
            $api->resizeDisk($node, $vmid, 'scsi0', $diskGb . 'G');
        } catch (\Throwable $e) {
            // disco pode se chamar virtio0/sata0 conforme o template — não fatal
            logActivity('BoaHost Proxmox: aviso ao redimensionar disco VM ' . $vmid . ': ' . $e->getMessage());
        }

        // 4) Guardar mapa. O vmid fica em mod_boahostproxmox (fonte primária).
        //    O "Nome de Usuário" do serviço mostra o usuário de ACESSO real (root),
        //    não o vmXXX interno — o cliente entra por SSH como esse usuário + senha.
        boahostproxmox_saveVm((int) $params['serviceid'], $vmid, $node);
        try {
            Capsule::table('tblhosting')->where('id', $params['serviceid'])
                ->update(['username' => $ciuser]);
        } catch (\Throwable $e) {
        }

        // 5) Reserva de IP fixo (DHCP static por MAC) ANTES de ligar, para a VM
        //    já subir com IP estável (NAT confiável).
        if ($ipmode !== 'static') {
            try {
                $reserve = boahostproxmox_reserveIp($api, $node, $vmid, boahostproxmox_localCfg(), $hostname);
                if ($reserve) {
                    Capsule::table('mod_boahostproxmox')->where('serviceid', (int) $params['serviceid'])->update([
                        'ip' => $reserve['ip'], 'mac' => $reserve['mac'], 'staticmap_id' => $reserve['staticmap_id'],
                    ]);
                    if (!empty($params['dedicatedip']) === false && !empty($reserve['ip'])) {
                        Capsule::table('tblhosting')->where('id', $params['serviceid'])->update(['dedicatedip' => $reserve['ip']]);
                    }
                }
            } catch (\Throwable $e) {
                logActivity('BoaHost Proxmox: aviso reserva IP fixo VM ' . $vmid . ': ' . $e->getMessage());
            }
        }

        $upid = $api->power($node, $vmid, 'start');
        if (is_string($upid) && strpos($upid, 'UPID') === 0) {
            $api->waitTask($node, $upid, 120);
        }

        // 6) Libera acesso SSH por senha (best-effort, via guest-agent).
        boahostproxmox_enableSshPassword($api, $node, $vmid);

        return 'success';
    } catch (\Throwable $e) {
        logActivity('BoaHost Proxmox CreateAccount #' . ($params['serviceid'] ?? '?') . ': ' . $e->getMessage());
        return $e->getMessage();
    }
}

function boahostproxmox_SuspendAccount(array $params)
{
    try {
        $api = boahostproxmox_api($params);
        [$node, $vmid] = boahostproxmox_resolve($api, $params);
        $st = (array) $api->status($node, $vmid);
        if (($st['status'] ?? '') === 'running') {
            $upid = $api->power($node, $vmid, 'stop');
            if (is_string($upid) && strpos($upid, 'UPID') === 0) {
                $api->waitTask($node, $upid, 60);
            }
        }
        return 'success';
    } catch (\Throwable $e) {
        return $e->getMessage();
    }
}

function boahostproxmox_UnsuspendAccount(array $params)
{
    try {
        $api = boahostproxmox_api($params);
        [$node, $vmid] = boahostproxmox_resolve($api, $params);
        $st = (array) $api->status($node, $vmid);
        if (($st['status'] ?? '') !== 'running') {
            $upid = $api->power($node, $vmid, 'start');
            if (is_string($upid) && strpos($upid, 'UPID') === 0) {
                $api->waitTask($node, $upid, 60);
            }
        }
        return 'success';
    } catch (\Throwable $e) {
        return $e->getMessage();
    }
}

function boahostproxmox_TerminateAccount(array $params)
{
    try {
        $api = boahostproxmox_api($params);
        [$node, $vmid] = boahostproxmox_resolve($api, $params);
        $st = (array) $api->status($node, $vmid);
        if (($st['status'] ?? '') === 'running') {
            try {
                $api->waitTask($node, $api->power($node, $vmid, 'stop'), 60);
            } catch (\Throwable $e) {
            }
        }
        $upid = $api->deleteVM($node, $vmid, true);
        if (is_string($upid) && strpos($upid, 'UPID') === 0) {
            $api->waitTask($node, $upid, 120);
        }

        // Remove redirecionamentos de porta + reserva de IP fixo no pfSense.
        try {
            boahostproxmox_ensureNatTable();
            $local = boahostproxmox_localCfg();
            $pf = boahostproxmox_pf($local);
            $touched = false;
            foreach (Capsule::table('mod_boahostproxmox_nat')->where('serviceid', (int) $params['serviceid'])->get() as $r) {
                try { $pf->deletePortForward((int) $r->natid); $touched = true; } catch (\Throwable $e) {}
            }
            Capsule::table('mod_boahostproxmox_nat')->where('serviceid', (int) $params['serviceid'])->delete();

            $rec = boahostproxmox_getVm((int) $params['serviceid']);
            if ($rec && !empty($rec->staticmap_id)) {
                try { $pf->deleteStaticMapping($local['lanParent'] ?? 'lan', (int) $rec->staticmap_id); $touched = true; } catch (\Throwable $e) {}
            }
            if ($touched) {
                try { $pf->apply(); } catch (\Throwable $e) {}
            }
        } catch (\Throwable $e) {
        }

        boahostproxmox_ensureTable();
        Capsule::table('mod_boahostproxmox')->where('serviceid', $params['serviceid'])->delete();
        return 'success';
    } catch (\Throwable $e) {
        return $e->getMessage();
    }
}

function boahostproxmox_ChangePassword(array $params)
{
    try {
        $api = boahostproxmox_api($params);
        [$node, $vmid] = boahostproxmox_resolve($api, $params);
        $api->setConfig($node, $vmid, ['cipassword' => $params['password']]);
        // cloud-init aplica a nova senha no próximo boot; reinicia para valer.
        try {
            $api->power($node, $vmid, 'reboot');
        } catch (\Throwable $e) {
        }
        return 'success';
    } catch (\Throwable $e) {
        return $e->getMessage();
    }
}

/* ====================================================================== */
/* Área do cliente + ações de energia                                     */
/* ====================================================================== */

function boahostproxmox_ClientAreaCustomButtonArray()
{
    return [
        // 'Console' removido do menu Ações — já existe no painel "Gerenciar".
        'Ligar'     => 'start',
        'Desligar'  => 'shutdown',
        'Forçar Desligar' => 'stop',
        'Reiniciar' => 'reboot',
        'Reinstalar' => 'reinstall',
    ];
    // NOTA: snapshots e redirecionamentos NÃO entram aqui (dependem de dados de
    // formulário). São tratados via ?bhpx_do=... dentro de boahostproxmox_ClientArea.
}

/** IPv4 atual da VM (via agent) — alvo do redirecionamento. */
function boahostproxmox_vmIpv4(ProxmoxAPI $api, string $node, int $vmid): string
{
    foreach ($api->agentInterfaces($node, $vmid) as $ip) {
        if (strpos($ip, ':') === false && strpos($ip, '127.') !== 0) {
            return $ip;
        }
    }
    return '';
}

/** Cria um redirecionamento de porta (WAN:externa -> IP da VM:interna) no pfSense. */
function boahostproxmox_addPortForward(array $params)
{
    try {
        $local = boahostproxmox_localCfg();
        $api = boahostproxmox_api($params);
        [$node, $vmid] = boahostproxmox_resolve($api, $params);

        // IP alvo: o IP REAL atual da VM (via qemu-agent) é a fonte de verdade.
        // O IP "fixo" reservado só seria confiável se o static mapping do pfSense
        // existisse — como pode não existir (VM caiu no DHCP dinâmico), priorizamos
        // o IP real e sincronizamos o banco, para a regra não apontar p/ IP fantasma.
        $rec  = boahostproxmox_getVm((int) $params['serviceid']);
        $live = boahostproxmox_vmIpv4($api, $node, $vmid);
        $target = $live !== '' ? $live : (string) ($rec->ip ?? '');
        if ($target === '') {
            return 'A VPS precisa estar LIGADA e com IP para criar um redirecionamento.';
        }
        if ($live !== '' && $rec && (string) $rec->ip !== $live) {
            Capsule::table('mod_boahostproxmox')
                ->where('serviceid', (int) $params['serviceid'])
                ->update(['ip' => $live]);
        }

        $proto = in_array(($_REQUEST['protocol'] ?? 'tcp'), ['tcp', 'udp'], true) ? $_REQUEST['protocol'] : 'tcp';
        $intPort = (int) ($_REQUEST['internal_port'] ?? 0);
        if ($intPort < 1 || $intPort > 65535) {
            return 'Porta interna inválida.';
        }

        $min = (int) ($local['natPortMin'] ?? 20000);
        $max = (int) ($local['natPortMax'] ?? 60000);

        $pf = boahostproxmox_pf($local);
        // Portas externas já em uso no pfSense (evita colisão).
        $used = [];
        foreach ($pf->listPortForwards() as $r) {
            if (!empty($r['destination_port'])) {
                $used[(int) $r['destination_port']] = 1;
            }
        }

        // Porta externa SEMPRE automática (o cliente não escolhe — o sistema atribui).
        $ext = 0;
        for ($i = 0; $i < 80 && !$ext; $i++) {
            $c = random_int($min, $max);
            if (!isset($used[$c])) {
                $ext = $c;
            }
        }
        if (!$ext) {
            return 'Não há portas externas livres no momento.';
        }

        $descr = 'WHMCS srv' . (int) $params['serviceid'] . ' vm' . $vmid . ' ' . strtoupper($proto) . ' ' . $ext . '->' . $intPort;
        $res = $pf->createPortForward($proto, $ext, $target, $intPort, $descr);
        $pf->apply();

        boahostproxmox_ensureNatTable();
        Capsule::table('mod_boahostproxmox_nat')->insert([
            'serviceid' => (int) $params['serviceid'], 'vmid' => $vmid, 'natid' => (int) ($res['id'] ?? 0),
            'protocol' => $proto, 'external_port' => $ext, 'internal_port' => $intPort,
            'target_ip' => $target, 'created_at' => date('Y-m-d H:i:s'),
        ]);
        return 'success';
    } catch (\Throwable $e) {
        return $e->getMessage();
    }
}

/** Remove um redirecionamento do serviço (valida posse). */
function boahostproxmox_deletePortForward(array $params)
{
    try {
        $natid = (int) ($_REQUEST['natid'] ?? 0);
        boahostproxmox_ensureNatTable();
        $row = Capsule::table('mod_boahostproxmox_nat')
            ->where('serviceid', (int) $params['serviceid'])->where('natid', $natid)->first();
        if (!$row) {
            return 'Redirecionamento não encontrado.';
        }
        try {
            $pf = boahostproxmox_pf();
            $pf->deletePortForward($natid);
            $pf->apply();
        } catch (\Throwable $e) {
            // segue removendo do registro local mesmo se já não existir no pfSense
        }
        Capsule::table('mod_boahostproxmox_nat')->where('id', $row->id)->delete();
        return 'success';
    } catch (\Throwable $e) {
        return $e->getMessage();
    }
}

/** Reinstala a VPS: recria do template (APAGA os dados atuais). */
function boahostproxmox_reinstall(array $params)
{
    try {
        $api  = boahostproxmox_api($params);
        [$node, $vmid] = boahostproxmox_resolve($api, $params);

        $templateId = (int) trim($params['configoption2'] ?? '');
        $storage = trim($params['configoption3'] ?? 'VMS');
        $bridge  = trim($params['configoption4'] ?? 'vmbr2');
        $cores   = (int) ($params['configoption5'] ?? 1) ?: 1;
        $memory  = (int) ($params['configoption6'] ?? 1024) ?: 1024;
        $diskGb  = (int) ($params['configoption7'] ?? 20) ?: 20;
        $ciuser  = trim($params['configoption9'] ?? 'root') ?: 'root';
        $dns     = trim($params['configoption12'] ?? '1.1.1.1 8.8.8.8');
        $password = $params['password'] ?: '';

        // Para e destrói a VM atual.
        $st = (array) $api->status($node, $vmid);
        if (($st['status'] ?? '') === 'running') {
            try { $api->waitTask($node, $api->power($node, $vmid, 'stop'), 60); } catch (\Throwable $e) {}
        }
        $api->waitTask($node, $api->deleteVM($node, $vmid, true), 120);

        // Reclona no MESMO vmid.
        $upid = $api->cloneVM($node, $templateId, [
            'newid' => $vmid, 'name' => substr(($params['domain'] ?: ('vps-' . $params['serviceid'])), 0, 60),
            'full' => 1, 'storage' => $storage, 'target' => $node,
        ]);
        if (is_string($upid) && strpos($upid, 'UPID') === 0) {
            $api->waitTask($node, $upid, 300);
        }
        $conf = ['cores' => $cores, 'sockets' => 1, 'memory' => $memory, 'net0' => 'virtio,bridge=' . $bridge,
            'ciuser' => $ciuser, 'nameserver' => $dns, 'ipconfig0' => 'ip=dhcp', 'agent' => 1];
        if ($password !== '') {
            $conf['cipassword'] = $password;
        }
        $api->setConfig($node, $vmid, $conf);
        try { $api->resizeDisk($node, $vmid, 'scsi0', $diskGb . 'G'); } catch (\Throwable $e) {}

        // Reinstalar recria a VM com MAC NOVO. Move a reserva de IP fixo do MAC
        // antigo p/ o novo (mantendo o MESMO IP → port forwards seguem válidos) e
        // remove a reserva órfã do MAC anterior. Best-effort (não interrompe).
        try {
            $rec    = boahostproxmox_getVm((int) $params['serviceid']);
            $local  = boahostproxmox_localCfg();
            $parent = $local['lanParent'] ?? 'lan';
            $ncfg   = (array) $api->getConfig($node, $vmid);
            $newMac = preg_match('/([0-9A-Fa-f]{2}(?::[0-9A-Fa-f]{2}){5})/', $ncfg['net0'] ?? '', $mm) ? strtolower($mm[1]) : '';
            $hostname = $params['domain'] ?: ('vps-' . $params['serviceid']);
            if ($newMac !== '') {
                $pf = boahostproxmox_pf($local);
                // Remove a reserva antiga (MAC anterior), se o MAC mudou.
                if ($rec && !empty($rec->mac) && strtolower($rec->mac) !== $newMac) {
                    foreach ($pf->listStaticMappings($parent) as $sm) {
                        if (!empty($sm['mac']) && strtolower($sm['mac']) === strtolower($rec->mac)) {
                            try { $pf->deleteStaticMapping($parent, (int) ($sm['id'] ?? -1)); } catch (\Throwable $e) {}
                            break;
                        }
                    }
                }
                // Reserva o MESMO IP para o MAC novo (ou um novo, se não havia).
                $ip = ($rec && !empty($rec->ip)) ? $rec->ip : '';
                $sid = 0;
                if ($ip !== '') {
                    $r = $pf->createStaticMapping($parent, $newMac, $ip, substr(preg_replace('/[^a-zA-Z0-9\-]/', '-', $hostname), 0, 60), 'WHMCS VM ' . $vmid);
                    $pf->apply();
                    $sid = (int) ($r['id'] ?? 0);
                } else {
                    $reserve = boahostproxmox_reserveIp($api, $node, $vmid, $local, $hostname);
                    if ($reserve) { $ip = $reserve['ip']; $sid = $reserve['staticmap_id']; }
                }
                if ($ip !== '') {
                    Capsule::table('mod_boahostproxmox')->where('serviceid', (int) $params['serviceid'])
                        ->update(['ip' => $ip, 'mac' => $newMac, 'staticmap_id' => $sid]);
                    Capsule::table('tblhosting')->where('id', $params['serviceid'])->update(['dedicatedip' => $ip]);
                }
            }
        } catch (\Throwable $e) {
            logActivity('BoaHost Proxmox: aviso re-reserva IP no reinstall VM ' . $vmid . ': ' . $e->getMessage());
        }

        $api->waitTask($node, $api->power($node, $vmid, 'start'), 120);

        // Libera acesso SSH por senha na VM recriada (best-effort, via guest-agent).
        boahostproxmox_enableSshPassword($api, $node, $vmid);

        return 'success';
    } catch (\Throwable $e) {
        return $e->getMessage();
    }
}

/** Nome de snapshot seguro (a-z0-9, começa com letra). */
function boahostproxmox_snapName($raw): string
{
    $n = preg_replace('/[^a-zA-Z0-9_]/', '', (string) $raw);
    if ($n === '' || !preg_match('/^[a-zA-Z]/', $n)) {
        $n = 'snap' . $n;
    }
    return substr($n, 0, 40);
}

function boahostproxmox_createSnapshot(array $params)
{
    try {
        $api = boahostproxmox_api($params);
        [$node, $vmid] = boahostproxmox_resolve($api, $params);
        $name = boahostproxmox_snapName($_REQUEST['snapname'] ?? ('snap' . date('YmdHis')));
        $api->createSnapshot($node, $vmid, $name, $_REQUEST['snapdesc'] ?? 'Criado pelo cliente');
        return 'success';
    } catch (\Throwable $e) {
        return $e->getMessage();
    }
}

function boahostproxmox_deleteSnapshot(array $params)
{
    try {
        $api = boahostproxmox_api($params);
        [$node, $vmid] = boahostproxmox_resolve($api, $params);
        $name = boahostproxmox_snapName($_REQUEST['snapname'] ?? '');
        if ($name === '') {
            return 'Snapshot inválido.';
        }
        $api->deleteSnapshot($node, $vmid, $name);
        return 'success';
    } catch (\Throwable $e) {
        return $e->getMessage();
    }
}

function boahostproxmox_rollbackSnapshot(array $params)
{
    try {
        $api = boahostproxmox_api($params);
        [$node, $vmid] = boahostproxmox_resolve($api, $params);
        $name = boahostproxmox_snapName($_REQUEST['snapname'] ?? '');
        if ($name === '') {
            return 'Snapshot inválido.';
        }
        $api->rollbackSnapshot($node, $vmid, $name);
        return 'success';
    } catch (\Throwable $e) {
        return $e->getMessage();
    }
}

/**
 * Monta a URL da ponte noVNC (gera vncproxy + ticket de login no Proxmox).
 * @throws ProxmoxException
 */
/**
 * URL do console: um token assinado (HMAC, curto) para o novnc_router.php.
 * O ticket VNC (que dura ~10s) é gerado no router, no instante da conexão —
 * evitando expirar durante o redirect/carregamento.
 */
function boahostproxmox_consoleUrl(array $params): string
{
    $local = boahostproxmox_localCfg();
    $secret = $local['consoleSecret'] ?? '';
    if ($secret === '') {
        throw new ProxmoxException('Console não configurado (consoleSecret ausente).');
    }
    $sid = (int) ($params['serviceid'] ?? 0);
    $exp = time() + 300; // token válido por 5 min (só pra abrir a página)
    $sig = hash_hmac('sha256', $sid . '.' . $exp, $secret);
    $s = $sid . '.' . $exp . '.' . $sig;

    $sysUrl = rtrim($params['systemurl'] ?? '', '/');
    return $sysUrl . '/modules/servers/boahostproxmox/novnc_router.php?s=' . rawurlencode($s);
}

/** Abre o console noVNC (custom button). Redireciona o navegador. */
function boahostproxmox_console(array $params)
{
    try {
        header('Location: ' . boahostproxmox_consoleUrl($params));
        exit;
    } catch (\Throwable $e) {
        return 'Erro ao abrir o console: ' . $e->getMessage();
    }
}

/** SSO nativo do WHMCS ("Abrir Console"). */
function boahostproxmox_ServiceSingleSignOn(array $params)
{
    try {
        return ['success' => true, 'redirectTo' => boahostproxmox_consoleUrl($params)];
    } catch (\Throwable $e) {
        return ['success' => false, 'errorMsg' => $e->getMessage()];
    }
}

function boahostproxmox_start(array $params)
{
    try {
        $api = boahostproxmox_api($params);
        [$node, $vmid] = boahostproxmox_resolve($api, $params);
        $api->power($node, $vmid, 'start');
        return 'success';
    } catch (\Throwable $e) {
        return $e->getMessage();
    }
}

function boahostproxmox_shutdown(array $params)
{
    try {
        $api = boahostproxmox_api($params);
        [$node, $vmid] = boahostproxmox_resolve($api, $params);
        $api->power($node, $vmid, 'shutdown');
        return 'success';
    } catch (\Throwable $e) {
        return $e->getMessage();
    }
}

function boahostproxmox_stop(array $params)
{
    try {
        $api = boahostproxmox_api($params);
        [$node, $vmid] = boahostproxmox_resolve($api, $params);
        $api->power($node, $vmid, 'stop');
        return 'success';
    } catch (\Throwable $e) {
        return $e->getMessage();
    }
}

function boahostproxmox_reboot(array $params)
{
    try {
        $api = boahostproxmox_api($params);
        [$node, $vmid] = boahostproxmox_resolve($api, $params);
        $api->power($node, $vmid, 'reboot');
        return 'success';
    } catch (\Throwable $e) {
        return $e->getMessage();
    }
}

/**
 * Área do cliente: status, uso de recursos, IPs e botões.
 */
function boahostproxmox_ClientArea(array $params)
{
    // Ações que dependem de formulário (snapshots / redirecionamentos) são
    // processadas aqui, na própria página, e mostram um aviso de resultado.
    $flash = null;
    $do = $_REQUEST['bhpx_do'] ?? '';
    if ($do !== '') {
        $map = [
            'addpf'        => 'boahostproxmox_addPortForward',
            'delpf'        => 'boahostproxmox_deletePortForward',
            'snapcreate'   => 'boahostproxmox_createSnapshot',
            'snaprollback' => 'boahostproxmox_rollbackSnapshot',
            'snapdelete'   => 'boahostproxmox_deleteSnapshot',
            // Energia/Reinstalar: roteados pelo dispatcher próprio do módulo
            // (não dependem do modop=custom do WHMCS). Retornam 'success'/erro.
            'start'        => 'boahostproxmox_start',
            'shutdown'     => 'boahostproxmox_shutdown',
            'stop'         => 'boahostproxmox_stop',
            'reboot'       => 'boahostproxmox_reboot',
            'reinstall'    => 'boahostproxmox_reinstall',
        ];
        if (isset($map[$do])) {
            $r = call_user_func($map[$do], $params);
            $flash = ($r === 'success')
                ? ['tipo' => 'success', 'msg' => 'Operação realizada com sucesso.']
                : ['tipo' => 'danger', 'msg' => $r];
        }
    }

    try {
        $api = boahostproxmox_api($params);
        [$node, $vmid] = boahostproxmox_resolve($api, $params);
        $st  = (array) $api->status($node, $vmid);
        $cfg = (array) $api->getConfig($node, $vmid);

        $maxmem = (int) ($st['maxmem'] ?? 0);
        $mem    = (int) ($st['mem'] ?? 0);
        $maxdisk = (int) ($st['maxdisk'] ?? 0);

        // Snapshots (exceto o estado "current").
        $snapshots = [];
        try {
            foreach ((array) $api->listSnapshots($node, $vmid) as $s) {
                if (($s['name'] ?? '') === 'current') {
                    continue;
                }
                $snapshots[] = [
                    'name' => $s['name'] ?? '',
                    'desc' => $s['description'] ?? '',
                    'time' => !empty($s['snaptime']) ? date('d/m/Y H:i', (int) $s['snaptime']) : '',
                ];
            }
        } catch (\Throwable $e) {
        }

        // Série para gráficos (última hora).
        $gLabels = $gCpu = $gMem = $gNetIn = $gNetOut = [];
        try {
            foreach ((array) $api->rrddata($node, $vmid, 'hour') as $p) {
                if (empty($p['time'])) {
                    continue;
                }
                $gLabels[] = date('H:i', (int) $p['time']);
                $gCpu[]    = round(((float) ($p['cpu'] ?? 0)) * 100, 1);
                $gMem[]    = round(((float) ($p['mem'] ?? 0)) / 1048576, 1);
                $gNetIn[]  = round(((float) ($p['netin'] ?? 0)) / 1024, 1);
                $gNetOut[] = round(((float) ($p['netout'] ?? 0)) / 1024, 1);
            }
        } catch (\Throwable $e) {
        }

        // Redirecionamentos de porta (NAT) do serviço.
        $natRules = [];
        try {
            boahostproxmox_ensureNatTable();
            foreach (Capsule::table('mod_boahostproxmox_nat')->where('serviceid', (int) $params['serviceid'])->orderBy('external_port')->get() as $r) {
                $natRules[] = [
                    'natid' => $r->natid, 'protocol' => strtoupper($r->protocol),
                    'external' => $r->external_port, 'internal' => $r->internal_port,
                ];
            }
        } catch (\Throwable $e) {
        }
        $localCfg = boahostproxmox_localCfg();

        // URL direta do console noVNC (token assinado, 5 min). Vai pro iframe
        // do modal — não depende do roteamento modop=custom do WHMCS.
        $consoleUrl = '';
        try {
            $consoleUrl = boahostproxmox_consoleUrl($params);
        } catch (\Throwable $e) {
        }

        // Nome do SO real (via guest-agent) — usado no aviso de Reinstalar.
        $osName = '';
        try {
            $os = $api->agentOsInfo($node, $vmid);
            $osName = (string) ($os['pretty-name'] ?? ($os['name'] ?? ''));
        } catch (\Throwable $e) {
        }

        return [
            'templatefile' => 'clientarea',
            'vars' => [
                'flash'      => $flash,
                'snapshots' => $snapshots,
                'natRules'   => $natRules,
                'natPublicIp' => $localCfg['natPublicIp'] ?? '',
                'gLabels'   => json_encode($gLabels),
                'gCpu'      => json_encode($gCpu),
                'gMem'      => json_encode($gMem),
                'gNetIn'    => json_encode($gNetIn),
                'gNetOut'   => json_encode($gNetOut),
                'vmid'     => $vmid,
                'node'     => $node,
                'status'   => $st['status'] ?? 'unknown',
                'uptime'   => (int) ($st['uptime'] ?? 0),
                'cpuPct'   => round(((float) ($st['cpu'] ?? 0)) * 100, 1),
                'cores'    => (int) ($cfg['cores'] ?? 1),
                'memUsed'  => round($mem / 1048576, 0),
                'memTotal' => round($maxmem / 1048576, 0),
                'memPct'   => $maxmem ? round($mem / $maxmem * 100, 1) : 0,
                'diskTotal' => round($maxdisk / 1073741824, 1),
                'hostname' => $cfg['name'] ?? '',
                'ips'      => boahostproxmox_collectIps($api, $node, $vmid, $cfg),
                'moduleLink' => 'clientarea.php?action=productdetails&id=' . (int) $params['serviceid'],
                'consoleUrl' => $consoleUrl,
                'serviceid'  => (int) $params['serviceid'],
                'osName'     => $osName,
            ],
        ];
    } catch (\Throwable $e) {
        return [
            'templatefile' => 'clientarea',
            'vars' => ['error' => $e->getMessage()],
        ];
    }
}

/**
 * Coleta os IPs da VM: primeiro os reais via qemu-agent (cobre DHCP do pfSense);
 * se o agent ainda não respondeu, cai para os IPs estáticos do cloud-init.
 */
function boahostproxmox_collectIps(ProxmoxAPI $api, string $node, int $vmid, array $cfg): array
{
    $ips = $api->agentInterfaces($node, $vmid);
    if ($ips) {
        return $ips;
    }
    // Fallback: IPs estáticos do cloud-init. Pula DHCP (senão o regex pegava
    // "d" de "dhcp", pois d/c são hexadecimais) e valida que é um IP de verdade.
    foreach ($cfg as $k => $v) {
        if (strpos($k, 'ipconfig') !== 0) {
            continue;
        }
        $v = (string) $v;
        if (stripos($v, 'dhcp') !== false) {
            continue;
        }
        if (preg_match('/ip=([0-9a-fA-F:.]+(?:\/\d+)?)/', $v, $m)
            && (strpos($m[1], '.') !== false || strpos($m[1], ':') !== false)) {
            $ips[] = $m[1];
        }
    }
    return $ips;
}
