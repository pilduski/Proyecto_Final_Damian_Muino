package com.exileware.motos.viewmodel

import androidx.lifecycle.ViewModel
import androidx.lifecycle.ViewModelProvider
import com.exileware.motos.util.ServiceLocator

/** Crea los ViewModels con sus repositorios del ServiceLocator. */
class ViewModelFactory : ViewModelProvider.Factory {

    @Suppress("UNCHECKED_CAST")
    override fun <T : ViewModel> create(modelClass: Class<T>): T {
        return when {
            modelClass.isAssignableFrom(AuthViewModel::class.java) ->
                AuthViewModel(ServiceLocator.authRepository) as T

            modelClass.isAssignableFrom(CalendarViewModel::class.java) ->
                CalendarViewModel(ServiceLocator.reservationRepository) as T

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
