@php($r = $reservation)
<!doctype html>
<html lang="es">
<head><meta charset="utf-8"><meta name="viewport" content="width=device-width"><title>Reserva confirmada</title></head>
<body style="margin:0;padding:0;background:#f4f4f4;font-family:Arial,Helvetica,sans-serif;color:#1A1A1A">
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#f4f4f4;padding:24px 0">
<tr><td align="center">
<table role="presentation" width="560" cellpadding="0" cellspacing="0" style="max-width:560px;width:100%;background:#ffffff;border-radius:8px;overflow:hidden">
    <tr><td style="background:#1A1A1A;border-bottom:4px solid #FF6F00;padding:18px 28px;color:#ffffff;font-weight:bold;letter-spacing:2px;font-size:15px">MOTOS PARA DISFRUTAR</td></tr>
    <tr><td style="padding:28px">
        <h1 style="margin:0 0 12px;font-size:22px">¡Reserva confirmada!</h1>
        <p style="margin:0 0 18px;font-size:15px;line-height:1.5">Hola {{ $r->user->name }}, ya tienes tu tanda de motocross reservada.</p>
        <table role="presentation" width="100%" cellpadding="8" cellspacing="0" style="border:1px solid #e5e5e5;border-radius:6px;font-size:14px">
            <tr><td style="color:#666;width:40%">Día</td><td><strong>{{ $r->reservation_date->format('d/m/Y') }}</strong></td></tr>
            <tr><td style="color:#666">Hora</td><td><strong>{{ $r->reservation_time }}</strong></td></tr>
            <tr><td style="color:#666">Moto</td><td><strong>{{ $r->motorbike?->name ?? '—' }}</strong>{{ $r->motorbike?->model ? ' · '.$r->motorbike->model : '' }}</td></tr>
            <tr><td style="color:#666">Pago</td><td><strong>{{ number_format((float) $r->payment_amount, 2, ',', '.') }} €</strong> ({{ $r->payment_type === 'full' ? 'pago total' : 'señal del 20 %' }})</td></tr>
            @if ($r->payment_type !== 'full')
            <tr><td style="color:#666">Pendiente en la pista</td><td>{{ number_format((float) $r->total_price - (float) $r->payment_amount, 2, ',', '.') }} €</td></tr>
            @endif
        </table>
        <p style="margin:18px 0 0;font-size:14px;line-height:1.5">Recuerda traer casco homologado y equipación completa. Puedes editar o cancelar la reserva desde
            <a href="{{ route('reservas.index') }}" style="color:#E55A00">Mis reservas</a>.</p>
        <p style="margin:18px 0 0;font-size:13px;color:#666">¿Dudas? Responde a este correo o escríbenos a {{ config('motocross.contact_email') }}.</p>
    </td></tr>
    <tr><td style="background:#f9f9f9;padding:14px 28px;font-size:11px;color:#888">Motos para disfrutar · {{ config('app.url') }} · Proyecto académico: {{ config('motocross.payment_driver') === 'stripe' ? 'los pagos son de prueba, sin cobros reales' : 'los pagos son simulados' }}.</td></tr>
</table>
</td></tr>
</table>
</body>
</html>
