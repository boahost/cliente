<?php
/* Smarty version 3.1.48, created on 2025-10-30 13:18:51
  from 'mailMessage:plaintext' */

/* @var Smarty_Internal_Template $_smarty_tpl */
if ($_smarty_tpl->_decodeProperties($_smarty_tpl, array (
  'version' => '3.1.48',
  'unifunc' => 'content_69038febd5ca66_58974699',
  'has_nocache_code' => false,
  'file_dependency' => 
  array (
    'dac51ccee8dbecedf9afb805fb153d5c6bf41d7a' => 
    array (
      0 => 'mailMessage:plaintext',
      1 => 1761841131,
      2 => 'mailMessage',
    ),
  ),
  'includes' => 
  array (
  ),
),false)) {
function content_69038febd5ca66_58974699 (Smarty_Internal_Template $_smarty_tpl) {
?>Olá, <?php echo $_smarty_tpl->tpl_vars['client_name']->value;?>
,



DOMINIO EXPIRADO



<?php if ($_smarty_tpl->tpl_vars['days_until_expiry']->value) {?>Os domínios listados abaixo vão expirar nos próximos <?php echo $_smarty_tpl->tpl_vars['days_until_expiry']->value;?>
 dias. <?php } else { ?>Os domínios listados abaixo vão expirar em <?php echo $_smarty_tpl->tpl_vars['domain_days_until_expiry']->value;?>
 dias. Renove agora antes que seja tarde demais...<?php }?>


<?php if ($_smarty_tpl->tpl_vars['expiring_domains']->value) {
$_from = $_smarty_tpl->smarty->ext->_foreach->init($_smarty_tpl, $_smarty_tpl->tpl_vars['expiring_domains']->value, 'domain');
$_smarty_tpl->tpl_vars['domain']->do_else = true;
if ($_from !== null) foreach ($_from as $_smarty_tpl->tpl_vars['domain']->value) {
$_smarty_tpl->tpl_vars['domain']->do_else = false;
echo $_smarty_tpl->tpl_vars['domain']->value['name'];?>
 - <?php echo $_smarty_tpl->tpl_vars['domain']->value['nextduedate'];?>
 (<?php echo $_smarty_tpl->tpl_vars['domain']->value['days'];?>
 Dias) <?php
}
$_smarty_tpl->smarty->ext->_foreach->restore($_smarty_tpl, 1);
} else {
echo $_smarty_tpl->tpl_vars['domain_name']->value;?>
 - <?php echo $_smarty_tpl->tpl_vars['domain_next_due_date']->value;?>
 (<?php echo $_smarty_tpl->tpl_vars['domain_days_until_nextdue']->value;?>
 Dias)<?php }?>


Você pode visualizar seu histórico financeiro a qualquer momento <?php echo $_smarty_tpl->tpl_vars['whmcs_url']->value;?>
clientarea.php<?php }
}
