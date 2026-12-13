#!/usr/bin/env bash
# Ejecuta con Claude la próxima fase pendiente de docs/PANEL-BLADE.md:
#   scripts/panel-fase.sh [--simular | --todas | --continuar ["indicación"]]
# Toma del documento la fase, el modelo y el esfuerzo. Al volver corre tests y build,
# hace commit y marca la fase. Nunca hace push ni deploy.

set -Eeuo pipefail

cd "$(dirname "${BASH_SOURCE[0]}")/.."

PLAN="docs/PANEL-BLADE.md"
YO="scripts/panel-fase.sh"
REGISTROS="storage/logs/panel"        # ignorado por git
PENDIENTE="$REGISTROS/pendiente"      # «clave sesión commit-base» de la fase sin cerrar

# Los avisos de Telegram son reales: sin credenciales, App\Support\Telegram no envía nada.
export TELEGRAM_BOT_TOKEN="" TELEGRAM_CHAT_ID=""
# Que use la suscripción y no una clave de API, y que se pueda lanzar desde otra sesión de Claude.
unset ANTHROPIC_API_KEY CLAUDECODE

PERMITIDO=(
  "Bash(php artisan *)" "Bash(php -l *)" "Bash(php -v)"
  "Bash(npm run build*)" "Bash(npm install *)" "Bash(npm uninstall *)" "Bash(node *)"
  "Bash(composer dump-autoload*)" "Bash(git rm *)" "Bash(git mv *)"
)
# Lo denegado manda sobre lo permitido, también sobre ~/.claude/settings.json.
# config:cache y optimize: con la configuración en caché los tests ignoran phpunit.xml
# y RefreshDatabase borraría la base local.
DENEGADO=(
  "Bash(git push*)" "Bash(git commit*)" "Bash(git add*)" "Bash(ssh *)"
  "Bash(php artisan migrate*)" "Bash(php artisan db:*)" "Bash(php artisan config:cache*)"
  "Bash(php artisan optimize)" "Bash(php artisan key:*)" "Read(./.env)" "Edit(./.env)"
)
ESQUEMA='{"type":"object","additionalProperties":false,
  "required":["completa","resumen","nota","por_revisar"],
  "properties":{
    "completa":{"type":"boolean","description":"true solo si la fase quedó hecha entera"},
    "resumen":{"type":"array","items":{"type":"string"},"description":"3 a 6 puntos para el mensaje de commit: qué cambió"},
    "nota":{"type":"string","description":"Una línea con lo que la fase siguiente debe saber"},
    "por_revisar":{"type":"array","items":{"type":"string"},"description":"Qué mirar en el navegador, y lo que falte o haya quedado en duda"}}}'

paso()  { printf '\n\033[1;34m▶ %s\033[0m\n' "$*"; }
ok()    { printf '\033[1;32m✔ %s\033[0m\n' "$*"; }
falla() { printf '\n\033[1;31m✘ %s\033[0m\n' "$*" >&2; exit 1; }

uso() {
  cat <<'TXT'
Uso: panel-fase.sh [opción]
  (sin opción)             Hace la próxima fase pendiente y se detiene.
  --simular                Muestra qué fase, modelo y encargo se usarían, sin lanzar nada.
  --todas                  Encadena las fases hasta el final o hasta la primera que falle.
  --continuar ["texto"]    Retoma la fase que quedó a medias, en la misma conversación.
TXT
}

# Cambios sin commit, aparte del plan y de este script.
cambios() { git status --porcelain -- . ":(exclude)$PLAN" ":(exclude)$YO"; }

# Deja en FASE, CLAVE, MODELO y ESFUERZO la primera fase sin marcar. Falla si no queda ninguna.
proxima_fase() {
  FASE=$(sed -n 's/^- \[ \] //p' "$PLAN" | sed -n 1p)
  [[ -n "$FASE" ]] || return 1
  local inicio
  if [[ "$FASE" =~ ^([0-9]+)\. ]]; then
    CLAVE="${BASH_REMATCH[1]}"; inicio="| $CLAVE. "
  else
    CLAVE="final"; inicio="| $FASE "
  fi
  read -r MODELO ESFUERZO < <(awk -F'|' -v i="$inicio" \
    'index($0, i) == 1 { gsub(/[* ]/, "", $3); gsub(/ /, "", $4); print tolower($3), $4; exit }' "$PLAN") || true
  [[ "$MODELO" =~ ^(opus|sonnet|haiku)$ && "$ESFUERZO" =~ ^(low|medium|high)$ ]] \
    || falla "No encontré modelo y esfuerzo válidos para «$FASE» en la tabla de $PLAN."
}

encargo() {
  if [[ "$CLAVE" == final ]]; then
    local primero
    primero=$(git log --reverse --format=%H --grep='^Panel en Blade, fase 1:' | sed -n 1p)
    [[ -n "$primero" ]] || falla "No encontré el commit de la fase 1 para la revisión final."
    cat <<TXT
Lee $PLAN. Las fases ya están hechas; te toca la «Revisión final».
Revisa el conjunto de cambios (git diff $primero^ HEAD, por partes) buscando errores reales: permisos, validaciones o notificaciones perdidas al trasladar, enlaces rotos, pérdida de archivos o de textos, restos de Vue o de /api. Haz las comprobaciones de «Después de la fase 8» que se puedan hacer sin navegador.
Corrige lo que esté mal, con su test. No agregues funciones ni cambies el diseño.
TXT
  else
    cat <<TXT
Lee $PLAN y haz solo la fase «$FASE», completa, con sus tests. Eres el agente de esa fase: las notas de las fases anteriores están en «Avance», y las decisiones ya están tomadas.
TXT
  fi
  cat <<TXT

Reglas:
- Trabajas sin nadie que responda preguntas. Ante una duda menor, elige lo más simple y anótalo en por_revisar.
- No hagas commit ni marques la fase en $PLAN: lo hace el script que te lanzó, después de correr los tests y el build.
- La base local tiene datos reales: con tinker solo lectura. Este plan no necesita migraciones; si crees que falta una, detente y explícalo.
- No borres ni debilites tests para que pasen.
- Archivos de prueba o temporales, fuera del repositorio.
- Crea y cambia archivos con Write y Edit, nunca con cat o heredoc en Bash. En Bash, órdenes cortas y de a una, sin cd, llaves {a,b} ni bucles: las compuestas se rechazan solas y no hay nadie que las apruebe.
- Antes de terminar: php artisan test en verde y npm run build sin errores.
- Si no alcanzas a terminar, responde completa=false y di qué falta en por_revisar.
TXT
}

limpiar_config() {
  php artisan config:clear >/dev/null || true
  [[ ! -e bootstrap/cache/config.php ]] \
    || falla "No pude borrar bootstrap/cache/config.php: con él, los tests usarían la base local."
}

# lanzar <nueva|seguir> <encargo>: muestra el avance y deja la respuesta en RESPUESTA (JSON).
lanzar() {
  local registro sesion estado=0 fin
  limpiar_config
  registro="$REGISTROS/fase-$CLAVE-$(date +%Y%m%d-%H%M%S).jsonl"
  if [[ "$1" == nueva ]]; then sesion=(--session-id "$SESION"); else sesion=(--resume "$SESION"); fi
  echo "Registro: $registro"

  claude -p "${sesion[@]}" --model "$MODELO" --effort "$ESFUERZO" \
      --permission-mode acceptEdits --permission-prompts none --strict-mcp-config \
      --tools "Bash,Read,Edit,Write" --allowedTools "${PERMITIDO[@]}" --disallowedTools "${DENEGADO[@]}" \
      --output-format stream-json --verbose --json-schema "$ESQUEMA" <<<"$2" 9>&- \
    | tee "$registro" \
    | jq -Rr --unbuffered 'fromjson? | select(.type == "assistant") | .message.content[]?
        | if .type == "text" then .text
          elif .type == "tool_use" and .name != "StructuredOutput" then
            "  · \(.name) \((.input.file_path // .input.description // .input.command // "") | split("\n")[0] | .[0:110])"
          else empty end' || estado=$?

  fin=$(jq -Rc 'fromjson? | select(.type == "result")' "$registro" | tail -n 1)
  if [[ $estado -ne 0 || -z "$fin" ]] || ! jq -e '(.is_error | not) and .structured_output' <<<"$fin" >/dev/null; then
    jq -r '.result // .subtype // empty' <<<"${fin:-{\}}" >&2
    falla "Claude no terminó la fase (¿límite de uso? mira /usage). Para retomarla: $YO --continuar"
  fi
  RESPUESTA=$(jq -c .structured_output <<<"$fin")
}

# Corre tests y build. Si algo falla, deja el final de la salida en ERROR.
verificar() {
  local salida="$REGISTROS/verificacion.log"
  ERROR=""
  paso "Tests y build"
  limpiar_config
  if ! php artisan test >"$salida" 2>&1; then
    ERROR="php artisan test falló:"$'\n'"$(tail -n 60 "$salida")"
    return 1
  fi
  ok "$(grep -E '^ *Tests:' "$salida" | sed 's/^ *//')"
  if ! npm run build >"$salida" 2>&1; then
    ERROR="npm run build falló:"$'\n'"$(tail -n 40 "$salida")"
    return 1
  fi
  ok "$(grep -E 'built in' "$salida" || echo 'Build listo')"
}

exigir_completa() {
  jq -e .completa <<<"$RESPUESTA" >/dev/null && return 0
  jq -r '.por_revisar[] | "  - " + .' <<<"$RESPUESTA"
  falla "Claude avisó que la fase no quedó completa (arriba). No hice commit. Para seguir: $YO --continuar \"indicación\""
}

cerrar_fase() {
  local titulo firma nota hash=""
  [[ "$(git rev-parse HEAD)" == "$BASE" ]] || falla "Aparecieron commits durante la fase. Revísalos antes de seguir."
  if [[ "$CLAVE" == final ]]; then titulo="Panel en Blade: revisión final"
  else titulo="Panel en Blade, fase $CLAVE: ${FASE#*. }"; fi
  firma="Co-Authored-By: Claude ${MODELO^} 5.5 <noreply@anthropic.com>"

  paso "Commit"
  if [[ -n "$(cambios)" ]]; then
    git add -A
    git commit --quiet -F - <<TXT
$titulo

$(jq -r '.resumen[] | "- " + .' <<<"$RESPUESTA")

$firma
TXT
    hash=$(git rev-parse --short HEAD)
    git show --stat --format='%h %s' HEAD | tail -n 25
    local borrados
    borrados=$(git show --diff-filter=D --name-only --format= HEAD -- tests)
    [[ -z "$borrados" ]] || printf '\033[1;33m! Tests borrados en esta fase, conviene mirarlos:\033[0m\n%s\n' "$borrados"
  elif [[ "$CLAVE" != final ]]; then
    falla "Claude dio la fase por hecha, pero no hay cambios."
  fi

  nota=$(jq -r '.nota | gsub("\\s+"; " ")' <<<"$RESPUESTA")
  # Por ENVIRON y no con -v, para que awk no interprete las barras invertidas de la nota.
  ANTES="- [ ] $FASE" DESPUES="- [x] $FASE — ${hash:-sin cambios}. $nota" \
    awk '$0 == ENVIRON["ANTES"] { $0 = ENVIRON["DESPUES"] } { print }' "$PLAN" >"$REGISTROS/plan.md"
  cat "$REGISTROS/plan.md" >"$PLAN"
  rm -f "$REGISTROS/plan.md" "$PENDIENTE"
  git add "$PLAN"
  git commit --quiet -m "Plan del panel: cerrada «$FASE»" -m "$firma"
}

# hacer_fase <nueva|seguir> <encargo>
hacer_fase() {
  local inicio=$SECONDS
  paso "$FASE · $MODELO, esfuerzo $ESFUERZO"
  lanzar "$1" "$2"
  exigir_completa
  if ! verificar; then
    paso "Algo falló: se lo devuelvo a Claude una vez"
    lanzar seguir "Al cerrar la fase, la verificación falló. Corrígelo y vuelve a responder con el resumen de toda la fase."$'\n\n'"$ERROR"
    exigir_completa
    verificar || { echo "$ERROR" >&2; falla "Sigue fallando. No hice commit. Para seguir: $YO --continuar \"indicación\""; }
  fi
  cerrar_fase
  ok "Lista en $(( (SECONDS - inicio) / 60 )) min: $FASE"
  echo "Por revisar en el navegador:"
  jq -r '.por_revisar[] | "  - " + .' <<<"$RESPUESTA"
}

main() {
  local modo="una" texto=""
  case "${1:-}" in
    "")          ;;
    --simular)   modo="simular" ;;
    --todas)     modo="todas" ;;
    --continuar) modo="continuar"; texto="${2:-La ejecución se interrumpió. Mira git status y termina la fase.}" ;;
    -h|--help)   uso; exit 0 ;;
    *)           uso; falla "Opción desconocida: $1" ;;
  esac

  local programa
  for programa in claude jq php npm flock; do
    command -v "$programa" >/dev/null || falla "Falta $programa."
  done

  proxima_fase || { ok "No quedan fases pendientes en $PLAN."; exit 0; }

  if [[ "$modo" == simular ]]; then
    echo "Fase:     $FASE"
    echo "Modelo:   $MODELO, esfuerzo $ESFUERZO"
    echo "Rama:     $(git branch --show-current)"
    [[ -z "$(cambios)" ]] || printf 'Ojo: hay cambios sin commit, así no partiría:\n%s\n' "$(cambios)"
    printf '\nEncargo:\n%s\n' "$(encargo)"
    exit 0
  fi

  mkdir -p "$REGISTROS"
  exec 9>"$REGISTROS/.candado"
  flock -n 9 || falla "Ya hay una fase corriendo."

  if [[ "$modo" == continuar ]]; then
    local clave
    [[ -f "$PENDIENTE" ]] || falla "No hay ninguna fase a medias."
    read -r clave SESION BASE <"$PENDIENTE"
    [[ "$clave" == "$CLAVE" ]] || falla "Lo que quedó a medias es la fase $clave, pero la próxima del plan es «$FASE»."
    hacer_fase seguir "$texto"
    return 0
  fi

  while true; do
    if [[ -n "$(cambios)" ]]; then
      cambios
      [[ ! -f "$PENDIENTE" ]] || falla "Quedó una fase a medias (arriba sus cambios). Para retomarla: $YO --continuar"
      falla "Hay cambios sin commit (arriba). Guárdalos antes de partir, para no mezclarlos con la fase."
    fi
    SESION=$(</proc/sys/kernel/random/uuid)
    BASE=$(git rev-parse HEAD)
    local pedido
    pedido=$(encargo)
    echo "$CLAVE $SESION $BASE" >"$PENDIENTE"
    hacer_fase nueva "$pedido"
    [[ "$modo" == todas ]] || break
    proxima_fase || { ok "Plan terminado."; return 0; }
  done
  printf '\nRevisa en el navegador y mira /usage. La siguiente: %s\n' "$YO"
}

main "$@"
exit $?
