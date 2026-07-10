<?php

use WHMCS\Database\Capsule;

global $CONFIG;

if ($paymentmodule=="iugu" && $status=="Unpaid"){ // verifica se a fatura é iugu e se não foi paga.
	
	$iugu = Capsule::table('iugu')->where('invoice', $invoiceid)->orderBy('id', 'desc')->first(); 	
	
	if ($iugu->secure_url){
		include ROOTDIR."/modules/gateways/iugu/gerarpdf.php";		
	}
	else{
		include ROOTDIR . '/templates/'.$CONFIG['Template'].'/invoicepdf_nativo.tpl'; // se não possuir PIX gera PDF padrão.		
	}	
  
}
elseif ($paymentmodule=="iugupix" && $status=="Unpaid"){ // verifica se a fatura é iugu e se não foi paga.
	
	$iugu = Capsule::table('iugupix')->where('invoice', $invoiceid)->orderBy('id', 'desc')->first(); 		
	
	if ($iugu->qrcode){
		include ROOTDIR."/modules/gateways/iugupix/gerarpdf.php";		
	}
	else{
		include ROOTDIR . '/templates/'.$CONFIG['Template'].'/invoicepdf_nativo.tpl'; // se não possuir PIX gera PDF padrão.		
	}	
  
}
elseif ($paymentmodule=="inter" && $status=="Unpaid"){ // Banco Inter: o PDF da fatura passa a ser o boleto.
	include ROOTDIR."/modules/gateways/inter/invoicepdf.php";
}
else{
	include ROOTDIR . '/templates/'.$CONFIG['Template'].'/invoicepdf_nativo.tpl'; // se não for juno boleto gera o PDF padrão.
}
?>