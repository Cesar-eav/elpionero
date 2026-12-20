/** Sitio público: menú, buscador y compartir. Sin librerías: lo del panel va en panel.js. */

// Alto real del menú fijo (el de la portada es más alto que el de las demás páginas): lo que se fija debajo usa
// --menu-fijo. El valor de sitio.css queda de respaldo. En el panel lo mide panel.js (su <header> no es `contents`).
const partesMenu = [...document.querySelectorAll('header.contents > div')];
if (partesMenu.length) {
    const medirMenu = () => {
        const fijo = partesMenu.find((d) => d.offsetHeight && getComputedStyle(d).position === 'sticky');
        if (fijo) document.documentElement.style.setProperty('--menu-fijo', `${fijo.offsetHeight}px`);
    };
    const observador = new ResizeObserver(medirMenu);
    partesMenu.forEach((d) => observador.observe(d));
}

// Botones que muestran u ocultan un panel: <button aria-controls="id" aria-expanded="false" data-alterna>
const botones = [...document.querySelectorAll('[data-alterna]')];
const panel = (boton) => document.getElementById(boton.getAttribute('aria-controls'));

function alternar(boton, abrir) {
    boton.setAttribute('aria-expanded', String(abrir));
    panel(boton).hidden = !abrir;
}

const cerrarOtros = (menos) => botones.filter((b) => b !== menos && b.getAttribute('aria-expanded') === 'true')
    .forEach((b) => alternar(b, false));

botones.forEach((boton) => {
    boton.addEventListener('click', () => {
        const abrir = boton.getAttribute('aria-expanded') !== 'true';
        cerrarOtros(boton);
        alternar(boton, abrir);
        // Solo el buscador: en el menú del celular el foco levantaría el teclado encima de las opciones
        if (abrir && panel(boton).id === 'buscador') panel(boton).querySelector('input').focus({ preventScroll: true });
    });
});

document.addEventListener('keydown', (e) => {
    const abierto = e.key === 'Escape' && botones.find((b) => b.getAttribute('aria-expanded') === 'true');
    if (abierto) {
        alternar(abierto, false);
        abierto.focus();
    }
});

document.addEventListener('click', (e) => {
    const dentro = botones.some((b) => b.contains(e.target) || panel(b).contains(e.target));
    if (!dentro) cerrarOtros(null);
});

// Compartir: copiar el enlace
document.querySelectorAll('[data-copiar]').forEach((boton) => {
    const texto = boton.querySelector('[data-texto]');
    const original = texto.textContent;

    boton.addEventListener('click', async () => {
        try {
            await navigator.clipboard.writeText(boton.dataset.copiar);
            texto.textContent = 'Enlace copiado';
        } catch {
            window.prompt('Copia el enlace:', boton.dataset.copiar);
        }
        setTimeout(() => { texto.textContent = original; }, 2500);
    });
});
