# Motos para disfrutar

Proyecto integrado del ciclo de Desarrollo de Aplicaciones Multiplataforma (IES Portada Alta).
Autor: Damián Jesús Muiño Zalazar.

Plataforma para reservar tandas de motocross los fines de semana: el piloto elige día, turno y moto,
paga una señal o el total y recibe la confirmación. El dueño de la pista lo gestiona todo desde un panel.

En producción: https://motos.exileware.com

## Estructura

- `web/`: web, panel de administración y API REST (Laravel 12)
- `android/`: app Android en Kotlin
- `tools/`: script del túnel SSH del asistente

## Tecnologías

- Laravel 12 (PHP 8.4), Blade y Sanctum
- MariaDB
- Stripe Checkout (modo pruebas)
- Ollama con un modelo local para el asistente
- Leaflet y OpenStreetMap para el mapa
- Vídeo de la portada con el reproductor de YouTube (youtube-nocookie)
- Kotlin, MVVM, Retrofit y Coil en la app
- Docker y Apache con HTTPS en un VPS
- PHPUnit (70 tests de la web) y JUnit con MockWebServer (14 tests de la app)

Cómo levantar la web en local: ver [`web/README.md`](web/README.md).
