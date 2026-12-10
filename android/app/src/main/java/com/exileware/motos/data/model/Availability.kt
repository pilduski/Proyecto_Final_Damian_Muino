package com.exileware.motos.data.model

import com.google.gson.annotations.SerializedName

data class Availability(
    val date: String,
    val time: String,
    @SerializedName("weekday_valid") val weekdayValid: Boolean,
    @SerializedName("time_valid") val timeValid: Boolean,
    @SerializedName("max_per_slot") val maxPerSlot: Int,
    val taken: Int,
    @SerializedName("free_slots") val freeSlots: Int,
    @SerializedName("is_full") val isFull: Boolean,
    @SerializedName("available_motorbikes") val availableMotorbikes: List<Motorbike>
)
