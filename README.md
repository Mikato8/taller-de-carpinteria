# TallerAbierto · Diseñador de muebles

> **Proyecto rescatado:** este repositorio conserva el prototipo original de diseño y fabricación de muebles de TallerAbierto. El directorio de oficios activo está en <https://tallerabierto.mx> y su código en <https://github.com/Mikato8/tallerabierto>.


Software web para diseñar muebles de madera, calcular su costo y aprender a fabricarlos, pensado para el mercado mexicano (milímetros, MXN, NOM/NMX).

> **Estado:** Fase 3. Diseñador paramétrico, plantillas, editor de planos, razonamiento local de diseño, biblioteca de conocimiento con **45,000+ medidas**, piezas agrupadas, asistente con propuestas y capturas, **visor 3D con ensamble para silla y mesa**, PDF con fichas de pieza e imagen 3D, y **modelo local opcional con Ollama**. Producción: 31 tablas y 41 pruebas.

- Sitio: <https://ample-lightsalmon-jay-80.hostingersite.com>
- Diseñador: <https://ample-lightsalmon-jay-80.hostingersite.com/disenador>
- Mis diseños: <https://ample-lightsalmon-jay-80.hostingersite.com/mis-disenos>
- Repositorio: <https://github.com/Mikato8/taller-de-carpinteria>

![Diseñador con visor 3D](docs/capturas/disenador.png)

![Vista explosionada](docs/capturas/explotado.png)

![PDF del paquete](docs/capturas/pdf.png)

![Portada desplegada](docs/capturas/portada.png)

- Documento principal: [docs/ARQUITECTURA.md](docs/ARQUITECTURA.md)
- Despliegue: [docs/DESPLIEGUE.md](docs/DESPLIEGUE.md)

## Stack

| Capa | Tecnología |
|---|---|
| Backend | PHP 8.3 sin framework (núcleo propio, PSR-4, PDO) |
| Base de datos | **Postgres 18 en Neon (`DATABASE_URL`)**; MariaDB 11.8 queda como respaldo |
| Frontend público | PHP + HTML + CSS, sin build |
| Editor | React 19 + Vite + TypeScript + three.js (build local) |
| IA | Reglas deterministas + BM25 + Transformers.js en el navegador; Ollama opcional en VPS |

## Neon Postgres

La base productiva es Lakebase/Neon. El `DATABASE_URL` vive en `.env` (nunca en git):

```bash
DATABASE_URL='postgresql://…' php bin/migrate.php   # database/schema.pgsql.sql
DATABASE_URL='postgresql://…' php bin/seed.php
```

`Database` detecta `postgresql://`, usa `pdo_pgsql` y reintenta con `options=endpoint=…` cuando la libpq del hosting no soporta SNI. El esquema MariaDB sigue en `database/schema.sql` como respaldo.

`GET /api/v1/neon/estado` prueba Postgres, Functions, Auth, AI Gateway y Realtime. Detalle y pendientes en [docs/NEON.md](docs/NEON.md). AI Gateway lista 70 modelos pero **las completions requieren plan de pago** (`paid_plan_required`); Auth y Realtime solo están diagnosticados, no integrados al auth PHP.

## Desde medidas a borrador

En `/conocimiento/dimensiones` puedes marcar medidas extraídas y pulsar **“Crear borrador de plano”**. El sistema genera un `PlanSpec` con una pieza por medida, cantidad 1 y un parámetro de ajuste; lo guarda como borrador privado y abre el editor para renombrar, completar y calcular corte/PDF.

No es un mueble terminado: es un puente entre el OCR de los libros y el motor determinista. Las piezas conservan la cita del libro/página en sus notas.

### Modelo local opcional

El razonador funciona sin modelo externo. Si existe un servidor local compatible con OpenAI (Ollama, LM Studio o llama.cpp), configura `LOCAL_LLM_URL`, `LOCAL_LLM_MODEL` y opcionalmente `LOCAL_LLM_TIMEOUT`; el modelo solo **explica y señala riesgos** después de que el plan ya fue calculado y validado. Nunca cambia medidas ni piezas, y si el servidor falla se ignora.

Ejemplo con Ollama:

```bash
LOCAL_LLM_URL=http://127.0.0.1:11434/v1
LOCAL_LLM_MODEL=llama3.2:3b
```

## IA gratis por API key

`/ia/proveedores` está reservado al **administrador** (`mvz.armando@gmail.com`) y permite guardar claves cifradas de proveedores con nivel gratuito (Gemini, Groq y OpenRouter) y conectar cualquier API **OpenAI-compatible personalizada** desde listas como [awesome-free-llm-apis](https://github.com/mnfst/awesome-free-llm-apis) o [free-ai-apis](https://github.com/OuterSpacee/free-ai-apis). Se usan **solo para reforzar el razonamiento**: supuestos, riesgos y comprobaciones; nunca cambian medidas, piezas ni costos. Requiere `APP_KEY` válida en el entorno.

### Visión local

`/razonar` puede adjuntar capturas/fotos. El navegador hace OCR y, si `LOCAL_VISION_URL` está configurado, un modelo local (LLaVA 7B) describe la imagen. En producción, sin modelo local, el OCR y la descripción escrita siguen funcionando.

## Skill-libros

El razonador consulta `biblioteca-pdf` (notas y capítulos ingeridos de la skill `libros-pdf`) como fuente adicional de estudio. Solo usa fragmentos cortos para razonar y citar; no redistribuye libros. Configura `LIBROS_PDF_HOME` o deja la carpeta en el workspace.

## Visión remota en VPS

La visión corre en un VPS InterServer con Ubuntu, Ollama/Moondream, gateway con token y Caddy HTTPS en `https://135-126-196-50.sslip.io`. Hostinger la consume sin depender de la Mac. Ver `docs/VISION-VPS.md`.

## Visión remota

`bin/start-vision-tunnel.sh` arranca el gateway y registra la URL del túnel en la base de datos; así el endpoint de la app queda estable aunque cambie la URL pública. `bin/vision-gateway.py` + Cloudflare Tunnel permiten que Hostinger use la visión local sin exponer Ollama. Requiere `LOCAL_VISION_URL`, `LOCAL_VISION_TOKEN` y `LOCAL_VISION_MODEL`. Ver `docs/VISION-REMOTA.md`.

## Guía descargable de Ollama

La página `/ollama` explica cómo instalar Ollama y conectar un modelo local. El repositorio es público y también ofrece un **paquete de código** y un kit descargable: `public/descargas/tallerabierto-ollama.zip`, `setup-ollama.sh` y `.env` de ejemplo. También está en [`docs/OLLAMA.md`](docs/OLLAMA.md). En producción Hostinger no puede alcanzar `127.0.0.1`; hace falta un endpoint alcanzable.

## Razonamiento de diseño

`/razonar` pide **preguntas de aclaración** cuando faltan datos, acepta **capturas/fotos** con OCR y muestra una **vista 3D del ensamble** antes de guardar. Para juguetes genera coche, cabina, parachoques, ruedas y ejes, con proceso de fabricación. Interpreta una petición libre, descompone el mueble en componentes y genera un plan nuevo. Si la petición es desconocida y el corpus no tiene evidencia suficiente, entra en **modo aprendizaje**: explica qué le falta, sugiere temas y permite registrar una solicitud de libro para ampliar el conocimiento. No elige una plantilla cerrada: aplica reglas de uso, espacio y proporciones para cocina, juguete, mesa, silla, cama, ropero y mueble genérico. Devuelve la traza de razonamiento, piezas, resumen, pasos, citas y un botón para guardarlo como plano editable.

El optimizador usa **retazos** cuando todas las piezas caben en un formato menor de tablero; así un juguete no compra una hoja completa. El editor de planos calcula automáticamente al abrir y muestra el 3D en una sección de ancho completo; el visor ajusta la cámara a las piezas reales.

## Ensamble 3D

La silla y la mesa Arquinube tienen posiciones de ensamble definidas (`config/ensamble.php`) y se muestran armadas en 3D. Las demás plantillas siguen usando el despiece automático hasta definir su geometría de unión.

## Visor 3D de piezas

Las piezas de plantillas y planes reciben posiciones automáticas (`Ubicador`) y se pueden ver en 3D desde el editor y las fichas de planos, con vistas de despiece, explotado y frente. Pasa el cursor o toca una pieza para ver su nombre y medidas. El botón **Imagen** del visor exporta la vista 3D actual como PNG. El botón **Descargar PDF** incluye también la captura 3D actual si el visor está disponible. El PDF numera las piezas y añade **fichas de pieza** con diagrama, medidas, cantidad, material, veta y canto. Es una **vista de despiece**, no un mueble ensamblado: muestra las piezas, sus medidas y cómo se distribuyen antes de cortar. Three.js se sirve localmente.

## Propuestas de taller

El asistente de `/biblioteca` ya no responde con fragmentos crudos: detecta el tema (juguetes, silla, mesa, cama, almacenaje, uniones, acabados, medidas o herramientas), arma una **propuesta local** con qué construir, materiales, herramientas, pasos, seguridad, medidas de referencia y planos recomendados. Las citas de los libros quedan en un desplegable de respaldo.

También se agruparon listas de despiece en `corpus_piezas`: nombre, cantidad y tres medidas. En `/conocimiento/piezas` puedes seleccionarlas y crear un borrador editable con cantidades reales.

## Centro de conocimiento

`/conocimiento` es la cara pública del corpus global: busca técnicas y medidas en 45,000+ fragmentos con cita de libro y página. `/conocimiento/dimensiones` muestra las medidas extraídas de forma estructurada (`corpus_dimensiones`), con filtro por tipo. Los planos de la biblioteca incluyen referencias de los libros.

El asistente de `/biblioteca` también acepta una captura: OCR en el navegador con Tesseract.js, análisis de medidas/tipo y propuestas de planos. La imagen se envía al backend para validarla y no se guarda; el OCR corre en el navegador y el backend recibe el texto reconocido para buscar en el corpus.

## Editor de planos paramétricos

`/planes` lista los planos del usuario y `/planes/editor` es el editor:

- parámetros con mínimo, máximo, valor por defecto y paso;
- piezas con fórmulas seguras (`ancho - 180`, `alto - 18`, `2 * (ancho + fondo)`);
- cantidad y cantos también aceptan fórmulas;
- pasos de armado con minutos;
- vista previa con despiece, corte, costos y alzado;
- guardado en PostgreSQL (`planes`), borrador o público;
- página pública `/plano?clave=...` con sliders que recalculan todo y PDF.

El motor (`App\Domain\Planos\PlanEngine`) no usa `eval`: evalúa con un parser propio y reutiliza `Guillotina`, `Calculadora`, `Ensamble`, `Svg` y `Pdf`. Las medidas se guardan en milímetros.

## Plantillas Ana White

Se agregaron dos planes nuevos de Ana White como plantillas funcionales:

- **Banca Homestead** (52" × 11-1/4" × 18"): asiento 2x12 y base 2x4 con cortes a 10°.
- **Torre convertible** (torre de cocina / silla alta): marco 2x2 y plataforma abisagrada.

Ambas citan el plan original, muestran advertencias (cortes en ángulo o producto infantil no certificado) y pasan por despiece, corte, costos y PDF. No se copiaron imágenes ni instrucciones completas; solo se usaron dimensiones y listas de corte públicas como referencia. Revisa los términos de Ana White y no redistribuyas sus imágenes/planos.

### Catálogo externo para la IA

El corpus incluye **metadatos de descubrimiento** de Woodworker’s Archive: título, autor, categoría, precio y enlace. **No incluye** medidas, listas de corte ni instrucciones; el asistente puede decir “existe este plan y aquí está la ficha”, pero debe remitir al plan original. Se siembra con `php bin/seed-catalogo-externo.php`.

### Descubrimiento en Woodworker’s Archive

`woodworkersarchive.com/browse` es un agregador de planes (4,664 al día de hoy) que **enlaza al creador original**; sus términos prohíben copiar o redistribuir sus materiales. Se usó solo como descubrimiento para localizar el plan original de la **Mesa de centro Farmhouse** en Ana White, que se agregó como plantilla con atribución.

## Plantillas Arquinube

`/plantillas` ofrece cuatro muebles con la lista de piezas real de los manuales Arquinube/TocoMadera: **silla, mesa, cama 1 plaza y banco-estante**. Cada plantilla pasa por el mismo motor que el diseñador: despiece, corte, costos, ensamble y PDF.

- `/plantilla?clave=mesa-arquinube` permite cambiar material, acabado y margen.
- Las medidas están en milímetros y citan el manual/página de origen.
- La merma se calcula sobre tablero de 2440 × 1220 mm; en madera maciza conviene contrastar con el proveedor (metro lineal/pie de tabla).
- Licencia original de los manuales: Creative Commons BY-SA (TocoMadera); revisa la guía antes de cortar.

## Diagnóstico de proyecto

`/diagnostico` recibe una idea, tipo de mueble, medidas, material y acabado. Cruza la descripción con **30 libros de carpintería y ebanistería**, el manual OCR y las reglas de taller; devuelve:

- Lo que entendió y las preguntas que faltan.
- Riesgos (volcado, fondo, claros, humedad, formaldehído, acabado).
- Recomendaciones por categoría (estructura, materiales, cortes, acabados, herramientas, instalación, seguridad, medidas).
- Evidencia citada con libro y página.
- Checklist antes de comprar material.

No usa un LLM: recupera pasajes reales y aplica reglas deterministas. `POST /api/v1/diagnostico`.

Los libros se indexaron como referencia interna global (4,307 páginas; 8,446 fragmentos en total). Revisa sus licencias antes de abrir la app a terceros; si quieres, se pueden mover a una biblioteca privada.

## Bocetos sobre foto

`/bocetos` y `/boceto` permiten subir una foto del espacio o de una idea, **calibrar una medida conocida** (por ejemplo, el ancho de una puerta) y trazar rectángulos y líneas que se convierten a milímetros. La escala queda guardada; también se guardan las medidas del espacio (ancho, alto y fondo).

- La calibración es manual y explícita: no se inventan medidas desde una foto.
- Las fotos se guardan en `storage/bocetos` (protegido) y no se despliegan.
- El trazo es una referencia de trabajo, no un plano certificado.

### Importar un manual escaneado

Para PDFs sin capa de texto, el OCR se hace **en local** (no en Hostinger) y luego se importa al corpus global:

```bash
# Requiere pymupdf y tesseract con spa
python3 bin/ocr-manual.py "manual.pdf" storage/ocr/manual.jsonl --workers 4 --dpi 300 --psm 1
php bin/importar-biblioteca.php --archivo=storage/ocr/manual.jsonl \
  --fuente="Manual completo de madera, carpintería y ebanistería" \
  --titulo="Manual de carpintería y ebanistería"
```

El importador es idempotente por página/fragmento y guarda la fuente y la página para citar. El texto OCR y el PDF no se versionan ni se despliegan.

**Aviso:** usa el manual como referencia interna; no redistribuyas el archivo completo ni publiques capítulos. El asistente solo devuelve fragmentos citados.

## Biblioteca y RAG local

`/biblioteca` permite subir PDF, TXT, MD y DOCX (máx. 20 MB), extraer texto, partirlo en fragmentos y buscarlo con full-text de Postgres en español. El asistente devuelve **extractos con fuente y página**, sin llamar a ningún modelo externo. El feedback “Útil” guarda una FAQ en el corpus; “No útil / corregir” registra la corrección.

- Los PDF escaneados no se leen: necesitan OCR, que está fuera del alcance actual.
- Los archivos se guardan en `storage/biblioteca` (protegido, fuera de `public`) y no se despliegan.
- Requiere `smalot/pdfparser` (`composer install`).

## Lo que ya funciona

```bash
composer install                # dompdf para el PDF
cp .env.example .env            # ajusta DB_*
php bin/migrate.php --dry-run   # valida el SQL sin tocar la base
php bin/migrate.php             # crea las 31 tablas (idempotente)
php bin/seed.php                # catálogo de materiales y herrajes
php tests/run.php               # 41 pruebas del motor
php -S 127.0.0.1:8099 -t public public/router.php
```

Rutas: `/`, `/disenador`, `/mis-disenos`, `/entrar`, `/registro`, `/api/salud`, `/plantillas`, `/plantilla`, `/planes`, `/planes/editor`, `/plano`, `/conocimiento`, `/conocimiento/dimensiones`, `/conocimiento/piezas`, `/razonar`, `/ollama`, `/diagnostico`, `/biblioteca`, `/bocetos`, `/boceto`; API de cálculo, PDF, planes, razonamiento, biblioteca, conocimiento y bocetos.

```bash
php -S 127.0.0.1:8099 -t public public/router.php
```

## Despliegue

```bash
SSH_KEY=../data-agro/.ssh/hostinger_ed25519 \
ENV_FILE=.env.produccion \
bin/deploy.sh
```

El script sincroniza por `rsync`, sube el `.env` fuera de `public_html`, aplica la migración y consulta `/api/salud`.

## Estructura

```text
app/        núcleo, controladores, dominio (Kernel, Corte, Costos, Reglas, Planos, Conocimiento, Razonamiento, Biblioteca), repositorios
bin/        migración, semillas, despliegue, respaldos, corpus, extracción de dimensiones y piezas
database/   schema.pgsql.sql (31 tablas, PostgreSQL/Neon) y schema.sql (respaldo MariaDB)
docs/       arquitectura, normas, despliegue, Ollama e IA
public/     document root: index.php, assets, descargas, uploads/
tests/      runner propio y casos del motor
views/      plantillas PHP
```

## Seguridad

- El `.env` real nunca se versiona ni vive dentro de `public_html`.
- Las contraseñas compartidas por mensaje deben rotarse al terminar la puesta en marcha.
- `public/uploads` no ejecuta PHP; los archivos se re-codifican antes de guardarse.

## Licencia

Código bajo **MIT**: consulta [`LICENSE`](LICENSE). Copyright (c) 2026 Armando García (Mikato8).

Los planos, libros, marcas y componentes de terceros conservan sus propias licencias; revisa [`NOTICE.md`](NOTICE.md). Los datos de usuarios, `.env`, bases de datos y modelos no se incluyen.
