#!/bin/bash

echo "🔄 Parando o container..."
docker stop cliente-web-1 2>/dev/null || docker stop $(docker ps -q --filter ancestor=cliente-web) 2>/dev/null

echo "🏗️  Reconstruindo a imagem..."
cd "$(dirname "$0")"
docker build -t cliente-web .

echo "🚀 Iniciando o container..."
docker run -d \
  --name cliente-web-1 \
  -p 8080:80 \
  --add-host host.docker.internal:host-gateway \
  -v "$(pwd):/var/www/html" \
  cliente-web

echo "✅ Container reiniciado com sucesso!"
echo "📝 Acesse: http://localhost:8080"

# Verificar logs
echo ""
echo "📋 Últimas linhas do log:"
docker logs --tail 20 cliente-web-1

