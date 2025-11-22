<?php
/**
 * Banco Inter Payment Gateway Module
 * 
 * Módulo de pagamento integrado com o Banco Inter
 * Suporta: Boleto, PIX e Cartão de Crédito
 */

if (!defined("WHMCS")) {
    die("This file cannot be accessed directly");
}

require_once __DIR__ . '/inter/lib/InterOAuth.php';

/**
 * Configuração do módulo
 */
function inter_config() {
    global $inter_cliente_id, $inter_secret, $inter_sandbox, $inter_certificado_path, $inter_chave_path;
    
    // Se a opção de teste estiver marcada, testar OAuth
    if (isset($_POST['inter_test_token']) && $_POST['inter_test_token'] == 'on') {
        $testResult = inter_test_oauth([
            'inter_sandbox' => $_POST['inter_sandbox'] ?? 'Sandbox',
            'inter_cliente_id' => $inter_cliente_id,
            'inter_secret' => $inter_secret,
            'inter_certificado_path' => $inter_certificado_path,
            'inter_chave_path' => $inter_chave_path,
            'inter_scope' => $_POST['inter_scope'] ?? 'boleto-cobranca.write boleto-cobranca.read pix.read'
        ]);
        
        if ($testResult['success']) {
            $testMessage = '<div class="alert alert-success"><strong>Sucesso!</strong> ' . $testResult['message'] . 
                          '<br>Token Type: ' . ($testResult['token_type'] ?? 'N/A') . 
                          '<br>Expires In: ' . ($testResult['expires_in'] ?? 'N/A') . ' segundos' .
                          '<br>Scope: ' . ($testResult['scope'] ?? 'N/A') . '</div>';
        } else {
            $testMessage = '<div class="alert alert-danger"><strong>Erro!</strong> ' . $testResult['message'] . '</div>';
        }
    } else {
        $testMessage = '';
    }
    
    $configarray = array(
        "FriendlyName" => array(
            "Type" => "System",
            "Value" => "Banco Inter"
        ),
        "Description" => array(
            "Type" => "System",
            "Value" => "Gateway de pagamento do Banco Inter - Suporta Boleto, PIX e Cartão de Crédito"
        ),
        "inter_sandbox" => array(
            "FriendlyName" => "Ambiente",
            "Type" => "dropdown",
            "Options" => "Produção,Sandbox",
            "Description" => "Selecione o ambiente: Sandbox para testes ou Produção para uso real. <strong>Nota:</strong> Client ID, Secret e Certificados são lidos do configuration.php",
            "Default" => $inter_sandbox ? "Sandbox" : "Produção"
        ),
        "inter_scope" => array(
            "FriendlyName" => "Escopos OAuth",
            "Type" => "text",
            "Size" => "100",
            "Description" => "Escopos necessários separados por espaço (ex: boleto-cobranca.write boleto-cobranca.read pix.read)",
            "Default" => "boleto-cobranca.write boleto-cobranca.read pix.read"
        ),
        "inter_conta_corrente" => array(
            "FriendlyName" => "Conta Corrente",
            "Type" => "text",
            "Size" => "20",
            "Description" => "Número da conta corrente (apenas números, sem zeros à esquerda). Deixe em branco se não aplicável."
        ),
        "inter_multa_percentual" => array(
            "FriendlyName" => "Multa (% ao mês)",
            "Type" => "text",
            "Size" => "5",
            "Description" => "Percentual de multa por atraso (ex: 2 para 2%)",
            "Default" => "2"
        ),
        "inter_juros_percentual" => array(
            "FriendlyName" => "Juros (% ao mês)",
            "Type" => "text",
            "Size" => "5",
            "Description" => "Percentual de juros mensal (ex: 1 para 1%)",
            "Default" => "1"
        ),
        "test_token" => array(
            "FriendlyName" => "Testar Token OAuth",
            "Type" => "yesno",
            "Description" => "Marque esta opção e salve para testar a obtenção do token OAuth"
        ),
        "test_result" => array(
            "FriendlyName" => "Resultado do Teste",
            "Type" => "System",
            "Value" => $testMessage ?? ""
        )
    );
    
    return $configarray;
}

/**
 * Testa a autenticação OAuth
 */
function inter_test_oauth($params) {
    global $inter_cliente_id, $inter_secret, $inter_certificado_path, $inter_chave_path;
    
    $sandbox = ($params['inter_sandbox'] === 'Sandbox');
    $clientId = $inter_cliente_id;
    $clientSecret = $inter_secret;
    $certificadoPath = $inter_certificado_path;
    $chavePath = $inter_chave_path;
    $scope = $params['inter_scope'] ?? "boleto-cobranca.write boleto-cobranca.read pix.read";
    
    try {
        $oauth = new InterOAuth($clientId, $clientSecret, $sandbox, $certificadoPath, $chavePath);
        $token = $oauth->getToken($scope);
        
        if ($token && isset($token['access_token'])) {
            return [
                'success' => true,
                'message' => 'Token OAuth obtido com sucesso!',
                'token_type' => $token['token_type'] ?? 'Bearer',
                'expires_in' => $token['expires_in'] ?? '3600',
                'scope' => $token['scope'] ?? $scope
            ];
        } else {
            return [
                'success' => false,
                'message' => 'Falha ao obter token OAuth. Verifique as credenciais e certificados.'
            ];
        }
    } catch (Exception $e) {
        return [
            'success' => false,
            'message' => 'Erro: ' . $e->getMessage()
        ];
    }
}

/**
 * Função chamada quando o módulo é ativado
 */
function inter_activate($params) {
    // Criar tabela para armazenar tokens (opcional, para cache)
    $query1 = "CREATE TABLE IF NOT EXISTS `mod_inter_tokens` (
        `id` INT(11) NOT NULL AUTO_INCREMENT,
        `token` TEXT NOT NULL,
        `expires_at` DATETIME NOT NULL,
        `created_at` DATETIME NOT NULL,
        PRIMARY KEY (`id`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8;";
    
    // Criar tabela para armazenar cobranças
    $query2 = "CREATE TABLE IF NOT EXISTS `mod_inter_cobrancas` (
        `id` INT(11) NOT NULL AUTO_INCREMENT,
        `invoiceid` INT(11) NOT NULL,
        `codigo_solicitacao` VARCHAR(255) NOT NULL,
        `nosso_numero` VARCHAR(255) DEFAULT NULL,
        `linha_digitavel` TEXT DEFAULT NULL,
        `qr_code` TEXT DEFAULT NULL,
        `qr_code_base64` TEXT DEFAULT NULL,
        `pdf_base64` LONGTEXT DEFAULT NULL,
        `status` VARCHAR(50) DEFAULT 'PENDENTE',
        `valor` DECIMAL(10,2) NOT NULL,
        `data_vencimento` DATE NOT NULL,
        `created_at` DATETIME NOT NULL,
        `updated_at` DATETIME NOT NULL,
        PRIMARY KEY (`id`),
        UNIQUE KEY `invoiceid` (`invoiceid`),
        KEY `codigo_solicitacao` (`codigo_solicitacao`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8;";
    
    try {
        if (function_exists('full_query')) {
            full_query($query1);
            full_query($query2);
        } else {
            // Fallback para query direta
            mysql_query($query1);
            mysql_query($query2);
        }
        return array('status' => 'success', 'description' => 'Módulo Banco Inter ativado com sucesso!');
    } catch (Exception $e) {
        return array('status' => 'error', 'description' => 'Erro ao ativar módulo: ' . $e->getMessage());
    }
}

/**
 * Função chamada quando o módulo é desativado
 */
function inter_deactivate($params) {
    // Opcional: limpar cache de tokens
    try {
        if (function_exists('full_query')) {
            full_query("DELETE FROM `mod_inter_tokens`");
        } else {
            // Fallback para query direta
            mysql_query("DELETE FROM `mod_inter_tokens`");
        }
        return array('status' => 'success', 'description' => 'Módulo Banco Inter desativado.');
    } catch (Exception $e) {
        return array('status' => 'error', 'description' => 'Erro ao desativar módulo: ' . $e->getMessage());
    }
}

/**
 * Busca CPF/CNPJ do cliente nos campos customizados
 */
function inter_get_cpf_cnpj($userid) {
    // Buscar CPF/CNPJ em campos customizados comuns
    $cpfFields = ['CPF', 'CNPJ', 'CPF/CNPJ', 'Documento', 'CPF ou CNPJ'];
    
    if (function_exists('WHMCS\Database\Capsule')) {
        foreach ($cpfFields as $fieldName) {
            $field = WHMCS\Database\Capsule::table('tblcustomfields')
                ->where('fieldname', 'LIKE', '%' . $fieldName . '%')
                ->where('type', 'client')
                ->first();
            
            if ($field) {
                $value = WHMCS\Database\Capsule::table('tblcustomfieldsvalues')
                    ->where('fieldid', $field->id)
                    ->where('relid', $userid)
                    ->value('value');
                
                if ($value) {
                    return preg_replace('/[^0-9]/', '', $value);
                }
            }
        }
    } else {
        // Fallback para mysql_query
        foreach ($cpfFields as $fieldName) {
            $result = mysql_query("SELECT cf.id, cfv.value 
                FROM tblcustomfields cf 
                LEFT JOIN tblcustomfieldsvalues cfv ON cf.id = cfv.fieldid AND cfv.relid = '$userid'
                WHERE cf.fieldname LIKE '%$fieldName%' AND cf.type = 'client' 
                LIMIT 1");
            
            if ($row = mysql_fetch_assoc($result)) {
                if (!empty($row['value'])) {
                    return preg_replace('/[^0-9]/', '', $row['value']);
                }
            }
        }
    }
    
    return null;
}

/**
 * Gera link/formulário de pagamento
 * Cria automaticamente a cobrança no Banco Inter
 */
function inter_link($params) {
    // Carregar configuration.php SEMPRE para garantir que as variáveis estejam disponíveis
    $configPath = dirname(__FILE__) . '/../../configuration.php';
    if (file_exists($configPath)) {
        require $configPath;
    }
    
    // Acessar variáveis globais
    global $inter_cliente_id, $inter_secret, $inter_sandbox, $inter_certificado_path, $inter_chave_path;
    
    // Se ainda não estiverem definidas, tentar via GLOBALS
    if (empty($inter_cliente_id) && isset($GLOBALS['inter_cliente_id'])) {
        $inter_cliente_id = $GLOBALS['inter_cliente_id'];
    }
    if (empty($inter_secret) && isset($GLOBALS['inter_secret'])) {
        $inter_secret = $GLOBALS['inter_secret'];
    }
    if (!isset($inter_sandbox) && isset($GLOBALS['inter_sandbox'])) {
        $inter_sandbox = $GLOBALS['inter_sandbox'];
    }
    if (empty($inter_certificado_path) && isset($GLOBALS['inter_certificado_path'])) {
        $inter_certificado_path = $GLOBALS['inter_certificado_path'];
    }
    if (empty($inter_chave_path) && isset($GLOBALS['inter_chave_path'])) {
        $inter_chave_path = $GLOBALS['inter_chave_path'];
    }
    
    $invoiceid = $params['invoiceid'];
    $amount = $params['amount'];
    
    // Debug: Ver todos os parâmetros disponíveis
    logModuleCall('inter', 'params_debug', ['params_keys' => array_keys($params), 'invoiceid' => $invoiceid], '', '', '');
    
    // A data de vencimento pode vir em diferentes chaves
    $duedate = $params['duedate'] ?? $params['invoiceDueDate'] ?? '';
    
    // Se não vier nos parâmetros, buscar direto do banco
    if (empty($duedate)) {
        $invoice = localAPI('GetInvoice', ['invoiceid' => $invoiceid]);
        if ($invoice['result'] == 'success') {
            $duedate = $invoice['duedate'] ?? '';
            logModuleCall('inter', 'duedate_from_api', ['duedate' => $duedate], '', '', '');
        }
    }
    
    // Verificar se já existe cobrança para esta fatura
    $cobranca = null;
    if (function_exists('WHMCS\Database\Capsule')) {
        $cobranca = WHMCS\Database\Capsule::table('mod_inter_cobrancas')
            ->where('invoiceid', $invoiceid)
            ->first();
    } else {
        $result = mysql_query("SELECT * FROM mod_inter_cobrancas WHERE invoiceid = '$invoiceid' LIMIT 1");
        if ($row = mysql_fetch_assoc($result)) {
            $cobranca = (object)$row;
        }
    }
    
    // Log para debug
    if ($cobranca) {
        logModuleCall('inter', 'cobranca_encontrada', [
            'invoice' => $invoiceid, 
            'codigo' => $cobranca->codigo_solicitacao ?? 'N/A',
            'tem_linha' => !empty($cobranca->linha_digitavel),
            'tem_pdf' => !empty($cobranca->pdf_base64)
        ], 'Cobrança encontrada no banco local', '', '');
    } else {
        logModuleCall('inter', 'cobranca_nao_encontrada', ['invoice' => $invoiceid], 'Cobrança não encontrada, será criada', '', '');
    }
    
    // Se não existe cobrança, criar uma nova
    if (!$cobranca) {
        try {
            // Obter configurações do configuration.php
            // Se inter_sandbox não estiver definido no params, usar do configuration.php
            if (isset($params['inter_sandbox'])) {
                $sandbox = ($params['inter_sandbox'] === 'Sandbox') ? true : false;
            } else {
                $sandbox = isset($inter_sandbox) ? $inter_sandbox : false;
            }
            
            // Usar variáveis globais diretamente (como no arquivo de teste que funciona)
            $clientId = isset($inter_cliente_id) && !empty($inter_cliente_id) ? $inter_cliente_id : (isset($GLOBALS['inter_cliente_id']) ? $GLOBALS['inter_cliente_id'] : '');
            $clientSecret = isset($inter_secret) && !empty($inter_secret) ? $inter_secret : (isset($GLOBALS['inter_secret']) ? $GLOBALS['inter_secret'] : '');
            $scope = $params['inter_scope'] ?? "boleto-cobranca.write boleto-cobranca.read pix.read";
            
            // Para certificados, usar diretamente do configuration.php (como no teste que funciona)
            // O __DIR__ no configuration.php já foi resolvido quando o arquivo foi carregado
            $certificadoPath = isset($inter_certificado_path) ? $inter_certificado_path : (isset($GLOBALS['inter_certificado_path']) ? $GLOBALS['inter_certificado_path'] : null);
            $chavePath = isset($inter_chave_path) ? $inter_chave_path : (isset($GLOBALS['inter_chave_path']) ? $GLOBALS['inter_chave_path'] : null);
            
            // Se os caminhos do configuration.php não existirem, tentar encontrar
            // Isso pode acontecer se o código rodar dentro do Docker com caminho diferente
            if (empty($certificadoPath) || !file_exists($certificadoPath)) {
                // Extrair apenas o nome do arquivo do caminho original
                $certName = !empty($certificadoPath) ? basename($certificadoPath) : 'Inter API_Certificado.crt';
                
                // Tentar vários caminhos possíveis
                $possiblePaths = [
                    '/var/www/html/' . $certName,  // Caminho dentro do Docker (prioridade)
                    dirname(dirname(dirname(__FILE__))) . '/' . $certName,  // Raiz relativa
                    '/var/www/html/Inter API_Certificado.crt',  // Nome exato com espaço
                    '/var/www/html/Inter_API_Certificado.crt'   // Nome com underline
                ];
                
                foreach ($possiblePaths as $possiblePath) {
                    if (file_exists($possiblePath)) {
                        $certificadoPath = $possiblePath;
                        break;
                    }
                }
            }
            
            if (empty($chavePath) || !file_exists($chavePath)) {
                // Extrair apenas o nome do arquivo do caminho original
                $keyName = !empty($chavePath) ? basename($chavePath) : 'Inter API_Chave.key';
                
                // Tentar vários caminhos possíveis
                $possiblePaths = [
                    '/var/www/html/' . $keyName,  // Caminho dentro do Docker (prioridade)
                    dirname(dirname(dirname(__FILE__))) . '/' . $keyName,  // Raiz relativa
                    '/var/www/html/Inter API_Chave.key',  // Nome exato com espaço
                    '/var/www/html/Inter_API_Chave.key'   // Nome com underline
                ];
                
                foreach ($possiblePaths as $possiblePath) {
                    if (file_exists($possiblePath)) {
                        $chavePath = $possiblePath;
                        break;
                    }
                }
            }
            
            // Garantir que o escopo de escrita está incluído
            if (strpos($scope, 'boleto-cobranca.write') === false) {
                $scope = 'boleto-cobranca.write ' . $scope;
            }
            
            // Se ainda estiver vazio, tentar ler diretamente do arquivo
            // Nota: Não precisa fazer isso para certificados porque o __DIR__ 
            // já é resolvido quando o configuration.php é carregado pelo PHP
            if (empty($clientId) || empty($clientSecret)) {
                $configFile = dirname(__FILE__) . '/../../configuration.php';
                if (file_exists($configFile)) {
                    $configContent = file_get_contents($configFile);
                    
                    // Extrair valores usando regex
                    if (preg_match('/\$inter_cliente_id\s*=\s*["\']([^"\']+)["\']/', $configContent, $matches)) {
                        $clientId = $matches[1];
                    }
                    if (preg_match('/\$inter_secret\s*=\s*["\']([^"\']+)["\']/', $configContent, $matches)) {
                        $clientSecret = $matches[1];
                    }
                    if (preg_match('/\$inter_sandbox\s*=\s*(true|false)/', $configContent, $matches)) {
                        $sandbox = ($matches[1] === 'true');
                    }
                }
            }
            
            // Validar se as credenciais estão configuradas
            if (empty($clientId) || empty($clientSecret)) {
                $errorHtml = '<div class="alert alert-danger" style="padding: 15px; margin: 10px 0; border: 1px solid #f5c6cb; background: #f8d7da; color: #721c24; border-radius: 5px;">';
                $errorHtml .= '<strong>Erro: Credenciais não configuradas</strong><br>';
                $errorHtml .= 'Client ID ou Client Secret não encontrados no configuration.php<br>';
                $errorHtml .= '<br><strong>Debug:</strong><br>';
                $errorHtml .= '- $inter_cliente_id (global): ' . (isset($inter_cliente_id) && !empty($inter_cliente_id) ? '✓ Configurado (' . substr($inter_cliente_id, 0, 10) . '...)' : '✗ NÃO CONFIGURADO') . '<br>';
                $errorHtml .= '- $inter_secret (global): ' . (isset($inter_secret) && !empty($inter_secret) ? '✓ Configurado (' . substr($inter_secret, 0, 10) . '...)' : '✗ NÃO CONFIGURADO') . '<br>';
                $errorHtml .= '- $GLOBALS[inter_cliente_id]: ' . (isset($GLOBALS['inter_cliente_id']) && !empty($GLOBALS['inter_cliente_id']) ? '✓ Configurado' : '✗ NÃO CONFIGURADO') . '<br>';
                $errorHtml .= '- $GLOBALS[inter_secret]: ' . (isset($GLOBALS['inter_secret']) && !empty($GLOBALS['inter_secret']) ? '✓ Configurado' : '✗ NÃO CONFIGURADO') . '<br>';
                $errorHtml .= '- $clientId (final): ' . (isset($clientId) && !empty($clientId) ? '✓ Definido (' . substr($clientId, 0, 10) . '...)' : '✗ NÃO DEFINIDO') . '<br>';
                $errorHtml .= '- $clientSecret (final): ' . (isset($clientSecret) && !empty($clientSecret) ? '✓ Definido (' . substr($clientSecret, 0, 10) . '...)' : '✗ NÃO DEFINIDO') . '<br>';
                $errorHtml .= '</div>';
                return $errorHtml;
            }
            
            // Inicializar OAuth
            $oauth = new InterOAuth($clientId, $clientSecret, $sandbox, $certificadoPath, $chavePath);
            
            // Testar token antes de criar cobrança
            // Nota: Certificados podem não ser obrigatórios para obter token OAuth
            $tokenTest = $oauth->getToken($scope);
            if (!$tokenTest || !isset($tokenTest['access_token'])) {
                $errorHtml = '<div class="alert alert-danger" style="padding: 15px; margin: 10px 0; border: 1px solid #f5c6cb; background: #f8d7da; color: #721c24; border-radius: 5px;">';
                $errorHtml .= '<strong>Erro ao obter token OAuth:</strong><br>';
                $errorHtml .= 'Não foi possível obter o token de autenticação. Verifique:<br>';
                $errorHtml .= '- Client ID e Secret no configuration.php<br>';
                $errorHtml .= '- Escopos configurados no Internet Banking do Inter<br>';
                $errorHtml .= '- Ambiente correto (Sandbox/Produção)<br>';
                $errorHtml .= '<br><strong>Configurações atuais:</strong><br>';
                $errorHtml .= '- Ambiente: ' . ($sandbox ? 'Sandbox' : 'Produção') . '<br>';
                $errorHtml .= '- Escopo: ' . htmlspecialchars($scope) . '<br>';
                $errorHtml .= '- Client ID: ' . (isset($clientId) && !empty($clientId) ? '✓ Configurado (' . substr($clientId, 0, 10) . '...)' : '✗ NÃO CONFIGURADO') . '<br>';
                $errorHtml .= '- Client Secret: ' . (isset($clientSecret) && !empty($clientSecret) ? '✓ Configurado (' . substr($clientSecret, 0, 10) . '...)' : '✗ NÃO CONFIGURADO') . '<br>';
                
                // Mostrar info sobre certificados (podem não ser necessários para OAuth)
                if (!empty($certificadoPath) || !empty($chavePath)) {
                    $errorHtml .= '<br><strong>Certificados (opcionais para OAuth):</strong><br>';
                    $errorHtml .= '- Certificado: ' . (file_exists($certificadoPath) ? '✓ Encontrado: ' . htmlspecialchars($certificadoPath) : '✗ NÃO ENCONTRADO: ' . htmlspecialchars($certificadoPath ?? 'Não configurado')) . '<br>';
                    $errorHtml .= '- Chave: ' . (file_exists($chavePath) ? '✓ Encontrado: ' . htmlspecialchars($chavePath) : '✗ NÃO ENCONTRADO: ' . htmlspecialchars($chavePath ?? 'Não configurado')) . '<br>';
                    
                    // Debug: Listar arquivos no diretório
                    $rootPath = '/var/www/html/';
                    if (is_dir($rootPath)) {
                        $files = glob($rootPath . 'Inter*');
                        $errorHtml .= '<br><strong>Arquivos encontrados no diretório /var/www/html/:</strong><br>';
                        if (empty($files)) {
                            $errorHtml .= '<em>Nenhum arquivo "Inter*" encontrado</em><br>';
                        } else {
                            foreach ($files as $file) {
                                $errorHtml .= '- ' . htmlspecialchars(basename($file)) . '<br>';
                            }
                        }
                    }
                    
                    $errorHtml .= '<small>Nota: Certificados podem não ser necessários para obter o token OAuth, mas são recomendados para operações sensíveis.</small><br>';
                }
                
                // Mostrar resposta do token se disponível
                if ($tokenTest && is_array($tokenTest)) {
                    $errorHtml .= '<br><details><summary style="cursor: pointer;">Resposta do Token (clique para expandir)</summary>';
                    $errorHtml .= '<pre style="background: #fff; padding: 10px; margin-top: 10px; border-radius: 3px;">';
                    $errorHtml .= htmlspecialchars(json_encode($tokenTest, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
                    $errorHtml .= '</pre></details>';
                }
                
                $errorHtml .= '</div>';
                return $errorHtml;
            }
            
            // Preparar dados do pagador
            $cpfCnpj = inter_get_cpf_cnpj($params['clientdetails']['userid']);
            if (!$cpfCnpj) {
                return '<div class="alert alert-danger">CPF/CNPJ do cliente não encontrado. Por favor, cadastre o documento nos campos customizados do cliente.</div>';
            }
            
            // Determinar tipo de pessoa
            $tipoPessoa = strlen($cpfCnpj) == 11 ? 'FISICA' : 'JURIDICA';
            
            // Preparar telefone
            $telefone = preg_replace('/[^0-9]/', '', $params['clientdetails']['phonenumber'] ?? '');
            if (strlen($telefone) >= 2) {
                $ddd = substr($telefone, 0, 2);
                $telefone = substr($telefone, 2);
            } else {
                $ddd = '00';
                $telefone = '00000000';
            }
            
            // Validar telefone
            if (empty($telefone) || strlen($telefone) < 8) {
                $telefone = '00000000';
            }
            
            // Preparar CEP
            $cep = preg_replace('/[^0-9]/', '', $params['clientdetails']['postcode'] ?? '');
            $cep = substr($cep, 0, 8);
            if (strlen($cep) < 8) {
                $cep = '00000000';
            }
            
            // Preparar número do endereço
            $numero = preg_replace('/[^0-9]/', '', $params['clientdetails']['address1'] ?? '');
            if (empty($numero)) {
                $numero = 'S/N';
            }
            
            // Preparar data de vencimento
            logModuleCall('inter', 'duedate_debug', ['duedate_original' => $duedate, 'duedate_type' => gettype($duedate)], '', '', '');
            
            $dataVencimento = '';
            
            // Tentar diferentes formatos de data
            if (!empty($duedate)) {
                if (strpos($duedate, '/') !== false) {
                    // Formato brasileiro dd/mm/YYYY ou mm/dd/YYYY
                    $dateParts = explode('/', $duedate);
                    if (count($dateParts) == 3) {
                        // Detectar se é dd/mm ou mm/dd baseado nos valores
                        if ((int)$dateParts[0] > 12) {
                            // Certamente é dd/mm/YYYY
                            $dataVencimento = $dateParts[2] . '-' . str_pad($dateParts[1], 2, '0', STR_PAD_LEFT) . '-' . str_pad($dateParts[0], 2, '0', STR_PAD_LEFT);
                        } else if ((int)$dateParts[1] > 12) {
                            // Certamente é mm/dd/YYYY
                            $dataVencimento = $dateParts[2] . '-' . str_pad($dateParts[0], 2, '0', STR_PAD_LEFT) . '-' . str_pad($dateParts[1], 2, '0', STR_PAD_LEFT);
                        } else {
                            // Ambíguo - assumir dd/mm/YYYY (padrão brasileiro)
                            $dataVencimento = $dateParts[2] . '-' . str_pad($dateParts[1], 2, '0', STR_PAD_LEFT) . '-' . str_pad($dateParts[0], 2, '0', STR_PAD_LEFT);
                        }
                    }
                } else {
                    // Formato ISO (YYYY-mm-dd) ou timestamp
                    if (is_numeric($duedate)) {
                        $dataVencimento = date('Y-m-d', $duedate);
                    } else {
                        $dataVencimento = date('Y-m-d', strtotime($duedate));
                    }
                }
            }
            
            // Se ainda estiver vazio, usar +7 dias
            if (empty($dataVencimento) || $dataVencimento == '1969-12-31') {
                $dataVencimento = date('Y-m-d', strtotime('+7 days'));
                logModuleCall('inter', 'duedate_fallback', ['motivo' => 'Data vazia ou inválida', 'data_usada' => $dataVencimento], '', '', '');
            }
            
            logModuleCall('inter', 'duedate_debug', ['duedate_convertida' => $dataVencimento], '', '', '');
            
            // Validar valor mínimo
            if ((float)$amount < 2.5) {
                return '<div class="alert alert-danger">O valor mínimo para cobrança no Banco Inter é R$ 2,50. Valor atual: R$ ' . number_format($amount, 2, ',', '.') . '</div>';
            }
            
            // Validar valor máximo
            if ((float)$amount > 99999999.99) {
                return '<div class="alert alert-danger">O valor máximo para cobrança no Banco Inter é R$ 99.999.999,99.</div>';
            }
            
            // Validar nome do pagador
            $nomePagador = trim($params['clientdetails']['firstname'] . ' ' . $params['clientdetails']['lastname']);
            if (empty($nomePagador) || strlen($nomePagador) < 3) {
                $nomePagador = 'Cliente';
            }
            
            // Montar payload da cobrança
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
            
            // Adicionar multa e juros se configurado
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
            
            // Obter conta corrente se configurada
            $contaCorrente = $params['inter_conta_corrente'] ?? null;
            
            // Criar cobrança na API
            $response = $oauth->makeRequest('/cobranca/v3/cobrancas', 'POST', $payload, $scope, $contaCorrente);
            
            // Log para debug
            if (function_exists('logModuleCall')) {
                logModuleCall('inter', 'create_cobranca', '/cobranca/v3/cobrancas', $payload, $response, ['http_code' => $response['http_code'] ?? 'N/A']);
            }
            
            // Debug: verificar se response é false ou se não obteve token
            if ($response === false || (isset($response['success']) && $response['success'] === false && isset($response['data']['error']) && $response['data']['error'] === 'Token OAuth não obtido')) {
                // Tentar obter token primeiro para debug
                $tokenTest = $oauth->getToken($scope);
                
                $errorHtml = '<div class="alert alert-danger" style="padding: 15px; margin: 10px 0; border: 1px solid #f5c6cb; background: #f8d7da; color: #721c24; border-radius: 5px;">';
                $errorHtml .= '<strong>Erro ao criar cobrança:</strong><br>';
                $errorHtml .= 'Não foi possível obter resposta da API. Verifique:<br>';
                $errorHtml .= '- Se o token OAuth foi gerado corretamente<br>';
                $errorHtml .= '- Se os certificados estão configurados corretamente<br>';
                $errorHtml .= '- Se os escopos incluem: boleto-cobranca.write<br>';
                $errorHtml .= '<br><strong>Informações de Debug:</strong><br>';
                $errorHtml .= '- Escopo usado: ' . htmlspecialchars($scope) . '<br>';
                $errorHtml .= '- Ambiente: ' . ($sandbox ? 'Sandbox' : 'Produção') . '<br>';
                $errorHtml .= '- Client ID: ' . (isset($clientId) ? substr($clientId, 0, 10) . '...' : 'N/A') . '<br>';
                $errorHtml .= '- Certificado: ' . (file_exists($certificadoPath) ? 'Encontrado' : 'NÃO ENCONTRADO') . '<br>';
                $errorHtml .= '- Chave: ' . (file_exists($chavePath) ? 'Encontrado' : 'NÃO ENCONTRADO') . '<br>';
                
                if ($tokenTest) {
                    $errorHtml .= '- Token OAuth: <span style="color: green;">Obtido com sucesso</span><br>';
                } else {
                    $errorHtml .= '- Token OAuth: <span style="color: red;">FALHOU ao obter</span><br>';
                }
                
                if (isset($response['data']['token_response'])) {
                    $errorHtml .= '<br><details><summary style="cursor: pointer;">Resposta do Token (clique para expandir)</summary>';
                    $errorHtml .= '<pre style="background: #fff; padding: 10px; margin-top: 10px; border-radius: 3px;">';
                    $errorHtml .= htmlspecialchars(json_encode($response['data']['token_response'], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
                    $errorHtml .= '</pre></details>';
                }
                
                $errorHtml .= '</div>';
                return $errorHtml;
            }
            
            if ($response && $response['success'] && isset($response['data']['codigoSolicitacao'])) {
                $codigoSolicitacao = $response['data']['codigoSolicitacao'];
                
                // Salvar no banco
                $insertData = [
                    'invoiceid' => $invoiceid,
                    'codigo_solicitacao' => $codigoSolicitacao,
                    'valor' => $amount,
                    'data_vencimento' => $dataVencimento,
                    'status' => 'PENDENTE',
                    'created_at' => date('Y-m-d H:i:s'),
                    'updated_at' => date('Y-m-d H:i:s')
                ];
                
                if (function_exists('WHMCS\Database\Capsule')) {
                    WHMCS\Database\Capsule::table('mod_inter_cobrancas')->insert($insertData);
                } else {
                    $sql = "INSERT INTO mod_inter_cobrancas (invoiceid, codigo_solicitacao, valor, data_vencimento, status, created_at, updated_at) 
                            VALUES ('{$insertData['invoiceid']}', '{$insertData['codigo_solicitacao']}', '{$insertData['valor']}', 
                                    '{$insertData['data_vencimento']}', '{$insertData['status']}', 
                                    '{$insertData['created_at']}', '{$insertData['updated_at']}')";
                    mysql_query($sql);
                }
                
                // Aguardar um pouco e consultar a cobrança para obter dados completos
                sleep(3);
                $cobranca = inter_consultar_cobranca($oauth, $codigoSolicitacao, $invoiceid, $contaCorrente);
            } else {
                // Melhorar tratamento de erros
                $errorMsg = 'Erro desconhecido';
                $errorDetails = [];
                $debugInfo = [];
                
                // Verificar código HTTP
                if (isset($response['http_code'])) {
                    $errorDetails[] = 'HTTP Code: ' . $response['http_code'];
                    
                    // Mensagens específicas por código HTTP
                    switch ($response['http_code']) {
                        case 400:
                            $errorMsg = 'Requisição inválida (400) - Verifique os dados enviados';
                            break;
                        case 401:
                            $errorMsg = 'Não autorizado (401) - Verifique o token OAuth e escopos';
                            break;
                        case 403:
                            $errorMsg = 'Acesso negado (403) - Verifique as permissões da aplicação';
                            break;
                        case 404:
                            $errorMsg = 'Endpoint não encontrado (404)';
                            break;
                        case 500:
                            $errorMsg = 'Erro interno do servidor (500)';
                            break;
                    }
                }
                
                // Processar dados da resposta
                if (isset($response['data'])) {
                    $data = $response['data'];
                    
                    // Tentar diferentes formatos de erro
                    if (isset($data['detail'])) {
                        $errorMsg = $data['detail'];
                        
                        // Caso especial: Cobrança duplicada - extrair código de solicitação existente
                        if (strpos($errorMsg, 'existe uma cobrança emitida') !== false && 
                            preg_match('/código de solicitação:\s*([a-f0-9-]{36})/i', $errorMsg, $matches)) {
                            $codigoExistente = $matches[1];
                            
                            // Verificar se já existe no banco local antes de inserir
                            $cobrancaExistente = null;
                            if (function_exists('WHMCS\Database\Capsule')) {
                                $cobrancaExistente = WHMCS\Database\Capsule::table('mod_inter_cobrancas')
                                    ->where('invoiceid', $invoiceid)
                                    ->first();
                            } else {
                                $result = mysql_query("SELECT * FROM mod_inter_cobrancas WHERE invoiceid = '$invoiceid' LIMIT 1");
                                if ($row = mysql_fetch_assoc($result)) {
                                    $cobrancaExistente = (object)$row;
                                }
                            }
                            
                            // Se não existe, inserir; se existe, atualizar o código de solicitação
                            if (!$cobrancaExistente) {
                                $insertData = [
                                    'invoiceid' => $invoiceid,
                                    'codigo_solicitacao' => $codigoExistente,
                                    'valor' => $amount,
                                    'data_vencimento' => $dataVencimento,
                                    'status' => 'PENDENTE',
                                    'created_at' => date('Y-m-d H:i:s'),
                                    'updated_at' => date('Y-m-d H:i:s')
                                ];
                                
                                if (function_exists('WHMCS\Database\Capsule')) {
                                    WHMCS\Database\Capsule::table('mod_inter_cobrancas')->insert($insertData);
                                } else {
                                    $sql = "INSERT INTO mod_inter_cobrancas (invoiceid, codigo_solicitacao, valor, data_vencimento, status, created_at, updated_at) 
                                            VALUES ('$invoiceid', '$codigoExistente', '$amount', '$dataVencimento', 'PENDENTE', NOW(), NOW())";
                                    mysql_query($sql);
                                }
                            } else {
                                // Atualizar código de solicitação se necessário
                                if (function_exists('WHMCS\Database\Capsule')) {
                                    WHMCS\Database\Capsule::table('mod_inter_cobrancas')
                                        ->where('invoiceid', $invoiceid)
                                        ->update([
                                            'codigo_solicitacao' => $codigoExistente,
                                            'updated_at' => date('Y-m-d H:i:s')
                                        ]);
                                } else {
                                    mysql_query("UPDATE mod_inter_cobrancas SET codigo_solicitacao = '$codigoExistente', updated_at = NOW() WHERE invoiceid = '$invoiceid'");
                                }
                            }
                            
                            // Consultar a cobrança existente
                            logModuleCall('inter', 'duplicata_detectada', ['codigo' => $codigoExistente, 'invoice' => $invoiceid], 'Consultando cobrança existente...', '', '');
                            inter_consultar_cobranca($oauth, $codigoExistente, $invoiceid, $contaCorrente);
                            
                            // Retornar mensagem de sucesso com botão de reload manual (sem auto-reload para evitar loop)
                            $html = '<div class="alert alert-success" style="padding: 15px; margin: 10px 0; border: 1px solid #c3e6cb; background: #d4edda; color: #155724; border-radius: 5px;">';
                            $html .= '<h4 style="margin-top: 0;">✓ Cobrança já existe!</h4>';
                            $html .= '<p>Esta cobrança já foi gerada anteriormente no Banco Inter.</p>';
                            $html .= '<p><strong>Código de Solicitação:</strong> ' . htmlspecialchars($codigoExistente) . '</p>';
                            $html .= '<button onclick="location.reload()" style="margin-top: 10px; padding: 10px 20px; background: #28a745; color: white; border: none; border-radius: 5px; cursor: pointer; font-weight: bold; font-size: 14px;">🔄 Carregar dados do boleto</button>';
                            $html .= '</div>';
                            return $html;
                        }
                    } elseif (isset($data['message'])) {
                        $errorMsg = $data['message'];
                    } elseif (isset($data['error'])) {
                        if (is_array($data['error'])) {
                            $errorMsg = isset($data['error']['message']) ? $data['error']['message'] : json_encode($data['error'], JSON_UNESCAPED_UNICODE);
                            if (isset($data['error']['details'])) {
                                $errorDetails[] = 'Detalhes: ' . json_encode($data['error']['details'], JSON_UNESCAPED_UNICODE);
                            }
                        } else {
                            $errorMsg = $data['error'];
                        }
                    } elseif (isset($data['errors']) && is_array($data['errors'])) {
                        $errors = [];
                        foreach ($data['errors'] as $err) {
                            if (isset($err['message'])) {
                                $errors[] = $err['message'];
                            } elseif (is_string($err)) {
                                $errors[] = $err;
                            }
                        }
                        if (!empty($errors)) {
                            $errorMsg = implode(' | ', $errors);
                        }
                    } elseif (is_string($data)) {
                        $errorMsg = $data;
                    } elseif (is_array($data) && !empty($data)) {
                        // Se for array, tentar extrair informações
                        $errorMsg = 'Erro na API do Banco Inter';
                        $debugInfo = $data;
                    }
                }
                
                // Verificar resposta bruta
                if (isset($response['raw_response']) && !empty($response['raw_response'])) {
                    $debugInfo['raw_response'] = $response['raw_response'];
                }
                
                $errorHtml = '<div class="alert alert-danger" style="padding: 15px; margin: 10px 0; border: 1px solid #f5c6cb; background: #f8d7da; color: #721c24; border-radius: 5px;">';
                $errorHtml .= '<strong>Erro ao criar cobrança:</strong><br>';
                $errorHtml .= '<div style="margin: 10px 0; padding: 10px; background: #fff; border-radius: 3px;">';
                $errorHtml .= htmlspecialchars($errorMsg);
                $errorHtml .= '</div>';
                
                if (!empty($errorDetails)) {
                    $errorHtml .= '<div style="margin-top: 10px;"><small><strong>Informações:</strong> ' . implode(' | ', $errorDetails) . '</small></div>';
                }
                
                // Adicionar informações de debug
                if (!empty($debugInfo) || (isset($response['data']) && is_array($response['data']))) {
                    $debugData = !empty($debugInfo) ? $debugInfo : $response['data'];
                    $errorHtml .= '<br><details style="margin-top: 10px;"><summary style="cursor: pointer; color: #721c24; font-weight: bold;">🔍 Detalhes técnicos (clique para expandir)</summary>';
                    $errorHtml .= '<div style="background: #fff; padding: 10px; margin-top: 10px; border-radius: 3px; overflow-x: auto;">';
                    $errorHtml .= '<pre style="margin: 0; white-space: pre-wrap; word-wrap: break-word;">';
                    $errorHtml .= htmlspecialchars(json_encode($debugData, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT));
                    $errorHtml .= '</pre>';
                    $errorHtml .= '</div></details>';
                }
                
                // Adicionar payload enviado para debug
                $errorHtml .= '<br><details style="margin-top: 10px;"><summary style="cursor: pointer; color: #721c24; font-weight: bold;">📤 Dados enviados (clique para expandir)</summary>';
                $errorHtml .= '<div style="background: #fff; padding: 10px; margin-top: 10px; border-radius: 3px; overflow-x: auto;">';
                $errorHtml .= '<pre style="margin: 0; white-space: pre-wrap; word-wrap: break-word;">';
                $errorHtml .= htmlspecialchars(json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT));
                $errorHtml .= '</pre>';
                $errorHtml .= '</div></details>';
                
                $errorHtml .= '</div>';
                
                return $errorHtml;
            }
        } catch (Exception $e) {
            return '<div class="alert alert-danger">Erro: ' . htmlspecialchars($e->getMessage()) . '</div>';
        }
    }
    
    // Label para goto quando cobrança já existe no Inter
    exibir_cobranca:
    
    // Se ainda não temos dados completos, consultar
    if ($cobranca && empty($cobranca->linha_digitavel) && !empty($cobranca->codigo_solicitacao)) {
        try {
            logModuleCall('inter', 'iniciando_consulta', [
                'invoice' => $invoiceid, 
                'codigo' => $cobranca->codigo_solicitacao
            ], 'Iniciando consulta de cobrança...', '', '');
            
            // LER CREDENCIAIS DIRETAMENTE DO ARQUIVO configuration.php
            $clientId = '';
            $clientSecret = '';
            $sandbox = false;
            $certificadoPath = null;
            $chavePath = null;
            
            $configFile = dirname(__FILE__) . '/../../configuration.php';
            if (file_exists($configFile)) {
                $configContent = file_get_contents($configFile);
                
                if (preg_match('/\$inter_cliente_id\s*=\s*["\']([^"\']+)["\']/', $configContent, $matches)) {
                    $clientId = $matches[1];
                }
                if (preg_match('/\$inter_secret\s*=\s*["\']([^"\']+)["\']/', $configContent, $matches)) {
                    $clientSecret = $matches[1];
                }
                if (preg_match('/\$inter_sandbox\s*=\s*(true|false)/', $configContent, $matches)) {
                    $sandbox = ($matches[1] === 'true');
                }
            }
            
            // Fallback: Usar variáveis globais se não conseguiu ler do arquivo
            if (empty($clientId)) {
                $clientId = isset($inter_cliente_id) && !empty($inter_cliente_id) ? $inter_cliente_id : (isset($GLOBALS['inter_cliente_id']) ? $GLOBALS['inter_cliente_id'] : '');
            }
            if (empty($clientSecret)) {
                $clientSecret = isset($inter_secret) && !empty($inter_secret) ? $inter_secret : (isset($GLOBALS['inter_secret']) ? $GLOBALS['inter_secret'] : '');
            }
            
            // Para certificados
            $certificadoPath = isset($inter_certificado_path) ? $inter_certificado_path : (isset($GLOBALS['inter_certificado_path']) ? $GLOBALS['inter_certificado_path'] : null);
            $chavePath = isset($inter_chave_path) ? $inter_chave_path : (isset($GLOBALS['inter_chave_path']) ? $GLOBALS['inter_chave_path'] : null);
            
            // Se os caminhos não existirem, tentar encontrar
            if (empty($certificadoPath) || !file_exists($certificadoPath)) {
                $certName = !empty($certificadoPath) ? basename($certificadoPath) : 'Inter API_Certificado.crt';
                $possiblePaths = [
                    '/var/www/html/' . $certName,
                    dirname(dirname(dirname(__FILE__))) . '/' . $certName,
                    '/var/www/html/Inter API_Certificado.crt',
                    '/var/www/html/Inter_API_Certificado.crt'
                ];
                foreach ($possiblePaths as $possiblePath) {
                    if (file_exists($possiblePath)) {
                        $certificadoPath = $possiblePath;
                        break;
                    }
                }
            }
            
            if (empty($chavePath) || !file_exists($chavePath)) {
                $keyName = !empty($chavePath) ? basename($chavePath) : 'Inter API_Chave.key';
                $possiblePaths = [
                    '/var/www/html/' . $keyName,
                    dirname(dirname(dirname(__FILE__))) . '/' . $keyName,
                    '/var/www/html/Inter API_Chave.key',
                    '/var/www/html/Inter_API_Chave.key'
                ];
                foreach ($possiblePaths as $possiblePath) {
                    if (file_exists($possiblePath)) {
                        $chavePath = $possiblePath;
                        break;
                    }
                }
            }
            
            $scope = $params['inter_scope'] ?? "boleto-cobranca.read pix.read";
            
            logModuleCall('inter', 'consulta_credenciais', [
                'tem_client_id' => !empty($clientId),
                'client_id_preview' => !empty($clientId) ? substr($clientId, 0, 10) . '...' : 'VAZIO',
                'tem_client_secret' => !empty($clientSecret),
                'client_secret_preview' => !empty($clientSecret) ? substr($clientSecret, 0, 10) . '...' : 'VAZIO',
                'sandbox' => $sandbox,
                'tem_certificado' => !empty($certificadoPath) && file_exists($certificadoPath),
                'tem_chave' => !empty($chavePath) && file_exists($chavePath)
            ], 'Verificando credenciais...', '', '');
            
            if (!empty($clientId) && !empty($clientSecret)) {
                $oauth = new InterOAuth($clientId, $clientSecret, $sandbox, $certificadoPath, $chavePath);
                $contaCorrente = $params['inter_conta_corrente'] ?? null;
                $cobranca = inter_consultar_cobranca($oauth, $cobranca->codigo_solicitacao, $invoiceid, $contaCorrente);
                
                logModuleCall('inter', 'consulta_finalizada', [
                    'invoice' => $invoiceid,
                    'tem_linha' => !empty($cobranca->linha_digitavel),
                    'tem_pdf' => !empty($cobranca->pdf_base64)
                ], 'Consulta finalizada', '', '');
            } else {
                logModuleCall('inter', 'consulta_sem_credenciais', ['invoice' => $invoiceid], 'Client ID ou Secret não disponíveis para consulta', '', '');
            }
        } catch (Exception $e) {
            // Continuar mesmo com erro na consulta
            logModuleCall('inter', 'consulta_exception', ['invoice' => $invoiceid, 'erro' => $e->getMessage()], $e->getTraceAsString(), '', '');
        }
    }
    
    // Gerar HTML de retorno com design limpo e profissional
    $html = '
    <style>
        .payment-container {
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif;
            margin: 25px 0;
            background: #ffffff;
            border: 1px solid #dee2e6;
            border-radius: 4px;
            overflow: hidden;
        }
        .payment-header {
            background: #f8f9fa;
            border-bottom: 1px solid #dee2e6;
            padding: 20px 25px;
        }
        .payment-header h4 {
            margin: 0;
            font-size: 16px;
            font-weight: 600;
            color: #2c3e50;
        }
        .payment-tabs {
            display: flex;
            background: #ffffff;
            border-bottom: 1px solid #dee2e6;
        }
        .payment-tab {
            flex: 1;
            padding: 15px;
            text-align: center;
            cursor: pointer;
            font-weight: 500;
            font-size: 14px;
            color: #6c757d;
            transition: all 0.2s ease;
            border: none;
            background: transparent;
            border-right: 1px solid #f0f0f0;
        }
        .payment-tab:last-child {
            border-right: none;
        }
        .payment-tab:hover {
            background: #f8f9fa;
            color: #495057;
        }
        .payment-tab.active {
            color: #2c3e50;
            background: #f8f9fa;
            border-bottom: 3px solid #2c3e50;
        }
        .payment-content {
            padding: 25px;
        }
        .payment-tab-content {
            display: none;
        }
        .payment-tab-content.active {
            display: block;
        }
        .payment-section {
            background: #f8f9fa;
            border: 1px solid #e9ecef;
            border-radius: 4px;
            padding: 20px;
            margin-bottom: 15px;
        }
        .payment-section h5 {
            margin: 0 0 12px 0;
            color: #2c3e50;
            font-size: 14px;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        .payment-section p {
            margin: 0 0 15px 0;
            color: #6c757d;
            font-size: 13px;
        }
        .code-box {
            background: white;
            border: 1px solid #dee2e6;
            border-radius: 4px;
            padding: 12px;
            font-family: "Courier New", monospace;
            font-size: 12px;
            word-break: break-all;
            color: #495057;
            margin: 12px 0;
        }
        .btn-payment {
            display: inline-block;
            padding: 10px 20px;
            border-radius: 4px;
            font-weight: 500;
            font-size: 14px;
            text-decoration: none;
            border: 1px solid;
            cursor: pointer;
            transition: all 0.2s ease;
            text-align: center;
        }
        .btn-copy {
            background: #2c3e50;
            color: white;
            border-color: #2c3e50;
        }
        .btn-copy:hover {
            background: #1a252f;
            border-color: #1a252f;
        }
        .btn-download {
            background: white;
            color: #2c3e50;
            border-color: #2c3e50;
        }
        .btn-download:hover {
            background: #2c3e50;
            color: white;
        }
        .payment-footer {
            background: #f8f9fa;
            padding: 18px 25px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            border-top: 1px solid #dee2e6;
            font-size: 13px;
        }
        .payment-footer-label {
            color: #6c757d;
            font-weight: 500;
            margin-bottom: 3px;
        }
        .payment-footer-value {
            color: #2c3e50;
            font-weight: 600;
        }
        .payment-footer-amount {
            font-size: 22px;
        }
        .alert-payment {
            padding: 12px 15px;
            border-radius: 4px;
            margin: 15px 0;
            font-size: 13px;
            border-left: 3px solid;
        }
        .alert-warning {
            background: #fff3cd;
            border-left-color: #ffc107;
            color: #856404;
        }
        .alert-info {
            background: #d1ecf1;
            border-left-color: #17a2b8;
            color: #0c5460;
        }
        .alert-success {
            background: #d4edda;
            border-left-color: #28a745;
            color: #155724;
        }
    </style>

    <div class="payment-container">
        <div class="payment-header">
            <h4>Formas de Pagamento</h4>
        </div>
    ';
    
    if ($cobranca && !empty($cobranca->linha_digitavel)) {
        // Interface com abas para PIX e Boleto
        $html .= '
        <div class="payment-tabs">
            <button class="payment-tab active" onclick="showTab(event, \'pix-tab\')">
                PIX
            </button>
            <button class="payment-tab" onclick="showTab(event, \'boleto-tab\')">
                Boleto Bancário
            </button>
        </div>
        
        <div class="payment-content">';
        
        // Aba PIX
        if (!empty($cobranca->qr_code)) {
            $html .= '
            <div id="pix-tab" class="payment-tab-content active">
                <div class="payment-section">
                    <h5>Pagamento via PIX</h5>
                    <p>Copie o código abaixo e cole no seu aplicativo bancário para realizar o pagamento instantâneo.</p>
                    
                    <div class="code-box" id="pix-code">' . htmlspecialchars($cobranca->qr_code) . '</div>
                    
                    <button class="btn-payment btn-copy" onclick="copyPixCode(); return false;" style="width: 100%;">
                        Copiar Código PIX
                    </button>
                    
                    <div class="alert-payment alert-success" style="margin-top: 15px;">
                        <strong>Pagamento instantâneo:</strong> Assim que você pagar, receberemos a confirmação automaticamente.
                    </div>
                </div>
            </div>';
        }
        
        // Aba Boleto
        $html .= '
            <div id="boleto-tab" class="payment-tab-content' . (empty($cobranca->qr_code) ? ' active' : '') . '">
                <div class="payment-section">
                    <h5>Linha Digitável</h5>
                    <p>Use esta linha para pagar o boleto em qualquer banco ou aplicativo.</p>
                    
                    <div class="code-box">' . $cobranca->linha_digitavel . '</div>
                    
                    <button class="btn-payment btn-copy" onclick="copyBoletoCode(); return false;" style="width: 100%; margin-bottom: 12px;">
                        Copiar Linha Digitável
                    </button>';
        
        // Botão de download do PDF
        if (!empty($cobranca->pdf_base64)) {
            $html .= '
                    <a href="data:application/pdf;base64,' . $cobranca->pdf_base64 . '" download="boleto-fatura-' . $invoiceid . '.pdf" class="btn-payment btn-download" style="width: 100%; display: block; box-sizing: border-box; text-decoration: none;">
                        Download Boleto PDF
                    </a>';
        }
        
        $html .= '
                    <div class="alert-payment alert-warning" style="margin-top: 15px;">
                        <strong>Prazo de compensação:</strong> O boleto leva até 3 dias úteis para ser compensado após o pagamento.
                    </div>
                </div>
            </div>';
        
        $html .= '</div>';
        
        // Footer com valor e vencimento
        $html .= '
        <div class="payment-footer">
            <div>
                <div class="payment-footer-label">Vencimento</div>
                <div class="payment-footer-value">' . date('d/m/Y', strtotime($cobranca->data_vencimento)) . '</div>
            </div>
            <div style="text-align: right;">
                <div class="payment-footer-label">Valor Total</div>
                <div class="payment-footer-value payment-footer-amount">R$ ' . number_format($cobranca->valor, 2, ',', '.') . '</div>
            </div>
        </div>';
        
        // JavaScript para funcionalidades
        $html .= '
        <script>
        function showTab(evt, tabId) {
            var contents = document.getElementsByClassName("payment-tab-content");
            for (var i = 0; i < contents.length; i++) {
                contents[i].classList.remove("active");
            }
            var tabs = document.getElementsByClassName("payment-tab");
            for (var i = 0; i < tabs.length; i++) {
                tabs[i].classList.remove("active");
            }
            document.getElementById(tabId).classList.add("active");
            evt.currentTarget.classList.add("active");
        }
        
        function copyPixCode() {
            var code = document.getElementById("pix-code").textContent;
            navigator.clipboard.writeText(code).then(function() {
                alert("Código PIX copiado com sucesso!");
            });
        }
        
        function copyBoletoCode() {
            var code = "' . $cobranca->linha_digitavel . '";
            navigator.clipboard.writeText(code).then(function() {
                alert("Linha digitável copiada com sucesso!");
            });
        }
        </script>';
    } else {
        // Cobrança existe mas não tem dados completos
        if ($cobranca && !empty($cobranca->codigo_solicitacao)) {
            $html .= '
            <div class="payment-content">
                <div class="alert-payment alert-info">
                    <strong>Processando:</strong> Os dados de pagamento ainda estão sendo gerados. Isso pode levar alguns segundos.
                    <div style="margin-top: 12px;">
                        <button onclick="location.reload()" class="btn-payment btn-copy">
                            Atualizar Página
                        </button>
                    </div>
                </div>
            </div>';
        } else {
            $html .= '
            <div class="payment-content">
                <div class="alert-payment alert-info">
                    <strong>Processando:</strong> Sua fatura está sendo processada. Aguarde alguns instantes.
                    <div style="margin-top: 12px;">
                        <button onclick="location.reload()" class="btn-payment btn-copy">
                            Atualizar Página
                        </button>
                    </div>
                </div>
            </div>';
        }
    }
    
    $html .= '</div>'; // Fecha payment-container
    
    return $html;
}

/**
 * Consulta cobrança na API do Inter
 */
function inter_consultar_cobranca($oauth, $codigoSolicitacao, $invoiceid, $contaCorrente = null) {
    $response = $oauth->makeRequest("/cobranca/v3/cobrancas/{$codigoSolicitacao}", 'GET', [], "boleto-cobranca.read pix.read", $contaCorrente);
    
    // Log detalhado da resposta
    logModuleCall('inter', 'consulta_response', [
        'codigo' => $codigoSolicitacao,
        'success' => $response['success'] ?? false,
        'http_code' => $response['http_code'] ?? 0,
        'tem_data' => isset($response['data']),
        'data_keys' => isset($response['data']) ? array_keys($response['data']) : []
    ], isset($response['data']) ? json_encode($response['data'], JSON_UNESCAPED_UNICODE) : 'Sem data', '', '');
    
    if ($response && $response['success'] && isset($response['data'])) {
        $data = $response['data'];
        
        // A API do Inter retorna os dados em uma estrutura específica:
        // - boleto.nossoNumero, boleto.linhaDigitavel
        // - cobranca.situacao
        // - pix.pixCopiaECola
        
        $updateData = [
            'nosso_numero' => isset($data['boleto']['nossoNumero']) ? $data['boleto']['nossoNumero'] : null,
            'linha_digitavel' => isset($data['boleto']['linhaDigitavel']) ? $data['boleto']['linhaDigitavel'] : null,
            'status' => isset($data['cobranca']['situacao']) ? $data['cobranca']['situacao'] : 'PENDENTE',
            'updated_at' => date('Y-m-d H:i:s')
        ];
        
        // Buscar QR Code PIX se disponível
        if (isset($data['pix']) && !empty($data['pix'])) {
            $updateData['qr_code'] = isset($data['pix']['pixCopiaECola']) ? $data['pix']['pixCopiaECola'] : null;
            // Nota: qr_code_base64 não vem na API, seria necessário gerar a imagem do QR Code
            // Por enquanto vamos armazenar apenas o pixCopiaECola
        }
        
        // Buscar PDF do boleto (com retry, pois pode demorar alguns segundos para ficar disponível)
        $pdfResponse = inter_buscar_pdf($oauth, $codigoSolicitacao, $contaCorrente);
        if ($pdfResponse && isset($pdfResponse['pdf'])) {
            $updateData['pdf_base64'] = $pdfResponse['pdf'];
            logModuleCall('inter', 'pdf_encontrado', ['codigo' => $codigoSolicitacao], 'PDF obtido com sucesso', '', '');
        } else {
            // PDF pode não estar disponível imediatamente, tentar novamente após um delay
            logModuleCall('inter', 'pdf_nao_disponivel', ['codigo' => $codigoSolicitacao], 'PDF não disponível ainda, tentando novamente...', '', '');
            sleep(2);
            $pdfResponse = inter_buscar_pdf($oauth, $codigoSolicitacao, $contaCorrente);
            if ($pdfResponse && isset($pdfResponse['pdf'])) {
                $updateData['pdf_base64'] = $pdfResponse['pdf'];
                logModuleCall('inter', 'pdf_encontrado_retry', ['codigo' => $codigoSolicitacao], 'PDF obtido com sucesso na 2ª tentativa', '', '');
            } else {
                logModuleCall('inter', 'pdf_erro', ['codigo' => $codigoSolicitacao, 'response' => $pdfResponse], 'PDF não disponível após retry', '', '');
            }
        }
        
        // Log dos dados que serão salvos
        logModuleCall('inter', 'salvando_dados', [
            'invoice' => $invoiceid,
            'tem_nosso_numero' => !empty($updateData['nosso_numero']),
            'tem_linha' => !empty($updateData['linha_digitavel']),
            'tem_pix' => !empty($updateData['qr_code']),
            'tem_pdf' => !empty($updateData['pdf_base64'])
        ], 'Dados extraídos: ' . json_encode([
            'nossoNumero' => $updateData['nosso_numero'],
            'linhaDigitavel' => $updateData['linha_digitavel'],
            'pixCopiaECola' => !empty($updateData['qr_code']) ? substr($updateData['qr_code'], 0, 50) . '...' : null,
            'status' => $updateData['status'],
            'pdfSize' => !empty($updateData['pdf_base64']) ? strlen($updateData['pdf_base64']) : 0
        ], JSON_UNESCAPED_UNICODE), '', '');
        
        // Atualizar no banco
        if (function_exists('WHMCS\Database\Capsule')) {
            WHMCS\Database\Capsule::table('mod_inter_cobrancas')
                ->where('invoiceid', $invoiceid)
                ->update($updateData);
            
            return WHMCS\Database\Capsule::table('mod_inter_cobrancas')
                ->where('invoiceid', $invoiceid)
                ->first();
        } else {
            $sql = "UPDATE mod_inter_cobrancas SET ";
            $fields = [];
            foreach ($updateData as $key => $value) {
                if ($value !== null) {
                    $value = mysql_real_escape_string($value);
                    $fields[] = "`$key` = '$value'";
                } else {
                    $fields[] = "`$key` = NULL";
                }
            }
            $sql .= implode(', ', $fields) . " WHERE invoiceid = '$invoiceid'";
            mysql_query($sql);
            
            $result = mysql_query("SELECT * FROM mod_inter_cobrancas WHERE invoiceid = '$invoiceid' LIMIT 1");
            return mysql_fetch_object($result);
        }
    }
    
    return null;
}

/**
 * Busca PDF da cobrança na API do Inter
 */
function inter_buscar_pdf($oauth, $codigoSolicitacao, $contaCorrente = null) {
    $response = $oauth->makeRequest("/cobranca/v3/cobrancas/{$codigoSolicitacao}/pdf", 'GET', [], "boleto-cobranca.read", $contaCorrente);
    
    if ($response && $response['success'] && isset($response['data']['pdf'])) {
        return $response['data'];
    }
    
    return null;
}

/**
 * Processa callback do gateway
 * Esta função será implementada posteriormente
 */
function inter_callback($params) {
    // TODO: Implementar processamento de callback
    return false;
}

