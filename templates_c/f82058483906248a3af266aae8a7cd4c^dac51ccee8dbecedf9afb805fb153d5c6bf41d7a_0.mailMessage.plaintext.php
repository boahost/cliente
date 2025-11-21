<?php
/* Smarty version 3.1.48, created on 2025-10-11 15:48:22
  from 'mailMessage:plaintext' */

/* @var Smarty_Internal_Template $_smarty_tpl */
if ($_smarty_tpl->_decodeProperties($_smarty_tpl, array (
  'version' => '3.1.48',
  'unifunc' => 'content_68eaa6765d3628_36545987',
  'has_nocache_code' => false,
  'file_dependency' => 
  array (
    'dac51ccee8dbecedf9afb805fb153d5c6bf41d7a' => 
    array (
      0 => 'mailMessage:plaintext',
      1 => 1760208502,
      2 => 'mailMessage',
    ),
  ),
  'includes' => 
  array (
  ),
),false)) {
function content_68eaa6765d3628_36545987 (Smarty_Internal_Template $_smarty_tpl) {
?>Prezado(a) Sr(a). <?php echo $_smarty_tpl->tpl_vars['client_name']->value;?>
,


Recebemos um pedido de cancelamento para os serviço/produtos abaixo:





Serviços 



<?php echo $_smarty_tpl->tpl_vars['service_product_name']->value;?>

 <?php echo $_smarty_tpl->tpl_vars['service_domain']->value;?>







Se você solicitou o cancelamento imediato, o serviço seré terminado em até 24 horas. Se você escolheu o fim do periodo de cobrança, permaneceré ativos até <?php echo $_smarty_tpl->tpl_vars['service_next_due_date']->value;?>
.


Esperamos que você tenha gostado do nosso serviço e quando precisar, volte a ser nosso cliente.


<?php echo $_smarty_tpl->tpl_vars['signature']->value;
}
}
