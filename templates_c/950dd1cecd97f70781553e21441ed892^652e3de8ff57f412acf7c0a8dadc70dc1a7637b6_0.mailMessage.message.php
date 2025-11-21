<?php
/* Smarty version 3.1.48, created on 2025-11-20 17:07:57
  from 'mailMessage:message' */

/* @var Smarty_Internal_Template $_smarty_tpl */
if ($_smarty_tpl->_decodeProperties($_smarty_tpl, array (
  'version' => '3.1.48',
  'unifunc' => 'content_691f751d262622_50647434',
  'has_nocache_code' => false,
  'file_dependency' => 
  array (
    '652e3de8ff57f412acf7c0a8dadc70dc1a7637b6' => 
    array (
      0 => 'mailMessage:message',
      1 => 1763669277,
      2 => 'mailMessage',
    ),
  ),
  'includes' => 
  array (
  ),
),false)) {
function content_691f751d262622_50647434 (Smarty_Internal_Template $_smarty_tpl) {
?><!DOCTYPE html PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN" "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">
<html xmlns="http://www.w3.org/1999/xhtml">
    <head>
        <meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
        <meta name="viewport" content="width=device-width, initial-scale=1, maximum-scale=1, user-scalable=no">
        <title><?php echo $_smarty_tpl->tpl_vars['company_name']->value;?>
 - Configuração Automática Realizada com Sucesso</title>
        <style type="text/css">
            [EmailCSS]
        </style>
    </head>
    <body leftmargin="0" marginwidth="0" topmargin="0" marginheight="0" offset="0">
        <center>
            <table align="center" border="0" cellpadding="0" cellspacing="0" height="100%" width="100%" id="bodyTable">
                <tr>
                    <td align="center" valign="top" id="bodyCell">
                        <table border="0" cellpadding="0" cellspacing="0" id="templateContainer">
                            <tr>
                                <td align="center" valign="top">
                                    <table border="0" cellpadding="0" cellspacing="0" width="100%" id="templateHeader">
                                        <tr>
                                            <td valign="top" class="headerContent">
                                                <img src="https://boahost.com.br/build/assets/images/brand/logo-color.png" style="max-width:600px;padding:20px 20px 0 20px" id="headerImage" alt="Boahost" />
                                            </td>
                                        </tr>
                                    </table>
                                </td>
                            </tr>
                            <tr>
                                <td align="center" valign="top">
                                    <table border="0" cellpadding="0" cellspacing="0" width="100%" id="templateBody">
                                        <tr>
                                            <td valign="top" class="bodyContent">
                                                <table style="font-family: Verdana, sans-serif; font-size: 14px; color: #000000; text-decoration: none; width: 596px;" border="0" cellspacing="0" cellpadding="8">
<tbody>
<tr>
<td width="657">
<p>Foi identificado o primeiro pagamento do produto/serviço e automaticamente configurado no servidor.</p>
<table style="border: 2px solid #f44336; width: 100%;" border="0" cellspacing="5" cellpadding="5" align="center">
<tbody>
<tr class="tabela">
<td style="background-color: #f44336; padding-left: 15px;" height="23"><strong>Detalhes da Configuração:</strong></td>
</tr>
<tr>
<td>
<p><strong>Cliente:</strong> <?php echo $_smarty_tpl->tpl_vars['client_name']->value;
if ($_smarty_tpl->tpl_vars['client_id']->value) {?> #<?php echo $_smarty_tpl->tpl_vars['client_id']->value;
}?></p>
<p><?php if ($_smarty_tpl->tpl_vars['service_id']->value) {?>Serviço ID: <?php echo $_smarty_tpl->tpl_vars['service_id']->value;?>
<br /> <strong>Produto/serviço:</strong> <?php echo $_smarty_tpl->tpl_vars['service_product']->value;?>
<br /> <strong>Domínio:</strong> <?php echo $_smarty_tpl->tpl_vars['service_domain']->value;
} else { ?>Domínio ID: <?php echo $_smarty_tpl->tpl_vars['domain_id']->value;?>
<br /> <strong>Tipo de Registro:</strong> <?php echo $_smarty_tpl->tpl_vars['domain_type']->value;?>
<br /> <strong>Domínio:</strong> <?php echo $_smarty_tpl->tpl_vars['domain_name']->value;
}?></p>
</td>
</tr>
</tbody>
</table>
<br /> <?php echo $_smarty_tpl->tpl_vars['whmcs_admin_link']->value;?>
</td>
</tr>
</tbody>
</table>
                                            </td>
                                        </tr>
                                    </table>
                                </td>
                            </tr>
                            <tr>
                                <td align="center" valign="top">
                                    <table border="0" cellpadding="0" cellspacing="0" width="100%" id="templateFooter">
                                        <tr>
                                            <td valign="top" class="footerContent">
                                                <a href="https://www.whmcs.com/"><img src="https://cdn.whmcs.com/images/whmcs_email_footer.png" id="footerImage" alt="WHMCS" /></a>
                                                This notification was automatically generated by WHMCS<br />
                                                &nbsp;<a href="http://boahost.com.br/">http://boahost.com.br/</a>
                                                <span class="hide-mobile"> | </span>
                                                <a href="https://cliente.boahost.com.br/juniorethamara1407/">log in to the admin area</a>&nbsp;
                                            </td>
                                        </tr>
                                    </table>
                                </td>
                            </tr>
                        </table>
                    </td>
                </tr>
            </table>
        </center>
    </body>
</html><?php }
}
