#!/usr/bin/env bash
#
# start.sh — bring up the LMS dev stack:
#   1. Laravel dev server (127.0.0.1:8000)
#   2. cloudflared public tunnel to the dev server
#   3. write the tunnel URL into .env APP_URL, then clear caches
#   4. queue worker (PDF rasterization, mail, etc.)
#
# Usage:  ./start.sh
# Stop:   Ctrl-C (all child processes are torn down together)

set -euo pipefail
cd "$(dirname "$0")"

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

echo "==> Starting Laravel server on http://127.0.0.1:8000"
php artisan serve &
pids+=($!)

echo "==> Starting cloudflared tunnel"
cloudflared tunnel --url http://127.0.0.1:8000 > "$TUNNEL_LOG" 2>&1 &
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
