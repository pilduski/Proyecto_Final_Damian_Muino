package com.exileware.motos.data.api

import com.exileware.motos.BuildConfig

object Constants {

    // Servidor de la web y la API (se cambia al compilar con -PmotosWebUrl).
    const val WEB_URL = BuildConfig.WEB_URL
    const val BASE_URL = WEB_URL + "api/"
    const val PRIVACY_URL = WEB_URL + "privacidad"

    // SharedPreferences
    const val PREFS_NAME = "motos_prefs"
    const val KEY_TOKEN = "auth_token"
    const val KEY_USER_ID = "user_id"
    const val KEY_USER_NAME = "user_name"
    const val KEY_USER_EMAIL = "user_email"
    const val KEY_USER_ROLE = "user_role"
}
