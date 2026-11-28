#!/usr/bin/env bash
# Deploy de elpionerodv.cl en cPanel. En el terminal de cPanel:
#   ~/elpionerodv/scripts/deploy.sh [--simular] [--todo]
# Detalle en docs/DEPLOY.md

set -Eeuo pipefail

APP="$HOME/elpionerodv"
URL="https://elpionerodv.cl"
COMPOSER=(php "$HOME/composer.phar")
SECRETO="revisar-deploy-$(date +%H%M)"
export PATH="/opt/alt/alt-nodejs20/root/usr/bin:$PATH"
ANTES=""
EN_MANTENCION=0

paso()  { printf '\n\033[1;34m▶ %s\033[0m\n' "$*"; }
ok()    { printf '\033[1;32m✔ %s\033[0m\n' "$*"; }
falla() { printf '\n\033[1;31m✘ %s\033[0m\n' "$*" >&2; exit 1; }

uso() {
  cat <<'TXT'
Uso: deploy.sh [--simular] [--todo]
  --simular  Muestra qué commits llegarían y qué pasos se correrían, sin cambiar nada.
  --todo     Corre todos los pasos (composer, npm, build) aunque no haya cambios que los pidan.
TXT
}

al_fallar() {
  printf '\n\033[1;31m✘ El deploy se detuvo en la línea %s (ver el error arriba).\033[0m\n' "$1" >&2
  if [[ $EN_MANTENCION -eq 1 ]]; then
    printf '  El sitio sigue en mantención (los visitantes ven 503). Se puede revisar en %s/%s\n' "$URL" "$SECRETO" >&2
    printf '  Cuando esté resuelto: cd %s && php artisan up\n' "$APP" >&2
  fi
  if [[ -n "$ANTES" ]]; then
    cat >&2 <<TXT
  Opciones:
  - Corregir el problema, hacer push y volver a correr el deploy.
  - Volver al commit anterior:
      cd $APP && git reset --hard $ANTES && $APP/scripts/deploy.sh --todo
TXT
  fi
}

main() {
  local simular=0 todo=0
  for arg in "$@"; do
    case "$arg" in
      --simular) simular=1 ;;
      --todo)    todo=1 ;;
      -h|--help) uso; exit 0 ;;
      *)         uso; falla "Opción desconocida: $arg" ;;
    esac
  done

  cd "$APP"
  [[ -f "$HOME/composer.phar" ]] || falla "Falta ~/composer.phar (ver docs/DEPLOY.md)."
  command -v node >/dev/null || falla "No se encontró Node en /opt/alt/alt-nodejs20."

  if command -v flock >/dev/null; then
    exec 9>"$HOME/.elpionero-deploy.lock"
    flock -n 9 || falla "Ya hay otro deploy corriendo."
  fi

  if ! git diff --quiet || ! git diff --cached --quiet; then
    git status -s --untracked-files=no
    falla "Hay archivos modificados en el servidor (arriba). Revísalos antes de desplegar."
  fi

  paso "Buscando cambios en GitHub"
  git fetch --quiet origin main
  local actual nuevo
  actual=$(git rev-parse HEAD)
  nuevo=$(git rev-parse origin/main)

  if [[ "$actual" == "$nuevo" && $todo -eq 0 ]]; then
    ok "Ya está al día: $(git log --oneline -1). No hay nada que desplegar."
    return 0
  fi
  git merge-base --is-ancestor "$actual" "$nuevo" \
    || falla "El servidor tiene commits que no están en GitHub. No se puede avanzar sin revisar."

  local cambios=""
  if [[ "$actual" != "$nuevo" ]]; then
    echo "Commits que llegan:"
    git log --oneline "$actual..$nuevo"
    cambios=$(git diff --name-only "$actual" "$nuevo")
  else
    echo "Sin commits nuevos (--todo)."
  fi

  local composer=0 npm_ci=0 build=0 migrar=0
  grep -qE '^composer\.(json|lock)$' <<<"$cambios" && composer=1
  grep -qE '^package(-lock)?\.json$' <<<"$cambios" && npm_ci=1
  [[ -d node_modules ]] || npm_ci=1
  # Tailwind 3 busca clases en resources/ (Blade, JS, Vue, CSS): ver content en tailwind.config.js
  grep -qE '^resources/(views|js|css)/|^(vite|tailwind|postcss)\.config\.|^package(-lock)?\.json$' <<<"$cambios" && build=1
  grep -qE '^database/migrations/' <<<"$cambios" && migrar=1
  if [[ $todo -eq 1 ]]; then composer=1; npm_ci=1; build=1; migrar=1; fi
  local mantencion=$(( composer || migrar ))

  local si_no=("no" "sí")
  echo
  echo "Plan:"
  echo "  mantención (503)  ${si_no[$mantencion]}"
  echo "  composer install  ${si_no[$composer]}"
  echo "  npm ci            ${si_no[$npm_ci]}"
  echo "  npm run build     ${si_no[$build]}"
  echo "  migraciones       ${si_no[$migrar]}"
  echo "  cachés de Laravel: siempre"

  if [[ $simular -eq 1 ]]; then
    ok "Simulación: no se cambió nada."
    return 0
  fi

  ANTES=$actual
  trap 'al_fallar $LINENO' ERR
  local inicio=$SECONDS

  if [[ $mantencion -eq 1 ]]; then
    paso "Mantención (revisar en $URL/$SECRETO)"
    php artisan down --retry=60 --secret="$SECRETO"
    EN_MANTENCION=1
  fi

  paso "Actualizando el código"
  git merge --ff-only --quiet origin/main
  ok "$(git log --oneline -1)"

  if [[ $composer -eq 1 ]]; then
    paso "composer install"
    "${COMPOSER[@]}" install --no-dev --optimize-autoloader --no-interaction
  fi

  if [[ $npm_ci -eq 1 ]]; then
    paso "npm ci"
    npm ci --no-audit --no-fund
  fi

  if [[ $build -eq 1 ]]; then
    paso "npm run build"
    npm run build
  fi

  if [[ $migrar -eq 1 ]]; then
    paso "Migraciones"
    php artisan migrate --force
  fi

  paso "Cachés de Laravel"
  php artisan optimize:clear >/dev/null
  php artisan config:cache
  php artisan route:cache
  php artisan event:cache

  if [[ $EN_MANTENCION -eq 1 ]]; then
    paso "Saliendo de mantención"
    php artisan up
    EN_MANTENCION=0
  fi

  paso "Probando el sitio"
  local codigo
  codigo=$(curl -s -o /dev/null -w '%{http_code}' --max-time 20 "$URL/" || true)
  trap - ERR
  if [[ "$codigo" != 200 ]]; then
    falla "$URL respondió $codigo (se esperaba 200). Revisa storage/logs/laravel.log."
  fi

  ok "Deploy listo en $((SECONDS - inicio)) s: $(git log --oneline -1) · $URL responde 200"
}

main "$@"
exit $?
