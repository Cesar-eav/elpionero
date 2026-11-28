{{--
    Botón «Quiero escribir»: abre un formulario corto. La solicitud queda en el panel (Solicitudes)
    y llega al equipo por Telegram; después se contacta a la persona por WhatsApp o correo.
    El diálogo y el script se imprimen una sola vez aunque haya varios botones en la página.
--}}
@props(['clase' => 'inline-flex items-center gap-2 bg-[#fc5648] hover:bg-[#d94439] text-white font-sans font-semibold px-5 py-2.5 rounded-lg shadow transition-colors'])

<button type="button" data-quiero-escribir {{ $attributes->merge(['class' => $clase]) }}>
    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/>
    </svg>
    {{ $slot->isEmpty() ? 'Quiero escribir' : $slot }}
</button>

@once
<dialog id="quiero-escribir" class="w-[calc(100%-2rem)] max-w-lg rounded-xl p-0 shadow-2xl backdrop:bg-black/60 text-gray-900 font-sans">
    <div class="p-6">
        <div class="flex items-start justify-between gap-4">
            <div>
                <h2 class="text-2xl font-bold font-serif">Quiero escribir en El Pionero</h2>
                <p class="mt-1 text-sm text-gray-600">Cuéntanos quién eres. Te contactamos por WhatsApp o correo para coordinar tu acceso.</p>
            </div>
            <button type="button" data-cerrar class="text-gray-400 hover:text-gray-600 text-2xl leading-none" aria-label="Cerrar">&times;</button>
        </div>

        <form data-form class="mt-5 space-y-4" action="{{ route('quiero-escribir') }}" method="post" novalidate>
            @csrf
            {{-- Trampa para bots --}}
            <div class="hidden" aria-hidden="true"><label>Web <input type="text" name="web" tabindex="-1" autocomplete="off"></label></div>

            <div>
                <label for="qe-nombre" class="block text-sm font-semibold mb-1">Nombre <span class="text-[#fc5648]">*</span></label>
                <input id="qe-nombre" name="nombre" type="text" maxlength="100" required autocomplete="name"
                    class="w-full rounded-lg border-gray-300 focus:border-[#fc5648] focus:ring-[#fc5648]">
                <p data-error="nombre" class="mt-1 text-sm text-red-600 hidden"></p>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label for="qe-whatsapp" class="block text-sm font-semibold mb-1">WhatsApp</label>
                    <input id="qe-whatsapp" name="whatsapp" type="tel" maxlength="30" placeholder="+56 9 …" autocomplete="tel"
                        class="w-full rounded-lg border-gray-300 focus:border-[#fc5648] focus:ring-[#fc5648]">
                    <p data-error="whatsapp" class="mt-1 text-sm text-red-600 hidden"></p>
                </div>
                <div>
                    <label for="qe-correo" class="block text-sm font-semibold mb-1">Correo</label>
                    <input id="qe-correo" name="correo" type="email" maxlength="150" autocomplete="email"
                        class="w-full rounded-lg border-gray-300 focus:border-[#fc5648] focus:ring-[#fc5648]">
                    <p data-error="correo" class="mt-1 text-sm text-red-600 hidden"></p>
                </div>
            </div>
            <p class="-mt-2 text-xs text-gray-500">Al menos uno de los dos. Para darte acceso necesitaremos tu correo.</p>

            <div>
                <label for="qe-tema" class="block text-sm font-semibold mb-1">¿Sobre qué te gustaría escribir?</label>
                <input id="qe-tema" name="tema_propuesto" type="text" maxlength="255" placeholder="Patrimonio, barrio, cultura, ciudad…"
                    class="w-full rounded-lg border-gray-300 focus:border-[#fc5648] focus:ring-[#fc5648]">
            </div>

            <div>
                <label for="qe-sobre" class="block text-sm font-semibold mb-1">Cuéntanos de ti</label>
                <textarea id="qe-sobre" name="sobre_mi" rows="3" maxlength="1000" placeholder="A qué te dedicas, qué has escrito, por qué quieres escribir aquí."
                    class="w-full rounded-lg border-gray-300 focus:border-[#fc5648] focus:ring-[#fc5648]"></textarea>
            </div>

            <p data-error="general" class="text-sm text-red-600 hidden"></p>

            <div class="flex justify-end gap-3 pt-2">
                <button type="button" data-cerrar class="px-4 py-2 rounded-lg border border-gray-300 text-gray-700 hover:bg-gray-50">Cancelar</button>
                <button type="submit" data-enviar class="px-5 py-2 rounded-lg bg-[#fc5648] hover:bg-[#d94439] text-white font-semibold disabled:opacity-60">Enviar</button>
            </div>
        </form>

        <div data-gracias class="hidden mt-6 text-center">
            <p class="text-4xl">✍️</p>
            <p class="mt-3 text-lg font-semibold">¡Gracias! Recibimos tu solicitud.</p>
            <p class="mt-1 text-gray-600">Te escribiremos pronto por WhatsApp o correo.</p>
            <button type="button" data-cerrar class="mt-6 px-5 py-2 rounded-lg bg-gray-900 text-white">Cerrar</button>
        </div>
    </div>
</dialog>

<script>
(() => {
    const dialogo = document.getElementById('quiero-escribir');
    if (!dialogo || dialogo.dataset.listo) return;
    dialogo.dataset.listo = '1';

    const form = dialogo.querySelector('[data-form]');
    const gracias = dialogo.querySelector('[data-gracias]');
    const enviar = dialogo.querySelector('[data-enviar]');

    const limpiarErrores = () => dialogo.querySelectorAll('[data-error]').forEach(el => { el.textContent = ''; el.classList.add('hidden'); });
    const error = (campo, texto) => {
        const el = dialogo.querySelector(`[data-error="${campo}"]`) || dialogo.querySelector('[data-error="general"]');
        el.textContent = texto;
        el.classList.remove('hidden');
    };

    document.addEventListener('click', (e) => {
        if (e.target.closest('[data-quiero-escribir]')) {
            dialogo.showModal();
            dialogo.querySelector('#qe-nombre').focus();
        }
    });
    dialogo.querySelectorAll('[data-cerrar]').forEach(b => b.addEventListener('click', () => dialogo.close()));
    dialogo.addEventListener('click', (e) => { if (e.target === dialogo) dialogo.close(); });

    form.addEventListener('submit', async (e) => {
        e.preventDefault();
        limpiarErrores();
        enviar.disabled = true;
        enviar.textContent = 'Enviando…';

        try {
            const r = await fetch(form.action, {
                method: 'POST',
                headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                body: new FormData(form),
            });
            const datos = await r.json().catch(() => ({}));

            if (r.ok) {
                form.classList.add('hidden');
                gracias.classList.remove('hidden');
                form.reset();
            } else if (r.status === 422 && datos.errors) {
                Object.entries(datos.errors).forEach(([campo, msgs]) => error(campo, msgs[0]));
            } else if (r.status === 429) {
                error('general', 'Enviaste varias solicitudes seguidas. Espera unos minutos e inténtalo de nuevo.');
            } else {
                error('general', 'No pudimos enviar tu solicitud. Inténtalo de nuevo o escríbenos por Instagram.');
            }
        } catch {
            error('general', 'No pudimos enviar tu solicitud. Revisa tu conexión e inténtalo de nuevo.');
        } finally {
            enviar.disabled = false;
            enviar.textContent = 'Enviar';
        }
    });

    dialogo.addEventListener('close', () => {
        form.classList.remove('hidden');
        gracias.classList.add('hidden');
        limpiarErrores();
    });
})();
</script>
@endonce
