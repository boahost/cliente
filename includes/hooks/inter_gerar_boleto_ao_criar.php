<?php
/**
 * Hook para gerar boleto Inter IMEDIATAMENTE ao criar/publicar fatura
 * Isso garante que o boleto esteja disponível ANTES do e-mail ser enviado
 */

use WHMCS\Database\Capsule;

if (!defined("WHMCS")) {
    die("This file cannot be accessed directly");
}

/**
 * Hook AdminInvoicesControlsOutput - Mostra debug de erros na página da fatura
 */
add_hook('AdminInvoicesControlsOutput', 1, function($vars) {
    $invoiceId = $vars['invoiceid'] ?? null;
    
    if (!$invoiceId) {
        return '';
    }
    
    // Verificar se há erro de geração de boleto
    if (isset($_SESSION['inter_boleto_error_' . $invoiceId])) {
        $errorMsg = $_SESSION['inter_boleto_error_' . $invoiceId];
        unset($_SESSION['inter_boleto_error_' . $invoiceId]);
        
        return '<div class="alert alert-danger" role="alert" style="margin: 20px 0;">
            <strong>⚠️ Erro ao Gerar Boleto Inter:</strong><br>
            ' . htmlspecialchars($errorMsg) . '<br>
            <a href="systemactivitylog.php" target="_blank">Ver Logs de Atividade</a>
        </div>';
    }
    
    // Buscar nos logs recentes se houve erro
    try {
        $stmt = Capsule::table('tblactivitylog')
            ->where('description', 'LIKE', "%DEBUG ADMIN%Fatura #{$invoiceId}%")
            ->where('date', '>', date('Y-m-d H:i:s', strtotime('-5 minutes')))
            ->orderBy('date', 'desc')
            ->first();
        
        if ($stmt) {
            // Extrair informações do log
            if (preg_match('/🔴 DEBUG ADMIN: (.+)/', $stmt->description, $matches)) {
                $debugInfo = str_replace(' | ', '<br>', $matches[1]);
                
                return '<div class="alert alert-danger" role="alert" style="margin: 20px 0;">
                    <strong>⚠️ Debug - Último erro ao gerar Boleto Inter:</strong><br>
                    <pre style="background: #fff; padding: 10px; margin-top: 10px; font-size: 12px; white-space: pre-wrap;">' . htmlspecialchars($debugInfo) . '</pre>
                    <a href="systemactivitylog.php" target="_blank" class="btn btn-sm btn-default" style="margin-top: 10px;">Ver Todos os Logs</a>
                </div>';
            }
        }
    } catch (Exception $e) {
        // Ignorar erros
    }
    
    return '';
});

/**
 * Hook InvoiceCreationPreEmail - Gera o boleto ANTES do e-mail ser enviado
 * Este hook executa quando a fatura está sendo criada/publicada ANTES do e-mail
 * É o hook ideal para gerar o boleto antes do e-mail ser enviado
 */
add_hook('InvoiceCreationPreEmail', 1, function($vars) {
    $invoiceId = $vars['invoiceid'] ?? null;
    
    if (!$invoiceId) {
        return;
    }
    
    try {
        // Buscar fatura
        $invoice = Capsule::table('tblinvoices')->where('id', $invoiceId)->first();
        
        if (!$invoice) {
            return;
        }
        
        // Verificar se é Inter - buscar do cliente se não estiver na fatura
        $paymentMethod = $invoice->paymentmethod;
        if (empty($paymentMethod)) {
            $client = Capsule::table('tblclients')->where('id', $invoice->userid)->first();
            if ($client) {
                $paymentMethod = $client->paymentmethod;
            }
        }
        
        if (empty($paymentMethod) || strtolower($paymentMethod) !== 'inter') {
            return;
        }
        
        // Verificar se já existe cobrança
        $cobrancaExistente = Capsule::table('mod_inter_cobrancas')
            ->where('invoiceid', $invoiceId)
            ->first();
        
        if ($cobrancaExistente && !empty($cobrancaExistente->linha_digitavel)) {
            logActivity("ℹ️ Hook Inter InvoiceCreationPreEmail: Fatura #{$invoiceId} - Cobrança já existe");
            return; // Já foi gerada
        }
        
        logActivity("🔄 Hook Inter InvoiceCreationPreEmail: Gerando boleto ANTES do e-mail - Fatura #{$invoiceId}");
        
        // Chamar função de geração
        $resultado = inter_gerar_boleto_para_fatura($invoiceId, $invoice);
        
        if ($resultado) {
            logActivity("✅ Hook Inter InvoiceCreationPreEmail: Boleto gerado com sucesso - Fatura #{$invoiceId}");
        } else {
            logActivity("⚠️ Hook Inter InvoiceCreationPreEmail: Não foi possível gerar boleto - Fatura #{$invoiceId}");
            
            // Criar mensagem de erro visível no admin
            if (isset($_SESSION)) {
                $_SESSION['inter_boleto_error_' . $invoiceId] = "ERRO: Não foi possível gerar o boleto Inter. Verifique os logs de atividade para mais detalhes.";
            }
        }
        
    } catch (Exception $e) {
        logActivity("❌ Hook Inter InvoiceCreationPreEmail: Exception - " . $e->getMessage());
    }
});

/**
 * Hook InvoiceCreated - Gera o boleto quando a fatura é criada (fallback)
 * Este hook executa DEPOIS do e-mail ser enviado, mas serve como fallback
 */
add_hook('InvoiceCreated', 1, function($vars) {
    $invoiceId = $vars['invoiceid'] ?? null;
    
    if (!$invoiceId) {
        return;
    }
    
    try {
        // Buscar fatura
        $invoice = Capsule::table('tblinvoices')->where('id', $invoiceId)->first();
        
        if (!$invoice) {
            return;
        }
        
        // Verificar se é Inter - buscar do cliente se não estiver na fatura
        $paymentMethod = $invoice->paymentmethod;
        if (empty($paymentMethod)) {
            $client = Capsule::table('tblclients')->where('id', $invoice->userid)->first();
            if ($client) {
                $paymentMethod = $client->paymentmethod;
            }
        }
        
        if (empty($paymentMethod) || strtolower($paymentMethod) !== 'inter') {
            return;
        }
        
        // Verificar se já existe cobrança
        $cobrancaExistente = Capsule::table('mod_inter_cobrancas')
            ->where('invoiceid', $invoiceId)
            ->first();
        
        if ($cobrancaExistente && !empty($cobrancaExistente->linha_digitavel)) {
            logActivity("ℹ️ Hook Inter InvoiceCreated: Fatura #{$invoiceId} - Cobrança já existe");
            return; // Já foi gerada
        }
        
        logActivity("🔄 Hook Inter InvoiceCreated: Gerando boleto (fallback) - Fatura #{$invoiceId}");
        
        // Chamar função de geração
        inter_gerar_boleto_para_fatura($invoiceId, $invoice);
        
    } catch (Exception $e) {
        logActivity("❌ Hook Inter InvoiceCreated: Exception - " . $e->getMessage());
    }
});

/**
 * Hook EmailPreSend - Gera o boleto ANTES de enviar o e-mail
 * Prioridade -1 para executar ANTES dos outros hooks de email
 * Este hook é disparado quando o e-mail é enviado (incluindo "Publicar e Enviar Email")
 */
add_hook('EmailPreSend', -1, function($vars) {
    // Processar apenas emails de fatura criada
    if (!isset($vars['messagename']) || $vars['messagename'] !== 'Invoice Created') {
        return $vars;
    }
    
    $invoiceId = $vars['relid'] ?? null;
    if (!$invoiceId) {
        return $vars;
    }
    
    try {
        // Buscar fatura
        $invoice = Capsule::table('tblinvoices')->where('id', $invoiceId)->first();
        
        if (!$invoice) {
            logActivity("⚠️ Hook Inter EmailPreSend: Fatura #{$invoiceId} não encontrada");
            return $vars;
        }
        
        // Log para debug
        logActivity("🔍 Hook Inter EmailPreSend: Fatura #{$invoiceId} - PaymentMethod: " . ($invoice->paymentmethod ?? 'NULL') . " - Status: " . ($invoice->status ?? 'NULL'));
        
        // Verificar se é Inter - se paymentmethod não estiver na fatura, buscar do cliente
        $paymentMethod = $invoice->paymentmethod;
        if (empty($paymentMethod)) {
            $client = Capsule::table('tblclients')->where('id', $invoice->userid)->first();
            if ($client) {
                $paymentMethod = $client->paymentmethod;
                logActivity("🔍 Hook Inter EmailPreSend: PaymentMethod não estava na fatura, buscado do cliente: " . ($paymentMethod ?? 'NULL'));
            }
        }
        
        if (empty($paymentMethod) || strtolower($paymentMethod) !== 'inter') {
            logActivity("⚠️ Hook Inter EmailPreSend: Fatura #{$invoiceId} - Não é Inter (paymentmethod: " . ($paymentMethod ?? 'NULL') . ")");
            return $vars;
        }
        
        // Verificar se já existe cobrança
        $cobrancaExistente = Capsule::table('mod_inter_cobrancas')
            ->where('invoiceid', $invoiceId)
            ->first();
        
        if ($cobrancaExistente && !empty($cobrancaExistente->linha_digitavel)) {
            logActivity("ℹ️ Hook Inter EmailPreSend: Fatura #{$invoiceId} - Cobrança já existe");
            return $vars; // Já foi gerada
        }
        
        // Se não existe ou não tem linha digitável, gerar agora
        logActivity("🔄 Hook Inter EmailPreSend: Gerando boleto ANTES de enviar e-mail - Fatura #{$invoiceId}");
        $resultado = inter_gerar_boleto_para_fatura($invoiceId, $invoice);
        
        if ($resultado) {
            logActivity("✅ Hook Inter EmailPreSend: Boleto gerado com sucesso - Fatura #{$invoiceId}");
            // Aguardar um pouco para garantir que salvou no banco
            usleep(500000); // 0.5 segundos
        } else {
            logActivity("⚠️ Hook Inter EmailPreSend: Não foi possível gerar boleto - Fatura #{$invoiceId}");
        }
        
        return $vars;
        
    } catch (Exception $e) {
        logActivity("❌ Hook Inter Gerar: Exception - " . $e->getMessage());
        return $vars;
    }
});

/**
 * Função principal para gerar boleto para uma fatura
 */
function inter_gerar_boleto_para_fatura($invoiceId, $invoice = null) {
    try {
        // Buscar fatura se não foi passada
        if (!$invoice) {
            $invoice = Capsule::table('tblinvoices')->where('id', $invoiceId)->first();
        }
        
        if (!$invoice) {
            logActivity("❌ Inter Gerar Boleto: Fatura #{$invoiceId} não encontrada");
            return false;
        }
        
        // Verificar se é Inter - se paymentmethod não estiver na fatura, buscar do cliente
        $paymentMethod = $invoice->paymentmethod;
        if (empty($paymentMethod)) {
            $client = Capsule::table('tblclients')->where('id', $invoice->userid)->first();
            if ($client) {
                $paymentMethod = $client->paymentmethod;
                logActivity("🔍 Inter Gerar Boleto: PaymentMethod não estava na fatura, buscado do cliente: " . ($paymentMethod ?? 'NULL'));
            }
        }
        
        if (empty($paymentMethod) || strtolower($paymentMethod) !== 'inter') {
            logActivity("⚠️ Inter Gerar Boleto: Fatura #{$invoiceId} - Não é Inter (paymentmethod: " . ($paymentMethod ?? 'NULL') . ")");
            return false;
        }
        
        // Verificar se já existe cobrança
        $cobrancaExistente = Capsule::table('mod_inter_cobrancas')
            ->where('invoiceid', $invoiceId)
            ->first();
        
        if ($cobrancaExistente) {
            logActivity("ℹ️ Inter Gerar Boleto: Fatura #{$invoiceId} - Cobrança já existe");
            return true;
        }
        
        // Buscar configurações do gateway
        $gatewaySettings = Capsule::table('tblpaymentgateways')
            ->where('gateway', 'inter')
            ->get();
        
        if ($gatewaySettings->isEmpty()) {
            logActivity("❌ Inter Gerar Boleto: Gateway Inter não encontrado");
            return false;
        }
        
        // Montar array de parâmetros
        $gatewayParams = ['type' => 'inter'];
        foreach ($gatewaySettings as $setting) {
            $gatewayParams[$setting->setting] = $setting->value;
        }
        
        // Buscar cliente
        $client = Capsule::table('tblclients')->where('id', $invoice->userid)->first();
        if (!$client) {
            logActivity("❌ Inter Gerar Boleto: Cliente não encontrado");
            return false;
        }
        
        // Montar array de parâmetros completo
        $params = $gatewayParams;
        $params['invoiceid'] = $invoiceId;
        $params['amount'] = $invoice->total;
        $params['duedate'] = $invoice->duedate;
        $params['clientdetails'] = [
            'id' => $client->id,
            'firstname' => $client->firstname,
            'lastname' => $client->lastname,
            'email' => $client->email,
            'address1' => $client->address1,
            'address2' => $client->address2,
            'city' => $client->city,
            'state' => $client->state,
            'postcode' => $client->postcode,
            'country' => $client->country,
            'phonenumber' => $client->phonenumber,
        ];
        
        // Buscar campos customizados (CPF/CNPJ)
        $customFields = Capsule::table('tblcustomfieldsvalues')
            ->join('tblcustomfields', 'tblcustomfieldsvalues.fieldid', '=', 'tblcustomfields.id')
            ->where('tblcustomfieldsvalues.relid', $client->id)
            ->select('tblcustomfields.fieldname', 'tblcustomfieldsvalues.value')
            ->get();
        
        foreach ($customFields as $field) {
            if (stripos($field->fieldname, 'cpf') !== false || stripos($field->fieldname, 'cnpj') !== false) {
                $params['clientdetails']['customfields'][] = [
                    'name' => $field->fieldname,
                    'value' => $field->value
                ];
            }
        }
        
        // Chamar função de geração do boleto
        $resultado = inter_gerar_cobranca_silencioso($params);
        
        if ($resultado['success']) {
            logActivity("✅ Inter Gerar Boleto: Boleto gerado com sucesso - Fatura #{$invoiceId}");
            return true;
        } else {
            logActivity("❌ Inter Gerar Boleto: Erro - {$resultado['error']}");
            return false;
        }
        
    } catch (Exception $e) {
        logActivity("❌ Inter Gerar Boleto: Exception - " . $e->getMessage());
        return false;
    }
}

/**
 * Função auxiliar para gerar cobrança sem retornar HTML
 */
function inter_gerar_cobranca_silencioso($params) {
    // MUDAR PARA O DIRETÓRIO CORRETO LOGO NO INÍCIO
    $oldDir = getcwd();
    chdir(ROOTDIR);
    
    try {
        logActivity("🔧 Função Gerar: Iniciando geração silenciosa...");
        logActivity("🔧 Função Gerar: Diretório: " . getcwd());
        
        require_once ROOTDIR . '/modules/gateways/inter/lib/InterOAuth.php';
        
        // Carregar credenciais - primeiro dos parâmetros, depois do configuration.php
        $inter_cliente_id = $params['inter_cliente_id'] ?? '';
        $inter_secret = $params['inter_secret'] ?? '';
        $inter_sandbox = isset($params['inter_sandbox']) ? ($params['inter_sandbox'] === 'Sandbox') : false;
        
        // Se não estiver nos parâmetros, tentar do configuration.php
        if (empty($inter_cliente_id) || empty($inter_secret)) {
            require ROOTDIR . '/configuration.php';
            
            // Tentar dos GLOBALS também
            if (empty($inter_cliente_id) && isset($GLOBALS['inter_cliente_id'])) {
                $inter_cliente_id = $GLOBALS['inter_cliente_id'];
            }
            if (empty($inter_secret) && isset($GLOBALS['inter_secret'])) {
                $inter_secret = $GLOBALS['inter_secret'];
            }
            if (!isset($inter_sandbox) && isset($GLOBALS['inter_sandbox'])) {
                $inter_sandbox = (bool)$GLOBALS['inter_sandbox'];
            }
        }
        
        if (empty($inter_cliente_id) || empty($inter_secret)) {
            logActivity("❌ Função Gerar: Credenciais do Inter não encontradas (cliente_id: " . (!empty($inter_cliente_id) ? 'OK' : 'VAZIO') . ", secret: " . (!empty($inter_secret) ? 'OK' : 'VAZIO') . ")");
            chdir($oldDir);
            return ['success' => false, 'error' => 'Token OAuth não obtido'];
        }
        
        logActivity("🔧 Função Gerar: Credenciais carregadas (Sandbox: " . ($inter_sandbox ? 'Sim' : 'Não') . ")");
        
        $invoiceid = $params['invoiceid'];
        $amount = $params['amount'];
        $duedate = $params['duedate'];
        
        // Verificar se já existe
        $existe = Capsule::table('mod_inter_cobrancas')
            ->where('invoiceid', $invoiceid)
            ->first();
        
        if ($existe) {
            logActivity("ℹ️ Função Gerar: Cobrança já existe para fatura #{$invoiceid}");
            chdir($oldDir); // Voltar antes de retornar
            return ['success' => true, 'codigo' => $existe->codigo_solicitacao, 'existente' => true];
        }
        
        logActivity("🔧 Função Gerar: Montando payload...");
        
        // Data de vencimento
        $dataVencimento = date('Y-m-d', strtotime($duedate));
        
        // CPF/CNPJ do pagador
        $cpfCnpj = '';
        if (isset($params['clientdetails']['customfields'])) {
            logActivity("🔧 Função Gerar: Buscando CPF/CNPJ nos custom fields...");
            foreach ($params['clientdetails']['customfields'] as $field) {
                if (stripos($field['name'], 'cpf') !== false || stripos($field['name'], 'cnpj') !== false) {
                    $cpfCnpj = preg_replace('/[^0-9]/', '', $field['value']);
                    logActivity("✅ Função Gerar: CPF/CNPJ encontrado: " . substr($cpfCnpj, 0, 3) . "***");
                    break;
                }
            }
        }
        
        if (empty($cpfCnpj)) {
            logActivity("❌ Função Gerar: CPF/CNPJ não encontrado");
            chdir($oldDir);
            return ['success' => false, 'error' => 'CPF/CNPJ não encontrado'];
        }
        
        $tipoPessoa = (strlen($cpfCnpj) == 11) ? 'FISICA' : 'JURIDICA';
        
        // Nome do pagador
        $nomePagador = trim($params['clientdetails']['firstname'] . ' ' . $params['clientdetails']['lastname']);
        $nomePagador = substr($nomePagador, 0, 100);
        
        // Telefone - remover código do país (55) se presente
        $telefone = preg_replace('/[^0-9]/', '', $params['clientdetails']['phonenumber']);
        
        // Se começa com 55 e tem mais de 11 dígitos, remover o 55
        if (strlen($telefone) > 11 && substr($telefone, 0, 2) == '55') {
            $telefone = substr($telefone, 2);
        }
        
        $ddd = substr($telefone, 0, 2);
        $telefone = substr($telefone, 2);
        
        // Garantir que DDD e telefone não estejam vazios
        if (empty($ddd) || empty($telefone)) {
            $ddd = '11';  // DDD padrão São Paulo
            $telefone = '999999999';  // Telefone fictício
        }
        
        // CEP
        $cep = preg_replace('/[^0-9]/', '', $params['clientdetails']['postcode']);
        
        // Número do endereço
        $numero = '0';
        if (preg_match('/(\d+)/', $params['clientdetails']['address1'], $matches)) {
            $numero = $matches[1];
        }
        
        // Payload
        $payload = [
            'seuNumero' => str_pad($invoiceid, 15, '0', STR_PAD_LEFT),
            'valorNominal' => (float)$amount,
            'dataVencimento' => $dataVencimento,
            'numDiasAgenda' => 60,
            'pagador' => [
                'cpfCnpj' => $cpfCnpj,
                'tipoPessoa' => $tipoPessoa,
                'nome' => $nomePagador,
                'email' => $params['clientdetails']['email'] ?? '',
                'telefone' => $telefone,
                'ddd' => $ddd,
                'endereco' => $params['clientdetails']['address1'] ?? 'Endereço não informado',
                'numero' => $numero,
                'complemento' => $params['clientdetails']['address2'] ?? '',
                'bairro' => $params['clientdetails']['address2'] ?? 'Centro',
                'cidade' => $params['clientdetails']['city'] ?? 'Cidade',
                'uf' => strtoupper(substr($params['clientdetails']['state'] ?? 'MG', 0, 2)),
                'cep' => $cep
            ],
            'formasRecebimento' => ['BOLETO', 'PIX']
        ];
        
        // Multa e juros
        if (!empty($params['inter_multa_percentual'])) {
            $payload['multa'] = [
                'codigo' => 'PERCENTUAL',
                'taxa' => (float)$params['inter_multa_percentual']
            ];
        }
        
        if (!empty($params['inter_juros_percentual'])) {
            $payload['mora'] = [
                'codigo' => 'TAXAMENSAL',
                'taxa' => (float)$params['inter_juros_percentual']
            ];
        }
        
        // Criar OAuth - usar caminho absoluto dos certificados
        logActivity("🔧 Função Gerar: Criando OAuth...");
        $cert_file = ROOTDIR . "/Inter API_Certificado.crt";
        $key_file = ROOTDIR . "/Inter API_Chave.key";
        
        logActivity("🔧 Função Gerar: Certificados - CRT: " . (file_exists($cert_file) ? 'OK' : 'NÃO EXISTE') . " | KEY: " . (file_exists($key_file) ? 'OK' : 'NÃO EXISTE'));
        logActivity("🔧 Função Gerar: Diretório atual: " . getcwd());
        
        // InterOAuth($clientId, $clientSecret, $sandbox, $certificadoPath, $chavePath)
        $oauth = new InterOAuth(
            $inter_cliente_id,
            $inter_secret,
            $inter_sandbox,
            $cert_file,
            $key_file
        );
        
        $contaCorrente = $params['inter_conta_corrente'] ?? null;
        
        // Validar conta corrente - deve ser apenas números
        if ($contaCorrente) {
            // Remover tudo que não for número
            $contaCorrente = preg_replace('/[^0-9]/', '', $contaCorrente);
            
            // Se ficou vazio ou muito longo (hash), não usar
            if (empty($contaCorrente) || strlen($contaCorrente) > 20) {
                logActivity("⚠️ Função Gerar: Conta corrente inválida (hash/token), enviando sem conta corrente");
                $contaCorrente = null;
            }
        }
        
        $scope = 'boleto-cobranca.write';
        
        // Criar cobrança
        logActivity("🔧 Função Gerar: Enviando requisição para API Inter...");
        logActivity("📤 DEBUG PAYLOAD: " . json_encode($payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
        
        $response = $oauth->makeRequest('/cobranca/v3/cobrancas', 'POST', $payload, $scope, $contaCorrente);
        
        logActivity("📥 DEBUG RESPONSE: " . json_encode($response, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
        
        if (!$response['success']) {
            $errorMsg = $response['error'] ?? 'Erro desconhecido';
            $errorDetails = isset($response['data']) ? json_encode($response['data'], JSON_UNESCAPED_UNICODE) : '';
            
            logActivity("❌ Função Gerar: Erro na API - " . $errorMsg);
            logActivity("❌ DEBUG ERRO DETALHADO: " . $errorDetails);
            
            // Criar alerta visual no admin
            $debugInfo = "ERRO AO GERAR BOLETO INTER - Fatura #{$invoiceid}\n";
            $debugInfo .= "Erro: {$errorMsg}\n";
            $debugInfo .= "Detalhes: {$errorDetails}\n";
            $debugInfo .= "DDD: {$ddd} | Telefone: {$telefone}\n";
            $debugInfo .= "CPF/CNPJ: {$cpfCnpj} | CEP: {$cep}";
            
            logActivity("🔴 DEBUG ADMIN: " . str_replace("\n", " | ", $debugInfo));
            
            chdir($oldDir);
            return ['success' => false, 'error' => $errorMsg, 'debug' => $debugInfo];
        }
        
        logActivity("✅ Função Gerar: Cobrança criada na API Inter");
        
        $cobranca = $response['data'];
        $codigoSolicitacao = $cobranca['codigoSolicitacao'] ?? null;
        
        if (!$codigoSolicitacao) {
            logActivity("❌ Função Gerar: Código de solicitação não retornado");
            chdir($oldDir);
            return ['success' => false, 'error' => 'Código de solicitação não retornado'];
        }
        
        // AGUARDAR PROCESSAMENTO DA API (5 segundos)
        logActivity("⏳ Função Gerar: Aguardando 5 segundos para API processar a cobrança...");
        sleep(5);
        
        // CRIAR NOVO OBJETO OAUTH COM ESCOPO DE LEITURA
        // (Não podemos reutilizar o token anterior que era de escopo 'write')
        logActivity("🔧 Função Gerar: Criando novo OAuth com escopo de leitura...");
        $oauthRead = new InterOAuth(
            $inter_cliente_id,
            $inter_secret,
            $inter_sandbox,
            $cert_file,
            $key_file
        );
        
        // BUSCAR DADOS COMPLETOS DO BOLETO
        logActivity("🔧 Função Gerar: Buscando dados completos do boleto...");
        $detalhesResponse = $oauthRead->makeRequest(
            "/cobranca/v3/cobrancas/{$codigoSolicitacao}",
            'GET',
            null,
            'boleto-cobranca.read pix.read',
            $contaCorrente
        );
        
        logActivity("📥 DEBUG DETALHES: HTTP " . ($detalhesResponse['http_code'] ?? 'N/A'));
        
        $linhaDigitavel = '';
        $nossoNumero = '';
        $pixCopiaECola = '';
        
        if ($detalhesResponse['success'] && !empty($detalhesResponse['data'])) {
            $dados = $detalhesResponse['data'];
            
            // Extrair dados da estrutura da API Inter v3
            $linhaDigitavel = $dados['boleto']['linhaDigitavel'] ?? '';
            $nossoNumero = $dados['boleto']['nossoNumero'] ?? '';
            $pixCopiaECola = $dados['pix']['pixCopiaECola'] ?? '';
            
            logActivity("✅ Função Gerar: Linha digitável: " . (!empty($linhaDigitavel) ? substr($linhaDigitavel, 0, 30) . "..." : 'NÃO OBTIDA'));
            logActivity("✅ Função Gerar: Nosso número: " . (!empty($nossoNumero) ? $nossoNumero : 'NÃO OBTIDO'));
            logActivity("✅ Função Gerar: PIX: " . (!empty($pixCopiaECola) ? 'SIM (' . strlen($pixCopiaECola) . ' chars)' : 'NÃO OBTIDO'));
        } else {
            $errorMsg = $detalhesResponse['error'] ?? 'Erro desconhecido';
            logActivity("⚠️ Função Gerar: Erro ao buscar detalhes - HTTP " . ($detalhesResponse['http_code'] ?? 'N/A') . " - " . $errorMsg);
            logActivity("📥 Resposta completa: " . json_encode($detalhesResponse, JSON_UNESCAPED_UNICODE));
        }
        
        // BUSCAR PDF DO BOLETO
        logActivity("🔧 Função Gerar: Buscando PDF do boleto...");
        $pdfResponse = $oauthRead->makeRequest(
            "/cobranca/v3/cobrancas/{$codigoSolicitacao}/pdf",
            'GET',
            null,
            'boleto-cobranca.read pix.read',
            $contaCorrente
        );
        
        $pdfBase64 = null;
        if ($pdfResponse['success'] && !empty($pdfResponse['data']['pdf'])) {
            $pdfBase64 = $pdfResponse['data']['pdf'];
            logActivity("✅ Função Gerar: PDF obtido (" . strlen($pdfBase64) . " chars)");
        } else {
            logActivity("⚠️ Função Gerar: Erro ao buscar PDF - HTTP " . ($pdfResponse['http_code'] ?? 'N/A') . " - " . ($pdfResponse['error'] ?? 'Desconhecido'));
        }
        
        // Salvar no banco
        logActivity("🔧 Função Gerar: Salvando no banco de dados...");
        Capsule::table('mod_inter_cobrancas')->insert([
            'invoiceid' => $invoiceid,
            'codigo_solicitacao' => $codigoSolicitacao,
            'nosso_numero' => $nossoNumero,
            'linha_digitavel' => $linhaDigitavel,
            'qr_code' => $pixCopiaECola,
            'pdf_base64' => $pdfBase64,
            'status' => 'EMITIDO',
            'valor' => $amount,
            'data_vencimento' => $dataVencimento,
            'created_at' => date('Y-m-d H:i:s'),
            'updated_at' => date('Y-m-d H:i:s')
        ]);
        
        logActivity("✅ Função Gerar: Dados salvos no banco com sucesso!");
        
        // Voltar ao diretório original
        chdir($oldDir);
        
        return ['success' => true, 'codigo' => $codigoSolicitacao];
        
    } catch (Exception $e) {
        logActivity("❌ Função Gerar: Exception - " . $e->getMessage());
        chdir($oldDir);
        return ['success' => false, 'error' => $e->getMessage()];
    }
}

