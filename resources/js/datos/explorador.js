/**
 * Explorador del presupuesto municipal (datos/paginas/municipio): con los datos que deja el servidor en
 * <script type="application/json" data-datos>, pinta para el año y la vista elegidos las cifras, de dónde viene la
 * plata (con desglose al tocar cada parte) y en qué se gasta. La vista queda en la dirección para compartirla.
 */
import { composicion, convertir, escribirEstado, leerEstado, numero, pesos, porcentaje, variacion } from './cuentas.js';

const crear = (etiqueta, clase = '', texto = '') => {
    const el = document.createElement(etiqueta);
    if (clase) el.className = clase;
    if (texto) el.textContent = texto;
    return el;
};

export function iniciarExplorador(raiz) {
    const datos = JSON.parse(raiz.querySelector('[data-datos]').textContent);
    const colores = JSON.parse(raiz.dataset.colores);
    const form = raiz.querySelector('[data-controles]');
    const anuncio = raiz.querySelector('[data-anuncio]');
    let estado = leerEstado(window.location.search, datos);
    let abierta = null; // parte de los ingresos con el desglose abierto

    const valor = (miles, ano = estado.ano) => convertir(miles, ano, estado, datos);
    const unidad = () => (estado.medida === 'habitante' ? ' por habitante' : '')
        + (estado.pesos === 'corrientes' ? '' : `, en pesos de ${datos.base}`);

    function cifra(clave, texto, contexto) {
        const el = raiz.querySelector(`[data-cifra="${clave}"]`);
        el.querySelector('[data-valor]').textContent = texto;
        if (contexto) el.querySelector('[data-contexto]').textContent = contexto;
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

        cifra('ingreso', pesos(valor(ingreso)), `Ingreso total percibido en ${ano}${unidad()}.${cambio(datos.ingresos.total)}`);
        cifra('gasto', pesos(valor(gasto)), `Gasto total devengado en ${ano}${unidad()}.${cambio(datos.gastos.total)}`);
        cifra('diferencia', pesos(valor(ingreso) - valor(gasto)));
        cifra('propios', numero((datos.ingresos.partes[0].valores[ano] / ingreso) * 100, 1),
            `De sus ingresos de ${ano} (ingresos propios permanentes).`);
    }

    function pintarIngresos() {
        const { ano } = estado;
        const total = datos.ingresos.total[ano];
        const partes = composicion(datos.ingresos.partes.map((p) => ({ clave: p.clave, valor: p.valores[ano] })), total);
        const nombre = (clave) => datos.ingresos.partes.find((p) => p.clave === clave)?.nombre ?? 'Otros ingresos';

        const barra = raiz.querySelector('[data-barra]');
        barra.replaceChildren(...partes.map((p) => {
            const tramo = crear('span', 'h-full border-r-2 border-papel last:border-r-0');
            tramo.style.width = `${p.proporcion * 100}%`;
            tramo.style.background = colores[p.clave];
            return tramo;
        }));

        const lista = raiz.querySelector('[data-partes]');
        lista.replaceChildren(...partes.map((p) => {
            const info = datos.ingresos.partes.find((x) => x.clave === p.clave);
            const li = crear('li');
            const boton = crear('button', 'grid w-full grid-cols-[1rem_1fr_auto] items-baseline gap-x-3 py-3 text-left hover:bg-pliego focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-sol');
            boton.type = 'button';
            boton.setAttribute('aria-expanded', String(abierta === p.clave));
            boton.setAttribute('aria-controls', `desglose-${p.clave}`);
            const muestra = crear('span', 'h-3 w-3 self-center');
            muestra.style.background = colores[p.clave];
            const texto = crear('span', 'font-rotulo font-bold leading-snug');
            texto.append(nombre(p.clave), crear('span', 'menor ml-2 font-normal', abierta === p.clave ? '▴' : '▾'));
            const cifras = crear('span', 'text-right font-rotulo text-sm font-bold tabular-nums');
            cifras.append(pesos(valor(p.valor)), crear('span', 'menor block font-normal', porcentaje(p.proporcion)));
            boton.append(muestra, texto, cifras);
            boton.addEventListener('click', () => {
                abierta = abierta === p.clave ? null : p.clave;
                pintarIngresos();
                lista.querySelector(`[aria-controls="desglose-${p.clave}"]`).focus();
            });

            const detalle = crear('div', 'pb-4 pl-7 pr-1');
            detalle.id = `desglose-${p.clave}`;
            detalle.hidden = abierta !== p.clave;
            detalle.append(crear('p', 'leading-snug', info?.explica ?? datos.ingresos.otros));
            if (info?.desglose) detalle.append(desglose(info, p.valor));
            if (info?.aporta) {
                const aporte = info.aporta.valores[ano];
                detalle.append(crear('p', 'menor mt-2',
                    `Ese año la Municipalidad aportó al Fondo ${pesos(valor(aporte))}: por cada peso que puso, recibió ${numero(p.valor / aporte, 1)}.`));
            }
            li.append(boton, detalle);
            return li;
        }));

        // «De cada $1.000…»: proporciones, no cambian con la vista
        const frase = { propios: 'los recaudó ella misma', fcm: 'vinieron del Fondo Común Municipal', transferencias: 'fueron transferencias', otros: 'fueron otros ingresos' };
        const milesimas = partes.map((p) => `$${numero(p.proporcion * 1000)} ${frase[p.clave]}`);
        raiz.querySelector('[data-de-cada]').textContent = `De cada $1.000 que recibió la Municipalidad en ${ano}, ${milesimas.slice(0, -1).join(', ')} y ${milesimas.at(-1)}.`;
    }

    function desglose(info, totalParte) {
        const { ano } = estado;
        const items = info.desglose.map((d) => ({ nombre: d.nombre, valor: d.valores[ano] }));
        const suma = items.reduce((s, i) => s + i.valor, 0);
        if (totalParte > suma) items.push({ nombre: info.resto, valor: totalParte - suma, calculado: true });
        const ul = crear('ul', 'mt-3 space-y-1.5');
        items.forEach((i) => {
            const li = crear('li', 'grid grid-cols-[1fr_auto] gap-x-3 font-rotulo text-sm');
            li.append(crear('span', '', i.nombre + (i.calculado ? ' *' : '')),
                crear('span', 'text-right font-bold tabular-nums', `${pesos(valor(i.valor))} · ${porcentaje(i.valor / totalParte)}`));
            ul.append(li);
        });
        if (items.some((i) => i.calculado)) {
            const nota = crear('li', 'menor pt-1', '* Diferencia calculada por El Pionero.');
            ul.append(nota);
        }
        return ul;
    }

    function pintarGastos() {
        const { ano } = estado;
        const total = datos.gastos.total[ano];
        const areas = datos.gastos.areas.map((a) => ({ nombre: a.nombre, valor: a.valores[ano] })).sort((a, b) => b.valor - a.valor);
        const mayor = areas[0].valor;
        raiz.querySelector('[data-areas]').replaceChildren(...areas.map((a, i) => {
            const li = crear('li');
            const fila = crear('div', 'flex items-baseline justify-between gap-3 font-rotulo text-sm');
            fila.append(crear('span', 'font-bold', a.nombre), crear('span', 'font-bold tabular-nums', `${pesos(valor(a.valor))} · ${porcentaje(a.valor / total)}`));
            const pista = crear('div', 'mt-1 h-4 bg-pliego');
            const barra = crear('div', 'h-full');
            barra.style.width = `max(${(a.valor / mayor) * 100}%, 2px)`;
            barra.style.background = i === 0 ? colores.propios : colores.fcm;
            pista.append(barra);
            li.append(fila, pista);
            return li;
        }));

        const salud = datos.salud.valores[ano];
        raiz.querySelector('[data-salud]').textContent = `${datos.salud.nombre} en ${ano}: ${pesos(valor(salud))}${unidad()}, `
            + `el equivalente al ${porcentaje(salud / total)} del gasto total. Incluye dinero que en otras comunas se anota como aporte del Minsal: ver la nota de salud.`;
    }

    function pintar(anunciar = false) {
        pintarCifras();
        pintarIngresos();
        pintarGastos();
        if (anunciar) {
            const ingreso = raiz.querySelector('[data-cifra="ingreso"] [data-valor]').textContent;
            anuncio.textContent = `${estado.ano}${unidad()}: ingresos ${ingreso}.`;
        }
    }

    // Controles: reflejan la vista de la dirección y, al cambiar, la guardan en ella
    form.elements.ano.value = String(estado.ano);
    form.elements.pesos.value = String(estado.pesos);
    form.elements.medida.value = estado.medida;
    form.addEventListener('change', () => {
        estado = {
            ano: Number(form.elements.ano.value),
            pesos: form.elements.pesos.value === 'corrientes' ? 'corrientes' : Number(form.elements.pesos.value),
            medida: form.elements.medida.value,
        };
        history.replaceState(null, '', `${window.location.pathname}${escribirEstado(estado, datos)}${window.location.hash}`);
        pintar(true);
    });
    form.addEventListener('submit', (e) => e.preventDefault());

    form.hidden = false;
    raiz.querySelector('[data-interactivo]').hidden = false;
    pintar();
}
