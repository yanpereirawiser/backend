# =========================
# Base: PHP 7.4 + Apache
# =========================
FROM php:7.4-apache

# =========================
# Instala dependências do Laravel, extensões PHP e CRON
# =========================
RUN apt-get update && apt-get install -y \
    libpng-dev libjpeg-dev libfreetype6-dev zip unzip git libzip-dev \
    libc-client-dev libkrb5-dev \
    cron \
    && docker-php-ext-configure gd --with-freetype --with-jpeg \
    && docker-php-ext-install gd zip pdo_mysql \
    && docker-php-ext-configure imap --with-kerberos --with-imap-ssl \
    && docker-php-ext-install imap \
    && a2enmod rewrite headers

# =========================
# Configuração do Cron do Laravel
# =========================
# Note que o caminho deve ser /var/www/html/backend/artisan conforme seu WORKDIR
RUN echo "* * * * * root php /var/www/html/backend/artisan schedule:run >> /dev/null 2>&1" > /etc/cron.d/laravel-scheduler
RUN chmod 0644 /etc/cron.d/laravel-scheduler && crontab /etc/cron.d/laravel-scheduler

# =========================
# Configuração do DocumentRoot do Laravel
# =========================
ENV APACHE_DOCUMENT_ROOT /var/www/html/backend/public
RUN sed -ri -e "s!/var/www/html!${APACHE_DOCUMENT_ROOT}!g" /etc/apache2/sites-available/*.conf && \
    sed -ri -e "s!/var/www/!${APACHE_DOCUMENT_ROOT}!g" /etc/apache2/apache2.conf /etc/apache2/conf-available/*.conf

# =========================
# Instala Composer globalmente
# =========================
RUN curl -sS https://getcomposer.org/installer | php -- --install-dir=/usr/local/bin --filename=composer

# =========================
# Diretório de trabalho do Laravel
# =========================
WORKDIR /var/www/html/backend

# =========================
# Copia o código do projeto
# =========================
COPY . .

# =========================
# Instala dependências PHP do Laravel
# =========================
RUN composer install --no-interaction --prefer-dist --optimize-autoloader --no-scripts

# =========================
# Ajusta permissões para Apache
# =========================
RUN chown -R www-data:www-data /var/www/html/backend/storage /var/www/html/backend/bootstrap/cache && \
    chmod -R 775 /var/www/html/backend/storage /var/www/html/backend/bootstrap/cache

# =========================
# Expõe porta 80
# =========================
EXPOSE 80

# =========================
# Inicia o Cron e o Apache
# =========================
# Usamos um shell script inline para rodar ambos os processos
CMD ["sh", "-c", "cron && apache2-foreground"]
