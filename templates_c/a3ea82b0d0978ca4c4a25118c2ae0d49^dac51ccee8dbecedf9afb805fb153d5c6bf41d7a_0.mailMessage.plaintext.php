<?php
/* Smarty version 3.1.48, created on 2025-10-31 16:36:06
  from 'mailMessage:plaintext' */

/* @var Smarty_Internal_Template $_smarty_tpl */
if ($_smarty_tpl->_decodeProperties($_smarty_tpl, array (
  'version' => '3.1.48',
  'unifunc' => 'content_69050fa633d5c4_13400595',
  'has_nocache_code' => false,
  'file_dependency' => 
  array (
    'dac51ccee8dbecedf9afb805fb153d5c6bf41d7a' => 
    array (
      0 => 'mailMessage:plaintext',
      1 => 1761939366,
      2 => 'mailMessage',
    ),
  ),
  'includes' => 
  array (
  ),
),false)) {
function content_69050fa633d5c4_13400595 (Smarty_Internal_Template $_smarty_tpl) {
?>A fatura para renovar um domínio foi pago com sucesso mas o cadastro no sistema apresentou falha e não foi cadastrado.





Detalhes da Renovação:



Cliente ID: <?php echo $_smarty_tpl->tpl_vars['client_id']->value;?>



Domínio ID: <?php echo $_smarty_tpl->tpl_vars['domain_id']->value;?>

 Nome do domínio: <?php echo $_smarty_tpl->tpl_vars['domain_name']->value;?>

 Erro: <?php echo $_smarty_tpl->tpl_vars['error_msg']->value;?>







<?php echo $_smarty_tpl->tpl_vars['whmcs_admin_link']->value;
}
}
