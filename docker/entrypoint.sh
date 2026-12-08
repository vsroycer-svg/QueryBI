#!/bin/sh
# Arranque del contenedor (Railway y Docker Compose). Pensado para NO quedar en bucle de reinicios:
# si un paso opcional falla (datos de ejemplo, diagnóstico) lo informa en los logs y la web arranca igual.
set -e
cd /var/www/html

# ── 0) Valores por defecto seguros para producción ──────────────────────────────
export APP_ENV="${APP_ENV:-production}"
export APP_DEBUG="${APP_DEBUG:-false}"
export LOG_CHANNEL="${LOG_CHANNEL:-stderr}"      # los errores aparecen en los logs de Railway
export SESSION_DRIVER="${SESSION_DRIVER:-database}"
export CACHE_STORE="${CACHE_STORE:-database}"
export QUEUE_CONNECTION="${QUEUE_CONNECTION:-sync}"

# URL pública: si no se definió APP_URL, se toma el dominio que Railway asigna al servicio.
if [ -z "$APP_URL" ] && [ -n "$RAILWAY_PUBLIC_DOMAIN" ]; then
  export APP_URL="https://$RAILWAY_PUBLIC_DOMAIN"
fi

# Base de datos: si faltan las DB_*, se usan las variables nativas del plugin MySQL de Railway.
export DB_CONNECTION="${DB_CONNECTION:-mysql}"
export DB_HOST="${DB_HOST:-$MYSQLHOST}"
export DB_PORT="${DB_PORT:-${MYSQLPORT:-3306}}"
export DB_DATABASE="${DB_DATABASE:-$MYSQLDATABASE}"
export DB_USERNAME="${DB_USERNAME:-$MYSQLUSER}"
export DB_PASSWORD="${DB_PASSWORD:-$MYSQLPASSWORD}"

# ── 1) Nginx: puerto 80 siempre, y además el PORT que defina Railway ───────────
cp /etc/nginx/templates/default.conf.template /etc/nginx/conf.d/default.conf
if [ -n "$PORT" ] && [ "$PORT" != "80" ]; then
  sed -i "s/listen 80;/listen 80;\n    listen ${PORT};/" /etc/nginx/conf.d/default.conf
fi

# ── 2) APP_KEY: obligatoria. Sin ella no hay sesiones ni cifrado (provoca 419/500) ─
if [ -z "$APP_KEY" ]; then
  mkdir -p storage
  if [ ! -f storage/app_key ]; then
    php artisan key:generate --show > storage/app_key
  fi
  export APP_KEY="$(cat storage/app_key)"
  echo "⚠ APP_KEY no está definida: se generó una temporal. En Railway defínala como variable fija"
  echo "  (si no, cada despliegue invalida todas las sesiones y los formularios dan error 419)."
fi

# ── 3) Carpetas de escritura ───────────────────────────────────────────────────
mkdir -p storage/framework/cache/data storage/framework/sessions storage/framework/views storage/logs bootstrap/cache
chown -R www-data:www-data storage bootstrap/cache

# Limpia cachés de una imagen/arranque anterior para que lean las variables ACTUALES
php artisan config:clear >/dev/null 2>&1 || true
php artisan route:clear  >/dev/null 2>&1 || true
php artisan view:clear   >/dev/null 2>&1 || true

# ── 4) Esperar a MySQL (muestra el motivo real si no conecta) ──────────────────
echo "Esperando a la base de datos en ${DB_HOST}:${DB_PORT} (BD: ${DB_DATABASE}, usuario: ${DB_USERNAME})..."
i=0
until php -r '
  try {
    new PDO("mysql:host=".getenv("DB_HOST").";port=".getenv("DB_PORT").";dbname=".getenv("DB_DATABASE"), getenv("DB_USERNAME"), getenv("DB_PASSWORD"));
    exit(0);
  } catch (Throwable $e) { fwrite(STDERR, "  · ".$e->getMessage()."\n"); exit(1); }
'; do
  i=$((i+1))
  if [ "$i" -gt 45 ]; then
    echo "✘ No se pudo conectar a la base de datos. Revise DB_HOST / DB_PORT / DB_DATABASE / DB_USERNAME / DB_PASSWORD."
    exit 1
  fi
  sleep 2
done
echo "✔ Base de datos disponible."

# ── 5) Migraciones (obligatorias) ──────────────────────────────────────────────
php artisan migrate --force

# ── 6) Cuentas iniciales y base de ejemplo: idempotente, NO tumba el arranque si falla ─
php artisan querybi:bootstrap || echo "⚠ querybi:bootstrap falló (la web arranca igual). Revise el mensaje de arriba."

# ── 7) Diagnóstico en los logs (nunca falla) ───────────────────────────────────
php artisan querybi:doctor || true

# ── 8) Cachés de producción ────────────────────────────────────────────────────
php artisan config:cache >/dev/null 2>&1 || true
php artisan route:cache  >/dev/null 2>&1 || true
php artisan view:cache   >/dev/null 2>&1 || true
chown -R www-data:www-data storage bootstrap/cache

exec "$@"
