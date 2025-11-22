#!/bin/bash

echo "🚀 Instalando Apache e PHP 7.4 para /var/www/html/cliente..."

# 1. Adicionar repositório do PHP 7.4 (caso não tenha)
echo "📦 Adicionando repositório PHP..."
sudo apt update
sudo apt install -y software-properties-common
sudo add-apt-repository -y ppa:ondrej/php
sudo apt update

# 2. Instalar Apache, PHP 7.4 e extensões
echo "📦 Instalando Apache e PHP 7.4..."
sudo apt install -y apache2 php7.4 php7.4-cli php7.4-common php7.4-mysql php7.4-zip php7.4-gd php7.4-mbstring php7.4-curl php7.4-xml php7.4-bcmath php7.4-imap php7.4-soap libapache2-mod-php7.4

# 3. Habilitar módulos Apache
echo "🔧 Habilitando módulos do Apache..."
sudo a2enmod rewrite
sudo a2enmod ssl
sudo a2enmod headers

# 4. Criar virtual host
echo "📝 Criando Virtual Host..."
sudo bash -c 'cat > /etc/apache2/sites-available/whmcs.conf << EOF
<VirtualHost *:80>
    ServerName localhost
    DocumentRoot /var/www/html/cliente
    
    <Directory /var/www/html/cliente>
        Options Indexes FollowSymLinks
        AllowOverride All
        Require all granted
    </Directory>

    ErrorLog \${APACHE_LOG_DIR}/whmcs_error.log
    CustomLog \${APACHE_LOG_DIR}/whmcs_access.log combined
</VirtualHost>
EOF'

# 5. Desabilitar site padrão e habilitar o nosso
echo "✅ Ativando site WHMCS..."
sudo a2dissite 000-default.conf
sudo a2ensite whmcs.conf

# 6. Ajustar permissões
echo "🔐 Ajustando permissões..."
sudo chown -R www-data:www-data /var/www/html/cliente
sudo chmod -R 755 /var/www/html/cliente
sudo chmod -R 777 /var/www/html/cliente/attachments
sudo chmod -R 777 /var/www/html/cliente/templates_c
sudo chmod -R 777 /var/www/html/cliente/downloads
sudo find /var/www/html/cliente/includes/hooks -name "*.php" -exec chmod +x {} \;

# 7. Configurar PHP
echo "⚙️ Configurando PHP..."
sudo sed -i 's/upload_max_filesize = .*/upload_max_filesize = 100M/' /etc/php/7.4/apache2/php.ini
sudo sed -i 's/post_max_size = .*/post_max_size = 100M/' /etc/php/7.4/apache2/php.ini
sudo sed -i 's/memory_limit = .*/memory_limit = 256M/' /etc/php/7.4/apache2/php.ini

# 8. Reiniciar Apache
echo "🔄 Reiniciando Apache..."
sudo systemctl restart apache2

# 9. Verificar status
echo "✅ Status do Apache:"
sudo systemctl status apache2 --no-pager

echo ""
echo "🎉 Instalação concluída!"
echo "📍 Acesse: http://localhost"
echo "🐘 Versão do PHP instalada:"
php -v
echo ""
