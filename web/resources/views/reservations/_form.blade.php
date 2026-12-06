{{--
    Formulario compartido de reserva (crear / editar).
    Variables esperadas:
      $action, $method ('POST'|'PUT'), $reservation (Reservation|null),
      $motorbikes, $slotTimes, $price, $depositPercent, $maxAdvanceDays
--}}
@php
    $r = $reservation ?? null;
    $selDate = old('reservation_date', $r?->reservation_date?->format('Y-m-d'));
    $selTime = old('reservation_time', $r?->reservation_time);
    $selMotorbike = old('motorbike_id', $r?->motorbike_id);
    $selType = old('payment_type', $r?->payment_type ?? 'deposit');
    $minDate = \Illuminate\Support\Carbon::today()->toDateString();
    $maxDate = \Illuminate\Support\Carbon::today()->addDays($maxAdvanceDays)->toDateString();
@endphp

<form method="POST" action="{{ $action }}"
      data-availability-url="{{ route('reservas.disponibilidad') }}"
      data-price="{{ $price }}"
      data-deposit-percent="{{ $depositPercent }}"
      data-ignore="{{ $r?->id }}"
      id="reservation-form">
    @csrf
    @if (($method ?? 'POST') === 'PUT') @method('PUT') @endif

    <div class="grid grid-2">
        <div class="form-group @error('reservation_date') field-error @enderror">
            <label for="reservation_date">Fecha (sábado o domingo)</label>
            <input type="date" id="reservation_date" name="reservation_date"
                   value="{{ $selDate }}" min="{{ $minDate }}" max="{{ $maxDate }}" required>
            <div class="help">Máximo {{ $maxAdvanceDays }} días de antelación.</div>
            @error('reservation_date') <div class="error-text">{{ $message }}</div> @enderror
        </div>

        <div class="form-group @error('reservation_time') field-error @enderror">
            <label for="reservation_time">Hora</label>
            <select id="reservation_time" name="reservation_time" required>
                <option value="">— Elige una hora —</option>
                @foreach ($slotTimes as $time)
                    <option value="{{ $time }}" @selected($selTime === $time)>{{ $time }}</option>
                @endforeach
            </select>
            @error('reservation_time') <div class="error-text">{{ $message }}</div> @enderror
        </div>
    </div>

    <div id="availability-msg" class="help mb-2"></div>

    <div class="form-group @error('motorbike_id') field-error @enderror">
        <label for="motorbike_id">Moto</label>
        <select id="motorbike_id" name="motorbike_id" required>
            <option value="">— Elige una moto —</option>
            @foreach ($motorbikes as $motorbike)
                <option value="{{ $motorbike->id }}" @selected((int) $selMotorbike === $motorbike->id)>
                    {{ $motorbike->name }} ({{ $motorbike->model ?? 'modelo n/d' }})
                </option>
            @endforeach
        </select>
        <div class="help">Solo se muestran motos operativas. Una moto no puede repetirse en el mismo turno.</div>
        @error('motorbike_id') <div class="error-text">{{ $message }}</div> @enderror
    </div>

    <div class="form-group @error('comments') field-error @enderror">
        <label for="comments">Comentarios (opcional)</label>
        <textarea id="comments" name="comments" rows="3">{{ old('comments', $r?->comments) }}</textarea>
        @error('comments') <div class="error-text">{{ $message }}</div> @enderror
    </div>

    <div class="form-group @error('payment_type') field-error @enderror">
        <label>Tipo de pago</label>
        <label style="font-weight:400">
            <input type="radio" name="payment_type" value="deposit" style="width:auto" @checked($selType === 'deposit')>
            Señal del {{ $depositPercent }}% ({{ number_format($price * $depositPercent / 100, 2, ',', '.') }} €)
        </label>
        <label style="font-weight:400">
            <input type="radio" name="payment_type" value="full" style="width:auto" @checked($selType === 'full')>
            Pago total ({{ number_format($price, 2, ',', '.') }} €)
        </label>
        @error('payment_type') <div class="error-text">{{ $message }}</div> @enderror
    </div>

    <div class="panel" style="background:var(--surface)">
        Importe a pagar ahora: <span class="price-tag" id="amount-display">—</span>
        @if (config('motocross.payment_driver') === 'stripe')
            <div class="help">Al guardar irás a la página segura de Stripe para pagar (modo pruebas, no se cobra dinero real).
                La moto queda reservada {{ config('motocross.payment_hold_minutes') }} minutos mientras pagas.</div>
        @else
            <div class="help">El pago se simula al guardar. Recibirás email y WhatsApp de confirmación (simulados).</div>
        @endif
    </div>

    <button type="submit" class="btn btn-orange">{{ config('motocross.payment_driver') === 'stripe' && ! $r ? 'Reservar y pagar' : 'Guardar reserva' }}</button>
    <a href="{{ route('reservas.index') }}" class="btn btn-ghost">Cancelar</a>
</form>

<script>
(function () {
    const form = document.getElementById('reservation-form');
    const price = parseFloat(form.dataset.price);
    const depositPercent = parseFloat(form.dataset.depositPercent);
    const ignore = form.dataset.ignore;
    const url = form.dataset.availabilityUrl;

    const dateEl = document.getElementById('reservation_date');
    const timeEl = document.getElementById('reservation_time');
    const motorbikeEl = document.getElementById('motorbike_id');
    const amountEl = document.getElementById('amount-display');
    const msgEl = document.getElementById('availability-msg');

    function refreshAmount() {
        const type = form.querySelector('input[name="payment_type"]:checked');
        if (!type) { amountEl.textContent = '—'; return; }
        const amount = type.value === 'full' ? price : price * depositPercent / 100;
        amountEl.textContent = amount.toFixed(2).replace('.', ',') + ' €';
    }

    async function checkAvailability() {
        if (!dateEl.value || !timeEl.value) { msgEl.textContent = ''; return; }
        const params = new URLSearchParams({ date: dateEl.value, time: timeEl.value });
        if (ignore) params.append('ignore', ignore);
        try {
            const res = await fetch(url + '?' + params.toString(), { headers: { 'Accept': 'application/json' } });
            if (!res.ok) return;
            const data = await res.json();
            if (!data.weekday_valid) {
                msgEl.innerHTML = '<span style="color:var(--danger)">⚠ Solo se puede reservar sábado o domingo.</span>';
            } else if (data.is_full) {
                msgEl.innerHTML = '<span style="color:var(--danger)">⚠ Turno completo.</span>';
            } else {
                msgEl.innerHTML = '<span style="color:var(--ok)">✔ ' + data.free_slots + ' plaza(s) libre(s) en este turno.</span>';
            }
            // Deshabilita las motos ya reservadas en el turno.
            const available = data.available_motorbike_ids.map(String);
            Array.from(motorbikeEl.options).forEach(opt => {
                if (!opt.value) return;
                opt.disabled = data.weekday_valid && !available.includes(opt.value);
            });
        } catch (e) { /* silencioso: el backend valida igualmente */ }
    }

    form.querySelectorAll('input[name="payment_type"]').forEach(el => el.addEventListener('change', refreshAmount));
    dateEl.addEventListener('change', checkAvailability);
    timeEl.addEventListener('change', checkAvailability);

    refreshAmount();
    checkAvailability();
})();
</script>
