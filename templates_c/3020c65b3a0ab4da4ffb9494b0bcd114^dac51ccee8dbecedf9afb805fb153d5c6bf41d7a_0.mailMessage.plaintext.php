<?php
/* Smarty version 3.1.48, created on 2025-11-20 13:47:47
  from 'mailMessage:plaintext' */

/* @var Smarty_Internal_Template $_smarty_tpl */
if ($_smarty_tpl->_decodeProperties($_smarty_tpl, array (
  'version' => '3.1.48',
  'unifunc' => 'content_691f46333fd0b9_55205627',
  'has_nocache_code' => false,
  'file_dependency' => 
  array (
    'dac51ccee8dbecedf9afb805fb153d5c6bf41d7a' => 
    array (
      0 => 'mailMessage:plaintext',
      1 => 1763657267,
      2 => 'mailMessage',
    ),
  ),
  'includes' => 
  array (
  ),
),false)) {
function content_691f46333fd0b9_55205627 (Smarty_Internal_Template $_smarty_tpl) {
?>Olá, <?php echo $_smarty_tpl->tpl_vars['client_name']->value;?>
,



FATURA EM ATRASO



Este é o terceiro e último aviso de que a sua fatura nº <?php echo $_smarty_tpl->tpl_vars['invoice_num']->value;?>
 encontra-se em atraso desde o dia <?php echo $_smarty_tpl->tpl_vars['invoice_date_due']->value;?>
.


<?php echo $_smarty_tpl->tpl_vars['invoice_payment_link']->value;?>

Sua fatura encontra-se também anexo.


PAGAMENTO POR CARTÃO DE CRÉDITO 


A forma de pagamento escolhida é CARTÃO DE CRÉDITO. Clique https://boahost.com.br/cliente/invoice/<?php echo $_smarty_tpl->tpl_vars['invoice_num']->value;?>
/pay para efetuar o pagamento com seu CARTÃO DE CRÉDITO.


 Quer efetuar o pagamento desta fatura em BOLETO BANCÁRIO? Clique https://boahost.com.br/cliente/viewinvoice.php?id=<?php echo $_smarty_tpl->tpl_vars['invoice_num']->value;?>



https://boahost.com.br/cliente/invoice/<?php echo $_smarty_tpl->tpl_vars['invoice_num']->value;?>
/pay


https://boahost.com.br/cliente/viewinvoice.php?id=<?php echo $_smarty_tpl->tpl_vars['invoice_num']->value;?>



É importante ressaltar que transações realizadas por Boleto Bancário podem levar até 24h para serem aprovadas e a sua confirmação é automática pelo banco emissor do boleto. 

Pagamentos com cartão de crédito é aprovado 4 minutos depois do pagamento.<?php }
}
