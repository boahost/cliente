<?php
/* Smarty version 3.1.48, created on 2025-05-02 23:09:54
  from '/root/jtla/www/boahost.com.br/cliente.boahost.com.br/templates/boahost/includes/navbar.tpl' */

/* @var Smarty_Internal_Template $_smarty_tpl */
if ($_smarty_tpl->_decodeProperties($_smarty_tpl, array (
  'version' => '3.1.48',
  'unifunc' => 'content_68157af2585956_36057127',
  'has_nocache_code' => false,
  'file_dependency' => 
  array (
    'a940aa04610e2bce6da96579cf93dfbcf592e7b2' => 
    array (
      0 => '/root/jtla/www/boahost.com.br/cliente.boahost.com.br/templates/boahost/includes/navbar.tpl',
      1 => 1746236882,
      2 => 'file',
    ),
  ),
  'includes' => 
  array (
  ),
),false)) {
function content_68157af2585956_36057127 (Smarty_Internal_Template $_smarty_tpl) {
$_from = $_smarty_tpl->smarty->ext->_foreach->init($_smarty_tpl, $_smarty_tpl->tpl_vars['navbar']->value, 'item');
$_smarty_tpl->tpl_vars['item']->index = -1;
$_smarty_tpl->tpl_vars['item']->do_else = true;
if ($_from !== null) foreach ($_from as $_smarty_tpl->tpl_vars['item']->value) {
$_smarty_tpl->tpl_vars['item']->do_else = false;
$_smarty_tpl->tpl_vars['item']->index++;
$_smarty_tpl->tpl_vars['item']->first = !$_smarty_tpl->tpl_vars['item']->index;
$__foreach_item_1_saved = $_smarty_tpl->tpl_vars['item'];
?>
    <li menuItemName="<?php echo $_smarty_tpl->tpl_vars['item']->value->getName();?>
" class="d-block<?php if ($_smarty_tpl->tpl_vars['item']->first) {?> no-collapse<?php }
if ($_smarty_tpl->tpl_vars['item']->value->hasChildren()) {?> dropdown no-collapse<?php }
if ($_smarty_tpl->tpl_vars['item']->value->getClass()) {?> <?php echo $_smarty_tpl->tpl_vars['item']->value->getClass();
}?>" id="<?php echo $_smarty_tpl->tpl_vars['item']->value->getId();?>
">
        <a class="<?php if (!(isset($_smarty_tpl->tpl_vars['rightDrop']->value)) || !$_smarty_tpl->tpl_vars['rightDrop']->value) {?>pr-4<?php }
if ($_smarty_tpl->tpl_vars['item']->value->hasChildren()) {?> dropdown-toggle" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false" href="#"<?php } else { ?>" href="<?php echo $_smarty_tpl->tpl_vars['item']->value->getUri();?>
"<?php }
if ($_smarty_tpl->tpl_vars['item']->value->getAttribute('target')) {?> target="<?php echo $_smarty_tpl->tpl_vars['item']->value->getAttribute('target');?>
"<?php }?>>
            <?php if ($_smarty_tpl->tpl_vars['item']->value->hasIcon()) {?><i class="<?php echo $_smarty_tpl->tpl_vars['item']->value->getIcon();?>
"></i>&nbsp;<?php }?>
            <?php echo $_smarty_tpl->tpl_vars['item']->value->getLabel();?>

            <?php if ($_smarty_tpl->tpl_vars['item']->value->hasBadge()) {?>&nbsp;<span class="badge"><?php echo $_smarty_tpl->tpl_vars['item']->value->getBadge();?>
</span><?php }?>
        </a>
        <?php if ($_smarty_tpl->tpl_vars['item']->value->hasChildren()) {?>
           <ul class="dropdown-menu dropdown-menu-right">
   <li menuItemName="Edit Account Details" class="dropdown-item" id="Secondary_Navbar-Account-Edit_Account_Details">
      <a href="/clientarea.php?action=details" class="dropdown-item px-2 py-0">
      Meus Dados
      </a>
   </li>
   <li menuItemName="User Management" class="dropdown-item" id="Secondary_Navbar-Account-User_Management">
      <a href="/account/users" class="dropdown-item px-2 py-0">
     Usuários
      </a>
   </li>
   <li menuItemName="Contacts" class="dropdown-item" id="Secondary_Navbar-Account-Contacts">
      <a href="/account/contacts" class="dropdown-item px-2 py-0">
      Contatos
      </a>
   </li>
   <li menuItemName="Email History" class="dropdown-item" id="Secondary_Navbar-Account-Email_History">
      <a href="/clientarea.php?action=emails" class="dropdown-item px-2 py-0">
      E-mail recebidos
      </a>
   </li>
   <div class="dropdown-divider"></div>
   <li menuItemName="Profile" class="dropdown-item" id="Secondary_Navbar-Account-Profile">
      <a href="/user/profile" class="dropdown-item px-2 py-0">
      Meu Perfil
      </a>
   </li>
   <li menuItemName="Change Password" class="dropdown-item" id="Secondary_Navbar-Account-Change_Password">
      <a href="/user/password" class="dropdown-item px-2 py-0">
      Alterar senha
      </a>
   </li>
   <li menuItemName="Security Settings" class="dropdown-item" id="Secondary_Navbar-Account-Security_Settings">
      <a href="/user/security" class="dropdown-item px-2 py-0">
      Configurações de Segurança
      </a>
   </li>
   <div class="dropdown-divider"></div>
   <li menuItemName="Logout" class="dropdown-item" id="Secondary_Navbar-Account-Logout">
      <a href="/logout.php" class="dropdown-item px-2 py-0">
      Sair
      </a>
   </li>
</ul>
        <?php }?>
    </li>
<?php
$_smarty_tpl->tpl_vars['item'] = $__foreach_item_1_saved;
}
$_smarty_tpl->smarty->ext->_foreach->restore($_smarty_tpl, 1);
if (!(isset($_smarty_tpl->tpl_vars['rightDrop']->value)) || !$_smarty_tpl->tpl_vars['rightDrop']->value) {?>
    <li class="d-none dropdown collapsable-dropdown">
        <a class="dropdown-toggle" href="#" id="navbarDropdownMenu" role="button" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
            <?php echo call_user_func_array( $_smarty_tpl->smarty->registered_plugins[Smarty::PLUGIN_FUNCTION]['lang'][0], array( array('key'=>'more'),$_smarty_tpl ) );?>

        </a>
        <ul class="collapsable-dropdown-menu dropdown-menu" aria-labelledby="navbarDropdownMenu">
        </ul>
    </li>
<?php }
}
}
