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
