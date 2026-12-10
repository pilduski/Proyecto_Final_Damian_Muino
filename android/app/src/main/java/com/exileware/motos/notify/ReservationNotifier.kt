package com.exileware.motos.notify

import com.exileware.motos.data.model.Reservation
import java.time.Duration
import java.time.LocalDate
import java.time.LocalDateTime

/** Un aviso que hay que enseñar. */
data class Notice(val reservationId: Int, val kind: Kind, val title: String, val text: String) {
    enum class Kind { REMINDER, PAID }
}

/**
 * Decide qué avisos tocan comparando las reservas de ahora con lo que se vio la vez anterior.
 * No toca Android, así se puede probar con tests normales.
 */
object ReservationNotifier {

    private val PAID = setOf("paid", "mock_paid")

    fun plan(
        reservations: List<Reservation>,
        previousStatus: Map<Int, String>,
        alreadyReminded: Set<Int>,
        now: LocalDateTime
    ): List<Notice> = reservations.flatMap { r ->
        val notices = mutableListOf<Notice>()
        val moto = r.motorbike?.name ?: "tu moto"

        // Pago confirmado: antes estaba pendiente y ahora está pagada.
        if (previousStatus[r.id] == "pending" && r.paymentStatus in PAID) {
            notices += Notice(r.id, Notice.Kind.PAID, "Pago confirmado",
                "Tu reserva del ${shortDate(r.reservationDate)} a las ${r.reservationTime} con $moto está pagada.")
        }

        // Recordatorio una vez, en las 24 horas anteriores a la tanda.
        val start = startOf(r)
        if (start != null && r.id !in alreadyReminded && start.isAfter(now) &&
            Duration.between(now, start) <= Duration.ofHours(24)
        ) {
            val day = if (start.toLocalDate() == now.toLocalDate()) "Hoy" else "Mañana"
            notices += Notice(r.id, Notice.Kind.REMINDER, "$day tienes tanda",
                "A las ${r.reservationTime} con $moto. Llega un rato antes para el equipo.")
        }
        notices
    }

    private fun startOf(r: Reservation): LocalDateTime? = try {
        LocalDateTime.parse("${r.reservationDate}T${r.reservationTime}")
    } catch (e: Exception) {
        null
    }

    private fun shortDate(iso: String): String = try {
        val d = LocalDate.parse(iso)
        "%02d/%02d".format(d.dayOfMonth, d.monthValue)
    } catch (e: Exception) {
        iso
    }
}
