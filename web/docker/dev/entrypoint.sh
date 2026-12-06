#!/bin/sh
# Arranque automático del entorno LOCAL de "Motos para disfrutar".
# Hace que, en cualquier máquina con Docker, baste un `docker compose up`:
#   1) instala dependencias de Composer (si faltan),
#   2) crea el .env (si falta) y genera la APP_KEY (si falta),
#   3) espera a la base de datos y ejecuta migraciones,
#   4) siembra datos de ejemplo (idempotente),
#   5) levanta el servidor en el puerto 8000.
set -e
cd /app

echo "==> [Motos] Preparando la aplicación..."

if [ ! -d vendor ]; then
    echo "==> composer install (primera vez)..."
    composer install --no-interaction --no-progress
fi

if [ ! -f .env ]; then
    echo "==> Creando .env a partir de .env.example..."
    cp .env.example .env
fi

if ! grep -q "^APP_KEY=base64" .env; then
    echo "==> Generando APP_KEY..."
    php artisan key:generate --force
fi

echo "==> Esperando a la base de datos y migrando..."
until php artisan migrate --force 2>/dev/null; do
    echo "   La base de datos aún no está lista; reintento en 3s..."
    sleep 3
done

echo "==> Sembrando datos de ejemplo (idempotente)..."
php artisan db:seed --force || true

php artisan storage:link >/dev/null 2>&1 || true

echo "==> ¡Listo! Laravel disponible en http://localhost:8000"
exec php artisan serve --host=0.0.0.0 --port=8000
