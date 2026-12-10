package com.exileware.motos.ui.register

import android.content.Intent
import android.os.Bundle
import android.view.View
import android.widget.Toast
import androidx.activity.viewModels
import androidx.appcompat.app.AppCompatActivity
import androidx.lifecycle.Lifecycle
import androidx.lifecycle.lifecycleScope
import androidx.lifecycle.repeatOnLifecycle
import com.exileware.motos.R
import com.exileware.motos.data.api.Constants
import com.exileware.motos.databinding.ActivityRegisterBinding
import com.exileware.motos.ui.reservations.ReservationListActivity
import com.exileware.motos.util.ApiErrorParser
import com.exileware.motos.util.Browser
import com.exileware.motos.util.Resource
import com.exileware.motos.viewmodel.AuthViewModel
import com.exileware.motos.viewmodel.ViewModelFactory
import kotlinx.coroutines.launch
class RegisterActivity : AppCompatActivity() {

    private lateinit var binding: ActivityRegisterBinding
    private val viewModel: AuthViewModel by viewModels { ViewModelFactory() }

    override fun onCreate(savedInstanceState: Bundle?) {
        super.onCreate(savedInstanceState)
        binding = ActivityRegisterBinding.inflate(layoutInflater)
        setContentView(binding.root)

        binding.btnRegister.setOnClickListener { attemptRegister() }
        binding.btnGoLogin.setOnClickListener { finish() } // volver al login
        binding.tvPrivacyLink.setOnClickListener { Browser.open(this, Constants.PRIVACY_URL) }

        observeState()
    }

    private fun attemptRegister() {
        val name = binding.etName.text?.toString()?.trim().orEmpty()
        val email = binding.etEmail.text?.toString()?.trim().orEmpty()
        val phone = binding.etPhone.text?.toString()?.trim().orEmpty().ifBlank { null }
        val password = binding.etPassword.text?.toString().orEmpty()
        val confirmation = binding.etPasswordConfirmation.text?.toString().orEmpty()

        // Validaciones básicas en cliente (la API valida también).
        if (name.isEmpty() || email.isEmpty() || password.isEmpty() || confirmation.isEmpty()) {
            toast(getString(R.string.error_empty_fields))
            return
        }
        if (password != confirmation) {
            toast(getString(R.string.error_passwords_dont_match))
            return
        }
        // Sin aceptar la política de privacidad no se crea la cuenta (la API también lo exige).
        if (!binding.cbPrivacy.isChecked) {
            toast(getString(R.string.error_privacy_required))
            return
        }

        viewModel.register(name, email, phone, password, confirmation, privacy = true)
    }

    private fun observeState() {
        lifecycleScope.launch {
            repeatOnLifecycle(Lifecycle.State.STARTED) {
                viewModel.authState.collect { state ->
                    when (state) {
                        is Resource.Loading -> setLoading(true)
                        is Resource.Success -> {
                            setLoading(false)
                            goToReservations()
                        }
                        is Resource.Error -> {
                            setLoading(false)
                            val msg = ApiErrorParser.flattenFieldErrors(state.fieldErrors)
                                ?: state.message
                            toast(msg)
                            viewModel.clearState()
                        }
                        null -> Unit
                    }
                }
            }
        }
    }

    private fun setLoading(loading: Boolean) {
        binding.progressBar.visibility = if (loading) View.VISIBLE else View.GONE
        binding.btnRegister.isEnabled = !loading
    }

    private fun goToReservations() {
        val intent = Intent(this, ReservationListActivity::class.java)
        // Limpiamos la pila para que "atrás" no vuelva a login/registro.
        intent.flags = Intent.FLAG_ACTIVITY_NEW_TASK or Intent.FLAG_ACTIVITY_CLEAR_TASK
        startActivity(intent)
        finish()
    }

    private fun toast(message: String) =
        Toast.makeText(this, message, Toast.LENGTH_LONG).show()
}
