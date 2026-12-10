package com.exileware.motos.data.repository

import com.exileware.motos.data.api.ApiService
import com.exileware.motos.data.model.Motorbike
import com.exileware.motos.util.Resource

class MotorbikeRepository(private val api: ApiService) {

    suspend fun getMotorbikes(onlyOperational: Boolean = false): Resource<List<Motorbike>> {
        return safeApiCall(
            apiCall = { api.getMotorbikes(if (onlyOperational) 1 else null) },
            transform = { it ?: emptyList() }
        )
    }

    /** Detalle de una moto por id. */
    suspend fun getMotorbike(id: Int): Resource<Motorbike> {
        return safeApiCall(
            apiCall = { api.getMotorbike(id) },
            transform = { it!! }
        )
    }
}
