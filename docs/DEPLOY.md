# Deploy a producción (cPanel + git)

Producción corre desde un `.git` real desde el 28-11-2026 (antes se subía por FTP). El flujo es:

1. En local: commit y `git push origin main`.
2. En el terminal de cPanel: `~/elpionerodv/scripts/deploy.sh`

Para ver qué haría sin cambiar nada: `~/elpionerodv/scripts/deploy.sh --simular`.

## Servidor

- cPanel, cuenta `cla72254`, servidor `int13`. El home real es `/home7/cla72254` (`/home/cla72254` resuelve ahí).
- App Laravel en `~/elpionerodv`, con `origin` → `https://github.com/Cesar-eav/elpionero.git` (repo público: `git fetch` no pide credenciales), rama `main` siguiendo `origin/main`.
- **`~/public_html` es un symlink a `~/elpionerodv/public`.** No hay copia aparte: lo que queda en `public/` es lo que se sirve (a diferencia de Winaypacha, no hay que crear symlinks de `build`, `storage` ni `vendor`).
- `public/storage` → `storage/app/public` (symlink de `storage:link`).
- PHP 8.2 (CLI y sitio). Composer: `php ~/composer.phar` (no está en el `PATH`).
- Node 20 sin `PATH`: `export PATH=/opt/alt/alt-nodejs20/root/usr/bin:$PATH` (el script lo hace). El build se compila en el servidor.
- Cron cada minuto: `php artisan queue:work --stop-when-empty` (procesa `ProcesarDenuncia` y demás trabajos en cola). Log en `storage/logs/queue.log`.

## Qué hace `scripts/deploy.sh`

1. Se niega a seguir si hay archivos versionados modificados en el servidor, o si el servidor tiene commits que no están en GitHub.
2. `git fetch` y muestra los commits que llegan. Según los archivos cambiados decide:
   - `composer install --no-dev`, si cambió `composer.json`/`composer.lock`;
   - `npm ci`, si cambió `package*.json` (o no hay `node_modules`);
   - `npm run build`, si cambió `resources/views|js|css`, `vite`/`tailwind`/`postcss` o `package*.json`;
   - `migrate --force`, si cambió `database/migrations/`.
3. Si toca composer o migraciones, pone el sitio en mantención (503) con un enlace secreto para revisar (lo imprime) y lo saca al final.
4. Avance rápido (`merge --ff-only`), los pasos decididos, `optimize:clear` + `config:cache` + `route:cache` + `event:cache`.
5. Prueba que `https://elpionerodv.cl/` responda 200.

Si falla a medio camino imprime cómo volver al commit anterior. Si quedó en mantención, el sitio se revisa con el enlace secreto y se abre con `php artisan up` cuando esté resuelto.

`--todo` corre todos los pasos aunque no haya commits nuevos (útil para rehacer un build o tras volver a un commit anterior).

## Rediseño (una sola vez, en el primer deploy de la rama `rediseno`)

Después de `scripts/deploy.sh` (que compila y migra), en `~/elpionerodv`:

```bash
php artisan elpionero:preparar-rediseno --simular   # muestra los cambios y avisa lo que no encuentra
php artisan elpionero:preparar-rediseno             # temas, número, edición, PDF y autores
php artisan elpionero:imagenes                      # copias livianas (si no, se crean en la primera visita)
```

El primero se puede repetir. Busca los PDF en `storage/app/public/Ediciones/`: si alguno no está en el servidor lo avisa, y se sube desde el panel (Revistas → editar) o por FTP. Respaldar la base antes. `storage/app/public/derivadas/` se puede borrar sin riesgo: se vuelve a generar.

## Lo que no viaja con git

| Qué | Dónde vive | Cómo se actualiza |
|---|---|---|
| `.env` | `~/elpionerodv/.env` | A mano en el servidor. Tras editarlo: `php artisan config:cache` |
| Imágenes y PDFs subidos (`storage/app/public`) | Servidor | Desde el panel o por FTP. **No se versionan** (se sacaron de git antes de vincular el servidor; si volvieran a git, un `pull` posterior que los quite los borraría del servidor) |
| `public/cuidemos_el_paseo/` (fotos, videos y documentos del Paseo) | Servidor | **Ya no se usa**: el Paseo se mudó a `cuidemoselpaseo.cl` (ver Pendientes) |
| `public/build` | Servidor | Lo genera el deploy (`npm run build`) |
| `vendor`, `node_modules` | Servidor | Los genera el deploy |

## Pendientes

- **Correo:** `MAIL_MAILER=log` y `MAIL_FROM_ADDRESS="hello@example.com"`. Los avisos a columnistas (aprobada, devuelta, convocatoria) quedan en el log y no llegan. Falta elegir SMTP de cPanel o Mailgun y configurar el `.env`.
- **Limpieza en el servidor** (archivos sin versionar que ya no se usan, ninguna ruta los carga): `app/app/` (copia anidada de un FTP), `app/Http/Controllers/Auth/RegisteredUserController.php`, `resources/views/auth/register.blade.php`, vistas viejas en `resources/views/` (`git status --short` las lista), `navbar.blade.php`, `laravel.log`, `public/error_log`.
- **Paseo mudado a `https://cuidemoselpaseo.cl`** (repo `cuidemoselpaseo`, Netlify): `/cuidemoselpaseo/*` redirige con 301. Cuando el sitio nuevo esté funcionando, borrar en el servidor `~/elpionerodv/public/cuidemos_el_paseo/` y `public/logo_cuidemoselpaseo.jpeg` (unos 270 MB). Desde ese momento, la ruta `/cuidemos_el_paseo/{ruta}` redirige los enlaces viejos a PDF y fotos, y además dejan de quedar a la vista la solicitud de Transparencia y el ORD 4614 original.
- **Respaldos** del 28-11-2026 en `~/respaldo-elpionero-db-20261128.sql.gz` y `~/respaldo-elpionerodv-20261128.tar.gz` (447 MB, cuentan en la cuota de 4 GB). Borrarlos cuando ya no hagan falta.

## Cómo se vinculó (28-11-2026, referencia)

Producción no tenía `.git` ni `.gitignore` (el FTP no subía archivos con punto).

```bash
# Respaldo: BD con mysqldump (credenciales del .env) y tar de ~/elpionerodv sin vendor ni node_modules
cd ~/elpionerodv
git init -b main
git remote add origin https://github.com/Cesar-eav/elpionero.git
git fetch origin
git reset --mixed origin/main    # solo el índice: el disco queda igual y git diff muestra servidor vs main
```

Cada archivo modificado se comparó contra todas sus versiones en el historial: 54 de 57 eran versiones viejas de git. Los 3 que no (`config/commenter.php`, `public/index.php`, `routes/web.php`) se revisaron: nada que perder. Después, con el sitio en mantención:

```bash
php artisan down --secret=...
git checkout -- . && git branch -u origin/main
php ~/composer.phar install --no-dev --optimize-autoloader
npm ci && npm run build            # con el PATH de Node 20
php artisan migrate --force
# APP_DEBUG=false en .env
php artisan optimize:clear && php artisan config:cache route:cache event:cache
php artisan up
```

`composer.phar` se instaló en `~` con el instalador oficial (`getcomposer.org/installer`).
