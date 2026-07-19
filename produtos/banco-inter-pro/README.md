# Banco Inter Pro for WHMCS

Gateway comercial de **Boleto + PIX** para WHMCS, integrado à API de Cobrança
(Bolepix) do **Banco Inter**.

> **Este é o repositório do produto** (código-fonte, build, servidor de licença e
> documentação). O que o cliente compra e instala é o ZIP gerado em `release/`.

## O que o produto faz

- Emite **boleto + PIX** automaticamente ao criar a fatura no WHMCS.
- Anexa o **PDF oficial do boleto** no e-mail da fatura (com fallback gerado
  enquanto o oficial não fica pronto no Inter).
- Mostra **linha digitável** e **PIX copia-e-cola** para o cliente.
- **Confirma o pagamento automaticamente** via webhook — sempre validando contra
  a API do Inter (nunca confia no corpo do POST).
- **Cancela** a cobrança quando a fatura é cancelada e **regenera** o boleto se o
  valor da fatura mudar.
- **Idempotente**: nunca gera boleto duplicado para a mesma fatura, mesmo com
  requisições simultâneas (lock + `UNIQUE(invoiceid)`).

## Requisitos

| Item | Mínimo |
|---|---|
| WHMCS | 8.x |
| PHP | 8.1+ com **ionCube Loader** |
| Extensões | `curl` (com mTLS/TLS 1.2), `openssl`, `json`, `mbstring` |
| Banco Inter | Aplicação de **Cobrança (Bolepix)** com certificado `.crt` + `.key` |

## Licenciamento

Produto comercial licenciado: **1 licença = 1 domínio**. A licença é emitida e
gerida pelo WHMCS da BoaHost (Licensing Addon) e validada pelo plugin de forma
assinada. Ver `docs/ARQUITETURA.md`.

## Documentação

| Documento | Conteúdo |
|---|---|
| [`docs/ESTRUTURA.md`](docs/ESTRUTURA.md) | O que é cada diretório e por quê |
| [`docs/ARQUITETURA.md`](docs/ARQUITETURA.md) | Arquitetura, fluxos (Mermaid), decisões e riscos |
| [`docs/DEPLOY-SERVIDOR.md`](docs/DEPLOY-SERVIDOR.md) | Implantar a License API e o download seguro |
| [`docs/BUILD-IONCUBE.md`](docs/BUILD-IONCUBE.md) | Manual de release (Loader × Encoder, checklist) |
| [`docs/TROUBLESHOOTING.md`](docs/TROUBLESHOOTING.md) | Sintoma → causa → solução |
| [`docs/RISCOS-E-EVOLUCAO.md`](docs/RISCOS-E-EVOLUCAO.md) | Melhorias, riscos e roadmap |
| `plugin/.../bancointerpro/LEIA-ME.md` | Guia de instalação (vai no ZIP do cliente) |
| `plugin/.../certs/README.md` | Como obter/instalar o certificado com segurança |

## Estado do projeto

| Fase | Escopo | Status |
|---|---|---|
| 1 | Isolamento, estrutura, limpeza, white-label, rename do slug | ✅ |
| 2 | Licenciamento no cliente (RSA, fingerprint, grace, anti-replay) | ✅ |
| 3 | Servidor: License API assinada + store de licenças | ✅ |
| 4 | Integridade, build ionCube, download seguro, updater | ✅ |
| 5 | Documentação completa | ✅ |

**69 testes automatizados** passando. Pendente para vender: implantar a License
API, gerar o build **codificado** (exige ionCube Encoder) e implementar a
rotação de chave — ver `docs/RISCOS-E-EVOLUCAO.md`.

## Desenvolvimento

O gateway **em produção** da BoaHost (`modules/gateways/inter/`) é um projeto
**separado e intocado**. Este produto nasceu de uma cópia isolada dele, já
renomeada (`inter` → `bancointerpro`), limpa e white-label — as duas coisas podem
coexistir no mesmo WHMCS sem colisão de slug, tabela ou classe.

---

© BoaHost — produto proprietário. Ver `LICENCA.md`.
