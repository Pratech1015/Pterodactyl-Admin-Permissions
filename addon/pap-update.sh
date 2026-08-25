#!/bin/bash

# Pterodactyl Admin Permissions (PAP) - Auto-Update Script
# Checks for new commits in the addon repo and applies them cleanly.
# Intended to be run via cron every minute when PAP_AUTO_UPDATE=true.
#
# Env vars (read from the panel's .env):
#   PAP_AUTO_UPDATE  = true|false  (default: true)
#   PAP_REPO_PATH    = absolute path to the addon git repo
#
# Can also be run manually:
#   bash /var/www/pterodactyl/pap-update.sh          # normal run
#   bash /var/www/pterodactyl/pap-update.sh --force  # skip commit check

set -euo pipefail

FORCE=0
[ "${1:-}" = "--force" ] && FORCE=1

SCRIPT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
PANEL_PATH="$SCRIPT_DIR"

# ── helpers ──────────────────────────────────────────────────────────────
log() { echo "[$(date '+%Y-%m-%d %H:%M:%S')] PAP: $*"; }

read_env() {
    local key="$1" default="${2:-}"
    local val
    val=$(grep -oP "^${key}=\K.*" "$PANEL_PATH/.env" 2>/dev/null || true)
    echo "${val:-$default}"
}

run_artisan() {
    local cmd="$1"
    if [ "$(id -u)" -eq 0 ]; then
        local owner
        owner=$(stat -c '%U' "$PANEL_PATH/bootstrap/cache" 2>/dev/null || echo "www-data")
        if id "$owner" >/dev/null 2>&1; then
            sudo -u "$owner" php "$PANEL_PATH/artisan" $cmd 2>/dev/null
        else
            php "$PANEL_PATH/artisan" $cmd 2>/dev/null
        fi
    else
        php "$PANEL_PATH/artisan" $cmd 2>/dev/null
    fi
}

# ── read config ──────────────────────────────────────────────────────────
AUTO_UPDATE=$(read_env "PAP_AUTO_UPDATE" "true")
REPO_PATH=$(read_env "PAP_REPO_PATH" "")

if [ "$AUTO_UPDATE" != "true" ]; then
    exit 0
fi

if [ -z "$REPO_PATH" ] || [ ! -d "$REPO_PATH/.git" ]; then
    log "Warning: PAP_REPO_PATH not set or invalid ($REPO_PATH). Skipping."
    exit 0
fi

# ── lock (prevent concurrent runs) ──────────────────────────────────────
LOCK="/tmp/pap-update.lock"
if [ -f "$LOCK" ]; then
    lock_age=$(( $(date +%s) - $(stat -c %Y "$LOCK" 2>/dev/null || echo 0) ))
    if [ "$lock_age" -lt 300 ]; then
        exit 0
    fi
    rm -f "$LOCK"
fi
touch "$LOCK"
trap 'rm -f "$LOCK"' EXIT

# ── check for new commits ───────────────────────────────────────────────
cd "$REPO_PATH"
git fetch --quiet origin 2>/dev/null || { log "Warning: git fetch failed."; exit 0; }

LOCAL=$(git rev-parse HEAD 2>/dev/null || true)
REMOTE=$(git rev-parse @{u} 2>/dev/null || git rev-parse origin/main 2>/dev/null || git rev-parse origin/master 2>/dev/null || true)

if [ "$FORCE" -ne 1 ] && { [ -z "$REMOTE" ] || [ "$LOCAL" = "$REMOTE" ]; }; then
    exit 0
fi

log "Update detected: ${LOCAL:0:7} -> ${REMOTE:0:7}"

# ── backup current state ────────────────────────────────────────────────
BACKUP_DIR="/tmp/pap-backup-$(date +%s)"
mkdir -p "$BACKUP_DIR"
cp -a "$PANEL_PATH/config/admin-logs.php" "$BACKUP_DIR/" 2>/dev/null || true
cp -a "$PANEL_PATH/config/permissions.php" "$BACKUP_DIR/" 2>/dev/null || true

# ── pull ────────────────────────────────────────────────────────────────
git pull --quiet origin 2>/dev/null || { log "Error: git pull failed."; exit 1; }

# ── run installer (idempotent) ──────────────────────────────────────────
log "Running installer..."
bash "$REPO_PATH/install.sh" "$PANEL_PATH" 2>&1 | tail -5

# ── sync database ───────────────────────────────────────────────────────
log "Running migrations..."
run_artisan "migrate --force"

# ── rebuild caches ──────────────────────────────────────────────────────
log "Rebuilding caches..."
run_artisan "config:clear"
run_artisan "route:clear"
run_artisan "view:clear"
run_artisan "config:cache"
run_artisan "route:cache"
run_artisan "view:cache"

# ── fix ownership ───────────────────────────────────────────────────────
if [ "$(id -u)" -eq 0 ]; then
    PANEL_OWNER=$(stat -c '%U' "$PANEL_PATH/bootstrap/cache" 2>/dev/null || echo "www-data")
    PANEL_GROUP=$(stat -c '%G' "$PANEL_PATH/bootstrap/cache" 2>/dev/null || echo "www-data")
    chown -R "$PANEL_OWNER:$PANEL_GROUP" "$PANEL_PATH/bootstrap/cache" "$PANEL_PATH/storage" 2>/dev/null || true
fi

# ── cleanup ─────────────────────────────────────────────────────────────
rm -rf "$BACKUP_DIR"
log "Update complete."
