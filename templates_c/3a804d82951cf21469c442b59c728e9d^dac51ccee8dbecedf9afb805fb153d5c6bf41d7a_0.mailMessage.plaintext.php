<?php
/* Smarty version 3.1.48, created on 2025-11-20 17:07:37
  from 'mailMessage:plaintext' */

/* @var Smarty_Internal_Template $_smarty_tpl */
if ($_smarty_tpl->_decodeProperties($_smarty_tpl, array (
  'version' => '3.1.48',
  'unifunc' => 'content_691f7509b6e598_87448067',
  'has_nocache_code' => false,
  'file_dependency' => 
  array (
    'dac51ccee8dbecedf9afb805fb153d5c6bf41d7a' => 
    array (
      0 => 'mailMessage:plaintext',
      1 => 1763669257,
      2 => 'mailMessage',
    ),
  ),
  'includes' => 
  array (
  ),
),false)) {
function content_691f7509b6e598_87448067 (Smarty_Internal_Template $_smarty_tpl) {
?>Olá, <?php echo $_smarty_tpl->tpl_vars['client_name']->value;?>
,



OBRIGADO POR SER UM CLIENTE ESPECIAL DA BOAHOST!  



Sua conta com vencimento em <?php echo $_smarty_tpl->tpl_vars['invoice_date_due']->value;?>
, no valor de <?php echo $_smarty_tpl->tpl_vars['invoice_amount_paid']->value;?>
, foi paga com sucesso.


Para visualizar eu extrato financeiro, https://boahost.com.br/cliente/clientarea.php?action=invoices<?php }
}
