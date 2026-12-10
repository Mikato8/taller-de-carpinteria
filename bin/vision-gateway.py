#!/usr/bin/env python3
"""Gateway mínimo para visión local. Solo acepta token y una imagen por petición."""
import base64
import json
import os
import sys
import time
import urllib.request
from http.server import BaseHTTPRequestHandler, ThreadingHTTPServer

TOKEN = os.environ.get("VISION_TOKEN", "")
OLLAMA = os.environ.get("OLLAMA_URL", "http://127.0.0.1:11434").rstrip("/")
MODEL = os.environ.get("VISION_MODEL", "llava:7b")
MAX_BYTES = 12 * 1024 * 1024


class Handler(BaseHTTPRequestHandler):
    def _json(self, code, payload):
        body = json.dumps(payload, ensure_ascii=False).encode()
        self.send_response(code)
        self.send_header("Content-Type", "application/json; charset=utf-8")
        self.send_header("Content-Length", str(len(body)))
        self.end_headers()
        self.wfile.write(body)

    def do_GET(self):
        if self.path == "/salud":
            self._json(200, {"ok": True, "modelo": MODEL})
        else:
            self._json(404, {"ok": False, "error": "No encontrado"})

    def do_POST(self):
        if self.path != "/vision":
            self._json(404, {"ok": False, "error": "No encontrado"})
            return
        if not TOKEN or self.headers.get("Authorization", "") != "Bearer " + TOKEN:
            self._json(401, {"ok": False, "error": "No autorizado"})
            return
        try:
            largo = int(self.headers.get("Content-Length", "0"))
        except ValueError:
            largo = 0
        if largo <= 0 or largo > MAX_BYTES:
            self._json(413, {"ok": False, "error": "Imagen demasiado grande"})
            return
        try:
            datos = json.loads(self.rfile.read(largo).decode())
            imagen = datos.get("imagen_base64", "")
            if imagen.startswith("data:"):
                imagen = imagen.split(",", 1)[-1]
            if len(imagen) < 100:
                self._json(422, {"ok": False, "error": "Imagen vacía"})
                return
            payload = {
                "model": MODEL,
                "stream": False,
                "messages": [{
                    "role": "user",
                    "content": "What is in this image? Describe the main object, visible parts, material, and any readable text or measurements. Do not invent.",
                    "images": [imagen],
                }],
                "options": {"temperature": 0.1, "num_predict": 180},
            }
            req = urllib.request.Request(
                OLLAMA + "/api/chat",
                data=json.dumps(payload).encode(),
                headers={"Content-Type": "application/json"},
            )
            with urllib.request.urlopen(req, timeout=150) as resp:
                salida = json.loads(resp.read())
            texto = (salida.get("message", {}).get("content") or "").strip()
            if not texto:
                self._json(502, {"ok": False, "error": "El modelo no devolvió descripción"})
                return
            self._json(200, {"ok": True, "descripcion": texto[:1600]})
        except Exception as exc:  # noqa: BLE001
            self._json(502, {"ok": False, "error": f"Fallo de visión: {exc}"})

    def log_message(self, fmt, *args):
        sys.stderr.write("%s - %s\n" % (time.strftime("%H:%M:%S"), fmt % args))


if __name__ == "__main__":
    if not TOKEN:
        raise SystemExit("Falta VISION_TOKEN")
    puerto = int(os.environ.get("VISION_PORT", "8098"))
    print(f"Gateway de visión en 127.0.0.1:{puerto} · modelo {MODEL}", flush=True)
    ThreadingHTTPServer(("127.0.0.1", puerto), Handler).serve_forever()
