package com.exileware.motos

import com.exileware.motos.util.ApiErrorParser
import okhttp3.ResponseBody.Companion.toResponseBody
import org.junit.Assert.assertEquals
import org.junit.Assert.assertNull
import org.junit.Test

class ApiErrorParserTest {

    @Test
    fun lee_el_mensaje_y_los_errores_de_cada_campo() {
        val body = """{"success":false,"message":"Datos no válidos","errors":{"email":["El email ya existe."]}}"""
        val error = ApiErrorParser.parseError(body.toResponseBody(), 422)
        assertEquals("Datos no válidos", error.message)
        assertEquals("• El email ya existe.", ApiErrorParser.flattenFieldErrors(error.fieldErrors))
    }

    @Test
    fun si_no_es_json_usa_el_mensaje_segun_el_codigo() {
        assertEquals("Error en el servidor. Inténtalo más tarde.", ApiErrorParser.parseError("<html>".toResponseBody(), 500).message)
        assertEquals("No tienes permiso para realizar esta acción.", ApiErrorParser.parseError(null, 403).message)
    }

    @Test
    fun sin_errores_de_campo_no_hay_lista() {
        assertNull(ApiErrorParser.flattenFieldErrors(null))
        assertNull(ApiErrorParser.flattenFieldErrors(emptyMap()))
    }
}
