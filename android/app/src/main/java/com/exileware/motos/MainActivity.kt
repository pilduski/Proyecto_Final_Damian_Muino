package com.exileware.motos

import android.content.Intent
import android.os.Bundle
import androidx.appcompat.app.AppCompatActivity
import com.exileware.motos.notify.ReservationWorker
import com.exileware.motos.ui.reservations.ReservationListActivity
import com.exileware.motos.ui.welcome.WelcomeActivity
import com.exileware.motos.util.ServiceLocator

class MainActivity : AppCompatActivity() {

    override fun onCreate(savedInstanceState: Bundle?) {
        super.onCreate(savedInstanceState)

        // Dependencias (token, repositorios).
        ServiceLocator.init(applicationContext)
        // Avisos de las reservas cada hora (WorkManager).
        ReservationWorker.createChannel(applicationContext)
        ReservationWorker.schedule(applicationContext)

        val destination = if (ServiceLocator.tokenManager.isLoggedIn()) {
            ReservationListActivity::class.java
        } else {
            WelcomeActivity::class.java
        }

        startActivity(Intent(this, destination))
        finish()
    }
}
