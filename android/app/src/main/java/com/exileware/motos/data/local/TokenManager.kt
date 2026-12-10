package com.exileware.motos.data.local

import android.content.Context
import android.content.SharedPreferences
import com.exileware.motos.data.api.Constants
import com.exileware.motos.data.model.User
class TokenManager(context: Context) {

    private val prefs: SharedPreferences =
        context.applicationContext.getSharedPreferences(Constants.PREFS_NAME, Context.MODE_PRIVATE)

    // TOKEN

    fun saveToken(token: String) {
        prefs.edit().putString(Constants.KEY_TOKEN, token).apply()
    }

    fun getToken(): String? = prefs.getString(Constants.KEY_TOKEN, null)

    fun isLoggedIn(): Boolean = !getToken().isNullOrBlank()

    // USUARIO

    fun saveSession(token: String, user: User) {
        prefs.edit()
            .putString(Constants.KEY_TOKEN, token)
            .putInt(Constants.KEY_USER_ID, user.id)
            .putString(Constants.KEY_USER_NAME, user.name)
            .putString(Constants.KEY_USER_EMAIL, user.email)
            .putString(Constants.KEY_USER_ROLE, user.role)
            .apply()
    }

    fun getUserName(): String? = prefs.getString(Constants.KEY_USER_NAME, null)

    fun getUserEmail(): String? = prefs.getString(Constants.KEY_USER_EMAIL, null)

    fun getUserRole(): String? = prefs.getString(Constants.KEY_USER_ROLE, null)

    fun getUserId(): Int = prefs.getInt(Constants.KEY_USER_ID, -1)

    fun isAdmin(): Boolean = getUserRole() == "admin"

    // CIERRE DE SESIÓN

    /** Borra todo (token y datos del usuario). */
    fun clear() {
        prefs.edit().clear().apply()
    }
}
