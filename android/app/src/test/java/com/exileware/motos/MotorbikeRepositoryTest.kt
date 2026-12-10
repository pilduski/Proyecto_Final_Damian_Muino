package com.exileware.motos

import com.exileware.motos.data.repository.MotorbikeRepository
import com.exileware.motos.util.Resource
import kotlinx.coroutines.test.runTest
import okhttp3.mockwebserver.MockWebServer
import org.junit.After
import org.junit.Assert.assertEquals
import org.junit.Before
import org.junit.Test

class MotorbikeRepositoryTest {

    private lateinit var server: MockWebServer
    private lateinit var repo: MotorbikeRepository

    @Before
    fun setUp() {
        server = MockWebServer()
        server.start()
        repo = MotorbikeRepository(server.api())
    }

    @After
    fun tearDown() = server.shutdown()

    @Test
    fun el_formulario_solo_pide_motos_operativas() = runTest {
        server.enqueue(json(200, """{"success":true,"message":null,"data":[$MOTO_JSON]}"""))

        val result = repo.getMotorbikes(onlyOperational = true) as Resource.Success
        assertEquals("Avispa · Kawasaki KX250", result.data[0].toString())
        assertEquals("/api/motorbikes?only_operational=1", server.takeRequest().path)
    }

    @Test
    fun la_lista_completa_no_filtra() = runTest {
        server.enqueue(json(200, """{"success":true,"message":null,"data":[]}"""))

        val result = repo.getMotorbikes() as Resource.Success
        assertEquals(0, result.data.size)
        assertEquals("/api/motorbikes", server.takeRequest().path)
    }
}
