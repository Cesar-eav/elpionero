/** Panel (/panel) y área de columnistas. El menú lo abre sitio.js, que va en el mismo layout. */
import './panel/confirmar.js';
import './panel/archivos.js';

// El editor pesa: se carga solo en las páginas que lo usan.
// En Cable a Tierra lo carga su galería, después de sacar las imágenes del texto.
if (document.querySelector('[data-cable]')) import('./panel/cable.js');
else if (document.querySelector('[data-editor]')) import('./panel/editor.js');
// Lo mismo cropperjs: solo el formulario de columnistas
if (document.querySelector('[data-recorte]')) import('./panel/recorte.js');
