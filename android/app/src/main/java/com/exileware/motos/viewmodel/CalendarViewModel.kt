package com.exileware.motos.viewmodel

import androidx.lifecycle.ViewModel
import androidx.lifecycle.viewModelScope
import com.exileware.motos.data.model.CalendarData
import com.exileware.motos.data.repository.ReservationRepository
import com.exileware.motos.util.Resource
import kotlinx.coroutines.flow.MutableStateFlow
import kotlinx.coroutines.flow.StateFlow
import kotlinx.coroutines.flow.asStateFlow
import kotlinx.coroutines.launch

/** Estado del calendario de ocupación. */
class CalendarViewModel(private val repository: ReservationRepository) : ViewModel() {

    private val _calendar = MutableStateFlow<Resource<CalendarData>>(Resource.Loading)
    val calendar: StateFlow<Resource<CalendarData>> = _calendar.asStateFlow()

    fun load() {
        _calendar.value = Resource.Loading
        viewModelScope.launch {
            _calendar.value = repository.getCalendar()
        }
    }
}
