package com.exileware.motos.data.api

import com.exileware.motos.BuildConfig
import com.exileware.motos.data.local.TokenManager
import okhttp3.OkHttpClient
import okhttp3.logging.HttpLoggingInterceptor
import retrofit2.Retrofit
import retrofit2.converter.gson.GsonConverterFactory
import java.util.concurrent.TimeUnit
object RetrofitClient {

    @Volatile
    private var apiService: ApiService? = null
    fun getApiService(tokenManager: TokenManager): ApiService {
        return apiService ?: synchronized(this) {
            apiService ?: buildApiService(tokenManager).also { apiService = it }
        }
    }

    private fun buildApiService(tokenManager: TokenManager): ApiService {

        // Log de red solo en debug y sin el token.
        val logging = HttpLoggingInterceptor().apply {
            level = if (BuildConfig.DEBUG) HttpLoggingInterceptor.Level.BODY
            else HttpLoggingInterceptor.Level.NONE
            redactHeader("Authorization")
        }

        val okHttpClient = OkHttpClient.Builder()
            .addInterceptor(AuthInterceptor(tokenManager))
            .addInterceptor(logging)
            .connectTimeout(30, TimeUnit.SECONDS)
            // Crear una reserva con Stripe tarda más.
            .readTimeout(60, TimeUnit.SECONDS)
            .build()

        val retrofit = Retrofit.Builder()
            .baseUrl(Constants.BASE_URL)
            .client(okHttpClient)
            .addConverterFactory(GsonConverterFactory.create())
            .build()

        return retrofit.create(ApiService::class.java)
    }
}
