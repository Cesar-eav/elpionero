/**
 * Explorador de empresas y trabajadores (datos/paginas/trabajo): con los datos que deja el servidor en
 * <script type="application/json" data-datos>, pinta para el año, lo que se cuenta (trabajadores o empresas) y cómo
 * se agrupa (rubro o tamaño) las tres cifras y la lista de mayor a menor. Con «Comparar» suma, bajo cada barra, lo
 * que pesa lo mismo en la región y en el país. La vista queda en la dirección para compartirla.
 *
 * Como en el explorador de Municipio, cada texto que cambia se marca un momento (.cambio) y las filas se crean una
 * vez y después solo se actualizan, para que las barras se estiren con transición.
 */
import { escribirVista, leerVista, numero, participaciones, pesaMas, porcentaje, variacion } from './cuentas.js';

const crear = (etiqueta, clase = '', texto = '') => {
    const el = document.createElement(etiqueta);
    if (clase) el.className = clase;
    if (texto) el.textContent = texto;
    return el;
};

const BARRA = 'transition-[width] duration-500 ease-out motion-reduce:transition-none';
const VISIBLES = 8; // rubros a la vista antes de «Ver todos»
const NOMBRES = {
    trabajadores: { plural: 'trabajadores', titulo: 'Trabajadores' },
    empresas: { plural: 'empresas', titulo: 'Empresas' },
};
const POR = { rubro: 'rubro', tamano: 'tamaño' };

export function iniciarEmpleo(raiz) {
    const datos = JSON.parse(raiz.querySelector('[data-datos]').textContent);
    const colores = JSON.parse(raiz.dataset.colores);
    const form = raiz.querySelector('[data-controles]');
    const anuncio = raiz.querySelector('[data-anuncio]');
    const lista = raiz.querySelector('[data-lista]');
    const verTodo = raiz.querySelector('[data-ver-todo]');
    const opciones = { ano: datos.anos, contar: ['trabajadores', 'empresas'], por: ['rubro', 'tamano'], comparar: ['no', 'si'] };
    let vista = leerVista(window.location.search, opciones);
    let todo = false;
    let primera = true;
    const filas = new Map();

    function poner(el, texto) {
        if (!el || el.textContent === texto) return;
        el.textContent = texto;
        if (primera) return;
        el.classList.remove('cambio');
        void el.offsetWidth;
        el.classList.add('cambio');
    }

    const partes = (territorio, ano = vista.ano) => {
        const v = datos.vistas[vista.por][vista.contar];
        return participaciones(v.categorias, v.valores[territorio][ano]);
    };

    function cifra(clave, rotulo, valor, unidad, contexto) {
        const el = raiz.querySelector(`[data-cifra="${clave}"]`);
        poner(el.querySelector('[data-rotulo]'), rotulo);
        poner(el.querySelector('[data-valor]'), valor);
        poner(el.querySelector('[data-unidad-valor]'), unidad);
        poner(el.querySelector('[data-contexto]'), contexto);
    }

    function pintarCifras(comuna) {
        const { ano, contar, por } = vista;
        const n = NOMBRES[contar];
        const total = comuna.reduce((s, c) => s + c.valor, 0);
        const anterior = datos.anos[datos.anos.indexOf(ano) - 1];
        const antes = anterior ? partes('comuna', anterior).reduce((s, c) => s + c.valor, 0) : null;
        const cambio = antes ? ` ${variacion(antes, total)} respecto de ${anterior}.` : '';
        const quien = contar === 'trabajadores' ? 'Dependientes, informados por empresas con domicilio en la comuna.' : 'Con domicilio tributario en la comuna.';
        cifra('total', `${n.titulo} ${ano}`, numero(total), '', `${quien}${cambio}`);

        const mayor = comuna[0];
        cifra('mayor', por === 'rubro' ? `El rubro con más ${n.plural}` : `El tamaño con más ${n.plural}`,
            numero(mayor.proporcion * 100, 1), '%', `${mayor.nombre}: ${numero(mayor.valor)} de ${numero(total)}.`);

        // «Sin información» no es un rubro ni un tamaño: no se compara
        const pesa = pesaMas(comuna.filter((c) => !c.nombre.startsWith('Sin ')), partes('pais'));
        if (pesa) {
            cifra('pesa', 'Pesa más que en el país', numero(pesa.veces, 1), 'veces',
                `${pesa.nombre}: ${porcentaje(pesa.comuna)} en la comuna, ${porcentaje(pesa.pais)} en el país.`);
        } else {
            cifra('pesa', 'Pesa más que en el país', '—', '', 'Ninguno pesa más que en el país.');
        }
    }

    function fila(nombre) {
        const li = crear('li', 'py-3');
        const cabeza = crear('div', 'flex items-baseline justify-between gap-3 font-rotulo text-sm');
        const nombreEl = crear('span', 'min-w-0 font-bold leading-snug', nombre);
        const cifras = crear('span', 'shrink-0 whitespace-nowrap text-right tabular-nums');
        const valor = crear('span', 'font-bold');
        const parte = crear('span', 'menor ml-2');
        cifras.append(valor, parte);
        cabeza.append(nombreEl, cifras);
        const pista = crear('div', 'mt-1.5 space-y-0.5');
        const barra = (territorio, alto) => {
            const carril = crear('div', `${alto} bg-pliego`);
            const b = crear('div', `h-full ${BARRA}`);
            b.style.background = colores[territorio];
            carril.append(b);
            pista.append(carril);
            return { carril, b };
        };
        const barras = { comuna: barra('comuna', 'h-4'), region: barra('region', 'h-1.5'), pais: barra('pais', 'h-1.5') };
        const otros = crear('p', 'menor mt-1 tabular-nums');
        li.append(cabeza, pista, otros);
        return { li, valor, parte, barras, otros };
    }

    function pintarLista(comuna) {
        const comparar = vista.comparar === 'si';
        const region = new Map(partes('region').map((p) => [p.nombre, p.proporcion]));
        const pais = new Map(partes('pais').map((p) => [p.nombre, p.proporcion]));
        // Sin comparar, la barra más larga es la mayor de la comuna; comparando, la escala es la proporción mayor de los tres
        const tope = comparar ? Math.max(...comuna.map((c) => Math.max(c.proporcion, region.get(c.nombre), pais.get(c.nombre)))) : comuna[0].proporcion;
        const corte = vista.por === 'rubro' && !todo ? VISIBLES : comuna.length;

        const nodos = comuna.slice(0, corte).map((c) => {
            if (!filas.has(c.nombre)) filas.set(c.nombre, fila(c.nombre));
            const f = filas.get(c.nombre);
            poner(f.valor, numero(c.valor));
            poner(f.parte, porcentaje(c.proporcion));
            const ancho = (p) => `max(${tope ? (p / tope) * 100 : 0}%, ${p > 0 ? '2px' : '0px'})`;
            f.barras.comuna.b.style.width = ancho(c.proporcion);
            f.barras.region.b.style.width = ancho(region.get(c.nombre));
            f.barras.pais.b.style.width = ancho(pais.get(c.nombre));
            f.barras.region.carril.hidden = !comparar;
            f.barras.pais.carril.hidden = !comparar;
            f.otros.hidden = !comparar;
            poner(f.otros, `Región ${porcentaje(region.get(c.nombre))} · País ${porcentaje(pais.get(c.nombre))}`);
            return f.li;
        });
        const iguales = nodos.length === lista.children.length && nodos.every((n, i) => lista.children[i] === n);
        if (!iguales) lista.replaceChildren(...nodos);

        verTodo.hidden = vista.por !== 'rubro';
        verTodo.textContent = todo ? `Ver solo los ${VISIBLES} mayores` : `Ver los ${comuna.length} rubros`;
        verTodo.setAttribute('aria-expanded', String(todo));
    }

    function pintar() {
        const { ano, contar, por } = vista;
        const comuna = partes('comuna');
        const comparar = vista.comparar === 'si';
        poner(raiz.querySelector('[data-viendo]'),
            `${NOMBRES[contar].titulo} de ${ano}, por ${POR[por]}${comparar ? ', comparados con la región y el país' : ''}.`);
        pintarCifras(comuna);
        poner(raiz.querySelector('[data-titulo-lista]'), `${NOMBRES[contar].titulo} por ${POR[por]} en ${ano}`);
        poner(raiz.querySelector('[data-explica-lista]'), comparar
            ? 'De mayor a menor en la comuna. Bajo cada barra, lo que pesa lo mismo en la región y en el país: así se ve en qué se parece Valparaíso y en qué no.'
            : `De mayor a menor. El porcentaje es la parte del total de la comuna.${por === 'tamano' ? ' El tamaño es por las ventas de la empresa.' : ''}`);
        raiz.querySelector('[data-leyenda]').hidden = !comparar;
        pintarLista(comuna);
        if (!primera) anuncio.textContent = `${raiz.querySelector('[data-viendo]').textContent} ${raiz.querySelector('[data-cifra="mayor"] [data-contexto]').textContent}`;
        primera = false;
    }

    // Controles: reflejan la vista de la dirección y, al cambiar, la guardan en ella
    form.elements.ano.value = String(vista.ano);
    form.elements.contar.value = vista.contar;
    form.elements.por.value = vista.por;
    form.elements.comparar.checked = vista.comparar === 'si';
    form.addEventListener('change', () => {
        vista = {
            ano: Number(form.elements.ano.value),
            contar: form.elements.contar.value,
            por: form.elements.por.value,
            comparar: form.elements.comparar.checked ? 'si' : 'no',
        };
        history.replaceState(null, '', `${window.location.pathname}${escribirVista(vista, opciones)}${window.location.hash}`);
        pintar();
    });
    form.addEventListener('submit', (e) => e.preventDefault());
    verTodo.addEventListener('click', () => {
        todo = !todo;
        pintar();
    });

    form.hidden = false;
    raiz.querySelectorAll('[data-interactivo], [data-con-js]').forEach((el) => { el.hidden = false; });
    pintar();
}
