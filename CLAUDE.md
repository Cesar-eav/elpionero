# El Pionero de Valparaíso — Guía de Proyecto para Claude

«La revista del Puerto»: revista de **columnas** (no un portal de noticias) con una causa, que Valparaíso se vuelva a levantar. **Laravel 12 (PHP 8.2) + Blade + Tailwind CSS 3**. Sin Vue ni API: sitio, panel y área de columnistas son vistas Blade con formularios normales y JS solo donde hace falta.

## Stack y comandos

- Vite 6 (`laravel-vite-plugin`). Entradas: `resources/css/sitio.css`, `resources/js/sitio.js` (todas las páginas) y `resources/js/panel.js` (además, `/panel` y `/escribir`).
- Tailwind 3 + `@tailwindcss/forms` + `typography`. Editor Quill 2, recorte `cropperjs` (ambos se cargan solo donde se usan).
- Auth: Laravel Breeze (vistas propias en castellano). Comentarios: `lakm/laravel-comments`. Validación en castellano: `lang/es/validation.php` (agregar ahí reglas y atributos de cada formulario nuevo).

```bash
php artisan test          # SQLite en memoria (nunca la base real)
npm run build
npm test                  # JS puro (tests/js); `php artisan test` no lo corre
php artisan route:clear   # tras cambiar rutas (también view:clear, config:clear)
php artisan migrate
```

La base local tiene datos reales: con tinker, solo lectura.

## Producción / Deploy

cPanel (cuenta `cla72254`), app en `~/elpionerodv` siguiendo `origin/main`; `~/public_html` es symlink a `public/`. Deploy: `git push` y en cPanel `~/elpionerodv/scripts/deploy.sh` (`--simular` para ver qué haría). Detalle y pendientes en `docs/DEPLOY.md`.

- `storage/app/public` (imágenes y PDF subidos) **no se versiona**: vive en el servidor.
- Composer en el servidor: `php ~/composer.phar`; Node 20 en `/opt/alt/alt-nodejs20/root/usr/bin` (el build se compila allá).

## Modelos

| Modelo (tabla) | Campos destacados |
|---|---|
| `Revista` | fecha_publicacion, descripcion (= tema del número), portada, **numero** (null = especial), edicion, **pdf**, tema_id, **publicada**, **cierre_columnas**; `convocados` (pivot `columnista_revista`) |
| `Articulo` | **revista_id null = tema libre**, columnista_id, **tema_id null = hereda el de la revista**, **estado**, nota_editor, enviada_at, aprobada_at, resumen, imagen, imagen_desktop, video_youtube; `coautores` (pivot `articulo_coautor`: firman además de `columnista`; usar `firmas()` y `firmadasPor()`) |
| `Columnista` | user_id, nombre, email, foto, bio |
| `SolicitudColumnista` (solicitudes_columnista) | nombre, correo, whatsapp, sobre_mi, tema_propuesto, estado, columnista_id |
| `CableATierra` (cable_a_tierra) | Notas de El Pionero (las columnas sueltas de columnistas van en `Articulo`, tema libre). **autores** (json `[{nombre, oficio, foto}]`; null = firma El Pionero), autor (derivado), resumen, contenido, imagen, imagen_desktop, video_youtube, tema_id, **publicado** |
| `Editorial`, `Entrevista`, `Noticia` | titulo, slug, contenido/cuerpo, fecha e imágenes; `Entrevista.ideas_clave` (json, hasta 3; null = sin recuadro, prop `claves` de `pieza`) |
| `Tema` | nombre, slug, descripcion, orden |
| `Denuncia` | nombre, descripcion, ubicacion, imagen1-4, estado; **enlaza por slug** (en el panel: `{denuncia:id}`) |
| `Suscriptor`, `Contacto`, `PdfTracking` | — |
| `User` | rol `admin` \| `columnista`; `hasOne(Columnista)` |
| `Atractivo`, `Categoria` | Sin uso desde que La Brújula pasó a Pindoor: **no borrar tablas, modelos ni migraciones** |

## Panel del equipo (`/panel`)

- `routes/panel.php` (grupo `auth` + `admin`, nombres `panel.*`), controladores en `Controllers/Panel/`, vistas en `resources/views/panel/{seccion}/` (`index` y un solo `form` para crear y editar).
- Secciones: inicio, columnas (el `show` es la pantalla de revisión), revistas, temas, cable-a-tierra, editoriales, entrevistas, noticias, columnistas, solicitudes, denuncias, suscriptores, limpiador. El menú sale de `App\Support\Panel`: el listado se llama `panel.{seccion}.index`.
- Layout `<x-panel>` y componentes `x-panel.*` (area, selector, archivo, editor, estado, filtros, borrar, grupo); filas con `panel/_acciones`. También lo usan `/escribir` y `/profile`.
- `x-panel.area/selector/editor` aplican `old()` por dentro; `x-campo` no (pasar `:value="old(...)"`).
- `x-panel.borrar` va **fuera** del formulario de edición. `maximo` de `x-panel.archivo` va en MB y debe calzar con la validación.
- Filtros por GET y paginación con `withQueryString()`. Test de cada sección en `tests/Feature/Panel/`.
- `/dashboard-vue/...` redirige a `/panel/...` (avisos antiguos de Telegram).

Cuidados:
- **No alterar textos viejos**: Quill reescribe el HTML al cargarlo. Guardar el texto solo si `! ContenidoSeguro::esIgual($nuevo, $guardado)` (trait `Panel\Concerns\GuardaPublicaciones`).
- `ContenidoSeguro::limpiar()` pasa h1 a h2 y h5-h6 a h4; **lo que no está en su lista lo borra con su texto** (si el editor suma un formato, agregarlo ahí).
- **Enlaces**: slug único con `App\Support\Slug::unico`; sin cambio de título, el enlace se mantiene.
- Los formularios con editor consultan `/pulso` cada 10 minutos para que no venza la sesión.
- **Cable a Tierra y columnas** (`data-cable`, `panel/_portada` y `panel/_galeria`): Quill 2 falla al insertar imágenes (`getSelection()` sin foco), así que las imágenes van aparte: `js/panel/galeria.js` las saca del texto antes de cargar el editor (por eso ahí `panel.js` no carga `editor.js`) y al enviar las sube y arma el HTML (funciones puras en `imagenes.js`).
- Revistas: los convocados solo se sincronizan si llega `convocados_enviado=1`; a los nuevos con cuenta se les avisa por correo. No se borran revistas ni columnistas con columnas.

## Sitio público

Todas las páginas usan `<x-sitio>` (props `titulo`, `descripcion`, `imagen`, `tipo`, `canonica`, `datos` JSON-LD, `noIndexar`, `medir` false = sin Clarity; slot `cabeza`, `@stack('final')`). **No copiar un `<head>` en cada vista.**

| Componente | Uso |
|---|---|
| `cabecera` / `pie` | Menú y pie |
| `encabezado` / `portadilla` | Título de una página de listado |
| `pieza` | Lectura: columna, Cable a Tierra, editorial y entrevista |
| `tarjeta-columna` / `entrada` | Ítem de listado: columna / lo demás |
| `portada` | Portada de un número (tipográfica si no hay imagen) |
| `acceso` / `campo` | Entrar, recuperar contraseña y bienvenida (sin Clarity: la dirección trae el token) / campo con etiqueta y error |
| `retrato`, `compartir`, `suscripcion`, `paginacion`, `icono` | Piezas chicas |

Apoyo en PHP:
- Los Cable a Tierra que firmaban personas pasaron a columnas (`php artisan elpionero:cables-a-columnas`, con `--simular`); `/cable-a-tierra/{slug}` redirige (301) a `/articulo/{slug}`. **Mantenerlo.**
- Trait `App\Models\Concerns\EsColumna` (`Articulo`, `CableATierra`): `enlace()`, `fecha()`, `firmas()`, `extracto()`, `minutosLectura()`, `temaEfectivo()`.
- `App\Support\Columnas`: lista única por fecha de columnas de revista + Cable a Tierra, solo lo publicado. **Usarla para cualquier listado nuevo.**
- `App\Support\Buscador`: búsqueda sin tildes, solo en lo publicado.
- `App\Support\Imagen` + `/img/{tamano}/{ruta}`: copias WebP en `derivadas/`; si falla, sirve la original. No enlazar fotos originales en listados.

Secciones: `/`, `/columnas` (`?tema=`), `/temas`, `/tema/{slug}`, `/firmas`, `/columnista/{id}` (nunca mostrar su correo), `/noticias`, `/revistas-lista`, `/revista/{slug}`, `/editoriales`, `/entrevistas`, `/cable-a-tierra`, `/denuncias`, `/buscar`. Las columnas van primero; Notas y Denuncias en segundo plano.

### Estética: «la portada impresa, hecha web»
- Tokens en `tailwind.config.js`: `tinta`, `papel`, `pliego`, `filete`, `gris`, `rojo` (`#fc5648`, filetes y sobre negro), `rojo-texto` (texto sobre claro), `sol` (solo sobre negro), `verde` (solo Apóyanos).
- Letras (`@fontsource`): `font-gotica` (solo cabecera y pie), `font-lectura`, `font-rotulo`.
- Sin sombras, esquinas redondeadas, degradados ni emojis: se separa con filetes y espacio. Contraste mínimo 4,5:1. El panel usa el mismo diseño en versión compacta.
- **Sin publicidad** (la que había era falsa, AdSense incluido). Lo vigila `SitioPublicoTest`.

### Menú fijo
El menú queda fijo al bajar (sitio y panel). Lo que se fije debajo usa `top: var(--menu-fijo)` (en `sitio.css`; en el panel lo mide `panel.js`) y un `z-index` menor que 40. No poner `overflow-hidden` en `body`: lo soltaría.

### Archivos (disco `public`)
Rutas guardadas relativas (sin `/storage/`). Carpetas: `portadas/`, `Ediciones/` (PDF), `columnas/`, `cable-a-tierra/` (+ `contenido/`, `autores/`; también los usan las columnas que vinieron de ahí), `columnistas/`, `entrevistas/`, `noticias/`, `derivadas/`.

PDF de cada número: `revistas.pdf` es el nombre del archivo en `Ediciones/`; se enlaza con `Revista::enlacePdf('view'|'download')`, que pasa por `/pdf/...` para contar descargas.

## Data Valparaíso (`/data-valparaiso`)

- La ciudad en cifras: un JSON por indicador en `resources/data/valparaiso/` (fuente, URL y fecha obligatorias), sin base ni panel. `App\Support\Datos` (lectura, secciones, CSV) y `App\Support\Grafico` (escalas, formato chileno, colores).
- Gráficos en el servidor, sin librería: `x-datos.lineas` (SVG + HTML encima) y `x-datos.barras` (HTML), con tabla y CSV. Valparaíso en rojo; región y país en tinta y gris, con trazo punteado.
- Textos por sección en `resources/views/datos/secciones/` (leen las cifras de los JSON: revisar que sigan siendo ciertos). Columnas relacionadas por tema en `Datos::SECCIONES`.
- Actualizar: `php artisan datos:bcn {año}` y la guía `docs/DATOS.md`. **No inventar ni recalcular cifras** en los JSON; lo derivado (pesos de un año, por habitante) se calcula al mostrar y se declara.
- **Vista propia por sección** en `/data-valparaiso/{seccion}` si existe `datos/paginas/{seccion}.blade.php` (si no, 301 al ancla). Usan `<x-datos.pagina>` y, si son interactivas, `resources/js/datos.js` (explorador y tablas ordenables, funciones puras en `js/datos/cuentas.js`). Hechas: `municipio` (datos del explorador en `App\Support\Presupuesto`) y `trabajo` (en `App\Support\Empleo`).

## Columnistas: escriben y envían a revisión

- **Sin registro abierto** (no hay `/register`); el admin entra por `/login`. «Quiero escribir» (`<x-quiero-escribir>`) → `solicitudes_columnista` + aviso por Telegram (`App\Support\Telegram`).
- **Invitación**: `App\Support\Columnistas::invitar()` crea el `User` (rol columnista), lo vincula y manda `InvitacionColumnista` con `/bienvenida/{token}` (broker `invitaciones`, 7 días). Al definir contraseña se marca `email_verified_at` (= «activo»).
- **Cuenta sin correo** (pruebas o si el correo no llega): `php artisan columnista:cuenta correo "Nombre"` la crea y muestra la contraseña.
- **Roles**: middlewares `admin` (`EsAdmin`) y `columnista` (`EsColumnista`, exige ficha vinculada). `User::inicio()` decide adónde va tras el login.
- **Estados** (`Articulo::BORRADOR|ENVIADA|APROBADA|DEVUELTA`): el autor edita solo `borrador`/`devuelta` (`ArticuloPolicy`). Enviar avisa por Telegram; aprobar/devolver avisa por correo. Lo que crea el admin queda aprobado.
- **Publicación**: `Articulo::publicadas()` = aprobada y (tema libre **o** revista `publicada`). **Toda lectura pública de columnas debe usar ese scope**; revistas públicas con `Revista::publicadas()`.
- **Convocatoria**: el columnista solo elige revistas `abiertas()` (sin publicar y antes de `cierre_columnas`) a las que fue convocado; al editar conserva la que tenía.
- **Portada**: el columnista la sube en `/escribir` (`articulos.imagen`, hasta 20 MB; la encuadra en 16:9 (`js/panel/portada.js`) y se guarda en WebP de máx. 1920×1080 con `Imagen::aWebp`, y el original se descarta); sin ella puede guardar borrador, pero no enviar. Si la cambia, se borra la `imagen_desktop` que hubiera puesto el equipo.
- **HTML**: se limpia al guardar con `App\Support\ContenidoSeguro`, en `/escribir` y en el panel.
- **Correos**: plantilla `emails/columnista` (base `CorreoColumnista`), sin cola. Producción necesita SMTP real en `.env`.

## Sitios hermanos

**Pindoor** (`https://pindoor.cl`, repo `../pindoor.cl`): toda la integración pasa por `App\Support\Pindoor` (`config('services.pindoor.url')`).
- La Brújula vieja → 301 (`/labrujula`, `/atractivos/...`, `/panoramas`); los nombres de ruta se mantienen.
- `Pindoor::enlazar($html)` enlaza la primera mención de cada lugar (máx. 5) en las vistas de detalle, con `<x-lugares-pindoor>`. Home: `Pindoor::panoramas()`.
- Si no responde: timeout 3 s, reintento en 10 min y última copia buena. Nunca rompe la página. Tests: `PindoorTest`.

**Cuidemos el Paseo** (`https://cuidemoselpaseo.cl`, repo `../cuidemoselpaseo`): sitio aparte; aquí solo quedan las 301 (`/cuidemoselpaseo/...`, `/cuidemos_el_paseo/{ruta}`; `Solicitud_*` y `ORD_4614.pdf` dan 404 por datos personales). **Mantenerlas.** Tests: `PaseoRedireccionTest`.
