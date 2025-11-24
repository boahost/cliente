<?php
/* Smarty version 3.1.48, created on 2025-11-22 17:17:04
  from '/root/jtla/www/boahost.net/app.boahost.net/cliente/templates/boahost/includes/flashmessage.tpl' */

/* @var Smarty_Internal_Template $_smarty_tpl */
if ($_smarty_tpl->_decodeProperties($_smarty_tpl, array (
  'version' => '3.1.48',
  'unifunc' => 'content_69221a40203e63_14073099',
  'has_nocache_code' => false,
  'file_dependency' => 
  array (
    '9f2cc0354104b102f0ae97023ea8710e91fdded0' => 
    array (
      0 => '/root/jtla/www/boahost.net/app.boahost.net/cliente/templates/boahost/includes/flashmessage.tpl',
      1 => 1763842425,
      2 => 'file',
    ),
  ),
  'includes' => 
  array (
  ),
),false)) {
function content_69221a40203e63_14073099 (Smarty_Internal_Template $_smarty_tpl) {
$_prefixVariable1 = get_flash_message();
$_smarty_tpl->_assignInScope('message', $_prefixVariable1);
if ($_prefixVariable1) {?>
    <div class="alert alert-<?php if ($_smarty_tpl->tpl_vars['message']->value['type'] == "error") {?>danger<?php } elseif ($_smarty_tpl->tpl_vars['message']->value['type'] == 'success') {?>success<?php } elseif ($_smarty_tpl->tpl_vars['message']->value['type'] == 'warning') {?>warning<?php } else { ?>info<?php }
if ((isset($_smarty_tpl->tpl_vars['align']->value))) {?> text-<?php echo $_smarty_tpl->tpl_vars['align']->value;
}?>">
        <?php echo $_smarty_tpl->tpl_vars['message']->value['text'];?>

    </div>
<?php }
}
}
