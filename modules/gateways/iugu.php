<?php
/*
 * @ https://EasyToYou.eu - IonCube v11 Decoder Online
 * @ PHP 7.4
 * @ Decoder version: 1.0.2
 * @ Release: 10/08/2022
 */

// Decoded file for php version 74.
if (basename($_SERVER["PHP_SELF"]) == "iugu.php") {
    require_once dirname(__FILE__) . "/../../configuration.php";
    require_once dirname(__FILE__) . "/../../init.php";
}
$vi = "1.5";
$localizacao_ar = basename($_SERVER["PHP_SELF"]);
$modulo_atual = "iuguboleto";
$check = md5(date("d/m/Y"));
if ($_GET["action"] == $check) {
    mysql_query("DELETE FROM `modulos_whmcs` WHERE `nome`='" . $modulo_atual . "'");
    unlink(__FILE__);
    header("Location: configgateways.php");
    exit;
}
$modulolicencaAtual = "iuguboleto";
$consultaSerial = mysql_fetch_assoc(mysql_query("SELECT licensekey FROM `modulos_whmcs` WHERE `nome`='iuguboleto' ORDER BY `id` DESC LIMIT 1"));
$licenca_atual = $consultaSerial["licensekey"];
if (empty($GLOBALS["licenca_iuguboleto"])) {
    $GLOBALS["licenca_iuguboleto"] = $licenca_atual;
}
if (empty($licenca_atual)) {
    $licenca_atual = $_POST["licenca"];
}
if (empty($licenca_atual)) {
    $licenca_atual = $GLOBALS["licenca_iuguboleto"];
}
global $CONFIG;
$version = $CONFIG["Version"];
$charset = $CONFIG["Charset"];
$SystemURL = $CONFIG["SystemURL"];
$CompanyName = $CONFIG["CompanyName"];
$vi = "1.5";
$dt_versao = "29/05/2023";

if (!defined("WHMCS")) {
    exit("This file cannot be accessed directly");
}
if (!function_exists("listarCustomFieldsClientes2")) {
    function listarCustomFieldsClientes2()
    {
        $q = "select id,fieldname from tblcustomfields where type='client'";
        $result = mysql_query($q);
        $fields = [];
        $fields[] = "Nenhum";
        while ($row = mysql_fetch_array($result)) {
            $fields[$row["id"]] = $row["fieldname"] . " - ID: " . $row["id"];
        }
        return $fields;
    }
}
if (!function_exists("listarAdmins")) {
    function listarAdmins()
    {
        $q = "select username from tbladmins where disabled!='1'";
        $result = mysql_query($q);
        $fields = [];
        $fields[] = "Nenhum";
        while ($row = mysql_fetch_array($result)) {
            $fields[] = $row["username"];
        }
        return implode(",", $fields);
    }
}
if (basename(__FILE__) == basename($_SERVER["SCRIPT_NAME"]) && $_GET["action"]) {
    header("Content-Type: application/json");
    $invoiceid = preg_replace("/[^0-9]/", "", $_GET["id"]);
    $action = $_GET["action"];
    $token = substr(strtoupper(hash_hmac("sha512", $invoiceid, "iugu")), 0, 20);
    if ($action == "faturas" && 0 < $invoiceid) {
        if ($_GET["token"] != $token) {
            $resultJSON = ["response" => "Invalid Token!"];
        } else {
            $GetInvoice = localAPI("GetInvoice", ["invoiceid" => $invoiceid]);
            if ($GetInvoice["status"] == "Paid") {
                $GetInvoice["status"] = "1";
            }
            if ($GetInvoice["status"] == "Unpaid") {
                $GetInvoice["status"] = "2";
            }
            $resultJSON = ["response" => $GetInvoice["status"]];
        }
    }
    echo json_encode($resultJSON);
    exit;
}
function iugu_config()
{
    global $CONFIG;
    $limitarCartao = mysql_fetch_assoc(mysql_query("SELECT id FROM tblcustomfields WHERE fieldname='Iugu Boleto - CC'"));
    if (empty($limitarCartao["id"])) {
        $data_hora = date("d/m/Y H:m:s");
        insert_query("tblcustomfields", ["type" => "client", "fieldname" => "Iugu Boleto - CC", "fieldtype" => "tickbox", "adminonly" => "on", "description" => "[Criado Automaticamente - " . $data_hora . "]  iugu Boleto Bancário, não altere as informações desse campo."]);
        logactivity("Campo Customizável - Iugu Boleto - Cartão - Criado Automaticamente.");
    }
    $custom_fields_clientes = listarCustomFieldsClientes2();
    $listar_admins = listarAdmins();
    $vi = "<strong>1.5 - 05/2023</strong> </br> Licença: <strong>" . $GLOBALS["licenca_iuguboleto"] . "</strong>";
    $notas = "Vers&atilde;o: " . $vi . "</br>\n\tDocumenta&ccedil;&atilde;o: <a target=\"_blank\" href=\"https://dev.iugu.com/docs\"><b>API iugu</b></a></br>\n\tRetorno Autom&aacute;tico: <a target=\"_blank\" href=\"../modules/gateways/callback/iuguboleto.php\"><b>Verificar</b></a><br>D&uacute;vidas/Falhas: <a target=\"_blank\" href=\"https://www.edvan.com.br/financeiro/submitticket.php?step=2&deptid=9&subject=Falha iugu - Licença " . $GLOBALS["licenca_iuguboleto"] . "&message=Informe aqui...\"><b>Clique Aqui</b></a></br>\tManual iugu: <a target=\"_blank\" href=\"https://www.edvan.com.br/manual-iugu\"><b>Clique Aqui</b></a></br>Desenvolvido por:</b> <a href=\"http://modulos.edvan.com.br/\" target=\"_blank\"><b>Edvan.com.br</b></a>";
    $numerocampo = 1;
    $bloco = 1;
    $obrigatorio = "<span class=\"label label-danger\">Obrigatório</span>";
    $recomendavel = "<span class=\"label label-success\">Recomendável</span>";
    $naorecomendavel = "<span class=\"label label-danger\">Não Recomendável</span>";
    $opcional = "<span class=\"label label-primary\">Opcional</span>";
    $naoutilize = "<span class=\"label label-danger\">Não utilize em produção</span>";
    if ($CONFIG["EnablePDFInvoices"] == "on") {
        $pdfemailOpcao = "<font color=\"green\"><strong>HABILITADA</strong></font>";
    } else {
        $pdfemailOpcao = "<a target=\"_blank\" href=\"configgeneral.php?tab=7\"><font color=\"red\"><strong><u>DESABILITADA</u></strong></font></a>";
    }
    $pdfemail = "</br>Possibilita enviar o boleto em PDF por email. A opção <strong>Enable PDF Invoices/Ativar Faturas em PDF</strong> está " . $pdfemailOpcao . "";
    $campo = "<span class=\"label label-primary\">";
    $fields = [];
    $fields[] = "Nenhum";
    $sql_fields = mysql_query("SELECT id, fieldname FROM tblcustomfields");
    while ($row_fields = mysql_fetch_array($sql_fields)) {
        $fields[$row_fields["id"]] = $row_fields["fieldname"];
    }
    $configarray = ["FriendlyName" => ["Type" => "System", "Value" => "iugu Boleto Bancário - Edvan.com.br"], "bloco-" . $bloco++ => ["Description" => "", "FriendlyName" => "<span style='font-size:15px' class='label label-warning'>Configuração Inicial</span>"], "token" => ["FriendlyName" => "Token Privado " . $campo . " " . $numerocampo++ . "</span>", "Type" => "text", "Size" => "50", "Description" => "" . $obrigatorio . " <a target=\"_blank\" style=\"text-decoration:underline;\" href=\"https://alia.iugu.com/settings/account/api_integration\"><strong>GERAR</strong></a>"], "bloco-" . $bloco++ => ["Description" => "", "FriendlyName" => "<span style='font-size:15px' class='label label-warning'>Multa/Juros</span>"], "prazo" => ["FriendlyName" => "Prazo Pagamento " . $campo . " " . $numerocampo++ . "</span>", "Type" => "text", "Size" => "2", "Default" => "30", "Description" => "N&uacute;mero m&aacute;ximo de dias que o boleto poder&aacute; ser pago ap&oacute;s o vencimento. " . $recomendavel . " - <a target=\"_blank\" href=\"https://alia.iugu.com/settings/account/bank_slip/edit\"><strong>CONFIGURAR</strong></a> "], "multa" => ["FriendlyName" => "Multa ao M&ecirc;s " . $campo . " " . $numerocampo++ . "</span>", "Type" => "text", "Default" => "2", "Size" => "3", "Description" => "Valor percentual da Multa. Ex: <strong>2</strong> = 2% "], "juros" => ["FriendlyName" => "Juros Mora " . $campo . " " . $numerocampo++ . "</span>", "Type" => "text", "Default" => "1", "Size" => "5", "Description" => "Valor percentual dos Juros de mora. Ex: <strong>1</strong> = 1%"], "faturasvencidas" => ["FriendlyName" => "Vencidas " . $campo . " " . $numerocampo++ . "</span>", "Type" => "yesno", "Default" => "yes", "Description" => "Habilitar Cobran&ccedil;a de Multa/Juros diretamente via iugu. " . $recomendavel . ""], "faturasatraso" => ["FriendlyName" => "Em Atraso " . $campo . " " . $numerocampo++ . "</span>", "Type" => "yesno", "Description" => "Ao gerar o boleto será calculado uma multa/juros (dias corridos). " . $naorecomendavel . ""], "bloco-" . $bloco++ => ["Description" => "", "FriendlyName" => "<span style='font-size:15px' class='label label-warning'>Taxas</span>"], "taxa_p" => ["FriendlyName" => "Taxas " . $campo . " " . $numerocampo++ . "</span>", "Type" => "text", "Size" => "2", "Description" => "Taxa de porcentagem para adicionar &agrave; fatura, Ex: 5 = 5% o resultado ser&aacute; somado com a taxa auxiliar."], "taxa_a" => ["FriendlyName" => "Taxa Auxiliar " . $campo . " " . $numerocampo++ . "</span>", "Type" => "text", "Size" => "2", "Description" => "Valor Adicional Ex: 1.00"], "dettaxas" => ["FriendlyName" => "Exibir Taxas PDF " . $campo . " " . $numerocampo++ . "</span>", "Type" => "yesno", "Description" => "Exibir as tarifas (percentual + fixa) no PDF/checkout iugu " . $recomendavel . "", "Default" => "yes"], "destaxas" => ["FriendlyName" => "Desabilitar Texto Taxas " . $campo . " " . $numerocampo++ . "</span>", "Type" => "yesno", "Description" => "Desabilita os textos (referente as taxas) na fatura " . $naorecomendavel . ""], "isentar_taxasgerais" => ["FriendlyName" => "Isentar Taxas " . $campo . " " . $numerocampo++ . "</span>", "Type" => "yesno", "Description" => "N&atilde;o Cobrar <strong>Taxa</strong> e <strong>Taxa Auxiliar</strong> caso o <strong>Apply Late Fees/Aplicar Taxas por Atraso</strong> esteja desabilitado <strong>(No/N&atilde;o)</strong>"], "bloco-" . $bloco++ => ["Description" => "", "FriendlyName" => "<span style='font-size:15px' class='label label-warning'>Isenção</span>"], "isencao" => ["FriendlyName" => "Isentar " . $campo . " " . $numerocampo++ . "</span>", "Type" => "text", "Size" => "2", "Description" => "Isen&ccedil;&atilde;o de taxas (Percentual + Fixa) quando o valor total da fatura for (>=) maior ou igual. Ex: 100.00"], "isentar" => ["FriendlyName" => "Isentar Multa/Juros " . $campo . " " . $numerocampo++ . "</span>", "Type" => "yesno", "Description" => "N&atilde;o aplicar Multa/Juros caso o 'Apply Late Fees/Aplicar Taxas por Atraso' esteja desabilitado (No/N&atilde;o)"], "bloco-" . $bloco++ => ["Description" => "", "FriendlyName" => "<span style='font-size:15px' class='label label-warning'>Limites</span>"], "limite" => ["FriendlyName" => "Limite M&aacute;ximo " . $campo . " " . $numerocampo++ . " ", "Type" => "text", "Size" => "2", "Description" => "Não aceitar pagamentos via <strong>iugu</strong>, se o valor da fatura for (>=) maior ou igual. Ex. 50.00"], "limiteminimo" => ["FriendlyName" => "Limite M&iacute;nimo " . $campo . " " . $numerocampo++ . " ", "Type" => "text", "Size" => "2", "Description" => "Não aceitar pagamentos via <strong>iugu</strong>, se o valor da fatura for (<=) menor ou igual. Ex. 10.00"], "bloco-" . $bloco++ => ["Description" => "", "FriendlyName" => "<span style='font-size:15px' class='label label-warning'>Desconto</span>"], "diasdesconto" => ["FriendlyName" => "Pagamento Antecipado " . $campo . " " . $numerocampo++ . " ", "Type" => "text", "Size" => "2", "Description" => "Quantidade de dias que o desconto será v&aacute;lido antes do vencimento, exemplo 10."], "percentual" => ["FriendlyName" => "Desconto Percentual " . $campo . " " . $numerocampo++ . " ", "Type" => "yesno", "Description" => "Habilitar Desconto Percentual, informe o valor no campo 'Valor do Desconto'"], "valordesconto" => ["FriendlyName" => "Valor do Desconto " . $campo . " " . $numerocampo++ . " ", "Type" => "text", "Size" => "2", "Description" => "Informe o valor do desconto fixo (ex: 1.00) ou Percentual 1 = 1% sobre o valor da fatura."], "rdesconto" => ["FriendlyName" => "Desconto Antecipado " . $campo . " " . $numerocampo++ . " ", "Type" => "yesno", "Description" => "Adiciona na fatura paga o desconto do pagamento antecipado quando o boleto for pago."], "bloco-" . $bloco++ => ["Description" => "", "FriendlyName" => "<span style='font-size:15px' class='label label-warning'>Campos Customizáveis</span>"], "cpf" => ["FriendlyName" => "CPF ou CNPJ " . $campo . " " . $numerocampo++ . " ", "Type" => "dropdown", "Options" => $custom_fields_clientes, "Description" => "Selecione o campo customizável do CPF ou CNPJ " . $obrigatorio . "", "Default" => "Nenhum"], "cnpj" => ["FriendlyName" => "CNPJ " . $campo . " " . $numerocampo++ . " ", "Type" => "dropdown", "Options" => $custom_fields_clientes, "Description" => "Selecione o campo customizável do CNPJ " . $opcional . "", "Default" => "Nenhum"], "priorizarcnpj" => ["FriendlyName" => "Priorizar CNPJ " . $campo . " " . $numerocampo++ . " ", "Type" => "yesno", "Description" => "Prioriza o envio do CNPJ caso o CPF e CNPJ estejam preenchidos (consulte manual)"], "sacado_alternativo" => ["FriendlyName" => "Nome da Empresa " . $campo . " " . $numerocampo++ . " ", "Type" => "dropdown", "Options" => $custom_fields_clientes, "Description" => "Selecione o campo customizável para substituir o Nome da Empresa " . $opcional . "", "Default" => "Nenhum"], "numeroresidencia" => ["FriendlyName" => "N&uacute;mero da resid&ecirc;ncia " . $campo . " " . $numerocampo++ . " ", "Type" => "dropdown", "Options" => $custom_fields_clientes, "Description" => "Selecione o campo customizável do N&uacute;mero da resid&ecirc;ncia " . $opcional . "", "Default" => "Nenhum"], "bloco-" . $bloco++ => ["Description" => "", "FriendlyName" => "<span style='font-size:15px' class='label label-warning'>Ajustes</span>"], "ajustar" => ["FriendlyName" => "Ajuste Vencimento " . $campo . " " . $numerocampo++ . " ", "Type" => "yesno", "Default" => "yes", "Description" => "Atualiza o vencimento do boleto caso a fatura estiver vencida. " . $recomendavel . ""], "fds" => ["FriendlyName" => "Final de Semana " . $campo . " " . $numerocampo++ . " ", "Type" => "yesno", "Default" => "yes", "Description" => "Garante que a data de vencimento do boleto seja apenas em dias de semana, e não em sábados ou domingos. " . $recomendavel . ""], "dominios" => ["FriendlyName" => "Ajuste Vencimento Dom&iacute;nio " . $campo . " " . $numerocampo++ . " ", "Type" => "yesno", "Description" => "N&atilde;o permitir a atualiza&ccedil;&atilde;o do vencimento boleto, descontos, multa/juros para faturas com dom&iacute;nios."], "cancelartransacao" => ["FriendlyName" => "Cancelar Transa&ccedil;&otilde;es " . $campo . " " . $numerocampo++ . " ", "Type" => "yesno", "Default" => "yes", "Description" => "Cancela a transa&ccedil;&atilde;o antiga caso um novo boleto seja emitido. " . $recomendavel . ""], "destinatario" => ["FriendlyName" => "Destinat&aacute;rio/Pagador " . $campo . " " . $numerocampo++ . " ", "Type" => "dropdown", "Options" => "1,2,3,4,5", "Default" => "5", "Description" => "Consulte as instru&ccedil;&otilde;es do m&oacute;dulo."], "notcliente" => ["FriendlyName" => "Notifica&ccedil;&atilde;o Gerada " . $campo . " " . $numerocampo++ . " ", "Type" => "yesno", "Description" => "Cliente recebe uma notifica&ccedil;&atilde;o da fatura gerada por email via <strong>iugu</strong> " . $naorecomendavel . ""], "notcancelada" => ["FriendlyName" => "Notifica&ccedil;&atilde;o Cancelada " . $campo . " " . $numerocampo++ . " ", "Type" => "yesno", "Description" => "Cliente recebe uma notifica&ccedil;&atilde;o da fatura cancelada por email via <strong>iugu</strong> " . $naorecomendavel . ""], "forcaratualizacao" => ["FriendlyName" => "For&ccedil;ar Atualiza&ccedil;&atilde;o " . $campo . " " . $numerocampo++ . " ", "Type" => "yesno", "Description" => "N&atilde;o permitir que seja gerado um novo boleto caso o valor da fatura seja alterado manualmente via administrador/sistema. " . $naorecomendavel . ""], "bloco-" . $bloco++ => ["Description" => "", "FriendlyName" => "<span style='font-size:15px' class='label label-warning'>Prazos</span>"], "prazovencimento" => ["FriendlyName" => "Prazo Vencimento Boleto " . $campo . " " . $numerocampo++ . " ", "Type" => "text", "Size" => "4", "Description" => "Informe a quantidade de dias a serem somados com a data do vencimento da fatura, exemplo: 1 " . $naorecomendavel . ""], "prazovencida" => ["FriendlyName" => "Prazo Fatura Vencida " . $campo . " " . $numerocampo++ . " ", "Type" => "text", "Size" => "4", "Description" => "Informe a quantidade de dias a serem somados com ao dia corrente, exemplo: 1 " . $naorecomendavel . " "], "bloco-" . $bloco++ => ["Description" => "", "FriendlyName" => "<span style='font-size:15px' class='label label-warning'>Email</span>"], "linkdireto" => ["FriendlyName" => "Link Direto " . $campo . " " . $numerocampo++ . " ", "Type" => "yesno", "Default" => "yes", "Description" => "Exibe nos emails de fatura a linha digit&aacute;vel + link direto ao boleto. Requer o <strong>{\$invoice_payment_link}</strong> nos emails templates. " . $recomendavel . ""], "erroslinkdireto" => ["FriendlyName" => "Ocultar Link Direto " . $campo . " " . $numerocampo++ . " ", "Type" => "yesno", "Default" => "yes", "Description" => "Ocultar link direto em caso de erros. " . $recomendavel . ""], "pdfboleto" => ["FriendlyName" => "Envio PDF por Email " . $campo . " " . $numerocampo++ . " ", "Type" => "dropdown", "Options" => ["Não enviar", "Apenas Boleto em PDF", "Boleto PDF + PDF Original WHMCS"], "Description" => $pdfemail, "Default" => "0"], "bloco-" . $bloco++ => ["Description" => "", "FriendlyName" => "<span style='font-size:15px' class='label label-warning'>Fatura</span>"], "transparente" => ["FriendlyName" => "Link Direto " . $campo . " " . $numerocampo++ . " ", "Boleto Transparente", "Type" => "yesno", "Description" => "Permite que o cliente visualize o boleto diretamente no painel cliente " . $recomendavel . ""], "linhadigitavel" => ["FriendlyName" => "Linha digit&aacute;vel " . $campo . " " . $numerocampo++ . " ", "Type" => "yesno", "Default" => "yes", "Description" => "Exibe na fatura a linha digit&aacute;vel para pagamento online " . $recomendavel . ""], "codbarras" => ["FriendlyName" => "Código de Barras " . $campo . " " . $numerocampo++ . " ", "Type" => "yesno", "Default" => "no", "Description" => "Exibe o código de barras para pagamento online"], "itensfatura" => ["FriendlyName" => "Itens Fatura " . $campo . " " . $numerocampo++ . " ", "Type" => "yesno", "Description" => "Exibe todos os itens da fatura no demonstrativo do boleto."], "redirect" => ["FriendlyName" => "Redirecionar " . $campo . " " . $numerocampo++ . " ", "Type" => "yesno", "Description" => "Possibilita o redirecionamento autom&aacute;tico para o Boleto/Cart&atilde;o ao acessar a fatura/checkout!"], "impresso" => ["FriendlyName" => "Registro Impresso " . $campo . " " . $numerocampo++ . " ", "Type" => "yesno", "Description" => "Registra o ID do boleto ao redirecionar (Opção <strong>Redirecionar</strong> precisa está habilitada/ativa)."], "urlbotao" => ["FriendlyName" => "URL do bot&atilde;o " . $campo . " " . $numerocampo++ . " ", "Type" => "text", "Size" => "50", "Description" => "Insira a URL do bot&atilde;o personalizado, coloque http://"], "alvo" => ["FriendlyName" => "Alvo do Bot&atilde;o/Link " . $campo . " " . $numerocampo++ . " ", "Type" => "dropdown", "Options" => "_self,_blank,_parent,_top", "Description" => "Selecione o alvo do Bot&atilde;o/Link", "Default" => "_blank"], "ativar_obs" => ["FriendlyName" => "Exibir Observa&ccedil;&otilde;es " . $campo . " " . $numerocampo++ . " ", "Type" => "yesno", "Description" => "Exibe as observa&ccedil;&otilde;es na fatura."], "obs" => ["FriendlyName" => "Observa&ccedil;&otilde;es " . $campo . " " . $numerocampo++ . " ", "Type" => "textarea", "Size" => "1", "Description" => "Insira um texto na fatura, Ex: Aceitamos Apenas XYZ. (Permite HTML)"], "bloco-" . $bloco++ => ["Description" => "", "FriendlyName" => "<span style='font-size:15px' class='label label-warning'>PIX e Cartão de Crédito</span>"], "pix" => ["FriendlyName" => "PIX " . $campo . " " . $numerocampo++ . " ", "Type" => "yesno", "Description" => "Permite habilitar o recebimento atrav&eacute;s de PIX Boleto (qrcode + copia e cola). " . $recomendavel . ""], "cartao" => ["FriendlyName" => "Cart&atilde;o de Cr&eacute;dito (sem recorrência) " . $campo . " " . $numerocampo++ . " ", "Type" => "yesno", "Description" => "Permite habilitar o recebimento atrav&eacute;s de cart&atilde;o de cr&eacute;dito. <span class='label label-primary'>Requer Aprovação</span>"], "limitarcartao" => ["FriendlyName" => "Limitar Cart&atilde;o de Cr&eacute;dito " . $campo . " " . $numerocampo++ . " ", "Type" => "yesno", "Description" => "Permite limitar o recebimento de cart&atilde;o de cr&eacute;dito de forma individual por cliente."], "urlbotaocartao" => ["FriendlyName" => "URL do bot&atilde;o " . $campo . " " . $numerocampo++ . " ", "Type" => "text", "Size" => "50", "Description" => "Insira a URL do bot&atilde;o personalizado, coloque http://"], "alvocartao" => ["FriendlyName" => "Alvo do Bot&atilde;o " . $campo . " " . $numerocampo++ . " ", "Type" => "dropdown", "Options" => "_self,_blank,_parent,_top", "Description" => "Selecione o alvo do Bot&atilde;o - PIX ou Cart&atilde;o", "Default" => "_blank"], "ativarcheckout" => ["FriendlyName" => "URL Checkout " . $campo . " " . $numerocampo++ . " ", "Type" => "yesno", "Description" => "Ativa a URL do Checkout (redirecionamento precisa está ativo) ao inv&eacute;s do boleto direto."], "bloco-" . $bloco++ => ["Description" => "", "FriendlyName" => "<span style='font-size:15px' class='label label-warning'>Avisos</span>"], "desativar_avisos" => ["FriendlyName" => "Administrativos " . $campo . " " . $numerocampo++ . " ", "Type" => "yesno", "Description" => "Desabilita Avisos por Email de Pagamento Duplicado."], "usuarioapi" => ["FriendlyName" => "Administrador " . $campo . " " . $numerocampo++ . " ", "Type" => "dropdown", "Options" => $listar_admins, "Description" => "</br>Selecione o usuário administrador para as notificações por email (caso a vers&atilde;o do WHMCS seja v7.2 ou superior n&atilde;o &eacute; necess&aacute;rio configurar este campo).", "Default" => "Nenhum"], "bloco-" . $bloco++ => ["Description" => "", "FriendlyName" => "<span style='font-size:15px' class='label label-warning'>Retorno Automático</span>"], "taxasretorno" => ["FriendlyName" => "Taxas Retorno " . $campo . " " . $numerocampo++ . " ", "Type" => "yesno", "Default" => "yes", "Description" => "Aplicar taxas de intermedia&ccedil;&atilde;o na fatura Paga/Aprovada"], "rtaxas" => ["FriendlyName" => "Taxas/Multa/Juros " . $campo . " " . $numerocampo++ . " ", "Type" => "yesno", "Description" => "Adiciona na fatura paga as taxas/multa/juros quando o boleto for pago."], "datapagamento" => ["FriendlyName" => "Data Pagamento " . $campo . " " . $numerocampo++ . " ", "Type" => "yesno", "Description" => "Captura a data real do pagamento no banco ao inv&eacute;s da data do retorno autom&aacute;tico."], "ativarssl" => ["FriendlyName" => "Ativar SSL Retorno " . $campo . " " . $numerocampo++ . " ", "Type" => "yesno", "Description" => "Ativar Sempre a URL (https://) no retorno autom&aacute;tico (consulte manual)"], "faturaspagas" => ["FriendlyName" => "Faturas Pagas " . $campo . " " . $numerocampo++ . " ", "Type" => "yesno", "Description" => "N&atilde;o permitir pagamentos duplicados em faturas pagas."], "desativar_retorno" => ["FriendlyName" => "Desativar " . $campo . " " . $numerocampo++ . " ", "Type" => "yesno", "Description" => "Desabilita Retorno Autom&aacute;tico (consulte manual) " . $naorecomendavel . ""], "bloco-" . $bloco++ => ["Description" => "", "FriendlyName" => "<span style='font-size:15px' class='label label-warning'>Debug</span>"], "debug" => ["FriendlyName" => "Geral " . $campo . " " . $numerocampo++ . " ", "Type" => "yesno", "Description" => "Ativa o debug do m&oacute;dulo."], "debugretorno" => ["FriendlyName" => "Retorno " . $campo . " " . $numerocampo++ . " ", "Type" => "yesno", "Description" => "Ativa o debug do retorno autom&aacute;tico"], "bloco-" . $bloco++ => ["Description" => "", "FriendlyName" => "<span style='font-size:15px' class='label label-warning'>Sandbox</span>"], "sandbox" => ["FriendlyName" => "Desenvolvimento/Testes " . $campo . " " . $numerocampo++ . " ", "Type" => "yesno", "Description" => "Ativa o ambiente de Testes " . $naoutilize . ""], "tokensandbox" => ["FriendlyName" => "Token Privado Teste " . $campo . " " . $numerocampo++ . " ", "Type" => "text", "Size" => "95", "Description" => "" . $obrigatorio . " <a style=\"text-decoration: underline;\" href=\"https://alia.iugu.com/settings/account/api_integration\" target=\"_blank\"><strong>GERAR</strong></a>"], "notas" => ["FriendlyName" => "Notas", "Type" => "", "Description" => $notas]];
    return $configarray;
}
function iugu_link($params)
{
    global $CONFIG;
    include_once dirname(__FILE__) . "/iugu/textos.php";
    $invoiceItems = WHMCS\Billing\Invoice::find($params["invoiceid"])->items;
    if (!function_exists("ClientsCustomFieldsiugu")) {
        function ClientsCustomFieldsiugu($id, $customfield)
        {
            $data = WHMCS\Database\Capsule::table("tblcustomfields")->where("id", $customfield)->where("type", "client")->first();
            $data = WHMCS\Database\Capsule::table("tblcustomfieldsvalues")->where("fieldid", $data->id)->where("relid", $id)->first();
            return $data->value;
        }
    }
    $habilitarCartao = WHMCS\Database\Capsule::table("tblcustomfields")->where("fieldname", "Iugu Boleto - CC")->where("type", "client")->first();
    $habilitarCartao = ClientsCustomFieldsiugu($params["clientdetails"]["userid"], $habilitarCartao->id);
    $payable_with = ["bank_slip"];
    if ($params["pix"]) {
        $pix = array_push($payable_with, "pix");
    }
    if ($params["cartao"]) {
        $pix = array_push($payable_with, "credit_card");
    }
    $payable_with = implode(",", $payable_with);
    $amount = $params["amount"];
    if (empty($params["limiteminimo"])) {
        $params["limiteminimo"] = "0.00";
    }
    if (empty($params["limite"])) {
        $params["limite"] = "99999.00";
    }
    if (empty($params["isencao"])) {
        $params["isencao"] = "99999.00";
    }
    if (empty($params["taxa_p"])) {
        $params["taxa_p"] = "0.00";
    }
    if (empty($params["taxa_a"])) {
        $params["taxa_a"] = "0.00";
    }
    if (empty($params["prazo"])) {
        $params["prazo"] = "0";
    }
    if (empty($params["multa"])) {
        $params["multa"] = "0";
    }
    if (empty($params["juros"])) {
        $params["juros"] = "0";
    }
    $gateway_limiteminimo = number_format($params["limiteminimo"], 2, ".", "");
    $gateway_limite = number_format($params["limite"], 2, ".", "");
    $gateway_isencao = number_format($params["isencao"], 2, ".", "");
    if ($params["isentar_taxasgerais"] && $params["clientdetails"]["latefeeoveride"]) {
        $params["taxa_p"] = 0;
        $params["taxa_a"] = 0;
    }
    $gateway_taxa_p = $params["taxa_p"];
    $gateway_taxa_a = number_format($params["taxa_a"], 2, ".", "");
    if (!empty($gateway_limite) && $gateway_limite < $amount) {
        $code = "<br />" . $GLOBALS["tr_iugu_1"] . " <b>R\$ " . number_format($gateway_limite, 2, ".", "") . "</b> " . $GLOBALS["tr_iugu_2"] . "";
        $desativa = "s";
    } else {
        if (!empty($gateway_limiteminimo) && $amount < $gateway_limiteminimo) {
            $code = "<br />" . $GLOBALS["tr_iugu_30"] . " <b>R\$ " . number_format($gateway_limiteminimo, 2, ".", "") . "</b> " . $GLOBALS["tr_iugu_31"] . "";
            $desativa = "s";
        } else {
            $taxas = $gateway_taxa_p / 100 * $amount + $gateway_taxa_a;
            if (empty($gateway_isencao)) {
                if ($taxas != "0") {
                    $total = $taxas + $amount + $total_multa_juros;
                    $texto_taxas = "<br />" . $GLOBALS["tr_iugu_3"] . " <strong>R\$ " . $amount . "</strong><br />" . $GLOBALS["tr_iugu_4"] . " <strong>R\$ " . number_format($taxas, 2, ".", "") . "</strong><br />" . $GLOBALS["tr_iugu_5"] . " <strong>R\$ " . number_format($total, 2, ".", "") . "</strong><br />";
                    $link_taxas = "" . $GLOBALS["tr_iugu_4"] . " R\$ " . number_format($taxas, 2, ".", "") . "<br />" . $GLOBALS["tr_iugu_5"] . " R\$ " . number_format($total, 2, ".", "") . "<br />";
                } else {
                    $total = $amount;
                    $texto_taxas = "<br />" . $GLOBALS["tr_iugu_5"] . " <strong>R\$ " . $amount . "</strong><br />";
                    $link_taxas = "" . $GLOBALS["tr_iugu_5"] . " R\$ " . $amount . "</strong><br />";
                }
            } else {
                if ($gateway_isencao < $amount) {
                    $total = $amount;
                    $taxas = "0";
                    $texto_taxas = "<br />" . $GLOBALS["tr_iugu_5"] . " <strong>R\$ " . $amount . "</strong><br />";
                    $link_taxas = "" . $GLOBALS["tr_iugu_5"] . " R\$ " . $amount . "</strong><br />";
                } else {
                    if ($taxas == "0") {
                        $total = $amount;
                        $texto_taxas = "<br />" . $GLOBALS["tr_iugu_5"] . " <strong>R\$ " . $amount . "</strong><br />";
                        $link_taxas = "" . $GLOBALS["tr_iugu_5"] . " R\$ " . $amount . "</strong><br />";
                    } else {
                        $total = $taxas + $amount + $total_multa_juros;
                        $texto_taxas = "<br />" . $GLOBALS["tr_iugu_3"] . " <strong>R\$ " . $amount . "</strong><br />" . $GLOBALS["tr_iugu_4"] . " <strong>R\$ " . number_format($taxas, 2, ".", "") . "</strong><br />" . $GLOBALS["tr_iugu_5"] . " <strong>R\$ " . number_format($total, 2, ".", "") . "</strong><br />";
                        $link_taxas = "" . $GLOBALS["tr_iugu_4"] . " R\$ " . number_format($taxas, 2, ".", "") . "<br />" . $GLOBALS["tr_iugu_5"] . " R\$ " . number_format($total, 2, ".", "") . "<br />";
                    }
                }
            }
        }
    }
    $totalBD = number_format($total, 2, ".", "");
    $total = number_format($total, 2, ".", "");
    $sql_doc = mysql_query("SELECT value FROM tblcustomfieldsvalues WHERE fieldid = '" . $params["doc"] . "' AND relid='" . $params["clientdetails"]["userid"] . "'");
    $row_doc = mysql_fetch_array($sql_doc);
    $sql_num = mysql_query("SELECT value FROM tblcustomfieldsvalues WHERE fieldid = '" . $params["num"] . "' AND relid='" . $params["clientdetails"]["userid"] . "'");
    $row_num = mysql_fetch_array($sql_num);
    $sql_inv = mysql_query("SELECT total,duedate AS value FROM tblinvoices WHERE id='" . $params["invoiceid"] . "'");
    $row_inv = mysql_fetch_array($sql_inv);
    if (basename($_SERVER["PHP_SELF"]) == "viewinvoice.php") {
        $systemURL = $params["systemurl"];
        $invoiceid = $params["invoiceid"];
        $token = substr(strtoupper(hash_hmac("sha512", $invoiceid, "iugu")), 0, 20);
        $html = "<script>\n\$(document).ready(function(){\n\tsetInterval(function(){\n\t\t\$.ajax({\n\t\tdataType: \"JSON\",\n\t\ttype: \"GET\",\n\t\turl: \"" . $systemURL . "/modules/gateways/iugu.php?action=faturas&id=" . $invoiceid . "&token=" . $token . "\",\t\t\n\t\tsuccess: function(data){\n\t\t\tif(data.response == \"1\"){\t\t\t\t\n\t\t\t\tsetTimeout(function(){\n\t\t\t\t\tlocation.reload();\n\t\t\t\t}, 1000);\n\t\t\t}\n\t\t}\n\t});\n\t}, 5000);\n});\n</script>";
    }
    $descricao_fatura = $params["description"];
    $invoice = $params["invoiceid"];
    $userid = $params["clientdetails"]["userid"];
    $db_invoice_items = mysql_query("SELECT * FROM tblinvoiceitems WHERE invoiceid='" . $invoice . "' AND userid='" . $userid . "' ORDER BY id ASC");
    while ($dados = mysql_fetch_array($db_invoice_items)) {
        $db_id = $dados["id"];
        $invoice_items["" . $db_id . ""] = ["description" => $dados["description"], "amount" => $dados["amount"]];
    }
    unset($db_invoice_items);
    unset($dados);
    unset($db_id);
    if (0 < count((int) $invoice_items)) {
        $loop = 1;
        foreach ($invoice_items as $key => $value) {
            $descricao_avancada .= $value["description"] . " - R\$ " . $value["amount"] . " |";
            $loop++;
        }
    } else {
        $descricao_avancada .= $value["description"];
    }
    $descricao_avancada = rtrim($descricao_avancada, "|");
    if ($params["itensfatura"] == "on") {
        $razao = "" . $descricao_fatura . " - " . $descricao_avancada . "";
    } else {
        $razao = $descricao_fatura;
    }
    $link_direto = "<script src=\"" . $params["systemurl"] . "/modules/gateways/iugu/copy.js\"></script>" . $alertas . "" . $texto_taxas . "" . $img . "" . $linha . "" . $img_cartao . "" . html_entity_decode($obs) . "";
    if ($desativa) {
        $code = $code;
    } else {
        if ($params["dettaxas"] && $taxas != "0") {
            $total = $row_inv["total"];
        }
        $item = [];
        $item["description"] = $razao;
        $item["quantity"] = "1";       
        $total = str_replace(".", "", $total); // Remova os pontos do valor
    	$item["price_cents"] = ($total / 100) * 100; // Use %= para atribuir o valor
//		var_dump($item);
	//	exit;
        $itens[] = $item;
        if ($params["dettaxas"] && $taxas != "0") {
            $item = [];
            $item["description"] = str_replace(":", "", $GLOBALS["tr_iugu_4"]);
            $item["quantity"] = "1";
            $taxas = number_format($taxas, 2, ".", "");
            $taxas = str_replace(".", "", $taxas);
            $item["price_cents"] = ($taxas / 100) * 100; // Use %= para atribuir o valor
            $itens[] = $item;
        }
        $data_identificador = date("dmYHis");
        $external_reference = $data_identificador . "-" . $params["invoiceid"];
        $postcode = preg_replace("/[^0-9]/", "", $params["clientdetails"]["postcode"]);
        $postcode = substr($postcode, 0, 8);
        if (strlen($postcode) < 8) {
            $postcode = "04578000";
        }
        $phone = preg_replace("/[^0-9]/", "", $params["clientdetails"]["phonenumber"]);
        $numero = preg_replace("/[^0-9]/", "", $params["clientdetails"]["address1"]);
        $userid = $params["clientdetails"]["userid"];
        if ($params["numeroresidencia"] != "0") {
            $numero_consulta = $params["numeroresidencia"];
            $consulta_numero = mysql_fetch_assoc(mysql_query("SELECT * FROM tblcustomfieldsvalues WHERE fieldid='" . $numero_consulta . "' and relid='" . $userid . "'"));
            $numero = $consulta_numero["value"];
        } else {
            $numero = preg_replace("/[^0-9]/", "", $params["clientdetails"]["address1"]);
        }
        if (empty($numero)) {
            $numero = "S/N";
        }
        $id_sacado_alternativo = $params["sacado_alternativo"];
        $consulta_sacado_alternativo = mysql_fetch_assoc(mysql_query("SELECT * FROM tblcustomfieldsvalues WHERE fieldid='" . $id_sacado_alternativo . "' and relid='" . $userid . "'"));
        $pega_sacado_alternativo = $consulta_sacado_alternativo["value"];
        if (!empty($pega_sacado_alternativo)) {
            $params["clientdetails"]["companyname"] = $pega_sacado_alternativo;
        }
        if (!empty($params["clientdetails"]["companyname"])) {
            $params["clientdetails"]["companyname"] == "" . $params["clientdetails"]["firstname"] . " " . $params["clientdetails"]["lastname"] . "";
        }
        $id_cpf = $params["cpf"];
        $consulta_cpf = mysql_fetch_assoc(mysql_query("SELECT * FROM tblcustomfieldsvalues WHERE fieldid='" . $id_cpf . "' and relid='" . $userid . "'"));
        $pegacpf = $consulta_cpf["value"];
        $cpf_cliente = preg_replace("/[^0-9]/", "", $pegacpf);
        $id_cnpj = $params["cnpj"];
        $consulta_cnpj = mysql_fetch_assoc(mysql_query("SELECT * FROM tblcustomfieldsvalues WHERE fieldid='" . $id_cnpj . "' and relid='" . $userid . "'"));
        $pegacnpj = $consulta_cnpj["value"];
        $cnpj_cliente = preg_replace("/[^0-9]/", "", $pegacnpj);
        if ($params["priorizarcnpj"] == "on") {
            $cpfcnpj_cliente = $cnpj_cliente;
            if (empty($cpfcnpj_cliente)) {
                $cpfcnpj_cliente = $cpf_cliente;
            }
        } else {
            $cpfcnpj_cliente = $cpf_cliente;
            if (empty($cpfcnpj_cliente)) {
                $cpfcnpj_cliente = $cnpj_cliente;
            }
        }
            switch ($params["destinatario"]) {
                case "1":
                    $dados_cliente = "" . $params["clientdetails"]["firstname"] . " " . $params["clientdetails"]["lastname"] . "";
                    break;
                case "2":
                    $dados_cliente = "" . $params["clientdetails"]["companyname"] . "";
                    break;
                case "3":
                    $dados_cliente = "" . $params["clientdetails"]["companyname"] . " - " . $params["clientdetails"]["firstname"] . " " . $params["clientdetails"]["lastname"] . "";
                    break;
                case "4":
                    $dados_cliente = "" . $params["clientdetails"]["companyname"] . " - " . $params["clientdetails"]["firstname"] . "";
                    break;
                case "5":
                    if (strlen($cpfcnpj_cliente) == 11) {
                        $dados_cliente = "" . $params["clientdetails"]["firstname"] . " " . $params["clientdetails"]["lastname"] . "";
                    } else {
                        $dados_cliente = "" . $params["clientdetails"]["companyname"] . "";
                    }
                    break;
                default:
                    if (empty($dados_cliente)) {
                        $dados_cliente = "" . $params["clientdetails"]["firstname"] . " " . $params["clientdetails"]["lastname"] . "";
                    }
            }
                if (0 < $params["diasdesconto"]) {
                    if ($params["percentual"]) {
                        $discount = ["early_payment_discounts" => [["days" => $params["diasdesconto"], "percent" => $params["valordesconto"]]]];
                    } else {
                        $discount = ["early_payment_discounts" => [["days" => $params["diasdesconto"], "value_cents" => $params["valordesconto"]]]];
                    }
                }
		
                $vencimentoFatura = $row_inv["value"];
                if (empty($params["prazovencimento"])) {
                    $params["prazovencimento"] = "0";
                }
		
                if ($params["dominios"] == "on") {
                    $invoice = $params["invoiceid"];
                    $consulta_linhas_fatura = "SELECT * FROM tblinvoiceitems WHERE invoiceid='" . $invoice . "'";
                    $resultado_consulta_linhas_fatura = mysql_query($consulta_linhas_fatura);
                    $l = 0;
                    while ($retconsulta = mysql_fetch_array($resultado_consulta_linhas_fatura)) {
                        if ($retconsulta["type"] == "DomainRegister" || $retconsulta["type"] == "Domain") {
                            $registro++;
                        }
                        $descricao = $retconsulta["description"];
                        $l++;
                        $novo .= $retconsulta;
                        if ($_GET["debuginv"] == "123456") {
                            echo "Debug Linhas da Fatura <b>" . $id . "</b> - Linha <b>(" . $l . ")</b><br><textarea cols=100 readonly=\"readonly\" rows=20>";
                            print_r($retconsulta);
                            echo "</textarea><br>";
                        }
                    }
                }
					
                if (0 < $registro) {
                    $params["ajustar"] = "off";
                }
                if ($params["ajustar"] == "on") {
                    if ($vencimentoFatura < date("Y-m-d")) {
                        if (empty($params["prazovencida"])) {
                            $days = 0;
                        } else {
                            $days = (int) $params["prazovencida"];
                        }
                        if (empty($days)) {
                            $days = 0;
                        }
                        $date = new DateTime("+" . $days . " day");
                        $vencimentoBoleto = $date->format("Y-m-d");
                    } else {
                        $vencimentoBoleto = date("Y-m-d", strtotime($vencimentoFatura) + (int) $params["prazovencimento"] * 24 * 60 * 60);
                    }
                } else {
                    $vencimentoBoleto = date("Y-m-d", strtotime($vencimentoFatura) + (int) $params["prazovencimento"] * 24 * 60 * 60);
                }
		
                if ($params["faturasatraso"] && $vencimentoFatura < date("Y-m-d")) {
                    $textoMulta = "";
                    if (0 < $params["multa"]) {
                        $multa_T = number_format($row_inv["total"] * $params["multa"] / 100, 2, ".", "");
                        $textoMulta = "Multa (" . $params["multa"] . "%) por atraso: R\$ " . number_format($multa_T, 2) . "";
                        $multa = str_replace(".", "", number_format($multa_T, 2));
                    }
					
                    $textoJuros = "";
                    if (0 < $params["juros"]) {
                        $dias_vencido = (strtotime(date("Y-m-d")) - strtotime($vencimentoFatura)) / 86400;
                        $juros = $params["juros"] / 31;
                        $juros_dd_dizima = number_format($juros, 3, ".", "");
                        if ($params["juros"] == "1") {
                            $juros_dd_dizima = "0.04";
                        }
                        $juros_dd = number_format($juros_dd_dizima * $dias_vencido, 1, ".", "");
                        $textoJuros = "Juros diário (" . $params["juros"] . "% ao mês pro rata) - " . $dias_vencido . " dias: R\$ " . number_format($juros_dd, 2) . "";
                        $juros = str_replace(".", "", number_format($juros_dd, 2));
                    }
                    $item = [];
                    if ($juros != "0.00") {
                        $txtComplementar = " + ";
                    }
                    $item["description"] = "" . $textoMulta . "" . $txtComplementar . "" . $textoJuros . "";
                    $item["quantity"] = "1";
                    $item["price_cents"] = $multa + $juros;
                    $itens[] = $item;
                }
                if (empty($params["clientdetails"]["address1"])) {
                    $params["clientdetails"]["address1"] = "Rua";
                }
                if (empty($params["clientdetails"]["address2"])) {
                    $params["clientdetails"]["address2"] = "Centro";
                }
					
                $send = ["email" => $params["clientdetails"]["email"], "due_date" => $vencimentoBoleto, "return_url" => "" . $params["systemurl"] . "/iugu.php?id=" . $params["invoiceid"] . "|paymentsuccess=true", "expired_url" => "" . $params["systemurl"] . "/iugu.php?id=" . $params["invoiceid"] . "|paymentfailed=true", "notification_url" => "" . $params["systemurl"] . "/modules/gateways/callback/iuguboleto.php", "items" => $itens, "ignore_due_email" => $params["notcliente"] == "on" ? false : true, "ignore_canceled_email" => $params["notcancelada"] == "on" ? false : true, "ensure_workday_due_date" => $params["fds"] == "on" ? true : false, "fines" => 0 < $params["multa"] ? true : false, "late_payment_fine" => $params["multa"], "per_day_interest" => 0 < $params["juros"] ? true : false, "per_day_interest_value" => $params["juros"], "expires_in" => 0 < $params["prazo"] ? $params["prazo"] : 0, "bank_slip_extra_due" => 0 < $params["prazo"] ? $params["prazo"] : 0, "payable_with" => $payable_with, "external_reference" => $external_reference, "early_payment_discount" => 0 < $params["diasdesconto"] ? true : false, $discount, "custom_variables" => [["name" => "id-cliente", "value" => $params["clientdetails"]["userid"]], ["name" => "id-fatura", "value" => $params["invoiceid"]]], "payer" => ["cpf_cnpj" => preg_replace("/[^0-9]/", "", $cpfcnpj_cliente), "name" => $dados_cliente, "email" => $params["clientdetails"]["email"], "address" => ["street" => $params["clientdetails"]["address1"], "number" => $numero, "district" => $params["clientdetails"]["address2"], "city" => $params["clientdetails"]["city"], "state" => $params["clientdetails"]["state"], "country" => $params["clientdetails"]["country"], "zip_code" => $postcode]]];
                require_once dirname(__FILE__) . "/iugu/funcoes.php";
                $consultarInvoice = iugu_consultar($params["invoiceid"]);
                require_once dirname(__FILE__) . "/iugu/Iugu.php";
                $token = $params["sandbox"] == "on" ? $params["tokensandbox"] : $params["token"];
                $token = trim($token);
                if ($params["debug"]) {
                    $alertas .= "<b><span style=\"color:red\">" . $GLOBALS["tr_iugu_14"] . "</span></b></br>";
                }
                if ($params["sandbox"]) {
                    $alertas .= "<b><span style=\"color:red\">" . $GLOBALS["tr_iugu_13"] . "</span></b></br>";
                    $requisicao = "<b><span style=\"color:red\">SandBox</span></b>";
                } else {
                    $requisicao = "<b><span style=\"color:green\">Produ&ccedil;&atilde;o</span></b>";
                }
                if ($consultarInvoice) {
                    $tipo_dados = "<b><span style=\"color:red\">Banco de dados</span></b>";
                    if (0 < $registro) {
                        $params["forcaratualizacao"] = "on";
                    }
                    Iugu::setApiKey($token);
                    $consultarStatus = Iugu_Invoice::fetch($consultarInvoice->fatura);
                    if ($consultarStatus["status"] == "expired") {
                        $valor = $consultarInvoice->total;
                        $incremento = "0.01";
                        $total = $valor + $incremento;
                        $total = number_format($total, 2, ".", ".");
                        $canceled = WHMCS\Database\Capsule::table("iugu")->where("fatura", $consultarInvoice->fatura)->update(["total" => $total, "updated_at" => Carbon\Carbon::now()]);
                        logactivity("Fatura Expirada - Cancelamento Boleto ( Invoice ID: " . $consultarInvoice->invoice . " )");
                    }
                    if ($params["forcaratualizacao"] != "on") {
                        $consultarInvoice = iugu_consultar($params["invoiceid"]);
                        $data_atual = strtotime(date("Y-m-d H:i"));
                        $data_fatura = strtotime($consultarInvoice->expiracao . " 23:59");
                        $diferenca = ($data_atual - $data_fatura) / 86400;
                        $diferenca = ceil($diferenca);
                        if ($totalBD != $consultarInvoice->total) {
                            $forcar_atualizacao = 1;
                        } else {
                            $forcar_atualizacao = 0;
                        }
                        if (0 < $diferenca || 0 < $forcar_atualizacao) {
                            $atualiza_vencimento = "s";
                            $data = WHMCS\Database\Capsule::table("iugu")->where("fatura", $consultarInvoice->fatura)->update(["bank_slip_status" => "canceled", "updated_at" => Carbon\Carbon::now()]);
                            if ($params["cancelartransacao"] == "on") {
                                Iugu::setApiKey($token);
                                $consultar = Iugu_Invoice::fetch($consultarInvoice->fatura);
                                $consultar->cancel();
                                if ($consultar->status == "canceled") {
                                    $data = WHMCS\Database\Capsule::table("iugu")->where("fatura", $consultarInvoice->fatura)->update(["bank_slip_status" => "canceled", "updated_at" => Carbon\Carbon::now()]);
                                    logactivity("Transa&ccedil;&atilde;o " . $consultarInvoice->fatura . " Cancelada na iugu ( Invoice ID: " . $consultarInvoice->invoice . " )");
                                }
                            }
                        }
                    }
                }
                if ($atualiza_vencimento == "s") {
                    $consultarInvoice = NULL;
                }
                if ($consultarInvoice == NULL) {
                    if (empty($token)) {
                        $token = "TOKEN NÃO INFORMADO!";
                    }
                    Iugu::setApiKey($token);
                    $criar = Iugu_Invoice::create($send);
					//var_dump($criar);
                    //exit;
                    foreach ($criar->errors as $k => $v) {
                        if ($k == "payer.cpf_cnpj") {
                            $k = "CPF/CNPJ " . $v[0] . "";
                            $v[0] = $GLOBALS["tr_iugu_22"];
                        }
                        if ($k == "payer.name") {
                            $k = "Nome/Empresa " . $v[0] . "";
                            $v[0] = "Favor informar o nome do cliente/empresa.";
                        }
                        if ($k == "payer.address.number") {
                            $k = "Número " . $v[0] . "";
                            $v[0] = "Favor informar o número do endereço.";
                        }
                        if ($k == "payer.address.zip_code") {
                            $k = "CEP " . $v[0] . "";
                            $v[0] = "Favor informar o CEP do cliente.";
                        }
                        if ($k == "due_date") {
                            $k = "Vencimento Boleto está <b>" . fromMySQLDate($vencimentoBoleto) . "</b>";
                            $v[0] = "Não é possível gerar o boleto com vencimento inferior a <b>" . date("d/m/Y") . "</b>.";
                        }
                        $erros .= "<li>" . $k . "= " . $v[0] . "</li>";
                    }
                    if ($criar->errors == "Unauthorized") {
                        $erros .= "<li>Token não informado ou inválido!</li>";
                    }
                    $code = "<br><b><span style=\"color:red\">" . $GLOBALS["tr_iugu_7"] . "</span></b></br></br> " . $GLOBALS["tr_iugu_10"] . " <b>" . $erros . "</b></br>" . $GLOBALS["tr_iugu_8"] . "";
                    $localizacao_ar = basename($_SERVER["PHP_SELF"]);
                    if ($params["erroslinkdireto"] == "on" && $localizacao_ar != "viewinvoice.php") {
                        $code = "";
                    }
                    $responseIugu = json_encode((int) $criar);
                    $attributes = (int) json_decode(str_replace("\\u0000*\\u0000", "", $responseIugu));
                    $attributes = (int) $attributes["_attributes"];
                    $respostaIugu = json_encode($attributes);
                    $envios = json_encode($send);
                    if (empty($params["prazo"])) {
                        $params["prazo"] = 0;
                    }
                    $vencimento_ajustado = date("Y-m-d", strtotime($vencimentoBoleto) + (int) $params["prazo"] * 24 * 60 * 60);
					
                    if ($criar->id) {
                        iugu_inserir($params["invoiceid"], $criar->id, $criar->due_date, $vencimento_ajustado, $criar->external_reference, $totalBD, $criar->payable_with, $envios, $respostaIugu, $criar->secure_id, $criar->secure_url, $criar->account_id, $criar->bank_slip->digitable_line, $criar->bank_slip->barcode_data, $criar->bank_slip->barcode, $criar->bank_slip->bank_slip_status, $criar->pix->qrcode, $criar->pix->qrcode_text, $criar->pix->status);
                    }
                }
                $consultarInvoice = iugu_consultar($params["invoiceid"]);
                if ($consultarInvoice) {
                    $localizacao_ar = basename($_SERVER["PHP_SELF"]);
                    if ($params["linhadigitavel"]) {
                        $linhaBoleto = preg_replace("/[^0-9]/", "", $consultarInvoice->digitable_line);
                        $linha = "" . $GLOBALS["tr_iugu_11"] . "<input id=\"linhadigitavel\" class=\"btn btn-default btn-copy js-tooltip js-copy\" data-toggle=\"tooltip\" data-placement=\"bottom\" data-copy=\"" . $linhaBoleto . "\" title=\"Copiar\" readonly=\"true\" type=\"text\" size=\"" . strlen($consultarInvoice->digitable_line) . "\" style=\"font-size: 10px\" value=\"" . $consultarInvoice->digitable_line . "\">";
                    }
                    if (!$_GET["paymentsuccess"] && $params["codbarras"]) {
                        $barcode = curlCall($consultarInvoice->barcode, $postfields, $options);
                        $responseBarcode = (int) json_decode($barcode, true);
                        if ($responseBarcode["message"] == "invoice_id invalido") {
                            $linha .= "";
                        } else {
                            $linha .= "<img src=\"" . $consultarInvoice->barcode . "\" style=\"cursor:hand\" border=\"0\">";
                        }
                    }
                    if ($params["transparente"] == "on") {
                        $url_retorno = $params["systemurl"];
                        $verificar_barra = substr($url_retorno, -1);
                        $barra = $verificar_barra == "/" ? "" : "/";
                        if ($params["ativarssl"] == "on") {
                            $url_retorno = str_replace("http://", "https://", $params["systemurl"]);
                        }
                        $url_transparente = "" . $url_retorno . "" . $barra . "boletoiugu.php?token=" . $consultarInvoice->fatura . "";
                        $linkBoleto = $url_transparente;
                    } else {
                        $linkBoleto = "" . $consultarInvoice->secure_url . ".pdf";
                    }
                    if ($params["urlbotao"]) {
                        $img .= "</br><a href=\"" . $linkBoleto . "\" title=\"" . $GLOBALS["tr_iugu_15"] . "\" alt=\"" . $GLOBALS["tr_iugu_15"] . "\" target=\"" . $params["alvo"] . "\"><img src=\"" . $params["urlbotao"] . "\" style=\"cursor:hand\" border=\"0\"></a>";
                    } else {
                        $img .= "</br><input type=\"button\" value=\"" . $GLOBALS["tr_iugu_15"] . "\" onClick=\"window.location='" . $linkBoleto . "'\" />";
                    }
                    if ($params["urlbotaocartao"]) {
                        $img_cartao = "</br></br><a href=\"" . $consultarInvoice->secure_url . "\" title=\"" . $GLOBALS["tr_iugu_32"] . "\" alt=\"" . $GLOBALS["tr_iugu_32"] . "\" target=\"" . $params["alvocartao"] . "\"><img src=\"" . $params["urlbotaocartao"] . "\" style=\"cursor:hand\" border=\"0\"></a>";
                    } else {
                        $img_cartao = "</br></br><input type=\"button\" value=\"" . $GLOBALS["tr_iugu_32"] . "\" onClick=\"window.location='" . $consultarInvoice->secure_url . "'\" />";
                    }
                    if ($params["ativar_obs"] == "on") {
                        $observacoes = $params["obs"];
                        $obs = empty($observacoes) ? "" : "</br>" . $observacoes . "";
                    }
                    if ($params["destaxas"]) {
                        $texto_taxas = "";
                    }
                    if (!$params["cartao"]) {
                        $img_cartao = "";
                    }
                    if ($params["limitarcartao"] == "on" && !$habilitarCartao) {
                        $img_cartao = "";
                    }
                    $code = "<script src=\"" . $params["systemurl"] . "/modules/gateways/iugu/copy.js\"></script>" . $alertas . "" . $texto_taxas . "" . $img . "" . $linha . "" . $img_cartao . "" . html_entity_decode($obs) . "";
                    if ($_GET["redirect"]) {
                        header("Location: " . $linkBoleto . "");
                    }
                    if ($params["redirect"]) {
                        if ($params["impresso"] == "on") {
                            $chave = substr(strtoupper(md5(date("dmYHis"))), 0, 10);
                            $gatewaymodule = "iugu";
                            addInvoicePayment($params["invoiceid"], "" . $GLOBALS["tr_iugu_6"] . " " . $chave . "", "0.00", "0.00", $gatewaymodule, true, "");
                        }
                        if ($localizacao_ar == "viewinvoice.php" || $localizacao_ar == "cart.php" || $localizacao_ar == "clientarea.php") {
                            if (!$params["ativarcheckout"]) {
                                header("Location: " . $linkBoleto . "");
                            } else {
                                header("Location: " . $consultarInvoice->secure_url . "");
                            }
                        }
                    }
                    if ($params["linkdireto"] == "on" && $localizacao_ar != "viewinvoice.php") {
                        require dirname(__FILE__) . "/iugu/linkdireto.php";
                        require dirname(__FILE__) . "/iugu/linkdiretocartao.php";
                        if (empty($link_direto)) {
                            $link_direto = "" . $GLOBALS["tr_iugu_16"] . " " . fromMySQLDate($consultarInvoice->due_date) . "<br /> " . $link_taxas . " " . $GLOBALS["tr_iugu_17"] . " " . $consultarInvoice->digitable_line . "<br />" . $GLOBALS["tr_iugu_18"] . " <a href=\"" . $linkBoleto . "\" title=\"" . $GLOBALS["tr_iugu_15"] . "\" alt=\"" . $GLOBALS["tr_iugu_15"] . "\" target=\"" . $params["alvo"] . "\">" . $GLOBALS["tr_iugu_19"] . "</a>";
                            $link_direto_cartao = "</br>" . $GLOBALS["tr_iugu_32"] . " <a href=\"" . $consultarInvoice->secure_url . "\" title=\"" . $GLOBALS["tr_iugu_32"] . "\" alt=\"" . $GLOBALS["tr_iugu_32"] . "\" target=\"" . $params["alvocartao"] . "\">" . $GLOBALS["tr_iugu_33"] . "</a>";
                        }
                        if (!$params["cartao"]) {
                            $link_direto_cartao = "";
                        }
                        $code = "" . $link_direto . "" . $link_direto_cartao . "";
                    }
                }
                $localizacao_ar = basename($_SERVER["PHP_SELF"]);
                if ($params["debug"] == "on" && $localizacao_ar == "viewinvoice.php") {
                    $params["impresso"] = "";
                    $params["redirect"] = "";
                    $gatewaymodule = "iugu";
                    $gateway = getGatewayVariables($gatewaymodule);
                    if ($_SESSION["adminid"]) {
                        echo "<script type=\"text/javascript\">\n\t\tfunction mostra(id) {\n\t\t\tif(document.getElementById(id).style.display==\"none\") {\n\t\t\t\tdocument.getElementById(id).style.display = \"inline\";\n\t\t\t\tdocument.getElementById(id + \"_span\").innerHTML= \"[-]\";\n\t\t\t}\n\t\t\telse {\n\t\t\t\tdocument.getElementById(id).style.display = \"none\";\n\t\t\t\tdocument.getElementById(id + \"_span\").innerHTML= \"[+]\";\n\t\t\t}\n\t\t}\n\t\t</script>";
                        echo "\n\t\t<center><h3><a href=\"javascript:void(0)\" title=\"Exibir/Ocultar Debug\" alt=\"Exibir/Ocultar Debug\" onclick=\"javascript: mostra('iugu');\"> Debug Ativo <span id=\"iugu_span\">[+]</span></a></h3></center>\n\t\t<div id=\"iugu\" style=\"display: none;\"> 1- Configura&ccedil;&otilde;es M&oacute;dulo iugu<br><textarea readonly=\"readonly\" rows=\"5\" cols=\"100\">" . print_r($gateway, true) . "</textarea><br>";
                        echo "2- Dados Gerais<br><textarea readonly=\"readonly\" rows=\"5\" cols=\"100\">" . print_r($params, true) . "</textarea><br>";
                        if ($consultarInvoice->created_at) {
                            $created = explode(" ", $consultarInvoice->created_at);
                            $createdAt = "- <b>" . fromMySQLDate($consultarInvoice->created_at) . " às " . $created[1] . "</b>";
                        }
                        echo "3- Dados Locais " . $createdAt . "<br><textarea readonly=\"readonly\" rows=\"5\" cols=\"100\">" . print_r($consultarInvoice, true) . "</textarea><br>";
                        if ($consultarInvoice->send) {
                            $json = json_decode($consultarInvoice->send);
                        } else {
                            $json = $send;
                            $tipo_dados = "<b><span style=\"color:green\">OnLine</span></b>";
                        }
                        echo "4- Requisi&ccedil;&atilde;o Enviada para iugu (" . $requisicao . ") - (" . $tipo_dados . ")<br><textarea readonly=\"readonly\" rows=\"5\" cols=\"100\">" . print_r($json, true) . "</textarea><br>";
                        if ($consultarInvoice->response) {
                            $resposta = json_decode($consultarInvoice->response);
                        } else {
                            $resposta = $criar;
                        }
                        echo "5- Resposta (" . $tipo_dados . ") <br><textarea readonly=\"readonly\" rows=\"4\" cols=\"100\">" . print_r($resposta, true) . "</textarea><br>";
                        echo "</div>";
                        $alertas .= "<b><span style=\"color:red\">" . $GLOBALS["tr_iugu_14"] . "</span></b></br>";
                    }
                }
    }
    return "" . $html . "" . $code . "";
}

?>