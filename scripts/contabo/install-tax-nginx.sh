#!/usr/bin/env bash
# Install / refresh the TAX nginx site on Contabo (run as root).
set -euo pipefail

ROOT="${PROPERTYSYSTEM_ROOT:-/opt/propertysystem}"
SRC="$ROOT/scripts/contabo/nginx-tax.conf"
DEST="/etc/nginx/sites-available/tax"

if [[ ! -f "$SRC" ]]; then
  echo "Missing $SRC — sync repo to $ROOT first." >&2
  exit 1
fi

install -m 644 "$SRC" "$DEST"
ln -sf "$DEST" /etc/nginx/sites-enabled/tax
nginx -t
systemctl reload nginx
echo "TAX nginx site enabled on :8082"
