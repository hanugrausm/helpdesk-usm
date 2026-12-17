FROM php:8.4-apache-bookworm
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer
RUN apt-get update && apt-get install -y --no-install-recommends git unzip \
    && rm -rf /var/lib/apt/lists/* \
    && a2enmod rewrite headers \
    && sed -i 's/Listen 80/Listen 8080/' /etc/apache2/ports.conf \
    && php -r 'foreach (["pdo_sqlite","mbstring","fileinfo","openssl","dom","xml","ctype","tokenizer","session"] as $ext) { if (!extension_loaded($ext)) { fwrite(STDERR,"Missing PHP extension: ".$ext.PHP_EOL); exit(1); }}'
WORKDIR /app
COPY . .
COPY deploy/railway/site.conf /etc/apache2/sites-available/000-default.conf
COPY deploy/railway/php.ini /usr/local/etc/php/conf.d/99-helpdesk.ini
COPY deploy/railway/mpm.conf /etc/apache2/mods-available/mpm_prefork.conf
RUN mkdir -p storage/framework/cache/data storage/framework/views storage/framework/sessions storage/logs bootstrap/cache \
    && composer install --no-dev --no-interaction --prefer-dist --optimize-autoloader \
    && chown -R www-data:www-data storage bootstrap/cache \
    && chmod 755 deploy/railway/start.sh
EXPOSE 8080
CMD ["/bin/sh","/app/deploy/railway/start.sh"]
