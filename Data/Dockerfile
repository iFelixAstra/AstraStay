# ==========================================================================
#  Capa de DATOS (Slim + PDO/Eloquent) - Dockerfile apto para producción
#  Contexto de build: raíz del repositorio -> docker build -f Data/Dockerfile .
# ==========================================================================

FROM php:8.5-apache

WORKDIR /var/www/html

RUN a2enmod rewrite actions headers

RUN docker-php-ext-install pdo pdo_mysql mysqli

RUN apt-get update \
    && apt-get install -y --no-install-recommends git unzip ca-certificates cron \
    && rm -rf /var/lib/apt/lists/*

COPY --from=composer:2 /usr/bin/composer /usr/local/bin/composer

COPY ./Data/composer.json ./composer.json
COPY ./Data/composer.lock ./composer.lock

RUN composer install --no-dev --no-interaction --prefer-dist --no-autoloader

# Archivos públicos
COPY ./Data/public ./public

# Código fuente
COPY ./Data/src ./src

# Scripts automáticos
COPY ./Data/scripts ./scripts

# Autoload optimizado
RUN composer dump-autoload --optimize --no-dev

# Configuración de Apache
RUN sed -i 's#DocumentRoot.*$#DocumentRoot /var/www/html/public#' /etc/apache2/sites-enabled/000-default.conf

# Permitir .htaccess
RUN printf '<Directory /var/www/html/public>\n    AllowOverride All\n    Require all granted\n</Directory>\n' >> /etc/apache2/apache2.conf

# Entry point
COPY ./Data/docker-entrypoint.sh /usr/local/bin/app-entrypoint

RUN sed -i 's/\r$//' /usr/local/bin/app-entrypoint \
    && chmod +x /usr/local/bin/app-entrypoint

ENV PORT=80

EXPOSE 80

ENTRYPOINT ["app-entrypoint"]

CMD ["apache2-foreground"]
