@extends('layouts.app')

@section('title', 'Ubicación · Motos para disfrutar')

@push('head')
    {{-- Mapa con Leaflet y OpenStreetMap, sin clave de API. --}}
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/leaflet/1.9.4/leaflet.min.css"
          integrity="sha512-h9FcoyWjHcOcmEVkxOfTLnmZFWIH0iZhZT1H2TbOq55xssQGEJHEaIm+PgoUaZbRvQTNTluNOEfb1ZRy6D3BOw=="
          crossorigin="anonymous" referrerpolicy="no-referrer">
    <style>
        #mapa { height: 440px; border-radius: 10px; border: 1px solid var(--line); }
        .track { padding: 14px 0; border-bottom: 1px solid var(--line); }
        .track:last-child { border-bottom: 0; }
        .track h3 { margin: 0 0 4px; color: var(--orange); }
        .track .row-actions { margin-top: 8px; }
        #geo-estado { margin-top: 10px; min-height: 1.4em; }
        .leaflet-popup-content { color: #1A1A1A; }
    </style>
@endpush

@section('content')
    <h1>Cómo llegar</h1>
    <p class="text-muted">Pistas públicas de motocross en la provincia de Málaga. Pulsa en el mapa o usa tu ubicación para ver cuál te queda más cerca.</p>

    <div class="grid grid-2 mt-2">
        <div class="panel">
            <h2>Pistas</h2>
            @foreach ($tracks as $i => $t)
                <div class="track" id="pista-{{ $i }}">
                    <h3>{{ $t['name'] }}</h3>
                    <div>{{ $t['town'] }}</div>
                    <div class="text-muted">{{ $t['hours'] }}</div>
                    <div class="row-actions">
                        <a class="btn btn-orange btn-sm" target="_blank" rel="noopener"
                           href="https://www.google.com/maps/dir/?api=1&destination={{ $t['lat'] }},{{ $t['lng'] }}">Cómo llegar</a>
                        <a class="btn btn-ghost btn-sm" href="#" data-ver="{{ $i }}">Ver en el mapa</a>
                        <a class="btn btn-ghost btn-sm" target="_blank" rel="noopener" href="{{ $t['info'] }}">Ficha</a>
                    </div>
                </div>
            @endforeach

            @php $support = config('motocross.pilot_support'); @endphp
            <h3 class="mt-2">Atención al piloto</h3>
            <p class="support">
                {{ $support['hours'] }}, en la {{ \Illuminate\Support\Str::lcfirst($support['place']) }}.<br>
                Teléfono: <a href="tel:{{ str_replace(' ', '', $support['phone']) }}">{{ $support['phone'] }}</a><br>
                Email: <a href="mailto:{{ $support['email'] }}">{{ $support['email'] }}</a><br>
                <span class="text-muted">{{ $support['weekdays'] }}.</span>
            </p>
        </div>

        <div class="panel">
            <h2>Mapa</h2>
            <div id="mapa" role="region" aria-label="Mapa de las pistas de motocross"></div>
            <button type="button" class="btn btn-orange mt-2" id="mi-ubicacion">📍 Usar mi ubicación</button>
            <div id="geo-estado" class="help" aria-live="polite"></div>
        </div>
    </div>
@endsection

@push('scripts')
    <script src="https://cdnjs.cloudflare.com/ajax/libs/leaflet/1.9.4/leaflet.min.js"
            integrity="sha512-puJW3E/qXDqYp9IfhAI54BJEaWIfloJ7JWs7OeD5i6ruC9JZL1gERT1wjtwXFlh7CjE7ZJ+/vcRZRkIYIb6p4g=="
            crossorigin="anonymous" referrerpolicy="no-referrer"></script>
    <script>
    (() => {
        const tracks = @json($tracks);
        const estado = document.getElementById('geo-estado');

        // Iconos de Leaflet desde el mismo CDN.
        L.Icon.Default.imagePath = 'https://cdnjs.cloudflare.com/ajax/libs/leaflet/1.9.4/images/';

        const map = L.map('mapa', { scrollWheelZoom: false });
        L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', {
            maxZoom: 19,
            attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a>',
        }).addTo(map);

        const markers = tracks.map(t => L.marker([t.lat, t.lng]).addTo(map).bindPopup(
            `<strong>${t.name}</strong><br>${t.town}<br><small>${t.hours}</small><br>` +
            `<a target="_blank" rel="noopener" href="https://www.google.com/maps/dir/?api=1&destination=${t.lat},${t.lng}">Cómo llegar</a>`
        ));
        const bounds = L.latLngBounds(tracks.map(t => [t.lat, t.lng]));
        map.fitBounds(bounds, { padding: [40, 40], maxZoom: 12 });

        document.querySelectorAll('[data-ver]').forEach(a => a.addEventListener('click', e => {
            e.preventDefault();
            const i = Number(a.dataset.ver);
            map.setView([tracks[i].lat, tracks[i].lng], 14);
            markers[i].openPopup();
            document.getElementById('mapa').scrollIntoView({ behavior: 'smooth', block: 'center' });
        }));

        // Distancia en línea recta en km (haversine).
        const km = (a, b) => {
            const R = 6371, rad = x => x * Math.PI / 180;
            const dLat = rad(b.lat - a.lat), dLng = rad(b.lng - a.lng);
            const h = Math.sin(dLat / 2) ** 2 + Math.cos(rad(a.lat)) * Math.cos(rad(b.lat)) * Math.sin(dLng / 2) ** 2;
            return 2 * R * Math.asin(Math.sqrt(h));
        };

        let yo = null;
        document.getElementById('mi-ubicacion').addEventListener('click', () => {
            if (!('geolocation' in navigator)) {
                estado.textContent = 'Tu navegador no permite obtener la ubicación.';
                return;
            }
            estado.textContent = 'Buscando tu ubicación…';
            navigator.geolocation.getCurrentPosition(pos => {
                const p = { lat: pos.coords.latitude, lng: pos.coords.longitude };
                if (yo) map.removeLayer(yo);
                yo = L.circleMarker([p.lat, p.lng], { radius: 9, color: '#FF6F00', fillColor: '#FF6F00', fillOpacity: .9 })
                    .addTo(map).bindPopup('Estás aquí');
                const cercana = tracks.map((t, i) => ({ ...t, i, d: km(p, t) })).sort((a, b) => a.d - b.d)[0];
                // Primero el popup y luego el encuadre, si no el popup saca tu punto del mapa.
                markers[cercana.i].openPopup();
                map.fitBounds(L.latLngBounds([[p.lat, p.lng], [cercana.lat, cercana.lng]]), { paddingTopLeft: [150, 130], paddingBottomRight: [50, 40] });
                estado.innerHTML = `La pista más cercana es <strong>${cercana.name}</strong>, a unos ${cercana.d.toFixed(0)} km en línea recta. ` +
                    `<a target="_blank" rel="noopener" href="https://www.google.com/maps/dir/?api=1&origin=${p.lat},${p.lng}&destination=${cercana.lat},${cercana.lng}">Ver la ruta</a>`;
            }, err => {
                estado.textContent = err.code === err.PERMISSION_DENIED
                    ? 'No has dado permiso para usar tu ubicación. Puedes activarlo en el candado de la barra de direcciones.'
                    : 'No se ha podido obtener tu ubicación. Inténtalo de nuevo.';
            }, { enableHighAccuracy: false, timeout: 10000, maximumAge: 60000 });
        });
    })();
    </script>
@endpush
