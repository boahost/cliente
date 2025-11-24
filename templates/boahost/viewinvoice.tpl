<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="{$charset}" />
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{$companyname} - {$pagetitle}</title>

    <link href="{assetPath file='all.min.css'}?v={$versionHash}" rel="stylesheet">
    <link href="{assetPath file='theme.min.css'}?v={$versionHash}" rel="stylesheet">
    <link href="{$WEB_ROOT}/assets/css/fontawesome-all.min.css" rel="stylesheet">
    <link href="{assetPath file='invoice.min.css'}?v={$versionHash}" rel="stylesheet">
    <script>var whmcsBaseUrl = "{$WEB_ROOT}";</script>
    <script src="{assetPath file='scripts.min.js'}?v={$versionHash}"></script>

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

    {if !$invalidInvoiceIdRequested}
        <!-- Header FORA do container branco -->
        <div class="invoice-header">
            <div class="container-fluid">
                <div class="row align-items-center">
                    <div class="col-md-6">
                        <img  style="max-width:300px;" src="https://painel.boahost.net/images/logos/RI0aSn1TTsA.png" title="{$companyname}" alt="{$companyname}" />
                        <h3>{$pagetitle}</h3>
                    </div>
                    <div class="col-md-6 text-md-right">
                        <div style="margin-bottom: 15px;">
                            {if $status eq "Draft"}
                                <span class="invoice-status-badge status-draft">{lang key='invoicesdraft'}</span>
                            {elseif $status eq "Unpaid"}
                                <span class="invoice-status-badge status-unpaid">{lang key='invoicesunpaid'}</span>
                            {elseif $status eq "Paid"}
                                <span class="invoice-status-badge status-paid">{lang key='invoicespaid'}</span>
                            {elseif $status eq "Refunded"}
                                <span class="invoice-status-badge status-refunded">{lang key='invoicesrefunded'}</span>
                            {elseif $status eq "Cancelled"}
                                <span class="invoice-status-badge status-cancelled">{lang key='invoicescancelled'}</span>
                            {elseif $status eq "Collections"}
                                <span class="invoice-status-badge status-collections">{lang key='invoicescollections'}</span>
                            {elseif $status eq "Payment Pending"}
                                <span class="invoice-status-badge status-paid">{lang key='invoicesPaymentPending'}</span>
                            {/if}
                        </div>
                        {if $status eq "Unpaid" || $status eq "Draft"}
                            <div class="due-date-box">
                                <strong>{lang key='invoicesdatedue'}:</strong> {$datedue}
                            </div>
                        {/if}
                    </div>
                </div>
            </div>
        </div>
    {/if}

    <div class="container-fluid invoice-container">

        {if $invalidInvoiceIdRequested}

            <div class="invoice-content">
                <div class="alert-box alert-danger">
                    <h4>{lang key='error'}</h4>
                    <p>{lang key='invoiceserror'}</p>
                </div>
            </div>

        {else}

            <div class="invoice-content">

                {if $paymentSuccessAwaitingNotification}
                    <div class="alert-box alert-success">
                        <h4>{lang key='success'}</h4>
                        <p>{lang key='invoicePaymentSuccessAwaitingNotify'}</p>
                    </div>
                {elseif $paymentSuccess}
                    <div class="alert-box alert-success">
                        <h4>{lang key='success'}</h4>
                        <p>{lang key='invoicepaymentsuccessconfirmation'}</p>
                    </div>
                {elseif $paymentInititated}
                    <div class="alert-box alert-info">
                        <h4>{lang key='success'}</h4>
                        <p>{lang key='invoicePaymentInitiated'}</p>
                    </div>
                {elseif $pendingReview}
                    <div class="alert-box alert-info">
                        <h4>{lang key='success'}</h4>
                        <p>{lang key='invoicepaymentpendingreview'}</p>
                    </div>
                {elseif $paymentFailed}
                    <div class="alert-box alert-danger">
                        <h4>{lang key='error'}</h4>
                        <p>{lang key='invoicepaymentfailedconfirmation'}</p>
                    </div>
                {elseif $offlineReview}
                    <div class="alert-box alert-info">
                        <h4>{lang key='success'}</h4>
                        <p>{lang key='invoiceofflinepaid'}</p>
                    </div>
                {/if}

                {if $status eq "Unpaid" && $paymentbutton}
                    <div class="payment-section d-print-none">
                        {$paymentbutton}
                    </div>
                {/if}


                {if $manualapplycredit}
                    <div class="alert-box alert-success">
                        <h4>{lang key='invoiceaddcreditapply'}</h4>
                        <form method="post" action="{$smarty.server.PHP_SELF}?id={$invoiceid}">
                            <input type="hidden" name="applycredit" value="true" />
                            <p style="margin: 15px 0;">{lang key='invoiceaddcreditdesc1'} <strong>{$totalcredit}</strong>. {lang key='invoiceaddcreditdesc2'}. {lang key='invoiceaddcreditamount'}:</p>
                            <div class="row">
                                <div class="col-md-4 offset-md-4">
                                    <div class="input-group">
                                        <input type="text" name="creditamount" value="{$creditamount}" class="form-control" />
                                        <div class="input-group-append">
                                            <button type="submit" class="btn btn-success">
                                                {lang key='invoiceaddcreditapply'}
                                            </button>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </form>
                    </div>
                {/if}

                {if $notes}
                    <div class="alert-box alert-info">
                        <h4>{lang key='invoicesnotes'}</h4>
                        <p>{$notes}</p>
                    </div>
                {/if}

                <div class="items-table">
                    <div class="items-table-header">
                        <h3>{lang key='invoicelineitems'}</h3>
                    </div>
                    <table>
                        <thead>
                            <tr>
                                <td>{lang key='invoicesdescription'}</td>
                                <td width="20%" class="text-center">{lang key='invoicesamount'}</td>
                            </tr>
                        </thead>
                        <tbody>
                            {foreach $invoiceitems as $item}
                                <tr>
                                    <td>{$item.description}{if $item.taxed eq "true"} *{/if}</td>
                                    <td class="text-center">{$item.amount}</td>
                                </tr>
                            {/foreach}
                            <tr class="total-row">
                                <td class="text-right">{lang key='invoicessubtotal'}</td>
                                <td class="text-center">{$subtotal}</td>
                            </tr>
                            {if $taxname}
                                <tr class="total-row">
                                    <td class="text-right">{$taxrate}% {$taxname}</td>
                                    <td class="text-center">{$tax}</td>
                                </tr>
                            {/if}
                            {if $taxname2}
                                <tr class="total-row">
                                    <td class="text-right">{$taxrate2}% {$taxname2}</td>
                                    <td class="text-center">{$tax2}</td>
                                </tr>
                            {/if}
                            <tr class="total-row">
                                <td class="text-right">{lang key='invoicescredit'}</td>
                                <td class="text-center">{$credit}</td>
                            </tr>
                            <tr class="total-row">
                                <td class="text-right">{lang key='invoicestotal'}</td>
                                <td class="text-center">{$total}</td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                {if $taxrate}
                    <p style="color: #6c757d; font-size: 13px; margin-top: 10px;">* {lang key='invoicestaxindicator'}</p>
                {/if}

                <div class="action-buttons d-print-none">
                    <a href="javascript:window.print()" class="btn-action btn-secondary">
                        <i class="fas fa-print"></i> {lang key='print'}
                    </a>
                    <a href="dl.php?type=i&amp;id={$invoiceid}" class="btn-action btn-primary">
                        <i class="fas fa-download"></i> {lang key='invoicesdownload'}
                    </a>
                </div>

            </div>

            <div class="footer-section d-print-none">
                <a href="clientarea.php?action=invoices">← {lang key='invoicesbacktoclientarea'}</a>
            </div>

        {/if}

    </div>

    <div id="fullpage-overlay" class="w-hidden">
        <div class="outer-wrapper">
            <div class="inner-wrapper">
                <img src="{$WEB_ROOT}/assets/img/overlay-spinner.svg" alt="">
                <br>
                <span class="msg"></span>
            </div>
        </div>
    </div>

</body>
</html>
