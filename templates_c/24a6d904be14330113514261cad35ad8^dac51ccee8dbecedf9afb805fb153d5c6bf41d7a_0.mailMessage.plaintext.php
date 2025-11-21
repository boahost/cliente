<?php
/* Smarty version 3.1.48, created on 2025-11-20 17:07:29
  from 'mailMessage:plaintext' */

/* @var Smarty_Internal_Template $_smarty_tpl */
if ($_smarty_tpl->_decodeProperties($_smarty_tpl, array (
  'version' => '3.1.48',
  'unifunc' => 'content_691f75015a56f5_69178526',
  'has_nocache_code' => false,
  'file_dependency' => 
  array (
    'dac51ccee8dbecedf9afb805fb153d5c6bf41d7a' => 
    array (
      0 => 'mailMessage:plaintext',
      1 => 1763669249,
      2 => 'mailMessage',
    ),
  ),
  'includes' => 
  array (
  ),
),false)) {
function content_691f75015a56f5_69178526 (Smarty_Internal_Template $_smarty_tpl) {
?>Olá, <?php echo $_smarty_tpl->tpl_vars['client_name']->value;?>
,



OBRIGADO POR SER UM CLIENTE ESPECIAL DA BOAHOST!  



Seus dados de acesso são:


Seu login: <?php echo $_smarty_tpl->tpl_vars['client_email']->value;?>

Sua senha: (Escolhida no momento do cadastrado)}
Central do Cliente: <?php echo $_smarty_tpl->tpl_vars['whmcs_url']->value;?>
clientarea.php


Esqueceu sua senha? https://boahost.com.br/cliente/pwreset.php<?php }
}
