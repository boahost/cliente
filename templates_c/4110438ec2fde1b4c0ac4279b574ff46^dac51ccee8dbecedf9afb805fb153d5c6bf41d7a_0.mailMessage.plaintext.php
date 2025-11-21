<?php
/* Smarty version 3.1.48, created on 2025-07-24 13:01:31
  from 'mailMessage:plaintext' */

/* @var Smarty_Internal_Template $_smarty_tpl */
if ($_smarty_tpl->_decodeProperties($_smarty_tpl, array (
  'version' => '3.1.48',
  'unifunc' => 'content_688258dbd3d2c9_54279744',
  'has_nocache_code' => false,
  'file_dependency' => 
  array (
    'dac51ccee8dbecedf9afb805fb153d5c6bf41d7a' => 
    array (
      0 => 'mailMessage:plaintext',
      1 => 1753372891,
      2 => 'mailMessage',
    ),
  ),
  'includes' => 
  array (
  ),
),false)) {
function content_688258dbd3d2c9_54279744 (Smarty_Internal_Template $_smarty_tpl) {
?>Prezado(a) Sr(a). <?php echo $_smarty_tpl->tpl_vars['client_name']->value;?>
,


O nome do domínio listado abaixo expirou <?php echo $_smarty_tpl->tpl_vars['domain_days_after_expiry']->value;?>
 atrás.


<?php echo $_smarty_tpl->tpl_vars['domain_name']->value;?>



Para garantir que o domínio não seja registrado por outra pessoa, você deve renová-lo agora. Para renovar o domínio, visite a página seguinte e siga as etapas mostradas: <?php echo $_smarty_tpl->tpl_vars['whmcs_url']->value;?>
/cart.php?gid=renewals


Devido ao domínio expirar, o domínio não será acessível para qualquer site ou serviços de e-mail associado com ele vai parar de funcionar. Você pode renová-lo por até 30 dias após a data de renovação.


<?php echo $_smarty_tpl->tpl_vars['signature']->value;
}
}
