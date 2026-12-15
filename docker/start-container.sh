#!/usr/bin/env bash
set -e

php artisan storage:link || true

# Migra antes de optimizar y de levantar el servidor. Si falla, el contenedor no arranca (set -e)
# y Coolify conserva el despliegue anterior en lugar de servir con un esquema a medias.
php artisan migrate --force

php artisan optimize

# Worker de colas en segundo plano (QUEUE_CONNECTION=database); se reinicia solo si se cae o cada hora
(
  while true; do
    php artisan queue:work --tries=3 --max-time=3600 --sleep=3 || true
    sleep 2
  done
) &

# Scheduler en segundo plano (photos:prune-stale cada hora); schedule:work ejecuta cada minuto
(
  while true; do
    php artisan schedule:work || true
    sleep 2
  done
) &

# Servidor web (FrankenPHP) en primer plano
exec docker-php-entrypoint --config /Caddyfile --adapter caddyfile
