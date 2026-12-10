package com.exileware.motos

import com.exileware.motos.data.model.ReservationRequest
import com.exileware.motos.data.repository.MotorbikeRepository
import com.exileware.motos.data.repository.ReservationRepository
import com.exileware.motos.util.Resource
import com.exileware.motos.viewmodel.ReservationViewModel
import kotlinx.coroutines.Dispatchers
import kotlinx.coroutines.ExperimentalCoroutinesApi
import kotlinx.coroutines.flow.first
import kotlinx.coroutines.test.UnconfinedTestDispatcher
import kotlinx.coroutines.test.resetMain
import kotlinx.coroutines.test.runTest
import kotlinx.coroutines.test.setMain
import okhttp3.mockwebserver.MockWebServer
import org.junit.After
import org.junit.Assert.assertEquals
import org.junit.Assert.assertNull
import org.junit.Assert.assertTrue
import org.junit.Before
import org.junit.Test

@OptIn(ExperimentalCoroutinesApi::class)
class ReservationViewModelTest {

    private lateinit var server: MockWebServer
    private lateinit var vm: ReservationViewModel

    @Before
    fun setUp() {
        Dispatchers.setMain(UnconfinedTestDispatcher())
        server = MockWebServer()
        server.start()
        val api = server.api()
        vm = ReservationViewModel(ReservationRepository(api), MotorbikeRepository(api))
    }

    @After
    fun tearDown() {
        server.shutdown()
        Dispatchers.resetMain()
    }

    /** Espera a que el estado deje de ser Loading (la llamada va por la red falsa). */
    private suspend fun <T> settle(flow: kotlinx.coroutines.flow.StateFlow<Resource<T>?>): Resource<T>? {
        repeat(100) {
            val v = flow.first()
            if (v !is Resource.Loading) return v
            Thread.sleep(20)
        }
        return flow.first()
    }

    @Test
    fun guardar_sin_id_crea_y_con_id_actualiza() = runTest {
        server.enqueue(json(201, """{"success":true,"message":null,"data":${reservationJson(5, "mock_paid")}}"""))
        vm.saveReservation(null, ReservationRequest("2026-12-12", "10:00", 4, "deposit"))
        assertTrue(settle(vm.saveState) is Resource.Success)
        assertEquals("POST", server.takeRequest().method)

        vm.clearSaveState()
        assertNull(vm.saveState.value)

        server.enqueue(json(200, """{"success":true,"message":null,"data":${reservationJson(5, "mock_paid")}}"""))
        vm.saveReservation(5, ReservationRequest("2026-12-13", "11:00", 4, "full"))
        assertTrue(settle(vm.saveState) is Resource.Success)
        val update = server.takeRequest()
        assertEquals("PUT", update.method)
        assertEquals("/api/reservations/5", update.path)
    }

    @Test
    fun un_error_de_la_api_llega_a_la_pantalla() = runTest {
        server.enqueue(json(422, """{"success":false,"message":"Solo se puede reservar sábado o domingo."}"""))
        vm.saveReservation(null, ReservationRequest("2026-12-10", "10:00", 4, "deposit"))
        val state = settle(vm.saveState) as Resource.Error
        assertEquals("Solo se puede reservar sábado o domingo.", state.message)
    }
}
