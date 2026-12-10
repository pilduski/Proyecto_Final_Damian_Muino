package com.exileware.motos.ui.login

import android.content.Intent
import android.os.Bundle
import android.view.View
import android.widget.Toast
import androidx.activity.viewModels
import androidx.appcompat.app.AppCompatActivity
import androidx.lifecycle.Lifecycle
import androidx.lifecycle.lifecycleScope
import androidx.lifecycle.repeatOnLifecycle
import com.exileware.motos.databinding.ActivityLoginBinding
import com.exileware.motos.ui.register.RegisterActivity
import com.exileware.motos.ui.reservations.ReservationListActivity
import com.exileware.motos.util.ApiErrorParser
import com.exileware.motos.util.Resource
import com.exileware.motos.viewmodel.AuthViewModel
import com.exileware.motos.viewmodel.ViewModelFactory
import kotlinx.coroutines.launch
class LoginActivity : AppCompatActivity() {

    private lateinit var binding: ActivityLoginBinding

    // El ViewModel se crea con nuestra Factory (que inyecta el repositorio).
    private val viewModel: AuthViewModel by viewModels { ViewModelFactory() }

    override fun onCreate(savedInstanceState: Bundle?) {
        super.onCreate(savedInstanceState)
        binding = ActivityLoginBinding.inflate(layoutInflater)
        setContentView(binding.root)

        binding.btnLogin.setOnClickListener { attemptLogin() }
        binding.btnGoRegister.setOnClickListener {
            startActivity(Intent(this, RegisterActivity::class.java))
        }

        observeState()
    }

    /** Valida y lanza el login a través del ViewModel. */
    private fun attemptLogin() {
        val email = binding.etEmail.text?.toString()?.trim().orEmpty()
        val password = binding.etPassword.text?.toString().orEmpty()

        if (email.isEmpty() || password.isEmpty()) {
            toast(getString(com.exileware.motos.R.string.error_empty_fields))
            return
        }
        viewModel.login(email, password)
    }

    /** Observa el StateFlow del ViewModel respetando el ciclo de vida. */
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
                            // Mensaje claro: validación (errors) o mensaje general.
                            val msg = ApiErrorParser.flattenFieldErrors(state.fieldErrors)
                                ?: state.message
                            toast(msg)
                            viewModel.clearState()
                        }
                        null -> Unit // estado inicial
                    }
                }
            }
        }
    }

    private fun setLoading(loading: Boolean) {
        binding.progressBar.visibility = if (loading) View.VISIBLE else View.GONE
        binding.btnLogin.isEnabled = !loading
    }

    private fun goToReservations() {
        startActivity(Intent(this, ReservationListActivity::class.java))
        finish() // no volver al login con "atrás"
    }

    private fun toast(message: String) =
        Toast.makeText(this, message, Toast.LENGTH_LONG).show()
}
