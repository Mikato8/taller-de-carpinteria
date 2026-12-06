#!/usr/bin/env python3
"""OCR local de un PDF escaneado a JSONL por página.

Requiere: pymupdf y tesseract con el idioma spa instalados.
Uso:
  python3 bin/ocr-manual.py "ruta.pdf" storage/ocr/manual.jsonl --workers 4 --dpi 300
Reanuda: si el JSONL ya tiene una página, la salta.
"""
import argparse
import json
import subprocess
import sys
import time
from concurrent.futures import ProcessPoolExecutor, as_completed
from pathlib import Path

import pymupdf

_DOC = None
_DPI = 300
_LANG = "spa"
_PSM = "3"


def _init(path: str, dpi: int, lang: str, psm: str) -> None:
    global _DOC, _DPI, _LANG, _PSM
    _DOC = pymupdf.open(path)
    _DPI = dpi
    _LANG = lang
    _PSM = psm


def _ocr_page(number: int) -> tuple[int, str]:
    page = _DOC[number - 1]
    pix = page.get_pixmap(dpi=_DPI, colorspace=pymupdf.csGRAY)
    png = pix.tobytes("png")
    try:
        result = subprocess.run(
            ["tesseract", "stdin", "stdout", "-l", _LANG, "--psm", _PSM],
            input=png,
            capture_output=True,
            timeout=180,
        )
        text = result.stdout.decode("utf-8", "replace").replace("\f", "").strip()
        return number, text
    except subprocess.TimeoutExpired:
        return number, ""


def main() -> int:
    parser = argparse.ArgumentParser()
    parser.add_argument("pdf")
    parser.add_argument("out")
    parser.add_argument("--workers", type=int, default=4)
    parser.add_argument("--dpi", type=int, default=300)
    parser.add_argument("--lang", default="spa")
    parser.add_argument("--psm", default="3")
    parser.add_argument("--fuente", default="")
    parser.add_argument("--titulo", default="")
    args = parser.parse_args()

    pdf = Path(args.pdf).expanduser().resolve()
    out = Path(args.out).expanduser().resolve()
    out.parent.mkdir(parents=True, exist_ok=True)

    doc = pymupdf.open(pdf)
    total = doc.page_count
    doc.close()

    hechas = set()
    if out.exists():
        for line in out.read_text(encoding="utf-8").splitlines():
            try:
                hechas.add(int(json.loads(line)["pagina"]))
            except Exception:
                continue

    pendientes = [n for n in range(1, total + 1) if n not in hechas]
    print(f"PDF: {total} páginas · ya hechas: {len(hechas)} · pendientes: {len(pendientes)}", flush=True)
    if not pendientes:
        return 0

    fuente = args.fuente.strip()
    titulo = args.titulo.strip() or fuente
    inicio = time.time()
    with out.open("a", encoding="utf-8") as salida, ProcessPoolExecutor(
        max_workers=max(1, args.workers), initializer=_init, initargs=(str(pdf), args.dpi, args.lang, args.psm)
    ) as pool:
        futuros = [pool.submit(_ocr_page, n) for n in pendientes]
        listas = 0
        for futuro in as_completed(futuros):
            numero, texto = futuro.result()
            registro = {"pagina": numero, "texto": texto}
            if fuente:
                registro["fuente"] = fuente
                registro["titulo"] = titulo
            salida.write(json.dumps(registro, ensure_ascii=False) + "\n")
            salida.flush()
            listas += 1
            if listas % 10 == 0 or listas == len(pendientes):
                transcurrido = time.time() - inicio
                ritmo = transcurrido / listas
                restante = ritmo * (len(pendientes) - listas)
                print(
                    f"{listas}/{len(pendientes)} · {ritmo:.1f}s/pág · faltan ~{restante/60:.1f} min",
                    flush=True,
                )

    print(f"Listo en {(time.time() - inicio)/60:.1f} min: {out}", flush=True)
    return 0


if __name__ == "__main__":
    sys.exit(main())
