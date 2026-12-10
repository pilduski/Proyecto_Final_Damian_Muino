package com.exileware.motos.viewmodel

import androidx.lifecycle.ViewModel
import androidx.lifecycle.viewModelScope
import com.exileware.motos.data.model.Motorbike
import com.exileware.motos.data.repository.MotorbikeRepository
import com.exileware.motos.util.Resource
import kotlinx.coroutines.flow.MutableStateFlow
import kotlinx.coroutines.flow.StateFlow
import kotlinx.coroutines.flow.asStateFlow
import kotlinx.coroutines.launch

/**
 * Capa VIEWMODEL (MVVM): estado de la lista de motos.
 */
class MotorbikeViewModel(private val repository: MotorbikeRepository) : ViewModel() {

    private val _motorbikes = MutableStateFlow<Resource<List<Motorbike>>>(Resource.Loading)
    val motorbikes: StateFlow<Resource<List<Motorbike>>> = _motorbikes.asStateFlow()

    /** Carga las motos. @param onlyOperational filtra las averiadas en el servidor. */
    fun loadMotorbikes(onlyOperational: Boolean = false) {
        _motorbikes.value = Resource.Loading
        viewModelScope.launch {
            _motorbikes.value = repository.getMotorbikes(onlyOperational)
        }
    }
}
