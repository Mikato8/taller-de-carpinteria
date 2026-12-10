#!/usr/bin/env bash
# Despliegue de TallerAbierto a Hostinger por rsync sobre SSH.
# Uso: SSH_KEY=... ENV_FILE=.env.produccion bin/deploy.sh
set -euo pipefail

ROOT="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
SITE="${SITE:-ample-lightsalmon-jay-80.hostingersite.com}"
REMOTE_USER="${REMOTE_USER:-u771496034}"
REMOTE_HOST="${REMOTE_HOST:-45.93.101.150}"
REMOTE_PORT="${REMOTE_PORT:-65002}"
SSH_KEY="${SSH_KEY:?Define SSH_KEY con la ruta de la llave privada}"
ENV_FILE="${ENV_FILE:-$ROOT/.env.produccion}"
REMOTE_ROOT="${REMOTE_ROOT:-/home/$REMOTE_USER/domains/$SITE}"

[[ -f "$ENV_FILE" ]] || { echo "Falta $ENV_FILE"; exit 1; }
[[ -d "$ROOT/vendor" ]] || { echo "Falta vendor/; corre: composer install"; exit 1; }

SSH_OPTS=(-p "$REMOTE_PORT" -i "$SSH_KEY" -o StrictHostKeyChecking=accept-new)

echo "→ Sincronizando código a $SITE"
rsync -az --delete \
  --exclude '.git' --exclude '.env' --exclude '.env.*' --exclude '.vision-token' --exclude '__pycache__' --exclude '*.pyc' \
  --exclude 'disenador/node_modules' --exclude 'disenador' \
  --exclude 'tests' --exclude 'docs' --exclude '.github' \
  --exclude 'public/uploads' --exclude 'storage/logs' --exclude 'storage/biblioteca' --exclude 'storage/bocetos' --exclude 'storage/ocr' \
  -e "ssh ${SSH_OPTS[*]}" \
  "$ROOT/" "$REMOTE_USER@$REMOTE_HOST:$REMOTE_ROOT/public_html/"

echo "→ Subiendo .env fuera del directorio público"
scp -P "$REMOTE_PORT" -i "$SSH_KEY" -o StrictHostKeyChecking=accept-new \
  "$ENV_FILE" "$REMOTE_USER@$REMOTE_HOST:$REMOTE_ROOT/.env"

echo "→ Permisos"
ssh "${SSH_OPTS[@]}" "$REMOTE_USER@$REMOTE_HOST" \
  "chmod 600 $REMOTE_ROOT/.env && mkdir -p $REMOTE_ROOT/public_html/public/uploads $REMOTE_ROOT/public_html/storage/logs $REMOTE_ROOT/public_html/storage/biblioteca $REMOTE_ROOT/public_html/storage/bocetos && chmod -R u+rwX,go+rX $REMOTE_ROOT/public_html && chmod -R u+rwX,g+rwX $REMOTE_ROOT/public_html/public/uploads $REMOTE_ROOT/public_html/storage"

echo "→ Migración idempotente"
ssh "${SSH_OPTS[@]}" "$REMOTE_USER@$REMOTE_HOST" \
  "cd $REMOTE_ROOT/public_html && php bin/migrate.php"

echo "→ Semilla inicial (idempotente)"
ssh "${SSH_OPTS[@]}" "$REMOTE_USER@$REMOTE_HOST" \
  "cd $REMOTE_ROOT/public_html && php bin/seed.php"

echo "→ Biblioteca global (idempotente)"
ssh "${SSH_OPTS[@]}" "$REMOTE_USER@$REMOTE_HOST" \
  "cd $REMOTE_ROOT/public_html && php bin/seed-biblioteca.php"

echo "→ Catálogo externo (solo metadatos)"
ssh "${SSH_OPTS[@]}" "$REMOTE_USER@$REMOTE_HOST" \
  "cd $REMOTE_ROOT/public_html && php bin/seed-catalogo-externo.php"

echo "→ Salud"
curl -fsS "https://$SITE/api/salud" || echo "(revisa SSL/URL)"
echo
echo "Listo: https://$SITE"
