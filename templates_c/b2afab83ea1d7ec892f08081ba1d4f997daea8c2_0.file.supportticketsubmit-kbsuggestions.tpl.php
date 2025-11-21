<?php
/* Smarty version 3.1.48, created on 2025-01-27 09:01:52
  from '/home/sites/boahost.com.br/cliente/templates/boahost/supportticketsubmit-kbsuggestions.tpl' */

/* @var Smarty_Internal_Template $_smarty_tpl */
if ($_smarty_tpl->_decodeProperties($_smarty_tpl, array (
  'version' => '3.1.48',
  'unifunc' => 'content_679775b04c9636_88655122',
  'has_nocache_code' => false,
  'file_dependency' => 
  array (
    'b2afab83ea1d7ec892f08081ba1d4f997daea8c2' => 
    array (
      0 => '/home/sites/boahost.com.br/cliente/templates/boahost/supportticketsubmit-kbsuggestions.tpl',
      1 => 1737865018,
      2 => 'file',
    ),
  ),
  'includes' => 
  array (
  ),
),false)) {
function content_679775b04c9636_88655122 (Smarty_Internal_Template $_smarty_tpl) {
?><h3 class="card-title"><?php echo call_user_func_array( $_smarty_tpl->smarty->registered_plugins[Smarty::PLUGIN_FUNCTION]['lang'][0], array( array('key'=>'kbsuggestions'),$_smarty_tpl ) );?>
</h3>

<p><?php echo call_user_func_array( $_smarty_tpl->smarty->registered_plugins[Smarty::PLUGIN_FUNCTION]['lang'][0], array( array('key'=>'kbsuggestionsexplanation'),$_smarty_tpl ) );?>
</p>

<div class="kbarticles list-group mb-3">
    <?php
$_from = $_smarty_tpl->smarty->ext->_foreach->init($_smarty_tpl, $_smarty_tpl->tpl_vars['kbarticles']->value, 'kbarticle');
$_smarty_tpl->tpl_vars['kbarticle']->do_else = true;
if ($_from !== null) foreach ($_from as $_smarty_tpl->tpl_vars['kbarticle']->value) {
$_smarty_tpl->tpl_vars['kbarticle']->do_else = false;
?>
        <div class="list-group-item kb-article-item">
            <a href="knowledgebase.php?action=displayarticle&id=<?php echo $_smarty_tpl->tpl_vars['kbarticle']->value['id'];?>
" target="_blank">
                <i class="fal fa-file-alt fa-fw text-black-50"></i>
                <?php echo $_smarty_tpl->tpl_vars['kbarticle']->value['title'];?>

                <small><?php echo $_smarty_tpl->tpl_vars['kbarticle']->value['article'];?>
...</small>
            </a>
        </div>
    <?php
}
$_smarty_tpl->smarty->ext->_foreach->restore($_smarty_tpl, 1);?>
</div>
<?php }
}
