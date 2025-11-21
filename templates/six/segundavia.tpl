{if $desabilitar}
<h1></h1>
<div class="alert alert-warning"><i class="fas fa-exclamation-triangle"></i> Estamos em manutenção!</strong></div>
{else}
{if $smarty.get.enviado eq ok}
<div class="alert alert-success"><i class="fas fa-envelope"></i> E-mail enviado com sucesso para <strong>{$smarty.get.email}</strong>.</div>
{/if}
{if $smarty.get.erro eq 1}
<div class="alert alert-danger"><i class="fas fa-envelope"></i> Não foi possível enviar o e-mail para <strong>{$smarty.get.email}</strong>.</div>
{/if}			  
{if $recaptcha}
{literal}
<script type="text/javascript">
function verifica() {
  if (document.forms[0].email.value.length == 0) {
    alert('Por favor, informe o seu EMAIL.');
	document.consulta.email.focus();
    return false;
  }
  else{	  
	var response = grecaptcha['getResponse']();
    if (response['length'] == 0) {
        alert('Efetue a validação do Captcha!');
        return false
    };
    return true		
  }
    
}
function checarEmail(){
if( document.forms[0].email.value=="" 
   || document.forms[0].email.value.indexOf('@')==-1 
     || document.forms[0].email.value.indexOf('.')==-1 )
	{
	   alert( "Por favor, informe um E-MAIL válido!" );
	   document.consulta.email.focus();
	   return false;
	}
}
</script>
{/literal}
<script src='https://www.google.com/recaptcha/api.js'></script>
{else}
{literal}
<script type="text/javascript">
function verifica() {
  if (document.forms[0].email.value.length == 0) {
    alert('Por favor, informe o seu EMAIL.');
	document.consulta.email.focus();
    return false;
  }    
}
function checarEmail(){
if( document.forms[0].email.value=="" 
   || document.forms[0].email.value.indexOf('@')==-1 
     || document.forms[0].email.value.indexOf('.')==-1 )
	{
	   alert( "Por favor, informe um E-MAIL válido!" );
	   document.consulta.email.focus();
	   return false;
	}
}
</script>
{/literal}
{/if}
{if $falha}
<div class="alert alert-danger"> 
<i class="fa fa-exclamation-triangle"></i> {$falha}
</div>
{/if}
<div class="alert alert-warning"> 
<i class="fa fa-exclamation-triangle"></i> Informe o e-mail cadastrado em nosso sistema:
</div>
<form method="post" name="consulta" action="segundavia.php" onSubmit="return verifica(this)"> 
                    <div class="row">
                        <div class="col-md-5">
                            <div class="input-group input-group-lg">
                                <input type="text" class="form-control" id="email" onchange="checarEmail();" name="email" placeholder="Informe seu e-mail" autocapitalize="none">
                                <span class="input-group-btn">
                               <input type="submit" class="btn btn-primary" value="Verificar">
							   
                          </span>
						  
						  
						  
                            </div>
                        </div>
						</div>
{if $recaptcha}</br><div class="g-recaptcha"  data-callback="correctCaptcha" data-sitekey="{$ReCAPTCHAPublicKey}"></div>{else}<br>{/if}
</form>
{if $totalemaberto=="0" && !$falha}
<h2>{$naopossui}</h2></br>
{/if}
{if $totalfaturas>= 1}
<h3>Faturas não pagas: <b>{$totalfaturas}</b>.</h3>
<div class="table-container clearfix">
    <table id="tableInvoicesList" class="table table-list">
        <thead>
            <tr>
                <th></th>
				<th>{$LANG.invoicestitle}</th>
                <th>Data Emissão</th>
                <th>{$LANG.invoicesdatedue}</th>
				<th>{$LANG.invoicestotal}</th>
				{if $linha}<th>Linha Digitável</th>{/if}
				<th>Ações</th>
            </tr>
        </thead>
		
{literal}
<script type="text/javascript">
function copyToClipboard(element) {
  let textarea = document.getElementById(element);
   textarea.select();
  document.execCommand("copy");
  alert("Copiado a linha digitável do boleto, Fatura #" + element);
}
</script>
{/literal}
		
        <tbody>
            {foreach key=num item=invoice from=$invoices}
				<tr align="center">								
					<td>{$invoice.x}</td>
					<td>{$invoice.invoicenum}</td>
                    <td><span class="hidden">{$invoice.normalisedDateCreated}</span>{$invoice.datecreated}</td>
                    <td><span class="hidden">{$invoice.normalisedDateDue}</span>{$invoice.datedue}</td>
					<td> R$ {$invoice.total}</td>
					{if $linha}<td><div class="input-group"><input id="{$invoice.invoicenum}" size="15" name="{$invoice.invoicenum}" readonly value="{$invoice.payNumber}" class="form-control"><span class="input-group-btn"><button class="btn btn-default copy-to-clipboard" onclick="copyToClipboard('{$invoice.invoicenum}')" data-toggle="tooltip" title="Copiar" type="button" data-original-title="" title=""><img src="assets/img/clippy.svg" width="15"></button></span></div></td>{/if}
					<td align="center">													
					{if $visualizar}<a data-toggle="tooltip" data-html="true" title="Visualizar Boleto <br>Fatura <b>#{$invoice.invoicenum}</b>" class="btn btn-large btn-info" target="_blank" href="{if $transparente eq on}verboleto.php?token={$invoice.idf}|{$invoice.idftransparente}{else}{$invoice.link_boleto}{/if}"><i class="fas fa-barcode fa-lg"></i> Boleto</a>{/if}
					{if $imprimir}<a data-toggle="tooltip" data-html="true" title="Imprimir Boleto <br> Fatura <b>#{$invoice.invoicenum}</b>" class="btn btn-large btn-success" target="_blank" href="{if $transparente eq on}verboleto.php?token={$invoice.idf}|{$invoice.idftransparente}|PR{else}{$invoice.link_boleto}:PR{/if}"><i class="fas fa-print fa-lg"></i> Imprimir</a>{/if}							
					{if $email}<a id="enviaremail" data-toggle="tooltip" data-html="true" title="Receber Boleto Por Email <br>Fatura <b>#{$invoice.invoicenum}</b>" onclick="return confirm('Enviar Boleto por Email - Fatura #{$invoice.invoicenum}?');" href="enviarboleto.php?token={$invoice.idf}|{$invoice.idftransparente}" class="btn btn-large btn-danger"><i class="fas fa-envelope fa-lg"></i> E-mail</a>{/if}				
					{if $cartao}<a data-toggle="tooltip" data-html="true" title="Pagar por Cartão <br> Fatura <b>#{$invoice.invoicenum}</b>" class="btn btn-sm btn-warning" target="_blank" href="{$invoice.link_cartao}"><i class="far fa-credit-card  fa-lg"></i> Cartão</a>{/if}					
					</td>
				</tr>
             {/foreach}
				
			
			
        </tbody>
    </table>
</div>
{/if}
{/if}