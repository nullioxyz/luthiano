# Imagem de produção: Nginx e PHP-FPM no mesmo container, com o código dentro.
# Espera `vendor` (sem dev) e `public/build` já prontos; quem prepara é .github/workflows/deploy.yml.
# Construir a partir da pasta do site: docker build -f docker/production/Dockerfile .
FROM php:8.3-fpm-alpine

COPY --from=mlocati/php-extension-installer:2 /usr/bin/install-php-extensions /usr/local/bin/
RUN apk add --no-cache nginx supervisor su-exec \
    && install-php-extensions bcmath exif gd intl opcache pcntl pdo_mysql zip \
    # O Nginx roda como www-data e guarda aqui os envios grandes antes de passar ao PHP.
    && mkdir -p /var/cache/nginx \
    && chown -R www-data:www-data /var/lib/nginx /var/cache/nginx \
    && printf '[www]\naccess.log = /dev/null\n' > /usr/local/etc/php-fpm.d/zz-site.conf

COPY docker/production/php.ini $PHP_INI_DIR/conf.d/99-site.ini
COPY docker/production/nginx.conf /etc/nginx/nginx.conf
COPY docker/production/supervisor /etc/supervisor
COPY --chmod=755 docker/production/entrypoint.sh /usr/local/bin/entrypoint

WORKDIR /var/www/html
COPY . .
RUN mkdir -p storage/app/public storage/framework/cache/data storage/framework/sessions storage/framework/views storage/logs bootstrap/cache \
    && chown -R www-data:www-data storage bootstrap/cache

HEALTHCHECK --interval=30s --timeout=10s --start-period=60s --start-interval=2s \
    CMD curl -fsS -o /dev/null http://127.0.0.1/robots.txt || exit 1

EXPOSE 80
ENTRYPOINT ["entrypoint"]
CMD ["supervisord", "-c", "/etc/supervisor/web.conf"]
