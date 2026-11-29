#!/bin/sh
# =============================================================================
# Auto-update client Docker (dipanggil cron). Aman dijalankan berulang.
#   ./auto-update.sh --install     # daftahkan cron tiap 30 menit
#   ./auto-update.sh --uninstall   # hapus cron
#   touch AUTO_UPDATE_DISABLED     # jeda sementara
# =============================================================================
set -eu

INSTALLER_DIR="$(cd "$(dirname "$0")" && pwd)"
PROJECT_DIR="$(cd "$INSTALLER_DIR/../.." && pwd)"
LOG_FILE="$INSTALLER_DIR/auto-update.log"
LOCK_FILE="$INSTALLER_DIR/.auto-update.lock"
DISABLE_FILE="$INSTALLER_DIR/AUTO_UPDATE_DISABLED"
CRON_TAG="UTE-Parts-Client-AutoUpdate"

log() { echo "$(date '+%Y-%m-%d %H:%M:%S') $*" | tee -a "$LOG_FILE"; }

install_cron() {
    (crontab -l 2>/dev/null || true) | grep -v "$CRON_TAG" > /tmp/ute-cron.$$
    echo "*/30 * * * * $INSTALLER_DIR/auto-update.sh >/dev/null 2>&1 # $CRON_TAG" >> /tmp/ute-cron.$$
    crontab /tmp/ute-cron.$$
    rm -f /tmp/ute-cron.$$
    log "Cron terdaftar (tiap 30 menit)."
}

uninstall_cron() {
    (crontab -l 2>/dev/null || true) | grep -v "$CRON_TAG" > /tmp/ute-cron.$$
    crontab /tmp/ute-cron.$$
    rm -f /tmp/ute-cron.$$
    log "Cron dihapus."
}

case "${1:-}" in
    --install) install_cron; exit 0 ;;
    --uninstall) uninstall_cron; exit 0 ;;
esac

if [ -f "$DISABLE_FILE" ]; then log "Auto-update dinonaktifkan."; exit 0; fi
if [ -e "$LOCK_FILE" ]; then log "Proses lain masih berjalan - lewati."; exit 0; fi

echo $$ > "$LOCK_FILE"
trap 'rm -f "$LOCK_FILE"' EXIT INT TERM

LOCAL="$(git -C "$PROJECT_DIR" rev-parse HEAD)"
git -C "$PROJECT_DIR" fetch origin main --quiet
REMOTE="$(git -C "$PROJECT_DIR" rev-parse origin/main)"

if [ "$LOCAL" = "$REMOTE" ]; then
    log "Sudah mutakhir (${LOCAL%${LOCAL#???????}})."
    exit 0
fi

log "Update terdeteksi: ${LOCAL%${LOCAL#???????}} -> ${REMOTE%${REMOTE#???????}}."
git -C "$PROJECT_DIR" pull --ff-only origin main >> "$LOG_FILE" 2>&1
COMMIT="$(git -C "$PROJECT_DIR" rev-parse --short HEAD)"

docker build --build-arg "VERSION_COMMIT=$COMMIT" -t ute-parts-client:latest \
    -f "$INSTALLER_DIR/Dockerfile" "$PROJECT_DIR" >> "$LOG_FILE" 2>&1
cd "$INSTALLER_DIR"
docker compose up -d --force-recreate app >> "$LOG_FILE" 2>&1

log "Selesai. Client sekarang pakai commit $COMMIT."

