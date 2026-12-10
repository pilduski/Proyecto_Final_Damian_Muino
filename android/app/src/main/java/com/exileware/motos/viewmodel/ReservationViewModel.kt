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

/**
 * Capa VIEWMODEL (MVVM): centraliza el estado de la lista de reservas y del
 * formulario (crear/editar). Lo comparten ReservationListActivity y
 * ReservationFormActivity (cada Activity crea su propia instancia).
 *
 * Expone varios StateFlow independientes para que la UI observe justo lo que
 * necesita en cada pantalla.
 */
class ReservationViewModel(
    private val reservationRepository: ReservationRepository,
    private val motorbikeRepository: MotorbikeRepository
) : ViewModel() {

    // ---------------------- LISTA ----------------------
    private val _reservations = MutableStateFlow<Resource<List<Reservation>>>(Resource.Loading)
    val reservations: StateFlow<Resource<List<Reservation>>> = _reservations.asStateFlow()

    // ---------------------- BORRADO ----------------------
    // null = sin acción pendiente; se resetea con clearDeleteState().
    private val _deleteState = MutableStateFlow<Resource<Unit>?>(null)
    val deleteState: StateFlow<Resource<Unit>?> = _deleteState.asStateFlow()

    // ---------------------- MOTOS (spinner del formulario) ----------------------
    private val _motorbikes = MutableStateFlow<Resource<List<Motorbike>>>(Resource.Loading)
    val motorbikes: StateFlow<Resource<List<Motorbike>>> = _motorbikes.asStateFlow()

    // ---------------------- PAGO (URL de Stripe) ----------------------
    private val _checkoutState = MutableStateFlow<Resource<Checkout>?>(null)
    val checkoutState: StateFlow<Resource<Checkout>?> = _checkoutState.asStateFlow()

    // ---------------------- DETALLE (al editar) ----------------------
    private val _reservationDetail = MutableStateFlow<Resource<Reservation>?>(null)
    val reservationDetail: StateFlow<Resource<Reservation>?> = _reservationDetail.asStateFlow()

    // ---------------------- GUARDADO (crear/editar) ----------------------
    private val _saveState = MutableStateFlow<Resource<Reservation>?>(null)
    val saveState: StateFlow<Resource<Reservation>?> = _saveState.asStateFlow()

    // =====================================================================

    /** Carga las reservas futuras. */
    fun loadReservations() {
        _reservations.value = Resource.Loading
        viewModelScope.launch {
            _reservations.value = reservationRepository.getReservations()
        }
    }

    /** Elimina una reserva por id. */
    fun deleteReservation(id: Int) {
        _deleteState.value = Resource.Loading
        viewModelScope.launch {
            _deleteState.value = reservationRepository.deleteReservation(id)
        }
    }

    fun clearDeleteState() {
        _deleteState.value = null
    }

    /** Carga las motos operativas para el spinner del formulario. */
    fun loadOperationalMotorbikes() {
        _motorbikes.value = Resource.Loading
        viewModelScope.launch {
            _motorbikes.value = motorbikeRepository.getMotorbikes(onlyOperational = true)
        }
    }

    /** Pide a la API la página de pago de Stripe de una reserva pendiente. */
    fun startCheckout(id: Int) {
        _checkoutState.value = Resource.Loading
        viewModelScope.launch {
            _checkoutState.value = reservationRepository.checkout(id)
        }
    }

    fun clearCheckoutState() {
        _checkoutState.value = null
    }

    /** Carga el detalle de una reserva existente (modo edición). */
    fun loadReservationDetail(id: Int) {
        _reservationDetail.value = Resource.Loading
        viewModelScope.launch {
            _reservationDetail.value = reservationRepository.getReservation(id)
        }
    }

    /**
     * Guarda la reserva. Si [id] es null -> crea; si no -> actualiza.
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
