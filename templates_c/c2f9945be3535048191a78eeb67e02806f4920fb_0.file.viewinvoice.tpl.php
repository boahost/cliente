<?php
/* Smarty version 3.1.48, created on 2025-11-23 03:08:42
  from '/root/jtla/www/boahost.net/app.boahost.net/cliente/templates/boahost/viewinvoice.tpl' */

/* @var Smarty_Internal_Template $_smarty_tpl */
if ($_smarty_tpl->_decodeProperties($_smarty_tpl, array (
  'version' => '3.1.48',
  'unifunc' => 'content_6922a4eacf15c1_33417078',
  'has_nocache_code' => false,
  'file_dependency' => 
  array (
    'c2f9945be3535048191a78eeb67e02806f4920fb' => 
    array (
      0 => '/root/jtla/www/boahost.net/app.boahost.net/cliente/templates/boahost/viewinvoice.tpl',
      1 => 1763878061,
      2 => 'file',
    ),
  ),
  'includes' => 
  array (
  ),
),false)) {
function content_6922a4eacf15c1_33417078 (Smarty_Internal_Template $_smarty_tpl) {
?><!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="<?php echo $_smarty_tpl->tpl_vars['charset']->value;?>
" />
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?php echo $_smarty_tpl->tpl_vars['companyname']->value;?>
 - <?php echo $_smarty_tpl->tpl_vars['pagetitle']->value;?>
</title>

    <link href="<?php echo call_user_func_array( $_smarty_tpl->smarty->registered_plugins[Smarty::PLUGIN_FUNCTION]['assetPath'][0], array( array('file'=>'all.min.css'),$_smarty_tpl ) );?>
?v=<?php echo $_smarty_tpl->tpl_vars['versionHash']->value;?>
" rel="stylesheet">
    <link href="<?php echo call_user_func_array( $_smarty_tpl->smarty->registered_plugins[Smarty::PLUGIN_FUNCTION]['assetPath'][0], array( array('file'=>'theme.min.css'),$_smarty_tpl ) );?>
?v=<?php echo $_smarty_tpl->tpl_vars['versionHash']->value;?>
" rel="stylesheet">
    <link href="<?php echo $_smarty_tpl->tpl_vars['WEB_ROOT']->value;?>
/assets/css/fontawesome-all.min.css" rel="stylesheet">
    <link href="<?php echo call_user_func_array( $_smarty_tpl->smarty->registered_plugins[Smarty::PLUGIN_FUNCTION]['assetPath'][0], array( array('file'=>'invoice.min.css'),$_smarty_tpl ) );?>
?v=<?php echo $_smarty_tpl->tpl_vars['versionHash']->value;?>
" rel="stylesheet">
    <?php echo '<script'; ?>
>var whmcsBaseUrl = "<?php echo $_smarty_tpl->tpl_vars['WEB_ROOT']->value;?>
";<?php echo '</script'; ?>
>
    <?php echo '<script'; ?>
 src="<?php echo call_user_func_array( $_smarty_tpl->smarty->registered_plugins[Smarty::PLUGIN_FUNCTION]['assetPath'][0], array( array('file'=>'scripts.min.js'),$_smarty_tpl ) );?>
?v=<?php echo $_smarty_tpl->tpl_vars['versionHash']->value;?>
"><?php echo '</script'; ?>
>

    <style>
        body {
            background: #f5f7fa;
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif;
            color: #2c3e50;
            line-height: 1.6;
        }

        .invoice-container {
            max-width: 1100px;
            margin: 40px auto;
            background: white;
            box-shadow: 0 2px 8px rgba(0,0,0,0.1);
        }

        .invoice-header {
            background: #2c3e50;
            color: white;
            padding: 40px 50px;
            border-bottom: 4px solid #FF7A00;
        }

        .invoice-header img {
            max-height: 70px;
            margin-bottom: 15px;
        }

        .invoice-header h2 {
            margin: 0;
            font-size: 28px;
            font-weight: 600;
        }

        .invoice-header h3 {
            margin: 8px 0 0 0;
            font-size: 16px;
            font-weight: 400;
            opacity: 0.9;
        }

        .invoice-status-badge {
            display: inline-block;
            padding: 8px 20px;
            border-radius: 4px;
            font-weight: 600;
            font-size: 13px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .status-unpaid { background: #e74c3c; color: white; }
        .status-paid { background: #27ae60; color: white; }
        .status-draft { background: #95a5a6; color: white; }
        .status-refunded { background: #3498db; color: white; }
        .status-cancelled { background: #7f8c8d; color: white; }
        .status-collections { background: #e67e22; color: white; }

        .invoice-content {
            padding: 40px 50px;
        }

        .alert-box {
            padding: 16px 20px;
            margin-bottom: 25px;
            border-left: 4px solid;
            background: #f8f9fa;
            border-radius: 4px;
        }

        .alert-success { 
            border-left-color: #27ae60; 
            background: #d4edda;
            color: #155724;
        }
        .alert-info { 
            border-left-color: #3498db; 
            background: #d1ecf1;
            color: #0c5460;
        }
        .alert-danger { 
            border-left-color: #e74c3c; 
            background: #f8d7da;
            color: #721c24;
        }
        .alert-warning { 
            border-left-color: #f39c12; 
            background: #fff3cd;
            color: #856404;
        }

        .alert-box h4 {
            margin: 0 0 8px 0;
            font-size: 16px;
            font-weight: 600;
        }

        .alert-box p {
            margin: 0;
            font-size: 14px;
        }


        .items-table {
            margin: 30px 0;
            border: 1px solid #e9ecef;
            border-radius: 4px;
            overflow: hidden;
        }

        .items-table-header {
            background: #2c3e50;
            color: white;
            padding: 20px 25px;
        }

        .items-table-header h3 {
            margin: 0;
            font-size: 18px;
            font-weight: 600;
        }

        .items-table table {
            width: 100%;
            margin: 0;
        }

        .items-table thead {
            background: #34495e;
            color: white;
        }

        .items-table thead td {
            padding: 15px 25px;
            font-weight: 600;
            font-size: 13px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .items-table tbody td {
            padding: 14px 25px;
            border-bottom: 1px solid #f0f0f0;
            font-size: 14px;
        }

        .items-table tbody tr:hover {
            background: #f8f9fa;
        }

        .items-table .total-row {
            background: #f8f9fa;
            font-weight: 600;
            border-bottom: 1px solid #dee2e6;
        }

        .items-table .total-row:last-child {
            background: #2c3e50;
            color: white;
            font-size: 16px;
        }


        .payment-section {
            background: linear-gradient(135deg, #FF7A00 0%, #FF9500 100%);
            color: white;
            padding: 30px;
            text-align: center;
            margin: 30px 0;
            border-radius: 4px;
        }

        .payment-section h4 {
            margin: 0 0 20px 0;
            font-size: 18px;
            font-weight: 600;
        }

        .action-buttons {
            display: flex;
            gap: 15px;
            justify-content: center;
            margin: 35px 0;
            padding: 25px 0;
            border-top: 1px solid #e9ecef;
            border-bottom: 1px solid #e9ecef;
        }

        .btn-action {
            padding: 12px 28px;
            border-radius: 4px;
            font-weight: 600;
            text-decoration: none;
            transition: all 0.2s ease;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            font-size: 14px;
        }

        .btn-action:hover {
            transform: translateY(-1px);
            box-shadow: 0 4px 8px rgba(0,0,0,0.15);
            text-decoration: none;
        }

        .btn-primary {
            background: #FF7A00;
            color: white;
            border: 2px solid #FF7A00;
        }

        .btn-primary:hover {
            background: #E66D00;
            border-color: #E66D00;
        }

        .btn-secondary {
            background: white;
            color: #2c3e50;
            border: 2px solid #dee2e6;
        }

        .btn-secondary:hover {
            background: #f8f9fa;
            border-color: #adb5bd;
        }

        .footer-section {
            text-align: center;
            padding: 30px;
            background: #f8f9fa;
            border-top: 1px solid #e9ecef;
        }

        .footer-section a {
            color: #FF7A00;
            font-weight: 600;
            text-decoration: none;
        }

        .footer-section a:hover {
            color: #E66D00;
            text-decoration: underline;
        }

        .due-date-box {
            background: #fff3cd;
            border: 1px solid #ffc107;
            border-radius: 4px;
            padding: 12px 20px;
            margin-top: 15px;
            font-size: 15px;
            color: #856404;
        }

        .due-date-box strong {
            color: #664d03;
        }

        @media print {
            body {
                background: white;
            }
            .invoice-container {
                box-shadow: none;
                margin: 0;
            }
            .d-print-none {
                display: none !important;
            }
        }

        @media (max-width: 768px) {
            .invoice-header,
            .invoice-content {
                padding: 25px 20px;
            }
            .items-table thead td,
            .items-table tbody td {
                padding: 12px 15px;
            }
            .action-buttons {
                flex-direction: column;
            }
            .btn-action {
                width: 100%;
                justify-content: center;
            }
        }
    </style>
</head>
<body>

    <?php if (!$_smarty_tpl->tpl_vars['invalidInvoiceIdRequested']->value) {?>
        <!-- Header FORA do container branco -->
        <div class="invoice-header">
            <div class="container-fluid">
                <div class="row align-items-center">
                    <div class="col-md-6">
                        <img  style="max-width:300px;" src="https://painel.boahost.net/images/logos/RI0aSn1TTsA.png" title="<?php echo $_smarty_tpl->tpl_vars['companyname']->value;?>
" alt="<?php echo $_smarty_tpl->tpl_vars['companyname']->value;?>
" />
                        <h3><?php echo $_smarty_tpl->tpl_vars['pagetitle']->value;?>
</h3>
                    </div>
                    <div class="col-md-6 text-md-right">
                        <div style="margin-bottom: 15px;">
                            <?php if ($_smarty_tpl->tpl_vars['status']->value == "Draft") {?>
                                <span class="invoice-status-badge status-draft"><?php echo call_user_func_array( $_smarty_tpl->smarty->registered_plugins[Smarty::PLUGIN_FUNCTION]['lang'][0], array( array('key'=>'invoicesdraft'),$_smarty_tpl ) );?>
</span>
                            <?php } elseif ($_smarty_tpl->tpl_vars['status']->value == "Unpaid") {?>
                                <span class="invoice-status-badge status-unpaid"><?php echo call_user_func_array( $_smarty_tpl->smarty->registered_plugins[Smarty::PLUGIN_FUNCTION]['lang'][0], array( array('key'=>'invoicesunpaid'),$_smarty_tpl ) );?>
</span>
                            <?php } elseif ($_smarty_tpl->tpl_vars['status']->value == "Paid") {?>
                                <span class="invoice-status-badge status-paid"><?php echo call_user_func_array( $_smarty_tpl->smarty->registered_plugins[Smarty::PLUGIN_FUNCTION]['lang'][0], array( array('key'=>'invoicespaid'),$_smarty_tpl ) );?>
</span>
                            <?php } elseif ($_smarty_tpl->tpl_vars['status']->value == "Refunded") {?>
                                <span class="invoice-status-badge status-refunded"><?php echo call_user_func_array( $_smarty_tpl->smarty->registered_plugins[Smarty::PLUGIN_FUNCTION]['lang'][0], array( array('key'=>'invoicesrefunded'),$_smarty_tpl ) );?>
</span>
                            <?php } elseif ($_smarty_tpl->tpl_vars['status']->value == "Cancelled") {?>
                                <span class="invoice-status-badge status-cancelled"><?php echo call_user_func_array( $_smarty_tpl->smarty->registered_plugins[Smarty::PLUGIN_FUNCTION]['lang'][0], array( array('key'=>'invoicescancelled'),$_smarty_tpl ) );?>
</span>
                            <?php } elseif ($_smarty_tpl->tpl_vars['status']->value == "Collections") {?>
                                <span class="invoice-status-badge status-collections"><?php echo call_user_func_array( $_smarty_tpl->smarty->registered_plugins[Smarty::PLUGIN_FUNCTION]['lang'][0], array( array('key'=>'invoicescollections'),$_smarty_tpl ) );?>
</span>
                            <?php } elseif ($_smarty_tpl->tpl_vars['status']->value == "Payment Pending") {?>
                                <span class="invoice-status-badge status-paid"><?php echo call_user_func_array( $_smarty_tpl->smarty->registered_plugins[Smarty::PLUGIN_FUNCTION]['lang'][0], array( array('key'=>'invoicesPaymentPending'),$_smarty_tpl ) );?>
</span>
                            <?php }?>
                        </div>
                        <?php if ($_smarty_tpl->tpl_vars['status']->value == "Unpaid" || $_smarty_tpl->tpl_vars['status']->value == "Draft") {?>
                            <div class="due-date-box">
                                <strong><?php echo call_user_func_array( $_smarty_tpl->smarty->registered_plugins[Smarty::PLUGIN_FUNCTION]['lang'][0], array( array('key'=>'invoicesdatedue'),$_smarty_tpl ) );?>
:</strong> <?php echo $_smarty_tpl->tpl_vars['datedue']->value;?>

                            </div>
                        <?php }?>
                    </div>
                </div>
            </div>
        </div>
    <?php }?>

    <div class="container-fluid invoice-container">

        <?php if ($_smarty_tpl->tpl_vars['invalidInvoiceIdRequested']->value) {?>

            <div class="invoice-content">
                <div class="alert-box alert-danger">
                    <h4><?php echo call_user_func_array( $_smarty_tpl->smarty->registered_plugins[Smarty::PLUGIN_FUNCTION]['lang'][0], array( array('key'=>'error'),$_smarty_tpl ) );?>
</h4>
                    <p><?php echo call_user_func_array( $_smarty_tpl->smarty->registered_plugins[Smarty::PLUGIN_FUNCTION]['lang'][0], array( array('key'=>'invoiceserror'),$_smarty_tpl ) );?>
</p>
                </div>
            </div>

        <?php } else { ?>

            <div class="invoice-content">

                <?php if ($_smarty_tpl->tpl_vars['paymentSuccessAwaitingNotification']->value) {?>
                    <div class="alert-box alert-success">
                        <h4><?php echo call_user_func_array( $_smarty_tpl->smarty->registered_plugins[Smarty::PLUGIN_FUNCTION]['lang'][0], array( array('key'=>'success'),$_smarty_tpl ) );?>
</h4>
                        <p><?php echo call_user_func_array( $_smarty_tpl->smarty->registered_plugins[Smarty::PLUGIN_FUNCTION]['lang'][0], array( array('key'=>'invoicePaymentSuccessAwaitingNotify'),$_smarty_tpl ) );?>
</p>
                    </div>
                <?php } elseif ($_smarty_tpl->tpl_vars['paymentSuccess']->value) {?>
                    <div class="alert-box alert-success">
                        <h4><?php echo call_user_func_array( $_smarty_tpl->smarty->registered_plugins[Smarty::PLUGIN_FUNCTION]['lang'][0], array( array('key'=>'success'),$_smarty_tpl ) );?>
</h4>
                        <p><?php echo call_user_func_array( $_smarty_tpl->smarty->registered_plugins[Smarty::PLUGIN_FUNCTION]['lang'][0], array( array('key'=>'invoicepaymentsuccessconfirmation'),$_smarty_tpl ) );?>
</p>
                    </div>
                <?php } elseif ($_smarty_tpl->tpl_vars['paymentInititated']->value) {?>
                    <div class="alert-box alert-info">
                        <h4><?php echo call_user_func_array( $_smarty_tpl->smarty->registered_plugins[Smarty::PLUGIN_FUNCTION]['lang'][0], array( array('key'=>'success'),$_smarty_tpl ) );?>
</h4>
                        <p><?php echo call_user_func_array( $_smarty_tpl->smarty->registered_plugins[Smarty::PLUGIN_FUNCTION]['lang'][0], array( array('key'=>'invoicePaymentInitiated'),$_smarty_tpl ) );?>
</p>
                    </div>
                <?php } elseif ($_smarty_tpl->tpl_vars['pendingReview']->value) {?>
                    <div class="alert-box alert-info">
                        <h4><?php echo call_user_func_array( $_smarty_tpl->smarty->registered_plugins[Smarty::PLUGIN_FUNCTION]['lang'][0], array( array('key'=>'success'),$_smarty_tpl ) );?>
</h4>
                        <p><?php echo call_user_func_array( $_smarty_tpl->smarty->registered_plugins[Smarty::PLUGIN_FUNCTION]['lang'][0], array( array('key'=>'invoicepaymentpendingreview'),$_smarty_tpl ) );?>
</p>
                    </div>
                <?php } elseif ($_smarty_tpl->tpl_vars['paymentFailed']->value) {?>
                    <div class="alert-box alert-danger">
                        <h4><?php echo call_user_func_array( $_smarty_tpl->smarty->registered_plugins[Smarty::PLUGIN_FUNCTION]['lang'][0], array( array('key'=>'error'),$_smarty_tpl ) );?>
</h4>
                        <p><?php echo call_user_func_array( $_smarty_tpl->smarty->registered_plugins[Smarty::PLUGIN_FUNCTION]['lang'][0], array( array('key'=>'invoicepaymentfailedconfirmation'),$_smarty_tpl ) );?>
</p>
                    </div>
                <?php } elseif ($_smarty_tpl->tpl_vars['offlineReview']->value) {?>
                    <div class="alert-box alert-info">
                        <h4><?php echo call_user_func_array( $_smarty_tpl->smarty->registered_plugins[Smarty::PLUGIN_FUNCTION]['lang'][0], array( array('key'=>'success'),$_smarty_tpl ) );?>
</h4>
                        <p><?php echo call_user_func_array( $_smarty_tpl->smarty->registered_plugins[Smarty::PLUGIN_FUNCTION]['lang'][0], array( array('key'=>'invoiceofflinepaid'),$_smarty_tpl ) );?>
</p>
                    </div>
                <?php }?>

                <?php if ($_smarty_tpl->tpl_vars['status']->value == "Unpaid" && $_smarty_tpl->tpl_vars['paymentbutton']->value) {?>
                    <div class="payment-section d-print-none">
                        <?php echo $_smarty_tpl->tpl_vars['paymentbutton']->value;?>

                    </div>
                <?php }?>


                <?php if ($_smarty_tpl->tpl_vars['manualapplycredit']->value) {?>
                    <div class="alert-box alert-success">
                        <h4><?php echo call_user_func_array( $_smarty_tpl->smarty->registered_plugins[Smarty::PLUGIN_FUNCTION]['lang'][0], array( array('key'=>'invoiceaddcreditapply'),$_smarty_tpl ) );?>
</h4>
                        <form method="post" action="<?php echo $_SERVER['PHP_SELF'];?>
?id=<?php echo $_smarty_tpl->tpl_vars['invoiceid']->value;?>
">
                            <input type="hidden" name="applycredit" value="true" />
                            <p style="margin: 15px 0;"><?php echo call_user_func_array( $_smarty_tpl->smarty->registered_plugins[Smarty::PLUGIN_FUNCTION]['lang'][0], array( array('key'=>'invoiceaddcreditdesc1'),$_smarty_tpl ) );?>
 <strong><?php echo $_smarty_tpl->tpl_vars['totalcredit']->value;?>
</strong>. <?php echo call_user_func_array( $_smarty_tpl->smarty->registered_plugins[Smarty::PLUGIN_FUNCTION]['lang'][0], array( array('key'=>'invoiceaddcreditdesc2'),$_smarty_tpl ) );?>
. <?php echo call_user_func_array( $_smarty_tpl->smarty->registered_plugins[Smarty::PLUGIN_FUNCTION]['lang'][0], array( array('key'=>'invoiceaddcreditamount'),$_smarty_tpl ) );?>
:</p>
                            <div class="row">
                                <div class="col-md-4 offset-md-4">
                                    <div class="input-group">
                                        <input type="text" name="creditamount" value="<?php echo $_smarty_tpl->tpl_vars['creditamount']->value;?>
" class="form-control" />
                                        <div class="input-group-append">
                                            <button type="submit" class="btn btn-success">
                                                <?php echo call_user_func_array( $_smarty_tpl->smarty->registered_plugins[Smarty::PLUGIN_FUNCTION]['lang'][0], array( array('key'=>'invoiceaddcreditapply'),$_smarty_tpl ) );?>

                                            </button>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </form>
                    </div>
                <?php }?>

                <?php if ($_smarty_tpl->tpl_vars['notes']->value) {?>
                    <div class="alert-box alert-info">
                        <h4><?php echo call_user_func_array( $_smarty_tpl->smarty->registered_plugins[Smarty::PLUGIN_FUNCTION]['lang'][0], array( array('key'=>'invoicesnotes'),$_smarty_tpl ) );?>
</h4>
                        <p><?php echo $_smarty_tpl->tpl_vars['notes']->value;?>
</p>
                    </div>
                <?php }?>

                <div class="items-table">
                    <div class="items-table-header">
                        <h3><?php echo call_user_func_array( $_smarty_tpl->smarty->registered_plugins[Smarty::PLUGIN_FUNCTION]['lang'][0], array( array('key'=>'invoicelineitems'),$_smarty_tpl ) );?>
</h3>
                    </div>
                    <table>
                        <thead>
                            <tr>
                                <td><?php echo call_user_func_array( $_smarty_tpl->smarty->registered_plugins[Smarty::PLUGIN_FUNCTION]['lang'][0], array( array('key'=>'invoicesdescription'),$_smarty_tpl ) );?>
</td>
                                <td width="20%" class="text-center"><?php echo call_user_func_array( $_smarty_tpl->smarty->registered_plugins[Smarty::PLUGIN_FUNCTION]['lang'][0], array( array('key'=>'invoicesamount'),$_smarty_tpl ) );?>
</td>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
$_from = $_smarty_tpl->smarty->ext->_foreach->init($_smarty_tpl, $_smarty_tpl->tpl_vars['invoiceitems']->value, 'item');
$_smarty_tpl->tpl_vars['item']->do_else = true;
if ($_from !== null) foreach ($_from as $_smarty_tpl->tpl_vars['item']->value) {
$_smarty_tpl->tpl_vars['item']->do_else = false;
?>
                                <tr>
                                    <td><?php echo $_smarty_tpl->tpl_vars['item']->value['description'];
if ($_smarty_tpl->tpl_vars['item']->value['taxed'] == "true") {?> *<?php }?></td>
                                    <td class="text-center"><?php echo $_smarty_tpl->tpl_vars['item']->value['amount'];?>
</td>
                                </tr>
                            <?php
}
$_smarty_tpl->smarty->ext->_foreach->restore($_smarty_tpl, 1);?>
                            <tr class="total-row">
                                <td class="text-right"><?php echo call_user_func_array( $_smarty_tpl->smarty->registered_plugins[Smarty::PLUGIN_FUNCTION]['lang'][0], array( array('key'=>'invoicessubtotal'),$_smarty_tpl ) );?>
</td>
                                <td class="text-center"><?php echo $_smarty_tpl->tpl_vars['subtotal']->value;?>
</td>
                            </tr>
                            <?php if ($_smarty_tpl->tpl_vars['taxname']->value) {?>
                                <tr class="total-row">
                                    <td class="text-right"><?php echo $_smarty_tpl->tpl_vars['taxrate']->value;?>
% <?php echo $_smarty_tpl->tpl_vars['taxname']->value;?>
</td>
                                    <td class="text-center"><?php echo $_smarty_tpl->tpl_vars['tax']->value;?>
</td>
                                </tr>
                            <?php }?>
                            <?php if ($_smarty_tpl->tpl_vars['taxname2']->value) {?>
                                <tr class="total-row">
                                    <td class="text-right"><?php echo $_smarty_tpl->tpl_vars['taxrate2']->value;?>
% <?php echo $_smarty_tpl->tpl_vars['taxname2']->value;?>
</td>
                                    <td class="text-center"><?php echo $_smarty_tpl->tpl_vars['tax2']->value;?>
</td>
                                </tr>
                            <?php }?>
                            <tr class="total-row">
                                <td class="text-right"><?php echo call_user_func_array( $_smarty_tpl->smarty->registered_plugins[Smarty::PLUGIN_FUNCTION]['lang'][0], array( array('key'=>'invoicescredit'),$_smarty_tpl ) );?>
</td>
                                <td class="text-center"><?php echo $_smarty_tpl->tpl_vars['credit']->value;?>
</td>
                            </tr>
                            <tr class="total-row">
                                <td class="text-right"><?php echo call_user_func_array( $_smarty_tpl->smarty->registered_plugins[Smarty::PLUGIN_FUNCTION]['lang'][0], array( array('key'=>'invoicestotal'),$_smarty_tpl ) );?>
</td>
                                <td class="text-center"><?php echo $_smarty_tpl->tpl_vars['total']->value;?>
</td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <?php if ($_smarty_tpl->tpl_vars['taxrate']->value) {?>
                    <p style="color: #6c757d; font-size: 13px; margin-top: 10px;">* <?php echo call_user_func_array( $_smarty_tpl->smarty->registered_plugins[Smarty::PLUGIN_FUNCTION]['lang'][0], array( array('key'=>'invoicestaxindicator'),$_smarty_tpl ) );?>
</p>
                <?php }?>

                <div class="action-buttons d-print-none">
                    <a href="javascript:window.print()" class="btn-action btn-secondary">
                        <i class="fas fa-print"></i> <?php echo call_user_func_array( $_smarty_tpl->smarty->registered_plugins[Smarty::PLUGIN_FUNCTION]['lang'][0], array( array('key'=>'print'),$_smarty_tpl ) );?>

                    </a>
                    <a href="dl.php?type=i&amp;id=<?php echo $_smarty_tpl->tpl_vars['invoiceid']->value;?>
" class="btn-action btn-primary">
                        <i class="fas fa-download"></i> <?php echo call_user_func_array( $_smarty_tpl->smarty->registered_plugins[Smarty::PLUGIN_FUNCTION]['lang'][0], array( array('key'=>'invoicesdownload'),$_smarty_tpl ) );?>

                    </a>
                </div>

            </div>

            <div class="footer-section d-print-none">
                <a href="clientarea.php?action=invoices">← <?php echo call_user_func_array( $_smarty_tpl->smarty->registered_plugins[Smarty::PLUGIN_FUNCTION]['lang'][0], array( array('key'=>'invoicesbacktoclientarea'),$_smarty_tpl ) );?>
</a>
            </div>

        <?php }?>

    </div>

    <div id="fullpage-overlay" class="w-hidden">
        <div class="outer-wrapper">
            <div class="inner-wrapper">
                <img src="<?php echo $_smarty_tpl->tpl_vars['WEB_ROOT']->value;?>
/assets/img/overlay-spinner.svg" alt="">
                <br>
                <span class="msg"></span>
            </div>
        </div>
    </div>

</body>
</html>
<?php }
}
