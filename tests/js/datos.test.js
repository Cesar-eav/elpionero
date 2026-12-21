// Correr con: npm test
import assert from 'node:assert/strict';
import { test } from 'node:test';
import { aPesosDe, composicion, convertir, escribirEstado, escribirVista, leerEstado, leerVista, numero, ordenar, participaciones, pesaMas, pesos, porcentaje, porHabitante, variacion } from '../../resources/js/datos/cuentas.js';

const DATOS = {
    anos: [2016, 2024, 2025],
    base: 2025,
    ipc: { 2016: 71.78, 2024: 103.93, 2025: 108.3 },
    poblacion: { 2016: 306031, 2024: 320816, 2025: 321852 },
};

test('lleva montos a pesos del año base con el IPC', () => {
    assert.equal(aPesosDe(100, 100, 108.3), 108.3);
    assert.ok(Math.abs(aPesosDe(60407775, 71.78, 108.3) - 91141850.6) < 1);
    assert.equal(aPesosDe(500, 108.3, 108.3), 500);
});

test('reparte por habitante (miles de pesos → pesos)', () => {
    // Lo mismo que publica SINIM: 139.988.933 M$ ÷ 321.852 personas ≈ $434.948
    assert.equal(Math.round(porHabitante(139988933, 321852)), 434948);
});

test('convierte según la vista', () => {
    const total = { pesos: 'corrientes', medida: 'total' };
    assert.equal(convertir(1000, 2025, total, DATOS), 1_000_000);
    assert.equal(convertir(1000, 2025, { pesos: 2025, medida: 'total' }, DATOS), 1_000_000);
    assert.ok(convertir(1000, 2016, { pesos: 2025, medida: 'total' }, DATOS) > 1_500_000);
    assert.equal(Math.round(convertir(139988933, 2025, { pesos: 'corrientes', medida: 'habitante' }, DATOS)), 434948);
    assert.equal(convertir(null, 2025, total, DATOS), null);
});

test('la composición suma «otros» solo si falta para el total', () => {
    const partes = composicion([{ clave: 'a', valor: 25 }, { clave: 'b', valor: 65 }], 100);
    assert.deepEqual(partes.map((p) => [p.clave, p.valor, p.proporcion]), [['a', 25, 0.25], ['b', 65, 0.65], ['otros', 10, 0.1]]);
    assert.equal(composicion([{ clave: 'a', valor: 100 }], 100).length, 1);
    // Si las partes pasan el total (pasa en otras comunas), no se inventa un «otros» negativo
    assert.equal(composicion([{ clave: 'a', valor: 80 }, { clave: 'b', valor: 40 }], 100).length, 2);
});

test('formatea en castellano de Chile', () => {
    assert.equal(numero(1234567.8), '1.234.568');
    assert.equal(numero(24.81, 1), '24,8');
    assert.equal(pesos(139988933000), '$140 mil millones');
    assert.equal(pesos(549388000), '$549 millones');
    assert.equal(pesos(8382000), '$8,4 millones');
    assert.equal(pesos(434946.2), '$434.946');
    assert.equal(pesos(-4515702000), '−$4,5 mil millones');
    assert.equal(pesos(131235263000), '$131,2 mil millones');
    assert.equal(porcentaje(0.248), '24,8 %');
    assert.equal(porcentaje(0.00006), 'menos de 0,1 %');
    assert.equal(porcentaje(0), '0,0 %');
    assert.equal(variacion(100, 106.7), '+6,7 %');
    assert.equal(variacion(100, 96.9), '−3,1 %');
    assert.equal(variacion(0, 5), null);
});

test('lee y escribe la vista en la dirección', () => {
    assert.deepEqual(leerEstado('', DATOS), { ano: 2025, pesos: 'corrientes', medida: 'total' });
    assert.deepEqual(leerEstado('?ano=2016&pesos=2025&medida=habitante', DATOS), { ano: 2016, pesos: 2025, medida: 'habitante' });
    // Lo que no sirve vuelve a lo de siempre
    assert.deepEqual(leerEstado('?ano=1990&pesos=1999&medida=x', DATOS), { ano: 2025, pesos: 'corrientes', medida: 'total' });
    assert.equal(escribirEstado({ ano: 2025, pesos: 'corrientes', medida: 'total' }, DATOS), '');
    assert.equal(escribirEstado({ ano: 2016, pesos: 2025, medida: 'habitante' }, DATOS), '?ano=2016&pesos=2025&medida=habitante');
});

test('ordena filas por número o por texto', () => {
    const filas = [{ v: '435', n: 'Valparaíso' }, { v: '293', n: 'Concepción' }, { v: '400', n: 'Antofagasta' }];
    assert.deepEqual(ordenar(filas, (f) => f.v).map((f) => f.v), ['293', '400', '435']);
    assert.deepEqual(ordenar(filas, (f) => f.v, -1).map((f) => f.v), ['435', '400', '293']);
    assert.deepEqual(ordenar(filas, (f) => f.n).map((f) => f.n), ['Antofagasta', 'Concepción', 'Valparaíso']);
});

test('reparte el total en proporciones, de mayor a menor', () => {
    const p = participaciones(['A', 'B', 'C', 'D'], [10, 30, 0, 10]);
    assert.deepEqual(p.map((x) => x.nombre), ['B', 'A', 'D', 'C']);
    assert.equal(p[0].proporcion, 0.6);
    assert.equal(p.at(-1).proporcion, 0);
    assert.deepEqual(participaciones(['A'], [0]).map((x) => x.proporcion), [0]);
});

test('encuentra lo que pesa más en la comuna que en el país', () => {
    const comuna = participaciones(['Transporte', 'Comercio', 'Minas'], [18, 80, 2]);
    const pais = participaciones(['Transporte', 'Comercio', 'Minas'], [5, 90, 5]);
    const r = pesaMas(comuna, pais);
    assert.equal(r.nombre, 'Transporte');
    assert.ok(Math.abs(r.veces - 3.6) < 1e-9);
    // Lo que pesa menos del mínimo no cuenta, y si nada pesa más que en el país, no hay
    assert.equal(pesaMas(participaciones(['A', 'B'], [1, 99]), participaciones(['A', 'B'], [0.1, 99.9]), 0.02), null);
});

test('lee y escribe la vista del explorador de empleo en la dirección', () => {
    const opciones = { ano: [2022, 2023, 2024], contar: ['trabajadores', 'empresas'], por: ['rubro', 'tamano'], comparar: ['no', 'si'] };
    assert.deepEqual(leerVista('', opciones), { ano: 2024, contar: 'trabajadores', por: 'rubro', comparar: 'no' });
    assert.deepEqual(leerVista('?ano=2022&por=tamano&contar=otra&comparar=si', opciones), { ano: 2022, contar: 'trabajadores', por: 'tamano', comparar: 'si' });
    assert.equal(escribirVista({ ano: 2024, contar: 'trabajadores', por: 'rubro', comparar: 'no' }, opciones), '');
    assert.equal(escribirVista({ ano: 2023, contar: 'empresas', por: 'rubro', comparar: 'si' }, opciones), '?ano=2023&contar=empresas&comparar=si');
});
