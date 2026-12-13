# Panel y área de columnistas en Blade

## Avance

Marcar cada fase al cerrarla, con su commit y lo que la siguiente deba saber (una línea).

- [x] 1. Base e inicio — 054da8e. Nombrar los listados `panel.{seccion}.index` (claves en App\Support\Panel) y el menú enlaza solo; x-panel.area/selector/editor aplican old() por dentro, x-campo no (pasar :value=old(...)); al editar, guardar el texto solo si !ContenidoSeguro::esIgual($nuevo, $guardado); ojo: ContenidoSeguro::limpiar no admite h1 ni tablas, y la API de noticias hoy no lo usa; `maximo` de x-panel.archivo va en MB y debe calzar con la validación; x-panel.borrar va fuera del formulario de edición; Slug::unico queda por crear en la fase 2.
- [x] 2. Noticias, Entrevistas y Editoriales — 5200d8b. Para guardar contenido está el trait Panel\Concerns\GuardaPublicaciones (slug, texto, imágenes) y panel/_acciones para las filas; lang/es/validation.php es nuevo: agregar ahí las reglas y los atributos de cada formulario (lo que falte sale en inglés).
- [x] 3. Columnas y revisión — eddfdab. Revista::opciones() sirve para los desplegables y panel/_acciones acepta `antes` [texto, url]; en RevisionColumnasTest quedan contra la API los de convocados (fase 4) y estado de cuenta (fase 5); para enlazar las columnas de un número o firma: panel.columnas.index con revista_id o columnista_id.
- [x] 4. Revistas y Temas — f80bef7. Menú e inicio ya enlazan solos a panel.revistas y panel.temas; tests/Feature/TemasTest.php sigue contra /api/* (migrarlo en la fase 8, sus casos de revistas y temas ya están cubiertos en tests/Feature/Panel/).
- [x] 5. Columnistas, Solicitudes y Denuncias — 36d763c. InvitacionColumnistaTest y SeguridadPanelTest siguen contra /api/* (migrarlos en la fase 8, sus casos ya están cubiertos en tests/Feature/Panel/); la API de denuncias no daba 404: el modelo ya resolvía ids.
- [x] 6. Cable a Tierra — 4c2c9d8. editor.js ahora exporta `editores` ({quill, campo, cambio}) y en Cable a Tierra lo carga galeria.js, no panel.js; GuardaPublicaciones acepta un `slug` escrito a mano; ContenidoSeguro ya admite tablas (h1 sigue sin admitirse); los tests de JS no los corre `php artisan test`; el caso de Cable a Tierra en TemasTest sigue contra /api/* (fase 8) y ya está cubierto en tests/Feature/Panel/.
- [x] 7. Área del columnista, perfil y vistas simples — 3b4bac0. Fase 8: quitar las redirecciones /suscriptores, /admin/suscriptores y /limpiador-correos (y la dirección de respaldo en Panel::SECCIONES) cuando no quede Vue ni layouts/navigation que las usen; admin/*, layouts Breeze y contacto/* siguen ahí.
- [x] 8. Cambio definitivo y limpieza — b5951c5. Fase 8 hecha: 255 tests y build en verde; fuera de la redirección, '/dashboard-vue' solo queda en AuthenticatedSessionController, para que el enlace viejo de Telegram sobreviva al login.
- [x] Revisión final — dea01ef. Revisión final hecha: 261 tests en verde y build sin errores; comparando los controladores de la API antigua con los del panel no encontré permisos, validaciones ni avisos perdidos, y en app, resources y routes «dashboard-vue» solo queda en la redirección y en el login (a propósito).

## Contexto

El panel admin es una SPA Vue (25 componentes, unas 8.000 líneas) servida en `/dashboard-vue` y alimentada por `/api/*`. El sitio público ya se rediseñó en Blade con `<x-sitio>`, y el panel quedó con otro aspecto, otra tecnología y código triplicado (API, controladores `resource` antiguos y sus vistas Breeze). El área `/escribir` ya es Blade, pero con colores y layout propios.

**Resultado esperado:** todo en Blade con el diseño de la revista, formularios normales de Laravel y JS solo donde hace falta. Se eliminan Vue, vue-router y `/api/*`.

**Decisiones tomadas**
- Dirección nueva: `/panel`. `/dashboard-vue/...` redirige, por los avisos antiguos de Telegram.
- Diseño de la revista, en versión compacta para trabajar.
- Atractivos se retira del panel. **Las tablas `atractivos` y `categorias` no se tocan.**
- Plan Pro: una fase a la vez, casi todo con Sonnet. Claude elige el modelo de cada fase.

## Qué modelo usar

Precio de lista por millón de tokens (entrada / salida): Opus 5.5 $4 / $20 · Sonnet 5.5 $2 / $10 · Haiku 5.5 $0,10 / $0,50 (hasta 100 mil tokens por petición). En Pro no se paga por token y Anthropic no publica la equivalencia exacta con el límite, pero sirve como orden de magnitud.

| Fase | Modelo | Esfuerzo | Por qué |
|---|---|---|---|
| 1. Base e inicio | **Opus** | medium | Define el patrón que copian las demás |
| 2. Noticias, Entrevistas, Editoriales | **Sonnet** | medium | Repetir el patrón |
| 3. Columnas y revisión | **Sonnet** | high | Estados y correos, con tests que ya los cubren |
| 4. Revistas y Temas | **Sonnet** | medium | Lógica ya escrita, solo se traslada |
| 5. Columnistas, Solicitudes, Denuncias | **Sonnet** | medium | Igual |
| 6. Cable a Tierra | **Opus** | medium | El formulario más delicado (953 líneas) |
| 7. Área del columnista, perfil, vistas simples | **Sonnet** | medium | Cambio visual (Haiku sirve para Suscriptores y Limpiador) |
| 8. Cambio definitivo y limpieza | **Sonnet** | medium | Borrado guiado por `grep` y tests |
| Revisión final | **Opus** | medium | Un agente revisa el conjunto de cambios |

**Cómo se ejecuta: `scripts/panel-fase.sh`**

César pidió que Claude elija el modelo según la tarea. El script lee de este documento la próxima fase y su modelo y esfuerzo (Opus incluido: queda autorizado por este plan), y lanza un Claude nuevo solo para esa fase:
1. César corre `scripts/panel-fase.sh`, o escribe «Sigue con la próxima fase de docs/PANEL-BLADE.md» y Claude lo corre en segundo plano.
2. Claude hace la fase. No puede hacer push, commit, migraciones ni leer `.env`, y los avisos de Telegram quedan apagados.
3. El script corre tests y build. Si fallan, se los devuelve a Claude una vez; si siguen fallando, se detiene sin commit.
4. Si todo pasa, hace commit, marca la fase en «Avance» y **se detiene**. César revisa en el navegador y mira `/usage` antes de pedir la siguiente.

Otras opciones: `--simular` (muestra qué haría), `--continuar "indicación"` (retoma una fase a medias, por ejemplo tras un límite de uso) y `--todas` (encadena las fases sin detenerse a revisar). Los registros quedan en `storage/logs/panel/`.

**Para no topar el límite**
- Una fase a la vez, nunca en paralelo. Cada Claude parte sin contexto, pero el documento evita que vuelva a explorar todo.
- Las correcciones chicas de una fase ya cerrada se piden en una conversación normal, sin volver a correr el script.
- Evitar Fable, esfuerzo `xhigh`/`max`, modo rápido y `opusplan` (el plan ya está hecho).
- El límite de sesión y el semanal son compartidos entre modelos: cambiar de modelo no los destraba. Si el aviso dice «Opus limit», Sonnet sí permite seguir.
- Si queda poco cupo, parar al final de una fase: cada una deja todo funcionando.

## Enfoque

El panel nuevo se construye **en paralelo**; Vue sigue operando hasta la fase 8. En el menú nuevo, lo pendiente enlaza a `/dashboard-vue/...`. Cada fase se puede desplegar sola.

**Patrón de cada sección**
- Controlador en `app/Http/Controllers/Panel/`, partiendo del `Api/*ApiController` equivalente: se conservan validaciones, archivos y notificaciones; `response()->json()` pasa a vista o `redirect()->with('status', ...)`.
- Rutas en `routes/panel.php` (grupo `auth` + `admin`, prefijo `panel`, nombres `panel.*`), cargadas desde `web.php`.
- Vistas `resources/views/panel/{seccion}/index.blade.php` y `form.blade.php` (una sola para crear y editar, con `old()`). Páginas completas, sin modales.
- Filtros y búsqueda por GET, paginación con `withQueryString()`.
- Test de la sección en `tests/Feature/Panel/`: lista, crear, validar, editar, borrar y 403 para columnista.

**Se reutiliza:** `x-campo`, `x-encabezado`, `x-retrato`, `x-icono`, `components.paginacion`; clases `.boton-*`, `.campo`, `.rotulo`, `.lectura` de `resources/css/sitio.css`; `ContenidoSeguro`, `Columnistas`, `Columnas`, `Imagen`, `Telegram`, `ArticuloPolicy`. Para los tests, `tests/Feature/CreaColumnas.php`.

**Cuidados**
- **No alterar textos viejos:** Quill reescribe el HTML al cargarlo (tablas, estilos de Word). El editor solo reemplaza el campo oculto si la persona modificó el texto.
- **Archivos:** al fallar la validación el navegador pierde el archivo elegido. Revisar peso y tipo en JS antes de enviar (`data-maximo`).
- **Sesión vencida:** ruta liviana `/pulso` consultada cada 10 minutos desde los formularios con editor, para no perder un texto largo con un error 419.
- **Enlaces:** hoy, al cambiar el título de noticias, entrevistas y editoriales cambia el slug (rompe lo compartido), y un título repetido da error 500. Se aplica la regla de columnas: slug único, y sin cambio de título el enlace se mantiene. `Articulo::slugUnico` se generaliza en `App\Support\Slug`.

## Fases

### 1. Base e inicio
- Correr los tests antes de partir, para conocer el estado inicial.
- `<x-panel>` (layout): `noindex`, sin Clarity, barra negra, menú por rol (admin / columnista), avisos de `session('status')` y resumen de errores.
- Componentes `x-panel.*`: `area`, `selector`, `archivo` (vista previa y peso máximo), `editor`, `estado`, `filtros`, `borrar` (formulario con confirmación).
- `resources/js/panel.js` (entrada en `vite.config.js`) con módulos en `resources/js/panel/`: `editor.js` (parte de `escribir.js`), `archivos.js`, `confirmar.js`.
- `Panel\InicioController`: pendientes, totales y estadísticas de PDF. El conteo por mes usa `DATE_FORMAT`, que no existe en SQLite: agrupar en PHP para poder probarlo.

### 2. Noticias, Entrevistas y Editoriales
Mismo esquema: lista con búsqueda, formulario con editor, una o dos imágenes.

### 3. Columnas y revisión
- Lista con filtro por estado (las enviadas primero, borradores ocultos salvo filtro), revista, columnista y búsqueda.
- `show` = pantalla de revisión: texto con `.lectura`, nota, **Aprobar** y **Devolver** (nota obligatoria).
- Pasar `RevisionColumnasTest` a las rutas nuevas.

### 4. Revistas y Temas
- Revista: portada, PDF (subir o elegir de `Ediciones/`), publicada, cierre y convocados, con aviso por correo a los nuevos. Mantener `convocados_enviado`.
- Temas: todo en una página, ordenar con botones subir/bajar (sin arrastrar).

### 5. Columnistas, Solicitudes y Denuncias
- Columnistas: estado de cuenta, invitar/reenviar, foto subida o existente, recorte con `cropperjs` cargado solo en esa página.
- Solicitudes: estado, corregir correo en la misma fila, «Crear cuenta e invitar».
- Denuncias: rutas con `{denuncia:id}`. **Error actual:** el modelo busca por `slug` y Vue envía el `id`, por lo que aprobar y rechazar deberían estar dando 404. Confirmarlo y cubrirlo con un test.

### 6. Cable a Tierra
- Autores repetibles (nombre, oficio, foto; máximo 10), dos imágenes, YouTube con vista previa, tema, publicado, slug editable.
- Trasladar a `resources/js/panel/imagenes.js`, como funciones puras, `extraerImagenes`, el reparto automático y `buildContenidoFinal` de `CableATierraForm.vue`. Al enviar: sube las imágenes pendientes, arma el HTML y recién ahí manda el formulario.
- Comprobar con 2 o 3 publicaciones reales que abrir y guardar sin cambios deja el contenido idéntico.

### 7. Área del columnista, perfil y vistas simples
- `escribir/*` pasa a `<x-panel>` y `x-panel.*`. Rutas, permisos y `EscribirController` no cambian. Se retira `escribir/layout` y `escribir.js`.
- `profile/*`, `confirm-password` y `verify-email` (Breeze, en parte en inglés) al diseño nuevo y en castellano.
- Suscriptores (paginado) en `/panel/suscriptores` y Limpiador en `/panel/limpiador`, conservando su JS.

### 8. Cambio definitivo y limpieza
- `/dashboard-vue/{any?}` redirige a `/panel/...` conservando filtros (`articulos` → `columnas`, `cable` → `cable-a-tierra`, `atractivos` → inicio). Actualizar `User::inicio()`, `EsColumnista`, los enlaces de Telegram (`EscribirController`, `SolicitudColumnistaController`) y sus tests.
- Migrar los tests que aún usan `/api/*` (`TemasTest`, `InvitacionColumnistaTest`, `SeguridadPanelTest`).
- Borrar, comprobando con `grep` que nadie lo use:
  - `resources/js/components/`, `router.js`, `app.js`, `dropdown.js`, `resources/css/app.css`; `vue`, `vue-router`, `@vitejs/plugin-vue` y `axios`.
  - `routes/api.php` y `Controllers/Api/`.
  - Rutas `resource` antiguas de artículos, revistas, columnistas y noticias, sus vistas y los métodos que quedan sin uso. **Conservar** los públicos: `showArticulo`, `showColumnista`, `generarPDF`, `noticiasIndex`, `showBySlug`.
  - `AtractivoController`, `/gps-buscar`, `labrujula/*`, layouts y componentes Breeze sin uso, archivos `.backup`. **Conservar** las redirecciones 301 a Pindoor, los modelos y las migraciones.
- Quitar `.vue` de `tailwind.config.js`. Actualizar `CLAUDE.md` y dejarlo bajo 200 líneas (hoy 320): se carga en cada sesión, así que también ahorra tokens.

## Verificación

Al cerrar cada fase:
```bash
php artisan test        # todo en verde
npm run build           # termina con «built in …», sin errores
```
- En el navegador, con cuentas admin y columnista: crear, editar sin cambios, forzar un error de validación, subir una imagen y borrar. Revisar también a 390 px de ancho.
- Correos con `MAIL_MAILER=log`: aprobar, devolver, invitar y convocar aparecen en `storage/logs/laravel.log`.

Después de la fase 8:
- `grep -rn "dashboard-vue\|/api/\|\.vue" app resources routes` muestra solo la redirección.
- Recorrido completo: solicitud → invitación → bienvenida → escribir → enviar → devolver → corregir → aprobar → publicada en `/columnas`.
- Commit por fase. El push y el deploy solo cuando César lo pida.
