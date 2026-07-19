# Changelog

Formato baseado em [Keep a Changelog](https://keepachangelog.com/pt-BR/1.1.0/);
versionamento conforme [SemVer](https://semver.org/lang/pt-BR/).

## [Não lançado]

### Adicionado — Fases 4b e 5 (distribuição e documentação)
- **`server/download/baixar.php`**: download seguro — link assinado (HMAC),
  curta duração, **atado ao IP** (anti-hotlink), licença precisa estar ATIVA no
  momento do download, ZIP servido de fora do webroot e auditoria de cada
  download (licença, versão, IP, user-agent, data).
- **`server/download/gerar_link.php`**: geração do link assinado + descoberta da
  última versão publicada.
- **Updater**: a última versão viaja **dentro do payload assinado** da licença —
  sem endpoint extra e sem confiar em resposta não autenticada (ninguém consegue
  induzir um "update disponível" falso). Aviso exibido no admin.
- **`LICENCA.md`** (EULA), **`docs/TROUBLESHOOTING.md`** (sintoma → causa →
  solução) e **`docs/RISCOS-E-EVOLUCAO.md`** (melhorias, riscos e roadmap).
- **`tests/download_test.php`**: 16 testes (anti-hotlink, expiração, adulteração
  de parâmetros, path traversal na versão, regras do updater).

### Corrigido — Fase 4b
- **`integrity_test.php` dava alarme falso**: dependia do manifesto em disco, que
  vence a cada edição legítima de código. Passou a gerar o próprio manifesto.
  Alarme falso é pior que não ter alarme — treina a equipe a ignorá-lo.

### Adicionado — Fase 4 (integridade e build)
- **`lib/Integrity.php`**: verificação de integridade contra manifesto assinado.
  Detecta alteração/remoção de arquivos — inclusive da própria verificação de
  licença. Ligada ao veredito: pacote adulterado bloqueia (sem grace).
- **`build/gerar_manifesto.php`**: gera `manifest.json` + `manifest.sig`
  (RSA-SHA256) cobrindo **toda a árvore `modules/gateways`** — entrada e webhook
  inclusos, não só a pasta do módulo.
- **`build/build.sh`**: build completo com portões de qualidade que **abortam** o
  empacotamento; codificação ionCube (ou aviso honesto `-DEV-NAO-DISTRIBUIR` se
  o Encoder não existir); manifesto; ZIP; SHA-256 e assinatura do pacote.
- **`docs/BUILD-IONCUBE.md`**: manual de release, Loader × Encoder, checklist e
  os limites reais da proteção.
- **`tests/integrity_test.php`**: 8 testes de adulteração (patch de código,
  manifesto forjado, arquivo removido, build sem manifesto).
- `.gitignore` protegendo chave privada, config do servidor e pacotes gerados.

### Corrigido — Fase 4
- **Manifesto cobria apenas a pasta do módulo**, deixando de fora
  `bancointerpro.php` (a entrada carregada pelo WHMCS) e `callback/` — os dois
  alvos mais óbvios de patch. Escopo corrigido para a árvore de gateways inteira
  (8 → 10 arquivos cobertos).
- **O portão de testes do build aprovava suíte quebrada**: ele checava só o
  *exit code*, e um teste que morre com `die('...')` sai com código 0. Passou a
  exigir prova positiva (`N passou, 0 falhou` na saída). Comportamento verificado
  sabotando um teste e simulando morte prematura.
- Testes não liberavam o guard de `Integrity.php` e morriam ao carregar
  `License.php`.

### Adicionado — Fase 3 (License API, lado vendedor)
- **`server/licenca/verificar.php`**: endpoint de validação que consulta o store
  e assina a resposta com a chave privada RSA. Rate limit por IP, HMAC da
  requisição, corpo limitado a 8 KB.
- **`server/licenca/lib/LicenseStore.php`**: store próprio de licenças. O status
  é **derivado do serviço no WHMCS** (`tblhosting.domainstatus`), nunca
  duplicado — suspender/reativar o serviço reflete na licença sozinho.
  Trava de domínio com ativação no primeiro uso; coluna `block` para bloqueio
  manual do admin.
- **`server/hooks/bancointerpro_licencas.php`**: emite a chave (formato
  `BIP-XXXX-XXXX-XXXX-XXXX`, alfabeto sem 0/O/1/I) quando o pedido é aceito e
  publica no campo customizado do serviço. Idempotente.
- **`docs/DEPLOY-SERVIDOR.md`**: guia de implantação, testes e monitoramento.
- **`tests/integration_test.php`**: 18 testes do contrato servidor↔plugin
  (payload, assinatura, HMAC e normalização de domínio dos dois lados).

### Decidido — Fase 3
- **Store próprio em vez do WHMCS Licensing Addon**: o addon oficial não estava
  ativado (é pago à parte) e, como o cliente de licença já usa RSA+nonce, ele
  só agregaria uma UI — o endpoint assinado teria de ser escrito de qualquer
  forma. Store próprio = custo zero, controle total e status sempre em sincronia
  com o serviço.

### Segurança — Fase 3
- **Todo veredito é assinado, inclusive os negativos.** Um "invalida" cru poderia
  ser reescrito para "active" por um proxy hostil. Só erro de protocolo sai sem
  assinatura — e o cliente trata isso como falha de rede (entra em grace).
- Erro interno do vendedor (banco fora) devolve 500, **não** um veredito
  negativo: o cliente entra em grace em vez de bloquear injustamente.

### Adicionado — Fase 2 (licenciamento no cliente)
- **`lib/License.php`**: cliente de licenciamento completo — validação assinada
  contra a License API, cache criptografado com **grace de 5 dias**, TTL de 12h,
  timeout curto (8s) com 1 retry, fingerprint de instalação e log de auditoria.
  15 testes automatizados (`tests/license_test.php`).
- Campo **Chave de Licença** + caixa de **Status da Licença** na configuração do
  módulo, com mensagem sempre acionável (o que houve **e** o que fazer).
- **Gate de licença na emissão** de novas cobranças.
- Estados tratados: ativa · inexistente · expirada · suspensa · cancelada ·
  domínio não autorizado · versão não permitida · servidor indisponível ·
  ambiente sem cripto.

### Segurança — Fase 2
- **Falha FECHADA na cripto, ABERTA na rede**: assinatura inválida bloqueia
  sempre (sinal de ataque); servidor fora do ar mantém o cliente funcionando
  durante o grace (problema nosso, não dele).
- **Anti-replay** por nonce + janela de frescor (300s) na resposta assinada.
- Resposta amarrada à **licença e ao domínio** corretos (não aceita resposta
  "ok" emitida para outra instalação).
- **HTTPS com verificação de peer obrigatória** na chamada de licença.
- **O gate NÃO existe na confirmação de pagamento**, de propósito: cobranças já
  emitidas continuam sendo baixadas mesmo com licença irregular — o pagador
  final jamais é prejudicado por pendência comercial entre vendedor e cliente.

### Adicionado
- Estrutura profissional do projeto (`plugin/`, `server/`, `build/`, `release/`,
  `docs/`, `tests/`) — ver `docs/ESTRUTURA.md`.
- Documentação de arquitetura com diagramas Mermaid, decisões técnicas e riscos
  (`docs/ARQUITETURA.md`).
- `db/schema.sql` documentando as tabelas do módulo.
- `certs/README.md` com a política de segurança do certificado mTLS.
- Manifesto `whmcs.json` do produto.

### Alterado
- **Produto isolado** do projeto BoaHost: nasce como cópia independente do
  gateway interno, sem qualquer acoplamento ao projeto de origem.
- **Slug renomeado** `inter` → `bancointerpro` em todo o módulo: funções de
  entrada do WHMCS, tabelas (`mod_bancointerpro_cobrancas`,
  `mod_bancointerpro_oauth_cache`), classe (`BancoInterProOAuth`), guard de
  acesso direto, caminhos e URL do webhook. Permite conviver com o gateway
  antigo na mesma instalação, sem colisão.
- **White-label**: removido o branding fixo "BoaHost/boahost.net" da saída
  visível ao pagador. O nome da empresa passa a vir da configuração do WHMCS do
  cliente (`CompanyName`) e o campo *Beneficiário (2ª linha)* agora nasce vazio,
  para cada cliente preencher com a própria razão social.

### Removido
- Código morto: `invoicepdf-laranja.bak`.
- `db/migracao_iugu_para_inter.sql` — migração específica do projeto de origem,
  sem sentido em um produto vendido a terceiros.
- **Certificados `inter.crt` / `inter.key`**: nunca são distribuídos. A pasta
  `certs/` vai vazia (com `.htaccess` + README), pois o certificado é pessoal e
  intransferível de cada empresa.

### Segurança
- Garantido que nenhum segredo do vendedor (certificado, chave privada,
  credenciais) acompanha o pacote do produto.
- **Núcleo criptográfico do licenciamento** (`lib/Crypto.php`), com 24 testes
  automatizados (`tests/crypto_test.php`):
  - Verificação de assinatura **RSA-3072 + SHA-256** das respostas de licença
    (chave pública embutida; a privada nunca sai do servidor).
  - Cache local em **AES-256-GCM** (autenticado: adulteração é detectada) com
    chave derivada por **HKDF-SHA256** do fingerprint da instalação — o cache
    **não é portável** para outro domínio/instalação.
  - Fingerprint de instalação, normalização de domínio, HMAC-SHA256 para
    autenticar a requisição, nonce anti-replay e comparações em tempo constante
    (`hash_equals`).
  - `selfCheck()` de pré-voo do ambiente (openssl, hash_hkdf, AES-256-GCM).
- Par de chaves **RSA-3072** gerado em `server/keys/` (privada `chmod 600`, fora
  do webroot e do pacote) + documento de custódia e plano de rotação.
- Auditoria da cripto existente: `random_bytes` (CSPRNG), TLS 1.2 no mTLS,
  verificação de peer **nunca desabilitada** e segredo mascarado em log — todos
  confirmados corretos.
- Trocado `md5()` por SHA-256 na chave de cache do OAuth (higiene de auditoria;
  o uso era inofensivo, mas md5 em produto comercial gera ressalva).
