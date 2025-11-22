#!/bin/bash
# Script para rebuildar o Docker com suporte a e-mail

echo "🔄 Parando containers..."
docker-compose down

echo "🔨 Rebuildando imagem com suporte a e-mail..."
docker-compose build --no-cache

echo "🚀 Subindo containers..."
docker-compose up -d

echo "⏳ Aguardando container iniciar..."
sleep 5

echo "✅ Verificando configuração..."
docker-compose logs web | grep -E "msmtp|✅|⚠️" | tail -5

echo ""
echo "━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━"
echo "✅ Docker reconstruído!"
echo ""
echo "📋 Próximos passos:"
echo "1. Configure SMTP no docker-compose.yml (veja CONFIGURAR_EMAIL.md)"
echo "2. Execute: docker-compose down && docker-compose up -d"
echo "3. Teste o envio de e-mail no WHMCS"
echo ""
echo "🧪 Testar agora:"
echo "   docker exec -it whmcs-web php -r \"mail('seuemail@gmail.com', 'Teste', 'Funcionou!');\""
echo "━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━"

