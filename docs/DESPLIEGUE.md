# Despliegue en Hostinger

## Datos del entorno (verificados el 6 de diciembre de 2026)

| Dato | Valor |
|---|---|
| Servidor | `srv688.hstgr.io` / `45.93.101.150` |
| SSH | puerto `65002`, usuario `u771496034`, llave `data-agro/.ssh/hostinger_ed25519` |
| Sitio | `ample-lightsalmon-jay-80.hostingersite.com` |
| Raíz | `/home/u771496034/domains/ample-lightsalmon-jay-80.hostingersite.com` |
| PHP | 8.3.37 (CLI), Composer 2.9.8, sin Node |
| Base | MariaDB 11.8.9, `u771496034_carpinteria` |
| MySQL remoto | **cerrado** para IP pública; solo `localhost` desde el servidor |

## Estructura en el servidor

```text
/home/u771496034/domains/ample-lightsalmon-jay-80.hostingersite.com/
├── .env                 ← secretos, 600, fuera de public_html
└── public_html/         ← documento raíz
    ├── .htaccess        ← manda a public/ y bloquea código
    ├── app/  config/  database/  views/  bin/  storage/
    └── public/
        ├── index.php
        ├── assets/
        ├── app/         ← build del editor (Vite)
        └── uploads/     ← escritura, sin PHP
```

## Requisitos

- PHP 8.3 con `pdo_mysql`, `json`, `mbstring`, `gd`, `dom`, `zip`.
- Acceso SSH (preferido) o FTP.
- Llave SSH con permisos `600`.
- `.env.produccion` con la base y la URL.

## Primer despliegue

1. **Preparar el entorno** (`.env.produccion`, sin contraseñas en el repositorio):

```dotenv
APP_ENV=production
APP_DEBUG=false
APP_URL=https://ample-lightsalmon-jay-80.hostingersite.com
DB_HOST=localhost
DB_NAME=u771496034_carpinteria
DB_USER=u771496034_carpinteria
DB_PASS=…
```

2. **Desplegar**:

```bash
SSH_KEY=../data-agro/.ssh/hostinger_ed25519 \
ENV_FILE=.env.produccion \
bin/deploy.sh
```

El script hace `rsync`, sube el `.env` al directorio padre, ajusta permisos, corre `php bin/migrate.php` y consulta `/api/salud`.

3. **Verificar**:

```bash
curl -s https://ample-lightsalmon-jay-80.hostingersite.com/api/salud
```

4. **Sembrar** (idempotente, no sobrescribe precios ya editados):

```bash
ssh -p 65002 -i ../data-agro/.ssh/hostinger_ed25519 u771496034@45.93.101.150 \
  'cd ~/domains/ample-lightsalmon-jay-80.hostingersite.com/public_html && php bin/seed.php'
```

5. **Verificar el diseñador**: <https://ample-lightsalmon-jay-80.hostingersite.com/disenador>

## Neon Postgres (base productiva)

El `.env` de producción lleva `DATABASE_URL` de Neon. `Database` lo detecta y usa `pdo_pgsql`; el resto de `DB_*` queda como respaldo.

```bash
DATABASE_URL='postgresql://…' php bin/migrate.php  # aplica database/schema.pgsql.sql
DATABASE_URL='postgresql://…' php bin/seed.php
```

- La libpq de Hostinger no soporta SNI: `Database` reintenta con `options=endpoint=<id>` solo cuando Neon lo pide. En local (libpq moderna) no se agrega.
- Para volver a MariaDB, quita `DATABASE_URL` del `.env` y corre `php bin/migrate.php`.
- Neon Auth, Functions, Realtime y AI Gateway **no** están cableados: requieren `neon login` y, en su mayoría, una capa JS/TS.

## Caché de estáticos (importante)

Hostinger sirve JS y CSS con `max-age` de 7 días. Cada deploy que cambie un asset debe subir la versión en `config/app.php` (`0.4.3-fase2`, etc.): las URLs llevan `?v=` y el CDN entrega el archivo nuevo. Nos pasó con `visor3d.js`: el servidor tenía el cambio, pero el CDN servía la versión anterior hasta agregar la versión al import.

## Semilla del catálogo

`bin/seed.php` inserta solo los SKU que faltan; si ya existe un material, no lo toca. Así se puede correr en cada despliegue sin borrar los precios que el taller haya ajustado.

## Migraciones

`bin/migrate.php` es idempotente: `CREATE TABLE IF NOT EXISTS` más `INSERT … WHERE NOT EXISTS`. Se puede correr en cada despliegue.

```bash
php bin/migrate.php --dry-run   # valida y cuenta sentencias sin ejecutar
php bin/migrate.php             # aplica
```

Activa `STRICT_TRANS_TABLES` en la sesión: MariaDB del hosting no viene estricta y truncaría en silencio.

## Base de datos sin MySQL remoto

El acceso remoto está cerrado (correcto). Opciones:

- **SSH + mysql**: `ssh -p 65002 … 'mysql -u … -p u771496034_carpinteria'`
- **phpMyAdmin** desde hPanel.
- **Scripts PHP en el servidor**: `php bin/migrate.php`, `php bin/seed.php`.

No insistas con DBeaver desde tu IP: va a devolver `Access denied`.

## Respaldos

```bash
# En el servidor, por cron a las 02:00
mysqldump --single-transaction --quick u771496034_carpinteria | gzip > ~/respaldos/carpinteria-$(date +%F).sql.gz
find ~/respaldos -name '*.sql.gz' -mtime +30 -delete
```

Descarga una copia fuera del hosting al menos una vez por semana y **prueba restaurar** cada trimestre.

## Reversión

`rsync --delete` no guarda versiones. Antes de cada despliegue grande:

```bash
tar czf ~/respaldo-previa-$(date +%F-%H%M).tgz public_html
```

Si algo falla: restaurar el tar, restaurar la base del día anterior y volver a desplegar.

## Problemas comunes

| Síntoma | Revisar |
|---|---|
| 500 al abrir | `storage/logs`, permisos, `.env` un nivel arriba |
| 403 en assets | `.htaccess` raíz y `public/.htaccess` |
| `Access denied` a la base | `DB_*` en `.env`; el host debe ser `localhost` |
| Migración falla | `php bin/migrate.php --dry-run`; revisar `sql_mode` y la sentencia |
| No suben imágenes | `public/uploads` escribible y `upload_max_filesize` (2 GB) |
| SSL inválido | estado del certificado en hPanel y DNS |
| `robots.txt` muestra el de Hostinger | El CDN del dominio temporal lo sirve antes que el archivo; la protección efectiva es `meta noindex` + `X-Robots-Tag` (ya configurados) |
| PDF lento | medir `memory_limit` y probar con 20 páginas antes de 100 |

## Seguridad operativa

- Rotar las contraseñas de SSH, FTP y base que se compartieron por mensaje.
- `.env` con `600`; nunca en git ni dentro de `public_html`.
- `public/uploads` sin ejecución de PHP.
- Revisar `auditoria` y los usuarios suspendidos una vez por semana.
