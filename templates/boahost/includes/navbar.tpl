{foreach $navbar as $item}
    <li menuItemName="{$item->getName()}" class="d-block{if $item@first} no-collapse{/if}{if $item->hasChildren()} dropdown no-collapse{/if}{if $item->getClass()} {$item->getClass()}{/if}" id="{$item->getId()}">
        <a class="{if !isset($rightDrop) || !$rightDrop}pr-4{/if}{if $item->hasChildren()} dropdown-toggle" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false" href="#"{else}" href="{$item->getUri()}"{/if}{if $item->getAttribute('target')} target="{$item->getAttribute('target')}"{/if}>
            {if $item->hasIcon()}<i class="{$item->getIcon()}"></i>&nbsp;{/if}
            {$item->getLabel()}
            {if $item->hasBadge()}&nbsp;<span class="badge">{$item->getBadge()}</span>{/if}
        </a>
        {if $item->hasChildren()}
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
        {/if}
    </li>
{/foreach}
{if !isset($rightDrop) || !$rightDrop}
    <li class="d-none dropdown collapsable-dropdown">
        <a class="dropdown-toggle" href="#" id="navbarDropdownMenu" role="button" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
            {lang key='more'}
        </a>
        <ul class="collapsable-dropdown-menu dropdown-menu" aria-labelledby="navbarDropdownMenu">
        </ul>
    </li>
{/if}
