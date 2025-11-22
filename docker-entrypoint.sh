#!/bin/bash
set -e

# Ajustar permissões do templates_c toda vez que o container iniciar
mkdir -p /var/www/html/templates_c
chown -R www-data:www-data /var/www/html/templates_c
chmod -R 777 /var/www/html/templates_c

# Ajustar permissões do diretório de anexos e criar subdiretórios
mkdir -p /var/www/html/attachments/{boletos,client_files,downloads,email_attachments,email_images,email_template_attachments,kb_images,pm_files,ticket_attachments}
chown -R www-data:www-data /var/www/html/attachments
chmod -R 777 /var/www/html/attachments

# Configurar msmtp para envio de e-mails
if [ -n "$SMTP_HOST" ]; then
    echo "Configurando msmtp para envio de e-mails..."
    
    cat > /etc/msmtprc <<EOF
# Configuração padrão
defaults
auth           ${SMTP_AUTH:-on}
tls            ${SMTP_TLS:-on}
tls_trust_file /etc/ssl/certs/ca-certificates.crt
logfile        /var/log/msmtp.log

# Conta padrão
account        default
host           ${SMTP_HOST}
port           ${SMTP_PORT:-587}
from           ${SMTP_FROM:-noreply@example.com}
user           ${SMTP_USER}
password       ${SMTP_PASSWORD}
EOF

    # Ajustar permissões
    chmod 600 /etc/msmtprc
    touch /var/log/msmtp.log
    chown www-data:www-data /var/log/msmtp.log
    
    # Criar configuração para o usuário www-data também
    mkdir -p /var/www/.msmtprc
    cp /etc/msmtprc /var/www/.msmtprc
    chown www-data:www-data /var/www/.msmtprc
    
    echo "✅ msmtp configurado com sucesso!"
else
    echo "⚠️  Variáveis SMTP não configuradas. Configure SMTP_HOST, SMTP_USER e SMTP_PASSWORD no docker-compose.yml"
fi

# Executar o comando original do Apache
exec apache2-foreground

