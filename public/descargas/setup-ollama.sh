#!/usr/bin/env bash
set -euo pipefail

MODEL="${1:-qwen2.5:0.5b}"
ROOT="$(cd "$(dirname "${BASH_SOURCE[0]}")/../.." && pwd)"
ENV_FILE="$ROOT/.env.local"

echo "TallerAbierto · configuración de Ollama"
echo "Modelo: $MODEL"

if ! command -v ollama >/dev/null 2>&1; then
  echo "Ollama no está instalado."
  if command -v brew >/dev/null 2>&1; then
    brew install ollama
  else
    echo "Instala Ollama desde https://ollama.com/download y vuelve a ejecutar este script."
    exit 1
  fi
fi

if command -v brew >/dev/null 2>&1; then
  brew services start ollama >/dev/null 2>&1 || true
else
  (ollama serve >/tmp/tallerabierto-ollama.log 2>&1 &) || true
fi
sleep 2

if ! curl -fsS -m 5 http://127.0.0.1:11434/api/tags >/dev/null; then
  echo "No pude conectar con Ollama en 127.0.0.1:11434."
  exit 1
fi

ollama pull "$MODEL"

if [ ! -f "$ENV_FILE" ]; then
  cp "$ROOT/.env.example" "$ENV_FILE"
fi
cp "$ENV_FILE" "$ENV_FILE.bak.$(date +%s)"
grep -v '^LOCAL_LLM_' "$ENV_FILE" > "$ENV_FILE.tmp" || true
mv "$ENV_FILE.tmp" "$ENV_FILE"
cat >> "$ENV_FILE" <<EOF

# Modelo local opcional (generado por setup-ollama.sh)
LOCAL_LLM_URL=http://127.0.0.1:11434/v1
LOCAL_LLM_MODEL=$MODEL
LOCAL_LLM_TIMEOUT=20
EOF

echo "Listo. Configuración añadida a .env.local"
echo "Abre /razonar y comprueba la sección de explicación local."
