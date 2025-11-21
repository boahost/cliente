<?php
/* Smarty version 3.1.48, created on 2025-10-25 22:12:05
  from 'mailMessage:plaintext' */

/* @var Smarty_Internal_Template $_smarty_tpl */
if ($_smarty_tpl->_decodeProperties($_smarty_tpl, array (
  'version' => '3.1.48',
  'unifunc' => 'content_68fd756536b802_42356151',
  'has_nocache_code' => false,
  'file_dependency' => 
  array (
    'dac51ccee8dbecedf9afb805fb153d5c6bf41d7a' => 
    array (
      0 => 'mailMessage:plaintext',
      1 => 1761441125,
      2 => 'mailMessage',
    ),
  ),
  'includes' => 
  array (
  ),
),false)) {
function content_68fd756536b802_42356151 (Smarty_Internal_Template $_smarty_tpl) {
?>Você recebeu seu primeiro pagamento mas o cadastro automático falhou. Efetue o cadastro manualmente no servidor.





Detalhes do Cadastro:



Cliente ID: <?php echo $_smarty_tpl->tpl_vars['client_id']->value;?>



<?php if ($_smarty_tpl->tpl_vars['service_id']->value) {?>ID do Serviço: <?php echo $_smarty_tpl->tpl_vars['service_id']->value;?>

 Produto/Serviço: <?php echo $_smarty_tpl->tpl_vars['service_product']->value;?>

 Domínio: <?php echo $_smarty_tpl->tpl_vars['service_domain']->value;
} else { ?>Domínio ID: <?php echo $_smarty_tpl->tpl_vars['domain_id']->value;?>

 Tipo de Registro: <?php echo $_smarty_tpl->tpl_vars['domain_type']->value;?>

 Domínio: <?php echo $_smarty_tpl->tpl_vars['domain_name']->value;
}?>
 Erro: <?php echo $_smarty_tpl->tpl_vars['error_msg']->value;?>







<?php echo $_smarty_tpl->tpl_vars['whmcs_admin_link']->value;
}
}
