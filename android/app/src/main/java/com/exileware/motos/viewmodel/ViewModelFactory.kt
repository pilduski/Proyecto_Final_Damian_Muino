package com.exileware.motos.viewmodel

import androidx.lifecycle.ViewModel
import androidx.lifecycle.ViewModelProvider
import com.exileware.motos.util.ServiceLocator

/**
 * Capa VIEWMODEL: fábrica que inyecta los repositorios en los ViewModels.
 *
 * Los ViewModels no tienen constructor vacío (reciben repositorios), por eso
 * Android necesita una Factory para crearlos. Toma los repos del ServiceLocator.
 *
 * Uso en una Activity:
 *   val vm: AuthViewModel by viewModels { ViewModelFactory() }
 */
class ViewModelFactory : ViewModelProvider.Factory {

    @Suppress("UNCHECKED_CAST")
    override fun <T : ViewModel> create(modelClass: Class<T>): T {
        return when {
            modelClass.isAssignableFrom(AuthViewModel::class.java) ->
                AuthViewModel(ServiceLocator.authRepository) as T

            modelClass.isAssignableFrom(MotorbikeViewModel::class.java) ->
                MotorbikeViewModel(ServiceLocator.motorbikeRepository) as T

            modelClass.isAssignableFrom(ReservationViewModel::class.java) ->
                ReservationViewModel(
                    ServiceLocator.reservationRepository,
                    ServiceLocator.motorbikeRepository
                ) as T

            else -> throw IllegalArgumentException("ViewModel desconocido: ${modelClass.name}")
        }
    }
}
