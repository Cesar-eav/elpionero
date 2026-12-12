{{--
    Botón «Quiero escribir»: abre un formulario corto. La solicitud queda en el panel (Solicitudes)
    y llega al equipo por Telegram; después se contacta a la persona por WhatsApp o correo.
    El diálogo y el script van una sola vez al final de la página (pila `final` del layout): dentro del
    menú quedarían ocultos en teléfonos.
--}}
@props(['clase' => 'boton-rojo', 'conIcono' => true])

<button type="button" data-quiero-escribir {{ $attributes->merge(['class' => $clase]) }}>
    @if ($conIcono)
        <x-icono nombre="escribir" class="h-4 w-4" />
    @endif
    {{ $slot->isEmpty() ? 'Quiero escribir' : $slot }}
</button>

@pushOnce('final', 'quiero-escribir')
<dialog id="quiero-escribir" aria-labelledby="qe-titulo" class="w-[calc(100%-2rem)] max-w-xl border-t-[6px] border-rojo bg-papel p-0 font-rotulo text-tinta backdrop:bg-black/70">
    <div class="p-5 sm:p-8">
        <div class="flex items-start justify-between gap-4">
            <div>
                <h2 id="qe-titulo" class="titular text-3xl">Quiero escribir en El Pionero</h2>
                <p class="mt-2 text-sm text-gris">Cuéntanos quién eres. Te contactamos por WhatsApp o correo para coordinar tu acceso.</p>
            </div>
            <button type="button" data-cerrar class="-mr-2 -mt-2 flex h-11 w-11 shrink-0 items-center justify-center hover:text-rojo-texto" aria-label="Cerrar"><x-icono nombre="cerrar" /></button>
        </div>

        <form data-form class="mt-5 space-y-4" action="{{ route('quiero-escribir') }}" method="post" novalidate>
            @csrf
            {{-- Trampa para bots --}}
            <div class="hidden" aria-hidden="true"><label>Web <input type="text" name="web" tabindex="-1" autocomplete="off"></label></div>

            <div>
                <label for="qe-nombre" class="block text-sm font-semibold mb-1">Nombre <span class="text-rojo-texto">*</span></label>
                <input id="qe-nombre" name="nombre" type="text" maxlength="100" required autocomplete="name"
                    class="campo">
                <p data-error="nombre" class="mt-1 text-sm font-semibold text-rojo-texto hidden"></p>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label for="qe-whatsapp" class="block text-sm font-semibold mb-1">WhatsApp</label>
                    <input id="qe-whatsapp" name="whatsapp" type="tel" maxlength="30" placeholder="+56 9 …" autocomplete="tel"
                        class="campo">
                    <p data-error="whatsapp" class="mt-1 text-sm font-semibold text-rojo-texto hidden"></p>
                </div>
                <div>
                    <label for="qe-correo" class="block text-sm font-semibold mb-1">Correo</label>
                    <input id="qe-correo" name="correo" type="email" maxlength="150" autocomplete="email"
                        class="campo">
                    <p data-error="correo" class="mt-1 text-sm font-semibold text-rojo-texto hidden"></p>
                </div>
            </div>
            <p class="-mt-2 text-xs text-gris">Al menos uno de los dos. Para darte acceso necesitaremos tu correo.</p>

            <div>
                <label for="qe-tema" class="block text-sm font-semibold mb-1">¿Sobre qué te gustaría escribir?</label>
                <input id="qe-tema" name="tema_propuesto" type="text" maxlength="255" placeholder="Patrimonio, barrio, cultura, ciudad…"
                    class="campo">
            </div>

            <div>
                <label for="qe-sobre" class="block text-sm font-semibold mb-1">Cuéntanos de ti</label>
                <textarea id="qe-sobre" name="sobre_mi" rows="3" maxlength="1000" placeholder="A qué te dedicas, qué has escrito, por qué quieres escribir aquí."
                    class="campo"></textarea>
            </div>

            <p data-error="general" class="text-sm font-semibold text-rojo-texto hidden"></p>

            <div class="flex justify-end gap-3 pt-2">
                <button type="button" data-cerrar class="boton underline underline-offset-4 hover:text-rojo-texto">Cancelar</button>
                <button type="submit" data-enviar class="boton-rojo disabled:opacity-60">Enviar</button>
            </div>
        </form>

        <div data-gracias class="hidden mt-6 border-l-4 border-rojo pl-5" role="status">
            <p class="titular text-2xl">¡Gracias! Recibimos tu solicitud.</p>
            <p class="mt-2 text-gris">Te escribiremos pronto por WhatsApp o correo.</p>
            <button type="button" data-cerrar class="boton-tinta mt-6">Cerrar</button>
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
@endPushOnce
