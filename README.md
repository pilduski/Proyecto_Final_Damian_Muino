# Motos para disfrutar

Proyecto integrado del ciclo de **Desarrollo de Aplicaciones Multiplataforma** (IES Portada Alta).
Autor: Damián Jesús Muiño Zalazar.

Plataforma para reservar tandas de motocross los fines de semana: el piloto elige día, turno y moto,
paga una señal o el total y recibe la confirmación. El dueño de la pista lo gestiona todo desde un panel.

En producción: **https://motos.exileware.com**

## Estructura

| Carpeta | Contenido |
|---|---|
| [`web/`](web/) | Web, panel de administración y API REST (Laravel 11) |
| `android/` | App Android en Kotlin (en desarrollo) |

## Tecnologías

- Laravel 11 (PHP 8.2), Blade, Laravel Sanctum
- MariaDB / MySQL
- Kotlin, MVVM, Retrofit (app Android)
- Docker y Apache con HTTPS en un VPS propio
- PHPUnit (28 tests)

Cómo levantar la web en local: ver [`web/README.md`](web/README.md).
