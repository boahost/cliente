# Troubleshooting — Banco Inter Pro

Sintoma → causa provável → o que fazer. Ordenado pelo que mais aparece.

## Licença

### "Informe a sua Chave de Licença"
Campo vazio. Cole a chave (formato `BIP-XXXX-XXXX-XXXX-XXXX`) recebida por
e-mail / disponível na área do cliente. Sem espaços.

### "Chave de licença não encontrada"
Chave digitada errada (falta um bloco, sobrou espaço) **ou** o pedido ainda não
foi aceito no WHMCS do vendedor. Confira na área do cliente.

### "Esta licença está registrada para outro domínio"
1 licença = 1 domínio. A licença travou no **primeiro domínio** que a usou.
Se você migrou de domínio ou instalou em homologação por engano, peça a
liberação no suporte (é só limpar o domínio da licença).

> Atenção: `cliente.com`, `www.cliente.com` e `https://cliente.com/whmcs` são
> tratados como **o mesmo** domínio. Se está dando conflito, o domínio é outro
> mesmo.

### "Sua licença está suspensa"
Quase sempre fatura em aberto no WHMCS do vendedor. Pague e a liberação é
automática (pode levar até 12h pelo cache — veja *Forçar revalidação*).

### "Não foi possível revalidar a licença nos últimos 5 dias"
O servidor não consegue chegar em `cliente.boahost.com.br:443`. Teste:

```bash
curl -sI https://cliente.boahost.com.br/licenca/verificar.php | head -1
```

Se falhar: firewall de saída, DNS ou proxy do servidor. Libere HTTPS de saída.

### "Não foi possível validar a licença com segurança (resposta não autenticada)"
**Isto não é erro comum.** Significa que a resposta chegou com assinatura
inválida — indica proxy/antivírus interceptando HTTPS (SSL inspection) ou
tentativa de interferência. Verifique se há proxy corporativo/WAF no caminho.

### "Arquivos do módulo foram alterados"
Integridade quebrada. Ou alguém editou os arquivos, ou o upload foi incompleto/
corrompido (FTP em modo ASCII é o clássico). **Reinstale** a partir do ZIP
oficial baixado na área do cliente, usando modo **binário**.

### Forçar revalidação agora (sem esperar as 12h de cache)
```sql
DELETE FROM mod_bancointerpro_license WHERE k = 'cache';
```
O próximo acesso revalida. (Não apague a linha `install_id`.)

## Certificado / conexão com o Inter

### "Certificado não encontrado" ao testar conexão
O caminho está errado ou o PHP não tem permissão de leitura. Confira:
```bash
ls -la modules/gateways/bancointerpro/certs/
```
Use caminho **absoluto** se estiver fora do webroot. Permissão: `chmod 400` e
dono = usuário do PHP.

### "Token OK, mas a API recusou (HTTP 401)"
**Conta Corrente** ausente ou errada. Preencha só os dígitos, **sem** o dígito
verificador. É de longe a causa nº 1 de 401.

### "cURL #35 / #58 / #60 (problema com o certificado SSL/mTLS)"
O `.crt`/`.key` estão corrompidos, trocados entre si, ou o `.key` está protegido
por senha (não suportado). Baixe novamente do Internet Banking.

### Falha de conexão / timeout
Firewall de saída bloqueando `cdpj.partners.bancointer.com.br:443`.

## Boletos

### "Valor mínimo da cobrança no Inter é R$ 2,50"
Regra do banco, não do módulo. Faturas abaixo de R$ 2,50 não geram boleto.

### "CPF/CNPJ do cliente não encontrado"
O módulo procura um campo customizado de **cliente** com "CPF", "CNPJ" ou
"Documento" no nome. Crie-o e preencha no cadastro do cliente.

### Boleto não é gerado e a fatura mostra erro
Veja o **Último erro** na fatura (admin) e o *Module Log*
(Ajuda → Logs de Módulo, filtrando `bancointerpro`).

### Pagamento não baixa a fatura sozinho
1. O webhook foi registrado? (marque *Registrar Webhook* e salve)
2. A URL do webhook é acessível publicamente pela internet?
3. O módulo **sempre reconfere na API** antes de baixar — se o Inter ainda não
   marcou como recebido, ele espera. O cron também reconcilia periodicamente.

### Valor do boleto ficou desatualizado
Se a fatura mudou de valor, o módulo **cancela e regera** o boleto
automaticamente. Se não regerou, veja o *Último erro*.

## Download / atualização

### "Este link de download expirou"
Links valem poucos minutos e são atados ao seu IP. Gere um novo na área do
cliente. (Se seu IP muda a cada request — proxy/CDN — avise o suporte.)

### "Link inválido para este dispositivo"
Você abriu o link em outra máquina/rede. Gere um novo de onde vai baixar.

## Ambiente

### "A extensão PHP openssl não está habilitada"
Obrigatória (o certificado do Inter e a licença dependem dela). Habilite no PHP.

### "O ionCube Loader precisa estar instalado"
O pacote é protegido com ionCube. Instale o Loader (grátis) para a sua versão do
PHP: https://get-loader.ioncube.com

## Como pedir suporte

Abra um ticket em https://cliente.boahost.com.br com:
1. Versão do módulo e do WHMCS · versão do PHP
2. Domínio licenciado
3. Print da caixa **Status da Licença**
4. **Último erro** da fatura (se for problema de emissão)
5. Trecho do *Module Log* (`bancointerpro`) — o secret já vai mascarado
