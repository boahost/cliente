<?php
/**
 * Busca de endereço por CEP (proxy server-side, sem CORS).
 * Provedores (NÃO usa ViaCEP): AwesomeAPI -> BrasilAPI -> OpenCEP.
 *
 *   GET /cep.php?cep=78060560
 *   -> {"ok":true,"logradouro":"...","bairro":"...","cidade":"...","uf":"MT"}
 */

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: public, max-age=86400');

$cep = preg_replace('/\D/', '', $_GET['cep'] ?? '');
if (strlen($cep) !== 8) {
    echo json_encode(['ok' => false, 'erro' => 'CEP inválido']);
    exit;
}

function cep_get($url, $timeout = 5)
{
    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT        => $timeout,
        CURLOPT_CONNECTTIMEOUT => 4,
        CURLOPT_SSL_VERIFYPEER => true,
        CURLOPT_USERAGENT      => 'BoaHost-CEP/1.0',
        CURLOPT_HTTPHEADER     => ['Accept: application/json'],
    ]);
    $body = curl_exec($ch);
    $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    if ($code >= 200 && $code < 300 && $body) {
        $j = json_decode($body, true);
        return is_array($j) ? $j : null;
    }
    return null;
}

$res = null;

// 1) AwesomeAPI  (cep.awesomeapi.com.br)
$d = cep_get("https://cep.awesomeapi.com.br/json/{$cep}");
if ($d && empty($d['status']) && (!empty($d['address']) || !empty($d['city']))) {
    $res = [
        'logradouro' => $d['address']  ?? '',
        'bairro'     => $d['district'] ?? '',
        'cidade'     => $d['city']     ?? '',
        'uf'         => $d['state']    ?? '',
    ];
}

// 2) BrasilAPI (brasilapi.com.br) — fallback
if (!$res) {
    $d = cep_get("https://brasilapi.com.br/api/cep/v2/{$cep}");
    if ($d && !empty($d['city'])) {
        $res = [
            'logradouro' => $d['street']       ?? '',
            'bairro'     => $d['neighborhood'] ?? '',
            'cidade'     => $d['city']         ?? '',
            'uf'         => $d['state']        ?? '',
        ];
    }
}

// 3) OpenCEP (opencep.com) — fallback
if (!$res) {
    $d = cep_get("https://opencep.com/v1/{$cep}");
    if ($d && !empty($d['localidade'])) {
        $res = [
            'logradouro' => $d['logradouro'] ?? '',
            'bairro'     => $d['bairro']     ?? '',
            'cidade'     => $d['localidade'] ?? '',
            'uf'         => $d['uf']         ?? '',
        ];
    }
}

if ($res) {
    echo json_encode(['ok' => true] + $res, JSON_UNESCAPED_UNICODE);
} else {
    echo json_encode(['ok' => false, 'erro' => 'CEP não encontrado']);
}
