# App Android de Motos para disfrutar

App en Kotlin para reservar tandas desde el móvil. Usa la misma API que la web (Laravel Sanctum con token Bearer), así que las reglas de la pista son las mismas.

## Pantallas

- Portada, login y registro (con la casilla de privacidad).
- Mis reservas: estado del pago, pagar, editar y cancelar. Si se cancela una reserva pagada, la web devuelve el dinero.
- Nueva reserva: fecha (hasta 30 días), turno, moto operativa y señal o pago total.
- Pagar: abre Stripe Checkout en el navegador. Al terminar, el enlace motosparadisfrutar://reservas vuelve a la app.
- Nuestras motos: foto, modelo y si está operativa.

## Estructura

MVVM. Las Activities usan ViewBinding, los ViewModel guardan el estado en StateFlow y los repositorios llaman a la API con Retrofit.

- `ui/`: pantallas y adaptadores.
- `viewmodel/`: ViewModels y la factoría que los crea.
- `data/api/`: Retrofit, OkHttp y el interceptor del token.
- `data/repository/`: llamadas a la API; `SafeApiCall` convierte la respuesta en `Resource`.
- `data/local/TokenManager.kt`: token y datos del usuario en SharedPreferences.
- `util/ServiceLocator.kt`: crea las dependencias.

Las fotos de las motos se cargan con Coil. El log de red solo está en debug y no muestra el token.

## Compilar

Con el JDK de Android Studio en `JAVA_HOME` y el SDK de Android 34:

```bash
./gradlew assembleDebug                                     # contra producción
./gradlew assembleDebug -PmotosWebUrl=http://10.0.2.2:8000/ # contra el Laravel local, desde el emulador
./gradlew assembleRelease                                   # APK firmada
```

La clave de firma no está en el repositorio. Gradle lee `~/.secrets/motos-app-keystore.properties` (o la ruta de `-PmotosKeystore`) con `storeFile`, `storePassword`, `keyAlias` y `keyPassword`.

La APK se publica en la web como `web/public/downloads/motos-app.apk`; la portada enseña el botón de descarga solo si el archivo existe.

## Tests

```bash
./gradlew testDebugUnitTest
```

18 tests unitarios que no necesitan emulador. Usan MockWebServer como servidor falso para probar los repositorios (reservas, motos, calendario, pago y cancelación), los errores de la API, el ViewModel de reservas y cuándo toca cada aviso.

Necesita Android 8.0 o superior.
