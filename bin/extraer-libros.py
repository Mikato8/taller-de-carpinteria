#!/usr/bin/env python3
"""Extrae texto de una carpeta de PDFs a JSONL por página.

Uso:
  python3 bin/extraer-libros.py "carpeta" storage/ocr/libros.jsonl [--min-chars 40]
Reanuda: salta las páginas ya presentes en el JSONL.
"""
import argparse
import json
import sys
from pathlib import Path

import pymupdf


def limpiar(texto: str) -> str:
    texto = texto.replace("\r\n", "\n").replace("\r", "\n").replace("\0", "")
    lineas = [linea.strip() for linea in texto.split("\n")]
    return "\n".join(linea for linea in lineas if linea).strip()


def main() -> int:
    parser = argparse.ArgumentParser()
    parser.add_argument("directorio")
    parser.add_argument("out")
    parser.add_argument("--min-chars", type=int, default=40)
    args = parser.parse_args()

    directorio = Path(args.directorio).expanduser().resolve()
    salida = Path(args.out).expanduser().resolve()
    salida.parent.mkdir(parents=True, exist_ok=True)

    hechas = set()
    if salida.exists():
        for linea in salida.read_text(encoding="utf-8").splitlines():
            try:
                dato = json.loads(linea)
                hechas.add((dato["fuente"], int(dato["pagina"])))
            except Exception:
                continue

    pdfs = sorted(directorio.glob("*.pdf"))
    print(f"PDFs: {len(pdfs)} · páginas ya hechas: {len(hechas)}", flush=True)

    total_paginas = 0
    total_chars = 0
    with salida.open("a", encoding="utf-8") as out:
        for indice, pdf in enumerate(pdfs, 1):
            titulo = pdf.stem.replace("_", " ").strip()
            try:
                doc = pymupdf.open(str(pdf))
            except Exception as e:
                print(f"ERROR {pdf.name}: {e}", flush=True)
                continue
            paginas = 0
            chars = 0
            for numero in range(1, doc.page_count + 1):
                if (pdf.name, numero) in hechas:
                    continue
                texto = limpiar(doc[numero - 1].get_text("text"))
                if len(texto) < args.min_chars:
                    continue
                out.write(json.dumps(
                    {"fuente": pdf.name, "titulo": titulo, "pagina": numero, "texto": texto},
                    ensure_ascii=False,
                ) + "\n")
                paginas += 1
                chars += len(texto)
            out.flush()
            doc.close()
            total_paginas += paginas
            total_chars += chars
            print(f"[{indice}/{len(pdfs)}] {pdf.name}: {paginas} páginas, {chars} chars", flush=True)

    print(f"Listo: {total_paginas} páginas nuevas, {total_chars} chars → {salida}", flush=True)
    return 0


if __name__ == "__main__":
    sys.exit(main())
