# Gateway Banco Inter (Boleto + PIX) — WHMCS

Emissão de boleto/PIX via API do Banco Inter (Cobrança Bolepix), com:
- Geração automática do boleto ao criar a fatura
- Anexo do **PDF oficial** do boleto no e-mail do cliente (fallback gerado enquanto o oficial não fica pronto)
- Linha digitável + PIX copia-e-cola na tela da fatura
- Confirmação **automática** de pagamento via webhook
- Cancelamento da cobrança ao cancelar a fatura (e botão manual no admin)

## Arquivos
```
modules/gateways/inter.php                 Módulo gateway (config, tela da fatura)
modules/gateways/inter/functions.php       Lógica compartilhada (API, geração, PDF, cancelamento)
modules/gateways/inter/hooks.php           Hooks (criação, e-mail, cancelamento, admin, cron)
modules/gateways/inter/pdf.php             PDF fallback (TCPDF)
modules/gateways/inter/lib/InterOAuth.php  Cliente OAuth2 + mTLS
modules/gateways/inter/certs/              Certificado (.crt) e chave (.key) — protegido
modules/gateways/callback/inter.php        Webhook de pagamento + download do PDF
```

## Passo a passo de configuração

1. **Certificado**: coloque `inter.crt` e `inter.key` (baixados no Internet Banking do Inter) em
   `modules/gateways/inter/certs/`. Garanta permissão de leitura para o PHP.

2. **Ativar o módulo**: WHMCS Admin → *Configurações → Sistema → Pagamentos → Gerenciar Gateways de Pagamento* →
   selecione **Banco Inter (Boleto + PIX)** e ative.

3. **Preencher credenciais** (na mesma tela):
   - Ambiente: **Produção**
   - Client ID / Client Secret (da aplicação de Cobrança no Inter)
   - Caminho do Certificado: `modules/gateways/inter/certs/inter.crt`
   - Caminho da Chave: `modules/gateways/inter/certs/inter.key`
   - Conta Corrente (se a aplicação tiver mais de uma conta)
   - Multa (%) e Juros (%) — opcionais

4. **Testar Conexão**: marque a opção **Testar Conexão** e salve. Deve aparecer "Conexão OK!".
   Se der erro de certificado, revise os caminhos/permissões.

5. **Registrar Webhook**: marque **Registrar Webhook** e salve. Isso cadastra no Inter a URL:
   `https://SEU-DOMINIO/modules/gateways/callback/inter.php`
   (é por aqui que o pagamento é confirmado automaticamente).

6. **Campo CPF/CNPJ**: é necessário um campo customizado de cliente contendo o documento
   (nomes aceitos: "CPF/CNPJ", "CPF ou CNPJ", "CNPJ", "CPF" ou "Documento").
   Sem o documento, a cobrança não é emitida.

## Como funciona o pagamento
- Fatura criada com método **Banco Inter** → boleto/PIX emitidos automaticamente.
- Cliente paga (boleto ou PIX) → o Inter chama o webhook → a fatura é marcada como **Paga**.
- Backstop: o *Cron Diário* do WHMCS também reconcilia pagamentos e baixa PDFs pendentes,
  caso algum webhook não chegue. (Basta o cron padrão do WHMCS estar ativo.)

## Banco de dados
Tabela `mod_inter_cobrancas` (criada na ativação do módulo). Guarda código da cobrança,
linha digitável, PIX, PDF (base64), status e dados de pagamento.

## Observação
A integração antiga baseada em hooks foi movida para
`includes/hooks/_backup_inter_old/` (arquivos `.bak`, inativos). Não reative-a —
esta nova versão substitui completamente aquela.
