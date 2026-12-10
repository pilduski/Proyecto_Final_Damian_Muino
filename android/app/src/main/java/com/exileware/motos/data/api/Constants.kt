package com.exileware.motos.data.api

import com.exileware.motos.BuildConfig

object Constants {

    // Web y API: producción por defecto. Se cambia al compilar con -PmotosWebUrl
    // (p. ej. http://10.0.2.2:8000/ para el Laravel local; permitido en network_security_config.xml).
    const val WEB_URL = BuildConfig.WEB_URL
    const val BASE_URL = WEB_URL + "api/"
    const val PRIVACY_URL = WEB_URL + "privacidad"

    // Clave del fichero de SharedPreferences y de cada valor guardado.
    const val PREFS_NAME = "motos_prefs"
    const val KEY_TOKEN = "auth_token"
    const val KEY_USER_ID = "user_id"
    const val KEY_USER_NAME = "user_name"
    const val KEY_USER_EMAIL = "user_email"
    const val KEY_USER_ROLE = "user_role"
}
