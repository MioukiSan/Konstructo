ARG FRANKENPHP_IMAGE=dunglas/frankenphp:1-php8.5
FROM ${FRANKENPHP_IMAGE}

RUN install-php-extensions pdo_pgsql redis pcntl bcmath intl zip gd

WORKDIR /app
ENV XDG_CONFIG_HOME=/tmp/caddy/config XDG_DATA_HOME=/tmp/caddy/data
EXPOSE 8000
CMD ["php", "artisan", "octane:start", "--server=frankenphp", "--host=0.0.0.0", "--port=8000", "--workers=2", "--max-requests=500", "--no-interaction"]
