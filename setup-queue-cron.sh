#!/usr/bin/env bash
#
# setup-queue-cron.sh — provision everything the background pipeline needs:
#
#   1. A queue worker (Supervisor)  — processes queued jobs, including the
#      video-watch flush (Modules\Course\Jobs\SyncWatchHistoryJob) and the
#      PDF→flipbook rasterizer (needs --timeout >= 1800).
#   2. The scheduler (cron)         — fires `schedule:run` every minute, which
#      drives SyncWatchHistoryJob (every minute) and watch:health (every 5 min)
#      plus backups/cleanups. Nothing time-based runs without this.
#
# Idempotent and safe to re-run. A full transcript is saved to
# ./setup-queue-cron.txt (override with --log).
#
# Usage:
#   sudo ./setup-queue-cron.sh                 # full install (worker + cron)
#   ./setup-queue-cron.sh --no-supervisor      # cron only (no root needed)
#   ./setup-queue-cron.sh --dev                # run worker + scheduler now (foreground, local dev)
#   ./setup-queue-cron.sh --horizon            # use Laravel Horizon as the worker
#   ./setup-queue-cron.sh --help
#
# Options:
#   --php <path>        PHP binary            (default: auto-detected)
#   --user <name>       OS user for worker/cron (default: sudo-invoking user or current)
#   --queue <name>      Queue to process      (default: default)
#   --timeout <secs>    Worker job timeout    (default: 1800 — for the PDF job)
#   --workers <n>       Supervisor numprocs   (default: 1)
#   --horizon           Run `artisan horizon` instead of `queue:work`
#   --no-supervisor     Skip the Supervisor worker install
#   --no-cron           Skip the scheduler cron entry
#   --dev               Foreground dev runner (worker + schedule:work); no install
#   --log <path>        Transcript file       (default: ./setup-queue-cron.txt)
#   --help              Show this help

set -euo pipefail

APP_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
cd "$APP_DIR"

# ── Defaults ──────────────────────────────────────────────────────────
PHP_BIN="$(command -v php || true)"
RUN_USER="${SUDO_USER:-$(id -un)}"
QUEUE="default"
TIMEOUT=1800
WORKERS=1
USE_HORIZON=0
DO_SUPERVISOR=1
DO_CRON=1
DEV_MODE=0
LOG_FILE="$APP_DIR/setup-queue-cron.txt"

# ── Arg parsing ───────────────────────────────────────────────────────
while [ $# -gt 0 ]; do
    case "$1" in
        --php)           PHP_BIN="$2"; shift 2 ;;
        --user)          RUN_USER="$2"; shift 2 ;;
        --queue)         QUEUE="$2"; shift 2 ;;
        --timeout)       TIMEOUT="$2"; shift 2 ;;
        --workers)       WORKERS="$2"; shift 2 ;;
        --horizon)       USE_HORIZON=1; shift ;;
        --no-supervisor) DO_SUPERVISOR=0; shift ;;
        --no-cron)       DO_CRON=0; shift ;;
        --dev)           DEV_MODE=1; shift ;;
        --log)           LOG_FILE="$2"; shift 2 ;;
        --help|-h)       grep -E '^#( |$)' "$0" | sed 's/^# \{0,1\}//'; exit 0 ;;
        *) echo "Unknown option: $1 (see --help)"; exit 2 ;;
    esac
done

[ -n "$PHP_BIN" ] || { echo "PHP not found — pass --php <path>."; exit 1; }

# Colored logging.
c() { printf '\033[%sm%s\033[0m\n' "$1" "$2"; }
info() { c '0;36' "==> $1"; }
ok()   { c '0;32' "  ✓ $1"; }
warn() { c '1;33' "  ! $1"; }
die()  { c '0;31' "  ✗ $1"; exit 1; }

# ── Dev runner: launch worker + scheduler in the foreground ───────────
if [ "$DEV_MODE" -eq 1 ]; then
    info "Dev mode — running the scheduler + queue worker (Ctrl-C to stop)"
    pids=()
    cleanup() { echo; echo "Shutting down..."; for p in "${pids[@]}"; do kill "$p" 2>/dev/null || true; done; wait 2>/dev/null || true; }
    trap cleanup EXIT INT TERM

    info "Scheduler: php artisan schedule:work (fires schedule:run every minute)"
    "$PHP_BIN" artisan schedule:work & pids+=($!)

    if [ "$USE_HORIZON" -eq 1 ]; then
        info "Worker: php artisan horizon"
        "$PHP_BIN" artisan horizon & pids+=($!)
    else
        info "Worker: php artisan queue:work redis --queue=$QUEUE --timeout=$TIMEOUT"
        "$PHP_BIN" artisan queue:work redis --queue="$QUEUE" --tries=3 --timeout="$TIMEOUT" --sleep=3 --max-time=3600 & pids+=($!)
    fi

    ok "Running. SyncWatchHistoryJob flushes watch data to MySQL every minute."
    wait
    exit 0
fi

# ── Install mode: log everything to the transcript ────────────────────
exec > >(tee "$LOG_FILE") 2>&1

info "LMS queue + scheduler setup"
echo "    app dir : $APP_DIR"
echo "    php     : $PHP_BIN"
echo "    user    : $RUN_USER"
echo "    queue   : $QUEUE   timeout: ${TIMEOUT}s   workers: $WORKERS   horizon: $USE_HORIZON"
echo "    log     : $LOG_FILE"
echo

# ── Pre-flight checks ─────────────────────────────────────────────────
info "Pre-flight checks"
[ -f "$APP_DIR/.env" ] || die ".env not found in $APP_DIR"
ok ".env present"

# Read straight from .env (Laravel's .env isn't strict INI, so parse_ini_file lies).
QCONN="$(grep -E '^[[:space:]]*QUEUE_CONNECTION[[:space:]]*=' "$APP_DIR/.env" | tail -1 | cut -d= -f2- | tr -d '"'\'' \r' || true)"
[ "$QCONN" = "redis" ] && ok "QUEUE_CONNECTION=redis" || warn "QUEUE_CONNECTION=${QCONN:-unset} (expected 'redis' for this pipeline)"

if command -v redis-cli >/dev/null 2>&1; then
    [ "$(redis-cli ping 2>/dev/null || true)" = "PONG" ] && ok "Redis reachable (PONG)" || die "Redis not responding — start redis-server first"
else
    warn "redis-cli not found — skipping Redis ping (ensure Redis is running)"
fi

info "Ensuring the failed_jobs table + app migrations exist"
"$PHP_BIN" artisan migrate --force >/dev/null 2>&1 && ok "Migrations up to date" || warn "migrate --force reported an issue (check output above)"

mkdir -p "$APP_DIR/storage/logs"

# ── Worker command ────────────────────────────────────────────────────
if [ "$USE_HORIZON" -eq 1 ]; then
    WORKER_CMD="$PHP_BIN $APP_DIR/artisan horizon"
    STOPWAIT=3630
else
    WORKER_CMD="$PHP_BIN $APP_DIR/artisan queue:work redis --queue=$QUEUE --tries=3 --timeout=$TIMEOUT --sleep=3 --max-time=3600"
    STOPWAIT=$((TIMEOUT + 30))
fi

# ── Supervisor worker ─────────────────────────────────────────────────
if [ "$DO_SUPERVISOR" -eq 1 ]; then
    info "Queue worker (Supervisor)"
    CONF_CONTENT="[program:lms-worker]
process_name=%(program_name)s_%(process_num)02d
command=$WORKER_CMD
directory=$APP_DIR
autostart=true
autorestart=true
stopwaitsecs=$STOPWAIT
user=$RUN_USER
numprocs=$WORKERS
redirect_stderr=true
stdout_logfile=$APP_DIR/storage/logs/worker.log
stopasgroup=true
killasgroup=true"

    if command -v supervisorctl >/dev/null 2>&1 && [ "$(id -u)" -eq 0 ]; then
        echo "$CONF_CONTENT" > /etc/supervisor/conf.d/lms-worker.conf
        ok "Wrote /etc/supervisor/conf.d/lms-worker.conf"
        supervisorctl reread && supervisorctl update && supervisorctl restart lms-worker:* 2>/dev/null || supervisorctl start lms-worker:* || true
        ok "Supervisor worker started"
    else
        mkdir -p "$APP_DIR/deploy"
        echo "$CONF_CONTENT" > "$APP_DIR/deploy/lms-worker.conf"
        warn "Not root or supervisor missing — wrote deploy/lms-worker.conf instead."
        echo "      Install it with:"
        echo "        sudo apt-get install -y supervisor   # if needed"
        echo "        sudo cp $APP_DIR/deploy/lms-worker.conf /etc/supervisor/conf.d/lms-worker.conf"
        echo "        sudo supervisorctl reread && sudo supervisorctl update && sudo supervisorctl start lms-worker:*"
    fi
else
    warn "Skipping Supervisor (--no-supervisor). Run the worker yourself:"
    echo "        $WORKER_CMD"
fi

# ── Scheduler cron ────────────────────────────────────────────────────
if [ "$DO_CRON" -eq 1 ]; then
    info "Scheduler (cron — drives SyncWatchHistoryJob + watch:health)"
    CRON_LINE="* * * * * cd $APP_DIR && $PHP_BIN artisan schedule:run >> /dev/null 2>&1"

    if [ "$(id -u)" -eq 0 ] && [ "$RUN_USER" != "root" ]; then
        CRONTAB=(crontab -u "$RUN_USER")
    else
        CRONTAB=(crontab)
    fi

    # Idempotent: drop any prior schedule:run line for this app dir, then add.
    if { "${CRONTAB[@]}" -l 2>/dev/null | grep -Fv "cd $APP_DIR && $PHP_BIN artisan schedule:run"; echo "$CRON_LINE"; } | "${CRONTAB[@]}" -; then
        ok "Cron installed for user '$RUN_USER': schedule:run every minute"
    else
        warn "Could not write crontab automatically. Add this line via 'crontab -e':"
        echo "        $CRON_LINE"
    fi
else
    warn "Skipping cron (--no-cron). Add manually:"
    echo "        * * * * * cd $APP_DIR && $PHP_BIN artisan schedule:run >> /dev/null 2>&1"
fi

# ── Pick up new code, then verify ─────────────────────────────────────
info "Signalling running workers to reload code (queue:restart)"
"$PHP_BIN" artisan queue:restart >/dev/null 2>&1 && ok "queue:restart sent" || warn "queue:restart failed (no worker yet?)"

echo
info "Verification"
"$PHP_BIN" artisan schedule:list 2>/dev/null | grep -iE "SyncWatchHistory|watch:health" \
    && ok "Watch jobs are scheduled" \
    || warn "Watch jobs not found in schedule:list — check routes/console.php"

echo
c '0;32' "Done. Background pipeline provisioned."
echo "  • Worker log : $APP_DIR/storage/logs/worker.log"
echo "  • Backlog    : $PHP_BIN artisan watch:health"
echo "  • This run   : $LOG_FILE"
echo "  • After each deploy, re-run: $PHP_BIN artisan queue:restart"
