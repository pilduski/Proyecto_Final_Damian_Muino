@php($r = $reservation)
MOTOS PARA DISFRUTAR

¡Reserva confirmada!

Hola {!! $r->user->name !!}, ya tienes tu tanda de motocross reservada.

Día:   {!! $r->reservation_date->format('d/m/Y') !!}
Hora:  {!! $r->reservation_time !!}
Moto:  {!! $r->motorbike?->name ?? '—' !!}{!! $r->motorbike?->model ? ' · '.$r->motorbike->model : '' !!}
Pago:  {!! number_format((float) $r->payment_amount, 2, ',', '.') !!} € ({!! $r->payment_type === 'full' ? 'pago total' : 'señal del 20 %' !!})
@if ($r->payment_type !== 'full')
Pendiente en la pista: {!! number_format((float) $r->total_price - (float) $r->payment_amount, 2, ',', '.') !!} €
@endif

Recuerda traer casco homologado y equipación completa.
Puedes editar o cancelar la reserva en: {!! route('reservas.index') !!}

¿Dudas? Responde a este correo o escríbenos a {!! config('motocross.contact_email') !!}.

--
Motos para disfrutar · {!! config('app.url') !!}
Proyecto académico: {{ config('motocross.payment_driver') === 'stripe' ? 'los pagos son de prueba, sin cobros reales' : 'los pagos son simulados' }}.
