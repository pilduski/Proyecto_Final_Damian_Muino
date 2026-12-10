package com.exileware.motos.ui.reservationform

import android.app.DatePickerDialog
import android.content.DialogInterface
import android.os.Bundle
import android.view.View
import android.widget.ArrayAdapter
import android.widget.Toast
import androidx.activity.viewModels
import androidx.appcompat.app.AppCompatActivity
import androidx.core.content.ContextCompat
import androidx.lifecycle.Lifecycle
import androidx.lifecycle.lifecycleScope
import androidx.lifecycle.repeatOnLifecycle
import com.exileware.motos.R
import com.exileware.motos.data.model.Motorbike
import com.exileware.motos.data.model.Reservation
import com.exileware.motos.data.model.ReservationRequest
import com.exileware.motos.databinding.ActivityReservationFormBinding
import com.exileware.motos.util.ApiErrorParser
import com.exileware.motos.util.Browser
import com.exileware.motos.util.Resource
import com.exileware.motos.viewmodel.ReservationViewModel
import com.exileware.motos.viewmodel.ViewModelFactory
import kotlinx.coroutines.launch
import java.util.Calendar
import java.util.Locale

class ReservationFormActivity : AppCompatActivity() {

    companion object {
        const val EXTRA_RESERVATION_ID = "extra_reservation_id"
        // Horas válidas según las reglas de la pista.
        private val TIME_OPTIONS = listOf("10:00", "11:00", "12:00", "13:00")
    }

    private lateinit var binding: ActivityReservationFormBinding
    private val viewModel: ReservationViewModel by viewModels { ViewModelFactory() }

    // -1 = creación; cualquier otro id = edición.
    private var reservationId: Int = -1

    // Motos cargadas (para el spinner y para resolver el id seleccionado).
    private var motorbikes: List<Motorbike> = emptyList()

    // Fecha seleccionada en formato "YYYY-MM-DD".
    private var selectedDate: String? = null

    override fun onCreate(savedInstanceState: Bundle?) {
        super.onCreate(savedInstanceState)
        binding = ActivityReservationFormBinding.inflate(layoutInflater)
        setContentView(binding.root)

        reservationId = intent.getIntExtra(EXTRA_RESERVATION_ID, -1)
        val isEdit = reservationId != -1

        supportActionBar?.apply {
            title = getString(if (isEdit) R.string.form_title_edit else R.string.form_title_new)
            setDisplayHomeAsUpEnabled(true)
        }

        setupTimeSpinner()
        setupDatePicker()
        setupListeners()

        observeMotorbikes()
        observeSave()
        if (isEdit) observeDetail()

        // Carga de datos: primero las motos del spinner.
        viewModel.loadOperationalMotorbikes()
    }

    override fun onSupportNavigateUp(): Boolean {
        finish()
        return true
    }

    // CONFIGURACIÓN DE CAMPOS

    private fun setupTimeSpinner() {
        val adapter = ArrayAdapter(
            this, R.layout.spinner_item, TIME_OPTIONS
        ).also { it.setDropDownViewResource(R.layout.spinner_dropdown_item) }
        binding.spinnerTime.adapter = adapter
    }

    /** EditText de fecha que abre un DatePickerDialog limitado a hoy..+30 días. */
    private fun setupDatePicker() {
        binding.etDate.setOnClickListener {
            val cal = Calendar.getInstance()
            val dialog = DatePickerDialog(
                this,
                { _, year, month, day ->
                    // Guardamos en "YYYY-MM-DD" (mes +1 porque DatePicker es 0-based).
                    selectedDate = String.format(Locale.US, "%04d-%02d-%02d", year, month + 1, day)
                    binding.etDate.setText(selectedDate)
                },
                cal.get(Calendar.YEAR),
                cal.get(Calendar.MONTH),
                cal.get(Calendar.DAY_OF_MONTH)
            )
            // No fechas pasadas.
            dialog.datePicker.minDate = System.currentTimeMillis()
            // Máximo 30 días de antelación.
            val max = Calendar.getInstance().apply { add(Calendar.DAY_OF_YEAR, 30) }
            dialog.datePicker.maxDate = max.timeInMillis
            dialog.show()
            // El diálogo del sistema no toma el color de acento del tema: botones en naranja.
            val orange = ContextCompat.getColor(this, R.color.orange)
            dialog.getButton(DialogInterface.BUTTON_POSITIVE).setTextColor(orange)
            dialog.getButton(DialogInterface.BUTTON_NEGATIVE).setTextColor(orange)
        }
    }

    private fun setupListeners() {
        binding.btnSave.setOnClickListener { attemptSave() }
    }

    // OBSERVADORES

    private fun observeMotorbikes() {
        lifecycleScope.launch {
            repeatOnLifecycle(Lifecycle.State.STARTED) {
                viewModel.motorbikes.collect { state ->
                    when (state) {
                        is Resource.Loading -> setLoading(true)
                        is Resource.Success -> {
                            setLoading(false)
                            motorbikes = state.data
                            fillMotorbikeSpinner(state.data)
                            // Si estamos editando, ahora que hay motos, cargamos el detalle.
                            if (reservationId != -1) {
                                viewModel.loadReservationDetail(reservationId)
                            }
                        }
                        is Resource.Error -> {
                            setLoading(false)
                            toast(state.message)
                        }
                    }
                }
            }
        }
    }

    private fun fillMotorbikeSpinner(list: List<Motorbike>) {
        val adapter = ArrayAdapter(
            this, R.layout.spinner_item, list
        ).also { it.setDropDownViewResource(R.layout.spinner_dropdown_item) }
        binding.spinnerMotorbike.adapter = adapter
    }

    /** Solo en modo edición: precarga los datos de la reserva en el formulario. */
    private fun observeDetail() {
        lifecycleScope.launch {
            repeatOnLifecycle(Lifecycle.State.STARTED) {
                viewModel.reservationDetail.collect { state ->
                    when (state) {
                        is Resource.Loading -> setLoading(true)
                        is Resource.Success -> {
                            setLoading(false)
                            prefill(state.data)
                        }
                        is Resource.Error -> {
                            setLoading(false)
                            toast(state.message)
                        }
                        null -> Unit
                    }
                }
            }
        }
    }

    private fun prefill(reservation: Reservation) {
        // Fecha.
        selectedDate = reservation.reservationDate
        binding.etDate.setText(reservation.reservationDate)

        // Hora.
        val timeIndex = TIME_OPTIONS.indexOf(reservation.reservationTime)
        if (timeIndex >= 0) binding.spinnerTime.setSelection(timeIndex)

        // Moto.
        val motorbikeIndex = motorbikes.indexOfFirst { it.id == reservation.motorbike?.id }
        if (motorbikeIndex >= 0) binding.spinnerMotorbike.setSelection(motorbikeIndex)

        // Comentarios.
        binding.etComments.setText(reservation.comments.orEmpty())

        // Tipo de pago.
        if (reservation.paymentType == "full") {
            binding.rbFull.isChecked = true
        } else {
            binding.rbDeposit.isChecked = true
        }
    }

    private fun observeSave() {
        lifecycleScope.launch {
            repeatOnLifecycle(Lifecycle.State.STARTED) {
                viewModel.saveState.collect { state ->
                    when (state) {
                        is Resource.Loading -> setLoading(true)
                        is Resource.Success -> {
                            setLoading(false)
                            viewModel.clearSaveState()
                            val checkoutUrl = state.data.checkoutUrl
                            if (checkoutUrl != null) {
                                // Pago con Stripe: la moto queda guardada mientras paga en el navegador.
                                toast(getString(R.string.reservation_created_pay))
                                Browser.open(this@ReservationFormActivity, checkoutUrl)
                            } else {
                                val msg = if (reservationId == -1)
                                    R.string.reservation_created else R.string.reservation_updated
                                toast(getString(msg))
                            }
                            finish() // volvemos a la lista (se refresca en onResume)
                        }
                        is Resource.Error -> {
                            setLoading(false)
                            // Mensajes claros: turno completo, moto averiada, etc.
                            val msg = ApiErrorParser.flattenFieldErrors(state.fieldErrors)
                                ?: state.message
                            toast(msg)
                            viewModel.clearSaveState()
                        }
                        null -> Unit
                    }
                }
            }
        }
    }

    // GUARDADO

    private fun attemptSave() {
        val date = selectedDate
        if (date.isNullOrBlank()) {
            toast(getString(R.string.error_no_date))
            return
        }

        val time = binding.spinnerTime.selectedItem as? String
        if (time == null) {
            toast(getString(R.string.hint_select_time))
            return
        }

        val motorbike = binding.spinnerMotorbike.selectedItem as? Motorbike
        if (motorbike == null) {
            toast(getString(R.string.error_no_motorbike_selected))
            return
        }

        val paymentType = if (binding.rbFull.isChecked) "full" else "deposit"
        val comments = binding.etComments.text?.toString()?.trim().orEmpty().ifBlank { null }

        val request = ReservationRequest(
            reservationDate = date,
            reservationTime = time,
            motorbikeId = motorbike.id,
            paymentType = paymentType,
            comments = comments
        )

        // id null si es creación; el id real si es edición.
        viewModel.saveReservation(
            id = if (reservationId == -1) null else reservationId,
            request = request
        )
    }

    private fun setLoading(loading: Boolean) {
        binding.progressBar.visibility = if (loading) View.VISIBLE else View.GONE
        binding.btnSave.isEnabled = !loading
    }

    private fun toast(message: String) =
        Toast.makeText(this, message, Toast.LENGTH_LONG).show()
}
