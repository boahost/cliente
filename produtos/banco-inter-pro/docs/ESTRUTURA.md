# Estrutura do projeto — Banco Inter Pro for WHMCS

Este repositório é o **projeto do produto**, não o que o cliente instala.
O que o cliente recebe é o ZIP gerado em `release/` a partir de `plugin/`.

```
banco-inter-pro/
├── plugin/          O plugin em si (vira o ZIP). Espelha o layout do WHMCS.
├── server/          Lado servidor (SEU WHMCS): License API + download seguro.
├── build/           Scripts de build: codificação ionCube + empacotamento.
├── release/         Saída: ZIPs versionados, prontos para venda.
├── docs/            Documentação técnica e guias.
├── tests/           Testes automatizados.
├── README.md        Visão geral do produto.
├── CHANGELOG.md     Histórico de versões.
└── LICENCA.md       Licença de uso (EULA) entregue ao cliente.
```

## `plugin/` — o produto instalável

Espelha exatamente a árvore do WHMCS, para o cliente poder extrair o ZIP na raiz
da instalação dele:

```
plugin/modules/gateways/
├── bancointerpro.php              Entrada do gateway (WHMCS exige nome = slug).
│                                  Metadados, campos de config, tela da fatura.
├── callback/
│   └── bancointerpro.php          Webhook de pagamento + entrega do PDF.
└── bancointerpro/
    ├── functions.php              Núcleo: API, geração/cancelamento, PDF, pagamento.
    ├── hooks.php                  Hooks WHMCS (criação de fatura, e-mail, cron, admin).
    ├── pdf.php                    PDF fallback do boleto (TCPDF).
    ├── invoicepdf.php             Layout do PDF da fatura (white-label).
    ├── lib/
    │   └── OAuthClient.php        Cliente OAuth2 + mTLS da API do Inter.
    ├── lang/                      Traduções (i18n).
    ├── db/
    │   ├── schema.sql             Esquema das tabelas (referência).
    │   └── email_templates.sql    Templates de e-mail opcionais.
    ├── certs/                     VAZIA. O cliente coloca o certificado dele aqui.
    │   ├── .htaccess              Bloqueia acesso web aos certificados.
    │   └── README.md              Como obter/instalar o certificado com segurança.
    ├── logo.png                   Logo exibido no admin do WHMCS.
    ├── whmcs.json                 Manifesto do módulo.
    └── LEIA-ME.md                 Instruções de instalação para o cliente.
```

**Por que o plugin não usa `src/` com PSR-4?** O WHMCS carrega módulos de gateway
por **convenção de nome**: o arquivo precisa se chamar `<slug>.php` e as funções
precisam ter o prefixo `<slug>_`. Essas funções de entrada são obrigatoriamente
globais. O padrão adotado (usado também pelos módulos premium de mercado) é:
entrada procedural fina + classes em `lib/` fazendo o trabalho. As classes de
serviço namespaceadas (`BoaHost\BancoInterPro\...`) entram na Fase 2, chamadas a
partir dessas funções de entrada.

## `server/` — o que roda no SEU WHMCS

Não vai no ZIP do cliente. Contém a **License API** (validação assinada em RSA
sobre o WHMCS Licensing Addon) e o **download seguro** (links temporários
assinados). Detalhado em `docs/ARQUITETURA.md`.

## `build/` — geração de release

Scripts que: (1) codificam o PHP com o **ionCube Encoder**, (2) montam a árvore
final, (3) geram o ZIP versionado e assinado em `release/`. O ionCube Encoder é
uma ferramenta **paga e separada** — o build roda onde ela está licenciada.
Passo a passo em `docs/BUILD-IONCUBE.md`.

## `release/` — o que se vende

ZIPs por versão (`banco-inter-pro-1.0.0.zip`) + hash/assinatura de cada pacote.
É o arquivo que o WHMCS entrega no download seguro do cliente.

## `tests/`

Testes das partes puras (normalização de data/telefone, conversão de linha
digitável em código de barras, validação de licença). O núcleo que fala com a API
do Inter é testado com HTTP mockado.
