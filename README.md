# TallerAbierto

Software web para diseñar muebles de madera, calcular su costo y aprender a fabricarlos, pensado para el mercado mexicano (milímetros, MXN, NOM/NMX).

> **Estado:** Fase 1 (corte vertical) desplegada. El diseñador de clóset calcula despiece, plan de corte, avisos y costos en MXN; el esquema de 25 tablas está aplicado en MariaDB 11.8 y el catálogo sembrado. Faltan PDF, 3D y persistencia (Fase 2).

- Sitio: <https://ample-lightsalmon-jay-80.hostingersite.com>
- Diseñador: <https://ample-lightsalmon-jay-80.hostingersite.com/disenador>
- Repositorio: <https://github.com/Mikato8/taller-de-carpinteria>

![Diseñador](docs/capturas/disenador.png)

![Portada desplegada](docs/capturas/portada.png)

- Documento principal: [docs/ARQUITECTURA.md](docs/ARQUITECTURA.md)
- Despliegue: [docs/DESPLIEGUE.md](docs/DESPLIEGUE.md)

## Stack

| Capa | Tecnología |
|---|---|
| Backend | PHP 8.3 sin framework (núcleo propio, PSR-4, PDO) |
| Base de datos | MariaDB 11.8 en Hostinger (`u771496034_carpinteria`) |
| Frontend público | PHP + HTML + CSS, sin build |
| Editor | React 19 + Vite + TypeScript + three.js (build local) |
| IA | Reglas deterministas + BM25 + Transformers.js en el navegador; Ollama opcional en VPS |

## Lo que ya funciona

```bash
cp .env.example .env            # ajusta DB_*
php bin/migrate.php --dry-run   # valida el SQL sin tocar la base
php bin/migrate.php             # crea las 25 tablas (idempotente)
php bin/seed.php                # catálogo de materiales y herrajes
php tests/run.php               # 16 pruebas del motor (no requiere BD)
php -S 127.0.0.1:8099 -t public public/router.php
```

Rutas: `/` portada, `/disenador` pantalla de diseño, `/api/salud`, `/api/v1/catalogo` y `POST /api/v1/calcular`.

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
app/        núcleo, controladores, dominio (Kernel, Corte, Costos, Reglas, IA), repositorios
bin/        migración, semillas, despliegue, respaldos, corpus de IA
database/   schema.sql (25 tablas) y semillas
disenador/  fuente del SPA (no se sube al hosting)
docs/       arquitectura, normas, despliegue, IA
public/     document root: index.php, assets, app/ (build), uploads/
tests/      runner propio y casos del motor
views/      plantillas PHP
```

## Seguridad

- El `.env` real nunca se versiona ni vive dentro de `public_html`.
- Las contraseñas compartidas por mensaje deben rotarse al terminar la puesta en marcha.
- `public/uploads` no ejecuta PHP; los archivos se re-codifican antes de guardarse.

## Licencia

Propendiente; definir antes de publicar el repositorio.
