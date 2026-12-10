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

/** Estado del login y del registro. */
class AuthViewModel(private val repository: AuthRepository) : ViewModel() {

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
     * Limpia el estado para que el mensaje no salga otra vez.
     */
    fun clearState() {
        _authState.value = null
    }
}
