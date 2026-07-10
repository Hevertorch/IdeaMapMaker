#!/usr/bin/env bash
# Sair em caso de erro
set -o errexit

echo "Instalando dependências do PHP..."
composer install --no-dev --optimize-autoloader

echo "Instalando dependências do Node e Compilando o Vue..."
npm install
npm run build

echo "Criando as tabelas no Banco de Dados..."
php artisan migrate --force