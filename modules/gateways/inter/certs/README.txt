COLOQUE AQUI OS ARQUIVOS DO CERTIFICADO DO BANCO INTER
=======================================================

Baixe no Internet Banking do Inter (Menu > Cobrança / API) o certificado e a chave
da sua aplicação e salve nesta pasta com estes nomes (padrão configurado no módulo):

    inter.crt   -> certificado (arquivo .crt)
    inter.key   -> chave privada (arquivo .key)

Se preferir outros nomes/local, ajuste os campos "Caminho do Certificado" e
"Caminho da Chave" na configuração do gateway (Configurações > Sistema > Pagamentos > Banco Inter).

IMPORTANTE:
- Esta pasta está protegida contra acesso web pelo .htaccess (Require all denied).
- Os arquivos .crt/.key estão no .gitignore e NÃO devem ser commitados.
- O PHP precisa de permissão de LEITURA nos dois arquivos.
