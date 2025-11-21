<?php
/* Smarty version 3.1.48, created on 2025-11-20 20:44:57
  from 'mailMessage:plaintext' */

/* @var Smarty_Internal_Template $_smarty_tpl */
if ($_smarty_tpl->_decodeProperties($_smarty_tpl, array (
  'version' => '3.1.48',
  'unifunc' => 'content_691fa7f9046890_27876264',
  'has_nocache_code' => false,
  'file_dependency' => 
  array (
    'dac51ccee8dbecedf9afb805fb153d5c6bf41d7a' => 
    array (
      0 => 'mailMessage:plaintext',
      1 => 1763682297,
      2 => 'mailMessage',
    ),
  ),
  'includes' => 
  array (
  ),
),false)) {
function content_691fa7f9046890_27876264 (Smarty_Internal_Template $_smarty_tpl) {
?>Prezado(a) Sr(a). <?php echo $_smarty_tpl->tpl_vars['client_name']->value;?>
,


Obrigado por entrar em contato com nosso suporte. Um ticket foi aberto para a sua solicitação. Você será notificado quando uma resposta for dada via email. Os detalhes do ticket estão abaixo.


 


Prioridade: <?php echo $_smarty_tpl->tpl_vars['ticket_priority']->value;?>

Status: <?php echo $_smarty_tpl->tpl_vars['ticket_status']->value;?>

Assunto: <?php echo $_smarty_tpl->tpl_vars['ticket_subject']->value;?>

Mensagem: <?php echo $_smarty_tpl->tpl_vars['ticket_message']->value;?>



*Caso seja cliente e se trate de problema técnico, por favor atualize seu chamado com as informações de como reproduzir o problema(passo-a-passo), assim como dados de acesso(login/senha) do serviço correspondente. Fazendo isto garantirá que seu problema seja corrigido pelo menos duas vezes mais rápido.


Você pode acompanhar seu atendimento por e-mail ou pelo seguinte link: <?php echo $_smarty_tpl->tpl_vars['ticket_link']->value;?>



<?php echo $_smarty_tpl->tpl_vars['signature']->value;
}
}
