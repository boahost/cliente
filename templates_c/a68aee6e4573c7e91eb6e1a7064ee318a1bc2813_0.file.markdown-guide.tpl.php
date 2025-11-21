<?php
/* Smarty version 3.1.48, created on 2025-10-26 06:29:41
  from '/root/jtla/www/boahost.com.br/cliente.boahost.com.br/templates/boahost/markdown-guide.tpl' */

/* @var Smarty_Internal_Template $_smarty_tpl */
if ($_smarty_tpl->_decodeProperties($_smarty_tpl, array (
  'version' => '3.1.48',
  'unifunc' => 'content_68fdea05980c71_84548432',
  'has_nocache_code' => false,
  'file_dependency' => 
  array (
    'a68aee6e4573c7e91eb6e1a7064ee318a1bc2813' => 
    array (
      0 => '/root/jtla/www/boahost.com.br/cliente.boahost.com.br/templates/boahost/markdown-guide.tpl',
      1 => 1746236882,
      2 => 'file',
    ),
  ),
  'includes' => 
  array (
  ),
),false)) {
function content_68fdea05980c71_84548432 (Smarty_Internal_Template $_smarty_tpl) {
?><h4><?php echo call_user_func_array( $_smarty_tpl->smarty->registered_plugins[Smarty::PLUGIN_FUNCTION]['lang'][0], array( array('key'=>'markdown.emphasis'),$_smarty_tpl ) );?>
</h4>
<pre>
**<strong><?php echo call_user_func_array( $_smarty_tpl->smarty->registered_plugins[Smarty::PLUGIN_FUNCTION]['lang'][0], array( array('key'=>'markdown.bold'),$_smarty_tpl ) );?>
</strong>**
*<em><?php echo call_user_func_array( $_smarty_tpl->smarty->registered_plugins[Smarty::PLUGIN_FUNCTION]['lang'][0], array( array('key'=>'markdown.italics'),$_smarty_tpl ) );?>
</em>*</pre>

<h4><?php echo call_user_func_array( $_smarty_tpl->smarty->registered_plugins[Smarty::PLUGIN_FUNCTION]['lang'][0], array( array('key'=>'markdown.headers'),$_smarty_tpl ) );?>
</h4>
<pre>
# <?php echo call_user_func_array( $_smarty_tpl->smarty->registered_plugins[Smarty::PLUGIN_FUNCTION]['lang'][0], array( array('key'=>'markdown.bigHeader'),$_smarty_tpl ) );?>

## <?php echo call_user_func_array( $_smarty_tpl->smarty->registered_plugins[Smarty::PLUGIN_FUNCTION]['lang'][0], array( array('key'=>'markdown.mediumHeader'),$_smarty_tpl ) );?>

### <?php echo call_user_func_array( $_smarty_tpl->smarty->registered_plugins[Smarty::PLUGIN_FUNCTION]['lang'][0], array( array('key'=>'markdown.smallHeader'),$_smarty_tpl ) );?>

#### <?php echo call_user_func_array( $_smarty_tpl->smarty->registered_plugins[Smarty::PLUGIN_FUNCTION]['lang'][0], array( array('key'=>'markdown.tinyHeader'),$_smarty_tpl ) );?>
</pre>

<h4><?php echo call_user_func_array( $_smarty_tpl->smarty->registered_plugins[Smarty::PLUGIN_FUNCTION]['lang'][0], array( array('key'=>'markdown.lists'),$_smarty_tpl ) );?>
</h4>
<pre>
* <?php echo call_user_func_array( $_smarty_tpl->smarty->registered_plugins[Smarty::PLUGIN_FUNCTION]['lang'][0], array( array('key'=>'markdown.genericListItem'),$_smarty_tpl ) );?>

* <?php echo call_user_func_array( $_smarty_tpl->smarty->registered_plugins[Smarty::PLUGIN_FUNCTION]['lang'][0], array( array('key'=>'markdown.genericListItem'),$_smarty_tpl ) );?>

* <?php echo call_user_func_array( $_smarty_tpl->smarty->registered_plugins[Smarty::PLUGIN_FUNCTION]['lang'][0], array( array('key'=>'markdown.genericListItem'),$_smarty_tpl ) );?>


1. <?php echo call_user_func_array( $_smarty_tpl->smarty->registered_plugins[Smarty::PLUGIN_FUNCTION]['lang'][0], array( array('key'=>'markdown.numberedListItem'),$_smarty_tpl ) );?>

2. <?php echo call_user_func_array( $_smarty_tpl->smarty->registered_plugins[Smarty::PLUGIN_FUNCTION]['lang'][0], array( array('key'=>'markdown.numberedListItem'),$_smarty_tpl ) );?>

3. <?php echo call_user_func_array( $_smarty_tpl->smarty->registered_plugins[Smarty::PLUGIN_FUNCTION]['lang'][0], array( array('key'=>'markdown.numberedListItem'),$_smarty_tpl ) );?>
</pre>

<h4><?php echo call_user_func_array( $_smarty_tpl->smarty->registered_plugins[Smarty::PLUGIN_FUNCTION]['lang'][0], array( array('key'=>'markdown.links'),$_smarty_tpl ) );?>
</h4>
<pre>[<?php echo call_user_func_array( $_smarty_tpl->smarty->registered_plugins[Smarty::PLUGIN_FUNCTION]['lang'][0], array( array('key'=>'markdown.textToDisplay'),$_smarty_tpl ) );?>
](<?php echo call_user_func_array( $_smarty_tpl->smarty->registered_plugins[Smarty::PLUGIN_FUNCTION]['lang'][0], array( array('key'=>'markdown.exampleLink'),$_smarty_tpl ) );?>
)</pre>

<h4><?php echo call_user_func_array( $_smarty_tpl->smarty->registered_plugins[Smarty::PLUGIN_FUNCTION]['lang'][0], array( array('key'=>'markdown.quotes'),$_smarty_tpl ) );?>
</h4>
<pre>
> <?php echo call_user_func_array( $_smarty_tpl->smarty->registered_plugins[Smarty::PLUGIN_FUNCTION]['lang'][0], array( array('key'=>'markdown.thisIsAQuote'),$_smarty_tpl ) );?>

> <?php echo call_user_func_array( $_smarty_tpl->smarty->registered_plugins[Smarty::PLUGIN_FUNCTION]['lang'][0], array( array('key'=>'markdown.quoteMultipleLines'),$_smarty_tpl ) );?>
</pre>

<h4><?php echo call_user_func_array( $_smarty_tpl->smarty->registered_plugins[Smarty::PLUGIN_FUNCTION]['lang'][0], array( array('key'=>'markdown.tables'),$_smarty_tpl ) );?>
</h4>
<pre>
| <?php echo call_user_func_array( $_smarty_tpl->smarty->registered_plugins[Smarty::PLUGIN_FUNCTION]['lang'][0], array( array('key'=>'markdown.columnOne'),$_smarty_tpl ) );?>
 | <?php echo call_user_func_array( $_smarty_tpl->smarty->registered_plugins[Smarty::PLUGIN_FUNCTION]['lang'][0], array( array('key'=>'markdown.columnTwo'),$_smarty_tpl ) );?>
 | <?php echo call_user_func_array( $_smarty_tpl->smarty->registered_plugins[Smarty::PLUGIN_FUNCTION]['lang'][0], array( array('key'=>'markdown.columnThree'),$_smarty_tpl ) );?>
 |
| -------- | -------- | -------- |
| <?php echo call_user_func_array( $_smarty_tpl->smarty->registered_plugins[Smarty::PLUGIN_FUNCTION]['lang'][0], array( array('key'=>'markdown.john'),$_smarty_tpl ) );?>
     | <?php echo call_user_func_array( $_smarty_tpl->smarty->registered_plugins[Smarty::PLUGIN_FUNCTION]['lang'][0], array( array('key'=>'markdown.doe'),$_smarty_tpl ) );?>
      | <?php echo call_user_func_array( $_smarty_tpl->smarty->registered_plugins[Smarty::PLUGIN_FUNCTION]['lang'][0], array( array('key'=>'markdown.male'),$_smarty_tpl ) );?>
     |
| <?php echo call_user_func_array( $_smarty_tpl->smarty->registered_plugins[Smarty::PLUGIN_FUNCTION]['lang'][0], array( array('key'=>'markdown.mary'),$_smarty_tpl ) );?>
     | <?php echo call_user_func_array( $_smarty_tpl->smarty->registered_plugins[Smarty::PLUGIN_FUNCTION]['lang'][0], array( array('key'=>'markdown.smith'),$_smarty_tpl ) );?>
    | <?php echo call_user_func_array( $_smarty_tpl->smarty->registered_plugins[Smarty::PLUGIN_FUNCTION]['lang'][0], array( array('key'=>'markdown.female'),$_smarty_tpl ) );?>
   |

<em><?php echo call_user_func_array( $_smarty_tpl->smarty->registered_plugins[Smarty::PLUGIN_FUNCTION]['lang'][0], array( array('key'=>'markdown.withoutAligning'),$_smarty_tpl ) );?>
</em>

| <?php echo call_user_func_array( $_smarty_tpl->smarty->registered_plugins[Smarty::PLUGIN_FUNCTION]['lang'][0], array( array('key'=>'markdown.columnOne'),$_smarty_tpl ) );?>
 | <?php echo call_user_func_array( $_smarty_tpl->smarty->registered_plugins[Smarty::PLUGIN_FUNCTION]['lang'][0], array( array('key'=>'markdown.columnTwo'),$_smarty_tpl ) );?>
 | <?php echo call_user_func_array( $_smarty_tpl->smarty->registered_plugins[Smarty::PLUGIN_FUNCTION]['lang'][0], array( array('key'=>'markdown.columnThree'),$_smarty_tpl ) );?>
 |
| -------- | -------- | -------- |
| <?php echo call_user_func_array( $_smarty_tpl->smarty->registered_plugins[Smarty::PLUGIN_FUNCTION]['lang'][0], array( array('key'=>'markdown.john'),$_smarty_tpl ) );?>
 | <?php echo call_user_func_array( $_smarty_tpl->smarty->registered_plugins[Smarty::PLUGIN_FUNCTION]['lang'][0], array( array('key'=>'markdown.doe'),$_smarty_tpl ) );?>
 | <?php echo call_user_func_array( $_smarty_tpl->smarty->registered_plugins[Smarty::PLUGIN_FUNCTION]['lang'][0], array( array('key'=>'markdown.male'),$_smarty_tpl ) );?>
 |
| <?php echo call_user_func_array( $_smarty_tpl->smarty->registered_plugins[Smarty::PLUGIN_FUNCTION]['lang'][0], array( array('key'=>'markdown.mary'),$_smarty_tpl ) );?>
 | <?php echo call_user_func_array( $_smarty_tpl->smarty->registered_plugins[Smarty::PLUGIN_FUNCTION]['lang'][0], array( array('key'=>'markdown.smith'),$_smarty_tpl ) );?>
 | <?php echo call_user_func_array( $_smarty_tpl->smarty->registered_plugins[Smarty::PLUGIN_FUNCTION]['lang'][0], array( array('key'=>'markdown.female'),$_smarty_tpl ) );?>
 |</pre>

<h4><?php echo call_user_func_array( $_smarty_tpl->smarty->registered_plugins[Smarty::PLUGIN_FUNCTION]['lang'][0], array( array('key'=>'markdown.displayingCode'),$_smarty_tpl ) );?>
</h4>
<pre>
`var example = "hello!";`

<em><?php echo call_user_func_array( $_smarty_tpl->smarty->registered_plugins[Smarty::PLUGIN_FUNCTION]['lang'][0], array( array('key'=>'markdown.spanningMultipleLines'),$_smarty_tpl ) );?>
</em>

```
var example = "hello!";
alert(example);
```</pre>
<?php }
}
