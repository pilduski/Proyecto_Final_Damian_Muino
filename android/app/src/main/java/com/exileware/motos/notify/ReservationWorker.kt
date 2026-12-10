package com.exileware.motos.notify

import android.Manifest
import android.app.NotificationChannel
import android.app.NotificationManager
import android.app.PendingIntent
import android.content.Context
import android.content.Intent
import android.content.pm.PackageManager
import android.os.Build
import androidx.core.app.NotificationCompat
import androidx.core.app.NotificationManagerCompat
import androidx.core.content.ContextCompat
import androidx.work.Constraints
import androidx.work.CoroutineWorker
import androidx.work.ExistingPeriodicWorkPolicy
import androidx.work.NetworkType
import androidx.work.PeriodicWorkRequestBuilder
import androidx.work.WorkManager
import androidx.work.WorkerParameters
import com.exileware.motos.MainActivity
import com.exileware.motos.R
import com.exileware.motos.data.api.Constants
import com.exileware.motos.util.Resource
import com.exileware.motos.util.ServiceLocator
import com.google.gson.Gson
import com.google.gson.reflect.TypeToken
import java.time.LocalDateTime
import java.util.concurrent.TimeUnit

/**
 * Avisos de las reservas con WorkManager: cada hora mira las reservas en la API y
 * avisa del pago confirmado y de la tanda del día siguiente.
 */
class ReservationWorker(context: Context, params: WorkerParameters) : CoroutineWorker(context, params) {

    override suspend fun doWork(): Result {
        ServiceLocator.init(applicationContext)
        if (!ServiceLocator.tokenManager.isLoggedIn()) return Result.success()

        val result = ServiceLocator.reservationRepository.getReservations()
        if (result !is Resource.Success) return Result.retry()

        // Lo visto la vez anterior va en las mismas preferencias que el token: se borra al cerrar sesión.
        val prefs = applicationContext.getSharedPreferences(Constants.PREFS_NAME, Context.MODE_PRIVATE)
        val gson = Gson()
        val statusType = object : TypeToken<Map<Int, String>>() {}.type
        val previous: Map<Int, String> = prefs.getString(KEY_STATUS, null)?.let { gson.fromJson(it, statusType) } ?: emptyMap()
        val reminded = prefs.getStringSet(KEY_REMINDED, emptySet())!!.mapNotNull { it.toIntOrNull() }.toSet()

        val notices = ReservationNotifier.plan(result.data, previous, reminded, LocalDateTime.now())
        notices.forEach { show(applicationContext, it) }

        prefs.edit()
            .putString(KEY_STATUS, gson.toJson(result.data.associate { it.id to it.paymentStatus }))
            .putStringSet(KEY_REMINDED, (reminded + notices.filter { it.kind == Notice.Kind.REMINDER }.map { it.reservationId })
                .map { it.toString() }.toSet())
            .apply()
        return Result.success()
    }

    companion object {
        private const val WORK_NAME = "avisos-reservas"
        private const val CHANNEL_ID = "reservas"
        private const val KEY_STATUS = "notify_status"
        private const val KEY_REMINDED = "notify_reminded"

        /** Programa la revisión cada hora, solo con conexión. */
        fun schedule(context: Context) {
            val request = PeriodicWorkRequestBuilder<ReservationWorker>(1, TimeUnit.HOURS)
                .setConstraints(Constraints.Builder().setRequiredNetworkType(NetworkType.CONNECTED).build())
                .build()
            WorkManager.getInstance(context)
                .enqueueUniquePeriodicWork(WORK_NAME, ExistingPeriodicWorkPolicy.KEEP, request)
        }

        fun createChannel(context: Context) {
            if (Build.VERSION.SDK_INT >= Build.VERSION_CODES.O) {
                val channel = NotificationChannel(CHANNEL_ID, context.getString(R.string.notify_channel),
                    NotificationManager.IMPORTANCE_DEFAULT)
                context.getSystemService(NotificationManager::class.java).createNotificationChannel(channel)
            }
        }

        private fun show(context: Context, notice: Notice) {
            // Android 13 o superior: sin permiso no se enseña nada.
            if (Build.VERSION.SDK_INT >= Build.VERSION_CODES.TIRAMISU &&
                ContextCompat.checkSelfPermission(context, Manifest.permission.POST_NOTIFICATIONS) != PackageManager.PERMISSION_GRANTED
            ) return

            createChannel(context)
            val open = PendingIntent.getActivity(context, notice.reservationId,
                Intent(context, MainActivity::class.java), PendingIntent.FLAG_IMMUTABLE or PendingIntent.FLAG_UPDATE_CURRENT)
            val notification = NotificationCompat.Builder(context, CHANNEL_ID)
                .setSmallIcon(R.drawable.ic_stat_moto)
                .setColor(ContextCompat.getColor(context, R.color.orange))
                .setContentTitle(notice.title)
                .setContentText(notice.text)
                .setStyle(NotificationCompat.BigTextStyle().bigText(notice.text))
                .setContentIntent(open)
                .setAutoCancel(true)
                .build()
            NotificationManagerCompat.from(context).notify(notice.reservationId * 10 + notice.kind.ordinal, notification)
        }
    }
}
