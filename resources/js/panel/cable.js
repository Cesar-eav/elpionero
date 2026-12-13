// Formularios de Cable a Tierra y de columnas (data-cable): vista previa del video y galería; en Cable a Tierra, además, autores repetibles.
import { iniciarGaleria } from './galeria.js';

function iniciarAutores(raiz) {
    const filas = raiz.querySelector('[data-filas]');
    const plantilla = raiz.querySelector('template');
    const agregar = raiz.querySelector('[data-agregar]');
    let siguiente = Number(raiz.dataset.siguiente);

    const revisar = () => { agregar.hidden = filas.children.length >= Number(raiz.dataset.tope); };
    revisar();

    agregar.addEventListener('click', () => {
        filas.insertAdjacentHTML('beforeend', plantilla.innerHTML.replaceAll('__i__', siguiente++));
        filas.lastElementChild.querySelector('input:not([type=hidden])').focus();
        revisar();
    });

    raiz.addEventListener('click', (e) => {
        const fila = e.target.closest('[data-quitar]')?.closest('[data-fila]');
        if (!fila) return;
        fila.querySelector('input').dispatchEvent(new Event('change', { bubbles: true })); // editor.js avisa antes de salir
        fila.remove();
        revisar();
        agregar.focus();
    });
}

function iniciarVideo(raiz) {
    const campo = raiz.querySelector('input');
    const vista = raiz.querySelector('[data-vista]');
    const aviso = raiz.querySelector('[data-aviso]');
    let actual = null;

    // Las mismas direcciones que reconoce x-pieza
    const mostrar = () => {
        const id = campo.value.match(/(?:youtube\.com\/(?:watch\?v=|embed\/|shorts\/)|youtu\.be\/)([A-Za-z0-9_-]{11})/)?.[1] ?? null;
        aviso.hidden = !!id || !campo.value.trim();
        vista.hidden = !id;
        if (id === actual) return;
        actual = id;
        vista.replaceChildren();
        if (id) {
            const iframe = document.createElement('iframe');
            iframe.src = `https://www.youtube-nocookie.com/embed/${id}`;
            iframe.title = 'Vista previa del video';
            iframe.allowFullscreen = true;
            iframe.className = 'h-full w-full';
            vista.append(iframe);
        }
    };
    campo.addEventListener('input', mostrar);
    mostrar();
}

const form = document.querySelector('[data-cable]');
const autores = form.querySelector('[data-autores]');
if (autores) iniciarAutores(autores);
iniciarVideo(form.querySelector('[data-video]'));
iniciarGaleria(form.querySelector('[data-galeria]'));
