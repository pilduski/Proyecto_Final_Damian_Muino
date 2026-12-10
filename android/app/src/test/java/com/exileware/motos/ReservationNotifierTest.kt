package com.exileware.motos

import com.exileware.motos.data.model.Reservation
import com.exileware.motos.notify.Notice
import com.exileware.motos.notify.ReservationNotifier
import com.google.gson.Gson
import org.junit.Assert.assertEquals
import org.junit.Assert.assertTrue
import org.junit.Test
import java.time.LocalDateTime

class ReservationNotifierTest {

    private fun reservation(id: Int, date: String, time: String, status: String): Reservation =
        Gson().fromJson(reservationJson(id, status).replace("2026-12-12", date).replace("\"10:00\"", "\"$time\""), Reservation::class.java)

    private val now = LocalDateTime.of(2026, 12, 11, 18, 0)

    @Test
    fun avisa_la_tarde_antes_de_la_tanda_y_solo_una_vez() {
        val r = reservation(1, "2026-12-12", "10:00", "paid")

        val notices = ReservationNotifier.plan(listOf(r), mapOf(1 to "paid"), emptySet(), now)
        assertEquals(1, notices.size)
        assertEquals(Notice.Kind.REMINDER, notices[0].kind)
        assertEquals("Mañana tienes tanda", notices[0].title)

        // Ya avisada: no se repite.
        assertTrue(ReservationNotifier.plan(listOf(r), mapOf(1 to "paid"), setOf(1), now).isEmpty())
    }

    @Test
    fun el_mismo_dia_dice_hoy_y_lejos_no_avisa() {
        val today = reservation(2, "2026-12-11", "20:00", "paid")
        val far = reservation(3, "2026-12-19", "10:00", "paid")
        val past = reservation(4, "2026-12-11", "10:00", "paid")

        val notices = ReservationNotifier.plan(listOf(today, far, past), emptyMap(), emptySet(), now)
        assertEquals(listOf(2), notices.map { it.reservationId })
        assertEquals("Hoy tienes tanda", notices[0].title)
    }

    @Test
    fun avisa_cuando_un_pago_pendiente_pasa_a_pagado() {
        val r = reservation(5, "2026-12-19", "11:00", "paid")

        val notices = ReservationNotifier.plan(listOf(r), mapOf(5 to "pending"), emptySet(), now)
        assertEquals(listOf(Notice.Kind.PAID), notices.map { it.kind })
        assertTrue(notices[0].text.contains("19/12"))

        // Si ya estaba pagada antes, nada.
        assertTrue(ReservationNotifier.plan(listOf(r), mapOf(5 to "paid"), emptySet(), now).isEmpty())
    }
}
