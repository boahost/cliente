<?php
/* Smarty version 3.1.48, created on 2025-11-12 23:53:40
  from 'mailMessage:plaintext' */

/* @var Smarty_Internal_Template $_smarty_tpl */
if ($_smarty_tpl->_decodeProperties($_smarty_tpl, array (
  'version' => '3.1.48',
  'unifunc' => 'content_69154834496d67_72077767',
  'has_nocache_code' => false,
  'file_dependency' => 
  array (
    'dac51ccee8dbecedf9afb805fb153d5c6bf41d7a' => 
    array (
      0 => 'mailMessage:plaintext',
      1 => 1763002420,
      2 => 'mailMessage',
    ),
  ),
  'includes' => 
  array (
  ),
),false)) {
function content_69154834496d67_72077767 (Smarty_Internal_Template $_smarty_tpl) {
?>Olá, <?php echo $_smarty_tpl->tpl_vars['client_name']->value;?>
,



SERVIÇO SUSPENSO



Devido a várias cobranças e lembrantes realizados por e-mail, a BOAHOST suspendeu por tempo indeterminado os servios abaixos


Produto/Serviço: <?php echo $_smarty_tpl->tpl_vars['service_product_name']->value;?>
 
<?php if ($_smarty_tpl->tpl_vars['service_domain']->value) {?>Domínio: <?php echo $_smarty_tpl->tpl_vars['service_domain']->value;?>
 
<?php }?>Quantia: <?php echo $_smarty_tpl->tpl_vars['service_recurring_amount']->value;?>

Data de Vencimento: <?php echo $_smarty_tpl->tpl_vars['service_next_due_date']->value;?>

Motivo da Suspensão: <?php echo $_smarty_tpl->tpl_vars['service_suspension_reason']->value;?>



Nossa política de suspensão ocorre após três notificações sem respostas do administrador do(s) serviço(s). As informações do boleto para pagamento estão abaixo:


<?php echo $_smarty_tpl->tpl_vars['gbf_billet_info']->value;
}
}
