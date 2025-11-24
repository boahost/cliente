<?php
/* Smarty version 3.1.48, created on 2025-11-23 19:09:20
  from 'mailMessage:plaintext' */

/* @var Smarty_Internal_Template $_smarty_tpl */
if ($_smarty_tpl->_decodeProperties($_smarty_tpl, array (
  'version' => '3.1.48',
  'unifunc' => 'content_69238610487b86_41197949',
  'has_nocache_code' => false,
  'file_dependency' => 
  array (
    'dac51ccee8dbecedf9afb805fb153d5c6bf41d7a' => 
    array (
      0 => 'mailMessage:plaintext',
      1 => 1763935760,
      2 => 'mailMessage',
    ),
  ),
  'includes' => 
  array (
  ),
),false)) {
function content_69238610487b86_41197949 (Smarty_Internal_Template $_smarty_tpl) {
?>Olá, <?php echo $_smarty_tpl->tpl_vars['client_name']->value;?>
,



LEMBRETE DE PAGAMENTO



Este é apenas um lembrente de que a sua fatura está disponível para pagamento


Data de vencimento:   <?php echo $_smarty_tpl->tpl_vars['invoice_date_due']->value;?>



Valor da Fatura:  <?php echo $_smarty_tpl->tpl_vars['invoice_total']->value;?>



Linha digitável do boleto: <?php echo $_smarty_tpl->tpl_vars['linha_digitavel']->value;?>



Link Direto Boleto: <?php echo $_smarty_tpl->tpl_vars['boleto_pdf_url']->value;?>



 


Sua fatura encontra-se também anexo.


É importante ressaltar que transações realizadas por Boleto Bancário podem levar até 24h para serem aprovadas e a sua confirmação é automática pelo banco emissor do boleto. 

Pagamentos com cartão de crédito é aprovado 4 minutos depois do pagamento.<?php }
}
