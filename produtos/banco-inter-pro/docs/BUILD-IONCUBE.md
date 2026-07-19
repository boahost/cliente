# Manual de release — build protegido com ionCube

Como gerar uma versão vendável do Banco Inter Pro.

## ⚠️ Leia isto primeiro: Loader ≠ Encoder

| | O que é | Onde | Custo |
|---|---|---|---|
| **ionCube Loader** | Extensão PHP que **executa** código codificado | No servidor do **cliente** | Grátis |
| **ionCube Encoder** | Ferramenta que **codifica** o seu código | Na **sua** máquina de build | **Pago** |

Nesta máquina existe apenas o **Loader**. Ou seja: **este servidor consegue rodar
código codificado, mas não consegue codificar.** O `build.sh` detecta isso e gera
um pacote `-DEV-NAO-DISTRIBUIR` com o código legível, avisando na tela. Ele nunca
finge que codificou.

Para gerar release de verdade você precisa do Encoder (licença anual, comprada em
ioncube.com) instalado onde o build roda.

## Gerar um release

```bash
# 1. Atualize a versão no código (o build aborta se divergir):
#    plugin/modules/gateways/bancointerpro/lib/License.php  ->  const VERSION

# 2. Atualize o CHANGELOG.md

# 3. Build
export IONCUBE_ENCODER=/caminho/do/ioncube_encoder86_11
export PHP_BIN=/usr/bin/php8.1
./build/build.sh 1.0.1
```

Saída em `release/`:

```
banco-inter-pro-1.0.1.zip          <- o que o cliente baixa
banco-inter-pro-1.0.1.zip.sha256   <- hash para conferência
banco-inter-pro-1.0.1.zip.sig      <- assinatura RSA do pacote
```

## O que o build faz (e por que aborta)

O `build.sh` **se recusa a empacotar** se:

| Checagem | Por que é fatal |
|---|---|
| Chave pública embutida ≠ privada de assinatura | Nenhum cliente validaria licença. Só se descobriria em produção, com todo mundo bloqueado. |
| `License::VERSION` ≠ versão do build | Gate de versão e updater ficariam mentindo. |
| Chave/certificado dentro de `plugin/` | Vazamento de segredo no pacote. Irreversível depois de distribuído. |
| Qualquer teste falhando | Não se vende build quebrado. |

Depois: codifica → gera manifesto assinado → zipa → assina o ZIP.

**A ordem importa:** o manifesto é gerado **depois** da codificação, porque os
hashes precisam ser dos arquivos que o cliente realmente recebe.

## O que é codificado e o que não é

**Codificado** (todo o PHP): a lógica de negócio e, principalmente,
`lib/License.php`, `lib/Crypto.php` e `lib/Integrity.php`. Se estes ficassem
legíveis, bastaria apagar a chamada de verificação — e nenhuma criptografia do
mundo resolveria isso.

**Aberto** (de propósito): `.md`, `.sql`, `logo.png`, `.htaccess`. Não é código,
codificar não protege nada e só atrapalha o suporte.

## Versões do PHP

O pacote codificado é atrelado às versões-alvo do Encoder. Decida quais suportar
(ex.: 8.1, 8.2, 8.3) e gere com `--target` para cada uma, ou use os arquivos
"multi-version" do Encoder. **Teste cada versão-alvo antes de publicar** — um
cliente em PHP 8.3 com pacote só de 8.1 recebe um erro incompreensível.

## Checklist antes de publicar

- [ ] `const VERSION` atualizada
- [ ] `CHANGELOG.md` atualizado
- [ ] Build **sem** o aviso `-DEV-NAO-DISTRIBUIR`
- [ ] Instalado num WHMCS limpo e validado ponta a ponta (licença ativa → emite boleto)
- [ ] Testado o caminho triste: licença suspensa → bloqueia com mensagem clara
- [ ] `unzip -Z1` no pacote: nenhum `.key`/`.crt`/`.pem`
- [ ] Assinatura confere: `openssl dgst -sha256 -verify server/keys/license_public.pem -signature X.zip.sig X.zip`
- [ ] ZIP publicado **fora do webroot** e servido só pelo download assinado

## Verdade sobre a proteção

ionCube **encarece** a engenharia reversa; não a torna impossível. Existem
serviços de desofuscação. A proteção real deste produto é a soma:

1. **ionCube** — o código não é legível/editável trivialmente;
2. **Manifesto assinado** — remover ou alterar a verificação é detectado;
3. **Licença assinada em RSA** — não dá para forjar um "ok" sem a chave privada;
4. **Cache atado ao fingerprint** — não dá para copiar uma ativação para outro servidor.

Quebrar isso exige tempo e competência. O objetivo é simples: **fazer a pirataria
custar mais que a licença.** Quem prometer 100% está mentindo.
