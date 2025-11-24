<?php

use WHMCS\Database\Capsule;

global $CONFIG;

// Segundo a documentação do WHMCS, essas variáveis devem estar disponíveis
// Se não estiverem, buscar do banco de dados
if (!isset($invoiceid) || empty($invoiceid)) {
    $invoiceid = $_GET['id'] ?? $_GET['invoiceid'] ?? 0;
}

if (!isset($paymentmodule) || !isset($status)) {
    if ($invoiceid) {
        $invoice = Capsule::table('tblinvoices')->where('id', $invoiceid)->first();
        if ($invoice) {
            $paymentmodule = $invoice->paymentmethod ?? '';
            $status = $invoice->status ?? '';
        }
    }
}

if ($paymentmodule=="iugu" && $status=="Unpaid"){ // verifica se a fatura é iugu e se não foi paga.
	
	$iugu = Capsule::table('iugu')->where('invoice', $invoiceid)->orderBy('id', 'desc')->first(); 	
	
	if ($iugu->secure_url){
		include ROOTDIR."/modules/gateways/iugu/gerarpdf.php";		
	}
	else{
		include ROOTDIR . '/templates/'.$CONFIG['Template'].'/invoicepdf_nativo.tpl'; // se não possuir PIX gera PDF padrão.		
	}	
  
}
elseif ($paymentmodule=="pixjuno" && $status=="Unpaid"){ // verifica se a fatura é juno pix e se não foi paga.
	
	$pixJuno = Capsule::table('pix_juno')->where('invoice', $invoiceid)->orderBy('id', 'desc')->first(); 	
	
	if ($pixJuno->imageInBase64){
		include ROOTDIR."/modules/gateways/pixjuno/gerarpdf.php";		
	}
	else{
		include ROOTDIR . '/templates/'.$CONFIG['Template'].'/invoicepdf_nativo.tpl'; // se não possuir PIX gera PDF padrão.		
	}	
  
}
elseif ($paymentmodule=="boletofacil" && $status=="Unpaid"){ // verifica se a fatura é juno boleto e se não foi paga.

	$boletoJuno = Capsule::table('faturas_boletofacil')->where('fatura', $invoiceid)->orderBy('id', 'desc')->first();
		
	$consultaLink=simplexml_load_string($boletoJuno->xml);
	
	if ($consultaLink->data->charges->charge->link){
		include ROOTDIR."/modules/gateways/boletofacil/gerarpdf.php"; //faz o carregamento do Juno Boleto (PDF)	
	}
	else{
		include ROOTDIR . '/templates/'.$CONFIG['Template'].'/invoicepdf_nativo.tpl'; // se não for juno boleto gera o PDF padrão.		
	}
}
else{
	// Para todos os outros gateways (incluindo Inter): gera PDF padrão do WHMCS
	// O invoicepdf_nativo.tpl já verifica se é Inter e gera o PDF personalizado
	include ROOTDIR . '/templates/'.$CONFIG['Template'].'/invoicepdf_nativo.tpl';
}
?>