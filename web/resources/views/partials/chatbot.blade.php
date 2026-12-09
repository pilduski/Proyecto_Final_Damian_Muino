{{-- Asistente virtual. Las respuestas se pintan como texto plano, nunca como HTML. --}}
<style>
    #cb-toggle { position: fixed; right: 20px; bottom: 20px; width: 58px; height: 58px; border-radius: 50%;
        background: var(--orange); color: #fff; border: 0; font-size: 26px; cursor: pointer; box-shadow: var(--shadow); z-index: 1000; }
    #cb-toggle:hover { background: var(--orange-strong); }
    #cb-panel { position: fixed; right: 20px; bottom: 90px; width: min(360px, calc(100vw - 40px)); height: min(520px, calc(100vh - 120px));
        background: var(--surface); border: 1px solid var(--line); border-radius: var(--radius); box-shadow: var(--shadow);
        display: none; flex-direction: column; z-index: 1000; }
    #cb-panel.open { display: flex; }
    #cb-head { display: flex; align-items: center; justify-content: space-between; padding: 10px 14px; border-bottom: 2px solid var(--orange); }
    #cb-head strong { font-size: 15px; }
    #cb-head button { background: none; border: 0; color: var(--text-dim); cursor: pointer; font-size: 13px; margin-left: 8px; }
    #cb-note { font-size: 11px; color: var(--muted); padding: 6px 14px; border-bottom: 1px solid var(--line); }
    #cb-log { flex: 1; overflow-y: auto; padding: 12px 14px; display: flex; flex-direction: column; gap: 8px; }
    .cb-msg { max-width: 85%; padding: 8px 11px; border-radius: 10px; font-size: 14px; line-height: 1.4; white-space: pre-wrap; overflow-wrap: anywhere; }
    .cb-user { align-self: flex-end; background: var(--orange); color: #fff; }
    .cb-bot { align-self: flex-start; background: var(--surface-2); color: var(--text); border: 1px solid var(--line); }
    .cb-wait { color: var(--muted); font-style: italic; }
    #cb-form { display: flex; gap: 6px; padding: 10px; border-top: 1px solid var(--line); }
    #cb-input { flex: 1; background: var(--surface-2); color: var(--text); border: 1px solid var(--line); border-radius: 6px; padding: 8px; font: inherit; resize: none; }
    #cb-count { font-size: 10px; color: var(--muted); text-align: right; padding: 0 12px 6px; }
</style>

<button id="cb-toggle" type="button" aria-controls="cb-panel" aria-expanded="false" title="Asistente virtual">💬</button>

<section id="cb-panel" role="dialog" aria-label="Asistente virtual">
    <div id="cb-head">
        <strong>Asistente · Motos para disfrutar</strong>
        <span>
            <button type="button" id="cb-reset" title="Empezar de nuevo">Reiniciar</button>
            <button type="button" id="cb-close" title="Cerrar">✕</button>
        </span>
    </div>
    <div id="cb-note">Asistente automático con IA ({{ config('chatbot.driver') === 'anthropic' ? 'Claude Haiku' : 'modelo local' }}). Puede equivocarse: para reservar usa la web. No escribas datos personales. <a href="{{ route('privacidad') }}" style="color:var(--orange)">Privacidad</a></div>
    <div id="cb-log" aria-live="polite"></div>
    <form id="cb-form">
        <textarea id="cb-input" rows="2" maxlength="{{ config('chatbot.max_input_chars') }}" placeholder="Pregunta sobre tandas, precios, horarios…" aria-label="Tu pregunta"></textarea>
        <button type="submit" class="btn btn-orange btn-sm" id="cb-send">Enviar</button>
    </form>
    <div id="cb-count">0 / {{ config('chatbot.max_input_chars') }}</div>
</section>

<script>
(() => {
    const $ = id => document.getElementById(id);
    const panel = $('cb-panel'), toggle = $('cb-toggle'), log = $('cb-log'), form = $('cb-form'), input = $('cb-input'), send = $('cb-send');
    const max = {{ (int) config('chatbot.max_input_chars') }};
    const token = document.querySelector('meta[name="csrf-token"]').content;
    const headers = { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': token };

    const add = (text, who) => {
        const div = document.createElement('div');
        div.className = 'cb-msg ' + (who === 'user' ? 'cb-user' : 'cb-bot');
        div.textContent = text; // texto plano: nunca innerHTML con lo que devuelve el modelo
        log.appendChild(div);
        log.scrollTop = log.scrollHeight;
        return div;
    };
    const greet = () => add('¡Hola! Soy el asistente de Motos para disfrutar. Pregúntame por las tandas, precios, horarios, cómo reservar o cómo llegar.', 'bot');

    toggle.addEventListener('click', () => {
        const open = panel.classList.toggle('open');
        toggle.setAttribute('aria-expanded', open);
        if (open && !log.children.length) greet();
        if (open) input.focus();
    });
    $('cb-close').addEventListener('click', () => toggle.click());
    input.addEventListener('input', () => $('cb-count').textContent = `${input.value.length} / ${max}`);
    input.addEventListener('keydown', e => { if (e.key === 'Enter' && !e.shiftKey) { e.preventDefault(); form.requestSubmit(); } });

    $('cb-reset').addEventListener('click', async () => {
        await fetch('{{ route('chatbot.reset') }}', { method: 'POST', headers }).catch(() => {});
        log.replaceChildren();
        greet();
    });

    form.addEventListener('submit', async e => {
        e.preventDefault();
        const text = input.value.trim();
        if (!text || send.disabled) return;
        add(text, 'user');
        input.value = ''; $('cb-count').textContent = `0 / ${max}`;
        send.disabled = true;
        const wait = add('Escribiendo…', 'bot'); wait.classList.add('cb-wait');
        // Si el modelo estaba dormido, la primera respuesta puede tardar.
        const slow = setTimeout(() => { wait.textContent = 'El asistente se está despertando, la primera respuesta puede tardar hasta un minuto…'; }, 8000);
        try {
            const res = await fetch('{{ route('chatbot.message') }}', { method: 'POST', headers, body: JSON.stringify({ message: text }) });
            const data = await res.json().catch(() => ({}));
            wait.remove();
            add(data.reply || 'No he podido responder. Inténtalo de nuevo en un momento.', 'bot');
        } catch {
            wait.remove();
            add('No hay conexión con el asistente. Inténtalo de nuevo.', 'bot');
        } finally {
            clearTimeout(slow);
            send.disabled = false;
            input.focus();
        }
    });
})();
</script>
