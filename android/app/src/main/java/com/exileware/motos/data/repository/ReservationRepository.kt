package com.exileware.motos.data.repository

import com.exileware.motos.data.api.ApiService
import com.exileware.motos.data.model.Availability
import com.exileware.motos.data.model.Checkout
import com.exileware.motos.data.model.Reservation
import com.exileware.motos.data.model.ReservationRequest
import com.exileware.motos.util.Resource
class ReservationRepository(private val api: ApiService) {

    /** Reservas futuras del usuario (o todas, si es admin). */
    suspend fun getReservations(): Resource<List<Reservation>> {
        return safeApiCall(
            apiCall = { api.getReservations() },
            transform = { it ?: emptyList() }
        )
    }

    /** Detalle de una reserva (lo usa el formulario al editar). */
    suspend fun getReservation(id: Int): Resource<Reservation> {
        return safeApiCall(
            apiCall = { api.getReservation(id) },
            transform = { it!! }
        )
    }

    /** Disponibilidad para una fecha y hora concretas. */
    suspend fun getAvailability(date: String, time: String): Resource<Availability> {
        return safeApiCall(
            apiCall = { api.getAvailability(date, time) },
            transform = { it!! }
        )
    }

    /** Crea una reserva nueva (HTTP 201). */
    suspend fun createReservation(request: ReservationRequest): Resource<Reservation> {
        return safeApiCall(
            apiCall = { api.createReservation(request) },
            transform = { it!! }
        )
    }

    /** Actualiza una reserva existente. */
    suspend fun updateReservation(id: Int, request: ReservationRequest): Resource<Reservation> {
        return safeApiCall(
            apiCall = { api.updateReservation(id, request) },
            transform = { it!! }
        )
    }

    /** URL de la página de pago de Stripe para una reserva pendiente. */
    suspend fun checkout(id: Int): Resource<Checkout> {
        return safeApiCall(
            apiCall = { api.checkout(id) },
            transform = { it!! }
        )
    }

    /** Elimina (cancela) una reserva. Si estaba pagada con Stripe, la API la reembolsa. */
    suspend fun deleteReservation(id: Int): Resource<Unit> {
        return safeApiCall(
            apiCall = { api.deleteReservation(id) },
            transform = { }
        )
    }
}
