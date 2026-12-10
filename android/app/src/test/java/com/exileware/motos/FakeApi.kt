package com.exileware.motos

import com.exileware.motos.data.api.ApiService
import okhttp3.mockwebserver.MockResponse
import okhttp3.mockwebserver.MockWebServer
import retrofit2.Retrofit
import retrofit2.converter.gson.GsonConverterFactory

// Servidor falso con MockWebServer para probar la capa de red sin la API real.
fun MockWebServer.api(): ApiService = Retrofit.Builder()
    .baseUrl(url("/api/"))
    .addConverterFactory(GsonConverterFactory.create())
    .build()
    .create(ApiService::class.java)

fun json(code: Int, body: String): MockResponse =
    MockResponse().setResponseCode(code).setHeader("Content-Type", "application/json").setBody(body)

const val MOTO_JSON = """{"id":4,"name":"Avispa","model":"Kawasaki KX250","manufactured_at":"2022-06-30",
    "photo_url":"https://motos.exileware.com/images/motorbikes/avispa.jpg","is_broken":false,"observations":null}"""

fun reservationJson(id: Int, status: String, expires: String? = null, checkout: String? = null): String = """
    {"id":$id,"reservation_date":"2026-12-12","reservation_time":"10:00","comments":null,
     "payment_type":"deposit","payment_status":"$status",
     "payment_expires_at":${expires?.let { "\"$it\"" } ?: "null"},
     ${checkout?.let { "\"checkout_url\":\"$it\"," } ?: ""}
     "payment_amount":"10.00","total_price":"50.00","confirmation_email_sent":false,
     "motorbike":$MOTO_JSON,"payment":null,"user":null,"created_at":null}"""
