package com.exileware.motos.util

import android.content.ActivityNotFoundException
import android.content.Context
import android.content.Intent
import android.net.Uri
import android.widget.Toast
import com.exileware.motos.R

object Browser {

    /** Abre una URL (pago de Stripe, política de privacidad...) en el navegador del móvil. */
    fun open(context: Context, url: String) {
        try {
            context.startActivity(Intent(Intent.ACTION_VIEW, Uri.parse(url)))
        } catch (e: ActivityNotFoundException) {
            Toast.makeText(context, R.string.error_no_browser, Toast.LENGTH_LONG).show()
        }
    }
}
