<?php
/* Smarty version 3.1.48, created on 2025-11-08 19:08:38
  from 'mailMessage:plaintext' */

/* @var Smarty_Internal_Template $_smarty_tpl */
if ($_smarty_tpl->_decodeProperties($_smarty_tpl, array (
  'version' => '3.1.48',
  'unifunc' => 'content_690fbf663d55a1_89337628',
  'has_nocache_code' => false,
  'file_dependency' => 
  array (
    'dac51ccee8dbecedf9afb805fb153d5c6bf41d7a' => 
    array (
      0 => 'mailMessage:plaintext',
      1 => 1762639718,
      2 => 'mailMessage',
    ),
  ),
  'includes' => 
  array (
  ),
),false)) {
function content_690fbf663d55a1_89337628 (Smarty_Internal_Template $_smarty_tpl) {
?>O pagamento deste produto/serviço foi recebido com sucesso e foi automaticamente reativado em nosso sistema com sucesso.





Detalhes do Produto/Serviço:



Cliente ID: <?php echo $_smarty_tpl->tpl_vars['client_id']->value;?>



Serviço ID: <?php echo $_smarty_tpl->tpl_vars['service_id']->value;?>

 Produto/Serviço: <?php echo $_smarty_tpl->tpl_vars['service_product']->value;?>

 Domínio: <?php echo $_smarty_tpl->tpl_vars['service_domain']->value;?>







<?php echo $_smarty_tpl->tpl_vars['whmcs_admin_link']->value;
}
}
