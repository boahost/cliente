<?php
/* Smarty version 3.1.48, created on 2025-11-20 17:07:27
  from 'mailMessage:plaintext' */

/* @var Smarty_Internal_Template $_smarty_tpl */
if ($_smarty_tpl->_decodeProperties($_smarty_tpl, array (
  'version' => '3.1.48',
  'unifunc' => 'content_691f74ff4a0911_20870646',
  'has_nocache_code' => false,
  'file_dependency' => 
  array (
    'dac51ccee8dbecedf9afb805fb153d5c6bf41d7a' => 
    array (
      0 => 'mailMessage:plaintext',
      1 => 1763669247,
      2 => 'mailMessage',
    ),
  ),
  'includes' => 
  array (
  ),
),false)) {
function content_691f74ff4a0911_20870646 (Smarty_Internal_Template $_smarty_tpl) {
?>Welcome to <?php echo $_smarty_tpl->tpl_vars['company_name']->value;?>



Please click on the link below to verify your email address. This is required to confirm ownership of the email address.


<?php echo $_smarty_tpl->tpl_vars['verification_url']->value;?>



If you're having trouble, try copying and pasting the following URL into your browser:
<?php echo $_smarty_tpl->tpl_vars['verification_url']->value;?>



This link is valid for 60 minutes only. If it has expired, log in to our <?php echo $_smarty_tpl->tpl_vars['whmcs_url']->value;?>
 to request a new link.


<?php echo $_smarty_tpl->tpl_vars['signature']->value;
}
}
