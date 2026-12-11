#!/usr/bin/env python3
"""Guarda una API key en .secrets/<nombre>.token sin mostrarla."""
import getpass
import os
import re
import sys
from pathlib import Path

nombre = sys.argv[1] if len(sys.argv) > 1 else "interserver"
if not re.fullmatch(r"[a-z0-9_-]{2,32}", nombre):
    raise SystemExit("Nombre inválido. Usa letras minúsculas, números, guion o guion bajo.")
destino = Path(__file__).resolve().parent.parent / ".secrets" / f"{nombre}.token"
print(f"Pega la API key de {nombre} y pulsa Enter (no se verá):")
try:
    valor = getpass.getpass("API key: ").strip()
except (EOFError, KeyboardInterrupt):
    raise SystemExit("Cancelado.")
if len(valor) < 12:
    raise SystemExit("La clave parece demasiado corta; no se guardó.")
destino.parent.mkdir(parents=True, exist_ok=True)
os.chmod(destino.parent, 0o700)
destino.write_text(valor, encoding="utf-8")
os.chmod(destino, 0o600)
print(f"Guardada en {destino} · {len(valor)} caracteres · permisos 600")
