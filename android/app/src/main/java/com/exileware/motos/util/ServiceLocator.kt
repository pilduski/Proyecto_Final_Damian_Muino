package com.exileware.motos.util

import android.content.Context
import com.exileware.motos.data.api.ApiService
import com.exileware.motos.data.api.RetrofitClient
import com.exileware.motos.data.local.TokenManager
import com.exileware.motos.data.repository.AuthRepository
import com.exileware.motos.data.repository.MotorbikeRepository
import com.exileware.motos.data.repository.ReservationRepository
object ServiceLocator {

    private lateinit var appContext: Context

    // Se inicializa una sola vez desde la primera Activity (MainActivity).
    fun init(context: Context) {
        appContext = context.applicationContext
    }

    val tokenManager: TokenManager by lazy { TokenManager(appContext) }

    private val apiService: ApiService by lazy { RetrofitClient.getApiService(tokenManager) }

    val authRepository: AuthRepository by lazy { AuthRepository(apiService, tokenManager) }

    val motorbikeRepository: MotorbikeRepository by lazy { MotorbikeRepository(apiService) }

    val reservationRepository: ReservationRepository by lazy { ReservationRepository(apiService) }
}
