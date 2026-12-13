// Imágenes dentro del texto de Cable a Tierra. El editor es solo de texto: al abrir se separan las imágenes
// y al guardar se vuelven a poner, cada una después de su bloque (párrafo, subtítulo, ítem de lista o cita).
// Funciones puras, sin DOM: se prueban con `node --test tests/js`.

const CIERRE = '</(?:p|h[1-6]|li|blockquote)>';

const atributo = (etiqueta, nombre) => etiqueta.match(new RegExp(`\\s${nombre}=(["'])(.*?)\\1`, 'i'))?.[2];

/** Separa el texto de las imágenes que van entre bloques. `posicion` es el bloque tras el que aparece, desde 1 */
export function extraerImagenes(html) {
    const imagenes = [];
    let posicion = 0;

    const texto = html.replace(new RegExp(`(${CIERRE})((?:\\s*<img\\b[^>]*>)*)`, 'gi'), (_, cierre, grupo) => {
        posicion++;
        for (const [etiqueta] of grupo.matchAll(/<img\b[^>]*>/gi)) {
            const url = atributo(etiqueta, 'src');
            if (url) imagenes.push({ url, alt: atributo(etiqueta, 'alt') ?? '', posicion });
        }
        return cierre;
    });

    return { texto, imagenes };
}

/**
 * Decide el `bloque` de cada imagen: las que tienen `posicion` la conservan y las demás se reparten parejo
 * en el texto. `null` es «al final». Dentro de un mismo bloque van primero las de posición fija.
 */
export function repartir(imagenes, total) {
    const fijas = imagenes.filter((i) => i.posicion);
    const automaticas = imagenes.filter((i) => !i.posicion);
    const intervalo = Math.floor(total / (automaticas.length + 1)) || 1;

    return [
        ...fijas.map((i) => ({ ...i, bloque: i.posicion <= total ? i.posicion : null })),
        ...automaticas.map((i, n) => ({ ...i, bloque: total ? Math.min((n + 1) * intervalo, total) : null })),
    ];
}

/** Pone las imágenes ya repartidas dentro del texto */
export function armarContenido(texto, imagenes) {
    const etiquetas = (lista) => lista.map(({ url, alt }) => `<img src="${url}" alt="${alt ?? ''}">`).join('');
    const total = trozos(texto).length;
    let bloque = 0;

    return texto.replace(new RegExp(CIERRE, 'gi'), (cierre) => {
        bloque++;
        return cierre + etiquetas(imagenes.filter((i) => i.bloque === bloque));
    }) + etiquetas(imagenes.filter((i) => !i.bloque || i.bloque > total));
}

/** El texto hasta el final de cada bloque: [bloque 1, bloques 1 y 2, …] */
export function trozos(html) {
    return [...html.matchAll(new RegExp(CIERRE, 'gi'))].map((m) => html.slice(0, m.index + m[0].length));
}

/** Cuántos bloques muestra el editor para un Delta de Quill. Las celdas de tabla y el código no cuentan */
export function contarLineas(ops) {
    let lineas = 0;
    for (const { insert, attributes } of ops) {
        if (typeof insert === 'string' && !attributes?.table && !attributes?.['code-block']) lineas += insert.split('\n').length - 1;
    }

    // Quill saca el último salto de línea cuando es de un párrafo corriente
    const ultima = ops.at(-1);
    const cerrada = typeof ultima?.insert === 'string' && ultima.insert.endsWith('\n') && ultima.attributes;

    return ops.length && !cerrada ? lineas + 1 : lineas;
}

/**
 * Pasa un bloque del editor a su equivalente en el texto original, que puede tener otra cantidad (Quill separa
 * los <br>, por ejemplo). `lineasHasta[n]` son las líneas del editor que suma el original hasta su bloque n + 1.
 */
export function trasladar(bloque, lineasHasta) {
    const lineas = lineasHasta.find((n) => n >= bloque);

    return !bloque || lineas === undefined ? null : lineasHasta.lastIndexOf(lineas) + 1;
}
