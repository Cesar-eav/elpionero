// Área del columnista (/escribir): editor Quill solo de texto.
// Sin botón de imagen a propósito (Quill 2.x falla al insertar imágenes cuando pierde el foco).
import Quill from 'quill';
import 'quill/dist/quill.snow.css';

const form = document.querySelector('[data-columna]');

if (form) {
    const campo = form.querySelector('[data-contenido]');
    const contador = form.querySelector('[data-contador]');

    const quill = new Quill(form.querySelector('[data-editor]'), {
        theme: 'snow',
        placeholder: 'Escribe aquí tu columna…',
        modules: {
            toolbar: [
                [{ header: [2, 3, false] }],
                ['bold', 'italic', 'underline'],
                ['blockquote', { list: 'ordered' }, { list: 'bullet' }],
                ['link'],
                ['clean'],
            ],
        },
    });
    quill.root.style.minHeight = '420px';

    if (campo.value) {
        quill.setContents(quill.clipboard.convert({ html: campo.value }), 'silent');
    }

    let cambios = false;
    const contar = () => {
        const palabras = quill.getText().trim().split(/\s+/).filter(Boolean).length;
        contador.textContent = `${palabras} ${palabras === 1 ? 'palabra' : 'palabras'}`;
    };
    contar();

    quill.on('text-change', () => {
        cambios = true;
        contar();
    });
    form.addEventListener('input', () => { cambios = true; });

    window.addEventListener('beforeunload', (e) => {
        if (cambios) {
            e.preventDefault();
            e.returnValue = '';
        }
    });

    form.addEventListener('submit', (e) => {
        campo.value = quill.getText().trim() === '' ? '' : quill.root.innerHTML;

        if (e.submitter?.value === 'enviar' && !confirm('¿Enviar la columna a revisión? Después no podrás editarla, salvo que te la devolvamos con comentarios.')) {
            e.preventDefault();
            return;
        }
        cambios = false;
    });
}
