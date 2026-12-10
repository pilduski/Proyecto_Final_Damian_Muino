# Motos para disfrutar · Web y API

Aplicación Laravel 12 con la web pública, el área del piloto, el panel de administración y la API REST
que usa la app Android.

## Requisitos

- PHP 8.2 o superior (producción: 8.4) con las extensiones `pdo_mysql`, `mbstring`, `bcmath`, `zip`, `gd`, `intl`
- Composer 2
- MariaDB o MySQL

## Puesta en marcha

```bash
composer install
cp .env.example .env
php artisan key:generate
# Ajustar DB_DATABASE, DB_USERNAME y DB_PASSWORD en .env
php artisan migrate --seed
php artisan serve
```

Los datos de prueba crean un administrador (`admin@motos.test`) y varios pilotos, todos con la contraseña `password`.

## Tests

```bash
php artisan test
```

Son 70 tests: reglas de la pista, permisos, usuarios, pagos con Stripe, correo, asistente, páginas legales y vídeo de la portada.

Usan la base de datos de `.env.testing` (`motos_test`), que se vacía en cada ejecución.

## Reglas del negocio

Están centralizadas en `app/Services/ReservationService.php` y se configuran en `config/motocross.php`
(horarios, aforo por turno, días de antelación, precio y porcentaje de señal).

## API

Autenticación con tokens de Laravel Sanctum. Las rutas están en `routes/api.php`:
registro y login, motos, disponibilidad de un turno, reservas y gestión de motos para administradores.

## Despliegue

`docker/prod/Dockerfile` crea la imagen de producción (PHP 8.4 + Apache). En el servidor, el código se monta
como volumen y el Apache del host hace de proxy con HTTPS.
