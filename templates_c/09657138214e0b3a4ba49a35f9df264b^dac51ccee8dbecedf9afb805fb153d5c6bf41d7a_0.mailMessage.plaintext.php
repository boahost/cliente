<?php
/* Smarty version 3.1.48, created on 2025-11-10 18:23:15
  from 'mailMessage:plaintext' */

/* @var Smarty_Internal_Template $_smarty_tpl */
if ($_smarty_tpl->_decodeProperties($_smarty_tpl, array (
  'version' => '3.1.48',
  'unifunc' => 'content_691257c38fbfb3_06757227',
  'has_nocache_code' => false,
  'file_dependency' => 
  array (
    'dac51ccee8dbecedf9afb805fb153d5c6bf41d7a' => 
    array (
      0 => 'mailMessage:plaintext',
      1 => 1762809795,
      2 => 'mailMessage',
    ),
  ),
  'includes' => 
  array (
  ),
),false)) {
function content_691257c38fbfb3_06757227 (Smarty_Internal_Template $_smarty_tpl) {
?>Prezado(a) Sr(a). <?php echo $_smarty_tpl->tpl_vars['client_name']->value;?>
,


Esta é uma notificação de que o seu serviço já não está suspenso. Os detalhes desta suspensão estão abaixo:


Produto/Serviço: <?php echo $_smarty_tpl->tpl_vars['service_product_name']->value;?>

<?php if ($_smarty_tpl->tpl_vars['service_domain']->value) {?>Domínio: <?php echo $_smarty_tpl->tpl_vars['service_domain']->value;?>

<?php }?>Montante: <?php echo $_smarty_tpl->tpl_vars['service_recurring_amount']->value;?>

Data de Vencimento: <?php echo $_smarty_tpl->tpl_vars['service_next_due_date']->value;
}
}
