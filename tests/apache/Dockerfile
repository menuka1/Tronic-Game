# Disposable Apache + PHP 8.2 environment used by tests/apache/run.sh. Not for production.
FROM php:8.2-apache
RUN apt-get update \
 && apt-get install -y --no-install-recommends libzip-dev \
 && docker-php-ext-install pdo_mysql zip \
 && rm -rf /var/lib/apt/lists/*
RUN a2enmod rewrite \
 && cp "$PHP_INI_DIR/php.ini-production" "$PHP_INI_DIR/php.ini" \
 && printf 'expose_php=Off\nupload_max_filesize=12M\npost_max_size=14M\nmemory_limit=256M\nmax_execution_time=120\n' > "$PHP_INI_DIR/conf.d/techquest.ini"
COPY vhosts.conf /etc/apache2/sites-available/000-default.conf
