FROM php:8.4-apache

# Instala dependências
RUN apt-get update && apt-get install -y \
    git \
    unzip \
    libpq-dev \
    && curl -fsSL https://deb.nodesource.com/setup_20.x | bash - \
    && apt-get install -y nodejs

RUN docker-php-ext-install pdo pdo_pgsql

RUN a2enmod rewrite

# Configura Document Root
ENV APACHE_DOCUMENT_ROOT /var/www/html/public
RUN sed -ri -e 's!/var/www/html!${APACHE_DOCUMENT_ROOT}!g' /etc/apache2/sites-available/*.conf
RUN sed -ri -e 's!/var/www/!${APACHE_DOCUMENT_ROOT}!g' /etc/apache2/apache2.conf /etc/apache2/conf-available/*.conf

COPY --from=composer:latest /usr/bin/composer /usr/bin/composer

WORKDIR /var/www/html
COPY . .

# Instala dependências
RUN composer install --no-dev --optimize-autoloader
RUN npm install
RUN npm run build

# CORREÇÃO 1: Garante permissão total e robusta para o Apache
RUN chown -R www-data:www-data /var/www/html/storage /var/www/html/bootstrap/cache && \
    chmod -R 775 /var/www/html/storage /var/www/html/bootstrap/cache


# Edite a parte do start.sh para ficar exatamente assim:
RUN echo '#!/bin/bash\n\
# Limpa configs antigas e força leitura do ambiente\n\
php artisan config:clear\n\
php artisan config:cache\n\
php artisan migrate --force\n\
apache2-foreground' > /usr/local/bin/start.sh

RUN chmod +x /usr/local/bin/start.sh

CMD ["start.sh"]