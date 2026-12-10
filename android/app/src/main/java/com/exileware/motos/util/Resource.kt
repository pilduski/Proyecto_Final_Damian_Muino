package com.exileware.motos.util
sealed class Resource<out T> {

    data object Loading : Resource<Nothing>()

    data class Success<out T>(val data: T) : Resource<T>()

    data class Error(
        val message: String,
        val fieldErrors: Map<String, List<String>>? = null
    ) : Resource<Nothing>()
}
