package com.exileware.motos.data.model

import com.google.gson.annotations.SerializedName

/** Body de POST login -> { email, password } */
data class LoginRequest(
    val email: String,
    val password: String
)

data class RegisterRequest(
    val name: String,
    val email: String,
    val phone: String?,
    val password: String,
    @SerializedName("password_confirmation") val passwordConfirmation: String,
    // La API exige aceptar la política de privacidad (RGPD).
    val privacy: Boolean
)

data class ReservationRequest(
    @SerializedName("reservation_date") val reservationDate: String,
    @SerializedName("reservation_time") val reservationTime: String,
    @SerializedName("motorbike_id") val motorbikeId: Int,
    @SerializedName("payment_type") val paymentType: String,
    val comments: String? = null
)
