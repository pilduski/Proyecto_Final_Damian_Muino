package com.exileware.motos.ui.reservations

import android.view.LayoutInflater
import android.view.View
import android.view.ViewGroup
import androidx.core.content.ContextCompat
import androidx.recyclerview.widget.DiffUtil
import androidx.recyclerview.widget.ListAdapter
import androidx.recyclerview.widget.RecyclerView
import com.exileware.motos.R
import com.exileware.motos.data.model.Reservation
import com.exileware.motos.databinding.ItemReservationBinding
import java.time.LocalDate
import java.time.format.DateTimeFormatter
import java.util.Locale

class ReservationAdapter(
    private val onEdit: (Reservation) -> Unit,
    private val onDelete: (Reservation) -> Unit,
    private val onPay: (Reservation) -> Unit
) : ListAdapter<Reservation, ReservationAdapter.ReservationViewHolder>(DIFF) {

    override fun onCreateViewHolder(parent: ViewGroup, viewType: Int): ReservationViewHolder {
        val binding = ItemReservationBinding.inflate(
            LayoutInflater.from(parent.context), parent, false
        )
        return ReservationViewHolder(binding)
    }

    override fun onBindViewHolder(holder: ReservationViewHolder, position: Int) {
        holder.bind(getItem(position))
    }

    inner class ReservationViewHolder(
        private val binding: ItemReservationBinding
    ) : RecyclerView.ViewHolder(binding.root) {

        fun bind(reservation: Reservation) {
            val ctx = binding.root.context

            // Fecha y hora: "Sáb 19/12 · 10:00".
            binding.tvDateTime.text =
                "${formatDate(reservation.reservationDate)} · ${reservation.reservationTime}"

            // Moto (puede venir null si la API no la incluyera).
            val motorbike = reservation.motorbike
            binding.tvMotorbike.text = when {
                motorbike == null -> "—"
                motorbike.model.isNullOrBlank() -> motorbike.name
                else -> "${motorbike.name} · ${motorbike.model}"
            }

            // Tipo de pago + importe (señal o total) y estado con su color.
            val tipo = ctx.getString(
                if (reservation.paymentType == "deposit") R.string.payment_type_deposit
                else R.string.payment_type_full
            )
            binding.tvPayment.text = "$tipo · ${reservation.paymentAmount.replace('.', ',')} €"

            val (statusText, statusColor) = when (reservation.paymentStatus) {
                "paid", "mock_paid" -> R.string.status_paid to R.color.success_green
                "pending" -> R.string.status_pending to R.color.warning_yellow
                else -> R.string.status_failed to R.color.error_red
            }
            binding.tvStatus.text = ctx.getString(statusText)
            binding.tvStatus.setTextColor(ContextCompat.getColor(ctx, statusColor))

            // "Pagar" solo si la reserva espera el pago con Stripe.
            binding.btnPay.visibility = if (reservation.isAwaitingPayment) View.VISIBLE else View.GONE
            binding.btnPay.setOnClickListener { onPay(reservation) }
            binding.btnEdit.setOnClickListener { onEdit(reservation) }
            binding.btnDelete.setOnClickListener { onDelete(reservation) }
        }

        private fun formatDate(isoDate: String): String = try {
            val date = LocalDate.parse(isoDate)
            date.format(DATE_FORMAT).replaceFirstChar { it.titlecase(SPANISH) }
        } catch (e: Exception) {
            isoDate
        }
    }

    companion object {
        private val SPANISH = Locale("es", "ES")
        private val DATE_FORMAT = DateTimeFormatter.ofPattern("EEE dd/MM", SPANISH)

        // DiffUtil compara items para animar solo lo que cambia.
        private val DIFF = object : DiffUtil.ItemCallback<Reservation>() {
            override fun areItemsTheSame(old: Reservation, new: Reservation) = old.id == new.id
            override fun areContentsTheSame(old: Reservation, new: Reservation) = old == new
        }
    }
}
