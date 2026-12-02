#!/bin/sh
# ==========================================================================
# Entrypoint de la capa de NEGOCIO
# ==========================================================================

set -e

PORT="${PORT:-80}"

sed -ri "s/^Listen [0-9]+/Listen ${PORT}/" /etc/apache2/ports.conf
sed -ri "s/<VirtualHost \*:[0-9]+>/<VirtualHost *:${PORT}>/" /etc/apache2/sites-enabled/000-default.conf

# Permite pasar la llave mediante Docker secrets
if [ -z "$KEY" ] && [ -n "$KEY_FILE" ] && [ -f "$KEY_FILE" ]; then
    KEY="$(tr -d '\r\n' < "$KEY_FILE")"
fi

KEY="$(printf '%s' "$KEY" | tr -d '\r\n')"
INTERNAL_KEY="$(printf '%s' "$INTERNAL_KEY" | tr -d '\r\n')"

if [ -z "$KEY" ]; then
    KEY="$(head -c 48 /dev/urandom | base64 | tr -d '\n=+/')"
    echo "[negocio] AVISO: se genero una llave temporal." >&2
fi

ENV_FILE=/var/www/html/.env

{
    echo "KEY='${KEY}'"
    echo "API_DATA='${API_DATA:-http://webdatos/api}'"
    echo "API_TIMEOUT='${API_TIMEOUT:-5}'"
    echo "JWT_TTL='${JWT_TTL:-3600}'"

    [ -n "$CORS_ALLOWED_ORIGINS" ] && echo "CORS_ALLOWED_ORIGINS='${CORS_ALLOWED_ORIGINS}'"
    [ -n "$INTERNAL_KEY" ] && echo "INTERNAL_KEY='${INTERNAL_KEY}'"

    true
} > "$ENV_FILE"

chown www-data:www-data "$ENV_FILE"
chmod 640 "$ENV_FILE"

echo "[negocio] Escuchando en puerto ${PORT}"
echo "[negocio] API de datos: ${API_DATA:-http://webdatos/api}"

exec docker-php-entrypoint "$@"
