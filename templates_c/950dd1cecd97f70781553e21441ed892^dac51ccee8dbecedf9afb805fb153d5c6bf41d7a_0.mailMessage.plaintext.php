<?php
/* Smarty version 3.1.48, created on 2025-11-20 17:07:57
  from 'mailMessage:plaintext' */

/* @var Smarty_Internal_Template $_smarty_tpl */
if ($_smarty_tpl->_decodeProperties($_smarty_tpl, array (
  'version' => '3.1.48',
  'unifunc' => 'content_691f751d273953_29375764',
  'has_nocache_code' => false,
  'file_dependency' => 
  array (
    'dac51ccee8dbecedf9afb805fb153d5c6bf41d7a' => 
    array (
      0 => 'mailMessage:plaintext',
      1 => 1763669277,
      2 => 'mailMessage',
    ),
  ),
  'includes' => 
  array (
  ),
),false)) {
function content_691f751d273953_29375764 (Smarty_Internal_Template $_smarty_tpl) {
?>Foi identificado o primeiro pagamento do produto/serviço e automaticamente configurado no servidor.





Detalhes da Configuração:



Cliente: <?php echo $_smarty_tpl->tpl_vars['client_name']->value;
if ($_smarty_tpl->tpl_vars['client_id']->value) {?> #<?php echo $_smarty_tpl->tpl_vars['client_id']->value;
}?>


<?php if ($_smarty_tpl->tpl_vars['service_id']->value) {?>Serviço ID: <?php echo $_smarty_tpl->tpl_vars['service_id']->value;?>

 Produto/serviço: <?php echo $_smarty_tpl->tpl_vars['service_product']->value;?>

 Domínio: <?php echo $_smarty_tpl->tpl_vars['service_domain']->value;
} else { ?>Domínio ID: <?php echo $_smarty_tpl->tpl_vars['domain_id']->value;?>

 Tipo de Registro: <?php echo $_smarty_tpl->tpl_vars['domain_type']->value;?>

 Domínio: <?php echo $_smarty_tpl->tpl_vars['domain_name']->value;
}?>







 <?php echo $_smarty_tpl->tpl_vars['whmcs_admin_link']->value;
}
}
