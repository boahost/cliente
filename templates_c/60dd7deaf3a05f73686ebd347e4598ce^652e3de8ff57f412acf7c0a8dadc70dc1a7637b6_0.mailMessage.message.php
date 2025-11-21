<?php
/* Smarty version 3.1.48, created on 2025-11-20 17:07:34
  from 'mailMessage:message' */

/* @var Smarty_Internal_Template $_smarty_tpl */
if ($_smarty_tpl->_decodeProperties($_smarty_tpl, array (
  'version' => '3.1.48',
  'unifunc' => 'content_691f750657ada1_27461703',
  'has_nocache_code' => false,
  'file_dependency' => 
  array (
    '652e3de8ff57f412acf7c0a8dadc70dc1a7637b6' => 
    array (
      0 => 'mailMessage:message',
      1 => 1763669254,
      2 => 'mailMessage',
    ),
  ),
  'includes' => 
  array (
  ),
),false)) {
function content_691f750657ada1_27461703 (Smarty_Internal_Template $_smarty_tpl) {
?><!DOCTYPE html PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN" "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">
<html xmlns="http://www.w3.org/1999/xhtml">
    <head>
        <meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
        <meta name="viewport" content="width=device-width, initial-scale=1, maximum-scale=1, user-scalable=no">
        <title><?php echo $_smarty_tpl->tpl_vars['company_name']->value;?>
 - Notificação de Novo Pedido</title>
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
<p>O seguinte pedido acabou se der solicitado:</p>
<table style="border: 2px solid #f44336; width: 100%;" border="0" cellspacing="5" cellpadding="5" align="center">
<tbody>
<tr class="tabela">
<td style="background-color: #f44336; padding-left: 15px;" height="23"><strong>Informações do Pedido:</strong></td>
</tr>
<tr>
<td>
<p><strong>Pedido ID:</strong> <?php echo $_smarty_tpl->tpl_vars['order_id']->value;?>
<br /> <strong>Número do Pedido:</strong> <?php echo $_smarty_tpl->tpl_vars['order_number']->value;?>
<br /> <strong>Data/Hora:</strong> <?php echo $_smarty_tpl->tpl_vars['order_date']->value;?>
<br /> <strong>Número da Fatura:</strong> <?php echo $_smarty_tpl->tpl_vars['invoice_id']->value;?>
<br /> <strong>Meio de Pagamento:</strong> <?php echo $_smarty_tpl->tpl_vars['order_payment_method']->value;?>
</p>
</td>
</tr>
</tbody>
</table>
<br />
<table style="border: 2px solid #f44336; width: 100%;" border="0" cellspacing="5" cellpadding="5" align="center">
<tbody>
<tr class="tabela">
<td style="background-color: #f44336; padding-left: 15px;" height="23"><strong>Informações do Cliente:</strong></td>
</tr>
<tr>
<td>
<p><strong>Cliente ID:</strong> <?php echo $_smarty_tpl->tpl_vars['client_id']->value;?>
<br /> <strong>Nome:</strong> <?php echo $_smarty_tpl->tpl_vars['client_first_name']->value;?>
 <?php echo $_smarty_tpl->tpl_vars['client_last_name']->value;?>
<br /> <strong>Email:</strong> <?php echo $_smarty_tpl->tpl_vars['client_email']->value;?>
<br /> <strong>Empresa:</strong> <?php echo $_smarty_tpl->tpl_vars['client_company_name']->value;?>
<br /> <strong>Endereço 1:</strong> <?php echo $_smarty_tpl->tpl_vars['client_address1']->value;?>
<br /> <strong>Endereço 2:</strong> <?php echo $_smarty_tpl->tpl_vars['client_address2']->value;?>
<br /> <strong>Cidade:</strong> <?php echo $_smarty_tpl->tpl_vars['client_city']->value;?>
<br /> <strong>Estado:</strong> <?php echo $_smarty_tpl->tpl_vars['client_state']->value;?>
<br /> <strong>CEP:</strong> <?php echo $_smarty_tpl->tpl_vars['client_postcode']->value;?>
<br /> <strong>País:</strong> <?php echo $_smarty_tpl->tpl_vars['client_country']->value;?>
<br /> <strong>Número do Telefone:</strong> <?php echo $_smarty_tpl->tpl_vars['client_phonenumber']->value;?>
</p>
</td>
</tr>
</tbody>
</table>
<br />
<table style="border: 2px solid #f44336; width: 100%;" border="0" cellspacing="5" cellpadding="5" align="center">
<tbody>
<tr class="tabela">
<td style="background-color: #f44336; padding-left: 15px;" height="23"><strong>Itens do Pedido:</strong></td>
</tr>
<tr>
<td>
<p><?php $_smarty_tpl->_assignInScope('displayTotalToday', 'true');
$_from = $_smarty_tpl->smarty->ext->_foreach->init($_smarty_tpl, $_smarty_tpl->tpl_vars['order_items_array']->value, 'value', false, 'key');
$_smarty_tpl->tpl_vars['value']->do_else = true;
if ($_from !== null) foreach ($_from as $_smarty_tpl->tpl_vars['key']->value => $_smarty_tpl->tpl_vars['value']->value) {
$_smarty_tpl->tpl_vars['value']->do_else = false;
?>
    <?php if ($_smarty_tpl->tpl_vars['value']->value['service']) {?>
        Product/Service: <?php echo $_smarty_tpl->tpl_vars['value']->value['service'];?>
<br>
        <?php if ($_smarty_tpl->tpl_vars['value']->value['domain']) {?>Domain: <?php echo $_smarty_tpl->tpl_vars['value']->value['domain'];?>
<br><?php }?>
        <?php
$_from = $_smarty_tpl->smarty->ext->_foreach->init($_smarty_tpl, $_smarty_tpl->tpl_vars['value']->value['extra'], 'extra');
$_smarty_tpl->tpl_vars['extra']->do_else = true;
if ($_from !== null) foreach ($_from as $_smarty_tpl->tpl_vars['extra']->value) {
$_smarty_tpl->tpl_vars['extra']->do_else = false;
echo $_smarty_tpl->tpl_vars['extra']->value;?>
<br><?php
}
$_smarty_tpl->smarty->ext->_foreach->restore($_smarty_tpl, 1);?>
        First Payment Amount: <?php echo $_smarty_tpl->tpl_vars['value']->value['firstPayment'];?>
<br>
        <?php if ($_smarty_tpl->tpl_vars['value']->value['recurringPayment']) {?>Recurring Amount: <?php echo $_smarty_tpl->tpl_vars['value']->value['recurringPayment'];?>
<br><?php }?>
        Billing Cycle: <?php echo $_smarty_tpl->tpl_vars['value']->value['cycle'];?>
<br>
        <?php if ($_smarty_tpl->tpl_vars['value']->value['qty']) {?>
            Quantity: <?php echo $_smarty_tpl->tpl_vars['value']->value['qty'];?>
<br>
            Total: <?php echo $_smarty_tpl->tpl_vars['value']->value['totalDue'];?>
<br>
        <?php }?><br>
    <?php } elseif ($_smarty_tpl->tpl_vars['value']->value['domain']) {?>
        Domain Action: <?php echo $_smarty_tpl->tpl_vars['value']->value['type'];?>
<br>
        Domain: <?php echo $_smarty_tpl->tpl_vars['value']->value['domain'];?>
<br>
        <?php if ($_smarty_tpl->tpl_vars['value']->value['firstPayment']) {?>First Payment Amount: <?php echo $_smarty_tpl->tpl_vars['value']->value['firstPayment'];?>
<br><?php }?>
        <?php if ($_smarty_tpl->tpl_vars['value']->value['recurringPayment']) {?>Recurring Amount: <?php echo $_smarty_tpl->tpl_vars['value']->value['recurringPayment'];?>
<br><?php }?>
        Registration Period: <?php echo $_smarty_tpl->tpl_vars['value']->value['registrationPeriod'];?>
<br>
        <?php if ($_smarty_tpl->tpl_vars['value']->value['dnsManagement']) {?>DNS Management<br><?php }?>
        <?php if ($_smarty_tpl->tpl_vars['value']->value['emailForwarding']) {?>Email Forwarding<br><?php }?>
        <?php if ($_smarty_tpl->tpl_vars['value']->value['idProtection']) {?>ID Protection<br><?php }?>
    <?php } elseif ($_smarty_tpl->tpl_vars['value']->value['addon']) {?>
        <?php if ($_smarty_tpl->tpl_vars['value']->value['qty']) {
echo $_smarty_tpl->tpl_vars['value']->value['qty'];?>
 x <?php }?>Addon: <?php echo $_smarty_tpl->tpl_vars['value']->value['addon'];?>
<br>
        Setup Fee: <?php echo $_smarty_tpl->tpl_vars['value']->value['setupFee'];?>
<br>
        <?php if ($_smarty_tpl->tpl_vars['value']->value['recurringPayment']) {?>Recurring Amount: <?php echo $_smarty_tpl->tpl_vars['value']->value['recurringPayment'];?>
<br><?php }?>
        Billing Cycle: <?php echo $_smarty_tpl->tpl_vars['value']->value['cycle'];?>
<br>
    <?php } elseif ($_smarty_tpl->tpl_vars['value']->value['upgrade']) {?>
        <?php echo $_smarty_tpl->tpl_vars['value']->value['upgrade'];?>

		<?php $_smarty_tpl->_assignInScope('displayTotalToday', false);?>
    <?php }?><br>
<?php
}
$_smarty_tpl->smarty->ext->_foreach->restore($_smarty_tpl, 1);
if ($_smarty_tpl->tpl_vars['displayTotalToday']->value == true) {?>Total Due Today: <?php echo $_smarty_tpl->tpl_vars['total_due_today']->value;
}?></p>
<p><?php if ($_smarty_tpl->tpl_vars['order_notes']->value) {?></p>
</td>
</tr>
</tbody>
</table>
<br />
<table style="border: 2px solid #f44336; width: 100%;" border="0" cellspacing="5" cellpadding="5" align="center">
<tbody>
<tr class="tabela">
<td style="background-color: #f44336; padding-left: 15px;" height="23"><strong>Observações:</strong></td>
</tr>
<tr>
<td>
<p><?php echo $_smarty_tpl->tpl_vars['order_notes']->value;?>
</p>
<p><?php }?></p>
</td>
</tr>
</tbody>
</table>
<br />
<table style="border: 2px solid #f44336; width: 100%;" border="0" cellspacing="5" cellpadding="5" align="center">
<tbody>
<tr class="tabela">
<td style="background-color: #f44336; padding-left: 15px;" height="23"><strong>Outras Informações:</strong></td>
</tr>
<tr>
<td>
<p>IP: <?php echo $_smarty_tpl->tpl_vars['client_ip']->value;?>
<br /> Host: <?php echo $_smarty_tpl->tpl_vars['client_hostname']->value;?>
</p>
<p> </p>
</td>
</tr>
</tbody>
</table>
<p><?php echo $_smarty_tpl->tpl_vars['whmcs_admin_url']->value;?>
orders.php?action=view&amp;id=<?php echo $_smarty_tpl->tpl_vars['order_id']->value;?>
</p>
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
