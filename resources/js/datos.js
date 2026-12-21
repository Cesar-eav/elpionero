/** Vistas de sección de Data Valparaíso: explorador por año y tablas que se ordenan. Solo se carga en ellas. */
import { iniciarExplorador } from './datos/explorador.js';
import { iniciarEmpleo } from './datos/empleo.js';
import { ordenar } from './datos/cuentas.js';

document.querySelectorAll('[data-explorador]').forEach(iniciarExplorador);
document.querySelectorAll('[data-empleo]').forEach(iniciarEmpleo);

// Tablas ordenables: cada encabezado es un botón; las celdas traen su cifra en data-valor
document.querySelectorAll('table[data-ordenable]').forEach((tabla) => {
    const cuerpo = tabla.tBodies[0];
    const encabezados = [...tabla.tHead.rows[0].cells];

    tabla.querySelectorAll('[data-ordenar]').forEach((boton) => {
        boton.addEventListener('click', () => {
            const columna = Number(boton.dataset.ordenar);
            const th = encabezados[columna];
            // Primera vez: los números de mayor a menor y el texto de la A a la Z
            const esTexto = columna === 0;
            const actual = th.getAttribute('aria-sort');
            const sentido = actual === 'none' ? (esTexto ? 1 : -1) : actual === 'ascending' ? -1 : 1;

            const filas = ordenar([...cuerpo.rows], (fila) => fila.cells[columna].dataset.valor, sentido);
            cuerpo.append(...filas);
            encabezados.forEach((e) => e.setAttribute('aria-sort', 'none'));
            th.setAttribute('aria-sort', sentido === 1 ? 'ascending' : 'descending');
        });
    });
});
