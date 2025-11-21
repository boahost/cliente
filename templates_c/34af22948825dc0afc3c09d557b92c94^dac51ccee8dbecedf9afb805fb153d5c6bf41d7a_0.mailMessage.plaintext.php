<?php
/* Smarty version 3.1.48, created on 2025-10-25 13:26:02
  from 'mailMessage:plaintext' */

/* @var Smarty_Internal_Template $_smarty_tpl */
if ($_smarty_tpl->_decodeProperties($_smarty_tpl, array (
  'version' => '3.1.48',
  'unifunc' => 'content_68fcfa1a198130_76773396',
  'has_nocache_code' => false,
  'file_dependency' => 
  array (
    'dac51ccee8dbecedf9afb805fb153d5c6bf41d7a' => 
    array (
      0 => 'mailMessage:plaintext',
      1 => 1761409562,
      2 => 'mailMessage',
    ),
  ),
  'includes' => 
  array (
  ),
),false)) {
function content_68fcfa1a198130_76773396 (Smarty_Internal_Template $_smarty_tpl) {
?>Prezado(a) Sr(a). <?php echo $_smarty_tpl->tpl_vars['client_name']->value;?>
,


Este aviso é para lhe informar que o seu cartão <?php echo $_smarty_tpl->tpl_vars['client_cc_type']->value;?>
 com o final <?php echo $_smarty_tpl->tpl_vars['client_cc_number']->value;?>
 está para vencer em <?php echo $_smarty_tpl->tpl_vars['client_cc_expiry']->value;?>
. Efetue login em <?php echo $_smarty_tpl->tpl_vars['whmcs_url']->value;?>
clientarea.php para atualizar as informações do seu cartão assim que possível e desta forma evitando interrupções do serviço.


Se você tem dúvidas quanto à sua conta, abra um ticket de suporte através da área do cliente <?php echo $_smarty_tpl->tpl_vars['whmcs_url']->value;?>
submitticket.php<?php }
}
