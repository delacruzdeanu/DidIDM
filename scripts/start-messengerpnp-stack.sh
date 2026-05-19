#!/usr/bin/env bash
# Start nginx + php-fpm + supervisor programs for messengerpnp after a reboot.
# Run from Terminal on the Mac hosting the app (needs sudo for nginx/php):

set -euo pipefail

SUPERVISORCTL="/opt/homebrew/bin/supervisorctl"
SUPERVISORD_CFG="/opt/homebrew/etc/supervisord.conf"

echo "==> Starting nginx and PHP-FPM (sudo)..."
sudo brew services start nginx 2>/dev/null || sudo brew services restart nginx
sudo brew services start php 2>/dev/null || sudo brew services restart php

echo "==> Starting Supervisor..."
brew services start supervisor 2>/dev/null || brew services restart supervisor

sleep 2

if [[ -x "$SUPERVISORCTL" && -f "$SUPERVISORD_CFG" ]]; then
  echo "==> Reloading messenger programs..."
  "$SUPERVISORCTL" -c "$SUPERVISORD_CFG" reread
  "$SUPERVISORCTL" -c "$SUPERVISORD_CFG" update
  "$SUPERVISORCTL" -c "$SUPERVISORD_CFG" start messengerpnp-ws messengerpnp-queue || true
  "$SUPERVISORCTL" -c "$SUPERVISORD_CFG" status
else
  echo "Supervisor not found at $SUPERVISORCTL — install or fix Homebrew supervisor."
fi

echo ""
echo "==> Homebrew service summary (nginx / php / supervisor):"
brew services list | awk 'NR==1 || /nginx|php |supervisor/'

echo ""
echo "==> Quick checks:"
if lsof -nP -iTCP:8080 -sTCP:LISTEN 2>/dev/null | grep -q .; then
  echo "  Reverb: listening on 8080"
else
  echo "  Reverb: nothing on 8080 — tail ~/Sites/logs/ws.log"
fi

SERVER_IP="${CHAT_SERVER_IP:-11.11.11.239}"
if curl -s -o /dev/null -w "%{http_code}" --connect-timeout 2 "http://${SERVER_IP}/" | grep -qE '200|301|302'; then
  echo "  HTTP ${SERVER_IP}: responding"
else
  echo "  HTTP ${SERVER_IP}: no response — check nginx error log and firewall"
fi
