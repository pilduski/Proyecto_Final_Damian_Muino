package com.exileware.motos.data.model

data class ApiResponse<T>(
    val success: Boolean,
    val message: String?,
    val data: T?,
    // En los 422: campo y lista de mensajes.
    val errors: Map<String, List<String>>? = null
)
