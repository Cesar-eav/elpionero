<x-sitio titulo="Denunciar un problema" descripcion="Envía una denuncia con fotos sobre un problema de Valparaíso. El equipo de El Pionero la revisa antes de publicarla.">
    <x-portadilla titulo="Denunciar un problema">
        Cuéntanos qué pasa y dónde. El equipo revisa cada denuncia, en un plazo máximo de 24 horas, antes de publicarla.
    </x-portadilla>

    <div class="marco mt-9">
        <form id="denuncia-form" novalidate class="max-w-columna space-y-7 border-t-2 border-tinta pt-8">
            @csrf
            <p id="error-msg" role="alert" tabindex="-1" hidden class="border-l-4 border-rojo bg-pliego p-4 font-rotulo font-semibold"></p>

            <div>
                <label for="titulo" class="mb-1.5 block font-rotulo font-bold">Qué pasa</label>
                <input type="text" id="titulo" name="titulo" required maxlength="255" placeholder="Luminarias apagadas en Cerro Alegre" class="campo">
            </div>
            <div>
                <label for="ubicacion" class="mb-1.5 block font-rotulo font-bold">Dónde</label>
                <input type="text" id="ubicacion" name="ubicacion" required maxlength="500" placeholder="Calle Prat con Urriola" class="campo">
            </div>
            <div>
                <label for="descripcion" class="mb-1.5 block font-rotulo font-bold">Cuéntanos más</label>
                <textarea id="descripcion" name="descripcion" rows="6" required aria-describedby="descripcion-ayuda" class="campo"></textarea>
                <p id="descripcion-ayuda" class="menor mt-1.5 !text-sm">Al menos 20 caracteres.</p>
            </div>
            <div>
                <label for="file-selector" class="mb-1.5 block font-rotulo font-bold">Fotos</label>
                <div id="drop-zone" class="border-2 border-dashed border-tinta bg-white p-5">
                    <input type="file" id="file-selector" accept="image/*" multiple aria-describedby="fotos-ayuda"
                        class="w-full font-rotulo text-sm file:mr-4 file:min-h-[2.75rem] file:cursor-pointer file:border-0 file:bg-tinta file:px-5 file:font-rotulo file:text-sm file:font-bold file:text-papel">
                    <p id="fotos-ayuda" class="menor mt-3 !text-sm">De una a cuatro. También puedes arrastrarlas aquí.</p>
                </div>
                <ul id="previews" class="mt-4 grid grid-cols-2 gap-4 sm:grid-cols-4"></ul>
                <p id="file-count-msg" role="status" class="menor mt-2 !text-sm"></p>
            </div>
            <div>
                <label for="nombre" class="mb-1.5 block font-rotulo font-bold">Tu nombre <span class="font-medium text-gris">(opcional)</span></label>
                <input type="text" id="nombre" name="nombre" maxlength="255" autocomplete="name" aria-describedby="nombre-ayuda" class="campo">
                <p id="nombre-ayuda" class="menor mt-1.5 !text-sm">Si lo escribes, aparece junto a la denuncia. Si no, sale como anónima.</p>
            </div>
            <button type="submit" id="submit-btn" class="boton-rojo w-full sm:w-auto sm:px-10">Enviar denuncia</button>
        </form>
    </div>

    @push('final')
        <script>
            (() => {
                const MAXIMO = 4;
                const form = document.getElementById('denuncia-form');
                const selector = document.getElementById('file-selector');
                const zona = document.getElementById('drop-zone');
                const vistas = document.getElementById('previews');
                const cuenta = document.getElementById('file-count-msg');
                const error = document.getElementById('error-msg');
                const boton = document.getElementById('submit-btn');
                let fotos = [];

                selector.addEventListener('change', () => { agregar(selector.files); selector.value = ''; });
                zona.addEventListener('dragover', (e) => { e.preventDefault(); zona.classList.add('bg-pliego'); });
                zona.addEventListener('dragleave', () => zona.classList.remove('bg-pliego'));
                zona.addEventListener('drop', (e) => { e.preventDefault(); zona.classList.remove('bg-pliego'); agregar(e.dataTransfer.files); });

                function agregar(archivos) {
                    const nuevas = [...archivos].filter((a) => a.type.startsWith('image/'));
                    const sobran = fotos.length + nuevas.length > MAXIMO;
                    fotos = [...fotos, ...nuevas].slice(0, MAXIMO);
                    mostrar(sobran);
                }

                function mostrar(sobran = false) {
                    vistas.querySelectorAll('img').forEach((i) => URL.revokeObjectURL(i.src));
                    vistas.replaceChildren(...fotos.map((foto, i) => {
                        const li = document.createElement('li');
                        const img = document.createElement('img');
                        const quitar = document.createElement('button');
                        img.src = URL.createObjectURL(foto);
                        img.alt = `Foto ${i + 1}`;
                        img.className = 'aspect-square w-full bg-pliego object-cover';
                        quitar.type = 'button';
                        quitar.textContent = 'Quitar';
                        quitar.setAttribute('aria-label', `Quitar la foto ${i + 1}`);
                        quitar.className = 'min-h-[2.75rem] font-rotulo text-sm font-bold underline underline-offset-4';
                        quitar.onclick = () => { fotos.splice(i, 1); mostrar(); selector.focus(); };
                        li.append(img, quitar);
                        return li;
                    }));
                    cuenta.textContent = fotos.length ? `${fotos.length} de ${MAXIMO} fotos${sobran ? '. Solo se pueden enviar cuatro.' : ''}` : '';
                }

                function avisar(mensaje, campo) {
                    error.textContent = mensaje;
                    error.hidden = false;
                    (campo ?? error).focus();
                    error.scrollIntoView({ block: 'center' });
                }

                // Las fotos del celular pesan varios MB: se achican antes de subirlas
                async function achicar(foto, anchoMaximo = 1600) {
                    const imagen = await createImageBitmap(foto);
                    const escala = Math.min(1, anchoMaximo / imagen.width);
                    const lienzo = document.createElement('canvas');
                    lienzo.width = Math.round(imagen.width * escala);
                    lienzo.height = Math.round(imagen.height * escala);
                    lienzo.getContext('2d').drawImage(imagen, 0, 0, lienzo.width, lienzo.height);
                    const blob = await new Promise((r) => lienzo.toBlob(r, 'image/jpeg', 0.82));
                    return new File([blob], foto.name.replace(/\.[^.]+$/, '') + '.jpg', { type: 'image/jpeg' });
                }

                form.addEventListener('submit', async (e) => {
                    e.preventDefault();
                    error.hidden = true;
                    const campo = (id) => document.getElementById(id);

                    if (!campo('titulo').value.trim()) return avisar('Falta contar qué pasa.', campo('titulo'));
                    if (!campo('ubicacion').value.trim()) return avisar('Falta decir dónde es.', campo('ubicacion'));
                    if (campo('descripcion').value.trim().length < 20) return avisar('Danos un poco más de detalle: al menos 20 caracteres.', campo('descripcion'));
                    if (!fotos.length) return avisar('Agrega al menos una foto.', selector);

                    boton.disabled = true;
                    boton.textContent = 'Enviando… no cierres la página';

                    try {
                        const datos = new FormData(form);
                        const listas = await Promise.all(fotos.map((f) => achicar(f).catch(() => f)));
                        listas.forEach((f, i) => datos.append(`imagen${i + 1}`, f, f.name));

                        const respuesta = await fetch(@json(route('denuncia.store', absolute: false)), {
                            method: 'POST', body: datos, headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                        });

                        if (respuesta.ok) {
                            window.location.href = @json(route('denuncia.gracias', absolute: false));
                            return;
                        }

                        const { errors, message } = await respuesta.json().catch(() => ({}));
                        avisar(respuesta.status === 419 ? 'La página estuvo abierta mucho rato. Recárgala e inténtalo de nuevo.'
                            : (errors ? Object.values(errors).flat().join(' ') : (message || 'No se pudo enviar. Inténtalo de nuevo.')));
                    } catch {
                        avisar('No hay conexión. Revisa tu internet e inténtalo de nuevo.');
                    }

                    boton.disabled = false;
                    boton.textContent = 'Enviar denuncia';
                });
            })();
        </script>
    @endpush
</x-sitio>
