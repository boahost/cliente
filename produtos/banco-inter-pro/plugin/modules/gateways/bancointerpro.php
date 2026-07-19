<?php
/**
 * Banco Inter - Gateway de Pagamento (Boleto + PIX) para WHMCS
 *
 * Emite cobrança boleto/PIX via API do Banco Inter (Cobrança Bolepix),
 * exibe a linha digitável/PIX na fatura, anexa o PDF do boleto no e-mail
 * e confirma o pagamento automaticamente via webhook.
 *
 * Toda a configuração é feita neste painel (Configurações > Sistema > Pagamentos).
 * Documentação da API: https://developers.inter.co/references/cobranca-bolepix
 */

if (!defined("WHMCS")) {
    die("This file cannot be accessed directly");
}

use WHMCS\Database\Capsule;

require_once __DIR__ . '/bancointerpro/functions.php';
require_once __DIR__ . '/bancointerpro/pdf.php';

/**
 * Metadados do módulo.
 */
function bancointerpro_MetaData()
{
    return [
        'DisplayName' => 'Banco Inter (Boleto + PIX)',
        'APIVersion'  => '1.1',
        'DisableLocalCreditCardInput' => true,
        'TokenisedStorage' => false,
    ];
}

/**
 * Campos de configuração exibidos no painel admin.
 */
function bancointerpro_config()
{
    // Processa ações pós-save (testar conexão / registrar webhook) sem rodar a cada load.
    $mensagem = bancointerpro_config_processar_acoes();

    return [
        'FriendlyName' => [
            'Type'  => 'System',
            'Value' => 'Banco Inter Pro (Boleto + PIX)',
        ],
        'licenseKey' => [
            'FriendlyName' => 'Chave de Licença',
            'Type'         => 'text',
            'Size'         => '60',
            'Description'  => 'Você recebeu por e-mail na compra; também fica na sua área do cliente. '
                . 'Cada licença vale para <b>1 domínio</b>.',
        ],
        'licenseStatus' => [
            'FriendlyName' => 'Status da Licença',
            'Type'         => 'System',
            'Value'        => bancointerpro_license_html(),
        ],
        'infoBox' => [
            'FriendlyName' => 'Como configurar',
            'Type'         => 'System',
            'Value'        => '<div class="alert alert-info" style="margin:0">'
                . '0) Informe a sua <b>Chave de Licença</b> acima e salve.<br>'
                . '1) Preencha Client ID, Client Secret e os caminhos do certificado (.crt) e chave (.key).<br>'
                . '2) Coloque os arquivos do certificado em <code>modules/gateways/bancointerpro/certs/</code> (ou informe o caminho absoluto).<br>'
                . '3) Marque <b>Testar Conexão</b> e salve para validar as credenciais.<br>'
                . '4) Marque <b>Registrar Webhook</b> e salve para receber a confirmação automática de pagamento.<br>'
                . 'URL do webhook: <code>' . htmlspecialchars(bancointerpro_webhook_url()) . '</code></div>',
        ],
        'sandbox' => [
            'FriendlyName' => 'Ambiente',
            'Type'         => 'dropdown',
            'Options'      => 'Produção,Sandbox',
            'Default'      => 'Produção',
            'Description'  => 'Use Sandbox apenas para testes.',
        ],
        'clientId' => [
            'FriendlyName' => 'Client ID',
            'Type'         => 'text',
            'Size'         => '60',
            'Description'  => 'Client ID da aplicação no Internet Banking do Inter (Cobrança).',
        ],
        'clientSecret' => [
            'FriendlyName' => 'Client Secret',
            'Type'         => 'password',
            'Size'         => '60',
            'Description'  => 'Client Secret da aplicação (armazenado criptografado).',
        ],
        'certPath' => [
            'FriendlyName' => 'Caminho do Certificado (.crt)',
            'Type'         => 'text',
            'Size'         => '80',
            'Default'      => 'modules/gateways/bancointerpro/certs/inter.crt',
            'Description'  => 'Relativo à raiz do WHMCS ou caminho absoluto.',
        ],
        'keyPath' => [
            'FriendlyName' => 'Caminho da Chave (.key)',
            'Type'         => 'text',
            'Size'         => '80',
            'Default'      => 'modules/gateways/bancointerpro/certs/inter.key',
            'Description'  => 'Relativo à raiz do WHMCS ou caminho absoluto.',
        ],
        'contaCorrente' => [
            'FriendlyName' => 'Conta Corrente',
            'Type'         => 'text',
            'Size'         => '20',
            'Description'  => 'Apenas números, sem dígito/zeros à esquerda. Obrigatório se a aplicação tiver mais de uma conta.',
        ],
        'multa' => [
            'FriendlyName' => 'Multa por atraso (%)',
            'Type'         => 'text',
            'Size'         => '5',
            'Default'      => '2',
            'Description'  => 'Percentual de multa aplicado após o vencimento. Deixe 0 para não aplicar.',
        ],
        'juros' => [
            'FriendlyName' => 'Juros ao mês (%)',
            'Type'         => 'text',
            'Size'         => '5',
            'Default'      => '1',
            'Description'  => 'Percentual de juros mensais (mora). Deixe 0 para não aplicar.',
        ],
        'beneficiario2' => [
            'FriendlyName' => 'Beneficiário (2ª linha no boleto)',
            'Type'         => 'text',
            'Size'         => '60',
            'Default'      => '',
            'Description'  => 'Texto exibido abaixo do nome do beneficiário (que vem do boleto) no PDF.',
        ],
        'testarConexao' => [
            'FriendlyName' => 'Testar Conexão',
            'Type'         => 'yesno',
            'Description'  => 'Marque e salve para validar credenciais + certificado (OAuth).',
        ],
        'registrarWebhook' => [
            'FriendlyName' => 'Registrar Webhook',
            'Type'         => 'yesno',
            'Description'  => 'Marque e salve para registrar a URL de webhook no Banco Inter.',
        ],
        'resultado' => [
            'FriendlyName' => 'Resultado',
            'Type'         => 'System',
            'Value'        => $mensagem,
        ],
    ];
}

/**
 * Executa "Testar Conexão" e "Registrar Webhook" quando marcados, e reseta os flags.
 * @return string HTML com o resultado (ou vazio).
 */
function bancointerpro_config_processar_acoes()
{
    $s = bancointerpro_settings();
    $msgs = [];

    if (!empty($s['testarConexao']) && $s['testarConexao'] == 'on') {
        bancointerpro_config_reset_flag('testarConexao');
        if (empty($s['clientId']) || empty($s['clientSecret'])) {
            $msgs[] = '<div class="alert alert-danger">Preencha Client ID e Client Secret antes de testar.</div>';
        } else {
            $certInfo = bancointerpro_oauth($s)->verificarCertificados();
            if (!$certInfo['cert_exists'] || !$certInfo['key_exists']) {
                $msgs[] = '<div class="alert alert-danger"><b>Certificado não encontrado.</b><br>'
                    . 'Certificado: ' . htmlspecialchars($certInfo['cert_path']) . ' — ' . ($certInfo['cert_exists'] ? 'OK' : 'NÃO ENCONTRADO') . '<br>'
                    . 'Chave: ' . htmlspecialchars($certInfo['key_path']) . ' — ' . ($certInfo['key_exists'] ? 'OK' : 'NÃO ENCONTRADO') . '</div>';
            } else {
                $oauth = bancointerpro_oauth($s);
                $token = $oauth->getToken(INTER_SCOPE_FULL);
                if (!isset($token['access_token'])) {
                    $msgs[] = '<div class="alert alert-danger"><b>Falha ao obter token OAuth:</b> '
                        . htmlspecialchars($token['error'] ?? 'erro desconhecido') . '</div>';
                } else {
                    // Teste REAL de API (não só o token): consulta a coleção de cobranças.
                    $hoje = date('Y-m-d');
                    $ini  = date('Y-m-d', strtotime('-30 days'));
                    $r = $oauth->makeRequest(
                        '/cobranca/v3/cobrancas?dataInicial=' . $ini . '&dataFinal=' . $hoje
                            . '&paginaAtual=0&itensPorPagina=1&tipoData=VENCIMENTO',
                        'GET', [], INTER_SCOPE_READ, $s['contaCorrente'] ?? null
                    );
                    $amb = (($s['sandbox'] ?? '') === 'Sandbox' ? 'Sandbox' : 'Produção');
                    if ($r['success']) {
                        $msgs[] = '<div class="alert alert-success"><b>Conexão OK!</b> Token + API validados com sucesso ('
                            . $amb . '). O gateway está pronto para emitir boletos.</div>';
                    } else {
                        $dica = ($r['http_code'] == 401)
                            ? ' <b>Dica:</b> 401 costuma ser Conta Corrente ausente/incorreta. Preencha o campo "Conta Corrente" com o número da sua conta Inter (somente dígitos, sem o dígito verificador) e teste de novo.'
                            : '';
                        $msgs[] = '<div class="alert alert-danger"><b>Token OK, mas a API recusou (HTTP '
                            . (int) $r['http_code'] . '):</b> ' . htmlspecialchars($r['error'] ?? '') . $dica . '</div>';
                    }
                }
            }
        }
    }

    if (!empty($s['registrarWebhook']) && $s['registrarWebhook'] == 'on') {
        bancointerpro_config_reset_flag('registrarWebhook');
        $r = bancointerpro_registrar_webhook($s);
        if ($r['success']) {
            $msgs[] = '<div class="alert alert-success"><b>Webhook registrado!</b> URL: <code>' . htmlspecialchars($r['url']) . '</code></div>';
        } else {
            $msgs[] = '<div class="alert alert-danger"><b>Falha ao registrar webhook:</b> ' . htmlspecialchars($r['error'])
                . '<br>URL: <code>' . htmlspecialchars($r['url']) . '</code></div>';
        }
    }

    return implode('', $msgs);
}

/** Reseta um flag yesno na tabela do gateway para não reexecutar a cada load. */
function bancointerpro_config_reset_flag($setting)
{
    try {
        Capsule::table('tblpaymentgateways')
            ->where('gateway', 'bancointerpro')
            ->where('setting', $setting)
            ->update(['value' => '']);
    } catch (\Throwable $e) {
        // ignora
    }
}

/**
 * Ativação do módulo: cria a tabela de cobranças.
 */
function bancointerpro_activate()
{
    try {
        bancointerpro_ensure_table();
        return ['status' => 'success', 'description' => 'Banco Inter ativado. Configure as credenciais e teste a conexão.'];
    } catch (\Throwable $e) {
        return ['status' => 'error', 'description' => 'Erro ao ativar: ' . $e->getMessage()];
    }
}

/**
 * Desativação do módulo (mantém os dados das cobranças).
 */
function bancointerpro_deactivate()
{
    return ['status' => 'success', 'description' => 'Banco Inter desativado. Os dados das cobranças foram mantidos.'];
}

/**
 * Saída na tela de pagamento da fatura: gera a cobrança (se necessário) e
 * exibe boleto (linha digitável), PIX copia-e-cola e botão de download do PDF.
 */
function bancointerpro_link($params)
{
    $invoiceid = (int) $params['invoiceid'];

    $cob = bancointerpro_get_cobranca($invoiceid);
    if (!$cob || empty($cob->codigo_solicitacao)) {
        $r = bancointerpro_gerar_cobranca($invoiceid, $params);
        if (!$r['success']) {
            return '<div class="alert alert-warning" style="margin-top:10px">'
                . 'Não foi possível gerar o boleto do Banco Inter no momento: '
                . htmlspecialchars($r['error']) . '</div>';
        }
        $cob = $r['cobranca'];
    }

    // Ainda processando no Inter (sem linha digitável/PIX)? Reconsulta para atualizar.
    if (!empty($cob->codigo_solicitacao)
        && empty($cob->linha_digitavel)
        && !in_array($cob->status, ['RECEBIDO', 'PAGO', 'MARCADO_RECEBIDO', 'CANCELADO', 'EXPIRADO'])) {
        bancointerpro_atualizar_dados_cobranca($invoiceid, $cob->codigo_solicitacao);
        $cob = bancointerpro_get_cobranca($invoiceid);
    }

    // Cobrança já paga
    if (in_array($cob->status, ['RECEBIDO', 'PAGO', 'MARCADO_RECEBIDO'])) {
        return '<div class="alert alert-success" style="margin-top:10px">Pagamento confirmado. Obrigado!</div>';
    }
    if ($cob->status === 'CANCELADO') {
        return '<div class="alert alert-danger" style="margin-top:10px">Esta cobrança foi cancelada.</div>';
    }

    // Boleto ainda sendo emitido (assíncrono): mostra aviso e recarrega.
    if (empty($cob->codigo_solicitacao)) {
        return '<div class="alert alert-info" style="margin-top:10px">'
            . 'Estamos gerando seu boleto do Banco Inter... aguarde alguns instantes.'
            . '<script>setTimeout(function(){location.reload();},8000);</script></div>';
    }

    // Boleto pronto: na área do cliente o hook ClientAreaPageViewInvoice já
    // redireciona direto para o PDF, e no e-mail o boleto vai em ANEXO — por
    // isso NÃO renderizamos nenhuma caixa aqui. Deixamos só um redirect/fallback
    // discreto para o caso do redirect de servidor não ocorrer.
    $pdfUrl = bancointerpro_boleto_url($cob); // URL amigável por token
    if ($pdfUrl === '') {
        return '';
    }
    $pdfUrlJson = json_encode($pdfUrl, JSON_UNESCAPED_SLASHES);

    return '<script>window.location.replace(' . $pdfUrlJson . ');</script>';
}
