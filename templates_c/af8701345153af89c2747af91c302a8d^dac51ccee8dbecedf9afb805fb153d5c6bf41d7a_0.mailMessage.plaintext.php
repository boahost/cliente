<?php
/* Smarty version 3.1.48, created on 2025-10-11 15:48:27
  from 'mailMessage:plaintext' */

/* @var Smarty_Internal_Template $_smarty_tpl */
if ($_smarty_tpl->_decodeProperties($_smarty_tpl, array (
  'version' => '3.1.48',
  'unifunc' => 'content_68eaa67b2bd261_30623781',
  'has_nocache_code' => false,
  'file_dependency' => 
  array (
    'dac51ccee8dbecedf9afb805fb153d5c6bf41d7a' => 
    array (
      0 => 'mailMessage:plaintext',
      1 => 1760208507,
      2 => 'mailMessage',
    ),
  ),
  'includes' => 
  array (
  ),
),false)) {
function content_68eaa67b2bd261_30623781 (Smarty_Internal_Template $_smarty_tpl) {
echo $_smarty_tpl->tpl_vars['client_name']->value;?>
,


Seu e-mail para nosso sistema de ingressos não pode ser aceito porque o ticket que está sendo respondido já foi fechado.


<?php if ($_smarty_tpl->tpl_vars['client_id']->value) {?>Se você deseja reabrir este ticket, você pode fazê-lo de nossa área de cliente: <?php echo $_smarty_tpl->tpl_vars['ticket_link']->value;
} else { ?>Para abrir um novo ticket, visite:


<?php echo $_smarty_tpl->tpl_vars['whmcs_url']->value;?>
/submitticket.php<?php }?>


Esta é uma resposta automática do nosso sistema de suporte.


<?php echo $_smarty_tpl->tpl_vars['signature']->value;
}
}
