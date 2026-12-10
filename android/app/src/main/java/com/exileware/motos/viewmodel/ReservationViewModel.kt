package com.exileware.motos.viewmodel

import androidx.lifecycle.ViewModel
import androidx.lifecycle.viewModelScope
import com.exileware.motos.data.model.Checkout
import com.exileware.motos.data.model.Motorbike
import com.exileware.motos.data.model.Reservation
import com.exileware.motos.data.model.ReservationRequest
import com.exileware.motos.data.repository.MotorbikeRepository
import com.exileware.motos.data.repository.ReservationRepository
import com.exileware.motos.util.Resource
import kotlinx.coroutines.flow.MutableStateFlow
import kotlinx.coroutines.flow.StateFlow
import kotlinx.coroutines.flow.asStateFlow
import kotlinx.coroutines.launch

/** Estado de la lista de reservas y del formulario. */
class ReservationViewModel(
    private val reservationRepository: ReservationRepository,
    private val motorbikeRepository: MotorbikeRepository
) : ViewModel() {

    // Lista
    private val _reservations = MutableStateFlow<Resource<List<Reservation>>>(Resource.Loading)
    val reservations: StateFlow<Resource<List<Reservation>>> = _reservations.asStateFlow()

    // Cancelar
    private val _deleteState = MutableStateFlow<Resource<Unit>?>(null)
    val deleteState: StateFlow<Resource<Unit>?> = _deleteState.asStateFlow()

    // Motos del formulario
    private val _motorbikes = MutableStateFlow<Resource<List<Motorbike>>>(Resource.Loading)
    val motorbikes: StateFlow<Resource<List<Motorbike>>> = _motorbikes.asStateFlow()

    // Pago con Stripe
    private val _checkoutState = MutableStateFlow<Resource<Checkout>?>(null)
    val checkoutState: StateFlow<Resource<Checkout>?> = _checkoutState.asStateFlow()

    // Detalle al editar
    private val _reservationDetail = MutableStateFlow<Resource<Reservation>?>(null)
    val reservationDetail: StateFlow<Resource<Reservation>?> = _reservationDetail.asStateFlow()

    // Guardar
    private val _saveState = MutableStateFlow<Resource<Reservation>?>(null)
    val saveState: StateFlow<Resource<Reservation>?> = _saveState.asStateFlow()

    /** Carga las reservas futuras. */
    fun loadReservations() {
        _reservations.value = Resource.Loading
        viewModelScope.launch {
            _reservations.value = reservationRepository.getReservations()
        }
    }

    /** Cancela una reserva. */
    fun deleteReservation(id: Int) {
        _deleteState.value = Resource.Loading
        viewModelScope.launch {
            _deleteState.value = reservationRepository.deleteReservation(id)
        }
    }

    fun clearDeleteState() {
        _deleteState.value = null
    }

    /** Motos operativas para el formulario. */
    fun loadOperationalMotorbikes() {
        _motorbikes.value = Resource.Loading
        viewModelScope.launch {
            _motorbikes.value = motorbikeRepository.getMotorbikes(onlyOperational = true)
        }
    }

    /** URL de pago de Stripe. */
    fun startCheckout(id: Int) {
        _checkoutState.value = Resource.Loading
        viewModelScope.launch {
            _checkoutState.value = reservationRepository.checkout(id)
        }
    }

    fun clearCheckoutState() {
        _checkoutState.value = null
    }

    /** Detalle de la reserva al editar. */
    fun loadReservationDetail(id: Int) {
        _reservationDetail.value = Resource.Loading
        viewModelScope.launch {
            _reservationDetail.value = reservationRepository.getReservation(id)
        }
    }

    /**
     * Crea la reserva si id es null; si no, la actualiza.
     */
    fun saveReservation(id: Int?, request: ReservationRequest) {
        _saveState.value = Resource.Loading
        viewModelScope.launch {
            _saveState.value = if (id == null) {
                reservationRepository.createReservation(request)
            } else {
                reservationRepository.updateReservation(id, request)
            }
        }
    }

    fun clearSaveState() {
        _saveState.value = null
    }
}
