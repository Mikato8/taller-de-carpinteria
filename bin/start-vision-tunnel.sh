#!/usr/bin/env bash
set -euo pipefail
ROOT="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
TOKEN_FILE="${VISION_TOKEN_FILE:-$ROOT/.vision-token}"
if [[ ! -f "$TOKEN_FILE" ]]; then
  umask 077
  openssl rand -hex 24 > "$TOKEN_FILE"
fi
TOKEN="$(cat "$TOKEN_FILE")"
MODEL="${VISION_MODEL:-moondream:1.8b}"
pkill -f 'vision-gateway.py' 2>/dev/null || true
VISION_TOKEN="$TOKEN" VISION_MODEL="$MODEL" nohup python3 "$ROOT/bin/vision-gateway.py" >/tmp/vision-gateway.log 2>&1 &
echo "Gateway: http://127.0.0.1:8098/salud · token en $TOKEN_FILE"
nohup cloudflared tunnel --url http://127.0.0.1:8098 --no-autoupdate >/tmp/cloudflared-vision.log 2>&1 &
echo "Túnel iniciando; consulta /tmp/cloudflared-vision.log"
