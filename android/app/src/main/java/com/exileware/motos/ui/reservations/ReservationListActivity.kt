package com.exileware.motos.ui.reservations

import android.Manifest
import android.content.Intent
import android.content.pm.PackageManager
import android.os.Build
import android.os.Bundle
import android.view.Menu
import android.view.MenuItem
import android.view.View
import android.widget.Toast
import androidx.activity.result.contract.ActivityResultContracts
import androidx.activity.viewModels
import androidx.appcompat.app.AlertDialog
import androidx.appcompat.app.AppCompatActivity
import androidx.core.content.ContextCompat
import androidx.lifecycle.Lifecycle
import androidx.lifecycle.lifecycleScope
import androidx.lifecycle.repeatOnLifecycle
import androidx.recyclerview.widget.LinearLayoutManager
import com.exileware.motos.R
import com.exileware.motos.data.model.Reservation
import com.exileware.motos.databinding.ActivityReservationListBinding
import com.exileware.motos.data.api.Constants
import com.exileware.motos.ui.calendar.CalendarActivity
import com.exileware.motos.ui.motorbikes.MotorbikeListActivity
import com.exileware.motos.ui.login.LoginActivity
import com.exileware.motos.ui.reservationform.ReservationFormActivity
import com.exileware.motos.util.ApiErrorParser
import com.exileware.motos.util.Browser
import com.exileware.motos.util.Resource
import com.exileware.motos.util.ServiceLocator
import com.exileware.motos.viewmodel.ReservationViewModel
import com.exileware.motos.viewmodel.ViewModelFactory
import kotlinx.coroutines.launch
class ReservationListActivity : AppCompatActivity() {

    private lateinit var binding: ActivityReservationListBinding
    private val viewModel: ReservationViewModel by viewModels { ViewModelFactory() }

    private lateinit var adapter: ReservationAdapter

    // Permiso de notificaciones (Android 13 o superior); si lo niega, la app funciona igual.
    private val askNotifications = registerForActivityResult(ActivityResultContracts.RequestPermission()) { }

    override fun onCreate(savedInstanceState: Bundle?) {
        super.onCreate(savedInstanceState)
        binding = ActivityReservationListBinding.inflate(layoutInflater)
        setContentView(binding.root)

        supportActionBar?.title = getString(R.string.reservations_title)

        setupRecycler()
        setupListeners()
        observeReservations()
        observeDelete()
        observeCheckout()

        if (Build.VERSION.SDK_INT >= Build.VERSION_CODES.TIRAMISU &&
            ContextCompat.checkSelfPermission(this, Manifest.permission.POST_NOTIFICATIONS) != PackageManager.PERMISSION_GRANTED
        ) {
            askNotifications.launch(Manifest.permission.POST_NOTIFICATIONS)
        }

        viewModel.loadReservations()
    }

    override fun onResume() {
        super.onResume()
        // Al volver del formulario o del pago.
        viewModel.loadReservations()
    }

    private fun setupRecycler() {
        adapter = ReservationAdapter(
            onEdit = { reservation -> openForm(reservation.id) },
            onDelete = { reservation -> confirmDelete(reservation) },
            onPay = { reservation -> viewModel.startCheckout(reservation.id) }
        )
        binding.recyclerReservations.layoutManager = LinearLayoutManager(this)
        binding.recyclerReservations.adapter = adapter
    }

    private fun setupListeners() {
        binding.fabNew.setOnClickListener { openForm(null) }
        binding.swipeRefresh.setOnRefreshListener { viewModel.loadReservations() }
    }

    /** Formulario: null para crear, id para editar. */
    private fun openForm(reservationId: Int?) {
        val intent = Intent(this, ReservationFormActivity::class.java)
        if (reservationId != null) {
            intent.putExtra(ReservationFormActivity.EXTRA_RESERVATION_ID, reservationId)
        }
        startActivity(intent)
    }

    private fun confirmDelete(reservation: Reservation) {
        AlertDialog.Builder(this)
            .setTitle(R.string.delete_dialog_title)
            .setMessage(
                if (reservation.paymentStatus == "paid") R.string.delete_dialog_message_refund
                else R.string.delete_dialog_message
            )
            .setNegativeButton(R.string.action_back, null)
            .setPositiveButton(R.string.action_confirm) { _, _ ->
                viewModel.deleteReservation(reservation.id)
            }
            .show()
    }


    private fun observeReservations() {
        lifecycleScope.launch {
            repeatOnLifecycle(Lifecycle.State.STARTED) {
                viewModel.reservations.collect { state ->
                    when (state) {
                        is Resource.Loading -> {
                            // Al refrescar deslizando no se enseña la rueda central.
                            if (!binding.swipeRefresh.isRefreshing) {
                                binding.progressBar.visibility = View.VISIBLE
                            }
                        }
                        is Resource.Success -> {
                            binding.progressBar.visibility = View.GONE
                            binding.swipeRefresh.isRefreshing = false
                            adapter.submitList(state.data)
                            binding.tvEmpty.visibility =
                                if (state.data.isEmpty()) View.VISIBLE else View.GONE
                        }
                        is Resource.Error -> {
                            binding.progressBar.visibility = View.GONE
                            binding.swipeRefresh.isRefreshing = false
                            toast(state.message)
                        }
                    }
                }
            }
        }
    }

    private fun observeDelete() {
        lifecycleScope.launch {
            repeatOnLifecycle(Lifecycle.State.STARTED) {
                viewModel.deleteState.collect { state ->
                    when (state) {
                        is Resource.Success -> {
                            toast(getString(R.string.reservation_deleted))
                            viewModel.clearDeleteState()
                            viewModel.loadReservations()
                        }
                        is Resource.Error -> {
                            val msg = ApiErrorParser.flattenFieldErrors(state.fieldErrors)
                                ?: state.message
                            toast(msg)
                            viewModel.clearDeleteState()
                        }
                        else -> Unit // Loading o null
                    }
                }
            }
        }
    }

    /** Abre el pago de Stripe en el navegador. */
    private fun observeCheckout() {
        lifecycleScope.launch {
            repeatOnLifecycle(Lifecycle.State.STARTED) {
                viewModel.checkoutState.collect { state ->
                    when (state) {
                        is Resource.Loading -> binding.progressBar.visibility = View.VISIBLE
                        is Resource.Success -> {
                            binding.progressBar.visibility = View.GONE
                            viewModel.clearCheckoutState()
                            Browser.open(this@ReservationListActivity, state.data.checkoutUrl)
                        }
                        is Resource.Error -> {
                            binding.progressBar.visibility = View.GONE
                            toast(state.message)
                            viewModel.clearCheckoutState()
                        }
                        null -> Unit
                    }
                }
            }
        }
    }


    override fun onCreateOptionsMenu(menu: Menu?): Boolean {
        menuInflater.inflate(R.menu.menu_reservation_list, menu)
        return true
    }

    override fun onOptionsItemSelected(item: MenuItem): Boolean {
        return when (item.itemId) {
            R.id.action_calendar -> {
                startActivity(Intent(this, CalendarActivity::class.java))
                true
            }
            R.id.action_motorbikes -> {
                startActivity(Intent(this, MotorbikeListActivity::class.java))
                true
            }
            R.id.action_privacy -> {
                Browser.open(this, Constants.PRIVACY_URL)
                true
            }
            R.id.action_logout -> {
                doLogout()
                true
            }
            else -> super.onOptionsItemSelected(item)
        }
    }

    /** Cierra la sesión y vuelve al login. */
    private fun doLogout() {
        lifecycleScope.launch {
            // El token se borra aunque falle la llamada.
            ServiceLocator.authRepository.logout()
            val intent = Intent(this@ReservationListActivity, LoginActivity::class.java)
            intent.flags = Intent.FLAG_ACTIVITY_NEW_TASK or Intent.FLAG_ACTIVITY_CLEAR_TASK
            startActivity(intent)
            finish()
        }
    }

    private fun toast(message: String) =
        Toast.makeText(this, message, Toast.LENGTH_LONG).show()
}
