<?php
/* Smarty version 3.1.48, created on 2025-11-01 13:06:38
  from 'mailMessage:plaintext' */

/* @var Smarty_Internal_Template $_smarty_tpl */
if ($_smarty_tpl->_decodeProperties($_smarty_tpl, array (
  'version' => '3.1.48',
  'unifunc' => 'content_6906300e8ee6b0_34063321',
  'has_nocache_code' => false,
  'file_dependency' => 
  array (
    'dac51ccee8dbecedf9afb805fb153d5c6bf41d7a' => 
    array (
      0 => 'mailMessage:plaintext',
      1 => 1762013198,
      2 => 'mailMessage',
    ),
  ),
  'includes' => 
  array (
  ),
),false)) {
function content_6906300e8ee6b0_34063321 (Smarty_Internal_Template $_smarty_tpl) {
?>Prezado(a) Sr(a). <?php echo $_smarty_tpl->tpl_vars['client_name']->value;?>
,


Este é o seu relatório mensal de indicações do nosso programa de afiliados. Você pode ver as suas estatísticas a qualquer momento acessando a sua Central do Cliente <?php echo $_smarty_tpl->tpl_vars['whmcs_url']->value;?>
affiliates.php.





Relatório Mensal:



Total de visitas: <?php echo $_smarty_tpl->tpl_vars['affiliate_total_visits']->value;?>

Ganhos atuais: <?php echo $_smarty_tpl->tpl_vars['affiliate_balance']->value;?>

Valor sacado: <?php echo $_smarty_tpl->tpl_vars['affiliate_withdrawn']->value;?>











Novas Assinaturas:



<?php echo $_smarty_tpl->tpl_vars['affiliate_referrals_table']->value;?>







Lembre-se que para indicar novos clientes, basta usar o link:


<?php echo $_smarty_tpl->tpl_vars['affiliate_referral_url']->value;?>



 


<?php echo $_smarty_tpl->tpl_vars['signature']->value;
}
}
