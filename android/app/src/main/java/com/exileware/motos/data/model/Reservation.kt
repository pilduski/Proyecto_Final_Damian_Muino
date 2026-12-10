package com.exileware.motos.data.model

import com.google.gson.annotations.SerializedName

data class Reservation(
    val id: Int,
    @SerializedName("reservation_date") val reservationDate: String,   // "YYYY-MM-DD"
    @SerializedName("reservation_time") val reservationTime: String,   // "HH:MM"
    val comments: String?,
    @SerializedName("payment_type") val paymentType: String,           // "deposit" | "full"
    @SerializedName("payment_status") val paymentStatus: String,       // pending | paid | mock_paid | failed
    @SerializedName("payment_expires_at") val paymentExpiresAt: String?,
    // Solo viene al crear la reserva cuando el pago es con Stripe.
    @SerializedName("checkout_url") val checkoutUrl: String?,
    @SerializedName("payment_amount") val paymentAmount: String,
    @SerializedName("total_price") val totalPrice: String,
    @SerializedName("confirmation_email_sent") val confirmationEmailSent: Boolean,
    val motorbike: Motorbike?,
    val payment: Payment?,
    val user: User?,
    @SerializedName("created_at") val createdAt: String?
) {
    /** Reserva guardada a la espera de que el piloto pague en Stripe. */
    val isAwaitingPayment: Boolean
        get() = paymentStatus == "pending" && paymentExpiresAt != null
}

/** Respuesta de POST reservations/{id}/checkout. */
data class Checkout(
    @SerializedName("checkout_url") val checkoutUrl: String,
    @SerializedName("payment_expires_at") val paymentExpiresAt: String?
)
