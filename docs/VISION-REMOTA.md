# Visión local accesible desde Hostinger

Hostinger no puede ejecutar Ollama. El puente es:

```text
Hostinger /api/v1/razonar/vision
  → túnel Cloudflare (HTTPS)
  → bin/vision-gateway.py (token)
  → Ollama local (Moondream o LLaVA)
```

## Arranque local

```bash
export VISION_TOKEN="$(openssl rand -hex 24)"
export VISION_MODEL="moondream:1.8b"
VISION_TOKEN="$VISION_TOKEN" VISION_MODEL="$VISION_MODEL" \
  python3 bin/vision-gateway.py
```

En otra terminal:

```bash
cloudflared tunnel --url http://127.0.0.1:8098 --no-autoupdate
```

Copia la URL `https://...trycloudflare.com` y configura en el `.env` de producción:

```bash
LOCAL_VISION_URL=https://...trycloudflare.com
LOCAL_VISION_TOKEN=el-token-del-gateway
LOCAL_VISION_MODEL=moondream:1.8b
```

Después:

```bash
SSH_KEY=... ENV_FILE=.env.produccion bin/deploy.sh
```

## Seguridad

- El túnel expone solo el gateway, no Ollama.
- El gateway exige `Authorization: Bearer <token>`.
- Máximo 12 MB por imagen.
- El token y el túnel son temporales; si reinicias Cloudflare Tunnel, cambia la URL.
- Para una URL fija se necesita un túnel nombrado de Cloudflare con un dominio propio.
