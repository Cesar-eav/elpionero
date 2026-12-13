/** Panel (/panel) y área de columnistas. El menú lo abre sitio.js, que va en el mismo layout. */
import './panel/confirmar.js';
import './panel/archivos.js';

// Alto visible del menú fijo (una o dos filas): debajo se fijan la barra del editor y el aviso de sesión
const menu = document.querySelector('header');
new ResizeObserver(() => {
    const alto = menu.offsetHeight + parseFloat(getComputedStyle(menu).top);
    document.documentElement.style.setProperty('--menu-fijo', `${alto}px`);
}).observe(menu);

// El editor pesa: se carga solo en las páginas que lo usan.
// En Cable a Tierra lo carga su galería, después de sacar las imágenes del texto.
if (document.querySelector('[data-cable]')) import('./panel/cable.js');
else if (document.querySelector('[data-editor]')) import('./panel/editor.js');
// Lo mismo cropperjs: la foto del columnista y la portada de su columna
if (document.querySelector('[data-recorte]')) import('./panel/recorte.js');
if (document.querySelector('[data-portada]')) import('./panel/portada.js');
