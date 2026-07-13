<?php
/**
 * Cliente da API REST do pfSense (v2, header X-API-Key) — port forwarding (NAT).
 * Sem dependências do WHMCS.
 *
 * @package BoaHostProxmox
 */

namespace BoaHostProxmox;

class PfSenseAPI
{
    private $host;
    private $apiKey;
    private $verifySsl;
    private $iface;

    public function __construct(array $cfg)
    {
        $this->host      = rtrim($cfg['host'] ?? '', '/');
        $this->apiKey    = $cfg['apiKey'] ?? '';
        $this->verifySsl = (bool) ($cfg['verifySsl'] ?? false);
        $this->iface     = $cfg['iface'] ?? 'wan';
    }

    /** @throws ProxmoxException */
    public function request(string $method, string $endpoint, array $data = [])
    {
        $url = $this->host . $endpoint;
        $ch  = curl_init();
        $headers = ['X-API-Key: ' . $this->apiKey, 'Accept: application/json'];

        $method = strtoupper($method);
        if ($method === 'GET') {
            if ($data) {
                $url .= '?' . http_build_query($data);
            }
        } else {
            $headers[] = 'Content-Type: application/json';
            curl_setopt($ch, CURLOPT_CUSTOMREQUEST, $method);
            if ($data) {
                curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
            }
        }

        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_TIMEOUT, 30);
        curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 12);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, $this->verifySsl);
        curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, $this->verifySsl ? 2 : 0);
        curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);

        $body = curl_exec($ch);
        if ($body === false) {
            $err = curl_error($ch);
            curl_close($ch);
            throw new ProxmoxException('Erro de conexão com o pfSense: ' . $err);
        }
        $status = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        $decoded = json_decode($body, true);
        if ($status < 200 || $status >= 300) {
            $msg = is_array($decoded) ? ($decoded['message'] ?? ('HTTP ' . $status)) : ('HTTP ' . $status);
            throw new ProxmoxException('pfSense API ' . $method . ' ' . $endpoint . ': ' . $msg);
        }
        return is_array($decoded) && array_key_exists('data', $decoded) ? $decoded['data'] : $decoded;
    }

    public function listPortForwards(): array
    {
        // endpoint plural = listar muitos (o singular exige id)
        return (array) $this->request('GET', '/api/v2/firewall/nat/port_forwards', ['limit' => 0]);
    }

    /**
     * Cria um port forward WAN:externalPort -> targetIp:internalPort (+ regra de firewall).
     * @return array data (inclui 'id')
     */
    public function createPortForward(string $protocol, int $externalPort, string $targetIp, int $internalPort, string $descr): array
    {
        return (array) $this->request('POST', '/api/v2/firewall/nat/port_forward', [
            'interface'        => $this->iface,
            'protocol'         => $protocol,
            'source'           => 'any',
            'destination'      => $this->iface . ':ip',
            'destination_port' => (string) $externalPort,
            'target'           => $targetIp,
            'local_port'       => (string) $internalPort,
            'descr'            => $descr,
            'natreflection'    => 'enable',
            'associated_rule_id' => 'new',
        ]);
    }

    public function deletePortForward(int $natId)
    {
        return $this->request('DELETE', '/api/v2/firewall/nat/port_forward', ['id' => $natId, 'apply' => true]);
    }

    /** Aplica as mudanças pendentes de firewall/NAT. */
    public function apply()
    {
        return $this->request('POST', '/api/v2/firewall/apply', []);
    }

    /* -------- DHCP static mapping (IP fixo por MAC) -------- */

    /** Reservas estáticas existentes na interface (default lan). */
    public function listStaticMappings(string $parentId = 'lan'): array
    {
        foreach ((array) $this->request('GET', '/api/v2/services/dhcp_servers', ['limit' => 0]) as $s) {
            if (($s['id'] ?? '') === $parentId || ($s['interface'] ?? '') === $parentId) {
                return (array) ($s['staticmap'] ?? []);
            }
        }
        return [];
    }

    public function createStaticMapping(string $parentId, string $mac, string $ip, string $hostname, string $descr = ''): array
    {
        return (array) $this->request('POST', '/api/v2/services/dhcp_server/static_mapping', [
            'parent_id' => $parentId,
            'mac'       => strtolower($mac),
            'ipaddr'    => $ip,
            'hostname'  => $hostname,
            'descr'     => $descr,
            'apply'     => true,
        ]);
    }

    public function deleteStaticMapping(string $parentId, int $id)
    {
        return $this->request('DELETE', '/api/v2/services/dhcp_server/static_mapping', [
            'parent_id' => $parentId, 'id' => $id, 'apply' => true,
        ]);
    }
}
