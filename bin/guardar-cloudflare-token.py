#!/usr/bin/env python3
"""Guarda el token de Cloudflare en .cloudflare-token sin mostrarlo."""
import getpass
import os
from pathlib import Path

destino = Path(__file__).resolve().parent.parent / ".cloudflare-token"
print("Pega el token de Cloudflare y pulsa Enter (no se verá):")
try:
    token = getpass.getpass("Token: ").strip()
except (EOFError, KeyboardInterrupt):
    raise SystemExit("Cancelado.")
if len(token) < 20:
    raise SystemExit("El token parece demasiado corto; no se guardó.")
if token.count("cfat_") != 1:
    raise SystemExit("El portapapeles parece contener más de un token; copia solo uno y vuelve a intentar.")
destino.write_text(token, encoding="utf-8")
os.chmod(destino, 0o600)
print(f"Guardado en {destino} · {len(token)} caracteres")
