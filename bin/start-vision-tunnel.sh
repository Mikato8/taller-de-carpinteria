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
pkill -f 'cloudflared tunnel --url http://127.0.0.1:8098' 2>/dev/null || true
VISION_TOKEN="$TOKEN" VISION_MODEL="$MODEL" nohup python3 "$ROOT/bin/vision-gateway.py" >/tmp/vision-gateway.log 2>&1 &
echo "Gateway: http://127.0.0.1:8098/salud · token en $TOKEN_FILE"
nohup cloudflared tunnel --url http://127.0.0.1:8098 --no-autoupdate >/tmp/cloudflared-vision.log 2>&1 &
URL=""
for _ in $(seq 1 40); do
  URL="$(grep -aoE 'https://[a-z0-9-]+\.trycloudflare\.com' /tmp/cloudflared-vision.log 2>/dev/null | tail -1 || true)"
  [[ -n "$URL" ]] && break
  sleep 1
done
if [[ -z "$URL" ]]; then
  echo "No se pudo obtener la URL del túnel; revisa /tmp/cloudflared-vision.log" >&2
  exit 1
fi
php "$ROOT/bin/registrar-vision.php" --url "$URL" --token "$TOKEN" --modelo "$MODEL"
echo "URL pública: $URL"
