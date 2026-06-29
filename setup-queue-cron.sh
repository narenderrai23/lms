#!/usr/bin/env bash
#
# setup-queue-cron.sh — automatic Linux setup for the LMS background processes.
#
# Installs and starts:
#   1. A Supervisor-managed queue worker  (php artisan queue:work redis ...)
#   2. The scheduler cron entry           (* * * * * php artisan schedule:run)
#
# Safe to re-run: every step is idempotent. See docs/setup-queue-and-cron-linux.md.
#
# Usage:
#   sudo ./setup-queue-cron.sh [options]
#
# Options:
#   --php PATH         PHP binary to use            (default: auto-detected `php`)
#   --user NAME        OS user to run worker/cron   (default: www-data if present, else $SUDO_USER/$USER)
#   --queue NAME       Queue name to process        (default: default)
#   --timeout SECONDS  Worker --timeout             (default: 1800, must be >= the longest job)
#   --workers N        Number of parallel workers   (default: 1)
#   --log PATH         Save a copy of all output    (default: ./setup-queue-cron.txt)
#   --no-supervisor    Skip the Supervisor worker setup
#   --no-cron          Skip the scheduler cron setup
#   -h, --help         Show this help

set -euo pipefail

# ---------------------------------------------------------------------------
# Defaults & argument parsing
# ---------------------------------------------------------------------------
APP_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
PHP_BIN=""
RUN_USER=""
QUEUE="default"
TIMEOUT="1800"
WORKERS="1"
LOG_FILE=""
DO_SUPERVISOR=1
DO_CRON=1

PROGRAM_NAME="lms-worker"
SUPERVISOR_CONF="/etc/supervisor/conf.d/${PROGRAM_NAME}.conf"
CRON_MARKER="# lms-scheduler"

# Colours (disabled when not a TTY)
if [ -t 1 ]; then
  RED=$'\033[0;31m'; GREEN=$'\033[0;32m'; YELLOW=$'\033[1;33m'; BLUE=$'\033[0;34m'; NC=$'\033[0m'
else
  RED=""; GREEN=""; YELLOW=""; BLUE=""; NC=""
fi
info()  { echo "${BLUE}==>${NC} $*"; }
ok()    { echo "${GREEN}  ✓${NC} $*"; }
warn()  { echo "${YELLOW}  !${NC} $*"; }
die()   { echo "${RED}  ✗ $*${NC}" >&2; exit 1; }

while [ $# -gt 0 ]; do
  case "$1" in
    --php)         PHP_BIN="${2:?}"; shift 2 ;;
    --user)        RUN_USER="${2:?}"; shift 2 ;;
    --queue)       QUEUE="${2:?}"; shift 2 ;;
    --timeout)     TIMEOUT="${2:?}"; shift 2 ;;
    --workers)     WORKERS="${2:?}"; shift 2 ;;
    --log)         LOG_FILE="${2:?}"; shift 2 ;;
    --no-supervisor) DO_SUPERVISOR=0; shift ;;
    --no-cron)     DO_CRON=0; shift ;;
    -h|--help)     awk 'NR==1{next} /^#/{sub(/^# ?/,""); print; next} {exit}' "$0"; exit 0 ;;
    *)             die "Unknown option: $1 (use --help)" ;;
  esac
done

# ---------------------------------------------------------------------------
# Logging — mirror all stdout/stderr to a .txt file (ANSI colours stripped from
# the file copy, kept on the console). Appends, with a per-run header.
# ---------------------------------------------------------------------------
LOG_FILE="${LOG_FILE:-$APP_DIR/setup-queue-cron.txt}"
exec > >(tee >(sed -u 's/\x1b\[[0-9;]*m//g' >> "$LOG_FILE")) 2>&1
printf '\n===== setup-queue-cron.sh — run at %s =====\n' "$(date '+%Y-%m-%d %H:%M:%S')"
echo "Log file: $LOG_FILE"

# ---------------------------------------------------------------------------
# Resolve defaults
# ---------------------------------------------------------------------------
[ -n "$PHP_BIN" ] || PHP_BIN="$(command -v php || true)"
[ -n "$PHP_BIN" ] || die "PHP not found. Install PHP or pass --php /path/to/php."

if [ -z "$RUN_USER" ]; then
  if id -u www-data >/dev/null 2>&1; then
    RUN_USER="www-data"
  else
    RUN_USER="${SUDO_USER:-$USER}"
  fi
fi

ARTISAN="$APP_DIR/artisan"
[ -f "$ARTISAN" ] || die "artisan not found at $ARTISAN — run this from inside the project."

WORKER_CMD="$PHP_BIN $ARTISAN queue:work redis --queue=${QUEUE} --tries=3 --timeout=${TIMEOUT} --sleep=3 --max-time=3600"
# stopwaitsecs must exceed the job timeout so a running job isn't killed on restart.
STOPWAIT=$(( TIMEOUT + 30 ))

info "Configuration"
echo "    App dir   : $APP_DIR"
echo "    PHP       : $PHP_BIN ($("$PHP_BIN" -r 'echo PHP_VERSION;'))"
echo "    Run user  : $RUN_USER"
echo "    Queue     : $QUEUE   Timeout: ${TIMEOUT}s   Workers: $WORKERS"

# ---------------------------------------------------------------------------
# Pre-flight checks
# ---------------------------------------------------------------------------
info "Pre-flight checks"

# Redis (the queue connection) must be reachable.
if command -v redis-cli >/dev/null 2>&1; then
  if redis-cli ping >/dev/null 2>&1; then
    ok "Redis responds to PING"
  else
    warn "redis-cli present but PING failed — start Redis before relying on the worker."
  fi
else
  warn "redis-cli not found — cannot verify Redis. Ensure Redis is running (QUEUE_CONNECTION=redis)."
fi

# QUEUE_CONNECTION sanity (best-effort).
if grep -qE '^QUEUE_CONNECTION=redis' "$APP_DIR/.env" 2>/dev/null; then
  ok ".env QUEUE_CONNECTION=redis"
else
  warn ".env QUEUE_CONNECTION is not 'redis' — the worker command targets the redis connection."
fi

# Ensure the failed_jobs table migration exists (does not run migrations).
if ! ls "$APP_DIR"/database/migrations/*create_failed_jobs_table* >/dev/null 2>&1; then
  warn "No failed_jobs migration found. Create + migrate it:"
  warn "    $PHP_BIN $ARTISAN queue:failed-table && $PHP_BIN $ARTISAN migrate"
fi

need_root() {
  if [ "$(id -u)" -ne 0 ]; then
    die "This step needs root. Re-run with: sudo $0 $*"
  fi
}

# ---------------------------------------------------------------------------
# 1) Supervisor queue worker
# ---------------------------------------------------------------------------
if [ "$DO_SUPERVISOR" -eq 1 ]; then
  info "Queue worker (Supervisor)"
  need_root

  if ! command -v supervisorctl >/dev/null 2>&1; then
    warn "Supervisor not installed. Install it with:"
    warn "    apt-get update && apt-get install -y supervisor"
    warn "Then re-run this script, or use --no-supervisor to skip."
    die  "Supervisor missing."
  fi

  install -d -m 0755 "$(dirname "$SUPERVISOR_CONF")"
  cat > "$SUPERVISOR_CONF" <<EOF
[program:${PROGRAM_NAME}]
process_name=%(program_name)s_%(process_num)02d
command=${WORKER_CMD}
directory=${APP_DIR}
autostart=true
autorestart=true
stopwaitsecs=${STOPWAIT}
user=${RUN_USER}
numprocs=${WORKERS}
redirect_stderr=true
stdout_logfile=${APP_DIR}/storage/logs/worker.log
stopasgroup=true
killasgroup=true
EOF
  ok "Wrote $SUPERVISOR_CONF"

  supervisorctl reread >/dev/null
  supervisorctl update >/dev/null
  supervisorctl restart "${PROGRAM_NAME}:*" >/dev/null 2>&1 || supervisorctl start "${PROGRAM_NAME}:*" >/dev/null
  ok "Worker started/restarted under Supervisor"
  supervisorctl status "${PROGRAM_NAME}:*" || true
else
  warn "Skipping Supervisor setup (--no-supervisor)."
fi

# ---------------------------------------------------------------------------
# 2) Scheduler cron entry
# ---------------------------------------------------------------------------
if [ "$DO_CRON" -eq 1 ]; then
  info "Scheduler (cron)"

  CRON_LINE="* * * * * cd ${APP_DIR} && ${PHP_BIN} artisan schedule:run >> /dev/null 2>&1 ${CRON_MARKER}"

  # Install into the run user's crontab (idempotent: replace any prior marked line).
  current="$(crontab -u "$RUN_USER" -l 2>/dev/null || true)"
  filtered="$(printf '%s\n' "$current" | grep -vF "$CRON_MARKER" || true)"
  { [ -n "$filtered" ] && printf '%s\n' "$filtered"; printf '%s\n' "$CRON_LINE"; } | crontab -u "$RUN_USER" - \
    || die "Failed to write crontab for $RUN_USER (need root to edit another user's crontab)."
  ok "Installed scheduler cron for user '$RUN_USER' (runs every minute)"
else
  warn "Skipping cron setup (--no-cron)."
fi

# ---------------------------------------------------------------------------
# Done
# ---------------------------------------------------------------------------
info "Done. Verify with:"
echo "    sudo supervisorctl status ${PROGRAM_NAME}:*"
echo "    crontab -u ${RUN_USER} -l | grep '${CRON_MARKER}'"
echo "    ${PHP_BIN} ${ARTISAN} schedule:list"
echo
echo "Reminder: after each deploy run  ${PHP_BIN} ${ARTISAN} queue:restart"
