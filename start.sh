#!/usr/bin/env bash
#
# start.sh — bring up the LMS dev stack:
#   1. Laravel dev server (127.0.0.1:$PORT)
#   2. cloudflared public tunnel to the dev server
#   3. write the tunnel URL into .env APP_URL, then clear caches
#   4. queue worker (PDF rasterization, mail, etc.)
#
# Usage:  ./start.sh                 # picks the first free port from PORT_BASE up
#         PORT=9000 ./start.sh       # or pin one (must be free)
#         PORT_BASE=9000 ./start.sh  # or move where the search starts
# Stop:   Ctrl-C (all child processes are torn down together)

set -euo pipefail
cd "$(dirname "$0")"

# ── Port selection ────────────────────────────────────────────────────────
# The server and the tunnel must agree on one number, so it is resolved here
# rather than left to `artisan serve`. Passing --port makes serve bind that port
# or die; without it, serve quietly walks to the next free one — which would
# leave cloudflared publishing whatever else happens to answer on the original
# (on this machine, an unrelated container on 8000).
PORT_BASE="${PORT_BASE:-8080}"
PORT_TRIES="${PORT_TRIES:-50}"

port_free() {
    ! ss -ltn 2>/dev/null | grep -qE "[:.]$1\b"
}

if [ -n "${PORT:-}" ]; then
    # An explicit port is a deliberate choice: honour it, or stop.
    if ! port_free "$PORT"; then
        echo "!! Port ${PORT} is already in use. Free it, or drop PORT= to auto-pick."
        exit 1
    fi
else
    for candidate in $(seq "$PORT_BASE" $((PORT_BASE + PORT_TRIES - 1))); do
        if port_free "$candidate"; then
            PORT="$candidate"
            break
        fi
    done

    if [ -z "${PORT:-}" ]; then
        echo "!! No free port in ${PORT_BASE}-$((PORT_BASE + PORT_TRIES - 1)). Try PORT_BASE=<n> ./start.sh"
        exit 1
    fi
fi

echo "==> Using port ${PORT}"

TUNNEL_LOG="$(mktemp)"
pids=()

cleanup() {
    echo
    echo "Shutting down..."
    for pid in "${pids[@]}"; do
        kill "$pid" 2>/dev/null || true
    done
    rm -f "$TUNNEL_LOG"
    wait 2>/dev/null || true
}
trap cleanup EXIT INT TERM

echo "==> Starting Laravel server on http://127.0.0.1:${PORT}"
php artisan serve --port="${PORT}" &
SERVER_PID=$!
pids+=($SERVER_PID)

# Between the free-port check above and serve actually binding, something else
# could claim the port — serve then exits rather than moving. Confirm it is up
# before handing the address to a public tunnel.
echo "==> Waiting for the server..."
for _ in $(seq 1 30); do
    if ! kill -0 "$SERVER_PID" 2>/dev/null; then
        echo "!! Laravel server exited before it was ready (port ${PORT} taken?)."
        exit 1
    fi
    curl -sf -o /dev/null --max-time 2 "http://127.0.0.1:${PORT}/up" && break
    sleep 1
done

echo "==> Starting cloudflared tunnel"
cloudflared tunnel --url "http://127.0.0.1:${PORT}" > "$TUNNEL_LOG" 2>&1 &
pids+=($!)

echo "==> Waiting for tunnel URL..."
TUNNEL_URL=""
for _ in $(seq 1 30); do
    TUNNEL_URL="$(grep -oE 'https://[a-zA-Z0-9.-]+\.trycloudflare\.com' "$TUNNEL_LOG" | head -n1 || true)"
    [ -n "$TUNNEL_URL" ] && break
    sleep 1
done

if [ -z "$TUNNEL_URL" ]; then
    echo "!! Could not detect tunnel URL within 30s. Tunnel output:"
    cat "$TUNNEL_LOG"
    exit 1
fi

echo "==> Tunnel URL: $TUNNEL_URL"
echo "==> Updating APP_URL in .env"
# Replace the APP_URL line in place (works whether it has a value or not)
sed -i -E "s#^APP_URL=.*#APP_URL=${TUNNEL_URL}#" .env

echo "==> Clearing caches (php artisan optimize:clear)"
php artisan optimize:clear

echo "==> Starting queue worker"
php artisan queue:work &
pids+=($!)

echo "==> All services started. App reachable at $TUNNEL_URL"
echo "==> Press Ctrl-C to stop."
wait
