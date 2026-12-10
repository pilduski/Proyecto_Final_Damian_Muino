package com.exileware.motos.data.repository

import com.exileware.motos.data.api.ApiService
import com.exileware.motos.data.model.Availability
import com.exileware.motos.data.model.CalendarData
import com.exileware.motos.data.model.Checkout
import com.exileware.motos.data.model.Reservation
import com.exileware.motos.data.model.ReservationRequest
import com.exileware.motos.util.Resource
class ReservationRepository(private val api: ApiService) {

    /** Reservas futuras (todas si es admin). */
    suspend fun getReservations(): Resource<List<Reservation>> {
        return safeApiCall(
            apiCall = { api.getReservations() },
            transform = { it ?: emptyList() }
        )
    }

    /** Detalle, para editar. */
    suspend fun getReservation(id: Int): Resource<Reservation> {
        return safeApiCall(
            apiCall = { api.getReservation(id) },
            transform = { it!! }
        )
    }

    suspend fun getAvailability(date: String, time: String): Resource<Availability> {
        return safeApiCall(
            apiCall = { api.getAvailability(date, time) },
            transform = { it!! }
        )
    }

    suspend fun createReservation(request: ReservationRequest): Resource<Reservation> {
        return safeApiCall(
            apiCall = { api.createReservation(request) },
            transform = { it!! }
        )
    }

    suspend fun updateReservation(id: Int, request: ReservationRequest): Resource<Reservation> {
        return safeApiCall(
            apiCall = { api.updateReservation(id, request) },
            transform = { it!! }
        )
    }

    /** Ocupación de los próximos fines de semana. */
    suspend fun getCalendar(): Resource<CalendarData> {
        return safeApiCall(
            apiCall = { api.getCalendar() },
            transform = { it!! }
        )
    }

    /** URL de pago de Stripe. */
    suspend fun checkout(id: Int): Resource<Checkout> {
        return safeApiCall(
            apiCall = { api.checkout(id) },
            transform = { it!! }
        )
    }

    /** Cancela la reserva. Si estaba pagada, la API devuelve el dinero. */
    suspend fun deleteReservation(id: Int): Resource<Unit> {
        return safeApiCall(
            apiCall = { api.deleteReservation(id) },
            transform = { }
        )
    }
}
