<?php
/* Smarty version 3.1.48, created on 2025-11-20 17:07:34
  from 'mailMessage:plaintext' */

/* @var Smarty_Internal_Template $_smarty_tpl */
if ($_smarty_tpl->_decodeProperties($_smarty_tpl, array (
  'version' => '3.1.48',
  'unifunc' => 'content_691f75065ed8c1_71171179',
  'has_nocache_code' => false,
  'file_dependency' => 
  array (
    'dac51ccee8dbecedf9afb805fb153d5c6bf41d7a' => 
    array (
      0 => 'mailMessage:plaintext',
      1 => 1763669254,
      2 => 'mailMessage',
    ),
  ),
  'includes' => 
  array (
  ),
),false)) {
function content_691f75065ed8c1_71171179 (Smarty_Internal_Template $_smarty_tpl) {
?>O seguinte pedido acabou se der solicitado:





Informações do Pedido:



Pedido ID: <?php echo $_smarty_tpl->tpl_vars['order_id']->value;?>

 Número do Pedido: <?php echo $_smarty_tpl->tpl_vars['order_number']->value;?>

 Data/Hora: <?php echo $_smarty_tpl->tpl_vars['order_date']->value;?>

 Número da Fatura: <?php echo $_smarty_tpl->tpl_vars['invoice_id']->value;?>

 Meio de Pagamento: <?php echo $_smarty_tpl->tpl_vars['order_payment_method']->value;?>











Informações do Cliente:



Cliente ID: <?php echo $_smarty_tpl->tpl_vars['client_id']->value;?>

 Nome: <?php echo $_smarty_tpl->tpl_vars['client_first_name']->value;?>
 <?php echo $_smarty_tpl->tpl_vars['client_last_name']->value;?>

 Email: <?php echo $_smarty_tpl->tpl_vars['client_email']->value;?>

 Empresa: <?php echo $_smarty_tpl->tpl_vars['client_company_name']->value;?>

 Endereço 1: <?php echo $_smarty_tpl->tpl_vars['client_address1']->value;?>

 Endereço 2: <?php echo $_smarty_tpl->tpl_vars['client_address2']->value;?>

 Cidade: <?php echo $_smarty_tpl->tpl_vars['client_city']->value;?>

 Estado: <?php echo $_smarty_tpl->tpl_vars['client_state']->value;?>

 CEP: <?php echo $_smarty_tpl->tpl_vars['client_postcode']->value;?>

 País: <?php echo $_smarty_tpl->tpl_vars['client_country']->value;?>

 Número do Telefone: <?php echo $_smarty_tpl->tpl_vars['client_phonenumber']->value;?>











Itens do Pedido:



<?php $_smarty_tpl->_assignInScope('displayTotalToday', 'true');
$_from = $_smarty_tpl->smarty->ext->_foreach->init($_smarty_tpl, $_smarty_tpl->tpl_vars['order_items_array']->value, 'value', false, 'key');
$_smarty_tpl->tpl_vars['value']->do_else = true;
if ($_from !== null) foreach ($_from as $_smarty_tpl->tpl_vars['key']->value => $_smarty_tpl->tpl_vars['value']->value) {
$_smarty_tpl->tpl_vars['value']->do_else = false;
?>
    <?php if ($_smarty_tpl->tpl_vars['value']->value['service']) {?>
        Product/Service: <?php echo $_smarty_tpl->tpl_vars['value']->value['service'];?>

        <?php if ($_smarty_tpl->tpl_vars['value']->value['domain']) {?>Domain: <?php echo $_smarty_tpl->tpl_vars['value']->value['domain'];?>

<?php }?>
        <?php
$_from = $_smarty_tpl->smarty->ext->_foreach->init($_smarty_tpl, $_smarty_tpl->tpl_vars['value']->value['extra'], 'extra');
$_smarty_tpl->tpl_vars['extra']->do_else = true;
if ($_from !== null) foreach ($_from as $_smarty_tpl->tpl_vars['extra']->value) {
$_smarty_tpl->tpl_vars['extra']->do_else = false;
echo $_smarty_tpl->tpl_vars['extra']->value;?>

<?php
}
$_smarty_tpl->smarty->ext->_foreach->restore($_smarty_tpl, 1);?>
        First Payment Amount: <?php echo $_smarty_tpl->tpl_vars['value']->value['firstPayment'];?>

        <?php if ($_smarty_tpl->tpl_vars['value']->value['recurringPayment']) {?>Recurring Amount: <?php echo $_smarty_tpl->tpl_vars['value']->value['recurringPayment'];?>

<?php }?>
        Billing Cycle: <?php echo $_smarty_tpl->tpl_vars['value']->value['cycle'];?>

        <?php if ($_smarty_tpl->tpl_vars['value']->value['qty']) {?>
            Quantity: <?php echo $_smarty_tpl->tpl_vars['value']->value['qty'];?>

            Total: <?php echo $_smarty_tpl->tpl_vars['value']->value['totalDue'];?>

        <?php }?>
    <?php } elseif ($_smarty_tpl->tpl_vars['value']->value['domain']) {?>
        Domain Action: <?php echo $_smarty_tpl->tpl_vars['value']->value['type'];?>

        Domain: <?php echo $_smarty_tpl->tpl_vars['value']->value['domain'];?>

        <?php if ($_smarty_tpl->tpl_vars['value']->value['firstPayment']) {?>First Payment Amount: <?php echo $_smarty_tpl->tpl_vars['value']->value['firstPayment'];?>

<?php }?>
        <?php if ($_smarty_tpl->tpl_vars['value']->value['recurringPayment']) {?>Recurring Amount: <?php echo $_smarty_tpl->tpl_vars['value']->value['recurringPayment'];?>

<?php }?>
        Registration Period: <?php echo $_smarty_tpl->tpl_vars['value']->value['registrationPeriod'];?>

        <?php if ($_smarty_tpl->tpl_vars['value']->value['dnsManagement']) {?>DNS Management
<?php }?>
        <?php if ($_smarty_tpl->tpl_vars['value']->value['emailForwarding']) {?>Email Forwarding
<?php }?>
        <?php if ($_smarty_tpl->tpl_vars['value']->value['idProtection']) {?>ID Protection
<?php }?>
    <?php } elseif ($_smarty_tpl->tpl_vars['value']->value['addon']) {?>
        <?php if ($_smarty_tpl->tpl_vars['value']->value['qty']) {
echo $_smarty_tpl->tpl_vars['value']->value['qty'];?>
 x <?php }?>Addon: <?php echo $_smarty_tpl->tpl_vars['value']->value['addon'];?>

        Setup Fee: <?php echo $_smarty_tpl->tpl_vars['value']->value['setupFee'];?>

        <?php if ($_smarty_tpl->tpl_vars['value']->value['recurringPayment']) {?>Recurring Amount: <?php echo $_smarty_tpl->tpl_vars['value']->value['recurringPayment'];?>

<?php }?>
        Billing Cycle: <?php echo $_smarty_tpl->tpl_vars['value']->value['cycle'];?>

    <?php } elseif ($_smarty_tpl->tpl_vars['value']->value['upgrade']) {?>
        <?php echo $_smarty_tpl->tpl_vars['value']->value['upgrade'];?>

		<?php $_smarty_tpl->_assignInScope('displayTotalToday', false);?>
    <?php }
}
$_smarty_tpl->smarty->ext->_foreach->restore($_smarty_tpl, 1);
if ($_smarty_tpl->tpl_vars['displayTotalToday']->value == true) {?>Total Due Today: <?php echo $_smarty_tpl->tpl_vars['total_due_today']->value;
}?>


<?php if ($_smarty_tpl->tpl_vars['order_notes']->value) {?>










Observações:



<?php echo $_smarty_tpl->tpl_vars['order_notes']->value;?>



<?php }?>










Outras Informações:



IP: <?php echo $_smarty_tpl->tpl_vars['client_ip']->value;?>

 Host: <?php echo $_smarty_tpl->tpl_vars['client_hostname']->value;?>



 






<?php echo $_smarty_tpl->tpl_vars['whmcs_admin_url']->value;?>
orders.php?action=view&id=<?php echo $_smarty_tpl->tpl_vars['order_id']->value;
}
}
