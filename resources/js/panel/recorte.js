// Foto de columnista (data-recorte): recorte cuadrado de un archivo nuevo o de una foto del servidor.
// Al enviar, lo que quede dentro del cuadro reemplaza al archivo del input, así que el servidor
// recibe una foto liviana sin importar cuánto pesaba la original.
import Cropper from 'cropperjs';
import 'cropperjs/dist/cropper.css';

const LADO = 400;

for (const raiz of document.querySelectorAll('[data-recorte]')) preparar(raiz);

function preparar(raiz) {
    const input = raiz.querySelector('input[type=file]');
    const area = raiz.querySelector('[data-area]');
    const imagen = raiz.querySelector('[data-imagen]');
    let cropper = null;
    let url = null;

    function cerrar() {
        cropper?.destroy();
        cropper = null;
        if (url?.startsWith('blob:')) URL.revokeObjectURL(url);
        url = null;
        area.hidden = true;
    }

    function abrir(direccion) {
        cerrar();
        url = direccion;
        area.hidden = false;
        imagen.src = direccion;
        cropper = new Cropper(imagen, { aspectRatio: 1, viewMode: 1, dragMode: 'move', autoCropArea: 0.9 });
    }

    input.addEventListener('change', () => {
        const [archivo] = input.files;
        archivo ? abrir(URL.createObjectURL(archivo)) : cerrar();
    });

    raiz.querySelector('[data-recortar-elegida]')?.addEventListener('click', () => {
        const elegida = raiz.querySelector('input[name=foto_existente]:checked');
        if (!elegida) return;
        input.value = '';
        abrir(elegida.dataset.url);
    });

    // Elegir otra del servidor descarta lo que se estaba recortando
    raiz.addEventListener('change', (e) => {
        if (e.target.name !== 'foto_existente') return;
        input.value = '';
        cerrar();
    });

    raiz.querySelector('[data-quitar]').addEventListener('click', () => {
        input.value = '';
        cerrar();
    });

    // Todo dentro del mismo evento: el navegador arma los datos del formulario después de él
    input.form.addEventListener('submit', () => {
        const lienzo = cropper?.getCroppedCanvas({ width: LADO, height: LADO, fillColor: '#fff', imageSmoothingQuality: 'high' });
        if (!lienzo) return;

        const bytes = Uint8Array.from(atob(lienzo.toDataURL('image/jpeg', 0.9).split(',')[1]), (c) => c.charCodeAt(0));
        const archivos = new DataTransfer();
        archivos.items.add(new File([bytes], 'foto.jpg', { type: 'image/jpeg' }));
        input.files = archivos.files;
    });
}
