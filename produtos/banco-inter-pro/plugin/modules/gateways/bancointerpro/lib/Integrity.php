<?php

/**
 * Integrity — verifica que os arquivos do módulo não foram adulterados.
 *
 * Confere o manifesto assinado gerado no build (manifest.json + manifest.sig)
 * contra os arquivos em disco. Serve para detectar a remoção/alteração das
 * verificações de licença — o ataque mais provável contra um plugin comercial.
 *
 * ORDEM CORRETA DA VERIFICAÇÃO (importante):
 *   1) a assinatura do manifesto confere?  (senão o manifesto é forjado)
 *   2) os hashes dos arquivos conferem com o manifesto?
 * Inverter isso seria inútil: comparar arquivos contra um manifesto não
 * autenticado não prova nada.
 *
 * CUSTO: hashear os arquivos a cada request seria desperdício. O resultado é
 * cacheado (mesmo TTL da licença) e a verificação roda junto da revalidação.
 *
 * @package BoaHost\BancoInterPro
 */

if (!defined('WHMCS') && !defined('BANCOINTERPRO_INTEGRITY_ALLOW_DIRECT')) {
    die('This file cannot be accessed directly');
}

require_once __DIR__ . '/Crypto.php';

class BancoInterProIntegrity
{
    /**
     * Base para resolver os caminhos do manifesto = a pasta `modules/gateways`.
     *
     * Não é a pasta do módulo de propósito: o arquivo de entrada
     * (`bancointerpro.php`) e o webhook (`callback/bancointerpro.php`) moram um
     * nível acima e PRECISAM estar cobertos — são os alvos mais óbvios de patch.
     */
    private static function base()
    {
        return dirname(dirname(__DIR__));
    }

    /** Pasta do módulo (onde vivem manifest.json/manifest.sig). */
    private static function raiz()
    {
        return dirname(__DIR__);
    }

    /**
     * Verifica a integridade do pacote.
     *
     * @return array{ok:bool,status:string,message:string,files:array}
     *   status: 'ok' | 'sem_manifesto' | 'assinatura_invalida' | 'adulterado'
     */
    public static function verify()
    {
        $raiz = self::raiz();
        $mPath = $raiz . '/manifest.json';
        $sPath = $raiz . '/manifest.sig';

        // Sem manifesto = build de desenvolvimento (não codificado). Não é
        // adulteração: não podemos bloquear o cliente por isso.
        if (!is_readable($mPath) || !is_readable($sPath)) {
            return self::r(true, 'sem_manifesto', 'Pacote sem manifesto de integridade (build de desenvolvimento).');
        }

        $manifesto = file_get_contents($mPath);
        $assinatura = trim((string) file_get_contents($sPath));

        // 1) O manifesto é autêntico?
        if (!BancoInterProCrypto::verifySignature($manifesto, $assinatura)) {
            return self::r(false, 'assinatura_invalida',
                'O manifesto de integridade não é autêntico. Reinstale o módulo a partir do pacote oficial baixado na sua área do cliente.');
        }

        $m = json_decode($manifesto, true);
        if (!is_array($m) || empty($m['files']) || !is_array($m['files'])) {
            return self::r(false, 'assinatura_invalida', 'Manifesto de integridade ilegível. Reinstale o módulo.');
        }

        // 2) Os arquivos batem com o manifesto? (caminhos relativos a modules/gateways)
        $problemas = [];
        $base = self::base();
        foreach ($m['files'] as $rel => $hashEsperado) {
            $abs = $base . '/' . $rel;
            if (!is_readable($abs)) {
                $problemas[] = $rel . ' (ausente)';
                continue;
            }
            if (!BancoInterProCrypto::equals((string) $hashEsperado, hash_file('sha256', $abs))) {
                $problemas[] = $rel . ' (alterado)';
            }
        }

        if ($problemas) {
            return self::r(false, 'adulterado',
                'Arquivos do módulo foram alterados: ' . implode(', ', array_slice($problemas, 0, 5))
                . (count($problemas) > 5 ? ' (e mais ' . (count($problemas) - 5) . ')' : '')
                . '. Reinstale o módulo a partir do pacote oficial.',
                $problemas);
        }

        return self::r(true, 'ok', '');
    }

    /** Versão declarada no manifesto (null se não houver manifesto). */
    public static function packageVersion()
    {
        $mPath = self::raiz() . '/manifest.json';
        if (!is_readable($mPath)) {
            return null;
        }
        $m = json_decode((string) file_get_contents($mPath), true);
        return is_array($m) ? ($m['version'] ?? null) : null;
    }

    private static function r($ok, $status, $message, array $files = [])
    {
        return ['ok' => (bool) $ok, 'status' => $status, 'message' => $message, 'files' => $files];
    }
}
