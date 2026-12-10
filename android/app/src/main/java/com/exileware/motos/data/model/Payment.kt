package com.exileware.motos.data.model

import com.google.gson.annotations.SerializedName

data class Payment(
    val id: Int,
    val provider: String,
    @SerializedName("payment_type") val paymentType: String,
    val amount: String,
    val currency: String,
    val status: String,
    @SerializedName("transaction_reference") val transactionReference: String?
)
