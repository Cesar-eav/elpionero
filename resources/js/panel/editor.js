// <x-panel.editor>: Quill solo con texto.
// Sin imágenes a propósito (Quill 2.x falla al insertarlas cuando pierde el foco): las de Cable a Tierra
// van aparte, en galeria.js.
import Quill from 'quill';
import 'quill/dist/quill.snow.css';
import './editor.css';
import { iniciarPulso } from './pulso.js';

const NOMBRES = {
    bold: 'Negrita', italic: 'Cursiva', underline: 'Subrayado', blockquote: 'Cita', link: 'Enlace', clean: 'Quitar formato',
    ordered: 'Lista numerada', bullet: 'Lista',
};

function iniciarEditor(raiz) {
    const campo = raiz.querySelector('[data-contenido]');
    const contador = raiz.querySelector('[data-contador]');
    const texto = raiz.querySelector('[data-texto]');

    const quill = new Quill(texto, {
        theme: 'snow',
        placeholder: texto.dataset.guia,
        modules: {
            toolbar: [
                [{ header: [2, 3, false] }],
                ['bold', 'italic', 'underline'],
                ['blockquote', { list: 'ordered' }, { list: 'bullet' }],
                ['link'],
                ['clean'],
            ],
            uploader: { mimetypes: [] }, // no pegar fotos dentro del texto
        },
    });

    const etiqueta = raiz.querySelector('label');
    quill.root.setAttribute('role', 'textbox');
    quill.root.setAttribute('aria-multiline', 'true');
    quill.root.setAttribute('aria-labelledby', etiqueta.id);
    etiqueta.addEventListener('click', () => quill.focus());
    raiz.querySelectorAll('.ql-toolbar button').forEach((boton) => {
        const nombre = NOMBRES[boton.value] ?? Object.entries(NOMBRES).find(([clave]) => boton.classList.contains(`ql-${clave}`))?.[1];
        if (nombre) {
            boton.title = nombre;
            boton.setAttribute('aria-label', nombre);
        }
    });
    quill.theme.tooltip.textbox.dataset.link = 'https://…';

    if (texto.dataset.inicial) {
        quill.setContents(quill.clipboard.convert({ html: texto.dataset.inicial }), 'silent');
        quill.history.clear(); // «deshacer» no debe borrar el texto cargado
    }

    const estado = () => JSON.stringify(quill.getContents().ops);
    const inicial = estado();
    const guardado = campo.value;
    const cambio = () => estado() !== inicial;

    // Quill reescribe el HTML al cargarlo (tablas, estilos de Word): sin cambios se envía el original
    const sincronizar = () => {
        if (!cambio()) campo.value = guardado;
        else campo.value = quill.getText().trim() === '' ? '' : quill.root.innerHTML;
    };

    const contar = () => {
        const palabras = quill.getText().trim().split(/\s+/).filter(Boolean).length;
        contador.textContent = `${palabras} ${palabras === 1 ? 'palabra' : 'palabras'}`;
    };
    contar();
    quill.on('text-change', contar);

    campo.form.addEventListener('submit', sincronizar);

    return { quill, campo, cambio };
}

export const editores = [...document.querySelectorAll('[data-editor]')].map(iniciarEditor);

// Avisar antes de salir con algo sin guardar
let otrosCambios = false;
let enviando = false;

const marcar = (e) => {
    if (e.target.form?.querySelector('[data-editor]')) otrosCambios = true;
};
document.addEventListener('input', marcar);
document.addEventListener('change', marcar);
window.addEventListener('submit', (e) => { enviando = !e.defaultPrevented; });
window.addEventListener('beforeunload', (e) => {
    if (!enviando && (otrosCambios || editores.some(({ cambio }) => cambio()))) e.preventDefault();
});

iniciarPulso();
