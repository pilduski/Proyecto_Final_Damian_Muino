package com.exileware.motos.viewmodel

import androidx.lifecycle.ViewModel
import androidx.lifecycle.viewModelScope
import com.exileware.motos.data.model.AuthData
import com.exileware.motos.data.repository.AuthRepository
import com.exileware.motos.util.Resource
import kotlinx.coroutines.flow.MutableStateFlow
import kotlinx.coroutines.flow.StateFlow
import kotlinx.coroutines.flow.asStateFlow
import kotlinx.coroutines.launch

/**
 * Capa VIEWMODEL (MVVM): expone el estado de login/registro a la UI.
 *
 * - No conoce nada de Android (Activities/Views): solo expone StateFlow.
 * - Lanza las operaciones en viewModelScope (corrutinas atadas al ciclo de vida).
 * - La UI observa [authState] y reacciona (Loading/Success/Error).
 */
class AuthViewModel(private val repository: AuthRepository) : ViewModel() {

    // Estado mutable interno (privado) y su versión solo-lectura para la UI.
    private val _authState = MutableStateFlow<Resource<AuthData>?>(null)
    val authState: StateFlow<Resource<AuthData>?> = _authState.asStateFlow()

    fun login(email: String, password: String) {
        _authState.value = Resource.Loading
        viewModelScope.launch {
            _authState.value = repository.login(email, password)
        }
    }

    fun register(
        name: String,
        email: String,
        phone: String?,
        password: String,
        passwordConfirmation: String,
        privacy: Boolean
    ) {
        _authState.value = Resource.Loading
        viewModelScope.launch {
            _authState.value = repository.register(name, email, phone, password, passwordConfirmation, privacy)
        }
    }

    /**
     * Resetea el estado tras consumir un Success/Error, para que al volver a
     * la pantalla no se vuelva a disparar el mismo evento.
     */
    fun clearState() {
        _authState.value = null
    }
}
