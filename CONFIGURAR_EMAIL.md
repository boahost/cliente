# 📧 Configurar Envio de E-mails no Docker

## ✅ O que foi instalado:

- ✅ **msmtp** - MTA leve para Docker
- ✅ **PHP configurado** para usar msmtp
- ✅ **Script automático** para configurar SMTP no startup

---

## 🚀 Como Configurar:

### **1. Editar docker-compose.yml**

Descomente e configure as variáveis de ambiente SMTP:

```yaml
environment:
  - APACHE_DOCUMENT_ROOT=/var/www/html
  - SMTP_HOST=smtp.gmail.com          # Servidor SMTP
  - SMTP_PORT=587                      # Porta (587 para TLS, 465 para SSL)
  - SMTP_USER=seuemail@gmail.com      # Seu e-mail
  - SMTP_PASSWORD=suasenha             # Senha ou App Password
  - SMTP_FROM=noreply@boahost.net     # E-mail de envio
  - SMTP_AUTH=on                       # Autenticação (on/off)
  - SMTP_TLS=on                        # TLS (on/off)
```

---

## 📮 Exemplos de Configuração:

### **Gmail:**
```yaml
- SMTP_HOST=smtp.gmail.com
- SMTP_PORT=587
- SMTP_USER=seuemail@gmail.com
- SMTP_PASSWORD=sua_senha_de_app      # Gerar em: https://myaccount.google.com/apppasswords
- SMTP_FROM=seuemail@gmail.com
- SMTP_AUTH=on
- SMTP_TLS=on
```

### **SendGrid (Grátis 100 emails/dia):**
```yaml
- SMTP_HOST=smtp.sendgrid.net
- SMTP_PORT=587
- SMTP_USER=apikey
- SMTP_PASSWORD=SG.xxxxxxxxxxxxx      # API Key do SendGrid
- SMTP_FROM=noreply@seudominio.com
- SMTP_AUTH=on
- SMTP_TLS=on
```

### **Mailgun (Grátis 5000 emails/mês):**
```yaml
- SMTP_HOST=smtp.mailgun.org
- SMTP_PORT=587
- SMTP_USER=postmaster@mg.seudominio.com
- SMTP_PASSWORD=sua_senha_mailgun
- SMTP_FROM=noreply@seudominio.com
- SMTP_AUTH=on
- SMTP_TLS=on
```

### **Mailtrap (Apenas Testes):**
```yaml
- SMTP_HOST=smtp.mailtrap.io
- SMTP_PORT=587
- SMTP_USER=seu_user_mailtrap
- SMTP_PASSWORD=sua_senha_mailtrap
- SMTP_FROM=test@example.com
- SMTP_AUTH=on
- SMTP_TLS=on
```

---

## 🔨 Como Aplicar:

### **1. Parar o container:**
```bash
docker-compose down
```

### **2. Rebuildar a imagem:**
```bash
docker-compose build
```

### **3. Subir novamente:**
```bash
docker-compose up -d
```

### **4. Verificar se configurou:**
```bash
docker-compose logs web | grep msmtp
```

Deve aparecer: **"✅ msmtp configurado com sucesso!"**

---

## 🧪 Testar Envio:

### **Teste 1: Via linha de comando**
```bash
docker exec -it whmcs-web bash
echo "Teste de e-mail" | msmtp -a default seuemail@gmail.com
```

### **Teste 2: Via PHP**
```bash
docker exec -it whmcs-web php -r "mail('seuemail@gmail.com', 'Teste', 'Funcionou!');"
```

### **Teste 3: Via WHMCS**
1. No admin: **Utilities > Email Tester**
2. Digite seu e-mail
3. Clique em "Send Test Email"

---

## 🔍 Troubleshooting:

### **Erro: "Could not send mail"**
- Verifique se as credenciais estão corretas
- Verifique os logs: `docker-compose logs web`
- Verifique o log do msmtp: `docker exec whmcs-web cat /var/log/msmtp.log`

### **Gmail não funciona:**
- Ative **"Acesso de apps menos seguros"** OU
- Gere uma **"Senha de app"**: https://myaccount.google.com/apppasswords
- Use a senha de app no lugar da senha normal

### **Erro de TLS:**
Tente mudar para:
```yaml
- SMTP_PORT=465
- SMTP_TLS=off
```

---

## ✅ Agora o Hook do Inter vai funcionar!

Quando configurar o SMTP corretamente, o hook `inter_email_boleto.php` vai:
1. ✅ Interceptar e-mails de fatura Inter
2. ✅ Adicionar linha digitável do boleto
3. ✅ Adicionar chave PIX
4. ✅ Enviar tudo automaticamente!

---

**Dúvidas? Configure e teste!** 🚀

