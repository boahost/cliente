<?php
/* Smarty version 3.1.48, created on 2025-11-23 16:41:56
  from 'mailMessage:plaintext' */

/* @var Smarty_Internal_Template $_smarty_tpl */
if ($_smarty_tpl->_decodeProperties($_smarty_tpl, array (
  'version' => '3.1.48',
  'unifunc' => 'content_69236384d9e535_75320158',
  'has_nocache_code' => false,
  'file_dependency' => 
  array (
    'dac51ccee8dbecedf9afb805fb153d5c6bf41d7a' => 
    array (
      0 => 'mailMessage:plaintext',
      1 => 1763926916,
      2 => 'mailMessage',
    ),
  ),
  'includes' => 
  array (
  ),
),false)) {
function content_69236384d9e535_75320158 (Smarty_Internal_Template $_smarty_tpl) {
?>Olá, <?php echo $_smarty_tpl->tpl_vars['client_name']->value;?>
,



FATURA DISPONÍVEL



Sua fatura referente aos produtos contratados na BoaHost está disponível para pagamento.


<?php echo $_smarty_tpl->tpl_vars['linha_digitavel']->value;?>



 


<?php echo $_smarty_tpl->tpl_vars['boleto_pdf_url']->value;?>



 


Sua fatura encontra-se também anexo.


É importante ressaltar que transações realizadas por Boleto Bancário podem levar até 24h para serem aprovadas e a sua confirmação é automática pelo banco emissor do boleto. 

Pagamentos no PIX e cartão de crédito é aprovado 1 minutos depois do pagamento.<?php }
}
