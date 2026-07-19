# Arquitetura — Banco Inter Pro for WHMCS

> Documento vivo. Fase 1 (isolamento/estrutura) está implementada; as fases 2–5
> (licenciamento, servidor, build, docs finais) estão especificadas aqui e serão
> implementadas em sequência.

## 1. Visão geral

Três atores: o **plugin** (roda no WHMCS do cliente), o **seu servidor** (WHMCS da
BoaHost, que licencia e distribui) e a **API do Banco Inter**.

```mermaid
flowchart LR
  subgraph C["WHMCS do CLIENTE"]
    G["Gateway Banco Inter Pro<br/>(protegido com ionCube)"]
    LC["LicenseClient"]
    Cache[("Cache local criptografado<br/>token assinado (grace offline)")]
    G --> LC --> Cache
  end
  subgraph B["Seu servidor (BoaHost)"]
    API["License API<br/>HTTPS + assinatura RSA"]
    LA["WHMCS Licensing Addon"]
    DL["Download seguro<br/>links temporários assinados"]
    API --> LA
    LA --> DB[("Licenças:<br/>domínio, status, expiração, versão")]
  end
  subgraph I["Banco Inter"]
    INT["API Cobrança Bolepix<br/>OAuth2 + mTLS"]
  end
  LC -->|"POST assinado + nonce"| API
  API -->|"resposta assinada RSA"| LC
  G -->|"boleto/PIX"| INT
  G -.->|"baixar update"| DL
```

## 2. Fluxo de licenciamento (validação)

Regra do produto: **1 licença = 1 domínio = 1 cliente**.

```mermaid
sequenceDiagram
  autonumber
  participant M as Plugin (cliente)
  participant K as Cache criptografado
  participant S as License API (BoaHost)
  M->>K: existe token válido dentro do grace?
  alt Cache válido
    K-->>M: OK — opera offline
  else Precisa validar
    M->>S: {licença, domínio, fingerprint, versão, nonce, HMAC}
    S->>S: licença existe? ativa? domínio confere? versão permitida?
    alt Tudo OK
      S-->>M: resposta ASSINADA (RSA) {ok, expira_em, grace, nonce}
      M->>M: verifica assinatura + nonce (anti-replay)
      M->>K: grava token assinado
      M-->>M: LIBERA o gateway
    else Falha (expirada/suspensa/domínio errado)
      S-->>M: resposta assinada {erro, motivo}
      M-->>M: BLOQUEIA com mensagem clara ao admin
    end
  end
```

**Estados tratados:** inexistente · ativa · expirada · suspensa · cancelada ·
domínio não autorizado · versão não permitida.

**Falha controlada:** o plugin nunca "quebra" o WHMCS. Ele desativa a emissão de
novas cobranças e mostra um aviso no admin. Cobranças **já emitidas** continuam
sendo conciliadas (não punir o pagador final por um problema comercial).

## 3. Grace period (operação offline)

Se a License API estiver fora do ar, o plugin **não pode parar de vender**. A
resposta de validação inclui um token assinado com validade (`grace`). Enquanto
dentro do grace, o plugin opera lendo o cache local (criptografado, atado ao
fingerprint da instalação — copiar o cache para outro servidor não funciona).
Esgotado o grace sem revalidar, o plugin entra em modo bloqueado.

```mermaid
stateDiagram-v2
  [*] --> Validando
  Validando --> Ativo: resposta assinada OK
  Validando --> Grace: servidor inacessível (cache ainda válido)
  Grace --> Ativo: revalidou
  Grace --> Bloqueado: grace expirou
  Ativo --> Validando: TTL do cache venceu
  Validando --> Bloqueado: licença inválida/expirada/suspensa
  Bloqueado --> Ativo: licença regularizada
```

## 4. Proteção com ionCube

```mermaid
flowchart TB
  A["Código-fonte (repo privado)"] --> B{"build/encode.sh"}
  B -->|"ionCube Encoder"| C["PHP codificado"]
  B --> D["Arquivos deixados EM ABERTO<br/>(certs/, *.md, *.sql, logo)"]
  C --> E["Árvore final"]
  D --> E
  E --> F["ZIP + hash SHA-256 + assinatura"]
  F --> G["release/"]
  G --> H["Download seguro no WHMCS"]
```

**O que é codificado:** todo o PHP com lógica de negócio e, principalmente, o
`LicenseClient` (senão bastaria apagar a checagem). **O que fica aberto:** o que
não é código (`.md`, `.sql`, `logo.png`, `.htaccess`) — não há ganho em codificar
e atrapalha o suporte.

> ⚠️ O **ionCube Encoder é um produto pago e separado** do Loader. Ele **não está**
> nesta máquina (só o Loader/runtime está). O build precisa rodar onde o Encoder
> esteja licenciado. Procedimento em `docs/BUILD-IONCUBE.md`.

## 5. Download seguro e atualizações

```mermaid
sequenceDiagram
  autonumber
  participant Cl as Cliente (área do WHMCS)
  participant W as Seu WHMCS
  participant F as Storage (fora do webroot)
  Cl->>W: pede download da versão X
  W->>W: licença ativa? versão permitida?
  W-->>Cl: link temporário ASSINADO (expira em minutos, atado ao IP)
  Cl->>W: GET link assinado
  W->>W: valida assinatura + expiração + IP; registra IP/data/licença
  W->>F: lê o ZIP (nunca acessível direto por URL)
  W-->>Cl: stream do ZIP
```

O ZIP **nunca** fica sob o webroot. O acesso é sempre intermediado, com link
assinado de curta duração, log de auditoria e bloqueio de hotlink (checagem de
referer + assinatura atada ao IP).

## 6. Decisões técnicas (e porquê)

| Decisão | Escolha | Justificativa |
|---|---|---|
| Backend de licença | **WHMCS Licensing Addon** (já instalado) + camada própria | É o padrão de mercado e já integra com pedido/suspensão/cancelamento. Evita reinventar billing. |
| Assinatura da resposta | **RSA (chave privada no servidor)** | O addon padrão não assina com a sua chave. Sem assinatura, um DNS/proxy hostil forja um "ok". Chave **pública** vai no plugin (codificada). |
| Anti-replay | **nonce por requisição** | Impede regravar uma resposta "ok" antiga. |
| Cache offline | **criptografado + atado ao fingerprint** | Permite operar com o servidor fora do ar sem virar um "crack" portável. |
| Integridade | **manifest SHA-256 assinado** | Detecta remoção/alteração das checagens de licença. |
| Proteção do código | **ionCube** | Loader onipresente em hospedagem; padrão dos módulos WHMCS comerciais. |
| Falha de licença | **degradação controlada** | Nunca derrubar o WHMCS do cliente nem prejudicar o pagador final. |

## 7. Riscos conhecidos (honestidade técnica)

1. **Nenhuma proteção de código é absoluta.** ionCube eleva muito o custo da
   engenharia reversa, mas não a torna impossível. O objetivo é tornar pirataria
   mais cara que a licença.
2. **ionCube exige o Loader** na hospedagem do cliente — validar como requisito
   de instalação e dar mensagem clara se faltar.
3. **Versão do PHP**: o pacote codificado é atrelado às versões-alvo. É preciso
   gerar builds por versão suportada (ex.: 8.1/8.2/8.3).
4. **Grace period é uma janela de uso sem validação** — quanto maior, melhor a
   experiência e pior o controle. Sugerido: 3–7 dias.
5. **Dependência do seu servidor**: se a License API cair além do grace, clientes
   legítimos bloqueiam. Mitigar com monitoramento e grace generoso.
