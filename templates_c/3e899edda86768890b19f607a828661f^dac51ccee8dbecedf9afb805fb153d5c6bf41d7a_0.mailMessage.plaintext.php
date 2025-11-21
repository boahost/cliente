<?php
/* Smarty version 3.1.48, created on 2025-11-17 13:54:45
  from 'mailMessage:plaintext' */

/* @var Smarty_Internal_Template $_smarty_tpl */
if ($_smarty_tpl->_decodeProperties($_smarty_tpl, array (
  'version' => '3.1.48',
  'unifunc' => 'content_691b535549ed04_53761460',
  'has_nocache_code' => false,
  'file_dependency' => 
  array (
    'dac51ccee8dbecedf9afb805fb153d5c6bf41d7a' => 
    array (
      0 => 'mailMessage:plaintext',
      1 => 1763398485,
      2 => 'mailMessage',
    ),
  ),
  'includes' => 
  array (
  ),
),false)) {
function content_691b535549ed04_53761460 (Smarty_Internal_Template $_smarty_tpl) {
?>Prezado(a) Sr(a). <?php echo $_smarty_tpl->tpl_vars['client_name']->value;?>
,


Estamos notificando você pois o status do ticket #<?php echo $_smarty_tpl->tpl_vars['ticket_id']->value;?>
 foi alterado para fechado, pois não recebemos uma resposta sua em <?php echo $_smarty_tpl->tpl_vars['ticket_auto_close_time']->value;?>
 horas.





Detalhes do Ticket



Assunto: <?php echo $_smarty_tpl->tpl_vars['ticket_subject']->value;?>

 Departmento: <?php echo $_smarty_tpl->tpl_vars['ticket_department']->value;?>

 Prioridade: <?php echo $_smarty_tpl->tpl_vars['ticket_priority']->value;?>

 Status: <?php echo $_smarty_tpl->tpl_vars['ticket_status']->value;?>







Se ainda houver dúvidas ou problemas, apenas <?php echo $_smarty_tpl->tpl_vars['ticket_link']->value;?>



<?php echo $_smarty_tpl->tpl_vars['signature']->value;
}
}
