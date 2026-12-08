# TallerAbierto + Ollama

TallerAbierto funciona sin modelo externo. Ollama es opcional y se usa **después** del razonamiento y la validación: explica el plan, señala riesgos y propone comprobaciones. Nunca cambia medidas, piezas ni pasos.

## Requisitos

- PHP 8.3+
- PostgreSQL/Neon o MariaDB
- Ollama
- 4 GB de RAM como mínimo; 8 GB recomendado

## Instalar Ollama

### macOS

```bash
brew install ollama
brew services start ollama
```

### Linux

```bash
curl -fsSL https://ollama.com/install.sh | sh
```

### Descargar un modelo

```bash
ollama pull qwen2.5:0.5b   # 397 MB, rápido, 8 GB de RAM
# o
ollama pull llama3.2:3b    # ~2 GB, mejor redacción
```

## Configurar TallerAbierto

Añade a tu `.env.local` (solo desarrollo/local):

```bash
LOCAL_LLM_URL=http://127.0.0.1:11434/v1
LOCAL_LLM_MODEL=qwen2.5:0.5b
LOCAL_LLM_TIMEOUT=20
```

Comprueba:

```bash
curl http://127.0.0.1:11434/api/tags
```

Abre `/razonar`, haz una petición y verás la sección **“Explicación del modelo local”** cuando el servidor responda.

## Producción

Hostinger no puede acceder a `127.0.0.1` de tu computadora. Para producción necesitas un endpoint alcanzable (VPS, servidor interno o túnel seguro) y configurar `LOCAL_LLM_URL` en `.env.produccion`.

No expongas Ollama a internet sin autenticación ni proxy.

## Flujo

```text
petición
→ razonamiento determinista
→ piezas y medidas
→ validación
→ modelo local (opcional)
→ explicación para el taller
```

## Paquete público

El repositorio de GitHub es privado. La página `/ollama` ofrece un ZIP público con el código y otro con el kit de configuración. No incluyen `.env`, bases de datos, PDFs subidos ni modelos.

Para instalar dependencias PHP:

```bash
composer install
cp .env.example .env.local
# edita DATABASE_URL
php -S 127.0.0.1:8080 -t public public/router.php
```
