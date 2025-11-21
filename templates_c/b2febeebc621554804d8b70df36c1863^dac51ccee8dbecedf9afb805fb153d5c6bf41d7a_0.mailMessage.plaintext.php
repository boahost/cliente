<?php
/* Smarty version 3.1.48, created on 2025-02-03 11:21:19
  from 'mailMessage:plaintext' */

/* @var Smarty_Internal_Template $_smarty_tpl */
if ($_smarty_tpl->_decodeProperties($_smarty_tpl, array (
  'version' => '3.1.48',
  'unifunc' => 'content_67a0d0df94ff87_03696590',
  'has_nocache_code' => false,
  'file_dependency' => 
  array (
    'dac51ccee8dbecedf9afb805fb153d5c6bf41d7a' => 
    array (
      0 => 'mailMessage:plaintext',
      1 => 1738592479,
      2 => 'mailMessage',
    ),
  ),
  'includes' => 
  array (
  ),
),false)) {
function content_67a0d0df94ff87_03696590 (Smarty_Internal_Template $_smarty_tpl) {
?>Olá, <?php echo $_smarty_tpl->tpl_vars['client_name']->value;?>
,



ACONSELHAMOS QUE GUARDE ESTA MENSAGEM E LEIA ATENTAMENTE TODAS AS INFORMAÇÕES



Sua conta de hospedagem para o domínio: <?php echo $_smarty_tpl->tpl_vars['service_domain']->value;?>
 foi criada e está pronta para o uso! As informações abaixo devem ser cuidadosamente guardadas pois permitirão o acesso total à sua conta, ao seu site, e-mails e demais serviços.


Se você solicitou o registro de um domínio no seu pedido, lembre-se que o seu domínio não estará imediatamente visível na internet. Existe um processo automático chamado propagação de DNS que poderá levar até 4 horas para ser completado.


Informações sobre a Conta: 
Plano: <?php echo $_smarty_tpl->tpl_vars['service_product_name']->value;?>

Domínio: <?php echo $_smarty_tpl->tpl_vars['service_domain']->value;?>



Acesso ao Painel de Controle (Plesk): 
Seu login: <?php echo $_smarty_tpl->tpl_vars['service_username']->value;?>

Sua senha: <?php echo $_smarty_tpl->tpl_vars['service_password']->value;?>

Host FTP: ftp.<?php echo $_smarty_tpl->tpl_vars['service_domain']->value;?>


A URL do Painel de Controle Plesk: https://painel.boahost.com.br




Informações do Servidor e DNS: 
Caso esteja utilizando um domínio já existente, você precisará atualizar os servidor DNS para apontar para os nomes de servidores listados abaixo:


Servidor DNS 1: ns1.boahost.srv.br
Servidor DNS 2: ns2.boahost.srv.br


 


Acesso ao WEBMAIL: 
Após a propagação do domínio, você poderá acessar o seu painel (Plesk) e criar novas contas de e-mail no menu "E-mail". Após isso, você poderá acessar o seu e-mail:



https://email.boahost.net/    Ou https://webmail.boahost.net


Caso queira utilizar o servidor de e-mail fora da hospedagem, você poderá utilizar as seguintes portas SSL/TLS


SMTP: smtp-imap.jtla.com.br (SSL: 465 / TLS: 587) 
IMAP: smtp-imap.jtla.com.br (SSL: 993 / Sem criptografia: 143) 
POP: smtp-imap.jtla.com.br (SSL: 995 / Sem criptografia: 110)


Atenção: configure o ID técnico da <?php echo $_smarty_tpl->tpl_vars['company_name']->value;?>
 nas "Informações sobre os contatos" em "Manutenção administrativa" de seu domínio (na mesma página onde você configura os servidores DNS em sua conta no Registro.br). Para configurar utilize o ID técnico: JOAJU162


Configurando o nosso ID, poderemos verificar se os seus servidores DNS foram configurados corretamente e efetuar qualquer manutenção. Esta opção só é válida para domínios nacionais registrados junto ao Registro.br.<?php }
}
