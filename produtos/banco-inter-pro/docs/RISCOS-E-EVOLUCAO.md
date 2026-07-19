# Melhorias implementadas, riscos e evolução

Documento de fechamento do projeto. Honesto de propósito: um produto comercial
se defende melhor com riscos escritos do que com riscos escondidos.

## 1. Melhorias implementadas (além do pedido)

| # | Melhoria | Por quê |
|---|---|---|
| 1 | **Convivência com o gateway antigo** (slug/tabela/classe distintos) | Dá para instalar o produto no mesmo WHMCS que já roda o gateway interno e comparar lado a lado, sem colisão. |
| 2 | **Status da licença derivado do serviço**, nunca duplicado | Elimina a classe inteira de bugs "cliente pagou e continua bloqueado". |
| 3 | **Gate só na emissão**, nunca na conciliação | Um problema comercial jamais vira prejuízo para o pagador final. |
| 4 | **Falha fechada na cripto / aberta na rede** | Ataque bloqueia; queda do *nosso* servidor não pune o cliente. |
| 5 | **Todo veredito assinado, inclusive negativo** | Sem isso, um proxy hostil reescreveria "invalida" → "active". |
| 6 | **Portões de build que abortam** | Impede publicar pacote com chave trocada, versão errada, segredo dentro ou teste quebrado. |
| 7 | **Manifesto cobre a entrada e o webhook** | Eram porta dos fundos: ficam fora da pasta do módulo. |
| 8 | **Alfabeto da chave sem 0/O/1/I** | Elimina ticket de "chave não funciona" ao ditar por telefone. |
| 9 | **Normalização de domínio idêntica nos dois lados** (testada) | `www.` / porta / esquema não viram `domain_mismatch` falso. |
| 10 | **`selfCheck()` de ambiente** | Diz *o que falta* em vez de "não funciona". |
| 11 | **Mensagens acionáveis** | Toda falha diz o que fazer, não só o que houve. |
| 12 | **69 testes automatizados**, incluindo ataques reais | Servidor falso, replay, cache portado, patch de código, path traversal. |
| 13 | **md5 → SHA-256** na cache key do OAuth | Higiene: md5 em produto comercial gera ressalva em auditoria do cliente. |

## 2. Riscos identificados

### Críticos

| Risco | Impacto | Mitigação |
|---|---|---|
| **Vazamento da chave privada** | Fim do licenciamento: qualquer um assina "ativo" para qualquer domínio | Fora do webroot, `chmod 600`, fora do Git, backup offline. **Plano de rotação escrito ANTES de precisar.** |
| **Perda da chave privada** | Não assina mais nada; exige redistribuir o plugin | Backup offline em cofre. |
| **License API fora do ar > 5 dias (grace)** | Clientes legítimos bloqueiam em massa | Monitorar o endpoint com alerta < 5 min. Grace generoso. |

### Altos

| Risco | Impacto | Mitigação |
|---|---|---|
| **ionCube não é inquebrável** | Existe desofuscação comercial | Defesa em camadas (manifesto + RSA + fingerprint). Objetivo: pirataria custar mais que a licença. |
| **Rotação de chave sem transição** | Todo cliente desatualizado bloqueia de uma vez | Plugin precisa aceitar **2 chaves públicas** durante a transição. **Ainda não implementado.** |
| **Cliente sem ionCube Loader** | Módulo não roda | Checar como requisito e dar mensagem clara. |
| **Build por versão de PHP** | Pacote de 8.1 quebra em 8.3 | Gerar/testar por versão-alvo suportada. |

### Médios

| Risco | Impacto | Mitigação |
|---|---|---|
| **Mudança na API do Inter** | Emissão para | Fora do nosso controle (documentado na EULA). Monitorar changelog do banco. |
| **Cache de 12h atrasa a suspensão** | Inadimplente usa até 12h a mais | Aceito: o custo de validar a cada request é pior. |
| **Fingerprint muda em migração** | Cache invalida (revalida sozinho) | Impacto baixo: só força uma revalidação. |
| **Relógio do cliente errado > 5 min** | Resposta rejeitada por frescor | Documentar NTP no troubleshooting. |

## 3. Evoluções sugeridas (por prioridade)

### Curto prazo (antes de vender)
1. **Rotação de chave com 2 públicas** — hoje é o maior risco operacional.
2. **Deploy + teste ponta a ponta real** (License API no ar, pedido de teste, licença emitida, plugin validando).
3. **Build por versão de PHP** (8.1/8.2/8.3) + teste em cada.
4. **Página na área do cliente**: chave, domínio travado, botão de download, changelog.
5. **Monitoramento** do endpoint de licença.

### Médio prazo
6. **Auto-update** (baixar + verificar assinatura + instalar) — hoje é só aviso.
7. **Trial** de N dias sem cartão (grande alavanca de venda).
8. **Painel de licenças no admin** (listar, bloquear, trocar domínio) — hoje é SQL.
9. **Alerta de uso suspeito**: mesma licença batendo de muitos IPs/fingerprints.
10. **Auto-liberação de troca de domínio** (1× a cada N meses, sem ticket).

### Longo prazo
11. **Multi-produto**: o licenciamento já está genérico o bastante para servir a outros módulos seus.
12. **Ed25519** como alternativa ao RSA (assinatura menor/mais rápida) se um dia o libsodium for garantido.
13. **Telemetria opt-in** (versão de PHP/WHMCS em uso) para decidir o que suportar.
14. **Marketplace WHMCS** — exige revisão de código deles (o pacote codificado complica; avaliar).

## 4. Dívida técnica consciente

| Item | Por que ficou assim |
|---|---|
| Gateway procedural com classes em `lib/` | O WHMCS **exige** funções globais `<slug>_*`. Não é escolha, é a API dele. |
| `functions.php` ainda grande | Refatorar código de pagamento **em produção** sem teste automatizado de ponta a ponta é risco maior que o benefício. Fazer junto com a suíte funcional. |
| Sem PHPUnit | Testes propositalmente sem dependência: rodam em qualquer hospedagem, inclusive na do cliente, para diagnóstico. |
| Auto-update ausente | Aviso + download manual é mais seguro; auto-update mal feito quebra a instalação do cliente. |
