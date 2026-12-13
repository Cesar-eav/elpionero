// <x-panel.archivo>: revisa tipo y peso al elegir el archivo, antes de enviar, porque si la validación
// falla en el servidor el navegador pierde lo elegido. Muestra la vista previa de las imágenes.

const MB = 1024 * 1024;

/** ¿Calza el archivo con el atributo accept? («image/*», «image/png», «.pdf») */
export function admitido({ name, type }, acepta) {
    const reglas = acepta.split(',').map((r) => r.trim().toLowerCase()).filter(Boolean);

    return !reglas.length || reglas.some((regla) => {
        if (regla.startsWith('.')) return name.toLowerCase().endsWith(regla);
        if (regla.endsWith('/*')) return type.startsWith(regla.slice(0, -1));
        return type === regla;
    });
}

/** Qué tiene de malo el archivo, o null si se puede subir */
export function problema(archivo, acepta, maximo) {
    if (!admitido(archivo, acepta)) return `«${archivo.name}» no es del tipo que se puede subir aquí. Elige otro.`;
    if (maximo && archivo.size > maximo * MB) {
        const peso = (archivo.size / MB).toLocaleString('es-CL', { maximumFractionDigits: 1 });
        return `«${archivo.name}» pesa ${peso} MB y el máximo es ${maximo} MB. Elige uno más liviano.`;
    }
    return null;
}

function vistaPrevia(archivo) {
    if (!archivo.type.startsWith('image/')) {
        const p = document.createElement('p');
        p.className = 'break-all font-semibold';
        p.textContent = archivo.name;
        return p;
    }
    const img = document.createElement('img');
    img.src = URL.createObjectURL(archivo);
    img.alt = 'Imagen elegida';
    img.className = 'max-h-56 w-auto max-w-full border border-filete bg-pliego';
    img.onload = () => URL.revokeObjectURL(img.src);
    return img;
}

// En el documento y no en cada campo, para que sirva también en los que se agregan después
const originales = new WeakMap();

document.addEventListener('change', (e) => {
    const raiz = e.target.matches('input[type=file]') && e.target.closest('[data-archivo]');
    if (!raiz) return;

    const vista = raiz.querySelector('[data-vista]');
    const aviso = raiz.querySelector('[data-aviso]');
    if (!originales.has(raiz)) originales.set(raiz, [...vista.childNodes]);

    const [archivo] = e.target.files;
    const error = archivo ? problema(archivo, e.target.accept, Number(e.target.dataset.maximo)) : null;

    aviso.textContent = error ?? '';
    aviso.hidden = !error;
    if (error) e.target.value = '';
    vista.replaceChildren(...(archivo && !error ? [vistaPrevia(archivo)] : originales.get(raiz)));
});
