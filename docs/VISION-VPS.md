# Visión en VPS InterServer

## Arquitectura

```text
Hostinger /api/v1/razonar/vision
  → https://135-126-196-50.sslip.io (Caddy, Let's Encrypt)
  → gateway con token (127.0.0.1:8098)
  → Ollama (127.0.0.1:11434)
  → Moondream 1.8B
```

## VPS

- Proveedor: InterServer
- Plan: KVM Linux, 2 slices (4 GB RAM, 80 GB disco)
- SO: Ubuntu 24.04
- IP: `135.126.196.50`
- Costo: $6 USD/mes
- Ubicación: New Jersey

## Servicios

- `ollama.service`: modelo `moondream:1.8b`.
- `tallerabierto-vision.service`: gateway Python con token.
- `caddy.service`: HTTPS automático para `135-126-196-50.sslip.io`.

## Seguridad

- Ollama y el gateway escuchan solo en `127.0.0.1`.
- Caddy publica únicamente `/vision` y `/salud`.
- El gateway exige `Authorization: Bearer <token>`.
- El token se guarda en `/etc/tallerabierto-vision.env` (600) y en `.secrets/vps-vision-token` local, fuera de Git.

## Endpoint

Configuración de producción:

```bash
LOCAL_VISION_URL=https://135-126-196-50.sslip.io
LOCAL_VISION_TOKEN=<token privado>
LOCAL_VISION_MODEL=moondream:1.8b
```

También queda registrado en `vision_endpoint`, por lo que Hostinger lo lee aunque cambie el `.env`.

## Operación

```bash
ssh root@135.126.196.50
systemctl status ollama tallerabierto-vision caddy
journalctl -u tallerabierto-vision -n 50 --no-pager
```
