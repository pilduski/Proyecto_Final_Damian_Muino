package com.exileware.motos.ui.calendar

import android.view.LayoutInflater
import android.view.ViewGroup
import androidx.core.content.ContextCompat
import androidx.recyclerview.widget.DiffUtil
import androidx.recyclerview.widget.ListAdapter
import androidx.recyclerview.widget.RecyclerView
import com.exileware.motos.R
import com.exileware.motos.data.model.CalendarDay
import com.exileware.motos.databinding.ItemCalendarDayBinding
import com.exileware.motos.databinding.ItemCalendarSlotBinding
import java.time.LocalDate
import java.time.format.DateTimeFormatter
import java.util.Locale

class CalendarAdapter(
    private val onSlot: (date: String, time: String) -> Unit
) : ListAdapter<CalendarDay, CalendarAdapter.DayViewHolder>(DIFF) {

    var maxPerSlot = 5

    override fun onCreateViewHolder(parent: ViewGroup, viewType: Int) =
        DayViewHolder(ItemCalendarDayBinding.inflate(LayoutInflater.from(parent.context), parent, false))

    override fun onBindViewHolder(holder: DayViewHolder, position: Int) = holder.bind(getItem(position))

    inner class DayViewHolder(private val binding: ItemCalendarDayBinding) : RecyclerView.ViewHolder(binding.root) {

        fun bind(day: CalendarDay) {
            val ctx = binding.root.context
            binding.tvDay.text = try {
                LocalDate.parse(day.date).format(DAY_FORMAT).replaceFirstChar { it.titlecase(SPANISH) }
            } catch (e: Exception) {
                day.date
            }

            binding.slots.removeAllViews()
            day.slots.forEach { slot ->
                val row = ItemCalendarSlotBinding.inflate(LayoutInflater.from(ctx), binding.slots, true)
                row.tvTime.text = slot.time
                row.bar.max = maxPerSlot
                row.bar.progress = slot.taken

                val (text, color) = when {
                    slot.isPast -> ctx.getString(R.string.calendar_closed) to R.color.text_muted
                    slot.isFull -> ctx.getString(R.string.calendar_full) to R.color.error_red
                    else -> ctx.resources.getQuantityString(R.plurals.calendar_free, slot.free, slot.free) to R.color.orange
                }
                val barColor = when {
                    slot.isFull -> R.color.error_red
                    slot.free <= 2 -> R.color.warning_yellow
                    else -> R.color.success_green
                }
                row.tvState.text = text
                row.tvState.setTextColor(ContextCompat.getColor(ctx, color))
                row.bar.progressTintList = ContextCompat.getColorStateList(ctx, barColor)

                val bookable = !slot.isPast && !slot.isFull
                row.root.isClickable = bookable
                row.root.isFocusable = bookable
                if (bookable) row.root.setOnClickListener { onSlot(day.date, slot.time) }
            }
        }
    }

    companion object {
        private val SPANISH = Locale("es", "ES")
        private val DAY_FORMAT = DateTimeFormatter.ofPattern("EEEE d 'de' MMMM", SPANISH)

        private val DIFF = object : DiffUtil.ItemCallback<CalendarDay>() {
            override fun areItemsTheSame(old: CalendarDay, new: CalendarDay) = old.date == new.date
            override fun areContentsTheSame(old: CalendarDay, new: CalendarDay) = old == new
        }
    }
}
