# Tropical Fish Acuario — imagen PHP 8 + Apache para Render/Railway/VPS
FROM php:8.3-apache

# Extensiones: pdo_mysql (BD), mbstring (texto UTF-8 en formularios/CSV)
# + mod_rewrite (el .htaccess raíz dirige todo a /public)
# libonig-dev es requisito de mbstring (compilación y runtime)
RUN apt-get update \
    && apt-get install -y --no-install-recommends libonig-dev \
    && docker-php-ext-install pdo pdo_mysql mbstring \
    && rm -rf /var/lib/apt/lists/* \
    && a2enmod rewrite headers

# El proyecto vive en /var/www/html; Apache expone solo /public
WORKDIR /var/www/html
COPY . /var/www/html

# storage/ debe ser escribible por Apache (importaciones y exportaciones CSV)
RUN mkdir -p storage/importaciones storage/exportados \
    && chown -R www-data:www-data storage

ENV APACHE_DOCUMENT_ROOT=/var/www/html/public
RUN sed -ri -e 's!/var/www/html!${APACHE_DOCUMENT_ROOT}!g' \
        /etc/apache2/sites-available/*.conf \
        /etc/apache2/conf-available/*.conf \
    && sed -ri -e 's!AllowOverride None!AllowOverride All!g' \
        /etc/apache2/apache2.conf

EXPOSE 80
