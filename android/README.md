# App Android · Motos para disfrutar

App nativa en Kotlin para reservar tandas de motocross desde el móvil. Usa la misma API REST que la web (`/api`, tokens Sanctum), así que las reglas de la pista son las mismas en los dos sitios.

## Qué hace

- Registro (con aceptación obligatoria de la política de privacidad) e inicio de sesión.
- **Mis reservas**: lista de próximas tandas con su estado de pago; editar y cancelar (si estaba pagada con Stripe, la web devuelve el dinero).
- **Nueva reserva**: fecha (hasta 30 días), turno (10–13 h), moto operativa y señal (20 %) o pago total.
- **Pagar**: si la web cobra con Stripe, la app abre la página de pago en el navegador. Al terminar, el botón "Volver a la app" (`motosparadisfrutar://reservas`) devuelve a la lista ya actualizada.
- **Nuestras motos**: fotos, modelo y si están operativas o averiadas.

## Cómo está hecha

MVVM con una sola fuente de datos (la API):

```
ui/ (Activities + ViewBinding) → viewmodel/ (StateFlow) → data/repository/ → data/api/ (Retrofit + OkHttp)
```

- `util/ServiceLocator.kt` crea las dependencias; `viewmodel/ViewModelFactory.kt` las inyecta.
- `data/local/TokenManager.kt` guarda el token en `SharedPreferences` (copia de seguridad del sistema desactivada).
- `data/repository/SafeApiCall.kt` convierte cualquier respuesta en `Resource.Success` o `Resource.Error` con el mensaje de la API en español.
- El log de red solo se activa en las compilaciones de depuración y nunca muestra el token.

## Compilar

Requisitos: Android Studio (o su JDK en `JAVA_HOME`) y el SDK de Android 34.

```bash
# Depuración contra producción
./gradlew assembleDebug

# Depuración contra el Laravel local (docker compose up en web/), desde el emulador
./gradlew assembleDebug -PmotosWebUrl=http://10.0.2.2:8000/

# Versión publicada (firmada)
./gradlew assembleRelease
```

La versión publicada se firma con una clave que **no está en el repositorio**. Gradle lee `~/.secrets/motos-app-keystore.properties` (o la ruta de `-PmotosKeystore=...`) con `storeFile`, `storePassword`, `keyAlias` y `keyPassword`. Sin ese archivo, `assembleRelease` genera un APK sin firmar.

El APK resultante (`app/build/outputs/apk/release/app-release.apk`) se publica en la web como `web/public/downloads/motos-app.apk`; la portada muestra el botón de descarga solo cuando ese archivo existe.

## Requisitos del móvil

Android 8.0 (API 26) o superior.
