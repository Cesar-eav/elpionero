// Portada de la columna (data-portada): al elegir la foto se encuadra en 16:9 y lo que quede dentro
// reemplaza al archivo antes de enviar. El servidor la convierte a WebP (y la recorta al centro si
// este encuadre no alcanzó a hacerse).
import Cropper from 'cropperjs';
import 'cropperjs/dist/cropper.css';

const PROPORCION = 16 / 9;
const ANCHO = 1920;
const ANCHO_NITIDO = 960;

for (const raiz of document.querySelectorAll('[data-portada]')) preparar(raiz);

function preparar(raiz) {
    const input = raiz.querySelector('input[type=file]');
    const area = raiz.querySelector('[data-area]');
    const imagen = raiz.querySelector('[data-imagen]');
    const vista = raiz.querySelector('[data-vista]');
    const nitidez = raiz.querySelector('[data-nitidez]');
    let cropper = null;

    function cerrar() {
        cropper?.destroy();
        cropper = null;
        if (imagen.src.startsWith('blob:')) URL.revokeObjectURL(imagen.src);
        area.hidden = true;
        vista.hidden = false;
    }

    // En el documento: así corre después de archivos.js, que vacía el input si el archivo no sirve
    document.addEventListener('change', (e) => {
        if (e.target !== input) return;
        cerrar();
        const [archivo] = input.files;
        if (!archivo) return;

        area.hidden = false;
        vista.hidden = true;
        imagen.src = URL.createObjectURL(archivo);
        cropper = new Cropper(imagen, {
            aspectRatio: PROPORCION,
            viewMode: 1,
            dragMode: 'move',
            autoCropArea: 1,
            toggleDragModeOnDblclick: false,
            crop: (evento) => { nitidez.hidden = evento.detail.width >= ANCHO_NITIDO; },
        });
    });

    // Al girar, la foto se vuelve a ajustar al espacio y el cuadro a la foto
    function girar() {
        const espacio = cropper.getContainerData();
        cropper.clear();
        cropper.rotate(90);
        const girada = cropper.getCanvasData();
        const escala = Math.min(espacio.width / girada.width, espacio.height / girada.height);
        const [width, height] = [girada.width * escala, girada.height * escala];
        cropper.setCanvasData({ width, left: (espacio.width - width) / 2, top: (espacio.height - height) / 2 });
        cropper.crop();

        const foto = cropper.getCanvasData();
        const ancho = Math.min(foto.width, foto.height * PROPORCION);
        const alto = ancho / PROPORCION;
        cropper.setCropBoxData({ width: ancho, height: alto, left: foto.left + (foto.width - ancho) / 2, top: foto.top + (foto.height - alto) / 2 });
    }

    const acciones = {
        acercar: () => cropper.zoom(0.1),
        alejar: () => cropper.zoom(-0.1),
        girar,
        restablecer: () => cropper.reset(),
    };

    raiz.addEventListener('click', (e) => {
        const accion = e.target.closest('[data-accion]')?.dataset.accion;
        if (accion && cropper?.ready) acciones[accion]();
    });

    // Todo dentro del mismo evento: el navegador arma los datos del formulario después de él
    input.form.addEventListener('submit', () => {
        if (!cropper?.ready) return;

        const ancho = Math.min(ANCHO, Math.round(cropper.getData().width));
        const lienzo = cropper.getCroppedCanvas({ width: ancho, height: Math.round(ancho / PROPORCION), fillColor: '#fff', imageSmoothingQuality: 'high' });
        const [tipo, datos] = lienzo?.toDataURL('image/jpeg', 0.92).split(',') ?? [];
        // Si el navegador no pudo (foto enorme en un celular), sube la original y la recorta el servidor
        if (!tipo?.startsWith('data:image/jpeg') || !datos) return;

        const bytes = Uint8Array.from(atob(datos), (c) => c.charCodeAt(0));
        const archivos = new DataTransfer();
        archivos.items.add(new File([bytes], 'portada.jpg', { type: 'image/jpeg' }));
        input.files = archivos.files;
    });
}
