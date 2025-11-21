<?php
/* Smarty version 3.1.48, created on 2025-11-20 08:31:36
  from 'mailMessage:plaintext' */

/* @var Smarty_Internal_Template $_smarty_tpl */
if ($_smarty_tpl->_decodeProperties($_smarty_tpl, array (
  'version' => '3.1.48',
  'unifunc' => 'content_691efc1876b929_10833792',
  'has_nocache_code' => false,
  'file_dependency' => 
  array (
    'dac51ccee8dbecedf9afb805fb153d5c6bf41d7a' => 
    array (
      0 => 'mailMessage:plaintext',
      1 => 1763638296,
      2 => 'mailMessage',
    ),
  ),
  'includes' => 
  array (
  ),
),false)) {
function content_691efc1876b929_10833792 (Smarty_Internal_Template $_smarty_tpl) {
?>Seu Ticket de Suporte <?php echo $_smarty_tpl->tpl_vars['ticket_id']->value;?>
 foi atualizado pelo departamento "<?php echo $_smarty_tpl->tpl_vars['ticket_department']->value;?>
" com a seguinte resposta:


Mensagem: <?php echo $_smarty_tpl->tpl_vars['ticket_message']->value;?>



Status: <?php echo $_smarty_tpl->tpl_vars['ticket_status']->value;?>



Caso tenha dúvidas, responda ou abra um abra um ticket de suporte através da área do cliente <?php echo $_smarty_tpl->tpl_vars['ticket_link']->value;?>



<?php echo $_smarty_tpl->tpl_vars['signature']->value;?>



 <?php }
}
