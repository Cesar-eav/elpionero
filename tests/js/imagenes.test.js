// Correr con: node --test tests/js
import assert from 'node:assert/strict';
import { test } from 'node:test';
import { armarContenido, contarLineas, extraerImagenes, repartir, trasladar, trozos } from '../../resources/js/panel/imagenes.js';

const TEXTO = '<h2>Uno</h2><p>Dos</p><ul><li>Tres</li><li>Cuatro</li></ul><blockquote>Cinco</blockquote><p>Seis</p>';
const img = (url, alt = '') => `<img src="${url}" alt="${alt}">`;
const bloques = (imagenes, total) => repartir(imagenes, total).map((i) => i.bloque);

test('separa las imágenes del texto con su posición', () => {
    const html = TEXTO.replace('</h2>', `</h2>${img('/a.jpg')}`)
        .replace('</blockquote>', '</blockquote>\n<img src="/b.jpg" alt="Un &quot;ascensor&quot;" style="display:block;"> <img src=\'/c.jpg\'>');

    assert.deepEqual(extraerImagenes(html), {
        texto: TEXTO,
        imagenes: [{ url: '/a.jpg', alt: '', posicion: 1 }, { url: '/b.jpg', alt: 'Un &quot;ascensor&quot;', posicion: 5 }, { url: '/c.jpg', alt: '', posicion: 5 }],
    });
});

test('abrir y armar deja las imágenes donde estaban', () => {
    const html = `<p>Uno</p>${img('/a.jpg')}${img('/b.jpg', 'Puerto')}<ol><li>Dos</li>${img('/c.jpg')}</ol><p>Tres</p>\n<p>Cuatro</p>${img('/d.jpg')}`;
    const { texto, imagenes } = extraerImagenes(html);

    assert.equal(armarContenido(texto, repartir(imagenes, trozos(texto).length)), html);
});

test('un texto sin imágenes, con tablas o vacío no cambia', () => {
    for (const html of ['', 'suelto', '<p style="color:red">Uno <br> dos</p>\n<table><tr><td>Celda</td></tr></table>', `<p>${img('/dentro.jpg')}</p>`]) {
        assert.deepEqual(extraerImagenes(html), { texto: html, imagenes: [] });
        assert.equal(armarContenido(html, []), html);
    }
});

test('reparte parejo las automáticas y respeta las fijas', () => {
    assert.deepEqual(bloques([{}, {}], 9), [3, 6]);
    assert.deepEqual(bloques([{}, {}, {}], 2), [1, 2, 2]);
    assert.deepEqual(bloques([{}, { posicion: 2 }, { posicion: 8 }], 4), [2, null, 2]);
    assert.deepEqual(bloques([{}], 0), [null]);
});

test('las que no tienen párrafo van al final', () => {
    assert.equal(armarContenido('<p>Uno</p>', [{ url: '/a.jpg', bloque: null }, { url: '/b.jpg', bloque: 1 }, { url: '/c.jpg', bloque: 7 }]),
        `<p>Uno</p>${img('/b.jpg')}${img('/a.jpg')}${img('/c.jpg')}`);
});

test('cuenta las líneas del editor', () => {
    assert.equal(contarLineas([]), 0);
    assert.equal(contarLineas([{ insert: 'Uno\nDos' }]), 2);
    assert.equal(contarLineas([{ insert: 'Uno\nDos' }, { insert: '\n', attributes: { header: 2 } }]), 2);
    assert.equal(contarLineas([{ insert: 'Uno\n' }, { insert: { image: '/a.jpg' } }]), 2);
    assert.equal(contarLineas([{ insert: 'Uno\nCelda' }, { insert: '\n', attributes: { table: 'row-1' } }]), 1);
});

test('traslada un bloque del editor al texto original', () => {
    // El segundo párrafo original tiene un <br>: en el editor son dos líneas
    const lineasHasta = [1, 3, 4, 4];

    assert.deepEqual([1, 2, 3, 4, 5, null].map((b) => trasladar(b, lineasHasta)), [1, 2, 2, 4, null, null]);
});
