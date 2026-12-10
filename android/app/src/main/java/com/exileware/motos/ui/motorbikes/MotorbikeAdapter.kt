package com.exileware.motos.ui.motorbikes

import android.util.Log
import android.view.LayoutInflater
import android.view.View
import android.view.ViewGroup
import androidx.core.content.ContextCompat
import androidx.recyclerview.widget.DiffUtil
import androidx.recyclerview.widget.ListAdapter
import androidx.recyclerview.widget.RecyclerView
import coil.load
import com.exileware.motos.R
import com.exileware.motos.data.model.Motorbike
import com.exileware.motos.databinding.ItemMotorbikeBinding

class MotorbikeAdapter : ListAdapter<Motorbike, MotorbikeAdapter.MotorbikeViewHolder>(DIFF) {

    override fun onCreateViewHolder(parent: ViewGroup, viewType: Int): MotorbikeViewHolder {
        val binding = ItemMotorbikeBinding.inflate(
            LayoutInflater.from(parent.context), parent, false
        )
        return MotorbikeViewHolder(binding)
    }

    override fun onBindViewHolder(holder: MotorbikeViewHolder, position: Int) {
        holder.bind(getItem(position))
    }

    class MotorbikeViewHolder(
        private val binding: ItemMotorbikeBinding
    ) : RecyclerView.ViewHolder(binding.root) {

        fun bind(motorbike: Motorbike) {
            val ctx = binding.root.context
            binding.tvName.text = motorbike.name
            binding.tvModel.text = motorbike.model ?: "—"

            // Foto de la moto (si falla, se queda el fondo oscuro).
            binding.ivPhoto.load(motorbike.photoUrl) {
                crossfade(true)
                placeholder(R.color.surface_dark)
                error(R.color.surface_dark)
                listener(onError = { _, result ->
                    Log.w("MotorbikeAdapter", "No se pudo cargar ${motorbike.photoUrl}", result.throwable)
                })
            }

            // Estado (operativa/averiada) con color.
            if (motorbike.isBroken) {
                binding.tvStatus.text = ctx.getString(R.string.motorbike_broken)
                binding.tvStatus.setTextColor(ContextCompat.getColor(ctx, R.color.error_red))
            } else {
                binding.tvStatus.text = ctx.getString(R.string.motorbike_operational)
                binding.tvStatus.setTextColor(ContextCompat.getColor(ctx, R.color.success_green))
            }

            // Observaciones del mecánico (solo si existen).
            if (!motorbike.observations.isNullOrBlank()) {
                binding.tvObservations.visibility = View.VISIBLE
                binding.tvObservations.text = motorbike.observations
            } else {
                binding.tvObservations.visibility = View.GONE
            }
        }
    }

    companion object {
        private val DIFF = object : DiffUtil.ItemCallback<Motorbike>() {
            override fun areItemsTheSame(old: Motorbike, new: Motorbike) = old.id == new.id
            override fun areContentsTheSame(old: Motorbike, new: Motorbike) = old == new
        }
    }
}
