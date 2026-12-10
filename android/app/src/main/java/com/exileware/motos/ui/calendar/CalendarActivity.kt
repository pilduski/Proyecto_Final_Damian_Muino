package com.exileware.motos.ui.calendar

import android.content.Intent
import android.os.Bundle
import android.view.View
import android.widget.Toast
import androidx.activity.viewModels
import androidx.appcompat.app.AppCompatActivity
import androidx.lifecycle.Lifecycle
import androidx.lifecycle.lifecycleScope
import androidx.lifecycle.repeatOnLifecycle
import androidx.recyclerview.widget.LinearLayoutManager
import com.exileware.motos.R
import com.exileware.motos.databinding.ActivityCalendarBinding
import com.exileware.motos.ui.reservationform.ReservationFormActivity
import com.exileware.motos.util.Resource
import com.exileware.motos.viewmodel.CalendarViewModel
import com.exileware.motos.viewmodel.ViewModelFactory
import kotlinx.coroutines.launch

/** Ocupación de los próximos fines de semana; un turno libre abre el formulario. */
class CalendarActivity : AppCompatActivity() {

    private lateinit var binding: ActivityCalendarBinding
    private val viewModel: CalendarViewModel by viewModels { ViewModelFactory() }
    private val adapter = CalendarAdapter { date, time ->
        startActivity(Intent(this, ReservationFormActivity::class.java)
            .putExtra(ReservationFormActivity.EXTRA_DATE, date)
            .putExtra(ReservationFormActivity.EXTRA_TIME, time))
    }

    override fun onCreate(savedInstanceState: Bundle?) {
        super.onCreate(savedInstanceState)
        binding = ActivityCalendarBinding.inflate(layoutInflater)
        setContentView(binding.root)

        supportActionBar?.apply {
            title = getString(R.string.calendar_title)
            setDisplayHomeAsUpEnabled(true)
        }

        binding.recyclerDays.layoutManager = LinearLayoutManager(this)
        binding.recyclerDays.adapter = adapter
        binding.swipeRefresh.setOnRefreshListener { viewModel.load() }

        lifecycleScope.launch {
            repeatOnLifecycle(Lifecycle.State.STARTED) {
                viewModel.calendar.collect { state ->
                    when (state) {
                        is Resource.Loading -> if (!binding.swipeRefresh.isRefreshing) binding.progressBar.visibility = View.VISIBLE
                        is Resource.Success -> {
                            binding.progressBar.visibility = View.GONE
                            binding.swipeRefresh.isRefreshing = false
                            adapter.maxPerSlot = state.data.maxPerSlot
                            adapter.submitList(state.data.days)
                            binding.tvEmpty.visibility = if (state.data.days.isEmpty()) View.VISIBLE else View.GONE
                        }
                        is Resource.Error -> {
                            binding.progressBar.visibility = View.GONE
                            binding.swipeRefresh.isRefreshing = false
                            Toast.makeText(this@CalendarActivity, state.message, Toast.LENGTH_LONG).show()
                        }
                    }
                }
            }
        }
    }

    override fun onResume() {
        super.onResume()
        viewModel.load()
    }

    override fun onSupportNavigateUp(): Boolean {
        finish()
        return true
    }
}
