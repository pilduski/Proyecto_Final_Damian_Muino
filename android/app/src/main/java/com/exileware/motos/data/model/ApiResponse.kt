package com.exileware.motos.data.model

data class ApiResponse<T>(
    val success: Boolean,
    val message: String?,
    val data: T?,
    // En errores 422 viene un mapa campo -> lista de mensajes.
    val errors: Map<String, List<String>>? = null
)
