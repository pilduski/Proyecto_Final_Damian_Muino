package com.exileware.motos.ui.motorbikes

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
import com.exileware.motos.databinding.ActivityMotorbikeListBinding
import com.exileware.motos.util.Resource
import com.exileware.motos.viewmodel.MotorbikeViewModel
import com.exileware.motos.viewmodel.ViewModelFactory
import kotlinx.coroutines.launch

class MotorbikeListActivity : AppCompatActivity() {

    private lateinit var binding: ActivityMotorbikeListBinding
    private val viewModel: MotorbikeViewModel by viewModels { ViewModelFactory() }
    private val adapter = MotorbikeAdapter()

    override fun onCreate(savedInstanceState: Bundle?) {
        super.onCreate(savedInstanceState)
        binding = ActivityMotorbikeListBinding.inflate(layoutInflater)
        setContentView(binding.root)

        supportActionBar?.apply {
            title = getString(R.string.motorbikes_title)
            setDisplayHomeAsUpEnabled(true)
        }

        binding.recyclerMotorbikes.layoutManager = LinearLayoutManager(this)
        binding.recyclerMotorbikes.adapter = adapter
        binding.swipeRefresh.setOnRefreshListener { viewModel.loadMotorbikes() }

        observeMotorbikes()
        viewModel.loadMotorbikes() // todas las motos, también las averiadas
    }

    override fun onSupportNavigateUp(): Boolean {
        finish()
        return true
    }

    private fun observeMotorbikes() {
        lifecycleScope.launch {
            repeatOnLifecycle(Lifecycle.State.STARTED) {
                viewModel.motorbikes.collect { state ->
                    when (state) {
                        is Resource.Loading -> {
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
                            Toast.makeText(this@MotorbikeListActivity, state.message, Toast.LENGTH_LONG).show()
                        }
                    }
                }
            }
        }
    }
}
