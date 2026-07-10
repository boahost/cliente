<?php
if($params['codbarras']){							
$link_direto=''.$GLOBALS['tr_iugu_16'].' '.fromMySQLDate($consultarInvoice->due_date).'<br /> '.$link_taxas.' '.$GLOBALS['tr_iugu_17'].' '.$consultarInvoice->digitable_line.'<br /><center><img src="'.$consultarInvoice->barcode.'" style="cursor:hand" border="0"></center>'.$GLOBALS['tr_iugu_18'].' <a href="'.$linkBoleto.'" title="'.$GLOBALS['tr_iugu_15'].'" alt="'.$GLOBALS['tr_iugu_15'].'" target="'.$params['alvo'].'">'.$GLOBALS['tr_iugu_19'].'</a><br/>';	
}
else{
$link_direto=''.$GLOBALS['tr_iugu_16'].' '.fromMySQLDate($consultarInvoice->due_date).'<br /> '.$link_taxas.' '.$GLOBALS['tr_iugu_17'].' '.$consultarInvoice->digitable_line.'<br />'.$GLOBALS['tr_iugu_18'].' <a href="'.$linkBoleto.'" title="'.$GLOBALS['tr_iugu_15'].'" alt="'.$GLOBALS['tr_iugu_15'].'" target="'.$params['alvo'].'">'.$GLOBALS['tr_iugu_19'].'</a><br />';	
}
?>