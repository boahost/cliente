<?php
/* Smarty version 3.1.48, created on 2025-11-20 17:07:35
  from 'mailMessage:plaintext' */

/* @var Smarty_Internal_Template $_smarty_tpl */
if ($_smarty_tpl->_decodeProperties($_smarty_tpl, array (
  'version' => '3.1.48',
  'unifunc' => 'content_691f7507650341_69524911',
  'has_nocache_code' => false,
  'file_dependency' => 
  array (
    'dac51ccee8dbecedf9afb805fb153d5c6bf41d7a' => 
    array (
      0 => 'mailMessage:plaintext',
      1 => 1763669255,
      2 => 'mailMessage',
    ),
  ),
  'includes' => 
  array (
  ),
),false)) {
function content_691f7507650341_69524911 (Smarty_Internal_Template $_smarty_tpl) {
?>Olá, <?php echo $_smarty_tpl->tpl_vars['client_name']->value;?>
,



OBRIGADO POR SER UM CLIENTE ESPECIAL DA BOAHOST!  



Sua solicitação foi recebida e seu pedido está sendo processado sob o número <?php echo $_smarty_tpl->tpl_vars['order_number']->value;?>



Dados do seu pedido 
<?php echo $_smarty_tpl->tpl_vars['order_details']->value;?>



O processamento/configuração ocorrerá automaticamente após o recebimento do pagamento, o qual deverá ser recebido até a data de vencimento da fatura.

A compensação bancária costuma ocorrer em até 48 horas úteis a partir do pagamento da fatura, você será avisado por e-mail assim que o pagamento for recebido<?php }
}
