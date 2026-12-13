# El Pionero de Valparaíso — Guía de Proyecto para Claude

«La revista del Puerto»: revista de **columnas** (no un portal de noticias) con una causa, que Valparaíso se vuelva a levantar. Construida en **Laravel 12 + Vue 3 + Tailwind CSS 3**.

---

## Stack

| Capa | Tecnología |
|---|---|
| Backend | Laravel 12, PHP 8.2 |
| Frontend (admin) | Vue 3 (Options API), Vue Router 4 |
| Bundler | Vite 6 + laravel-vite-plugin |
| CSS | Tailwind CSS 3 + @tailwindcss/forms + @tailwindcss/typography |
| Editor de texto | Quill 2.x (tiene bug en 2.x: `getSelection()` falla cuando pierde el foco — blot is null) |
| Comentarios | lakm/laravel-comments 4.x |
| PDF | barryvdh/laravel-dompdf |
| Auth | Laravel Breeze |

### Comandos habituales

```bash
# Compilar assets
npm run build

# Limpiar cachés después de cambios en rutas/vistas
php artisan route:clear
php artisan view:clear
php artisan config:clear

# Migraciones
php artisan migrate
```

### Producción / Deploy

cPanel (cuenta `cla72254`), app en `~/elpionerodv` con `.git` siguiendo `origin/main`; `~/public_html` es symlink a `~/elpionerodv/public`. Deploy: `git push` y en el terminal de cPanel `~/elpionerodv/scripts/deploy.sh` (`--simular` para ver qué haría). Detalle, lo que no viaja con git y pendientes en `docs/DEPLOY.md`.

- `storage/app/public` (imágenes y PDFs subidos) **no se versiona**: vive en el servidor. No volver a agregarlo a git.
- Composer en el servidor: `php ~/composer.phar`; Node 20 en `/opt/alt/alt-nodejs20/root/usr/bin` (el build se compila allá).

### CRÍTICO: Tailwind + Vue

`tailwind.config.js` **debe** incluir `./resources/js/**/*.vue` en el array `content`, de lo contrario las clases usadas solo en componentes Vue son purgadas del CSS de producción.

```js
content: [
    './vendor/laravel/framework/src/Illuminate/Pagination/resources/views/*.blade.php',
    './storage/framework/views/*.php',
    './resources/views/**/*.blade.php',
    './resources/js/**/*.js',
    './resources/js/**/*.vue',   // <- OBLIGATORIO
    './resources/css/**/*.css',
],
```

---

## Modelos

| Modelo | Tabla | Campos destacados | Relaciones |
|---|---|---|---|
| `Revista` | revistas | titulo, slug, fecha_publicacion, descripcion (= tema del número), portada, **numero** (null = especial), **edicion** («Diciembre 2025»), **pdf** (archivo en `Ediciones/`), **tema_id**, **publicada**, **cierre_columnas** | belongsTo(Tema), hasMany(Articulo), belongsToMany(Columnista) `convocados` |
| `Articulo` | articulos | revista_id (**null = tema libre**), columnista_id, **tema_id** (null = hereda el de la revista), titulo, slug, contenido, **estado**, nota_editor, enviada_at, aprobada_at | belongsTo(Revista), belongsTo(Columnista) |
| `Columnista` | columnistas | **user_id**, nombre, email, foto, bio, participa_proximo_numero | hasMany(Articulo), belongsTo(User), belongsToMany(Revista) `convocatorias` |
| `SolicitudColumnista` | solicitudes_columnista | nombre, correo, whatsapp, sobre_mi, tema_propuesto, estado (pendiente/contactada/aceptada/descartada), columnista_id | belongsTo(Columnista) |
| `Editorial` | editorials | revista_id, titulo, slug, contenido | belongsTo(Revista) |
| `Entrevista` | entrevistas | titulo, slug, entrevistado, cargo, contenido, imagen, imagen_desktop, fecha_publicacion | — |
| `CableATierra` | cable_a_tierra | titulo, slug, autor (nombres unidos, derivado), **autores** (json `[{nombre, foto}]`), resumen, contenido, imagen, imagen_desktop, **video_youtube**, **tema_id**, **publicado**, fecha_publicacion | belongsTo(Tema) |
| `Tema` | temas | nombre, slug, descripcion, orden | hasMany(Revista, Articulo, CableATierra) |
| `Noticia` | noticias | titulo, slug, resumen, cuerpo, imagen, fecha_publicacion | — |
| `Denuncia` | denuncias | titulo, slug, nombre, descripcion, ubicacion, imagen1-4, estado (enum), approved_at | — |
| `Atractivo` | atractivos | user_id, categoria_id, title, description, tags(json), image, galeria(json), ciudad, lat, lng, horario | belongsTo(User), belongsTo(Categoria) |
| `Categoria` | categorias | nombre, slug, icono, descripcion | hasMany(Atractivo) |
| `Suscriptor` | suscriptores | email (unique) | — |
| `Contacto` | contactos | nombre, apellido, correo, telefono, motivo | — |
| `PdfTracking` | pdf_tracking | pdf_name, action, ip_address, user_agent, referer | — |
| `User` | users | name, email, password, **rol** (`admin` \| `columnista`) | hasOne(Columnista) |

---

## Rutas Web principales (`routes/web.php`)

```
GET  /                          InicioController@inicio
GET  /columnas                  InicioController@columnas (?tema=, paginada, por fecha)
GET  /temas · /tema/{slug}      InicioController@temas / showTema
GET  /firmas                    InicioController@firmas (/columnistas es del panel)
GET  /columnista/{id}           ArticuloController@showColumnista (nunca mostrar su correo)
GET  /img/{tamano}/{ruta}       ImagenController (copias livianas, ver «Sitio público»)
GET  /sitemap.xml               SitemapController@index (+ /sitemap-noticias.xml)
GET  /noticias                  NoticiaController@noticiasIndex
GET  /noticia/{slug}            NoticiaController@showBySlug
GET  /editoriales               InicioController@editoriales
GET  /editorial/{slug}          InicioController@showEditorial
GET  /entrevistas               InicioController@entrevistas
GET  /entrevista/{slug}         InicioController@showEntrevista
GET  /cable-a-tierra            InicioController@cableATierra
GET  /cable-a-tierra/{slug}     InicioController@showCableATierra
GET  /revistas-lista            InicioController@revistas
GET  /revista/{slug}            InicioController@showRevista
GET  /denuncias                 DenunciaController@index
GET  /denuncia                  DenunciaController@formulario
POST /denuncia                  DenunciaController@store
GET  /denuncias/{denuncia}      DenunciaController@show
GET  /buscar                    BusquedaController@buscar
POST /newsletter                NewsletterController@subscribe
GET  /pdf/{pdfName}/{action}    PdfTrackingController@track
GET  /dashboard-vue/{any?}      → dashboard-vue.blade.php (SPA Vue) — solo rol admin
POST /quiero-escribir           SolicitudColumnistaController@store (throttle 5/10 min)
GET  /bienvenida/{token}        InvitacionController (define contraseña desde el correo de invitación)
     /escribir/...              EscribirController — área del columnista (ver «Columnistas» abajo)
```

---

## Rutas API principales (`routes/api.php`)

Cada recurso tiene: `GET /`, `POST /`, `GET /{id}`, `PUT /{id}`, `DELETE /{id}`

```
/api/revistas
/api/revistas/pdfs                  GET   (PDFs que ya están en Ediciones/; va antes de /{id})
/api/temas                          (+ ordenar; borrar un tema no borra columnas)
/api/articulos
/api/columnistas
/api/editoriales
/api/noticias
/api/entrevistas
/api/cable-a-tierra
/api/cable-a-tierra/upload-imagen   POST  (debe ir ANTES de /{id})
/api/atractivos
/api/denuncias
/api/denuncias/{id}/aprobar         POST
/api/denuncias/{id}/rechazar        POST
/api/categorias
/api/articulos/{id}/aprobar|devolver  POST
/api/columnistas/{id}/invitar       POST
/api/solicitudes-columnista         (+ PUT /{id}, POST /{id}/invitar, DELETE /{id})
```

> **Toda `/api/*` exige sesión web + rol admin** (`Route::middleware(['web', 'auth', 'admin'])` en `routes/api.php`). Sin login → 401; columnista → 403. Ninguna vista pública ni Pindoor la usa. Endpoints nuevos van **dentro** de ese grupo.

> **IMPORTANTE:** Rutas específicas como `/upload-imagen` deben definirse **antes** del wildcard `/{cableATierra}` en el grupo, o Laravel las intercepta como un ID de recurso y devuelve 405.

---

## Controladores API

| Controlador | Métodos especiales |
|---|---|
| `TemaApiController` | CRUD + `ordenar()` |
| `RevistaApiController` | CRUD + número, edición, tema y PDF (`pdfs()`), `publicada`, `cierre_columnas`, sincroniza `convocados[]` (solo si llega `convocados_enviado=1`) y avisa por correo a los nuevos |
| `ArticuloApiController` | CRUD (lo del admin queda `aprobada`; sin `estado` en el filtro oculta borradores) + `aprobar()`, `devolver()` con correo al columnista |
| `ColumnistaApiController` | + `getAvailableImages()`, `invitar()`, `estado_cuenta` en el listado |
| `SolicitudColumnistaApiController` | index, update (estado/correo), `invitar()`, destroy |
| `EditorialApiController` | CRUD estándar |
| `NoticiaApiController` | CRUD estándar |
| `EntrevistaApiController` | CRUD estándar |
| `CableATierraApiController` | + `uploadImagen()` — valida imagen ≤5MB, guarda en `cable-a-tierra/contenido` |
| `AtractivoApiController` | + `store2()`, filtros GPS |
| `DenunciaApiController` | + `aprobar()`, `rechazar()` |
| `CategoriaApiController` | solo `store()` |

---

## Componentes Vue (Dashboard Admin)

El dashboard admin es una SPA Vue servida desde `/dashboard-vue`. Vue Router maneja las secciones internas.

| Componente | Función |
|---|---|
| `DashboardVue.vue` | Stats, menú principal, router |
| `DashboardLayout.vue` | Layout wrapper |
| `TemasManager.vue` | Crear, editar y ordenar temas |
| `RevistasManager.vue` + `RevistasForm.vue` | CRUD revistas |
| `ArticulosManager.vue` + `ArticulosForm.vue` + `ArticulosTable.vue` | CRUD artículos |
| `EditorialesManager.vue` + `EditorialesForm.vue` | CRUD editoriales |
| `EntrevistasManager.vue` + `EntrevistasForm.vue` | CRUD entrevistas |
| `ColumnistasManager.vue` + `ColumnistasForm.vue` + `ColumnistasShow.vue` | CRUD columnistas |
| `NoticiasManager.vue` + `NoticiasForm.vue` | CRUD noticias |
| `CableATierraManager.vue` + `CableATierraForm.vue` | CRUD Cable a Tierra |
| `AtractivosManager.vue` + `AtractivosForm.vue` | CRUD atractivos con GPS |
| `DenunciasManager.vue` | Gestión de denuncias (aprobar/rechazar) |
| `SolicitudesManager.vue` | «Quieren escribir»: solicitudes y botón «Crear cuenta e invitar» |
| `CategoriaForm.vue` | Crear categorías |

### CableATierraForm.vue — arquitectura especial

Quill 2.x tiene un bug que hace crash al insertar imágenes via API cuando pierde el foco. La solución implementada:
- Quill solo maneja texto (sin botón de imagen en toolbar)
- `imagenesContenido[]` — array separado: `{archivo, preview, posicion, url}`
- `cantidadParrafos` computed: cuenta `</p>`, `</h[1-6]>`, `</li>` en `form.contenido`
- `buildContenidoFinal()`: mezcla texto Quill + imágenes en los párrafos indicados al guardar
- `submitForm()`: sube imágenes pendientes → construye HTML final → envía FormData

---

## Sitio público

Todas las páginas públicas usan `<x-sitio>` (`components/sitio.blade.php`): props `titulo`, `descripcion`, `imagen`, `tipo`, `canonica`, `datos` (JSON-LD), `noIndexar`, `medir` (false = sin Clarity); slot `cabeza` y `@stack('final')`. **No copiar un `<head>` en cada vista.** Estilos en `resources/css/sitio.css` y JS en `resources/js/sitio.js` (aparte de `app.js`, que es del panel).

| Componente | Uso |
|---|---|
| `cabecera` / `pie` | Menú y pie |
| `encabezado` / `portadilla` | Título de una página de listado |
| `pieza` | Plantilla de lectura: columna, Cable a Tierra, editorial y entrevista |
| `tarjeta-columna` / `entrada` | Ítem de listado: columna / lo demás |
| `portada` | Portada de un número (tipográfica si no hay imagen) |
| `acceso` / `campo` | Entrar, recuperar contraseña y bienvenida (sin Clarity: la dirección trae el token) / campo con etiqueta, ayuda y error |
| `retrato`, `compartir`, `suscripcion`, `paginacion`, `icono` | Piezas chicas |

Apoyo en PHP:
- Trait `App\Models\Concerns\EsColumna` (`Articulo` y `CableATierra`): `enlace()`, `fecha()`, `firmas()`, `extracto()`, `minutosLectura()`, `temaEfectivo()`.
- `App\Support\Columnas`: lista única por fecha de columnas de la revista + Cable a Tierra, siempre solo lo publicado. **Usarla para cualquier listado nuevo.**
- `App\Support\Buscador`: búsqueda sin tildes, solo en lo publicado.
- `App\Support\Imagen` + `/img/{tamano}/{ruta}`: copias WebP en `storage/app/public/derivadas`; si falla, sirve la original. No enlazar fotos originales en listados.

Vistas: `inicio/*` (portada, columnas, temas, revista, entrevistas, nosotros, búsqueda), `noticias`, `noticia-detalle`, `aportes`, `denuncia/*`, `juegos/*`, `sitemap`. Aparte: `dashboard-vue` (panel), `escribir/*`, `admin/*`, `auth/*`, `emails/*`, `limpiador-correos`. `labrujula/*` está en desuso (redirige a Pindoor).

---

## Decisiones de diseño conocidas

### Estética: «la portada impresa, hecha web»
- Tokens en `tailwind.config.js`: `tinta`, `papel`, `pliego`, `filete`, `gris`, `rojo` (`#fc5648`, filetes y sobre negro), `rojo-texto` (texto sobre claro), `sol` (solo sobre negro), `verde` (solo Apóyanos).
- Letras propias (`@fontsource`): `font-gotica` (Germania One, solo cabecera y pie), `font-lectura` (Newsreader), `font-rotulo` (Montserrat).
- Sin sombras, esquinas redondeadas, degradados ni emojis: se separa con filetes y espacio. Contraste mínimo 4,5:1. (Los juegos conservan su aspecto propio.)
- **Sin publicidad**: la que había era falsa y se retiró toda, AdSense incluido. Lo vigila `SitioPublicoTest`.
- Las columnas van primero; Notas, Denuncias y Juegos quedan en segundo plano.

### Sin registro abierto
No hay `/register`: las cuentas de columnistas se crean por invitación (ver «Columnistas») y el admin entra por `/login`.

### PDF de cada número
Campo `revistas.pdf`: nombre del archivo en `storage/app/public/Ediciones/`. Se sube o se elige desde el panel y se enlaza con `Revista::enlacePdf('view'|'download')`, que pasa por `/pdf/...` para contar descargas.

### YouTube en Cable a Tierra
Regex que soporta todos los formatos:
```php
preg_match('/(?:youtube\.com\/(?:watch\?v=|embed\/|shorts\/)|youtu\.be\/)([A-Za-z0-9_-]{11})/', $url, $m);
```
Formatos soportados: `watch?v=`, `/embed/`, `/shorts/`, `youtu.be/`

### Storage
Imágenes en disco `public`. Paths guardados relativos (sin `/storage/`), se sirven con `asset('storage/' . $path)`.

| Tipo | Carpeta |
|---|---|
| Portadas revistas | `portadas/` |
| Cable a Tierra (portada) | `cable-a-tierra/` |
| Cable a Tierra (contenido) | `cable-a-tierra/contenido/` |
| Cable a Tierra (fotos autores) | `cable-a-tierra/autores/` |
| PDF de los números | `Ediciones/` |
| Copias livianas (se regeneran solas) | `derivadas/` |
| Entrevistas | `entrevistas/` |
| Atractivos | (variable) |

### Caché de rutas
Después de agregar/modificar rutas en `api.php` o `web.php`, ejecutar:
```bash
php artisan route:clear
```

---

## Secciones del sitio público

| Sección | URL | Descripción |
|---|---|---|
| Home | `/` | Última columna en grande, recientes, la causa, número actual, temas, firmas |
| Columnas | `/columnas` | Todas, por fecha y con filtro por tema |
| Temas | `/temas` | Ascensores, Patrimonio, Transporte… |
| Firmas | `/firmas` | Quiénes escriben |
| Noticias | `/noticias` | Listado de noticias |
| Revista | `/revistas-lista` | Listado de ediciones |
| Editoriales | `/editoriales` | Editoriales por revista |
| Entrevistas | `/entrevistas` | Entrevistas |
| Cable a Tierra | `/cable-a-tierra` | Columnas con imagen y video YouTube |
| La Brújula | `/labrujula` | **Redirige 301 a pindoor.cl** (ver «Pindoor» abajo) |
| Denuncias | `/denuncias` | Denuncias ciudadanas |
| Juegos | `/juegos` | Trivia, Wordle, Crucigrama |
| Búsqueda | `/buscar` | Búsqueda en todos los contenidos |

---

## Columnistas: escriben y envían a revisión

- **Sin registro abierto** (`/register` eliminado). Botón «Quiero escribir» (`<x-quiero-escribir>`, en `/columnas` y footer) → `solicitudes_columnista` + aviso por Telegram (`App\Support\Telegram`). El equipo contacta y crea la cuenta desde el panel.
- **Invitación**: `App\Support\Columnistas::invitar()` crea el `User` (rol columnista), lo vincula al `Columnista` y manda `InvitacionColumnista` con enlace `/bienvenida/{token}` (broker `invitaciones`, 7 días). Al definir contraseña se marca `email_verified_at` (= «activo»).
- **Roles**: middlewares `admin` (`EsAdmin`) y `columnista` (`EsColumnista`, exige ficha de columnista vinculada). `User::inicio()` decide adónde va tras el login.
- **Estados** (`Articulo::BORRADOR|ENVIADA|APROBADA|DEVUELTA`): el autor edita solo `borrador`/`devuelta` (`ArticuloPolicy`). Enviar avisa por Telegram; aprobar/devolver avisa por correo (`ColumnaAprobada`/`ColumnaDevuelta`).
- **Publicación**: `Articulo::publicadas()` = aprobada y (tema libre **o** revista `publicada`). **Toda lectura pública de columnas debe usar ese scope**; revistas públicas con `Revista::publicadas()`.
- **Convocatoria**: pivot `columnista_revista`. El columnista solo puede elegir revistas `abiertas()` (sin publicar y antes de `cierre_columnas`) a las que fue convocado; al editar conserva la que ya tenía.
- **HTML**: el contenido se limpia al guardar con `App\Support\ContenidoSeguro::limpiar()` (symfony/html-sanitizer), tanto en `/escribir` como en la API.
- **Correos**: plantilla propia en castellano `emails/columnista` (base `App\Notifications\CorreoColumnista`), sin cola. **Producción necesita SMTP real** en `.env` (`MAIL_MAILER`, `MAIL_HOST`, `MAIL_FROM_ADDRESS`, `MAIL_FROM_NAME`).
- Tests: `SeguridadPanelTest`, `QuieroEscribirTest`, `InvitacionColumnistaTest`, `EscribirTest`, `PublicacionColumnasTest`, `RevisionColumnasTest`. `phpunit.xml` usa SQLite en memoria (nunca la base real).

---

## Pindoor (sitio hermano, `https://pindoor.cl`, repo `../pindoor.cl`)

Toda la integración pasa por `App\Support\Pindoor` (URL en `config('services.pindoor.url')`, env `PINDOOR_URL`). Objetivo: SEO de Pindoor.

- **La Brújula vieja → 301 a Pindoor** (`routes/web.php`): `/labrujula`, `/atractivos/{slug}` (→ `/lugar/{slug}`; Pindoor resuelve el slug viejo sin sufijo `-{id}`), `/atractivos/categoria|ciudad/{x}`, `/panoramas`. Los nombres de ruta se mantienen.
- **Autoenlazado**: `Pindoor::enlazar($html)` enlaza la primera mención de cada lugar (lista de `pindoor.cl/lugares.json`) a su ficha, máx. 5 en el texto, sin tocar títulos, enlaces ni atributos; sin coincidencias devuelve el HTML original. Se usa en las 5 vistas de detalle (noticia, columna, Cable a Tierra, entrevista, editorial) junto al recuadro `<x-lugares-pindoor>`.
- **Home**: bloque «Panoramas en Valparaíso» con `Pindoor::panoramas()` (feed Atom de Pindoor) + JSON-LD `NewsMediaOrganization` con Pindoor como `subOrganization`.
- Si Pindoor no responde: timeout 3 s, reintento en 10 min y se usa la última copia buena (`*.respaldo` en caché). Nunca rompe la página.
- Tests: `tests/Feature/PindoorTest.php` (sin BD, `Http::fake`).

---

## Cuidemos el Paseo (sitio propio, `https://cuidemoselpaseo.cl`, repo `../cuidemoselpaseo`)

Antes era la sección `/cuidemoselpaseo` de este sitio. Desde el 2026-12-02 es un sitio estático aparte (Jigsaw + Netlify). Las páginas, los datos, el glosario y el formulario se editan **allá**, no aquí.

- `routes/web.php`: `/cuidemoselpaseo` y `/cuidemoselpaseo/{manifiesto|documentos|propuesta|mapa|galeria}` → 301 a la misma página en `config('services.paseo.url')` (env `PASEO_URL`, por defecto `https://cuidemoselpaseo.cl`).
- `/cuidemos_el_paseo/{ruta}` → 301 a `/archivos/...` del sitio nuevo (documentos, `galeria/web` → `galeria`, `drone/banner` → `banner`). `Solicitud_*` y `ORD_4614.pdf` dan 404 porque traen datos personales.
- Tests: `tests/Feature/PaseoRedireccionTest.php`.

