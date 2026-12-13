<?php

namespace App\Support;

use Illuminate\Support\Str;
use Symfony\Component\HtmlSanitizer\HtmlSanitizer;
use Symfony\Component\HtmlSanitizer\HtmlSanitizerConfig;

/**
 * Limpia el HTML de las columnas antes de guardarlo: ahora lo escriben personas externas y las
 * vistas lo imprimen sin escapar. Deja solo el formato de texto que ofrece el editor.
 */
class ContenidoSeguro
{
    public static function limpiar(?string $html): string
    {
        static $sanitizer = null;

        $sanitizer ??= new HtmlSanitizer(
            (new HtmlSanitizerConfig())
                ->allowElement('p', ['class'])
                ->allowElement('br')
                ->allowElement('h2', ['class'])
                ->allowElement('h3', ['class'])
                ->allowElement('h4', ['class'])
                ->allowElement('strong')
                ->allowElement('b')
                ->allowElement('em')
                ->allowElement('i')
                ->allowElement('u')
                ->allowElement('s')
                ->allowElement('ul')
                ->allowElement('ol')
                ->allowElement('li', ['data-list', 'class'])
                ->allowElement('blockquote', ['class'])
                ->allowElement('a', ['href', 'target', 'rel'])
                ->allowElement('img', ['src', 'alt'])
                ->allowElement('figure')
                ->allowElement('figcaption')
                ->allowElement('span', ['class'])
                // Hay textos con tablas y el editor las conserva: sin esto se borrarían con su contenido al editarlos
                ->allowElement('table')
                ->allowElement('thead')
                ->allowElement('tbody')
                ->allowElement('tr')
                ->allowElement('th', ['colspan', 'rowspan'])
                ->allowElement('td', ['colspan', 'rowspan', 'data-row'])
                // No están en la barra del editor, pero al pegar las deja pasar (los div, con el código)
                ->allowElement('sup')
                ->allowElement('sub')
                ->allowElement('code')
                ->allowElement('div')
                ->allowLinkSchemes(['https', 'http', 'mailto'])
                ->allowMediaSchemes(['https', 'http'])
                ->allowRelativeLinks()
                ->allowRelativeMedias()
                ->forceAttribute('a', 'rel', 'noopener noreferrer')
                ->withMaxInputLength(500_000)
        );

        // Lo que no está en la lista se borra con su texto: los títulos pegados se pasan al nivel más cercano
        $html = preg_replace(['~<(/?)h1\b~i', '~<(/?)h[56]\b~i'], ['<$1h2', '<$1h4'], (string) $html);

        return trim($sanitizer->sanitize($html));
    }

    /**
     * ¿Llegó del formulario el mismo texto que ya estaba guardado? Entonces no hay que volver a limpiarlo ni
     * guardarlo: los textos antiguos traen tablas y estilos que se perderían. El navegador envía los saltos
     * de línea como \r\n y Laravel recorta los extremos, así que esas diferencias no cuentan.
     */
    public static function esIgual(?string $nuevo, ?string $guardado): bool
    {
        $normal = fn (?string $html) => Str::trim(str_replace(["\r\n", "\r"], "\n", (string) $html));

        return $normal($nuevo) === $normal($guardado);
    }
}
