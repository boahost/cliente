# 🔧 Guia de Diagnóstico - Hook Inter Email

## 📋 O que foi feito

### 1. **Hook Principal** (`includes/hooks/inter_email_invoice.php`)
- ✅ Melhorado com **logs detalhados** em cada etapa
- ✅ Agora captura **múltiplos templates** de e-mail de fatura:
  - `Invoice Created`
  - `Invoice Payment Request`
  - `Invoice Payment Reminder`
  - `First Invoice Overdue Notice`
  - `Second Invoice Overdue Notice`
  - `Third Invoice Overdue Notice`
- ✅ Validações completas em todas as etapas
- ✅ Mensagens de erro detalhadas

### 2. **Hook de Debug** (`includes/hooks/debug_email_templates.php`)
- 📝 Registra **TODOS** os e-mails enviados pelo WHMCS
- 📝 Mostra o nome do template, ID relacionado e subject
- ⚠️ **REMOVER após descobrir o problema!**

### 3. **Script de Teste** (`test_inter_hook.php`)
- 🧪 Testa se a fatura, cobrança e cliente existem
- 🧪 Permite enviar um e-mail de teste REAL
- 🧪 Mostra todos os dados que serão usados no e-mail

---

## 🚀 Como Testar

### **Passo 1: Criar uma fatura de teste**

1. No WHMCS admin, crie uma fatura para um cliente
2. Configure o método de pagamento como **Inter**
3. Anote o **número da fatura** (ex: 12345)

### **Passo 2: Verificar no script de teste**

Acesse no navegador:
```
https://painel.boahost.net/test_inter_hook.php?invoiceid=12345
```
*(substitua 12345 pelo ID da sua fatura)*

Isso vai mostrar:
- ✅ Se a fatura existe
- ✅ Se o método de pagamento é Inter
- ✅ Se a cobrança foi criada no Banco Inter
- ✅ Se tem linha digitável e QR Code
- ✅ Dados do cliente

### **Passo 3: Enviar e-mail de teste**

No script de teste, clique no botão **"📧 ENVIAR E-MAIL DE TESTE"**

⚠️ **ATENÇÃO:** Isso enviará um e-mail REAL para o cliente!

### **Passo 4: Verificar os logs**

1. Vá em: **Utilities > System > Activity Log**
2. Procure por mensagens com: `Hook Inter:`
3. Você deve ver algo como:

```
🔎 Hook Inter: Capturado template 'Invoice Created' - RelID: 12345
🔍 Hook Inter: Buscando fatura ID 12345...
✅ Hook Inter: Fatura #12345 encontrada. PaymentMethod: inter
🔍 Hook Inter: Buscando cobrança na tabela mod_inter_cobrancas...
✅ Hook Inter: Cobrança encontrada! Nosso Número: XXXXXXXXXX
✅ Hook Inter: Cliente encontrado: cliente@email.com
✅ Hook Inter: E-mail customizado CRIADO com sucesso...
📧 Hook Inter: Subject alterado para: 'Dados para Pagamento - Fatura #12345 - BoaHost'
```

---

## 🔍 Diagnóstico de Problemas

### ❌ **Problema 1: Nenhum log aparece**

**Causa:** O hook não está sendo carregado pelo WHMCS

**Solução:**
1. Verifique se o arquivo `includes/hooks/inter_email_invoice.php` existe
2. Verifique as permissões do arquivo (deve ser legível pelo PHP)
3. Verifique se o nome do arquivo **não começa com underscore** `_`
4. Tente renomear o arquivo para testar:
   ```bash
   cd /home/jose/projetos/jose/cliente/includes/hooks
   mv inter_email_invoice.php 001_inter_email_invoice.php
   ```

### ⚠️ **Problema 2: Logs aparecem mas e-mail não é customizado**

**Causa:** O template de e-mail usado é diferente de "Invoice Created"

**Solução:**
1. Verifique o **Hook de Debug** (`debug_email_templates.php`)
2. No Activity Log, procure por: `🔍 DEBUG EMAIL:`
3. Veja qual é o **nome real do template** sendo usado
4. Adicione esse nome na lista `$invoiceTemplates` no hook principal

Exemplo:
```php
$invoiceTemplates = [
    'Invoice Created',
    'Invoice Payment Request',
    'SEU_TEMPLATE_AQUI',  // <-- adicione aqui
];
```

### 🔄 **Problema 3: Hook captura mas cobrança não encontrada**

**Causa:** O boleto/PIX ainda não foi gerado no Banco Inter

**Solução:**
1. Acesse a fatura no admin do WHMCS
2. Clique em **"View"** na fatura
3. Isso deve acionar a criação da cobrança no Inter
4. Tente enviar o e-mail novamente

### 📧 **Problema 4: E-mail está vazio ou corrompido**

**Causa:** Problema com caracteres especiais ou encoding

**Solução:**
1. Verifique se o arquivo PHP está salvo em **UTF-8**
2. No hook, a linha `$vars['plaintext'] = 0;` força HTML
3. Teste remover emojis do e-mail se necessário

---

## 🛠️ Comandos Úteis

### Verificar se o hook existe:
```bash
ls -la /home/jose/projetos/jose/cliente/includes/hooks/inter_email_invoice.php
```

### Ver últimas linhas do Activity Log:
No admin do WHMCS:
```
Utilities > System > Activity Log > Filtrar por "Hook Inter"
```

### Forçar reenvio de e-mail de fatura:
1. No admin, vá na fatura
2. Clique em **"Email Invoice"**
3. Confirme o envio

### Desabilitar hook de debug (APÓS RESOLVER):
```bash
cd /home/jose/projetos/jose/cliente/includes/hooks
mv debug_email_templates.php _debug_email_templates.php
```
*(O underscore desabilita o hook)*

---

## 📊 Checklist Final

Antes de pedir ajuda, verifique:

- [ ] Hook principal existe em `includes/hooks/inter_email_invoice.php`
- [ ] Hook de debug existe em `includes/hooks/debug_email_templates.php`
- [ ] Testou com o script `test_inter_hook.php`
- [ ] Verificou o Activity Log e procurou por "Hook Inter:"
- [ ] Verificou o Activity Log e procurou por "DEBUG EMAIL:"
- [ ] A fatura usa método de pagamento "inter"
- [ ] A cobrança existe na tabela `mod_inter_cobrancas`
- [ ] A cobrança tem `linha_digitavel` e `qr_code` preenchidos

---

## 🆘 Ainda não funciona?

Se após todos os passos o hook ainda não funcionar:

1. **Copie TODOS os logs** do Activity Log que contenham:
   - `Hook Inter:`
   - `DEBUG EMAIL:`

2. **Execute este comando SQL** no phpMyAdmin:
   ```sql
   SELECT id, invoiceid, nosso_numero, status, 
          CHAR_LENGTH(linha_digitavel) as tam_linha,
          CHAR_LENGTH(qr_code) as tam_qr,
          created_at
   FROM mod_inter_cobrancas
   WHERE invoiceid = 12345;  -- substitua pelo ID da sua fatura
   ```

3. **Verifique se existem outros hooks de e-mail** que podem estar conflitando:
   ```bash
   ls -la /home/jose/projetos/jose/cliente/includes/hooks/
   ```

4. **Me envie:**
   - Os logs copiados
   - O resultado do SQL
   - A lista de hooks

---

## 📝 Notas Importantes

- O hook com **prioridade 1** é executado **antes** dos outros
- O WHMCS pode ter cache de hooks - reinicie o PHP-FPM se necessário:
  ```bash
  sudo systemctl restart php-fpm
  # ou
  sudo systemctl restart apache2
  ```
- Em ambiente Docker, pode ser necessário reiniciar o container

---

**Boa sorte! 🚀**

