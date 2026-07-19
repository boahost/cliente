# Deploy da License API (no WHMCS da BoaHost)

Isto roda no **seu** WHMCS (`cliente.boahost.com.br`). Nada aqui vai para o
cliente. Sem isto no ar, nenhum plugin valida licença.

> ⚠️ Ainda **não implantado**. Este guia é o passo a passo para colocar no ar.

## 1. Chave privada — FORA do webroot

```bash
mkdir -p /var/keys/bancointerpro
cp server/keys/license_private.pem /var/keys/bancointerpro/
chown <usuario-php-fpm>:<grupo> /var/keys/bancointerpro/license_private.pem
chmod 600 /var/keys/bancointerpro/license_private.pem
```

**Confirme que não é servida por HTTP.** Se `https://cliente.boahost.com.br/...`
alcançar essa chave uma única vez, o licenciamento inteiro está comprometido.

## 2. Arquivos

Copie mantendo a estrutura (o caminho dos `require` depende dela):

| De (repo) | Para (WHMCS) |
|---|---|
| `server/licenca/verificar.php` | `<whmcs>/licenca/verificar.php` |
| `server/licenca/lib/LicenseStore.php` | `<whmcs>/licenca/lib/LicenseStore.php` |
| `server/licenca/config.example.php` | `<whmcs>/licenca/config.php` *(editar)* |
| `server/hooks/bancointerpro_licencas.php` | `<whmcs>/includes/hooks/bancointerpro_licencas.php` |

Em `<whmcs>/licenca/config.php`:

```php
define('BANCOINTERPRO_PRIVATE_KEY_PATH', '/var/keys/bancointerpro/license_private.pem');
define('BANCOINTERPRO_PIDS', '99');   // id do produto criado no passo 3
```

## 3. Produto no WHMCS

**Configurações → Produtos/Serviços → Criar**:

- Grupo: *Licenças* (ou o que preferir) · Tipo: **Other** · Módulo: **None**
- Nome: `Banco Inter Pro for WHMCS`
- Ciclo: anual (ou o que você vender)

Na aba **Custom Fields** do produto, crie:

| Campo | Valor |
|---|---|
| Field Name | `Chave de Licença` |
| Field Type | Text Box |
| Admin Only | **NÃO** (o cliente precisa ver a chave) |
| Show on Order Form | **NÃO** (é gerada depois da compra) |

Anote o **id do produto** e coloque em `BANCOINTERPRO_PIDS`.

## 4. Testar

```bash
# Deve responder 405 (só aceita POST) — prova que está no ar:
curl -si https://cliente.boahost.com.br/licenca/verificar.php | head -1

# Licença inexistente -> resposta ASSINADA com status "invalida" (não erro cru):
curl -s -X POST https://cliente.boahost.com.br/licenca/verificar.php \
  -H 'Content-Type: application/json' \
  -d '{"license":"BIP-0000-0000-0000-0000","domain":"teste.com","nonce":"n1","version":"1.0.0"}' | head -c 200
```

Depois faça um pedido de teste no WHMCS e confirme que:
1. a chave aparece no campo customizado do serviço;
2. o plugin, com essa chave, mostra **Licença ativa**;
3. suspender o serviço no WHMCS → o plugin passa a **bloquear** (pode levar até
   12h pelo cache; force limpando a tabela `mod_bancointerpro_license` do cliente).

## 5. Como o status funciona (importante)

Você **não gerencia status de licença** em lugar nenhum. Ele é derivado do
serviço no WHMCS em tempo real:

| Serviço no WHMCS | Licença |
|---|---|
| Active | ✅ ativa |
| Suspended / Pending | ⛔ suspensa |
| Cancelled / Terminated / Fraud | ⛔ cancelada |
| Active mas vencido há +7 dias | ⛔ expirada (rede de segurança) |

Ou seja: **suspendeu o serviço, bloqueou o módulo. Reativou, liberou.** Sem hook,
sem sincronização, sem risco de divergir.

Para bloquear manualmente uma licença específica (pirataria confirmada), preencha
a coluna `block` da tabela `mod_bancointerpro_licencas` com o status desejado
(ex.: `cancelled`) — ela vence tudo.

## 6. Trava de domínio

A licença nasce **sem domínio**. Na primeira validação bem-sucedida, ela se
**ativa no domínio que pediu** e fica travada nele. Para liberar a troca (cliente
migrou de domínio), basta limpar a coluna `domain` daquela licença.

## 7. Monitoramento (não pule)

O grace do cliente é de **5 dias**. Se este endpoint ficar fora mais que isso,
clientes legítimos começam a bloquear. Monitore:

- disponibilidade de `POST /licenca/verificar.php` (alerta em < 5 min);
- existência e permissão da chave privada;
- erros 500 no log (banco fora, chave ilegível).
