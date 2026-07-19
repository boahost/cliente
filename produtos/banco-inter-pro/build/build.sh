#!/usr/bin/env bash
#
# Build do Banco Inter Pro for WHMCS.
#
#   ./build/build.sh 1.0.0
#
# Etapas: valida -> codifica (ionCube) -> manifesto assinado -> ZIP -> assina o ZIP.
#
# O ionCube Encoder é um produto PAGO e SEPARADO do Loader. Se ele não estiver
# instalado, o script gera um build de DESENVOLVIMENTO (não codificado) e avisa
# em alto e bom som — nunca "finge" que codificou.
#
set -euo pipefail

VERSAO="${1:-}"
RAIZ="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
PHP="${PHP_BIN:-php}"
ENCODER="${IONCUBE_ENCODER:-$(command -v ioncube_encoder86_11 || command -v ioncube_encoder || true)}"
CHAVE="${LICENSE_KEY_PATH:-$RAIZ/server/keys/license_private.pem}"
PUB="$RAIZ/server/keys/license_public.pem"

vermelho(){ printf '\033[31m%s\033[0m\n' "$*"; }
verde(){    printf '\033[32m%s\033[0m\n' "$*"; }
amarelo(){  printf '\033[33m%s\033[0m\n' "$*"; }

[ -n "$VERSAO" ] || { vermelho "Uso: ./build/build.sh <versao>   (ex.: 1.0.0)"; exit 1; }
echo "==> Build do Banco Inter Pro v${VERSAO}"

# ---------------------------------------------------------------------------
# 1. Validações que evitam publicar um pacote quebrado
# ---------------------------------------------------------------------------
echo "--> Validando..."

[ -r "$CHAVE" ] || { vermelho "ERRO: chave privada não encontrada: $CHAVE"; exit 1; }

# 1a. A chave pública EMBUTIDA no plugin bate com a privada que vai assinar?
#     Se divergirem, nenhum cliente valida licença — e só se descobre em produção.
EMB="$(mktemp)"; trap 'rm -f "$EMB"' EXIT
"$PHP" -r '
define("BANCOINTERPRO_CRYPTO_ALLOW_DIRECT",true);
require getenv("RAIZ")."/plugin/modules/gateways/bancointerpro/lib/Crypto.php";
echo BancoInterProCrypto::PUBLIC_KEY;' RAIZ="$RAIZ" > "$EMB" 2>/dev/null || \
RAIZ="$RAIZ" "$PHP" -r '
define("BANCOINTERPRO_CRYPTO_ALLOW_DIRECT",true);
require getenv("RAIZ")."/plugin/modules/gateways/bancointerpro/lib/Crypto.php";
echo BancoInterProCrypto::PUBLIC_KEY;' > "$EMB"

MOD_PRIV="$(openssl rsa -in "$CHAVE" -noout -modulus 2>/dev/null)"
MOD_EMB="$(openssl rsa -pubin -in "$EMB" -noout -modulus 2>/dev/null)"
if [ "$MOD_PRIV" != "$MOD_EMB" ]; then
  vermelho "ERRO: a chave pública embutida no plugin NÃO é par da chave privada de assinatura."
  vermelho "      Nenhum cliente conseguiria validar a licença. Build abortado."
  exit 1
fi
verde "    chave pública embutida confere com a privada"

# 1b. A versão do código bate com a versão do build?
VER_CODE="$(grep -oE "const VERSION = '[^']+'" "$RAIZ/plugin/modules/gateways/bancointerpro/lib/License.php" | grep -oE "[0-9]+\.[0-9]+\.[0-9]+")"
if [ "$VER_CODE" != "$VERSAO" ]; then
  vermelho "ERRO: License::VERSION = '$VER_CODE' mas o build pediu '$VERSAO'."
  vermelho "      Atualize a constante antes de empacotar."
  exit 1
fi
verde "    versão do código confere ($VER_CODE)"

# 1c. Nenhum segredo pode ir no pacote.
if grep -rl 'PRIVATE KEY' "$RAIZ/plugin" 2>/dev/null | grep -q .; then
  vermelho "ERRO: chave privada encontrada dentro de plugin/. Build abortado."; exit 1
fi
if find "$RAIZ/plugin" \( -name '*.key' -o -name '*.crt' -o -name '*.pem' \) | grep -q .; then
  vermelho "ERRO: certificado encontrado dentro de plugin/. Build abortado."; exit 1
fi
verde "    nenhum segredo no pacote"

# 1d. Testes têm que passar DE VERDADE.
#
#     Cuidado histórico: checar só o exit code NÃO basta. Um teste que morre
#     cedo com die('mensagem') sai com código 0 e passaria como "OK" — foi
#     exatamente o que aconteceu aqui uma vez. Por isso exigimos a prova
#     positiva: a linha "N passou, 0 falhou" tem que estar na saída.
for t in crypto license integration integrity download; do
  SAIDA="$("$PHP" "$RAIZ/tests/${t}_test.php" 2>&1 || true)"
  if ! echo "$SAIDA" | grep -qE '[0-9]+ passou, 0 falhou'; then
    vermelho "ERRO: a suíte '${t}' não passou (ou nem chegou a rodar). Build abortado."
    echo "$SAIDA" | tail -5
    exit 1
  fi
  echo "      $t: $(echo "$SAIDA" | grep -oE '[0-9]+ passou, 0 falhou')"
done
verde "    suíte de testes passou (verificado pela saída, não pelo exit code)"

# ---------------------------------------------------------------------------
# 2. Staging
# ---------------------------------------------------------------------------
STAGE="$RAIZ/build/.stage"
rm -rf "$STAGE"; mkdir -p "$STAGE"
cp -a "$RAIZ/plugin/." "$STAGE/"
rm -f "$STAGE/modules/gateways/bancointerpro/manifest.json" "$STAGE/modules/gateways/bancointerpro/manifest.sig"
echo "--> Staging em build/.stage"

# ---------------------------------------------------------------------------
# 3. ionCube
# ---------------------------------------------------------------------------
CODIFICADO="nao"
if [ -n "$ENCODER" ]; then
  echo "--> Codificando com ionCube ($ENCODER)..."
  # --without-loader-check: a checagem do Loader é nossa (mensagem melhor).
  # Arquivos NÃO-PHP e os que o cliente edita ficam de fora automaticamente.
  "$ENCODER" \
    --encode "$STAGE/modules/gateways" \
    --into "$STAGE/modules/gateways" \
    --replace-target \
    --ignore-deprecated-warnings \
    --no-doc-comments \
    --optimize max \
    --binary
  CODIFICADO="sim"
  verde "    código codificado"
else
  amarelo "!!! ionCube Encoder NÃO encontrado."
  amarelo "!!! Gerando build de DESENVOLVIMENTO (código LEGÍVEL)."
  amarelo "!!! NÃO DISTRIBUA este pacote. Veja docs/BUILD-IONCUBE.md."
fi

# ---------------------------------------------------------------------------
# 4. Manifesto assinado (depois de codificar: os hashes são dos arquivos finais)
# ---------------------------------------------------------------------------
echo "--> Gerando manifesto de integridade..."
"$PHP" "$RAIZ/build/gerar_manifesto.php" "$STAGE/modules/gateways" "$CHAVE" "$VERSAO" | tail -1

# ---------------------------------------------------------------------------
# 5. ZIP + assinatura do pacote
# ---------------------------------------------------------------------------
mkdir -p "$RAIZ/release"
SUFIXO=""; [ "$CODIFICADO" = "nao" ] && SUFIXO="-DEV-NAO-DISTRIBUIR"
ZIP="$RAIZ/release/banco-inter-pro-${VERSAO}${SUFIXO}.zip"
rm -f "$ZIP"

cp "$RAIZ/CHANGELOG.md" "$STAGE/CHANGELOG.md" 2>/dev/null || true
cp "$RAIZ/LICENCA.md"   "$STAGE/LICENCA.md"   2>/dev/null || true

( cd "$STAGE" && zip -rq "$ZIP" . -x '.*' )

SHA="$(sha256sum "$ZIP" | cut -d' ' -f1)"
openssl dgst -sha256 -sign "$CHAVE" -out "${ZIP}.sig" "$ZIP"
echo "$SHA  $(basename "$ZIP")" > "${ZIP}.sha256"

rm -rf "$STAGE"

echo
verde "==> Pacote: $ZIP"
echo "    SHA-256 : $SHA"
echo "    Assinado: $(basename "$ZIP").sig"
[ "$CODIFICADO" = "nao" ] && amarelo "==> ATENÇÃO: build NÃO codificado — apenas para testes internos."
verde "==> OK"
