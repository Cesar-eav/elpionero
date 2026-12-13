// Galería de Cable a Tierra (data-galeria): imágenes que van entre los párrafos. Ver imagenes.js.
// Al enviar sube las nuevas, arma el texto con todas en su lugar y recién ahí manda el formulario.
import { problema } from './archivos.js';
import { armarContenido, contarLineas, extraerImagenes, repartir, trasladar, trozos } from './imagenes.js';

const LINEAS = 'p, h1, h2, h3, h4, h5, h6, li, blockquote';

export async function iniciarGaleria(raiz) {
    const form = raiz.closest('form');
    const texto = form.querySelector('[data-texto]');
    const lista = raiz.querySelector('[data-lista]');
    const elegir = raiz.querySelector('input[type=file]');
    const aviso = raiz.querySelector('[data-aviso]');
    const tope = Number(raiz.dataset.tope);

    // Antes de que arranque el editor: él recibe solo el texto
    const original = extraerImagenes(texto.dataset.inicial);
    texto.dataset.inicial = original.texto;

    const { editores } = await import('./editor.js');
    const { quill, campo, cambio } = editores.find((e) => e.campo.form === form);

    const lineas = () => [...quill.root.querySelectorAll(LINEAS)];
    const lineasHasta = trozos(original.texto).map((trozo) => contarLineas(quill.clipboard.convert({ html: trozo }).ops));

    // `linea` es el párrafo del editor tras el que va la imagen (null: automático). Se guarda el elemento y no
    // su número, para que la imagen siga a su párrafo cuando se escribe más arriba.
    let previas = lineas();
    const items = original.imagenes.map(({ url, alt, posicion }) => ({
        url, alt, vista: url.replaceAll('&amp;', '&'),
        linea: previas[Math.max(lineasHasta[posicion - 1], 1) - 1] ?? previas.at(-1),
    }));

    const vigentes = () => items.filter((i) => !i.quitada);
    const repartidas = () => {
        const actuales = lineas();
        return repartir(vigentes().map((item) => ({ item, url: item.url, alt: item.alt, posicion: actuales.indexOf(item.linea) + 1 })), actuales.length);
    };
    const estado = () => JSON.stringify(vigentes().map((i) => [i.url ?? null, lineas().indexOf(i.linea)]));
    const inicial = estado();

    const avisar = (mensaje) => {
        aviso.textContent = mensaje ?? '';
        aviso.hidden = !mensaje;
    };
    const marcarCambio = () => campo.dispatchEvent(new Event('change', { bubbles: true })); // editor.js avisa antes de salir

    function crearFicha(item) {
        const ficha = raiz.querySelector('template').content.firstElementChild.cloneNode(true);
        const boton = ficha.querySelector('button');
        item.ubicacion = ficha.querySelector('select');
        ficha.querySelector('img').src = item.vista;

        item.ubicacion.addEventListener('change', () => {
            item.linea = lineas()[item.ubicacion.value - 1] ?? null;
            pintar();
        });
        boton.addEventListener('click', () => {
            item.quitada = !item.quitada;
            boton.textContent = item.quitada ? 'Deshacer' : 'Quitar';
            ficha.querySelector('[data-quitada]').hidden = !item.quitada;
            item.ubicacion.disabled = item.quitada;
            marcarCambio();
            pintar();
        });
        lista.append(ficha);
    }

    function pintar() {
        const opciones = lineas().map((linea, n) => {
            const inicio = linea.textContent.trim().replace(/\s+/g, ' ');
            return `${n + 1}. ${inicio.length > 60 ? `${inicio.slice(0, 60)}…` : inicio || (linea.querySelector('img') ? '(imagen)' : '(línea vacía)')}`;
        });

        for (const { item, bloque } of repartidas()) {
            const donde = item.linea ? '' : bloque ? ` (después del ${bloque})` : ' (al final)';
            item.ubicacion.replaceChildren(new Option(`Automática${donde}`, ''), ...opciones.map((o, n) => new Option(o, n + 1)));
            item.ubicacion.value = item.linea ? lineas().indexOf(item.linea) + 1 : '';
        }
        lista.hidden = !items.length;
        elegir.disabled = vigentes().length >= tope;
    }

    items.forEach(crearFicha);
    pintar();

    let espera;
    quill.on('text-change', () => {
        const actuales = lineas();
        for (const item of items) {
            if (!item.linea || actuales.includes(item.linea)) continue;
            // Si el párrafo se borró, la imagen queda tras el anterior; si cambió de formato, en el mismo lugar
            const indice = previas.indexOf(item.linea) - (actuales.length < previas.length ? 1 : 0);
            item.linea = actuales[Math.min(Math.max(indice, 0), actuales.length - 1)];
        }
        previas = actuales;
        clearTimeout(espera);
        espera = setTimeout(pintar, 300);
    });

    elegir.addEventListener('change', () => {
        const errores = [];
        for (const archivo of elegir.files) {
            const error = problema(archivo, elegir.accept, Number(elegir.dataset.maximo));
            if (error) {
                errores.push(error);
            } else if (vigentes().length >= tope) {
                errores.push(`«${archivo.name}» no se agregó: el máximo es ${tope} imágenes.`);
            } else {
                const item = { archivo, alt: '', linea: null, vista: URL.createObjectURL(archivo) };
                items.push(item);
                crearFicha(item);
            }
        }
        elegir.value = '';
        avisar(errores.join(' '));
        pintar();
    });

    async function subir(item) {
        const datos = new FormData();
        datos.append('imagen', item.archivo);
        datos.append('_token', form.querySelector('input[name=_token]').value);

        let respuesta;
        try {
            respuesta = await fetch(raiz.dataset.subir, { method: 'POST', body: datos, headers: { Accept: 'application/json' } });
        } catch {
            throw new Error('No hay conexión. Tu texto sigue aquí: prueba de nuevo en un momento.');
        }
        if (respuesta.ok) {
            item.url = (await respuesta.json()).url;
            return;
        }
        if ([401, 419].includes(respuesta.status)) {
            throw new Error('Tu sesión se cerró, pero tu texto sigue aquí. Entra de nuevo en otra pestaña, vuelve a esta y guarda otra vez.');
        }
        const { errors } = respuesta.status === 422 ? await respuesta.json() : {};
        throw new Error(`No se pudo subir «${item.archivo.name}». ${errors?.imagen?.[0] ?? 'Prueba de nuevo o con una imagen más liviana.'}`);
    }

    const detener = (e, mensaje) => {
        e?.preventDefault();
        avisar(mensaje);
        aviso.scrollIntoView({ block: 'center' });
    };

    let subiendo = false;

    // Va después del submit de editor.js, que ya dejó en el campo el texto sin imágenes (o el original)
    form.addEventListener('submit', async (e) => {
        if (subiendo) return e.preventDefault();
        if (quill.getText().trim() === '') return detener(e, 'Falta el texto: escríbelo antes de guardar.');

        const pendientes = vigentes().filter((i) => !i.url);
        if (!pendientes.length) {
            if (cambio()) {
                campo.value = armarContenido(campo.value, repartidas());
            } else if (estado() !== inicial) {
                // Solo cambiaron las imágenes: el texto queda como estaba, sin pasar por Quill
                campo.value = armarContenido(original.texto, repartidas().map((i) => ({ ...i, bloque: trasladar(i.bloque, lineasHasta) })));
            }
            return;
        }

        e.preventDefault();
        subiendo = true;
        avisar();
        const boton = e.submitter ?? form.querySelector('button[type=submit]');
        const rotulo = boton.textContent;
        boton.disabled = true;
        let error = null;
        try {
            for (const [n, item] of pendientes.entries()) {
                boton.textContent = `Subiendo imagen ${n + 1} de ${pendientes.length}…`;
                await subir(item);
            }
        } catch (problemaAlSubir) {
            error = problemaAlSubir;
        }
        boton.textContent = rotulo;
        boton.disabled = false;
        subiendo = false;

        if (error) detener(null, error.message);
        else form.requestSubmit(boton);
    });
}
