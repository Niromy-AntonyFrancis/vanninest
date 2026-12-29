
FROM dunglas/frankenphp:1-php8.4-alpine

WORKDIR /app

RUN install-php-extensions pdo_mysql

RUN cp "$PHP_INI_DIR/php.ini-production" "$PHP_INI_DIR/php.ini"

COPY index.php config.php ./
COPY private ./private
COPY certs ./certs
COPY assets ./assets
COPY assets ./public/assets

RUN printf '%s\n' '<?php require "/app/index.php";' > /app/public/index.php

RUN printf '%s\n' \
    'upload_max_filesize=2M' \
    'post_max_size=4M' \
    'max_file_uploads=6' \
    'memory_limit=128M' \
    > "$PHP_INI_DIR/conf.d/vanninest.ini"

COPY Caddyfile /etc/caddy/Caddyfile

ENV PORT=80

CMD ["frankenphp", "run", "--config", "/etc/caddy/Caddyfile"]
