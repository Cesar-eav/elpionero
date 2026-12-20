/**
 * Explorador del presupuesto municipal (datos/paginas/municipio): con los datos que deja el servidor en
 * <script type="application/json" data-datos>, pinta para el año y la vista elegidos las cifras, de dónde vino la
 * plata (con desglose al tocar cada parte) y en qué se gastó. La vista queda en la dirección para compartirla.
 *
 * Para que se entienda qué cambia al apretar un botón: los títulos dicen el año y la medida, cada texto que cambia
 * se marca un momento (.cambio, en sitio.css) y las barras se estiran con transición. Por eso las filas se crean una
 * vez y después solo se actualizan.
 */
import { composicion, convertir, escribirEstado, leerEstado, numero, pesos, porcentaje, variacion } from './cuentas.js';

const crear = (etiqueta, clase = '', texto = '') => {
    const el = document.createElement(etiqueta);
    if (clase) el.className = clase;
    if (texto) el.textContent = texto;
    return el;
};

const BARRA = 'transition-[width] duration-500 ease-out motion-reduce:transition-none';
const ROTULOS = { ingreso: 'Ingresos', gasto: 'Gastos', diferencia: 'Diferencia', propios: 'Recauda ella misma' };
const FRASE = { propios: 'los recaudó ella misma', fcm: 'vinieron del Fondo Común Municipal', transferencias: 'fueron transferencias', otros: 'fueron otros ingresos' };

export function iniciarExplorador(raiz) {
    const datos = JSON.parse(raiz.querySelector('[data-datos]').textContent);
    const colores = JSON.parse(raiz.dataset.colores);
    const form = raiz.querySelector('[data-controles]');
    const anuncio = raiz.querySelector('[data-anuncio]');
    let estado = leerEstado(window.location.search, datos);
    let abierta = null; // parte de los ingresos con el desglose abierto
    let primera = true; // en la primera pintada no se marca nada

    const valor = (miles, ano = estado.ano) => convertir(miles, ano, estado, datos);
    const enPesos = () => (estado.pesos === 'corrientes' ? 'en pesos de cada año' : `en pesos de ${datos.base}`);

    /** Cambia un texto y, si cambió de verdad, lo marca un momento */
    function poner(el, texto) {
        if (el.textContent === texto) return;
        el.textContent = texto;
        if (primera) return;
        el.classList.remove('cambio');
        void el.offsetWidth; // reinicia la animación si ya estaba
        el.classList.add('cambio');
    }

    /** Deja los hijos en el orden de `nodos` sin sacarlos si ya están en ese orden (así no se corta la transición) */
    function ordenar(contenedor, nodos) {
        const iguales = nodos.length === contenedor.children.length && nodos.every((n, i) => contenedor.children[i] === n);
        if (!iguales) contenedor.replaceChildren(...nodos);
    }

    function pintarEncabezados() {
        const { ano, medida } = estado;
        const quien = medida === 'habitante' ? 'por habitante' : 'totales de la Municipalidad';
        // En el año base, «en pesos de ese año» no cambia nada: se dice, para que no parezca que el botón no anda
        const igual = estado.pesos !== 'corrientes' && ano === datos.base
            ? ` En ${ano} son los mismos que los de cada año: elige otro año para ver el ajuste por inflación.` : '';
        poner(raiz.querySelector('[data-viendo]'), `Montos de ${ano}, ${enPesos()}, ${quien}.${igual}`);
        raiz.querySelectorAll('[data-ano]').forEach((el) => poner(el, String(ano)));
        const unidad = `${enPesos()[0].toUpperCase()}${enPesos().slice(1)}${medida === 'habitante' ? ', por habitante' : ''}.`;
        raiz.querySelectorAll('[data-unidad]').forEach((el) => poner(el, unidad));
        raiz.querySelectorAll('[data-cifra]').forEach((el) => poner(el.querySelector('[data-rotulo]'), `${ROTULOS[el.dataset.cifra]} ${ano}`));
    }

    /** Cifra grande: el número va grande y «mil millones», chico al lado (como en el servidor) */
    function cifra(clave, texto, contexto) {
        const el = raiz.querySelector(`[data-cifra="${clave}"]`);
        const [numeroCifra, ...unidadCifra] = texto.split(' ');
        poner(el.querySelector('[data-valor]'), numeroCifra);
        if (clave !== 'propios') poner(el.querySelector('[data-unidad-valor]'), unidadCifra.join(' '));
        if (contexto) poner(el.querySelector('[data-contexto]'), contexto);
    }

    function pintarCifras() {
        const { ano } = estado;
        const ingreso = datos.ingresos.total[ano];
        const gasto = datos.gastos.total[ano];
        const anterior = datos.anos[datos.anos.indexOf(ano) - 1];
        const cambio = (serie) => {
            if (!anterior) return '';
            const v = variacion(valor(serie[anterior], anterior), valor(serie[ano]));
            const real = estado.pesos === 'corrientes' ? '' : ' real';
            return v ? ` ${v}${real} respecto de ${anterior}.` : '';
        };

        // Cada cifra dice su medida: en el celular, la línea «Montos de…» puede haber quedado fuera de la pantalla
        const medida = `${porPersona() ? ', por habitante' : ''}${estado.pesos === 'corrientes' ? '' : `, en pesos de ${datos.base}`}`;
        cifra('ingreso', pesos(valor(ingreso)), `Ingreso total percibido${medida}.${cambio(datos.ingresos.total)}`);
        cifra('gasto', pesos(valor(gasto)), `Gasto total devengado${medida}.${cambio(datos.gastos.total)}`);
        cifra('diferencia', pesos(valor(ingreso) - valor(gasto)), `Ingresos menos gastos${medida}. No es el déficit oficial: ver el glosario.`);
        cifra('propios', numero((datos.ingresos.partes[0].valores[ano] / ingreso) * 100, 1));
    }

    // --- De dónde vino la plata ---------------------------------------------------------------------------
    const barra = raiz.querySelector('[data-barra]');
    const lista = raiz.querySelector('[data-partes]');
    const tramos = new Map();
    const filasPartes = new Map();
    const nombre = (clave) => datos.ingresos.partes.find((p) => p.clave === clave)?.nombre ?? 'Otros ingresos';

    function filaParte(clave) {
        const li = crear('li');
        const boton = crear('button', 'grid w-full grid-cols-[1rem_1fr_auto] items-baseline gap-x-3 py-3 text-left hover:bg-pliego focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-sol');
        boton.type = 'button';
        boton.setAttribute('aria-controls', `desglose-${clave}`);
        const muestra = crear('span', 'h-3 w-3 self-center');
        muestra.style.background = colores[clave];
        const texto = crear('span', 'font-rotulo font-bold leading-snug', nombre(clave));
        const flecha = crear('span', 'menor ml-2 font-normal');
        texto.append(flecha);
        const monto = crear('span', 'text-right font-rotulo text-sm font-bold tabular-nums');
        const parte = crear('span', 'menor block font-normal');
        const cifras = crear('span', 'text-right');
        cifras.append(monto, parte);
        boton.append(muestra, texto, cifras);
        boton.addEventListener('click', () => {
            abierta = abierta === clave ? null : clave;
            pintarIngresos();
        });
        const detalle = crear('div', 'pb-4 pl-7 pr-1');
        detalle.id = `desglose-${clave}`;
        li.append(boton, detalle);
        return { li, boton, flecha, monto, parte, detalle };
    }

    function pintarIngresos() {
        const { ano } = estado;
        const total = datos.ingresos.total[ano];
        const partes = composicion(datos.ingresos.partes.map((p) => ({ clave: p.clave, valor: p.valores[ano] })), total);

        ordenar(barra, partes.map((p) => {
            if (!tramos.has(p.clave)) {
                const tramo = crear('span', `h-full border-r-2 border-papel last:border-r-0 ${BARRA}`);
                tramo.style.background = colores[p.clave];
                tramos.set(p.clave, tramo);
            }
            const tramo = tramos.get(p.clave);
            tramo.style.width = `${p.proporcion * 100}%`;
            return tramo;
        }));

        ordenar(lista, partes.map((p) => {
            if (!filasPartes.has(p.clave)) filasPartes.set(p.clave, filaParte(p.clave));
            const fila = filasPartes.get(p.clave);
            const abiertaAqui = abierta === p.clave;
            fila.boton.setAttribute('aria-expanded', String(abiertaAqui));
            fila.flecha.textContent = abiertaAqui ? '▴' : '▾';
            poner(fila.monto, pesos(valor(p.valor)));
            poner(fila.parte, porcentaje(p.proporcion));
            fila.detalle.hidden = !abiertaAqui;
            if (abiertaAqui) pintarDetalle(fila.detalle, p);
            return fila.li;
        }));

        // «De cada $1.000…»: proporciones del año (no cambian con pesos ni por habitante)
        const milesimas = partes.map((p) => `$${numero(p.proporcion * 1000)} ${FRASE[p.clave]}`);
        poner(raiz.querySelector('[data-de-cada]'),
            `De cada $1.000 que recibió la Municipalidad en ${ano}, ${milesimas.slice(0, -1).join(', ')} y ${milesimas.at(-1)}.`);
    }

    function pintarDetalle(detalle, parte) {
        const { ano } = estado;
        const info = datos.ingresos.partes.find((x) => x.clave === parte.clave);
        detalle.replaceChildren(crear('p', 'leading-snug', info?.explica ?? datos.ingresos.otros));

        if (info?.desglose) {
            const items = info.desglose.map((d) => ({ nombre: d.nombre, valor: d.valores[ano] }));
            const suma = items.reduce((s, i) => s + i.valor, 0);
            if (parte.valor > suma) items.push({ nombre: info.resto, valor: parte.valor - suma, calculado: true });
            const ul = crear('ul', 'mt-3 space-y-1.5');
            items.forEach((i) => {
                const li = crear('li', 'grid grid-cols-[1fr_auto] gap-x-3 font-rotulo text-sm');
                li.append(crear('span', '', i.nombre + (i.calculado ? ' *' : '')),
                    crear('span', 'text-right font-bold tabular-nums', `${pesos(valor(i.valor))} · ${porcentaje(i.valor / parte.valor)}`));
                ul.append(li);
            });
            if (items.some((i) => i.calculado)) ul.append(crear('li', 'menor pt-1', '* Diferencia calculada por El Pionero.'));
            detalle.append(ul);
        }
        if (info?.aporta) {
            const aporte = info.aporta.valores[ano];
            detalle.append(crear('p', 'menor mt-2',
                `Ese año la Municipalidad aportó al Fondo ${pesos(valor(aporte))}: por cada peso que puso, recibió ${numero(parte.valor / aporte, 1)}.`));
        }
    }

    // --- En qué se gastó -----------------------------------------------------------------------------------
    const listaAreas = raiz.querySelector('[data-areas]');
    const filasAreas = new Map();

    function filaArea() {
        const li = crear('li');
        const fila = crear('div', 'flex items-baseline justify-between gap-3 font-rotulo text-sm');
        const izquierda = crear('span', 'min-w-0');
        const nombreArea = crear('span', 'font-bold');
        const parte = crear('span', 'menor ml-2 whitespace-nowrap');
        izquierda.append(nombreArea, parte);
        const monto = crear('span', 'shrink-0 whitespace-nowrap font-bold tabular-nums');
        fila.append(izquierda, monto);
        const pista = crear('div', 'mt-1 h-4 bg-pliego');
        const barraArea = crear('div', `h-full ${BARRA}`);
        pista.append(barraArea);
        li.append(fila, pista);
        return { li, nombreArea, parte, monto, barraArea };
    }

    function pintarGastos() {
        const { ano } = estado;
        const total = datos.gastos.total[ano];
        const areas = datos.gastos.areas.map((a) => ({ nombre: a.nombre, valor: a.valores[ano] })).sort((a, b) => b.valor - a.valor);
        const mayor = areas[0].valor;

        ordenar(listaAreas, areas.map((a, i) => {
            if (!filasAreas.has(a.nombre)) filasAreas.set(a.nombre, filaArea());
            const fila = filasAreas.get(a.nombre);
            fila.nombreArea.textContent = a.nombre;
            poner(fila.parte, porcentaje(a.valor / total));
            poner(fila.monto, pesos(valor(a.valor)));
            fila.barraArea.style.width = `max(${(a.valor / mayor) * 100}%, 2px)`;
            fila.barraArea.style.background = i === 0 ? colores.propios : colores.fcm;
            return fila.li;
        }));

        const salud = datos.salud.valores[ano];
        poner(raiz.querySelector('[data-salud]'), `${datos.salud.nombre} en ${ano}: ${pesos(valor(salud))}${porPersona() ? ' por habitante' : ''}, `
            + `el equivalente al ${porcentaje(salud / total)} del gasto total. Incluye dinero que en otras comunas se anota como aporte del Minsal: ver la nota de salud.`);
    }

    function pintar() {
        pintarEncabezados();
        pintarCifras();
        pintarIngresos();
        pintarGastos();
        if (!primera) {
            const ingreso = raiz.querySelector('[data-cifra="ingreso"] p:nth-of-type(2)').textContent;
            anuncio.textContent = `${raiz.querySelector('[data-viendo]').textContent} Ingresos: ${ingreso}.`;
        }
        primera = false;
    }

    function porPersona() {
        return estado.medida === 'habitante';
    }

    // Controles: reflejan la vista de la dirección y, al cambiar, la guardan en ella
    form.elements.ano.value = String(estado.ano);
    form.elements.pesos.checked = estado.pesos !== 'corrientes';
    form.elements.medida.checked = estado.medida === 'habitante';
    form.addEventListener('change', () => {
        estado = {
            ano: Number(form.elements.ano.value),
            pesos: form.elements.pesos.checked ? datos.base : 'corrientes',
            medida: form.elements.medida.checked ? 'habitante' : 'total',
        };
        history.replaceState(null, '', `${window.location.pathname}${escribirEstado(estado, datos)}${window.location.hash}`);
        pintar();
        centrarAno();
    });
    form.addEventListener('submit', (e) => e.preventDefault());

    form.hidden = false;
    raiz.querySelectorAll('[data-interactivo], [data-con-js]').forEach((el) => { el.hidden = false; });
    pintar();

    centrarAno();
    document.fonts?.ready.then(centrarAno); // con las letras cargadas, los botones cambian de ancho
    sinSaltoAlEnfocar(form.querySelector('[data-anos]'));
}

/**
 * Chrome, al enfocar un año (toque o teclado) con la página bajada, la sube cientos de píxeles: el año va en
 * una fila que se desliza dentro de controles fijos, y calcula mal dónde está. Si el año ya estaba a la vista,
 * se vuelve a donde estaba la página antes de pintar.
 */
function sinSaltoAlEnfocar(fila) {
    if (!fila) return;
    let quieta = window.scrollY;
    window.addEventListener('scroll', () => { quieta = window.scrollY; }, { passive: true });
    fila.addEventListener('focusin', (e) => {
        const antes = quieta;
        const volver = () => {
            const despues = window.scrollY;
            if (Math.abs(despues - antes) < 2) return;
            window.scrollTo({ top: antes, behavior: 'instant' });
            const r = e.target.parentElement.getBoundingClientRect();
            if (r.top < 0 || r.bottom > window.innerHeight) window.scrollTo({ top: despues, behavior: 'instant' });
        };
        volver();
        requestAnimationFrame(volver);
    });
}

/** En el celular los años van en una fila que se desliza: deja el elegido a la vista sin mover la página */
function centrarAno() {
    const fila = document.querySelector('[data-anos]');
    const elegido = fila?.querySelector('input:checked')?.parentElement;
    if (!elegido || fila.scrollWidth <= fila.clientWidth) return;
    const desplazar = elegido.getBoundingClientRect().left - fila.getBoundingClientRect().left - (fila.clientWidth - elegido.offsetWidth) / 2;
    fila.scrollLeft += desplazar;
}
