package com.exileware.motos.data.api

import com.exileware.motos.data.model.ApiResponse
import com.exileware.motos.data.model.AuthData
import com.exileware.motos.data.model.CalendarData
import com.exileware.motos.data.model.Availability
import com.exileware.motos.data.model.Checkout
import com.exileware.motos.data.model.LoginRequest
import com.exileware.motos.data.model.Motorbike
import com.exileware.motos.data.model.RegisterRequest
import com.exileware.motos.data.model.Reservation
import com.exileware.motos.data.model.ReservationRequest
import com.exileware.motos.data.model.User
import retrofit2.Response
import retrofit2.http.Body
import retrofit2.http.DELETE
import retrofit2.http.GET
import retrofit2.http.POST
import retrofit2.http.PUT
import retrofit2.http.Path
import retrofit2.http.Query

interface ApiService {

    // Autenticación

    @POST("register")
    suspend fun register(@Body body: RegisterRequest): Response<ApiResponse<AuthData>>

    @POST("login")
    suspend fun login(@Body body: LoginRequest): Response<ApiResponse<AuthData>>

    @POST("logout")
    suspend fun logout(): Response<ApiResponse<Unit>>

    @GET("user")
    suspend fun getCurrentUser(): Response<ApiResponse<User>>

    // Motos

    @GET("motorbikes")
    suspend fun getMotorbikes(
        @Query("only_operational") onlyOperational: Int? = null
    ): Response<ApiResponse<List<Motorbike>>>

    @GET("motorbikes/{id}")
    suspend fun getMotorbike(@Path("id") id: Int): Response<ApiResponse<Motorbike>>

    // Disponibilidad

    @GET("availability")
    suspend fun getAvailability(
        @Query("date") date: String,   // "YYYY-MM-DD"
        @Query("time") time: String    // "HH:MM"
    ): Response<ApiResponse<Availability>>

    @GET("calendar")
    suspend fun getCalendar(): Response<ApiResponse<CalendarData>>

    // Reservas

    @GET("reservations")
    suspend fun getReservations(): Response<ApiResponse<List<Reservation>>>

    @GET("reservations/{id}")
    suspend fun getReservation(@Path("id") id: Int): Response<ApiResponse<Reservation>>

    @POST("reservations")
    suspend fun createReservation(
        @Body body: ReservationRequest
    ): Response<ApiResponse<Reservation>>

    @PUT("reservations/{id}")
    suspend fun updateReservation(
        @Path("id") id: Int,
        @Body body: ReservationRequest
    ): Response<ApiResponse<Reservation>>

    @DELETE("reservations/{id}")
    suspend fun deleteReservation(@Path("id") id: Int): Response<ApiResponse<Unit>>

    // Pago con Stripe

    @POST("reservations/{id}/checkout")
    suspend fun checkout(@Path("id") id: Int): Response<ApiResponse<Checkout>>
}
