<?php

/**
 * LicenseStore — store de licenças do Banco Inter Pro (lado VENDEDOR).
 *
 * Roda no WHMCS da BoaHost. NÃO vai no pacote do cliente.
 *
 * DECISÃO CENTRAL: o status da licença é DERIVADO do serviço no WHMCS
 * (`tblhosting.domainstatus`), não duplicado numa coluna própria. Motivo: se a
 * gente copiasse o status, ele dessincronizaria na primeira suspensão manual,
 * upgrade ou cancelamento — e cliente pagante bloqueado (ou caloteiro liberado)
 * é o pior bug possível num produto comercial. Fonte única da verdade: o WHMCS.
 *
 * A tabela guarda só o que o WHMCS não tem: a chave, o domínio travado, o
 * fingerprint e a auditoria.
 *
 * @package BoaHost\BancoInterPro\Server
 */

namespace BoaHost\BancoInterPro\Server;

use WHMCS\Database\Capsule;

class LicenseStore
{
    const TABLE = 'mod_bancointerpro_licencas';

    /** Status devolvidos ao plugin (contrato com lib/License.php). */
    const ST_ACTIVE   = 'active';
    const ST_INVALID  = 'invalida';
    const ST_EXPIRED  = 'expired';
    const ST_SUSPENDED = 'suspended';
    const ST_CANCELLED = 'cancelled';
    const ST_DOMAIN   = 'domain_mismatch';
    const ST_VERSION  = 'version_denied';

    /**
     * Mapa: status do serviço no WHMCS -> status da licença.
     * 'Pending' entra como suspenso: pedido criado mas ainda não pago.
     */
    private static $mapa = [
        'Active'     => self::ST_ACTIVE,
        'Suspended'  => self::ST_SUSPENDED,
        'Pending'    => self::ST_SUSPENDED,
        'Fraud'      => self::ST_CANCELLED,
        'Cancelled'  => self::ST_CANCELLED,
        'Terminated' => self::ST_CANCELLED,
        'Completed'  => self::ST_CANCELLED,
    ];

    public static function ensureTable()
    {
        $sc = Capsule::schema();
        if ($sc->hasTable(self::TABLE)) {
            return;
        }
        $sc->create(self::TABLE, function ($t) {
            $t->increments('id');
            $t->string('license_key', 64)->unique();
            $t->integer('userid')->unsigned()->index();
            $t->integer('serviceid')->unsigned()->index();
            $t->string('domain', 191)->nullable()->index();
            $t->string('fingerprint', 64)->nullable();
            // Trava manual do admin. NULL = segue o serviço no WHMCS.
            $t->string('block', 30)->nullable();
            $t->string('nota', 191)->nullable();
            $t->dateTime('created_at');
            $t->dateTime('last_check_at')->nullable();
            $t->string('last_ip', 45)->nullable();
            $t->string('last_version', 20)->nullable();
            $t->integer('checks')->unsigned()->default(0);
        });
    }

    /**
     * Gera uma chave de licença legível e não-adivinhável.
     * Formato: BIP-XXXX-XXXX-XXXX-XXXX (alfabeto sem 0/O/1/I para ditar por
     * telefone sem ambiguidade — detalhe pequeno que economiza ticket).
     */
    public static function generateKey()
    {
        $alfabeto = '23456789ABCDEFGHJKLMNPQRSTUVWXYZ';
        $grupos = [];
        for ($g = 0; $g < 4; $g++) {
            $s = '';
            for ($i = 0; $i < 4; $i++) {
                $s .= $alfabeto[random_int(0, strlen($alfabeto) - 1)];
            }
            $grupos[] = $s;
        }
        return 'BIP-' . implode('-', $grupos);
    }

    /** Cria a licença de um serviço (idempotente: 1 licença por serviço). */
    public static function createForService($serviceId, $userId)
    {
        self::ensureTable();
        $existente = Capsule::table(self::TABLE)->where('serviceid', $serviceId)->first();
        if ($existente) {
            return $existente->license_key;
        }
        // Colisão é praticamente impossível (32^16), mas a checagem é barata.
        do {
            $chave = self::generateKey();
        } while (Capsule::table(self::TABLE)->where('license_key', $chave)->exists());

        Capsule::table(self::TABLE)->insert([
            'license_key' => $chave,
            'userid'      => (int) $userId,
            'serviceid'   => (int) $serviceId,
            'created_at'  => date('Y-m-d H:i:s'),
        ]);
        return $chave;
    }

    /**
     * Resolve o veredito de uma licença.
     *
     * @param string $chave    Chave enviada pelo plugin.
     * @param string $dominio  Domínio normalizado do requisitante.
     * @param string $versao   Versão do módulo.
     * @param string $fp       Fingerprint da instalação.
     * @return array{status:string,expires:?string,license:?object}
     */
    public static function resolve($chave, $dominio, $versao, $fp)
    {
        self::ensureTable();

        $lic = Capsule::table(self::TABLE)->where('license_key', $chave)->first();
        if (!$lic) {
            return ['status' => self::ST_INVALID, 'expires' => null, 'license' => null];
        }

        // Trava manual do admin vence tudo (ex.: pirataria/abuso confirmado).
        if (!empty($lic->block)) {
            return ['status' => $lic->block, 'expires' => null, 'license' => $lic];
        }

        $svc = Capsule::table('tblhosting')->where('id', $lic->serviceid)->first();
        if (!$svc) {
            // Serviço sumiu (apagado no WHMCS): licença órfã não vale.
            return ['status' => self::ST_CANCELLED, 'expires' => null, 'license' => $lic];
        }

        $status  = self::$mapa[$svc->domainstatus] ?? self::ST_CANCELLED;
        $expires = ($svc->nextduedate && $svc->nextduedate !== '0000-00-00') ? $svc->nextduedate : null;

        // Vencimento: só considera expirada se o WHMCS ainda diz Active mas a
        // data já passou com folga. A suspensão automática do WHMCS é a régua
        // principal; isto é rede de segurança para quando o cron falha.
        if ($status === self::ST_ACTIVE && $expires && strtotime($expires) < strtotime('-7 days')) {
            $status = self::ST_EXPIRED;
        }

        // Trava de domínio (1 licença = 1 domínio).
        if ($status === self::ST_ACTIVE) {
            $domLic = trim((string) $lic->domain);
            if ($domLic === '') {
                // Primeira validação: ativa no domínio que pediu.
                Capsule::table(self::TABLE)->where('id', $lic->id)
                    ->update(['domain' => $dominio, 'fingerprint' => $fp]);
                self::log($lic->id, 'Licença ativada no domínio ' . $dominio);
            } elseif (strcasecmp($domLic, $dominio) !== 0) {
                return ['status' => self::ST_DOMAIN, 'expires' => $expires, 'license' => $lic];
            }
        }

        return ['status' => $status, 'expires' => $expires, 'license' => $lic];
    }

    /** Auditoria de cada consulta (quem, quando, de onde, qual versão). */
    public static function recordCheck($licId, $ip, $versao, $fp)
    {
        try {
            Capsule::table(self::TABLE)->where('id', $licId)->update([
                'last_check_at' => date('Y-m-d H:i:s'),
                'last_ip'       => substr((string) $ip, 0, 45),
                'last_version'  => substr((string) $versao, 0, 20),
                'fingerprint'   => $fp ?: null,
            ]);
            Capsule::table(self::TABLE)->where('id', $licId)->increment('checks');
        } catch (\Throwable $e) {
            // auditoria nunca pode derrubar a validação
        }
    }

    private static function log($licId, $msg)
    {
        if (function_exists('logActivity')) {
            try {
                logActivity('Banco Inter Pro (licença #' . $licId . '): ' . $msg);
            } catch (\Throwable $e) {
            }
        }
    }
}
