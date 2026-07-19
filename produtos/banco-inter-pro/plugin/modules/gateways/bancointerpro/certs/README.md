# Certificados do Banco Inter (mTLS)

**Esta pasta é entregue VAZIA de propósito.** O certificado é pessoal e
intransferível de cada empresa — nenhum certificado acompanha o produto.

## Como obter

1. Acesse o **Internet Banking do Banco Inter** → *Aplicações / API* → crie (ou abra)
   a sua aplicação do produto **Cobrança (Bolepix)**.
2. Faça o download do **certificado** (`.crt`) e da **chave privada** (`.key`).
3. Anote o **Client ID** e o **Client Secret** da aplicação.

## Onde colocar

Envie os dois arquivos para esta pasta:

```
modules/gateways/bancointerpro/certs/inter.crt
modules/gateways/bancointerpro/certs/inter.key
```

Depois, em **Configurações → Sistema → Pagamentos → Banco Inter Pro**, confirme os
campos *Caminho do Certificado* e *Caminho da Chave* (os padrões já apontam para cá).
Você também pode informar um caminho absoluto fora do webroot — recomendado.

## Segurança (importante)

- A chave `.key` é o equivalente a uma senha da sua conta: **nunca** compartilhe,
  versione em Git ou envie por e-mail/chat.
- Esta pasta já vem com um `.htaccess` que **bloqueia acesso via navegador**.
  Confirme que `https://seudominio/modules/gateways/bancointerpro/certs/inter.key`
  retorna **403/404**. Se o seu servidor ignorar `.htaccess` (ex.: nginx puro),
  mova os certificados para **fora do webroot** e use o caminho absoluto.
- Permissão recomendada: `chmod 400` (leitura só para o usuário do PHP).
- Se suspeitar de vazamento, **revogue a aplicação** no Internet Banking e gere
  um novo certificado imediatamente.

## Validação

Marque **Testar Conexão** na tela de configuração e salve. O módulo valida
certificado + chave + credenciais (OAuth) e faz uma chamada real à API.
