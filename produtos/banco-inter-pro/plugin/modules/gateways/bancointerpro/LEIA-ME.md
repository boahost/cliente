# Banco Inter Pro para WHMCS — Instalação

Gateway de **Boleto + PIX** via API de Cobrança (Bolepix) do Banco Inter.

## Requisitos

- WHMCS 8.x
- PHP 8.1+ com **ionCube Loader** habilitado
- Extensões: `curl` (TLS 1.2/mTLS), `openssl`, `json`, `mbstring`
- Aplicação de **Cobrança (Bolepix)** no Internet Banking do Inter, com
  certificado (`.crt`) e chave (`.key`)

## 1. Instalar

Extraia o ZIP **na raiz do seu WHMCS**. Os arquivos vão para:

```
modules/gateways/bancointerpro.php
modules/gateways/bancointerpro/...
modules/gateways/callback/bancointerpro.php
```

## 2. Certificado

Coloque `inter.crt` e `inter.key` em `modules/gateways/bancointerpro/certs/`
(ou em um caminho **fora do webroot**, o que é mais seguro).
Leia `certs/README.md` — ele explica como obter os arquivos e como protegê-los.

## 3. Ativar e configurar

**Configurações → Sistema → Módulos de Pagamento → Banco Inter Pro** → *Ativar*.

Preencha:

| Campo | O que é |
|---|---|
| **Ambiente** | `Produção` (use `Sandbox` só para testes) |
| **Client ID / Client Secret** | Da sua aplicação no Internet Banking |
| **Caminho do Certificado / da Chave** | Onde você colocou o `.crt` e o `.key` |
| **Conta Corrente** | Só dígitos, sem o dígito verificador. Obrigatório se a aplicação tiver mais de uma conta |
| **Multa / Juros** | Percentuais aplicados após o vencimento (`0` para não aplicar) |
| **Beneficiário (2ª linha)** | A razão social da **sua** empresa, exibida no PDF |

## 4. Validar

1. Marque **Testar Conexão** e salve → deve aparecer *"Conexão OK!"*.
2. Marque **Registrar Webhook** e salve → registra a URL de confirmação
   automática de pagamento no Inter.

> **Erro 401 no teste?** Quase sempre é a **Conta Corrente** ausente ou errada.

## 5. Requisito do cliente final

O módulo precisa do **CPF/CNPJ do cliente** para emitir o boleto. Garanta que
exista um campo customizado de cliente com "CPF", "CNPJ" ou "Documento" no nome
e que ele esteja preenchido.

## Como funciona no dia a dia

- Fatura criada → boleto/PIX emitido automaticamente.
- E-mail da fatura → sai com o **PDF do boleto em anexo**.
- Cliente paga → o Inter avisa por webhook e a fatura **baixa sozinha**
  (o módulo sempre reconfere na API antes de dar baixa).
- Fatura cancelada → a cobrança é cancelada no Inter.
- Valor da fatura alterado → o boleto é **regenerado** com o novo valor.

## Suporte

Abra um ticket em https://cliente.boahost.com.br com:
o número da versão, o domínio licenciado e o print do erro.
Se for erro de emissão, inclua o **Último erro** exibido na fatura do admin.

---

Produto proprietário © BoaHost. Uso sujeito à licença (`LICENCA.md`).
Licença válida para **1 domínio**.
