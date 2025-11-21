<?php
/* Smarty version 3.1.48, created on 2025-05-03 10:50:01
  from '/root/jtla/www/boahost.com.br/cliente.boahost.com.br/modules/servers/plesk/templates/overview.tpl' */

/* @var Smarty_Internal_Template $_smarty_tpl */
if ($_smarty_tpl->_decodeProperties($_smarty_tpl, array (
  'version' => '3.1.48',
  'unifunc' => 'content_68161f09a99891_30876636',
  'has_nocache_code' => false,
  'file_dependency' => 
  array (
    '55d0fadd12ee4be61ed3d6fb48ba0945c5990bc1' => 
    array (
      0 => '/root/jtla/www/boahost.com.br/cliente.boahost.com.br/modules/servers/plesk/templates/overview.tpl',
      1 => 1746236881,
      2 => 'file',
    ),
  ),
  'includes' => 
  array (
  ),
),false)) {
function content_68161f09a99891_30876636 (Smarty_Internal_Template $_smarty_tpl) {
?><link href="modules/servers/plesk/css/client.css" rel="stylesheet">
<?php echo '<script'; ?>
 src="modules/servers/plesk/js/client.js"><?php echo '</script'; ?>
>

<div class="row">
    <div class="col-md-6">

        <div class="panel panel-default card mb-3">
            <div class="panel-heading card-header">
                <h3 class="panel-title card-title m-0"><?php echo call_user_func_array( $_smarty_tpl->smarty->registered_plugins[Smarty::PLUGIN_FUNCTION]['lang'][0], array( array('key'=>'packageDomain'),$_smarty_tpl ) );?>
</h3>
            </div>
            <div class="panel-body card-body text-center">

                <div class="plesk-package-details">
                    <em><?php echo htmlspecialchars($_smarty_tpl->tpl_vars['groupname']->value, ENT_QUOTES, 'UTF-8', true);?>
</em>
                    <h4 style="margin:0;"><?php echo htmlspecialchars($_smarty_tpl->tpl_vars['product']->value, ENT_QUOTES, 'UTF-8', true);?>
</h4>
                    <a href="http://<?php echo $_smarty_tpl->tpl_vars['domain']->value;?>
" target="_blank">www.<?php echo $_smarty_tpl->tpl_vars['domain']->value;?>
</a>
                </div>

                <p>
                    <a href="http://<?php echo $_smarty_tpl->tpl_vars['domain']->value;?>
" class="btn btn-default btn-sm" target="_blank"><?php echo call_user_func_array( $_smarty_tpl->smarty->registered_plugins[Smarty::PLUGIN_FUNCTION]['lang'][0], array( array('key'=>'visitwebsite'),$_smarty_tpl ) );?>
</a>
                    <a href="<?php echo $_smarty_tpl->tpl_vars['ssoLoginUrl']->value;?>
" class="btn btn-success btn-sm" target="_blank"><?php echo call_user_func_array( $_smarty_tpl->smarty->registered_plugins[Smarty::PLUGIN_FUNCTION]['lang'][0], array( array('key'=>'plesk.manageDomains'),$_smarty_tpl ) );?>
</a>
                </p>

            </div>
        </div>

        <?php if ($_smarty_tpl->tpl_vars['availableAddonProducts']->value) {?>
            <div class="panel panel-default card mb-3">
                <div class="panel-heading card-header">
                    <h3 class="panel-title card-title m-0"><?php echo call_user_func_array( $_smarty_tpl->smarty->registered_plugins[Smarty::PLUGIN_FUNCTION]['lang'][0], array( array('key'=>'addonsExtras'),$_smarty_tpl ) );?>
</h3>
                </div>
                <div class="panel-body card-body text-center mx-auto">

                    <form method="post" action="<?php echo $_smarty_tpl->tpl_vars['WEB_ROOT']->value;?>
/cart.php?a=add" class="form-inline">
                        <input type="hidden" name="serviceid" value="<?php echo $_smarty_tpl->tpl_vars['serviceid']->value;?>
" />
                        <select name="aid" class="form-control custom-select w-100 input-sm form-control-sm mr-2">
                        <?php
$_from = $_smarty_tpl->smarty->ext->_foreach->init($_smarty_tpl, $_smarty_tpl->tpl_vars['availableAddonProducts']->value, 'addonName', false, 'addonId');
$_smarty_tpl->tpl_vars['addonName']->do_else = true;
if ($_from !== null) foreach ($_from as $_smarty_tpl->tpl_vars['addonId']->value => $_smarty_tpl->tpl_vars['addonName']->value) {
$_smarty_tpl->tpl_vars['addonName']->do_else = false;
?>
                            <option value="<?php echo $_smarty_tpl->tpl_vars['addonId']->value;?>
"><?php echo htmlspecialchars($_smarty_tpl->tpl_vars['addonName']->value, ENT_QUOTES, 'UTF-8', true);?>
</option>
                        <?php
}
$_smarty_tpl->smarty->ext->_foreach->restore($_smarty_tpl, 1);?>
                        </select>
                        <button type="submit" class="btn btn-default btn-sm btn-block mt-1">
                            <i class="fas fa-shopping-cart"></i>
                            <?php echo call_user_func_array( $_smarty_tpl->smarty->registered_plugins[Smarty::PLUGIN_FUNCTION]['lang'][0], array( array('key'=>'purchaseActivate'),$_smarty_tpl ) );?>

                        </button>
                    </form>

                </div>
            </div>
        <?php }?>

    </div>
    <div class="col-md-6">

        <div class="panel card panel-default mb-3">
            <div class="panel-heading card-header">
                <h3 class="panel-title card-title m-0"><?php echo call_user_func_array( $_smarty_tpl->smarty->registered_plugins[Smarty::PLUGIN_FUNCTION]['lang'][0], array( array('key'=>'usageStats'),$_smarty_tpl ) );?>
</h3>
            </div>
            <div class="panel-body card-body text-center plesk-usage-stats">

                <div class="row">
                    <div class="col-md-6" id="diskUsage">
                        <strong><?php echo call_user_func_array( $_smarty_tpl->smarty->registered_plugins[Smarty::PLUGIN_FUNCTION]['lang'][0], array( array('key'=>'diskUsage'),$_smarty_tpl ) );?>
</strong>
                        <br/><br/>
                        <input type="text" value="<?php echo substr($_smarty_tpl->tpl_vars['diskpercent']->value,0,-1);?>
" class="usage-dial" data-fgColor="#444"
                               data-angleOffset="-125" data-angleArc="250" data-min="0"
                               data-max="<?php echo $_smarty_tpl->tpl_vars['diskPercentMax']->value;?>
"
                               data-readOnly="true" data-width="100" data-height="80"/>
                        <br/><br/>
                        <?php echo $_smarty_tpl->tpl_vars['diskusage']->value;?>
 M / <?php echo $_smarty_tpl->tpl_vars['disklimit']->value;?>
 M
                    </div>
                    <div class="col-md-6" id="bandwidthUsage">
                        <strong><?php echo call_user_func_array( $_smarty_tpl->smarty->registered_plugins[Smarty::PLUGIN_FUNCTION]['lang'][0], array( array('key'=>'bandwidthUsage'),$_smarty_tpl ) );?>
</strong>
                        <br/><br/>
                        <input type="text" value="<?php echo substr($_smarty_tpl->tpl_vars['bwpercent']->value,0,-1);?>
" class="usage-dial" data-fgColor="#d9534f"
                               data-angleOffset="-125" data-angleArc="250" data-min="0"
                               data-max="<?php echo $_smarty_tpl->tpl_vars['bwPercentMax']->value;?>
"
                               data-readOnly="true" data-width="100" data-height="80"/>
                        <br/><br/>
                        <?php echo $_smarty_tpl->tpl_vars['bwusage']->value;?>
 M / <?php echo $_smarty_tpl->tpl_vars['bwlimit']->value;?>
 M
                    </div>
                </div>
                <?php if (substr($_smarty_tpl->tpl_vars['bwpercent']->value,0,-1) > 75) {?>
                    <div class="text-danger limit-near">
                        <?php if (substr($_smarty_tpl->tpl_vars['bwpercent']->value,0,-1) > 100) {?>
                            <?php echo call_user_func_array( $_smarty_tpl->smarty->registered_plugins[Smarty::PLUGIN_FUNCTION]['lang'][0], array( array('key'=>'usageStatsBwOverLimit'),$_smarty_tpl ) );?>

                        <?php } else { ?>
                            <?php echo call_user_func_array( $_smarty_tpl->smarty->registered_plugins[Smarty::PLUGIN_FUNCTION]['lang'][0], array( array('key'=>'usageStatsBwLimitNear'),$_smarty_tpl ) );?>

                        <?php }?>
                        <?php if ($_smarty_tpl->tpl_vars['packagesupgrade']->value) {?>
                            <a href="upgrade.php?type=package&id=<?php echo $_smarty_tpl->tpl_vars['serviceid']->value;?>
" class="btn btn-sm btn-danger">
                                <i class="fas fa-arrow-circle-up"></i>
                                <?php echo call_user_func_array( $_smarty_tpl->smarty->registered_plugins[Smarty::PLUGIN_FUNCTION]['lang'][0], array( array('key'=>'usageUpgradeNow'),$_smarty_tpl ) );?>

                            </a>
                        <?php }?>
                    </div>
                <?php } elseif (substr($_smarty_tpl->tpl_vars['diskpercent']->value,0,-1) > 75) {?>
                    <div class="text-danger limit-near">
                        <?php if (substr($_smarty_tpl->tpl_vars['diskpercent']->value,0,-1) > 100) {?>
                            <?php echo call_user_func_array( $_smarty_tpl->smarty->registered_plugins[Smarty::PLUGIN_FUNCTION]['lang'][0], array( array('key'=>'usageStatsDiskOverLimit'),$_smarty_tpl ) );?>

                        <?php } else { ?>
                            <?php echo call_user_func_array( $_smarty_tpl->smarty->registered_plugins[Smarty::PLUGIN_FUNCTION]['lang'][0], array( array('key'=>'usageStatsDiskLimitNear'),$_smarty_tpl ) );?>

                        <?php }?>
                        <?php if ($_smarty_tpl->tpl_vars['packagesupgrade']->value) {?>
                            <a href="upgrade.php?type=package&id=<?php echo $_smarty_tpl->tpl_vars['serviceid']->value;?>
" class="btn btn-sm btn-danger">
                                <i class="fas fa-arrow-circle-up"></i>
                                <?php echo call_user_func_array( $_smarty_tpl->smarty->registered_plugins[Smarty::PLUGIN_FUNCTION]['lang'][0], array( array('key'=>'usageUpgradeNow'),$_smarty_tpl ) );?>

                            </a>
                        <?php }?>
                    </div>
                <?php } else { ?>
                    <div class="text-info limit-near">
                        <?php echo call_user_func_array( $_smarty_tpl->smarty->registered_plugins[Smarty::PLUGIN_FUNCTION]['lang'][0], array( array('key'=>'usageLastUpdated'),$_smarty_tpl ) );?>
 <?php echo $_smarty_tpl->tpl_vars['lastupdate']->value;?>

                    </div>
                <?php }?>

                <?php echo '<script'; ?>
 src="<?php echo $_smarty_tpl->tpl_vars['BASE_PATH_JS']->value;?>
/jquery.knob.js"><?php echo '</script'; ?>
>
                <?php echo '<script'; ?>
 type="text/javascript">
                  jQuery(function () {
                    jQuery(".usage-dial").knob({
                      'format': function (value) {
                        return value + '%';
                      }
                    });
                  });
                <?php echo '</script'; ?>
>

            </div>
        </div>

    </div>
</div>

<?php if (count($_smarty_tpl->tpl_vars['wpInstances']->value) || $_smarty_tpl->tpl_vars['allowWpClientInstall']->value) {?>
    <div class="panel card panel-default mb-3" id="pleskWordPress" data-service-id="<?php echo $_smarty_tpl->tpl_vars['serviceId']->value;?>
" data-wp-domain="<?php echo $_smarty_tpl->tpl_vars['wpDomain']->value;?>
">
        <div class="panel-heading card-header">
            <h3 class="panel-title card-title m-0">WordPress®</h3>
        </div>
        <div class="panel-body card-body">
            <div class="row<?php if (!$_smarty_tpl->tpl_vars['allowWpClientInstall']->value) {?> no-margin<?php }?>" id="wordpressInstanceRow" <?php if (!count($_smarty_tpl->tpl_vars['wpInstances']->value)) {?>style="display: none" <?php }?>>
                <div class="col-md-4">
                    <select class="form-control" id="wordPressInstances">
                        <?php
$_from = $_smarty_tpl->smarty->ext->_foreach->init($_smarty_tpl, $_smarty_tpl->tpl_vars['wpInstances']->value, 'wpInstance');
$_smarty_tpl->tpl_vars['wpInstance']->do_else = true;
if ($_from !== null) foreach ($_from as $_smarty_tpl->tpl_vars['wpInstance']->value) {
$_smarty_tpl->tpl_vars['wpInstance']->do_else = false;
?>
                            <option value="<?php echo $_smarty_tpl->tpl_vars['wpInstance']->value['instanceUrl'];?>
">
                                <?php echo $_smarty_tpl->tpl_vars['wpInstance']->value['blogTitle'];?>

                                <?php if ($_smarty_tpl->tpl_vars['wpInstance']->value['path']) {?> (<?php echo $_smarty_tpl->tpl_vars['wpInstance']->value['path'];?>
)<?php }?>
                            </option>
                        <?php
}
$_smarty_tpl->smarty->ext->_foreach->restore($_smarty_tpl, 1);?>
                    </select>
                </div>
                <div class="col-md-4">
                    <button class="btn btn-default btn-block" id="btnGoToWordPressHome">
                        <i class="fab fa-wordpress"></i>
                        <?php echo call_user_func_array( $_smarty_tpl->smarty->registered_plugins[Smarty::PLUGIN_FUNCTION]['lang'][0], array( array('key'=>'wptk.goToWebsite'),$_smarty_tpl ) );?>

                    </button>
                </div>
                <div class="col-md-4">
                    <button class="btn btn-default btn-block" id="btnGoToWordPressAdmin">
                        <i class="fas fa-users-cog"></i>
                        <?php echo call_user_func_array( $_smarty_tpl->smarty->registered_plugins[Smarty::PLUGIN_FUNCTION]['lang'][0], array( array('key'=>'wptk.goToAdmin'),$_smarty_tpl ) );?>

                    </button>
                </div>
            </div>
            <div class="row" <?php if (!$_smarty_tpl->tpl_vars['allowWpClientInstall']->value) {?>style="display: none"<?php }?>>
                <div class="col-md-12">
                    <h5><?php echo call_user_func_array( $_smarty_tpl->smarty->registered_plugins[Smarty::PLUGIN_FUNCTION]['lang'][0], array( array('key'=>'wptk.createNew'),$_smarty_tpl ) );?>
</h5>
                    <p class="small" id="newWordPressFullUrlPreview">https://<?php echo $_smarty_tpl->tpl_vars['wpDomain']->value;?>
/</p>
                </div>
                <div class="col-md-12" id="wordPressInstallResultRow" style="display: none">
                    <div class="alert alert-success" style="display: none">
                        <?php echo call_user_func_array( $_smarty_tpl->smarty->registered_plugins[Smarty::PLUGIN_FUNCTION]['lang'][0], array( array('key'=>'wptk.installationSuccess'),$_smarty_tpl ) );?>

                    </div>
                    <div class="alert alert-danger" style="display: none">
                    </div>
                </div>
                <div class="col-md-3">
                    <input type="text" class="form-control" id="wpNewBlogTitle" placeholder="New Blog Title" />
                </div>
                <div class="col-md-3">
                    <input type="text" class="form-control" id="wpNewPath" placeholder="Path (optional)" />
                </div>
                <div class="col-md-3">
                    <input type="password" class="form-control" id="wpAdminPass" placeholder="Admin Password" />
                </div>
                <div class="col-md-3">
                    <button class="btn btn-default btn-block" id="btnInstallWordpress">
                        <i class="far fa-fw fa-plus"></i>
                        <?php echo call_user_func_array( $_smarty_tpl->smarty->registered_plugins[Smarty::PLUGIN_FUNCTION]['lang'][0], array( array('key'=>'wptk.installWordPressShort'),$_smarty_tpl ) );?>

                    </button>
                </div>
            </div>
        </div>
    </div>
<?php }?>

<div class="panel card panel-default mb-3">
    <div class="panel-heading card-header">
        <h3 class="panel-title card-title m-0"><?php echo call_user_func_array( $_smarty_tpl->smarty->registered_plugins[Smarty::PLUGIN_FUNCTION]['lang'][0], array( array('key'=>'quickShortcuts'),$_smarty_tpl ) );?>
</h3>
    </div>
    <div class="panel-body card-body text-center">
        <div class="row plesk-feature-row">
            <div class="col-sm-4 col-xs-6 col-6">
                <a href="clientarea.php?action=productdetails&id=<?php echo $_smarty_tpl->tpl_vars['serviceid']->value;?>
&dosinglesignon=1&success_redirect_url=%2Fsmb%2Femail-address%2Flist"
                   target="_blank" class="d-block mb-3">
                    <img src="modules/servers/plesk/img/email_accounts.png"/>
                    <?php echo call_user_func_array( $_smarty_tpl->smarty->registered_plugins[Smarty::PLUGIN_FUNCTION]['lang'][0], array( array('key'=>'plesk.mail'),$_smarty_tpl ) );?>

                </a>
            </div>
            <div class="col-sm-4 col-xs-6 col-6">
                <a href="clientarea.php?action=productdetails&id=<?php echo $_smarty_tpl->tpl_vars['serviceid']->value;?>
&dosinglesignon=1&success_redirect_url=%2Fsmb%2Fapp%2Finstalled"
                   target="_blank" class="d-block mb-3">
                    <img src="modules/servers/plesk/img/cron_jobs.png"/>
                    <?php echo call_user_func_array( $_smarty_tpl->smarty->registered_plugins[Smarty::PLUGIN_FUNCTION]['lang'][0], array( array('key'=>'plesk.applications'),$_smarty_tpl ) );?>

                </a>
            </div>
            <div class="col-sm-4 col-xs-6 col-6">
                <a href="clientarea.php?action=productdetails&id=<?php echo $_smarty_tpl->tpl_vars['serviceid']->value;?>
&dosinglesignon=1&success_redirect_url=%2Fsmb%2Ffile-manager%2Flist"
                   target="_blank" class="d-block mb-3">
                    <img src="modules/servers/plesk/img/file_manager.png"/>
                    <?php echo call_user_func_array( $_smarty_tpl->smarty->registered_plugins[Smarty::PLUGIN_FUNCTION]['lang'][0], array( array('key'=>'fileManager'),$_smarty_tpl ) );?>

                </a>
            </div>
            <div class="col-sm-4 col-xs-6 col-6">
                <a href="clientarea.php?action=productdetails&id=<?php echo $_smarty_tpl->tpl_vars['serviceid']->value;?>
&dosinglesignon=1&success_redirect_url=%2Fsmb%2Fdatabase%2Flist"
                   target="_blank" class="d-block mb-3">
                    <img src="modules/servers/plesk/img/mysql_databases.png"/>
                    <?php echo call_user_func_array( $_smarty_tpl->smarty->registered_plugins[Smarty::PLUGIN_FUNCTION]['lang'][0], array( array('key'=>'mysqlDatabases'),$_smarty_tpl ) );?>

                </a>
            </div>
            <div class="col-sm-4 col-xs-6 col-6">
                <a href="clientarea.php?action=productdetails&id=<?php echo $_smarty_tpl->tpl_vars['serviceid']->value;?>
&dosinglesignon=1&success_redirect_url=%2Fsmb%2Fstatistics%2Fdetails"
                   target="_blank" class="d-block mb-3">
                    <img src="modules/servers/plesk/img/awstats.png"/>
                    <?php echo call_user_func_array( $_smarty_tpl->smarty->registered_plugins[Smarty::PLUGIN_FUNCTION]['lang'][0], array( array('key'=>'plesk.statistics'),$_smarty_tpl ) );?>

                </a>
            </div>
            <div class="col-sm-4 col-xs-6 col-6">
                <a href="clientarea.php?action=productdetails&id=<?php echo $_smarty_tpl->tpl_vars['serviceid']->value;?>
&dosinglesignon=1&success_redirect_url=%2Fsmb%2Fuser%2Flist"
                   target="_blank" class="d-block mb-3">
                    <img src="modules/servers/plesk/img/email_accounts.png"/>
                    <?php echo call_user_func_array( $_smarty_tpl->smarty->registered_plugins[Smarty::PLUGIN_FUNCTION]['lang'][0], array( array('key'=>'plesk.users'),$_smarty_tpl ) );?>

                </a>
            </div>
        </div>
    </div>
</div>

<div class="panel card panel-default mb-3">
    <div class="panel-heading card-header">
        <h3 class="panel-title card-title m-0"><?php echo call_user_func_array( $_smarty_tpl->smarty->registered_plugins[Smarty::PLUGIN_FUNCTION]['lang'][0], array( array('key'=>'billingOverview'),$_smarty_tpl ) );?>
</h3>
    </div>
    <div class="panel-body card-body">

        <div class="row">
            <div class="col-md-5">
                <?php if ($_smarty_tpl->tpl_vars['firstpaymentamount']->value != $_smarty_tpl->tpl_vars['recurringamount']->value) {?>
                    <div class="row" id="firstPaymentAmount">
                        <div class="col-xs-6 col-6 text-right" >
                            <?php echo call_user_func_array( $_smarty_tpl->smarty->registered_plugins[Smarty::PLUGIN_FUNCTION]['lang'][0], array( array('key'=>'firstpaymentamount'),$_smarty_tpl ) );?>

                        </div>
                        <div class="col-xs-6 col-6">
                            <?php echo $_smarty_tpl->tpl_vars['firstpaymentamount']->value;?>

                        </div>
                    </div>
                <?php }?>
                <?php if ($_smarty_tpl->tpl_vars['billingcycle']->value != $_smarty_tpl->tpl_vars['LANG']->value['orderpaymenttermonetime'] && $_smarty_tpl->tpl_vars['billingcycle']->value != $_smarty_tpl->tpl_vars['LANG']->value['orderfree']) {?>
                    <div class="row" id="recurringAmount">
                        <div class="col-xs-6 col-6 text-right">
                            <?php echo call_user_func_array( $_smarty_tpl->smarty->registered_plugins[Smarty::PLUGIN_FUNCTION]['lang'][0], array( array('key'=>'recurringamount'),$_smarty_tpl ) );?>

                        </div>
                        <div class="col-xs-6 col-6">
                            <?php echo $_smarty_tpl->tpl_vars['recurringamount']->value;?>

                        </div>
                    </div>
                <?php }?>
                <div class="row" id="billingCycle">
                    <div class="col-xs-6 col-6 text-right">
                        <?php echo call_user_func_array( $_smarty_tpl->smarty->registered_plugins[Smarty::PLUGIN_FUNCTION]['lang'][0], array( array('key'=>'orderbillingcycle'),$_smarty_tpl ) );?>

                    </div>
                    <div class="col-xs-6 col-6">
                        <?php echo $_smarty_tpl->tpl_vars['billingcycle']->value;?>

                    </div>
                </div>
                <div class="row" id="paymentMethod">
                    <div class="col-xs-6 col-6 text-right">
                        <?php echo call_user_func_array( $_smarty_tpl->smarty->registered_plugins[Smarty::PLUGIN_FUNCTION]['lang'][0], array( array('key'=>'orderpaymentmethod'),$_smarty_tpl ) );?>

                    </div>
                    <div class="col-xs-6 col-6">
                        <?php echo $_smarty_tpl->tpl_vars['paymentmethod']->value;?>

                    </div>
                </div>
            </div>
            <div class="col-md-7">
                <div class="row" id="registrationDate">
                    <div class="col-xs-6 col-6 col-xl-5 text-right">
                        <?php echo call_user_func_array( $_smarty_tpl->smarty->registered_plugins[Smarty::PLUGIN_FUNCTION]['lang'][0], array( array('key'=>'clientareahostingregdate'),$_smarty_tpl ) );?>

                    </div>
                    <div class="col-xs-6 col-6 col-xl-7">
                        <?php echo $_smarty_tpl->tpl_vars['regdate']->value;?>

                    </div>
                </div>
                <div class="row" id="nextDueDate">
                    <div class="col-xs-6 col-6 col-xl-5 text-right">
                        <?php echo call_user_func_array( $_smarty_tpl->smarty->registered_plugins[Smarty::PLUGIN_FUNCTION]['lang'][0], array( array('key'=>'clientareahostingnextduedate'),$_smarty_tpl ) );?>

                    </div>
                    <div class="col-xs-6 col-6 col-xl-7">
                        <?php echo $_smarty_tpl->tpl_vars['nextduedate']->value;?>

                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
<?php }
}
