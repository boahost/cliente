# Chaves de licenciamento — CUSTÓDIA CRÍTICA

```
license_private.pem   ← RSA-3072. SEGREDO MÁXIMO do produto. (chmod 600)
license_public.pem    ← Pública. Vai embutida no plugin (lib/Crypto.php).
```

## Por que a privada é o ativo mais crítico

Ela é o que **assina** as respostas de licença. Quem tiver essa chave consegue
emitir uma resposta "licença válida" que **todo plugin instalado no mundo vai
aceitar** — sem precisar tocar no seu servidor. Vazou a privada, o licenciamento
inteiro morre e só se recupera trocando a chave e forçando update em **todos** os
clientes.

Trate-a como trataria a chave privada do certificado do Banco Inter.

## Regras

1. **NUNCA** versione a privada em Git. **NUNCA** a coloque em `plugin/`, no ZIP,
   ou em qualquer lugar sob o webroot.
2. `chmod 600`, dona do usuário que roda a License API — e só.
3. Guarde um **backup offline** (cofre/gerenciador de segredos). Perder a privada
   é tão ruim quanto vazá-la: sem ela você não assina mais nada e teria que
   redistribuir o plugin com uma chave nova.
4. Rotação: se precisar trocar, o plugin precisa aceitar **duas** chaves públicas
   durante a transição (a antiga e a nova), senão todo cliente que não atualizou
   bloqueia de uma vez. Planeje a rotação **antes** de precisar dela.

## Verificar o par

```bash
# Os dois modulus têm que bater:
openssl rsa -in license_private.pem -noout -modulus | sha256sum
openssl rsa -pubin -in license_public.pem -noout -modulus | sha256sum
```

## A pública embutida no plugin está correta?

A `const PUBLIC_KEY` em `plugin/modules/gateways/bancointerpro/lib/Crypto.php`
**precisa** ser exatamente o conteúdo de `license_public.pem`. Se divergirem,
nenhuma licença valida (falha fechada — o plugin bloqueia).

O build (Fase 4) confere isso automaticamente antes de gerar o ZIP.

## Escopo

Esta chave assina: (a) respostas da License API e (b) o manifesto de integridade
dos arquivos e os pacotes de update. Um comprometimento afeta os três.
