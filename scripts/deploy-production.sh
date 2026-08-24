#!/usr/bin/env bash
set -Eeuo pipefail

COMMAND="${1:-status}"
shift || true

LIVE="${PRUMO_LIVE_PATH:-$PWD}"
ARCHIVE=""
SOURCE=""
KEEP="${PRUMO_RELEASE_KEEP:-5}"
CONFIRM="${PRUMO_DEPLOY_CONFIRM:-}"

while [[ $# -gt 0 ]]; do
  case "$1" in
    --live) LIVE="$2"; shift 2 ;;
    --archive) ARCHIVE="$2"; shift 2 ;;
    --source) SOURCE="$2"; shift 2 ;;
    --keep) KEEP="$2"; shift 2 ;;
    *) echo "[ERRO] Argumento desconhecido: $1" >&2; exit 2 ;;
  esac
done

LIVE="$(cd "$(dirname "$LIVE")" && pwd)/$(basename "$LIVE")"
PARENT="$(dirname "$LIVE")"
STATE="$PARENT/.prumo-deploy"
RELEASES="$STATE/releases"
SHARED="$STATE/shared"
PREVIOUS="$STATE/previous"

log() { printf '[%s] %s\n' "$1" "$2"; }
fail() { log ERRO "$1" >&2; exit 1; }
version_of() { [[ -f "$1/VERSION" ]] && tr -d '\r\n ' < "$1/VERSION" || true; }
require_release() {
  [[ -f "$1/artisan" && -f "$1/composer.json" && -f "$1/VERSION" ]] || fail "Release inválida em $1."
}
ensure_runtime_dirs() {
  local root="$1"
  mkdir -p "$root/bootstrap/cache" \
    "$root/storage/framework/cache/data" \
    "$root/storage/framework/sessions" \
    "$root/storage/framework/views" \
    "$root/storage/logs" \
    "$root/storage/app/private"
  chmod 775 "$root/bootstrap/cache" "$root/storage" "$root/storage/framework" \
    "$root/storage/framework/cache" "$root/storage/framework/cache/data" \
    "$root/storage/framework/sessions" "$root/storage/framework/views" "$root/storage/logs" || true
}
atomic_link() {
  local target="$1"
  local link="$2"
  local tmp="${link}.next.$$"
  ln -s "$target" "$tmp"
  if mv -Tf "$tmp" "$link" 2>/dev/null; then
    return 0
  fi
  rm -f "$link"
  mv "$tmp" "$link"
}

case "$COMMAND" in
  status)
    echo "PRUMO - DEPLOY DE PRODUCAO"
    echo "Live    : $LIVE"
    echo "Estado  : $STATE"
    if [[ -L "$LIVE" ]]; then
      target="$(readlink -f "$LIVE")"
      echo "Atual   : $target"
      echo "Versao  : $(version_of "$target")"
    elif [[ -d "$LIVE" ]]; then
      echo "Atual   : diretorio fisico (modo legado)"
      echo "Versao  : $(version_of "$LIVE")"
      echo "[INFO] Execute init explicitamente para habilitar releases por troca de symlink."
    else
      echo "[ERRO] Caminho live nao existe."
      exit 1
    fi
    if [[ -L "$PREVIOUS" ]]; then
      prev="$(readlink -f "$PREVIOUS")"
      echo "Anterior: $prev ($(version_of "$prev"))"
    fi
    ;;

  init)
    [[ "$CONFIRM" == "ATOMIC" ]] || fail "Inicializacao exige PRUMO_DEPLOY_CONFIRM=ATOMIC."
    [[ -d "$LIVE" && ! -L "$LIVE" ]] || fail "init exige que --live seja o diretorio fisico atual."
    require_release "$LIVE"
    [[ -f "$LIVE/.env" ]] || fail ".env nao encontrado no live atual."
    mkdir -p "$RELEASES" "$SHARED"
    [[ ! -e "$SHARED/.env" && ! -e "$SHARED/storage" ]] || fail "Area compartilhada ja existe; revise $SHARED antes de repetir init."

    version="$(version_of "$LIVE")"
    stamp="$(date +%Y%m%d-%H%M%S)"
    initial="$RELEASES/${version:-legacy}-$stamp-initial"

    log INFO "Ativando manutencao antes de converter o layout."
    (cd "$LIVE" && php artisan down --retry=10) || true
    mv "$LIVE/.env" "$SHARED/.env"
    mv "$LIVE/storage" "$SHARED/storage"
    ln -s "$SHARED/.env" "$LIVE/.env"
    ln -s "$SHARED/storage" "$LIVE/storage"
    ensure_runtime_dirs "$LIVE"

    mv "$LIVE" "$initial"
    ln -s "$initial" "$LIVE"
    (cd "$LIVE" && php artisan up) || true
    log OK "Layout de releases inicializado. Atual: $initial"
    ;;

  deploy)
    [[ -L "$LIVE" ]] || fail "O live ainda nao usa symlink. Execute init primeiro, com confirmacao explicita."
    [[ -f "$SHARED/.env" && -d "$SHARED/storage" ]] || fail "Area compartilhada incompleta em $SHARED."
    mkdir -p "$RELEASES"

    stamp="$(date +%Y%m%d-%H%M%S)"
    staging="$RELEASES/.staging-$stamp-$$"
    mkdir -p "$staging"
    trap 'rm -rf "$staging" 2>/dev/null || true' EXIT

    if [[ -n "$ARCHIVE" ]]; then
      command -v unzip >/dev/null 2>&1 || fail "unzip nao esta disponivel no servidor."
      [[ -f "$ARCHIVE" ]] || fail "Arquivo nao encontrado: $ARCHIVE"
      unzip -q "$ARCHIVE" -d "$staging"
    elif [[ -n "$SOURCE" ]]; then
      [[ -d "$SOURCE" ]] || fail "Diretorio fonte nao encontrado: $SOURCE"
      cp -a "$SOURCE/." "$staging/"
    else
      fail "Informe --archive /caminho/release.zip ou --source /caminho/release."
    fi

    require_release "$staging"
    version="$(version_of "$staging")"
    [[ -n "$version" ]] || fail "VERSION vazio na release preparada."
    release="$RELEASES/$version-$stamp"

    log INFO "Validando o pacote antes de conectar arquivos compartilhados."
    (cd "$staging" && php scripts/validate_release.php)

    rm -rf "$staging/.env" "$staging/storage"
    ln -s "$SHARED/.env" "$staging/.env"
    ln -s "$SHARED/storage" "$staging/storage"
    ensure_runtime_dirs "$staging"

    log INFO "Instalando dependencias da release $version."
    (cd "$staging" && composer install --no-dev --prefer-dist --optimize-autoloader --no-interaction)

    current="$(readlink -f "$LIVE")"
    log INFO "Criando backup do banco antes da migracao."
    (cd "$current" && php artisan prumo:backup --keep=14)
    (cd "$current" && php artisan down --retry=10) || true

    rollback_code() {
      log ERRO "Falha antes da ativacao. Reabrindo a release atual."
      (cd "$current" && php artisan up) || true
    }
    trap 'rollback_code' ERR

    log INFO "Aplicando migrations e caches na release preparada."
    (cd "$staging" && php artisan optimize:clear)
    (cd "$staging" && php artisan migrate --force)
    (cd "$staging" && php artisan config:cache)
    (cd "$staging" && php artisan route:cache)
    (cd "$staging" && php artisan view:cache)
    (cd "$staging" && php artisan prumo:production-check)
    (cd "$staging" && php artisan prumo:commercial-check)

    mv "$staging" "$release"
    trap - EXIT ERR
    ln -sfn "$current" "$PREVIOUS"
    atomic_link "$release" "$LIVE"
    (cd "$LIVE" && php artisan up) || true

    if command -v curl >/dev/null 2>&1; then
      app_url="$(grep -E '^APP_URL=' "$SHARED/.env" | tail -n 1 | cut -d= -f2- | tr -d '\r' | sed 's/^"//; s/"$//; s:/*$::' || true)"
      if [[ -n "$app_url" ]] && ! curl -fsS --max-time 20 "$app_url/health/ready" >/dev/null; then
        log ERRO "Health HTTP falhou apos a troca. Restaurando codigo anterior."
        atomic_link "$current" "$LIVE"
        (cd "$LIVE" && php artisan up) || true
        exit 1
      fi
    fi

    log OK "Release $version ativada em $LIVE."

    mapfile -t old_releases < <(find "$RELEASES" -mindepth 1 -maxdepth 1 -type d ! -name '.*' -printf '%T@ %p\n' | sort -nr | awk '{print $2}')
    if (( ${#old_releases[@]} > KEEP )); then
      for old in "${old_releases[@]:KEEP}"; do
        [[ "$old" == "$current" || "$old" == "$release" ]] && continue
        rm -rf "$old"
      done
    fi
    ;;

  rollback)
    [[ -L "$LIVE" ]] || fail "Live nao usa o layout de releases."
    [[ -L "$PREVIOUS" ]] || fail "Nenhuma release anterior registrada."
    current="$(readlink -f "$LIVE")"
    previous="$(readlink -f "$PREVIOUS")"
    require_release "$previous"
    log INFO "Voltando codigo de $(version_of "$current") para $(version_of "$previous")."
    (cd "$current" && php artisan down --retry=10) || true
    atomic_link "$previous" "$LIVE"
    ln -sfn "$current" "$PREVIOUS"
    (cd "$LIVE" && php artisan optimize:clear && php artisan config:cache && php artisan route:cache && php artisan view:cache && php artisan up)
    log OK "Rollback de codigo concluido. Migrations nao sao revertidas automaticamente."
    ;;

  *)
    cat <<'EOF'
Uso:
  bash scripts/deploy-production.sh status [--live CAMINHO]
  PRUMO_DEPLOY_CONFIRM=ATOMIC bash scripts/deploy-production.sh init --live CAMINHO
  bash scripts/deploy-production.sh deploy --live CAMINHO --archive RELEASE.zip
  bash scripts/deploy-production.sh deploy --live CAMINHO --source DIRETORIO
  bash scripts/deploy-production.sh rollback --live CAMINHO
EOF
    exit 2
    ;;
esac
