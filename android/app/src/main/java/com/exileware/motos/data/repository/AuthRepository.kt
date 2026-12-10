package com.exileware.motos.data.repository

import com.exileware.motos.data.api.ApiService
import com.exileware.motos.data.local.TokenManager
import com.exileware.motos.data.model.AuthData
import com.exileware.motos.data.model.LoginRequest
import com.exileware.motos.data.model.RegisterRequest
import com.exileware.motos.data.model.User
import com.exileware.motos.util.Resource
class AuthRepository(
    private val api: ApiService,
    private val tokenManager: TokenManager
) {
    suspend fun register(
        name: String,
        email: String,
        phone: String?,
        password: String,
        passwordConfirmation: String,
        privacy: Boolean
    ): Resource<AuthData> {
        val request = RegisterRequest(name, email, phone, password, passwordConfirmation, privacy)
        val result = safeApiCall(
            apiCall = { api.register(request) },
            transform = { it!! } // en éxito (201) data nunca es null
        )
        // Efecto secundario: persistir la sesión al registrarse correctamente.
        if (result is Resource.Success) {
            tokenManager.saveSession(result.data.token, result.data.user)
        }
        return result
    }

    /** Inicia sesión y guarda el token + datos del usuario. */
    suspend fun login(email: String, password: String): Resource<AuthData> {
        val result = safeApiCall(
            apiCall = { api.login(LoginRequest(email, password)) },
            transform = { it!! }
        )
        if (result is Resource.Success) {
            tokenManager.saveSession(result.data.token, result.data.user)
        }
        return result
    }
    suspend fun logout(): Resource<Unit> {
        val result = safeApiCall(
            apiCall = { api.logout() },
            transform = { }
        )
        tokenManager.clear()
        return result
    }

    /** Obtiene el usuario actual desde el servidor (endpoint protegido). */
    suspend fun getCurrentUser(): Resource<User> {
        return safeApiCall(
            apiCall = { api.getCurrentUser() },
            transform = { it!! }
        )
    }

    fun isLoggedIn(): Boolean = tokenManager.isLoggedIn()
}
