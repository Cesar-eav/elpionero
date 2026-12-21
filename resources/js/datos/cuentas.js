/**
 * Cuentas del explorador de Data Valparaíso, sin DOM (se prueban con `npm test`). Los montos llegan como los
 * publica SINIM, en miles de pesos (M$); todo lo que aquí se calcula se declara como cálculo en la página.
 */

/** Monto de un año llevado a pesos de `base` con el IPC promedio anual: monto × IPC(base) ÷ IPC(año) */
export function aPesosDe(monto, ipcAno, ipcBase) {
    return monto * (ipcBase / ipcAno);
}

/** Miles de pesos repartidos por persona → pesos por habitante */
export function porHabitante(miles, poblacion) {
    return (miles * 1000) / poblacion;
}

/** Valor de un año según la vista: { pesos: 'corrientes' | año base, medida: 'total' | 'habitante' } */
export function convertir(miles, ano, vista, datos) {
    if (miles == null) return null;
    let valor = miles;
    if (vista.pesos !== 'corrientes') valor = aPesosDe(valor, datos.ipc[ano], datos.ipc[vista.pesos]);
    return vista.medida === 'habitante' ? porHabitante(valor, datos.poblacion[ano]) : valor * 1000;
}

/**
 * Partes de un total con su proporción; si las partes no llegan al total, suma «otros» con la diferencia.
 * @param {{clave: string, valor: number}[]} partes
 */
export function composicion(partes, total, otros = 'otros') {
    const suma = partes.reduce((s, p) => s + p.valor, 0);
    const todas = suma < total ? [...partes, { clave: otros, valor: total - suma }] : partes;
    return todas.map((p) => ({ ...p, proporcion: total ? p.valor / total : 0 }));
}

/** 1234567,8 → «1.234.568» (formato chileno) */
export function numero(valor, decimales = 0) {
    return new Intl.NumberFormat('es-CL', { minimumFractionDigits: decimales, maximumFractionDigits: decimales }).format(valor);
}

/** Pesos en palabras: «$140 mil millones», «$549 millones», «$8,4 millones», «$434.948» */
export function pesos(valor) {
    const signo = valor < 0 ? '−' : '';
    const abs = Math.abs(valor);
    if (abs >= 1e9) return `${signo}$${numero(abs / 1e9, 1).replace(/,0$/, '')} mil millones`;
    if (abs >= 1e8) return `${signo}$${numero(abs / 1e6)} millones`;
    if (abs >= 1e6) return `${signo}$${numero(abs / 1e6, 1).replace(/,0$/, '')} millones`;
    return `${signo}$${numero(abs)}`;
}

/** «24,8 %»; si es mayor que cero pero se redondea a cero, «menos de 0,1 %» */
export function porcentaje(proporcion, decimales = 1) {
    const minimo = 10 ** -decimales;
    if (proporcion > 0 && proporcion * 100 < minimo / 2) return `menos de ${numero(minimo, decimales)} %`;
    return `${numero(proporcion * 100, decimales)} %`;
}

/** Variación porcentual con signo: «+6,7 %», «−3,1 %»; null si no hay con qué comparar */
export function variacion(desde, hasta) {
    if (!desde) return null;
    const v = ((hasta - desde) / Math.abs(desde)) * 100;
    const texto = numero(Math.abs(v), 1);
    if (Number(texto.replace(',', '.')) === 0) return '0,0 %';
    return `${v > 0 ? '+' : '−'}${texto} %`;
}

/** Vista pedida en la dirección (?ano=2024&pesos=2025&medida=habitante), con valores por defecto si no sirve */
export function leerEstado(buscar, datos) {
    const p = new URLSearchParams(buscar);
    const ano = Number(p.get('ano'));
    const pesosPedidos = p.get('pesos');
    return {
        ano: datos.anos.includes(ano) ? ano : datos.anos[datos.anos.length - 1],
        pesos: pesosPedidos === String(datos.base) ? datos.base : 'corrientes',
        medida: p.get('medida') === 'habitante' ? 'habitante' : 'total',
    };
}

/** La vista como dirección, sin lo que va por defecto (así el enlace de la portada queda limpio) */
export function escribirEstado(estado, datos) {
    const p = new URLSearchParams();
    if (estado.ano !== datos.anos[datos.anos.length - 1]) p.set('ano', estado.ano);
    if (estado.pesos !== 'corrientes') p.set('pesos', estado.pesos);
    if (estado.medida !== 'total') p.set('medida', estado.medida);
    const texto = p.toString();
    return texto ? `?${texto}` : '';
}

/** Orden de filas de una tabla: por número si ambos lo son, si no alfabético; `sentido` 1 o −1 */
export function ordenar(filas, valor, sentido = 1) {
    return [...filas].sort((a, b) => {
        const x = valor(a);
        const y = valor(b);
        const nx = Number(x);
        const ny = Number(y);
        const r = x !== '' && y !== '' && !Number.isNaN(nx) && !Number.isNaN(ny) ? nx - ny : String(x).localeCompare(String(y), 'es');
        return r * sentido;
    });
}

// --- Explorador de empresas y trabajadores (datos/paginas/trabajo) ----------------------------------------------

/**
 * Cuánto pesa cada categoría en el total (cálculo de El Pionero), de mayor a menor; a igual valor, el orden de la fuente.
 * @param {string[]} categorias
 * @param {number[]} valores
 */
export function participaciones(categorias, valores) {
    const total = valores.reduce((s, v) => s + v, 0);
    return categorias
        .map((nombre, i) => ({ nombre, valor: valores[i], proporcion: total ? valores[i] / total : 0, orden: i }))
        .sort((a, b) => b.valor - a.valor || a.orden - b.orden);
}

/**
 * La categoría que más pesa en la comuna comparada con el país (proporción comuna ÷ proporción país), entre las que
 * son al menos `minimo` del total de la comuna (así un rubro chiquito no gana por azar). null si ninguna pesa más.
 */
export function pesaMas(comuna, pais, minimo = 0.02) {
    const enPais = new Map(pais.map((p) => [p.nombre, p.proporcion]));
    const candidatas = comuna
        .filter((c) => c.proporcion >= minimo && enPais.get(c.nombre) > 0)
        .map((c) => ({ nombre: c.nombre, comuna: c.proporcion, pais: enPais.get(c.nombre), veces: c.proporcion / enPais.get(c.nombre) }))
        .sort((a, b) => b.veces - a.veces);
    return candidatas[0]?.veces > 1 ? candidatas[0] : null;
}

/**
 * Vista pedida en la dirección según las opciones de cada control ({ano: [2022, 2023, 2024], por: ['rubro', 'tamano']…}).
 * Por defecto, el último año y la primera opción de lo demás.
 */
export function leerVista(buscar, opciones) {
    const p = new URLSearchParams(buscar);
    return Object.fromEntries(Object.entries(opciones).map(([clave, valores]) => {
        const pedido = valores.find((v) => String(v) === p.get(clave));
        const porDefecto = clave === 'ano' ? valores[valores.length - 1] : valores[0];
        return [clave, pedido ?? porDefecto];
    }));
}

/** La vista como dirección, sin lo que va por defecto */
export function escribirVista(vista, opciones) {
    const porDefecto = leerVista('', opciones);
    const p = new URLSearchParams();
    Object.keys(opciones).forEach((clave) => {
        if (vista[clave] !== porDefecto[clave]) p.set(clave, vista[clave]);
    });
    const texto = p.toString();
    return texto ? `?${texto}` : '';
}
