package com.exileware.motos

import com.exileware.motos.data.model.ReservationRequest
import com.exileware.motos.data.repository.ReservationRepository
import com.exileware.motos.util.Resource
import kotlinx.coroutines.test.runTest
import okhttp3.mockwebserver.MockWebServer
import org.junit.After
import org.junit.Assert.assertEquals
import org.junit.Assert.assertFalse
import org.junit.Assert.assertTrue
import org.junit.Before
import org.junit.Test

class ReservationRepositoryTest {

    private lateinit var server: MockWebServer
    private lateinit var repo: ReservationRepository

    @Before
    fun setUp() {
        server = MockWebServer()
        server.start()
        repo = ReservationRepository(server.api())
    }

    @After
    fun tearDown() = server.shutdown()

    @Test
    fun lista_de_reservas_con_su_estado_de_pago() = runTest {
        server.enqueue(json(200, """{"success":true,"message":null,"data":[
            ${reservationJson(1, "paid")},
            ${reservationJson(2, "pending", expires = "2026-12-10T10:42:00+00:00")}]}"""))

        val result = repo.getReservations() as Resource.Success
        assertEquals(2, result.data.size)
        assertFalse(result.data[0].isAwaitingPayment)
        assertTrue(result.data[1].isAwaitingPayment)
        assertEquals("Avispa", result.data[0].motorbike?.name)
        assertEquals("/api/reservations", server.takeRequest().path)
    }

    @Test
    fun al_crear_con_stripe_llega_la_url_de_pago() = runTest {
        server.enqueue(json(201, """{"success":true,"message":"Reserva creada.","data":
            ${reservationJson(7, "pending", "2026-12-10T10:42:00+00:00", "https://checkout.stripe.com/c/pay/cs_test")}}"""))

        val result = repo.createReservation(ReservationRequest("2026-12-12", "10:00", 4, "deposit")) as Resource.Success
        assertEquals("https://checkout.stripe.com/c/pay/cs_test", result.data.checkoutUrl)

        val body = server.takeRequest().body.readUtf8()
        assertTrue(body.contains("\"motorbike_id\":4"))
        assertTrue(body.contains("\"payment_type\":\"deposit\""))
    }

    @Test
    fun una_regla_de_la_pista_incumplida_devuelve_el_mensaje_de_la_api() = runTest {
        server.enqueue(json(422, """{"success":false,"message":"Turno completo.",
            "errors":{"reservation_time":["Ese turno ya está completo."]}}"""))

        val result = repo.createReservation(ReservationRequest("2026-12-12", "10:00", 4, "full")) as Resource.Error
        assertEquals("Turno completo.", result.message)
        assertEquals(listOf("Ese turno ya está completo."), result.fieldErrors?.get("reservation_time"))
    }

    @Test
    fun sin_token_valido_avisa_de_volver_a_entrar() = runTest {
        server.enqueue(json(401, ""))
        val result = repo.getReservations() as Resource.Error
        assertEquals("No autorizado. Vuelve a iniciar sesión.", result.message)
    }

    @Test
    fun sin_conexion_no_se_rompe() = runTest {
        server.shutdown()
        val result = repo.getReservations() as Resource.Error
        assertEquals("Sin conexión. Comprueba tu acceso a internet.", result.message)
    }

    @Test
    fun pagar_pide_la_url_de_checkout_de_esa_reserva() = runTest {
        server.enqueue(json(200, """{"success":true,"message":null,"data":
            {"checkout_url":"https://checkout.stripe.com/c/pay/cs_x","payment_expires_at":null}}"""))

        val result = repo.checkout(7) as Resource.Success
        assertEquals("https://checkout.stripe.com/c/pay/cs_x", result.data.checkoutUrl)
        val request = server.takeRequest()
        assertEquals("POST", request.method)
        assertEquals("/api/reservations/7/checkout", request.path)
    }

    @Test
    fun cancelar_hace_delete_de_la_reserva() = runTest {
        server.enqueue(json(200, """{"success":true,"message":"Reserva eliminada","data":{"refunded":true}}"""))
        assertTrue(repo.deleteReservation(3) is Resource.Success)
        val request = server.takeRequest()
        assertEquals("DELETE", request.method)
        assertEquals("/api/reservations/3", request.path)
    }

    @Test
    fun el_calendario_trae_los_turnos_de_cada_dia() = runTest {
        server.enqueue(json(200, """{"success":true,"message":null,"data":{"max_per_slot":5,"days":[
            {"date":"2026-12-12","day_of_week":6,"slots":[
              {"time":"10:00","taken":5,"free":0,"is_full":true,"is_past":false},
              {"time":"11:00","taken":1,"free":4,"is_full":false,"is_past":false}]}]}}"""))

        val result = repo.getCalendar() as Resource.Success
        assertEquals(5, result.data.maxPerSlot)
        assertEquals(6, result.data.days[0].dayOfWeek)
        assertTrue(result.data.days[0].slots[0].isFull)
        assertEquals(4, result.data.days[0].slots[1].free)
        assertEquals("/api/calendar", server.takeRequest().path)
    }
}
