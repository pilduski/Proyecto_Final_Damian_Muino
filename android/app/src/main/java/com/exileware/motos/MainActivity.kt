package com.exileware.motos

import android.content.Intent
import android.os.Bundle
import androidx.appcompat.app.AppCompatActivity
import com.exileware.motos.ui.reservations.ReservationListActivity
import com.exileware.motos.ui.welcome.WelcomeActivity
import com.exileware.motos.util.ServiceLocator

class MainActivity : AppCompatActivity() {

    override fun onCreate(savedInstanceState: Bundle?) {
        super.onCreate(savedInstanceState)

        // Inicializa las dependencias compartidas (TokenManager, repos, etc.).
        ServiceLocator.init(applicationContext)

        val destination = if (ServiceLocator.tokenManager.isLoggedIn()) {
            ReservationListActivity::class.java
        } else {
            WelcomeActivity::class.java
        }

        startActivity(Intent(this, destination))
        // Cerramos esta Activity para que no quede en la pila al pulsar "atrás".
        finish()
    }
}
