package com.exileware.motos.data.model

import com.google.gson.annotations.SerializedName

/** Respuesta de GET /api/calendar: ocupación de los próximos fines de semana. */
data class CalendarData(
    @SerializedName("max_per_slot") val maxPerSlot: Int,
    val days: List<CalendarDay>
)

data class CalendarDay(
    val date: String,                                      // "YYYY-MM-DD"
    @SerializedName("day_of_week") val dayOfWeek: Int,    // 6 sábado, 7 domingo
    val slots: List<CalendarSlot>
)

data class CalendarSlot(
    val time: String,
    val taken: Int,
    val free: Int,
    @SerializedName("is_full") val isFull: Boolean,
    @SerializedName("is_past") val isPast: Boolean
)
