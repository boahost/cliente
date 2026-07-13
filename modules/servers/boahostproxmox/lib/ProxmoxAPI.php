<?php
/**
 * Cliente da API do Proxmox VE (REST /api2/json).
 *
 * Suporta autenticação por API Token (recomendado) e por ticket (usuário/senha).
 * Sem dependências do WHMCS — pode ser testado isoladamente.
 *
 * @package BoaHostProxmox
 */

namespace BoaHostProxmox;

class ProxmoxException extends \Exception
{
}

class ProxmoxAPI
{
    /** @var string */
    private $host;
    /** @var int */
    private $port;
    /** @var string */
    private $tokenId;      // ex.: root@pam!whmcs
    /** @var string */
    private $tokenSecret;  // UUID do token
    /** @var string */
    private $username;     // ex.: root
    /** @var string */
    private $realm;        // ex.: pam
    /** @var string */
    private $password;
    /** @var bool */
    private $verifySsl;

    /** @var string|null */
    private $ticket;
    /** @var string|null */
    private $csrf;

    /**
     * @param array $cfg host, port, verifySsl, e um dos métodos de auth:
     *   - tokenId + tokenSecret  (ex.: 'root@pam!whmcs', '<uuid>')
     *   - username + realm + password
     */
    public function __construct(array $cfg)
    {
        $this->host        = $cfg['host'] ?? '';
        $this->port        = (int) ($cfg['port'] ?? 8006);
        $this->verifySsl   = (bool) ($cfg['verifySsl'] ?? false);
        $this->tokenId     = $cfg['tokenId'] ?? '';
        $this->tokenSecret = $cfg['tokenSecret'] ?? '';
        $this->username    = $cfg['username'] ?? 'root';
        $this->realm       = $cfg['realm'] ?? 'pam';
        $this->password    = $cfg['password'] ?? '';
    }

    private function baseUrl(): string
    {
        return 'https://' . $this->host . ':' . $this->port . '/api2/json';
    }

    private function usingToken(): bool
    {
        return $this->tokenId !== '' && $this->tokenSecret !== '';
    }

    /**
     * Autentica por ticket (usuário/senha). Necessário só quando NÃO usa token.
     * @throws ProxmoxException
     */
    public function login(): void
    {
        if ($this->usingToken()) {
            return; // token não precisa de ticket
        }
        $user = strpos($this->username, '@') !== false ? $this->username : ($this->username . '@' . $this->realm);
        $resp = $this->httpRaw('POST', '/access/ticket', [
            'username' => $user,
            'password' => $this->password,
        ], false);
        $data = json_decode($resp['body'], true);
        if (empty($data['data']['ticket'])) {
            throw new ProxmoxException('Falha na autenticação Proxmox (ticket): ' . substr($resp['body'], 0, 200));
        }
        $this->ticket = $data['data']['ticket'];
        $this->csrf   = $data['data']['CSRFPreventionToken'] ?? null;
    }

    /**
     * Garante um ticket de login (PVEAuthCookie) e o retorna.
     * @return array{ticket:string,csrf:?string}
     * @throws ProxmoxException
     */
    public function getLoginTicket(): array
    {
        if ($this->ticket === null) {
            $this->login();
        }
        return ['ticket' => (string) $this->ticket, 'csrf' => $this->csrf];
    }

    /**
     * Requisição à API. Retorna o campo "data" decodificado.
     * @throws ProxmoxException
     */
    public function request(string $method, string $path, array $params = [])
    {
        if (!$this->usingToken() && $this->ticket === null) {
            $this->login();
        }
        $resp = $this->httpRaw($method, $path, $params, true);
        $decoded = json_decode($resp['body'], true);

        if ($resp['status'] < 200 || $resp['status'] >= 300) {
            $msg = 'HTTP ' . $resp['status'];
            if (is_array($decoded)) {
                if (!empty($decoded['errors'])) {
                    $msg .= ' - ' . json_encode($decoded['errors']);
                } elseif (!empty($decoded['message'])) {
                    $msg .= ' - ' . $decoded['message'];
                }
            } elseif ($resp['body']) {
                $msg .= ' - ' . substr(strip_tags($resp['body']), 0, 200);
            }
            throw new ProxmoxException('Proxmox API ' . $method . ' ' . $path . ': ' . $msg);
        }

        return is_array($decoded) && array_key_exists('data', $decoded) ? $decoded['data'] : $decoded;
    }

    /**
     * Executa o cURL. @return array{status:int,body:string}
     * @throws ProxmoxException
     */
    private function httpRaw(string $method, string $path, $params, bool $auth): array
    {
        $url = $this->baseUrl() . $path;
        $ch  = curl_init();
        $headers = ['Accept: application/json'];

        if ($auth) {
            if ($this->usingToken()) {
                $headers[] = 'Authorization: PVEAPIToken=' . $this->tokenId . '=' . $this->tokenSecret;
            } else {
                $headers[] = 'Cookie: PVEAuthCookie=' . $this->ticket;
                if ($this->csrf && in_array(strtoupper($method), ['POST', 'PUT', 'DELETE'], true)) {
                    $headers[] = 'CSRFPreventionToken: ' . $this->csrf;
                }
            }
        }

        $method = strtoupper($method);
        // GET e DELETE não levam corpo no Proxmox — parâmetros vão na query string.
        if ($method === 'GET' || $method === 'DELETE') {
            if ($params) {
                $url .= '?' . http_build_query((array) $params);
            }
            if ($method === 'DELETE') {
                curl_setopt($ch, CURLOPT_CUSTOMREQUEST, 'DELETE');
            }
        } else {
            curl_setopt($ch, CURLOPT_CUSTOMREQUEST, $method);
            if ($params) {
                // string = corpo já codificado (ex.: params repetidos do agent/exec);
                // array = form-encode padrão.
                curl_setopt($ch, CURLOPT_POSTFIELDS, is_array($params) ? http_build_query($params) : (string) $params);
            }
        }

        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_TIMEOUT, 60);
        curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 15);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, $this->verifySsl);
        curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, $this->verifySsl ? 2 : 0);
        curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);

        $body = curl_exec($ch);
        if ($body === false) {
            $err = curl_error($ch);
            curl_close($ch);
            throw new ProxmoxException('Erro de conexão com o Proxmox (' . $this->host . ':' . $this->port . '): ' . $err);
        }
        $status = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        return ['status' => $status, 'body' => (string) $body];
    }

    /* ------------------------------------------------------------------ */
    /* Helpers de alto nível                                              */
    /* ------------------------------------------------------------------ */

    public function version()
    {
        return $this->request('GET', '/version');
    }

    public function nodes()
    {
        return $this->request('GET', '/nodes');
    }

    /** Primeiro node online (ou o informado). */
    public function firstNode(): string
    {
        foreach ((array) $this->nodes() as $n) {
            if (($n['status'] ?? '') === 'online') {
                return $n['node'];
            }
        }
        throw new ProxmoxException('Nenhum node Proxmox online encontrado.');
    }

    public function nextId(): int
    {
        return (int) $this->request('GET', '/cluster/nextid');
    }

    public function listQemu(string $node)
    {
        return $this->request('GET', "/nodes/{$node}/qemu");
    }

    public function createVM(string $node, array $conf)
    {
        return $this->request('POST', "/nodes/{$node}/qemu", $conf);
    }

    public function cloneVM(string $node, int $templateId, array $opts)
    {
        return $this->request('POST', "/nodes/{$node}/qemu/{$templateId}/clone", $opts);
    }

    public function getConfig(string $node, int $vmid)
    {
        return $this->request('GET', "/nodes/{$node}/qemu/{$vmid}/config");
    }

    public function setConfig(string $node, int $vmid, array $conf)
    {
        return $this->request('POST', "/nodes/{$node}/qemu/{$vmid}/config", $conf);
    }

    public function status(string $node, int $vmid)
    {
        return $this->request('GET', "/nodes/{$node}/qemu/{$vmid}/status/current");
    }

    /** $action: start|stop|shutdown|reboot|reset|suspend|resume */
    public function power(string $node, int $vmid, string $action, array $extra = [])
    {
        return $this->request('POST', "/nodes/{$node}/qemu/{$vmid}/status/{$action}", $extra);
    }

    public function deleteVM(string $node, int $vmid, bool $purge = true)
    {
        $params = $purge ? ['purge' => 1, 'destroy-unreferenced-disks' => 1] : [];
        return $this->request('DELETE', "/nodes/{$node}/qemu/{$vmid}", $params);
    }

    public function resizeDisk(string $node, int $vmid, string $disk, string $size)
    {
        return $this->request('PUT', "/nodes/{$node}/qemu/{$vmid}/resize", ['disk' => $disk, 'size' => $size]);
    }

    public function vncproxy(string $node, int $vmid, bool $websocket = true)
    {
        return $this->request('POST', "/nodes/{$node}/qemu/{$vmid}/vncproxy", [
            'websocket' => $websocket ? 1 : 0,
        ]);
    }

    /** IPs reais da VM via qemu-guest-agent (útil quando o IP vem por DHCP). */
    public function agentInterfaces(string $node, int $vmid): array
    {
        try {
            $r = (array) $this->request('GET', "/nodes/{$node}/qemu/{$vmid}/agent/network-get-interfaces");
        } catch (\Throwable $e) {
            return []; // agent ainda não subiu / não instalado
        }
        $ips = [];
        foreach ($r['result'] ?? [] as $ifc) {
            if (($ifc['name'] ?? '') === 'lo') {
                continue;
            }
            foreach ($ifc['ip-addresses'] ?? [] as $a) {
                $ip = $a['ip-address'] ?? '';
                if ($ip === '' || strpos($ip, '127.') === 0 || strpos($ip, 'fe80') === 0 || $ip === '::1') {
                    continue;
                }
                $ips[] = $ip;
            }
        }
        return array_values(array_unique($ips));
    }

    /* -------- qemu-guest-agent: exec -------- */

    /** true se o guest-agent responde (VM bootou e agent no ar). */
    public function agentReady(string $node, int $vmid): bool
    {
        try {
            $this->request('POST', "/nodes/{$node}/qemu/{$vmid}/agent/ping", []);
            return true;
        } catch (\Throwable $e) {
            return false;
        }
    }

    /**
     * Executa um comando na VM via guest-agent. Retorna o pid.
     * O PVE espera 'command' como array (params REPETIDOS, sem índice) — por isso
     * montamos o corpo manualmente (http_build_query geraria command[0]=...).
     */
    public function agentExec(string $node, int $vmid, array $command): int
    {
        $body = implode('&', array_map(function ($arg) {
            return 'command=' . rawurlencode((string) $arg);
        }, $command));
        $r = $this->httpRaw('POST', "/nodes/{$node}/qemu/{$vmid}/agent/exec", $body, true);
        if ($r['status'] < 200 || $r['status'] >= 300) {
            throw new ProxmoxException('agent/exec HTTP ' . $r['status'] . ' - ' . substr(strip_tags($r['body']), 0, 200));
        }
        $d = json_decode($r['body'], true);
        return (int) ($d['data']['pid'] ?? 0);
    }

    /** Status de um exec (poll pelo pid). */
    public function agentExecStatus(string $node, int $vmid, int $pid): array
    {
        return (array) $this->request('GET', "/nodes/{$node}/qemu/{$vmid}/agent/exec-status", ['pid' => $pid]);
    }

    /** Info do SO do guest (id: ubuntu/debian/mswindows/...). [] se agent não responder. */
    public function agentOsInfo(string $node, int $vmid): array
    {
        try {
            $r = (array) $this->request('GET', "/nodes/{$node}/qemu/{$vmid}/agent/get-osinfo");
            return (array) ($r['result'] ?? []);
        } catch (\Throwable $e) {
            return [];
        }
    }

    /** true se o guest é Windows (via osinfo do agent). */
    public function agentIsWindows(string $node, int $vmid): bool
    {
        $os = $this->agentOsInfo($node, $vmid);
        $id = strtolower((string) ($os['id'] ?? ''));
        $kernel = strtolower((string) ($os['kernel-release'] ?? '') . ' ' . ($os['name'] ?? ''));
        return $id === 'mswindows' || strpos($id, 'windows') !== false || strpos($kernel, 'windows') !== false;
    }

    /**
     * Roda um comando e espera terminar.
     * @return array{exitcode:int,out:string,err:string}
     */
    public function agentExecWait(string $node, int $vmid, array $command, int $timeoutSec = 25): array
    {
        $pid = $this->agentExec($node, $vmid, $command);
        if ($pid <= 0) {
            throw new ProxmoxException('agent/exec não retornou pid.');
        }
        $deadline = time() + $timeoutSec;
        do {
            usleep(700000);
            $s = $this->agentExecStatus($node, $vmid, $pid);
            if (!empty($s['exited'])) {
                return [
                    'exitcode' => (int) ($s['exitcode'] ?? -1),
                    'out'      => (string) ($s['out-data'] ?? ''),
                    'err'      => (string) ($s['err-data'] ?? ''),
                ];
            }
        } while (time() < $deadline);
        throw new ProxmoxException('agent/exec-status timeout.');
    }

    public function rrddata(string $node, int $vmid, string $timeframe = 'hour')
    {
        return $this->request('GET', "/nodes/{$node}/qemu/{$vmid}/rrddata", ['timeframe' => $timeframe, 'cf' => 'AVERAGE']);
    }

    /* -------- Snapshots -------- */

    public function listSnapshots(string $node, int $vmid)
    {
        return $this->request('GET', "/nodes/{$node}/qemu/{$vmid}/snapshot");
    }

    public function createSnapshot(string $node, int $vmid, string $name, string $desc = '', bool $vmstate = false)
    {
        return $this->request('POST', "/nodes/{$node}/qemu/{$vmid}/snapshot", [
            'snapname' => $name,
            'description' => $desc,
            'vmstate' => $vmstate ? 1 : 0,
        ]);
    }

    public function deleteSnapshot(string $node, int $vmid, string $name)
    {
        return $this->request('DELETE', "/nodes/{$node}/qemu/{$vmid}/snapshot/" . rawurlencode($name));
    }

    public function rollbackSnapshot(string $node, int $vmid, string $name)
    {
        return $this->request('POST', "/nodes/{$node}/qemu/{$vmid}/snapshot/" . rawurlencode($name) . "/rollback");
    }

    public function taskStatus(string $node, string $upid)
    {
        return $this->request('GET', "/nodes/{$node}/tasks/" . rawurlencode($upid) . "/status");
    }

    /** Aguarda uma task (UPID) terminar. @throws ProxmoxException se falhar/timeout. */
    public function waitTask(string $node, string $upid, int $timeoutSec = 120): array
    {
        $deadline = time() + $timeoutSec;
        do {
            $st = (array) $this->taskStatus($node, $upid);
            if (($st['status'] ?? '') === 'stopped') {
                if (($st['exitstatus'] ?? '') !== 'OK') {
                    throw new ProxmoxException('Task Proxmox falhou: ' . ($st['exitstatus'] ?? 'desconhecido'));
                }
                return $st;
            }
            usleep(1500000);
        } while (time() < $deadline);
        throw new ProxmoxException('Timeout aguardando task Proxmox (' . $upid . ').');
    }
}
