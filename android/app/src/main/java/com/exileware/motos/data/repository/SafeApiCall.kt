package com.exileware.motos.data.repository

import com.exileware.motos.data.model.ApiResponse
import com.exileware.motos.util.ApiErrorParser
import com.exileware.motos.util.Resource
import retrofit2.Response
import java.io.IOException

@Suppress("UNCHECKED_CAST")
suspend fun <T, R> safeApiCall(
    apiCall: suspend () -> Response<ApiResponse<T>>,
    transform: (T?) -> R
): Resource<R> {
    return try {
        val response = apiCall()

        if (response.isSuccessful) {
            val body = response.body()
            if (body != null && body.success) {
                Resource.Success(transform(body.data))
            } else {
                // 2xx pero el servidor marca success=false.
                Resource.Error(
                    message = body?.message ?: "La operación no se pudo completar.",
                    fieldErrors = body?.errors
                )
            }
        } else {
            // Error HTTP: parseamos el cuerpo de error (422/401/403/404/...).
            ApiErrorParser.parseError(response.errorBody(), response.code())
        }
    } catch (e: IOException) {
        // Sin conexión a internet o timeout.
        Resource.Error("Sin conexión. Comprueba tu acceso a internet.")
    } catch (e: Exception) {
        Resource.Error("Error inesperado: ${e.message ?: "desconocido"}")
    }
}
