<?php
/* Smarty version 3.1.48, created on 2025-11-20 08:19:47
  from 'mailMessage:plaintext' */

/* @var Smarty_Internal_Template $_smarty_tpl */
if ($_smarty_tpl->_decodeProperties($_smarty_tpl, array (
  'version' => '3.1.48',
  'unifunc' => 'content_691ef953aa5880_02997247',
  'has_nocache_code' => false,
  'file_dependency' => 
  array (
    'dac51ccee8dbecedf9afb805fb153d5c6bf41d7a' => 
    array (
      0 => 'mailMessage:plaintext',
      1 => 1763637587,
      2 => 'mailMessage',
    ),
  ),
  'includes' => 
  array (
  ),
),false)) {
function content_691ef953aa5880_02997247 (Smarty_Internal_Template $_smarty_tpl) {
?>Recentemente foi solicitado o reset da sua senha em nosso painel do cliente. Caso você não tenha solicitado, basta ignorar esse email.Para resetar sua senha, por gentileza visite ou cole em seu navegador o link:


<?php echo $_smarty_tpl->tpl_vars['reset_password_url']->value;?>



Após você visitar o link informe uma nova senha e confirme os dados.


Observação: Esse link é válido por 2 horas.


<?php echo $_smarty_tpl->tpl_vars['signature']->value;
}
}
