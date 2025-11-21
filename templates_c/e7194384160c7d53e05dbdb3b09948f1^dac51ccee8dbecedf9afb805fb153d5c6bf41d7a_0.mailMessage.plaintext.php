<?php
/* Smarty version 3.1.48, created on 2025-11-20 20:44:58
  from 'mailMessage:plaintext' */

/* @var Smarty_Internal_Template $_smarty_tpl */
if ($_smarty_tpl->_decodeProperties($_smarty_tpl, array (
  'version' => '3.1.48',
  'unifunc' => 'content_691fa7faa514a9_77989785',
  'has_nocache_code' => false,
  'file_dependency' => 
  array (
    'dac51ccee8dbecedf9afb805fb153d5c6bf41d7a' => 
    array (
      0 => 'mailMessage:plaintext',
      1 => 1763682298,
      2 => 'mailMessage',
    ),
  ),
  'includes' => 
  array (
  ),
),false)) {
function content_691fa7faa514a9_77989785 (Smarty_Internal_Template $_smarty_tpl) {
if ($_smarty_tpl->tpl_vars['newTicket']->value) {?>
Ticket #<?php echo $_smarty_tpl->tpl_vars['whmcs_admin_url']->value;?>
supporttickets.php?action=viewticket&id=<?php echo $_smarty_tpl->tpl_vars['ticket_id']->value;?>
 foi aberto por <?php echo $_smarty_tpl->tpl_vars['changer']->value;?>
.


Cliente: <?php echo $_smarty_tpl->tpl_vars['client_name']->value;
if ($_smarty_tpl->tpl_vars['client_id']->value) {?> #<?php echo $_smarty_tpl->tpl_vars['client_id']->value;
}?>
 Departamento: <?php echo $_smarty_tpl->tpl_vars['ticket_department']->value;?>

 Assunto: <?php echo $_smarty_tpl->tpl_vars['ticket_subject']->value;?>

 Prioridade: <?php echo $_smarty_tpl->tpl_vars['ticket_priority']->value;?>



<?php echo $_smarty_tpl->tpl_vars['newTicket']->value;?>

<?php } else { ?>
Ticket #<?php echo $_smarty_tpl->tpl_vars['whmcs_admin_url']->value;?>
supporttickets.php?action=viewticket&id=<?php echo $_smarty_tpl->tpl_vars['ticket_id']->value;?>
 <?php if ($_smarty_tpl->tpl_vars['newReply']->value || $_smarty_tpl->tpl_vars['newNote']->value) {?>teve uma nova <?php if ($_smarty_tpl->tpl_vars['newReply']->value) {?>resposta<?php } else { ?>nota<?php }?> postador por<?php } else { ?>foi atualizada por<?php }?> <?php echo $_smarty_tpl->tpl_vars['changer']->value;?>
.


<?php if ($_smarty_tpl->tpl_vars['changes']->value) {
$_from = $_smarty_tpl->smarty->ext->_foreach->init($_smarty_tpl, $_smarty_tpl->tpl_vars['changes']->value, 'change');
$_smarty_tpl->tpl_vars['change']->do_else = true;
if ($_from !== null) foreach ($_from as $_smarty_tpl->tpl_vars['change']->key => $_smarty_tpl->tpl_vars['change']->value) {
$_smarty_tpl->tpl_vars['change']->do_else = false;
$__foreach_change_1_saved = $_smarty_tpl->tpl_vars['change'];
$_smarty_tpl->tpl_vars['change'] = $__foreach_change_1_saved;
}
$_smarty_tpl->smarty->ext->_foreach->restore($_smarty_tpl, 1);?>



<?php echo $_smarty_tpl->tpl_vars['change']->key;?>
:
<?php echo $_smarty_tpl->tpl_vars['change']->value['old'];?>
 <?php echo $_smarty_tpl->tpl_vars['change']->value['new'];?>




<?php }?> <?php if ($_smarty_tpl->tpl_vars['newReply']->value) {
echo $_smarty_tpl->tpl_vars['newReply']->value;?>

<?php }?> <?php if ($_smarty_tpl->tpl_vars['newNote']->value) {
echo $_smarty_tpl->tpl_vars['newNote']->value;?>

<?php }?> <?php if ($_smarty_tpl->tpl_vars['newAttachments']->value) {
echo $_smarty_tpl->tpl_vars['newAttachments']->value;
}?> <?php }?>
Você pode responder a este ticket simplesmente respondendo a este e-mail ou através da área de administração no URL abaixo.


<?php echo $_smarty_tpl->tpl_vars['whmcs_admin_url']->value;?>
supporttickets.php?action=viewticket&id=<?php echo $_smarty_tpl->tpl_vars['ticket_id']->value;
}
}
