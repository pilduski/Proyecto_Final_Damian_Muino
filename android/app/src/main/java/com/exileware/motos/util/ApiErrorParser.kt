package com.exileware.motos.util

import com.exileware.motos.data.model.ApiResponse
import com.google.gson.Gson
import com.google.gson.reflect.TypeToken
import okhttp3.ResponseBody

object ApiErrorParser {

    private val gson = Gson()

    fun parseError(errorBody: ResponseBody?, httpCode: Int): Resource.Error {
        // Mensaje por defecto según el código si no podemos parsear nada.
        val fallback = when (httpCode) {
            401 -> "No autorizado. Vuelve a iniciar sesión."
            403 -> "No tienes permiso para realizar esta acción."
            404 -> "No se ha encontrado el recurso solicitado."
            422 -> "Hay datos no válidos en el formulario."
            in 500..599 -> "Error en el servidor. Inténtalo más tarde."
            else -> "Se ha producido un error (código $httpCode)."
        }

        val raw = try {
            errorBody?.string()
        } catch (e: Exception) {
            null
        }

        if (raw.isNullOrBlank()) {
            return Resource.Error(fallback)
        }

        return try {
            // Deserializamos a ApiResponse<Unit> para reutilizar el mismo modelo.
            val type = object : TypeToken<ApiResponse<Unit>>() {}.type
            val parsed: ApiResponse<Unit> = gson.fromJson(raw, type)

            val message = parsed.message?.takeIf { it.isNotBlank() } ?: fallback
            Resource.Error(message = message, fieldErrors = parsed.errors)
        } catch (e: Exception) {
            // Si el cuerpo no era JSON válido, devolvemos el fallback.
            Resource.Error(fallback)
        }
    }

    fun flattenFieldErrors(fieldErrors: Map<String, List<String>>?): String? {
        if (fieldErrors.isNullOrEmpty()) return null
        return fieldErrors.values
            .flatten()
            .joinToString(separator = "\n") { "• $it" }
    }
}
