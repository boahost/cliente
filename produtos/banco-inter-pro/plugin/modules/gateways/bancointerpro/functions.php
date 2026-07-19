<?php
/**
 * Funções compartilhadas do gateway Banco Inter.
 *
 * Reutilizado por:
 *   - modules/gateways/inter.php          (módulo gateway / tela da fatura)
 *   - modules/gateways/bancointerpro/hooks.php    (geração automática, e-mail, cron, cancelamento)
 *   - modules/gateways/callback/bancointerpro.php (webhook de pagamento)
 *
 * Toda a configuração (credenciais, certificados, taxas) vem de
 * getGatewayVariables('bancointerpro') — configurada no painel admin do WHMCS.
 */

if (!defined("WHMCS")) {
    die("This file cannot be accessed directly");
}

use WHMCS\Database\Capsule;

require_once __DIR__ . '/lib/OAuthClient.php';
require_once __DIR__ . '/lib/License.php';

if (!defined('INTER_SCOPE_FULL')) {
    define('INTER_SCOPE_FULL', 'boleto-cobranca.write boleto-cobranca.read pix.read');
}
if (!defined('INTER_SCOPE_READ')) {
    define('INTER_SCOPE_READ', 'boleto-cobranca.read pix.read');
}
if (!defined('INTER_SCOPE_WRITE')) {
    define('INTER_SCOPE_WRITE', 'boleto-cobranca.write');
}

/**
 * Carrega as configurações do gateway (tblpaymentgateways).
 *
 * IMPORTANTE: getGatewayVariables() LANÇA exceção "Gateway Module Not Activated"
 * quando o módulo ainda não está ativo. Se deixássemos propagar, a própria
 * ativação (que chama bancointerpro_config) falharia — e o hooks.php, carregado em toda
 * página, quebraria antes da ativação. Por isso capturamos e devolvemos [].
 *
 * @return array Vazio se o módulo não estiver ativado.
 */
function bancointerpro_settings()
{
    if (!function_exists('getGatewayVariables')) {
        require_once ROOTDIR . '/includes/gatewayfunctions.php';
    }
    try {
        $vars = getGatewayVariables('bancointerpro');
    } catch (\Throwable $e) {
        return [];
    }
    return is_array($vars) ? $vars : [];
}

/** O gateway está ativo e com credenciais preenchidas? */
function bancointerpro_esta_ativo($settings = null)
{
    $s = $settings ?: bancointerpro_settings();
    return !empty($s['type']) && !empty($s['clientId']) && !empty($s['clientSecret']);
}

/**
 * Caixa de status da licença exibida na tela de configuração do módulo.
 * Sempre acionável: diz o que houve E o que fazer.
 */
function bancointerpro_license_html()
{
    try {
        $r = BancoInterProLicense::check();
    } catch (\Throwable $e) {
        return '<div class="alert alert-danger" style="margin:0">Não foi possível verificar a licença: '
            . htmlspecialchars($e->getMessage()) . '</div>';
    }

    // Aviso de nova versão (a informação vem do payload assinado da licença).
    $update = '';
    if (!empty($r['update'])) {
        $update = '<div class="alert alert-info" style="margin:6px 0 0"><b>Atualização disponível: '
            . htmlspecialchars($r['update']) . '</b> (você está na ' . BancoInterProLicense::VERSION . '). '
            . 'Baixe a nova versão na sua área do cliente. Leia o CHANGELOG antes de atualizar.</div>';
    }

    if ($r['ok'] && empty($r['grace'])) {
        $val = $r['expires']
            ? ' Válida até <b>' . htmlspecialchars(date('d/m/Y', strtotime($r['expires']))) . '</b>.'
            : '';
        return '<div class="alert alert-success" style="margin:0"><b>Licença ativa.</b>' . $val
            . ' Versão ' . BancoInterProLicense::VERSION . '.</div>' . $update;
    }
    if ($r['ok']) { // ativa, porém operando em grace
        return '<div class="alert alert-warning" style="margin:0"><b>Licença ativa (modo offline).</b> '
            . htmlspecialchars($r['message']) . '</div>';
    }
    return '<div class="alert alert-danger" style="margin:0"><b>Licença não validada.</b> '
        . htmlspecialchars($r['message'])
        . '<br><small>A emissão de novos boletos está suspensa. As cobranças já emitidas continuam sendo baixadas normalmente.</small></div>';
}

/** Constrói a instância BancoInterProOAuth a partir das configurações. */
function bancointerpro_oauth($settings = null)
{
    $s = $settings ?: bancointerpro_settings();
    $sandbox = isset($s['sandbox']) && $s['sandbox'] === 'Sandbox';
    return new BancoInterProOAuth(
        $s['clientId'] ?? '',
        $s['clientSecret'] ?? '',
        $sandbox,
        $s['certPath'] ?? '',
        $s['keyPath'] ?? '',
        $s['contaCorrente'] ?? ''
    );
}

/**
 * Nome do beneficiário como aparece no boleto do Inter (titular da conta),
 * lido do certificado (CN), removendo o CPF/CNPJ do final.
 * Fallback: nome da empresa no WHMCS.
 */
function bancointerpro_beneficiario_nome($settings = null)
{
    $s = $settings ?: bancointerpro_settings();
    try {
        $info = bancointerpro_oauth($s)->verificarCertificados();
        if (!empty($info['cert_readable'])) {
            $data = @openssl_x509_parse(file_get_contents($info['cert_path']));
            $cn = $data['subject']['CN'] ?? '';
            $nome = trim(preg_replace('/\s*\d{11,14}\s*$/', '', $cn));
            if ($nome !== '') {
                return $nome;
            }
        }
    } catch (\Throwable $e) {
        // ignora, usa fallback
    }
    return $GLOBALS['CONFIG']['CompanyName'] ?? 'Empresa';
}

/** Garante a existência da tabela mod_bancointerpro_cobrancas e de todas as colunas. */
function bancointerpro_ensure_table()
{
    static $ok = false;
    if ($ok) {
        return; // já verificado neste request
    }
    $schema = Capsule::schema();

    // Tabela já existe (ex.: da integração antiga): adiciona colunas faltantes.
    if ($schema->hasTable('mod_bancointerpro_cobrancas')) {
        $ok = true;
        $colunas = [
            'token'           => function ($t) { $t->string('token', 40)->nullable(); },
            'qr_code'         => function ($t) { $t->text('qr_code')->nullable(); },
            'pdf_base64'      => function ($t) { $t->longText('pdf_base64')->nullable(); },
            'email_enviado'   => function ($t) { $t->tinyInteger('email_enviado')->default(0); },
            'data_pagamento'  => function ($t) { $t->dateTime('data_pagamento')->nullable(); },
            'valor_pago'      => function ($t) { $t->decimal('valor_pago', 10, 2)->nullable(); },
            'forma_pagamento' => function ($t) { $t->string('forma_pagamento', 30)->nullable(); },
            'ultimo_erro'     => function ($t) { $t->text('ultimo_erro')->nullable(); },
        ];
        foreach ($colunas as $nome => $definicao) {
            if (!$schema->hasColumn('mod_bancointerpro_cobrancas', $nome)) {
                try {
                    $schema->table('mod_bancointerpro_cobrancas', $definicao);
                } catch (\Throwable $e) {
                    // coluna pode já existir em corrida concorrente; ignora
                }
            }
        }
        return;
    }

    $schema->create('mod_bancointerpro_cobrancas', function ($t) {
        $t->increments('id');
        $t->integer('invoiceid')->unsigned()->unique();
        $t->string('codigo_solicitacao', 255)->nullable()->index();
        $t->string('token', 40)->nullable()->index();
        $t->string('nosso_numero', 255)->nullable();
        $t->text('linha_digitavel')->nullable();
        $t->text('qr_code')->nullable();            // PIX copia-e-cola
        $t->longText('pdf_base64')->nullable();      // PDF oficial do Inter (base64)
        $t->string('status', 50)->default('PENDENTE')->index();
        $t->decimal('valor', 10, 2)->default(0);
        $t->date('data_vencimento')->nullable();
        $t->tinyInteger('email_enviado')->default(0);
        $t->dateTime('data_pagamento')->nullable();
        $t->decimal('valor_pago', 10, 2)->nullable();
        $t->string('forma_pagamento', 30)->nullable();
        $t->text('ultimo_erro')->nullable();
        $t->dateTime('created_at');
        $t->dateTime('updated_at');
    });
    $ok = true;
}

/** Situações finais da cobrança (não geram/atualizam mais). */
function bancointerpro_status_final($status)
{
    return in_array($status, ['RECEBIDO', 'PAGO', 'MARCADO_RECEBIDO', 'CANCELADO', 'EXPIRADO']);
}

/** Retorna a linha da cobrança para uma fatura (ou null). */
function bancointerpro_get_cobranca($invoiceid)
{
    bancointerpro_ensure_table();
    return Capsule::table('mod_bancointerpro_cobrancas')->where('invoiceid', $invoiceid)->first();
}

/** Gera um token aleatório não-adivinhável (32 hex). */
function bancointerpro_gerar_token()
{
    return bin2hex(random_bytes(16));
}

/** Busca a cobrança pelo token público (ou null). */
function bancointerpro_get_cobranca_por_token($token)
{
    bancointerpro_ensure_table();
    $token = preg_replace('/[^a-f0-9]/i', '', (string) $token);
    if (strlen($token) < 16) {
        return null;
    }
    return Capsule::table('mod_bancointerpro_cobrancas')->where('token', $token)->first();
}

/**
 * URL amigável e SEGURA (token não-adivinhável) do PDF do boleto.
 * @param object|int $cob linha da cobrança ou invoiceid
 */
function bancointerpro_boleto_url($cob)
{
    if (is_numeric($cob)) {
        $cob = bancointerpro_get_cobranca($cob);
    }
    if (!$cob) {
        return '';
    }
    if (empty($cob->token)) {
        $tk = bancointerpro_gerar_token();
        Capsule::table('mod_bancointerpro_cobrancas')->where('invoiceid', $cob->invoiceid)
            ->update(['token' => $tk]);
        $cob->token = $tk;
    }
    $base = rtrim($GLOBALS['CONFIG']['SystemURL'] ?? '', '/');
    return $base . '/boleto.php?t=' . $cob->token;
}

/**
 * Busca CPF/CNPJ do cliente nos campos customizados (apenas dígitos).
 */
function bancointerpro_get_cpf_cnpj($userid)
{
    // Verifica TODOS os campos que casam (CPF/CNPJ/Documento) e retorna o primeiro
    // valor VÁLIDO (11 ou 14 dígitos) — robusto a múltiplos campos, um vazio outro não.
    $fieldIds = Capsule::table('tblcustomfields')
        ->where('type', 'client')
        ->where(function ($q) {
            $q->where('fieldname', 'LIKE', '%CPF%')
              ->orWhere('fieldname', 'LIKE', '%CNPJ%')
              ->orWhere('fieldname', 'LIKE', '%Documento%');
        })
        ->pluck('id');

    foreach ($fieldIds as $fid) {
        $value = Capsule::table('tblcustomfieldsvalues')
            ->where('fieldid', $fid)
            ->where('relid', $userid)
            ->value('value');
        if (!empty($value)) {
            $digits = preg_replace('/[^0-9]/', '', $value);
            if (strlen($digits) === 11 || strlen($digits) === 14) {
                return $digits;
            }
        }
    }
    return null;
}

/**
 * Converte uma data em qualquer formato para Y-m-d.
 * A API do Inter exige dataVencimento >= hoje, e recusa emissão com vencimento
 * NO DIA CORRENTE após o horário de corte. Por isso o piso é AMANHÃ: qualquer
 * data vazia, inválida, hoje ou no passado é normalizada para AMANHÃ.
 */
function bancointerpro_normalizar_data($duedate)
{
    $amanha = date('Y-m-d', strtotime('+1 day'));
    $d = null;

    if (!empty($duedate) && $duedate !== '0000-00-00') {
        if (strpos($duedate, '/') !== false) {
            $p = explode('/', $duedate);
            if (count($p) === 3) {
                $d = sprintf('%04d-%02d-%02d', $p[2], $p[1], $p[0]); // dd/mm/YYYY (BR)
            }
        } else {
            $ts = is_numeric($duedate) ? (int) $duedate : strtotime($duedate);
            if ($ts) {
                $d = date('Y-m-d', $ts);
            }
        }
    }

    // Sem data, inválida, hoje ou no passado -> amanhã (evita rejeição por corte).
    if (!$d || $d === '1970-01-01' || $d === '1969-12-31' || strtotime($d) < strtotime($amanha)) {
        return $amanha;
    }
    return $d;
}

/**
 * Normaliza telefone do pagador para o formato exigido pelo Inter.
 * Regras: ddd = 2 dígitos; telefone = 8 ou 9 dígitos (apenas números).
 * Se ausente/inválido, inventa um número válido.
 *
 * @return array ['ddd' => '11', 'telefone' => '999999999']
 */
function bancointerpro_normalizar_telefone($phonenumber)
{
    $digits = preg_replace('/[^0-9]/', '', (string) $phonenumber);

    // Remove código do país (55) quando presente (ex: 55 11 9xxxxxxxx)
    if (strlen($digits) > 11 && substr($digits, 0, 2) === '55') {
        $digits = substr($digits, 2);
    }

    $ddd = '11';
    $tel = $digits;
    if (strlen($digits) >= 10) {          // DDD + número
        $ddd = substr($digits, 0, 2);
        $tel = substr($digits, 2);
    }

    // DDD deve ter exatamente 2 dígitos
    if (!preg_match('/^[0-9]{2}$/', $ddd)) {
        $ddd = '11';
    }
    // Telefone deve ter 8 ou 9 dígitos; caso contrário, inventa um válido
    if (!preg_match('/^[0-9]{8,9}$/', $tel)) {
        $tel = '999999999';
    }

    return ['ddd' => $ddd, 'telefone' => $tel];
}

/**
 * Converte a linha digitável (47 dígitos) no código de barras (44 dígitos)
 * do boleto bancário, para renderização em barcode I25.
 * @return string|null 44 dígitos, ou null se a linha for inválida.
 */
function bancointerpro_linha_para_barras($linha)
{
    $l = preg_replace('/[^0-9]/', '', (string) $linha);
    if (strlen($l) < 47) {
        return null;
    }
    $bancoMoeda = substr($l, 0, 4);   // banco(3) + moeda(1)
    $cl1        = substr($l, 4, 5);    // campo livre 1
    $cl2        = substr($l, 10, 10);  // campo livre 2
    $cl3        = substr($l, 21, 10);  // campo livre 3
    $dvGeral    = substr($l, 32, 1);   // DV geral do código de barras
    $fatorValor = substr($l, 33, 14);  // fator vencimento(4) + valor(10)

    $barras = $bancoMoeda . $dvGeral . $fatorValor . $cl1 . $cl2 . $cl3;
    return (strlen($barras) === 44) ? $barras : null;
}

/** Formata a linha digitável (47 díg) em grupos: AAAAA.AAAAA BBBBB.BBBBBB ... */
function bancointerpro_linha_formatada($linha)
{
    $l = preg_replace('/\D/', '', (string) $linha);
    if (strlen($l) < 47) {
        return (string) $linha;
    }
    return substr($l, 0, 5) . '.' . substr($l, 5, 5) . ' '
        . substr($l, 10, 5) . '.' . substr($l, 15, 6) . ' '
        . substr($l, 21, 5) . '.' . substr($l, 26, 6) . ' '
        . substr($l, 32, 1) . ' '
        . substr($l, 33, 14);
}

/** Trava/destrava nomeada no MySQL (serializa geração por fatura). */
function bancointerpro_db_lock($nome, $timeout = 15)
{
    try {
        $r = Capsule::selectOne('SELECT GET_LOCK(?, ?) AS l', [$nome, $timeout]);
        return $r && (int) $r->l === 1;
    } catch (\Throwable $e) {
        return false;
    }
}
function bancointerpro_db_unlock($nome)
{
    try {
        Capsule::select('SELECT RELEASE_LOCK(?) AS l', [$nome]);
    } catch (\Throwable $e) {
        // ignora
    }
}

/**
 * Gera (ou reutiliza) a cobrança boleto+PIX no Banco Inter para uma fatura.
 * Idempotente e serializado por lock: nunca cria duas cobranças para a mesma
 * fatura, mesmo com requests simultâneos (evita boleto duplicado/órfão no Inter).
 *
 * @return array ['success'=>bool, 'cobranca'=>object|null, 'error'=>string|null]
 */
function bancointerpro_gerar_cobranca($invoiceid, $settings = null)
{
    $invoiceid = (int) $invoiceid;
    $lock = 'bancointerpro_gen_' . $invoiceid;
    $got = bancointerpro_db_lock($lock, 20);
    try {
        return bancointerpro_gerar_cobranca_impl($invoiceid, $settings);
    } finally {
        if ($got) {
            bancointerpro_db_unlock($lock);
        }
    }
}

function bancointerpro_gerar_cobranca_impl($invoiceid, $settings = null)
{
    $invoiceid = (int) $invoiceid;
    $s = $settings ?: bancointerpro_settings();

    if (!bancointerpro_esta_ativo($s)) {
        return ['success' => false, 'cobranca' => null, 'error' => 'Gateway Banco Inter não está ativado/configurado.'];
    }

    // GATE DE LICENÇA — bloqueia a EMISSÃO de novas cobranças.
    // Deliberadamente aqui e não em bancointerpro_confirmar_pagamento(): cobranças
    // já emitidas continuam sendo conciliadas mesmo com a licença irregular. O
    // pagador final nunca pode ser prejudicado por uma pendência comercial entre
    // nós e o cliente — ele já pagou o boleto.
    $lic = BancoInterProLicense::check($s);
    if (!$lic['ok']) {
        $msg = 'Licença do módulo não validada: ' . $lic['message'];
        bancointerpro_registrar_erro($invoiceid, $msg);
        return ['success' => false, 'cobranca' => null, 'error' => $msg];
    }

    bancointerpro_ensure_table();

    // Já existe cobrança válida? (idempotência)
    $existente = bancointerpro_get_cobranca($invoiceid);
    if ($existente && !empty($existente->codigo_solicitacao)) {
        return ['success' => true, 'cobranca' => $existente, 'error' => null];
    }

    // Trava via UNIQUE(invoiceid): tenta "reivindicar" a fatura inserindo um placeholder.
    if (!$existente) {
        try {
            Capsule::table('mod_bancointerpro_cobrancas')->insert([
                'invoiceid'          => $invoiceid,
                'codigo_solicitacao' => '',            // preenchido após criar no Inter
                'token'              => bancointerpro_gerar_token(),
                'status'             => 'PROCESSANDO',
                'valor'              => 0,
                'data_vencimento'    => date('Y-m-d'), // satisfaz NOT NULL; atualizado depois
                'created_at'         => date('Y-m-d H:i:s'),
                'updated_at'         => date('Y-m-d H:i:s'),
            ]);
        } catch (\Throwable $e) {
            // Outro processo já reivindicou; devolve o que existir.
            $row = bancointerpro_get_cobranca($invoiceid);
            if ($row && !empty($row->codigo_solicitacao)) {
                return ['success' => true, 'cobranca' => $row, 'error' => null];
            }
            // placeholder recém-criado por outro processo, seguimos assim mesmo
        }
    }

    // Dados da fatura
    $invoice = Capsule::table('tblinvoices')->where('id', $invoiceid)->first();
    if (!$invoice) {
        bancointerpro_registrar_erro($invoiceid, 'Fatura não encontrada.');
        return ['success' => false, 'cobranca' => null, 'error' => 'Fatura não encontrada.'];
    }

    // Valor = saldo devedor
    $pago  = (float) Capsule::table('tblaccounts')->where('invoiceid', $invoiceid)->sum('amountin');
    $valor = round((float) $invoice->total - $pago, 2);
    if ($valor < 2.5) {
        $msg = 'Valor mínimo da cobrança no Inter é R$ 2,50 (saldo atual: R$ ' . number_format($valor, 2, ',', '.') . ').';
        bancointerpro_registrar_erro($invoiceid, $msg);
        return ['success' => false, 'cobranca' => null, 'error' => $msg];
    }

    // Cliente e documento
    $client = Capsule::table('tblclients')->where('id', $invoice->userid)->first();
    if (!$client) {
        bancointerpro_registrar_erro($invoiceid, 'Cliente da fatura não encontrado.');
        return ['success' => false, 'cobranca' => null, 'error' => 'Cliente da fatura não encontrado.'];
    }
    $cpfCnpj = bancointerpro_get_cpf_cnpj($invoice->userid);
    if (!$cpfCnpj) {
        $msg = 'CPF/CNPJ do cliente não encontrado. Cadastre o documento no campo customizado do cliente.';
        bancointerpro_registrar_erro($invoiceid, $msg);
        return ['success' => false, 'cobranca' => null, 'error' => $msg];
    }

    $dataVencimento = bancointerpro_normalizar_data($invoice->duedate);
    $payload = bancointerpro_montar_payload($invoiceid, $valor, $dataVencimento, $client, $cpfCnpj, $s);

    $oauth = bancointerpro_oauth($s);
    $conta = $s['contaCorrente'] ?? null;

    // 1) Cria a cobrança
    $r = $oauth->makeRequest('/cobranca/v3/cobrancas', 'POST', $payload, INTER_SCOPE_WRITE, $conta);
    if (!$r['success'] || empty($r['data']['codigoSolicitacao'])) {
        $msg = 'Erro ao criar cobrança no Inter: ' . ($r['error'] ?: 'resposta inesperada');
        bancointerpro_registrar_erro($invoiceid, $msg);
        return ['success' => false, 'cobranca' => null, 'error' => $msg];
    }
    $codigo = $r['data']['codigoSolicitacao'];

    Capsule::table('mod_bancointerpro_cobrancas')->where('invoiceid', $invoiceid)->update([
        'codigo_solicitacao' => $codigo,
        'status'             => 'EMITIDO',
        'valor'              => $valor,
        'data_vencimento'    => $dataVencimento,
        'ultimo_erro'        => null,
        'updated_at'         => date('Y-m-d H:i:s'),
    ]);

    // 2) Consulta detalhes (linha digitável, nosso número, PIX). SEM retry/sleep
    //    aqui para não travar a criação da fatura (o PDF oficial é buscado depois
    //    pelo cron / on-demand ao abrir o boleto).
    bancointerpro_atualizar_dados_cobranca($invoiceid, $codigo, $s, false);

    return ['success' => true, 'cobranca' => bancointerpro_get_cobranca($invoiceid), 'error' => null];
}

/** Monta o payload de criação de cobrança conforme a API do Inter. */
function bancointerpro_montar_payload($invoiceid, $valor, $dataVencimento, $client, $cpfCnpj, $s)
{
    $tipoPessoa = strlen($cpfCnpj) === 11 ? 'FISICA' : 'JURIDICA';

    $fone = bancointerpro_normalizar_telefone($client->phonenumber ?? '');
    $ddd  = $fone['ddd'];
    $tel  = $fone['telefone'];

    $cep = preg_replace('/[^0-9]/', '', $client->postcode ?? '');
    $cep = str_pad(substr($cep, 0, 8), 8, '0', STR_PAD_LEFT);

    $nome = trim(($client->firstname ?? '') . ' ' . ($client->lastname ?? ''));
    if (!empty($client->companyname)) {
        $nome = $client->companyname;
    }
    if (strlen($nome) < 3) {
        $nome = 'Cliente ' . $invoiceid;
    }

    $numero = preg_replace('/[^0-9]/', '', $client->address1 ?? '');
    if (empty($numero)) {
        $numero = 'S/N';
    }

    $payload = [
        'seuNumero'      => (string) $invoiceid,
        'valorNominal'   => (float) $valor,
        'dataVencimento' => $dataVencimento,
        'numDiasAgenda'  => 60,
        'pagador' => [
            'cpfCnpj'     => $cpfCnpj,
            'tipoPessoa'  => $tipoPessoa,
            'nome'        => mb_substr($nome, 0, 100),
            'email'       => $client->email ?? '',
            'ddd'         => $ddd,
            'telefone'    => $tel,
            'endereco'    => mb_substr($client->address1 ?: 'Não informado', 0, 90),
            'numero'      => (string) $numero,
            'complemento' => mb_substr($client->address2 ?? '', 0, 30),
            'bairro'      => mb_substr($client->address2 ?: 'Centro', 0, 60),
            'cidade'      => mb_substr($client->city ?: 'Cidade', 0, 60),
            'uf'          => strtoupper(substr($client->state ?: 'SP', 0, 2)),
            'cep'         => $cep,
        ],
        'formasRecebimento' => ['BOLETO', 'PIX'],
    ];

    if (!empty($s['multa']) && (float) $s['multa'] > 0) {
        $payload['multa'] = ['codigo' => 'PERCENTUAL', 'taxa' => (float) $s['multa']];
    }
    if (!empty($s['juros']) && (float) $s['juros'] > 0) {
        $payload['mora'] = ['codigo' => 'TAXAMENSAL', 'taxa' => (float) $s['juros']];
    }

    return $payload;
}

/**
 * Consulta a cobrança na API e atualiza linha digitável, nosso número, PIX, status e PDF.
 * @param bool $comRetry Se true, tenta novamente caso o PDF ainda não esteja disponível.
 */
function bancointerpro_atualizar_dados_cobranca($invoiceid, $codigo, $settings = null, $comRetry = false)
{
    $s = $settings ?: bancointerpro_settings();
    $oauth = bancointerpro_oauth($s);
    $conta = $s['contaCorrente'] ?? null;

    $r = $oauth->makeRequest("/cobranca/v3/cobrancas/{$codigo}", 'GET', [], INTER_SCOPE_READ, $conta);
    if (!$r['success'] || empty($r['data'])) {
        return false;
    }
    $d = $r['data'];

    $update = [
        'nosso_numero'    => $d['boleto']['nossoNumero'] ?? null,
        'linha_digitavel' => $d['boleto']['linhaDigitavel'] ?? null,
        'qr_code'         => $d['pix']['pixCopiaECola'] ?? null,
        'status'          => $d['cobranca']['situacao'] ?? 'EMITIDO',
        'updated_at'      => date('Y-m-d H:i:s'),
    ];

    // PDF oficial (pode demorar alguns segundos).
    $pdf = bancointerpro_buscar_pdf_oficial($codigo, $s);
    if (!$pdf && $comRetry) {
        sleep(3);
        $pdf = bancointerpro_buscar_pdf_oficial($codigo, $s);
    }
    if ($pdf) {
        $update['pdf_base64'] = $pdf;
    }

    Capsule::table('mod_bancointerpro_cobrancas')->where('invoiceid', $invoiceid)->update($update);
    return true;
}

/**
 * Consulta SOMENTE a situação da cobrança na API do Inter (sem PDF).
 * Fonte da verdade para confirmar pagamento (nunca confiar no corpo do webhook).
 * @return array|null ['situacao'=>string, 'valor_recebido'=>float|null] ou null se falhar.
 */
function bancointerpro_consultar_situacao($codigo, $settings = null)
{
    $s = $settings ?: bancointerpro_settings();
    $oauth = bancointerpro_oauth($s);
    $r = $oauth->makeRequest("/cobranca/v3/cobrancas/{$codigo}", 'GET', [], INTER_SCOPE_READ, $s['contaCorrente'] ?? null);
    if (!$r['success'] || empty($r['data']['cobranca'])) {
        return null;
    }
    $c = $r['data']['cobranca'];
    return [
        'situacao'       => $c['situacao'] ?? null,
        'valor_recebido' => isset($c['valorTotalRecebido']) ? (float) $c['valorTotalRecebido'] : null,
    ];
}

/** Situações da API que significam PAGO/recebido. */
function bancointerpro_situacao_paga($situacao)
{
    return in_array($situacao, ['RECEBIDO', 'MARCADO_RECEBIDO']);
}

/**
 * Verifica o pagamento CONTRA a API do Inter e, se confirmado, dá baixa na fatura.
 * Idempotente e seguro (não confia em POST). Usado pelo webhook e pelo cron.
 * @return string estado resultante: 'pago', 'ja_pago', 'nao_pago', 'expirado', 'cancelado', 'erro', 'sem_cobranca'
 */
function bancointerpro_confirmar_pagamento($invoiceid, $codigo = null, $settings = null)
{
    if (!function_exists('addInvoicePayment')) {
        require_once ROOTDIR . '/includes/gatewayfunctions.php';
        require_once ROOTDIR . '/includes/invoicefunctions.php';
    }
    $s = $settings ?: bancointerpro_settings();

    $cob = $codigo
        ? Capsule::table('mod_bancointerpro_cobrancas')->where('codigo_solicitacao', $codigo)->first()
        : bancointerpro_get_cobranca($invoiceid);
    if (!$cob) {
        return 'sem_cobranca';
    }
    $invoiceid = (int) $cob->invoiceid;
    $codigo = $cob->codigo_solicitacao;

    // FONTE DA VERDADE: consulta a API do Inter.
    $sit = bancointerpro_consultar_situacao($codigo, $s);
    if ($sit === null) {
        return 'erro';
    }
    $situacao = $sit['situacao'];

    if (in_array($situacao, ['EXPIRADO', 'CANCELADO'])) {
        Capsule::table('mod_bancointerpro_cobrancas')->where('invoiceid', $invoiceid)
            ->update(['status' => $situacao, 'updated_at' => date('Y-m-d H:i:s')]);
        return strtolower($situacao);
    }

    if (!bancointerpro_situacao_paga($situacao)) {
        // Mantém o status atualizado (ex.: A_RECEBER) sem dar baixa.
        Capsule::table('mod_bancointerpro_cobrancas')->where('invoiceid', $invoiceid)
            ->update(['status' => $situacao ?: $cob->status, 'updated_at' => date('Y-m-d H:i:s')]);
        return 'nao_pago';
    }

    // Pago segundo a API. Confere fatura e idempotência.
    $invoice = Capsule::table('tblinvoices')->where('id', $invoiceid)->first();
    if (!$invoice) {
        return 'sem_cobranca';
    }
    $jaLancado = Capsule::table('tblaccounts')
        ->where('gateway', 'bancointerpro')->where('transid', $codigo)->exists();

    if ($invoice->status !== 'Paid' && !$jaLancado) {
        // Valor: usa o valor da própria cobrança (nunca o do POST).
        $amount = (float) ($cob->valor ?: $invoice->total);
        addInvoicePayment($invoiceid, $codigo, $amount, 0, 'bancointerpro');
        if (function_exists('logTransaction')) {
            logTransaction('Banco Inter', ['codigoSolicitacao' => $codigo, 'situacao' => $situacao], 'Pagamento confirmado via API');
        }
        logActivity('Banco Inter - pagamento confirmado (API) - Fatura #' . $invoiceid . ' - R$ ' . number_format($amount, 2, ',', '.'));
    }

    // Só marca RECEBIDO depois de garantir a baixa.
    Capsule::table('mod_bancointerpro_cobrancas')->where('invoiceid', $invoiceid)->update([
        'status'          => 'RECEBIDO',
        'data_pagamento'  => $cob->data_pagamento ?: date('Y-m-d H:i:s'),
        'valor_pago'      => $sit['valor_recebido'] ?: ($cob->valor_pago ?: $cob->valor),
        'updated_at'      => date('Y-m-d H:i:s'),
    ]);

    return $invoice->status === 'Paid' || $jaLancado ? 'ja_pago' : 'pago';
}

/**
 * Se o SALDO da fatura mudou desde a emissão do boleto (ex.: item/juros
 * adicionado pelo admin), CANCELA a cobrança antiga no Inter e REGENERA com o
 * novo valor — para o cliente nunca pagar valor desatualizado. Mantém o token.
 * @return bool true se regenerou.
 */
function bancointerpro_sincronizar_valor($invoiceid, $settings = null)
{
    $s = $settings ?: bancointerpro_settings();
    $cob = bancointerpro_get_cobranca($invoiceid);
    if (!$cob || empty($cob->codigo_solicitacao) || bancointerpro_status_final($cob->status)) {
        return false;
    }
    $invoice = Capsule::table('tblinvoices')->where('id', $invoiceid)->first();
    if (!$invoice || $invoice->status !== 'Unpaid') {
        return false;
    }
    $pago  = (float) Capsule::table('tblaccounts')->where('invoiceid', $invoiceid)->sum('amountin');
    $saldo = round((float) $invoice->total - $pago, 2);
    if ($saldo < 2.5) {
        return false;
    }
    if (abs($saldo - (float) $cob->valor) < 0.01) {
        return false; // valor não mudou
    }

    // Valor mudou: cancela a cobrança antiga no Inter e regenera (mesmo token).
    bancointerpro_cancelar_cobranca($invoiceid, 'A_PEDIDO_DO_CLIENTE', $s);
    Capsule::table('mod_bancointerpro_cobrancas')->where('invoiceid', $invoiceid)->update([
        'codigo_solicitacao' => '',
        'linha_digitavel'    => null,
        'qr_code'            => null,
        'pdf_base64'         => null,
        'nosso_numero'       => null,
        'status'             => 'PROCESSANDO',
        'valor'              => $saldo,
        'updated_at'         => date('Y-m-d H:i:s'),
    ]);
    logActivity('Banco Inter - valor da fatura #' . $invoiceid . ' mudou; boleto regenerado (R$ ' . number_format($saldo, 2, ',', '.') . ').');
    $r = bancointerpro_gerar_cobranca($invoiceid, $s);
    return !empty($r['success']);
}

/** Baixa o PDF oficial do boleto (base64) ou null se ainda não disponível. */
function bancointerpro_buscar_pdf_oficial($codigo, $settings = null)
{
    $s = $settings ?: bancointerpro_settings();
    $oauth = bancointerpro_oauth($s);
    $r = $oauth->makeRequest("/cobranca/v3/cobrancas/{$codigo}/pdf", 'GET', [], INTER_SCOPE_READ, $s['contaCorrente'] ?? null);
    if ($r['success'] && !empty($r['data']['pdf'])) {
        return $r['data']['pdf'];
    }
    return null;
}

/**
 * Retorna o PDF do boleto pronto para anexar no e-mail.
 * Preferência: PDF oficial armazenado > baixar oficial agora > fallback gerado (TCPDF).
 * @return array|null ['data'=>binário, 'filename'=>string]
 */
function bancointerpro_pdf_para_email($invoiceid)
{
    $cob = bancointerpro_get_cobranca($invoiceid);
    if (!$cob) {
        return null;
    }
    $filename = 'Boleto-Inter-Fatura-' . $invoiceid . '.pdf';

    // 1) PDF oficial já salvo
    if (!empty($cob->pdf_base64)) {
        $bin = base64_decode($cob->pdf_base64);
        if ($bin) {
            return ['data' => $bin, 'filename' => $filename];
        }
    }

    // 2) Tenta baixar o oficial agora e salva
    if (!empty($cob->codigo_solicitacao)) {
        $pdf = bancointerpro_buscar_pdf_oficial($cob->codigo_solicitacao);
        if ($pdf) {
            Capsule::table('mod_bancointerpro_cobrancas')->where('invoiceid', $invoiceid)
                ->update(['pdf_base64' => $pdf, 'updated_at' => date('Y-m-d H:i:s')]);
            $bin = base64_decode($pdf);
            if ($bin) {
                return ['data' => $bin, 'filename' => $filename];
            }
        }
    }

    // 3) Fallback: PDF gerado na hora (linha digitável + PIX)
    if (!empty($cob->linha_digitavel)) {
        $bin = bancointerpro_gerar_pdf_fallback($cob, $invoiceid);
        if ($bin) {
            return ['data' => $bin, 'filename' => $filename];
        }
    }

    return null;
}

/** Gera o PDF fallback (TCPDF). Retorna binário ou null. */
function bancointerpro_gerar_pdf_fallback($cobranca, $invoiceid)
{
    try {
        return bancointerpro_render_pdf_fallback($cobranca, $invoiceid); // definida em pdf.php
    } catch (\Throwable $e) {
        if (function_exists('logModuleCall')) {
            logModuleCall('bancointerpro', 'pdf_fallback_erro', ['invoice' => $invoiceid], $e->getMessage(), '', '');
        }
        return null;
    }
}

/** Cancela a cobrança no Inter e atualiza o status local. */
function bancointerpro_cancelar_cobranca($invoiceid, $motivo = 'A_PEDIDO_DO_CLIENTE', $settings = null)
{
    $s = $settings ?: bancointerpro_settings();
    $cob = bancointerpro_get_cobranca($invoiceid);
    if (!$cob || empty($cob->codigo_solicitacao)) {
        return ['success' => false, 'error' => 'Cobrança não encontrada para esta fatura.'];
    }
    if (bancointerpro_status_final($cob->status)) {
        return ['success' => true, 'error' => null]; // nada a fazer
    }

    $oauth = bancointerpro_oauth($s);
    $r = $oauth->makeRequest(
        "/cobranca/v3/cobrancas/{$cob->codigo_solicitacao}/cancelar",
        'POST',
        ['motivoCancelamento' => $motivo],
        INTER_SCOPE_WRITE,
        $s['contaCorrente'] ?? null
    );

    if ($r['success']) {
        Capsule::table('mod_bancointerpro_cobrancas')->where('invoiceid', $invoiceid)
            ->update(['status' => 'CANCELADO', 'updated_at' => date('Y-m-d H:i:s')]);
        return ['success' => true, 'error' => null];
    }
    return ['success' => false, 'error' => $r['error'] ?: 'Falha ao cancelar cobrança.'];
}

/** Registra mensagem de erro na cobrança (para exibir no admin). */
function bancointerpro_registrar_erro($invoiceid, $mensagem)
{
    try {
        Capsule::table('mod_bancointerpro_cobrancas')->where('invoiceid', $invoiceid)->update([
            'ultimo_erro' => $mensagem,
            'updated_at'  => date('Y-m-d H:i:s'),
        ]);
    } catch (\Throwable $e) {
        // ignora
    }
    if (function_exists('logActivity')) {
        logActivity('Banco Inter - Fatura #' . $invoiceid . ': ' . $mensagem);
    }
}

/**
 * Registra a URL de webhook na API do Inter.
 * @return array ['success'=>bool, 'error'=>string|null]
 */
function bancointerpro_registrar_webhook($settings = null)
{
    $s = $settings ?: bancointerpro_settings();
    $url = bancointerpro_webhook_url($s);
    $oauth = bancointerpro_oauth($s);
    // Webhook do produto cobranca-bolepix (usa o escopo boleto-cobranca.write)
    $r = $oauth->makeRequest('/cobranca/v3/cobrancas/webhook', 'PUT', ['webhookUrl' => $url], INTER_SCOPE_WRITE, $s['contaCorrente'] ?? null);
    if ($r['success']) {
        return ['success' => true, 'error' => null, 'url' => $url];
    }
    return ['success' => false, 'error' => $r['error'] ?: ('HTTP ' . $r['http_code']), 'url' => $url];
}

/** URL pública do callback/webhook. */
function bancointerpro_webhook_url($settings = null)
{
    $s = $settings ?: bancointerpro_settings();
    $base = rtrim($s['systemurl'] ?? ($GLOBALS['CONFIG']['SystemURL'] ?? ''), '/');
    return $base . '/modules/gateways/callback/bancointerpro.php';
}
