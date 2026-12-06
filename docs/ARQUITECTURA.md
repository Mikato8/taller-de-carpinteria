# TallerAbierto — Arquitectura y plan de implementación

> Documento de arquitectura · v1.6 (Fases 1 y 2 parcial, Postgres Neon) · 6 de diciembre de 2026
> Autor: arquitectura de software (revisión para el taller y el hosting reales)
> Alcance: diseño técnico completo, plan por fases, modelo de datos, normativa mexicana, estrategia de IA y esqueleto para empezar a codificar.

---

## 0. Cómo leer este documento

Está escrito para dos lectores a la vez:

- **Quien va a programar** (conocimientos medios de web, poca o nula carpintería): encontrará decisiones, contratos de datos, endpoints y trampas concretas.
- **Quien va a operar el taller o el producto** (carpintero, dueño, docente): puede saltar al capítulo 2 y a los módulos E (normas) y F (asistente) del capítulo 6, que están en lenguaje llano.

Cada sección importante cierra con **"Por qué así"**, porque una arquitectura sin justificación es solo una lista de gustos.

**Convenciones del documento**

| Símbolo | Significado |
|---|---|
| ✅ | Decisión tomada y verificada contra el entorno real |
| ⚠️ | Decisión con un límite conocido; está anotado el plan B |
| 🔜 | Fuera del MVP, previsto en una fase posterior |
| mm | Todas las dimensiones internas se guardan en **milímetros enteros** |
| MXN | Todos los precios en pesos mexicanos, sin IVA salvo que se indique |

---

## 1. Resumen ejecutivo

**Qué es.** TallerAbierto convierte una idea ("quiero un clóset de 2.40 m para este hueco") o una foto en un paquete de fabricación: paneles con medidas, lista de cortes optimizada sobre tableros comerciales, secuencia de ensamble con herramienta y fijación por paso, costo desglosado y precio de venta sugerido. Todo en español de México, en milímetros y con las normas mexicanas como referencia explícita.

**Dónde vive.** En el hosting compartido que ya tienes (`srv688.hstgr.io`, PHP 8.3.37, MariaDB 11.8.9, SSH en el puerto 65002, sin Node). Nada de la operación diaria depende de un servicio externo de pago. La IA corre en el navegador del usuario, igual que ya lo hace *Soldadura MX*.

**Cómo se construye.** Un backend PHP 8.3 sin framework (reutilizando el `app/Core` que ya usas en *Soldadura MX*), una base MariaDB local, un frontend híbrido —páginas públicas renderizadas en PHP para SEO y un editor SPA (React + Vite) solo para el diseñador—, un motor paramétrico determinista escrito en PHP y un motor de reglas que cita normas sin afirmar cumplimiento.

**Lo que hay que arreglar antes de la primera línea de código:**

1. El repositorio `https://github.com/Mikato8/taller-de-carpinteria` devuelve **404** (no está público y no aparece en tu lista de repos). Hay que crearlo o darme acceso; sin eso no hay CI ni historial compartido.
2. La base `u771496034_carpinteria` está **vacía** (0 tablas) y el sitio solo tiene el placeholder "Próximamente". Campo limpio: se puede desplegar sin migrar nada.
3. El acceso remoto a MySQL desde tu IP está **denegado** (correcto por seguridad). La base solo se administra desde el propio servidor por SSH o desde phpMyAdmin en hPanel. Esto cambia la forma de respaldar y de sembrar datos: los scripts corren **en el servidor**, no desde tu Mac.

**Tamaño del esfuerzo estimado.** Una persona, tiempo completo, con apoyo de IA: **2 semanas de cimientos + 7 de MVP + 5 de versión funcional + 6 de IA = ~20 semanas** hasta un producto con asistente. El detalle está en el capítulo 10.

---

## 2. El entorno real (medido, no supuesto)

Antes de diseñar se midió el hosting con SSH y PHP. Estos son los datos que condicionan todo lo demás:

| Dato | Valor real | Consecuencia de diseño |
|---|---|---|
| PHP | **8.3.37** CLI (NTS), Composer 2.9.8 | Se puede usar PHP moderno: `readonly`, enums, `match`, tipos union, atributos. Nada de PHP 8.4+. |
| Extensiones | `intl`, `gd`, `imagick`, `mbstring`, `zip`, `xsl`, `redis`, `pdo_mysql`, `pdo_sqlite`, `pdo_pgsql`, `curl`, `opcache` | Imágenes, PDF, UTF-8 y caché sin instalar nada. No hace falta Python ni ImageMagick externo. |
| Base de datos | **MariaDB 11.8.9**, `utf8mb4_unicode_ci`, `sql_mode=NO_AUTO_CREATE_USER,NO_ENGINE_SUBSTITUTION` | No es MySQL 8. `JSON` es un alias de `LONGTEXT` con validación; no hay `JSON_TABLE`, ni índices funcionales, ni `utf8mb4_0900_ai_ci`. El esquema se escribe para MariaDB y se prueba contra ella. |
| Límites | `memory_limit=2048M`, `upload_max_filesize=2048M`, `post_max_size=2048M`, `max_input_vars=5000` | Se pueden generar PDFs y procesar fotos en el servidor sin trucos. |
| `max_execution_time` | `0` en CLI | En web (FPM) **no está medido**; hay que medirlo con un endpoint de prueba antes de confiar en procesos largos. Se asume 120 s como presupuesto de diseño. |
| `max_statement_time` | **120 s** por consulta (límite del usuario MySQL) | Ninguna consulta puede acercarse a eso; el cálculo pesado va en PHP, no en SQL. |
| Node.js | **No instalado** | El build de React se hace en la Mac y se sube `dist/`. El servidor solo sirve archivos estáticos. |
| SSH / FTP | SSH puerto 65002 con llave `hostinger_ed25519`; FTP puerto 21 | Despliegue por `rsync` sobre SSH (ya probado en *Soldadura MX*). FTP queda como respaldo, nunca como vía principal. |
| Utilidades | `rsync`, `mysqldump`, `sendmail`, `crontab` | Respaldos y correo transaccional posibles sin servicios extra. |
| MySQL remoto | **Denegado** para IP pública (`Access denied … @187.213.110.68`) | No se puede conectar DBeaver desde la Mac. Se usa SSH + `mysql` en el servidor, o phpMyAdmin. |
| Repositorio | `Mikato8/taller-de-carpinteria` → **404** | Bloqueante para CI. Ver capítulo 12, riesgo R-01. |

### 2.1 El hosting no es el problema; el problema es el modelo mental

Un hosting compartido se parece a un edificio de departamentos: tienes tu puerta, tu cocina y tu medidor, pero no puedes tirar paredes ni dejar un motor encendido toda la noche. Eso descarta tres cosas de entrada:

- **No hay procesos persistentes.** Un servidor Ollama, un worker de colas o un WebSocket propio no sobreviven. Por eso la IA va en el navegador y las tareas largas van por cron o se hacen en la petición.
- **No hay Node en producción.** El JavaScript moderno se *compila* en tu máquina y se sube ya empaquetado.
- **No hay root.** Nada de instalar paquetes del sistema, cambiar `php.ini` global ni montar servicios. Todo debe ser archivos + base de datos + cron.

**Por qué así.** El objetivo del producto es que un carpintero de Guadalajara pueda entrar desde una laptop de 2018 y usarlo sin instalar nada. Un hosting de 3 dólares al mes que ya está pagado es la infraestructura correcta para validar el producto; un VPS se justifica cuando la IA o el nesting pesado lo exijan (capítulo 10).

---

## 3. Principios de arquitectura

1. **Determinismo primero, IA después.** Las medidas, áreas, costos y cortes los calcula código PHP probado. El modelo de lenguaje redacta, sugiere y explica; **nunca hace aritmética ni decide una medida**. Si la IA falla, la app sigue funcionando.
2. **Una sola fuente de verdad geométrica.** El navegador no recalcula paneles: pide al servidor y dibuja lo que recibe. Así el PDF, el 3D y la lista de cortes no pueden contradecirse.
3. **Todo lo que se imprime se puede reproducir.** Cada versión de un diseño guarda su especificación, la versión del motor (`kernel_version`) y un hash. Un plano generado en marzo se puede volver a generar idéntico en diciembre.
4. **La norma se cita, no se invoca.** El software dice "esto se alinea con el criterio de estabilidad (referencia técnica)" o cita la NOM-117-SCFI-2005 para la información comercial, y enlaza la fuente; nunca dice "cumple la norma". La diferencia es jurídica, no cosmética.
5. **El dato del taller manda.** Precios, mermas y tiempos son editables por el usuario y llevan fecha. Un catálogo "oficial" que no corresponde a la ferretería de la esquina es peor que no tener catálogo.
6. **Móvil y taller primero.** La lista de cortes se lee con el celular en la mano y las manos llenas de aserrín: tipografía grande, botones grandes, alto contraste, funciona sin señal después de cargar.
7. **Sin dependencias innecesarias.** El backend usa la biblioteca estándar de PHP. Composer se reserva para dos o tres cosas que sería absurdo reescribir (PDF). Menos dependencias = menos breaks en un hosting que no controlas.
8. **Español de México, unidades del taller.** "Tablero" no "placa", "canto" no "cubrejunta", "bisagra" no "charnela". Milímetros enteros, MXN, IVA 16%.

---

## 4. Decisiones de arquitectura (ADR)

Cada decisión está en formato breve: contexto → decisión → consecuencia.

### ADR-01 — Backend PHP 8.3 sin framework, reutilizando `app/Core`

- **Contexto:** ya existe un micro-framework propio en `herreria-soldadura/app/Core` (Router, Request, Response, View, Auth, Csrf, Session, Env, Config, Logger, PDO) probado en producción en ese hosting.
- **Decisión:** se copia y adapta ese núcleo. Nada de Laravel ni Symfony.
- **Consecuencia:** arranque en milisegundos, despliegue por `rsync`, cero `composer install` en producción para el núcleo. Se pierde el ecosistema (migrations, queues, ORM) y hay que escribir esas piezas a mano; a cambio se gana control total y un hosting que no se rompe.
- **Alternativa descartada:** Laravel 11. Requiere `composer install`, `.env` con más piezas, `storage` escribible y ~40 MB de `vendor`; funciona, pero duplica la infraestructura para un producto que aún no factura.

### ADR-02 — Postgres en Neon como base primaria (revisado en Fase 2)

- **Contexto:** el hosting ofrece MariaDB 11.8 local y también `pdo_pgsql`; Neon está disponible como servicio externo.
- **Decisión (v1.6):** `DATABASE_URL` de Neon Postgres es la base primaria. MariaDB queda como respaldo/legado en `database/schema.sql`.
- **Consecuencia:** esquema dual (`schema.sql` MariaDB y `schema.pgsql.sql` Postgres); PDO con reintento de `options=endpoint` para libpq vieja; los datos de producción viven en Neon. La app ya no depende de la base local, pero Auth/Realtime de Neon no se migran.
- **Matiz:** el código de acceso a datos se escribe con PDO y SQL estándar para que un cambio a PostgreSQL sea un cambio de DSN, no una reescritura.

### ADR-03 — El motor paramétrico vive en PHP (servidor), no en el navegador

- **Contexto:** el cálculo de paneles podría hacerse en TypeScript en el cliente (respuesta instantánea) o en PHP en el servidor (autoridad única).
- **Decisión:** kernel en PHP. El navegador envía la especificación, el servidor devuelve paneles, uniones, herrajes y avisos.
- **Consecuencia:** una sola implementación, testeable con `php tests/run.php`, y los PDFs se generan de la misma fuente. Cada edición cuesta una petición (30–120 ms en este hosting), así que la UI hace *debounce* de 250 ms y pinta un estado "calculando".
- **Por qué no en el cliente:** duplicar el kernel en TS y PHP garantiza que algún día el 3D y el PDF digan cosas distintas. En un producto cuyo valor es la exactitud, eso es un defecto, no una optimización.

### ADR-04 — Frontend híbrido: PHP renderiza contenido, React solo el diseñador

- **Contexto:** el sitio necesita SEO (la gente busca "cómo hacer un clóset", "cuánto cuesta un mueble de MDF") y el editor necesita estado complejo, undo/redo y 3D.
- **Decisión:** portada, guías, catálogo de normas, fichas de materiales y blog → PHP + HTML server-side. `/disenador/*` → SPA React + Vite + three.js, compilada en local y subida como estáticos.
- **Consecuencia:** lo público carga rápido y se indexa; lo interactivo tiene la ergonomía de un framework moderno. Dos estilos de código conviviendo, con una frontera clara: el SPA solo consume `/api/v1/*`.

### ADR-05 — IA en el navegador por defecto, Ollama opcional

- **Contexto:** el requisito pide modelo open source pequeño sin dependencia obligatoria de API externa; el hosting no puede correr inferencia.
- **Decisión:** tres niveles. (0) motor de reglas deterministas, siempre activo; (1) búsqueda BM25 sobre el corpus, siempre disponible y sin descargas; (2) LLM pequeño en el navegador vía Transformers.js/WebGPU (~0.6–1 GB, opcional); (3) Ollama en un VPS o en la Mac del taller, *opcional*, para modelos más grandes y visión.
- **Consecuencia:** el asistente útil funciona desde el primer día sin GPU ni costo por token. La calidad del nivel 2 es limitada y así se declara. La privacidad es real: la foto y la pregunta no salen del dispositivo.

### ADR-06 — Plantillas paramétricas como datos, no como código

- **Contexto:** un clóset, un librero y un escritorio comparten lógica (paneles, uniones, holguras) pero difieren en reglas.
- **Decisión:** cada plantilla es un registro versionado (`plantillas`) con un JSON de parámetros declarados (nombre, tipo, mín, máx, default, unidad, ayuda) y una función PHP registrada por clave (`closet`, `librero`, `escritorio`, `alacena`, `cajonera`). El motor genérico ejecuta la función y valida el resultado contra el esquema.
- **Consecuencia:** agregar un mueble nuevo no toca el núcleo; el formulario se genera del JSON y la ayuda para principiantes vive con la plantilla. Se evita el "si tipo == closet" repartido por todo el código.

### ADR-07 — Versiones inmutables con artefactos materializados

- **Contexto:** el usuario itera ("ahora córrelo 10 cm"), y hay que poder imprimir un plano de la semana pasada sin que cambie.
- **Decisión:** `disenos` guarda el estado actual; `diseno_versiones` guarda instantáneas inmutables con `spec_json`, `paneles_json`, `plan_corte_json`, `costos_json`, `kernel_version` y `hash`. Se crea una versión al generar un plano, al cotizar y cuando el usuario lo pide ("guardar este momento").
- **Consecuencia:** historial real, comparación entre versiones y auditoría. Cuesta almacenamiento (JSON de 20–200 KB por versión); a esta escala, irrelevante.

### ADR-08 — Normas como datos versionados, no como texto en plantillas

- **Contexto:** las NOM cambian, se cancelan y se sustituyen; el texto legal no cabe en un `if`.
- **Decisión:** tabla `normas` con clave, título, ámbito, estado, fecha de DOF, URL oficial, resumen llano, requisitos prácticos y **fecha de última revisión**. Tabla `reglas` que dispara avisos citando una norma.
- **Consecuencia:** actualizar una norma es editar una fila y volver a revisar, no desplegar código. El aviso siempre puede mostrar "última revisión: 2026-12-06" y el enlace al DOF.

### ADR-09 — Optimización de corte propia en PHP

- **Contexto:** las librerías de nesting suelen ser Python (no hay), AGPL (contamina) o para formas irregulares (no se necesitan: los tableros se cortan en rectángulos con escuadradora o CNC).
- **Decisión:** optimizador de **guillotina en dos etapas** (cortes pasantes) escrito en PHP, con kerf, orilla, veta y rotación restringida. Sin dependencias.
- **Consecuencia:** resultados válidos para una escuadradora real (no solo "caben en el tablero"), deterministas y auditables. La calidad es buena, no óptima; se documenta el desperdicio. 🔜 Un nesting avanzado puede añadirse como servicio aparte sin cambiar el contrato.

### ADR-10 — Exportación SVG generada en servidor, PDF como envoltorio

- **Contexto:** los planos deben ser vectoriales, imprimibles y verificables.
- **Decisión:** PHP genera SVG determinista (una función por tipo de plano) y, cuando se pide PDF, se envuelve con `dompdf` (LGPL-2.1). El navegador imprime el SVG como respaldo universal.
- **Consecuencia:** el plano no depende del navegador del usuario, se puede enlazar y cachear, y el texto se puede copiar/buscar. `dompdf` no es perfecto con SVG complejo: se generan trazos simples (líneas, rectángulos, texto) que renderiza bien.

### ADR-11 — Fase 1 sin framework en el cliente; React y 3D en Fase 2

- **Contexto:** el valor del producto está en el contrato de datos y en la exactitud del despiece. El hosting no tiene Node y un build de React añade una cadena que no aporta mientras la geometría se está validando.
- **Decisión:** la primera pantalla es una vista PHP más un módulo ES (`public/assets/disenador.js`) que consume la misma API. El SPA React + three.js se pospone a la Fase 2, cuando el contrato esté probado con usuarios.
- **Consecuencia:** se despliega copiando archivos, se itera en segundos y no hay doble implementación de la lógica. La deuda es una reescritura de la capa de presentación, acotada porque la vista no calcula nada: solo pinta lo que devuelve `/api/v1`.
- **Alternativa descartada:** montar Vite/React en la Fase 1. El motor y la exactitud del despiece pesan más que el framework; el 3D puede entrar después sin tocar el dominio.

---

## 5. Arquitectura de contenedores

### 5.1 Contexto (quién usa qué)

```mermaid
flowchart LR
    A["Persona sin oficio<br/>quiere un mueble"] --> W["TallerAbierto<br/>(sitio web)"]
    B["Carpintero / taller"] --> W
    C["Docente / escuela"] --> W
    W --> D["Catálogo de materiales<br/>y precios MXN"]
    W --> E["Normas NOM/NMX<br/>(DOF)"]
    W --> F["Proveedores<br/>(opcional)"]
    W -. "solo si el usuario<br/>activa el nivel 3" .-> G["Ollama local / VPS<br/>(opcional)"]
    W --> H["Correo transaccional"]
```

El sistema **no** depende de la nube para calcular, guardar o imprimir. La única salida opcional es el modelo grande autoalojado.

### 5.2 Contenedores (qué piezas hay)

```mermaid
flowchart TB
    subgraph NAV["Navegador del usuario"]
        P["Páginas PHP<br/>(HTML + CSS + JS mínimo)"]
        SPA["Editor SPA<br/>React + Vite + three.js"]
        LLM["LLM local opcional<br/>Transformers.js / WebGPU"]
        BM["BM25 en memoria<br/>corpus.json"]
    end

    subgraph SRV["Hosting compartido (PHP 8.3)"]
        RT["Router + Core<br/>app/Core"]
        CTL["Controladores<br/>app/Controllers"]
        DOM["Dominio<br/>app/Domain: Kernel, Corte, Costos, Reglas"]
        REPO["Repositorios<br/>SQL preparado"]
        GEN["Generadores<br/>SVG / PDF / lista de cortes"]
        API["API REST /api/v1"]
    end

    subgraph DB["MariaDB 11.8"]
        T1[("usuarios, proyectos,<br/>disenos, versiones")]
        T2[("materiales, herrajes,<br/>uniones, plantillas")]
        T3[("normas, reglas,<br/>corpus_ia")]
        T4[("eventos_ia,<br/>auditoria")]
    end

    P --> RT
    SPA --> API
    API --> CTL
    RT --> CTL
    CTL --> DOM
    CTL --> REPO
    DOM --> REPO
    REPO --> DB
    DOM --> GEN
    SPA -. "pide /corpus.json" .-> BM
    BM --> LLM
    SPA -. "opcional" .-> LLM
    LLM -. "opcional: endpoint configurable" .-> G2["Ollama (VPS/Mac)"]
```

### 5.3 Flujo de una petición de diseño

```mermaid
sequenceDiagram
    autonumber
    participant U as Usuario
    participant SPA as Editor (React)
    participant API as /api/v1
    participant K as Kernel PHP
    participant R as Reglas
    participant DB as MariaDB

    U->>SPA: mueve un parámetro (ancho 1800 mm)
    SPA->>SPA: valida forma (zod) y debounce 250 ms
    SPA->>API: PATCH /disenos/{id}/spec
    API->>DB: guarda spec + versión optimista
    API->>K: generar(spec)
    K-->>API: paneles, uniones, herrajes
    API->>R: evaluar(paneles, spec, material)
    R-->>API: avisos (vuelco, formaldehído, vano, ergonomía)
    API-->>SPA: 200 {paneles, avisos, metricas}
    SPA->>SPA: dibuja 3D y checklist
    U->>SPA: "cotizar"
    SPA->>API: POST /disenos/{id}/costos
    API->>DB: lee precios vigentes
    API-->>SPA: desglose + precio sugerido
    U->>SPA: "exportar PDF"
    SPA->>API: POST /disenos/{id}/exportaciones
    API->>DB: guarda versión inmutable
    API-->>SPA: URL firmada del PDF
```

### 5.4 Por qué esta forma y no un monolito SPA

Un SPA puro habría sido más simple de un solo estilo, pero pierde SEO justo en el contenido que trae usuarios ("cuánto cuesta un clóset de MDF"). Un PHP puro habría sido más simple de desplegar, pero el editor con 3D y undo/redo se vuelve frágil en JavaScript a mano. La frontera —**contenido en PHP, herramienta en React**— deja cada parte con la tecnología que le conviene y un solo contrato entre ambas: JSON sobre `/api/v1`.

---

## 6. Módulos funcionales

Los siete módulos del brief se agrupan en tres capas: **entrada** (A), **cálculo** (B, C, D), **conocimiento y salida** (E, F, G). La dependencia va en un solo sentido: A alimenta a B; B alimenta a C y D; E alimenta a todos; F lee de todos; G materializa.

```mermaid
flowchart LR
    A["A. Intención<br/>y medidas"] --> B["B. Motor<br/>paramétrico"]
    B --> C["C. Corte y<br/>plan de taller"]
    B --> D["D. Costos y<br/>viabilidad"]
    E["E. Base técnica,<br/>normativa y educativa"] --> B
    E --> C
    E --> D
    E --> F["F. Asistente IA"]
    B --> F
    C --> F
    D --> F
    B --> G["G. Exportación<br/>y visor"]
    C --> G
    D --> G
```

---

### Módulo A — Captura de intención y medidas

**Responsabilidad.** Convertir una idea difusa en una especificación completa y coherente, sin que el usuario tenga que saber carpintería. Es el módulo que decide si el resto del sistema recibe basura o datos utilizables.

**Entradas**

- Medidas del espacio: ancho, alto, fondo (mm), y obstáculos (contacto eléctrico, tubo, ventana, zoclo, esquina, puerta).
- Tipo de mueble (clóset, librero, escritorio, alacena, cajonera, mesa, mueble de TV, organizador).
- Uso y usuarios (adulto, niño, silla de ruedas, escuela), carga esperada (libros, ropa, trastes, herramienta).
- Foto o boceto (opcional), con o sin referencia de escala.
- Restricciones: presupuesto, material preferido, herramientas disponibles, si hay que desarmarlo para subirlo.

**Salidas**

- `DesignSpec` normalizado (JSON validado): medidas en mm, obstáculos como cajas 3D, tipo, plantilla, parámetros, materiales, acabado.
- Lista de **avisos de coherencia** con severidad (`info`, `atencion`, `bloqueante`) y explicación llana.
- Prellenado de la plantilla paramétrica (por ejemplo, "clóset de 3 puertas, 2 entrepaños, 1 cajón").

**Tecnología.** Formulario por pasos en React con validación inmediata (zod en cliente, validador PHP en servidor). Medidas con teclado numérico grande y botones ±10 mm. La foto se redimensiona en un `<canvas>` (máx. 1600 px) antes de subirse.

**Reglas de validación (ejemplos reales)**

| Regla | Condición | Mensaje al usuario |
|---|---|---|
| Medida mínima | panel < 80 mm en cualquier dimensión | "Una pieza de 60 mm no se puede maquinar con seguridad; mínimo 80 mm." |
| Espacio insuficiente | ancho del mueble > ancho del hueco | "El mueble mide 1 820 mm y el hueco 1 800 mm: no entra ni con holgura cero." |
| Holgura de instalación | `ancho_mueble > ancho_hueco - 10` | "Deja al menos 10 mm (5 por lado) para meterlo sin golpear." |
| Alto inalcanzable | estante por encima de 1 800 mm | "Ese entrepaño queda fuera del alcance de una persona de 1.70 m; usa un banco o bájalo." |
| Fondo de clóset | fondo < 550 mm | "Con 550 mm el gancho de la camisa queda justo; con 600 mm cuelga sin arrugarse." |
| Obstáculo | caja del contacto intersecta el mueble | "Hay un contacto a 300 mm del piso en esa pared; el mueble lo taparía." |
| Puerta angosta | mueble más ancho que el vano de la puerta | "No pasará por la puerta de 800 mm; considera módulos desarmables." |
| Ergonomía de escritorio | altura entre 680 y 780 mm | "Para escribir, 720–750 mm es cómodo; 900 mm es altura de barra." |

**Dependencias.** Catálogo de plantillas (B), tabla de reglas ergonómicas (E), catálogo de materiales (E).

**Por qué así.** La mayoría de los errores caros en carpintería no son de cálculo, son de **medición y de supuestos** (el mueble no pasa por la puerta, el contacto queda tapado, el tablero no cabe en el elevador). Este módulo existe para atrapar eso antes de cortar.

**Límite declarado.** La foto **no mide**. Sin una referencia de escala, cualquier dimensión inferida es una suposición; el sistema lo dice y pide las medidas. La visión solo clasifica tipo, estilo y material probable.

---

### Módulo B — Motor paramétrico de diseño

**Responsabilidad.** A partir de la especificación, producir la geometría fabricable: paneles con rol, uniones, herrajes, mecanizados y las restricciones que hacen que el mueble se sostenga.

**Entradas.** `DesignSpec` + `plantilla` + `materiales` + `herrajes` disponibles.

**Salidas.** `PanelList` (paneles + uniones + herrajes + mecanizados), métricas (área de tablero, metros de canto, número de uniones) y avisos estructurales.

**Tecnología.** PHP puro. Cada plantilla es una función determinista registrada por clave; un `Kernel` común resuelve holguras, espesores, veta y cantos. Nada de geometría CSG: el mueble se modela como **cajas ortogonales**, que es exactamente como se corta y se ensambla en un taller de madera.

**Cómo funciona una plantilla (clóset, simplificado)**

1. Valida el hueco y resta holguras (2 mm por lado).
2. Calcula el cuerpo: 2 costados, 1 base, 1 techo, 1 fondo (o travesaños), 1 zócalo.
3. Divide el ancho útil en módulos; cada módulo recibe puertas, entrepaños o cajones según parámetros.
4. Descuenta espesor de tablero en los claros (un entrepaño de 18 mm dentro de un claro de 900 mm deja 882 mm útiles).
5. Aplica **regla de vano**: si el claro supera el máximo del material, inserta un travesaño o un divisorio y avisa.
6. Elige unión por espesor y herramienta: minifix + tarugo para desarmable, tornillo + bolsa para fijo, espiga y ranura para estructura vista.
7. Coloca herrajes: bisagras cada 400–500 mm de altura de puerta, correderas con largo comercial, patas, jaladores.
8. Devuelve paneles con posición y orientación para el visor 3D.

**Modelo de panel (contrato real)**

```json
{
  "id": "p_7f3a",
  "etiqueta": "costado_izquierdo",
  "rol": "estructura",
  "material_sku": "mdf-18-blanco",
  "largo_mm": 2200,
  "ancho_mm": 600,
  "espesor_mm": 18,
  "cantidad": 1,
  "veta": "largo",
  "posicion": { "x": 0, "y": 0, "z": 0 },
  "rotacion": { "rx": 0, "ry": 0, "rz": 90 },
  "cantos": [
    { "lado": "frente", "tipo": "pvc_1mm" },
    { "lado": "superior", "tipo": "ninguno" }
  ],
  "mecanizados": [
    { "tipo": "barreno_bisagra_35", "x": 100, "y": 400, "profundidad_mm": 13 },
    { "tipo": "barreno_minifix_15", "x": 37, "y": 600, "profundidad_mm": 12 }
  ],
  "uniones": ["u_01", "u_02"],
  "notas": "El canto visto va al frente; no lijar la cara interior."
}
```

**Modelo de unión (contrato real)**

```json
{
  "id": "u_01",
  "tipo": "minifix",
  "piezas": ["costado_izquierdo", "base"],
  "parametros": { "diametro_mm": 15, "profundidad_mm": 12, "cantidad": 2 },
  "herramienta": "broca_15_mm + llave_hexagonal",
  "fijacion": "minifix + tarugo 8x30",
  "resistencia_relativa": "media",
  "desarmable": true,
  "tiempo_min": 4.5,
  "costo_mxn": 18.0,
  "notas": "Dejar 37 mm del borde para el barreno ciego."
}
```

**Reglas estructurales mínimas (heurísticas, configurables)**

| Regla | Valor de partida | Fundamento |
|---|---|---|
| Vano máximo de entrepaño en MDF 18 mm con carga de libros | 750–800 mm | Flecha admisible ~L/300; se calcula con la fórmula de viga, no con tabla fija |
| Vano máximo en aglomerado 18 mm | 700 mm | Menor módulo elástico y menor resistencia a la flexión |
| Vano máximo en pino macizo 20 mm | 900 mm | Mayor rigidez, pero más variación natural |
| Fondo obligatorio | ancho > 900 mm o alto > 1 800 mm | Rigidez lateral (evita el paralelogramo) |
| Anclaje a pared | alto > 1 200 mm **o** alto/fondo > 3 | Riesgo de vuelco; criterio de estabilidad (no hay NOM vigente de estabilidad de muebles) |
| Espesor mínimo de puerta | 18 mm hasta 900 mm de alto; 18 mm con bisagra de 35 mm | Rigidez y catálogo de bisagras |
| Separación de bisagras | ≤ 500 mm entre sí; 100 mm de los extremos | Norma de fabricante de herraje |

El cálculo de flecha se hace con `δ = 5·w·L⁴ / (384·E·I)` donde `w` es carga lineal (N/mm), `L` el claro, `E` el módulo elástico del material y `I = b·h³/12`. Con eso se genera el aviso: "Con 900 mm de claro y 30 kg/m, este entrepaño de MDF 18 mm se flexionaría ~4.8 mm (límite sugerido 3 mm). Agrega un travesaño o baja el claro a 750 mm." **Es una estimación de ingeniería básica, no un cálculo estructural certificado**, y así se muestra.

**Dependencias.** Plantillas (datos), catálogo de materiales y herrajes (E), reglas estructurales (E), motor de reglas.

**Por qué así.** Modelar con cajas parece pobre frente a un CAD, pero es una ventaja: cada panel corresponde a una pieza física que se corta, se canta y se atornilla. Un modelo de sólidos con operaciones booleanas sería más vistoso y mucho más difícil de convertir en lista de cortes confiable. La complejidad se invierte donde importa: en las **reglas** (vano, vuelco, holguras), no en el dibujo.

**Límite declarado.** No hay curvas, tallados ni ensambles de cola de milano en el MVP. 🔜 Se pueden agregar como mecanizados especiales sin cambiar el modelo de panel.

---

### Módulo C — Optimización de cortes y plan de taller

**Responsabilidad.** Decidir cómo se cortan los paneles en tableros comerciales con el menor desperdicio razonable, respetando veta, kerf y el tipo de corte que una escuadradora o CNC realmente puede hacer; después, ordenar el ensamble.

**Entradas.** `PanelList`, formato de tablero (1 220 × 2 440 mm, 1 830 × 2 440 mm, etc.), kerf (3.2 mm escuadradora, 6 mm CNC), orilla a recortar (10 mm), veta, stock disponible.

**Salidas.** `CutPlan`: tableros con piezas posicionadas, desperdicio por tablero y total, longitud de corte, lista de cortes ordenada por tablero, y `AssemblyPlan` con pasos.

**Algoritmo (guillotina en dos etapas)**

1. Agrupa por material + espesor (no se mezclan).
2. Ordena piezas por área descendente, luego por dimensión mayor, luego por id (determinista).
3. Abre un tablero y coloca la pieza en el primer hueco libre que la admita, probando orientación permitida.
4. Divide el hueco restante en dos rectángulos por corte pasante (derecha y arriba), eligiendo la división que deje el hueco más útil.
5. Si no cabe, abre otro tablero.
6. Calcula desperdicio = (área tableros − área piezas) / área tableros.

La **guillotina** importa: un algoritmo de "bin packing" genérico puede producir un acomodo que ningún operador puede cortar sin desarmar el tablero. Con cortes pasantes, el plan se ejecuta en la escuadradora tal como se dibuja.

**Ejemplo de `CutPlan`**

```json
{
  "tableros": [
    {
      "indice": 1,
      "material_sku": "mdf-18-blanco",
      "largo_mm": 2440,
      "ancho_mm": 1220,
      "piezas": [
        { "id": "p_7f3a", "x": 10, "y": 10, "largo_mm": 2200, "ancho_mm": 600, "rotada": true },
        { "id": "p_7f3b", "x": 620, "y": 10, "largo_mm": 2200, "ancho_mm": 600, "rotada": true }
      ],
      "desperdicio_pct": 13.4,
      "cortes": [
        { "orden": 1, "tipo": "longitudinal", "posicion_mm": 610, "largo_mm": 2200 },
        { "orden": 2, "tipo": "transversal", "posicion_mm": 2210, "largo_mm": 600 }
      ]
    }
  ],
  "resumen": {
    "tableros": 3,
    "area_piezas_m2": 6.8,
    "area_tableros_m2": 8.93,
    "desperdicio_pct": 23.9,
    "metros_corte": 48.2,
    "kerf_mm": 3.2,
    "algoritmo": "guillotine-2stage-v1"
  }
}
```

**Secuencia de ensamble.** Cada paso lleva: orden, título, piezas implicadas, herramienta, fijación, minutos estimados y advertencia de seguridad. Se genera de las uniones y se puede reordenar con reglas (por ejemplo: "primero el cuerpo, luego el fondo, al final puertas").

```json
{
  "orden": 3,
  "titulo": "Unir base con costados",
  "piezas": ["base", "costado_izquierdo", "costado_derecho"],
  "herramienta": "taladro + broca 5 mm + desarmador",
  "fijacion": "2 minifix por lado + tarugo 8x30",
  "minutos": 8,
  "seguridad": ["lentes", "guantes al manejar cantos", "aspiración en el barreno"]
}
```

**Rendimiento.** 200 piezas en menos de 50 ms en PHP; el límite de 120 s por consulta no se toca porque el cálculo no va en SQL. 🔜 Para más de 500 piezas se puede cachear por hash de `PanelList` y reutilizar el plan.

**Dependencias.** B (paneles), E (formatos comerciales y precios de tablero), reglas de seguridad del taller.

**Por qué así.** El desperdicio es dinero: en un mueble de 8 m² de tablero, bajar de 25 % a 15 % de merma ahorra ~$900 MXN. Pero un plan "óptimo" que el operador no puede cortar es peor que uno bueno y ejecutable. La guillotina es la restricción del taller hecha algoritmo.

**Límite declarado.** No es nesting óptimo (NP-difícil) ni acomoda formas irregulares. El porcentaje de desperdicio es real para el plan propuesto, no el mínimo teórico.

---

### Módulo D — Costos y viabilidad

**Responsabilidad.** Traducir el diseño a dinero: costo directo, mano de obra, consumibles, merma, instalación, margen y precio de venta, con supuestos visibles y editables.

**Entradas.** `PanelList`, `CutPlan`, catálogo de precios con fecha, tarifa horaria del taller, merma configurada, margen objetivo, costo de instalación y traslado, IVA.

**Salidas.** Desglose por partida, costo directo, precio sugerido sin IVA y con IVA, utilidad estimada, punto de equilibrio y alertas ("a este precio pierdes dinero si la instalación tarda más de 3 h").

**Fórmulas (explícitas y auditables)**

```
costo_material   = Σ (área_tablero_usada_m2 × precio_m2) + Σ (metros_canto × precio_m) + Σ (herrajes × precio)
costo_mano_obra  = horas_estimadas × tarifa_hora
costo_consumibles= brocas, discos, tornillos, pegamento, lija, estopa (porcentaje o lista)
costo_merma      = costo_material × merma_pct        (si no se cobró ya en el área)
costo_directo    = material + mano_obra + consumibles + merma + instalación + traslado
precio_sin_iva   = costo_directo / (1 − margen)      ← margen sobre precio, no sobre costo
precio_con_iva   = precio_sin_iva × 1.16
utilidad         = precio_sin_iva − costo_directo
```

**Ejemplo trabajado (clóset 1.80 × 2.20 × 0.60 m, MDF 18 mm blanco)**

| Partida | Cálculo | MXN |
|---|---|---|
| Tablero | 8.93 m² de tablero comprado × $352.70/m² | $3 149.61 |
| Cantos | 42.6 m × $18.00/m | $766.80 |
| Herrajes | 6 bisagras × $38 + 4 correderas × $210 + 24 minifix × $18 + jaladores | $1 860.00 |
| Mano de obra | 11.5 h × $180/h | $2 070.00 |
| Consumibles | 4 % del material | $156.66 |
| Instalación | 1 visita, 3 h + traslado | $850.00 |
| **Costo directo** | | **$8 853.07** |
| Precio sin IVA | $8 853.07 / (1 − 0.35) | **$13 620.11** |
| IVA 16 % | | $2 179.22 |
| **Precio al público** | redondeado a $50 | **$15 800.00** |
| Utilidad | $13 600 − $8 853 | **$4 747.00** |

**Nota de implementación (Fase 1).** El motor real, con fondo partido y 3 puertas, produce **18 piezas, 8 tableros de 1.22 × 2.44 m y $12,029.41 de costo directo** para el mismo clóset; la tabla anterior es un ejercicio simplificado de la fase de diseño. La cifra que manda es la del motor y la que se muestra en `/disenador`.

**Base de precios editable.** Cada material tiene historial (`material_precios`): precio, proveedor, fecha, fuente. El cálculo usa el precio **vigente a la fecha de la cotización** y muestra "precio de hace 94 días" cuando el dato envejeció. Los precios semilla son de referencia y se marcan como tales hasta que el usuario los confirme.

**Dependencias.** B y C (cantidades), E (catálogo y precios), configuración del taller (tarifa, margen, merma).

**Por qué así.** Un precio sin desglose no se puede defender frente al cliente ni corregir cuando el tablero sube. Separar material, mano de obra y merma permite responder "¿y si lo hago en pino?" con números, no con intuición. La fórmula con margen sobre precio evita el error clásico de sumar 35 % al costo y creer que se gana 35 %.

**Límite declarado.** La mano de obra es una estimación por tiempos estándar, no un cronómetro. Se declara ±25 % y se afina con el historial real del taller.

---

### Módulo E — Base de datos técnica, normativa y educativa

**Responsabilidad.** Ser la memoria del producto: qué materiales existen en México, cómo se comportan, qué herramienta se usa, qué dice la norma y cómo se explica sin jerga. Es el módulo que convierte un calculador en un maestro.

**Entradas.** Catálogo editorial (curado por el equipo), precios de proveedores, texto de las normas y sus fuentes oficiales.

**Salidas.**

- Fichas de material con propiedades técnicas y explicación para principiantes.
- Fichas de herramienta (uso, seguridad, qué no hacer).
- Fichas de norma con ámbito, estado de vigencia, requisitos prácticos y enlace al DOF.
- Corpus de texto troceado para el asistente (`corpus_ia`).
- Reglas ejecutables que disparan avisos en el diseñador.

**Tecnología.** Tablas MariaDB + archivos Markdown sembrados por script (igual que las guías de *Soldadura MX*). El catálogo se sirve también como JSON estático para la búsqueda en el navegador.

**Estructura de una ficha de material (contrato real)**

```json
{
  "sku": "mdf-18-blanco",
  "nombre": "MDF 18 mm blanco, una cara",
  "categoria": "tablero_fibra",
  "espesor_mm": 18,
  "formato": { "largo_mm": 2440, "ancho_mm": 1220 },
  "precio_m2_mxn": 352.70,
  "precio_actualizado": "2026-11-28",
  "densidad_kg_m3": 750,
  "modulo_elastico_mpa": 3200,
  "formaldehido": { "clase": "E1", "declara_emision": true, "norma_referencia": "PROY-NOM-203-SE-2020", "evidencia": "ficha del proveedor, 2026-10" },
  "maquinabilidad": { "sierra": "buena", "cnc": "muy buena", "tornillo": "media", "clavo": "mala" },
  "acabado": ["pintura", "laminado", "melamina"],
  "para_principiante": "Es el tablero más fácil de cortar y el que mejor pinta. No aguanta humedad ni cargas grandes en claros anchos.",
  "cuidados": ["Usa respirador al lijar: el polvo es fino.", "Sella cantos para que no se hinche.", "Atornilla siempre sobre canto con tarugo o minifix."],
  "proveedores": [{ "nombre": "Aceros y Maderas del Bajío", "ciudad": "León", "precio_m2": 340.00, "fecha": "2026-11-20" }]
}
```

**Estructura de una ficha de norma (contrato real)**

```json
{
  "clave": "PROY-NOM-203-SE-2020",
  "titulo": "Proyecto: tableros de partículas y fibras de madera — Límites de emisión y contenido de formaldehído",
  "tipo": "NOM",
  "ambito": "producto",
  "estado": "en proyecto",
  "fecha_dof": "2022-07-26",
  "url_oficial": "https://dof.gob.mx/nota_detalle.php?codigo=5659169&fecha=26/07/2022",
  "resumen_llano": "No es una norma vigente: es un proyecto que propone límites de formaldehído. Si el tablero no declara su emisión, trátalo como material que hay que ventilar y lijar con respirador.",
  "requisitos": [
    { "requisito": "El tablero debe declarar su clase de emisión y el método de prueba.", "impacto_diseno": "Elige tableros con ficha técnica; guarda evidencia.", "como_verificar": "Pide la ficha al proveedor y anota fecha." },
    { "requisito": "El aserrado y lijado genera polvo fino.", "impacto_diseno": "Programa corte en área ventilada y extracción.", "como_verificar": "Checklist de taller." }
  ],
  "revisado_en": "2026-12-06",
  "revisado_por": "equipo TallerAbierto",
  "notas": "Verificar vigencia en el DOF antes de citar."
}
```

**Por qué así.** Un catálogo "bonito" pero sin propiedades técnicas no sirve para calcular; un catálogo técnico sin explicación llana no sirve para el principiante. Las dos capas —`propiedades` y `para_principiante`— viven en el mismo registro para que nunca se desincronicen, y el asistente usa exactamente el mismo texto que ve el usuario, lo que reduce el riesgo de que "invente" una ficha distinta.

#### 6.3.1 Motor de reglas (el corazón del asistente útil)

Las advertencias **no** las inventa el modelo de lenguaje: las dispara un motor determinista. El modelo solo las redacta mejor si el usuario lo activa.

**Tabla `reglas`**

| Campo | Ejemplo |
|---|---|
| `clave` | `vuelco_mueble_alto` |
| `ambito` | `diseno` · `taller` · `material` · `acabado` |
| `cuando` | `{"todo":[{"campo":"alto_total_mm","op":">","valor":1200}]}` |
| `severidad` | `atencion` |
| `mensaje` | "Este mueble mide {alto_total_mm} mm de alto. Los muebles altos pueden volcarse; ancla la parte superior a la pared." |
| `explicacion` | "El criterio de estabilidad busca que el mueble no se voltee con un tirón o un empujón; no hay NOM mexicana vigente de estabilidad, así que se usa como referencia técnica. Un mueble más alto que profundo es más vulnerable, sobre todo con cajones abiertos." |
| `norma_clave` | `NULL` (no hay NOM vigente de estabilidad de muebles) |
| `referencia` | `criterio de estabilidad (ASTM F2057 / EN 14749, referencia internacional)` |
| `accion` | "Agregar anclaje a muro (2 escuadras + taquete)" |
| `activo` | `1` |

**DSL de condiciones (seguro, sin `eval`)**

```json
{
  "todo": [
    { "campo": "tipo_mueble", "op": "en", "valor": ["closet", "librero", "cajonera"] },
    { "cualquiera": [
      { "campo": "alto_total_mm", "op": ">", "valor": 1200 },
      { "campo": "proporcion_alto_fondo", "op": ">", "valor": 3 }
    ] }
  ]
}
```

Operadores soportados: `>`, `>=`, `<`, `<=`, `==`, `!=`, `en`, `no_en`, `existe`, `no_existe`. Un evaluador de ~80 líneas en PHP resuelve esto contra un contexto plano (`spec` + `paneles` + `material` + `acabado` + `uso`). No se ejecuta código del usuario ni de la base: la regla es **dato**, no programa.

**Por qué un DSL y no funciones PHP.** Porque la norma cambia y quien la actualiza puede ser el editor de contenido, no el programador. Además, una regla en base de datos se puede auditar, versionar y desactivar sin desplegar. El costo es un evaluador pequeño y un lenguaje limitado; es un precio justo.

#### 6.3.2 Reglas de comportamiento obligatorias del asistente

Estas cuatro reglas se implementan **en el motor determinista**, no en el prompt, para que se cumplan aunque el modelo no esté disponible:

1. **Mueble alto → riesgo de vuelco.** Si `alto_total_mm > 1200` o `alto/fondo > 3`, aviso con severidad `atencion`, mención explícita de anclaje a pared y explicación del criterio de estabilidad. **No se cita la NOM-115-SCFI porque no existe como norma de muebles** (ver 6.3.3): se cita como referencia técnica internacional (ASTM F2057 / EN 14749) y se aclara que no es NOM. El aviso no se puede cerrar sin marcar "anclaje previsto" o "no aplica, va empotrado".
2. **Tablero de aglomerado o MDF → formaldehído y polvo.** Al elegir el material se muestra si el proveedor **declara emisión de formaldehído** (con fecha y método). No hay NOM vigente: el proyecto `PROY-NOM-203-SE-2020` propone límites de 0.18 ppm (partículas), 0.21 ppm (fibra > 8 mm) y 0.22 ppm (fibra ≤ 8 mm); se muestra como referencia, nunca como obligación. Si no declara, aviso: "Este tablero no declara emisión; ventila el área, usa extracción y respirador al lijar o cortar." Si declara, se mantiene la recomendación de ventilación, porque el aserrín es un riesgo aparte (NOM-010 y NOM-116).
3. **Acabado en mueble infantil → plomo y químicos.** Si `uso = infantil` y el acabado es barniz, laca o pintura, se recuerda el **etiquetado y advertencia de plomo de la NOM-003-SSA1-2006**, las limitaciones de compuestos de plomo de la **NOM-004-SSA1-2013** y las precauciones de aplicación de la **NOM-010-STPS-2014** y la **NOM-018-STPS-2015** (HDS, ventilación, guantes, respirador). Se menciona que el `PROY-NOM-003-SSA1-2025` está en consulta y podría fijar un límite de plomo total.
4. **Nunca afirmar cumplimiento.** Toda salida usa la plantilla: "**Recomendación para alinearse con** [norma o criterio]" + explicación + enlace a la fuente + "verifica la versión vigente". Prohibido "cumple", "certificado", "aprobado por la NOM". Si el usuario pregunta "¿esto cumple?", la respuesta es: "No puedo certificarlo; puedo mostrarte los criterios y qué revisar."

#### 6.3.3 Normas integradas (verificadas contra el DOF)

> **Verificación: 6 de diciembre de 2026.** Fuentes: catálogo PLATIICA de la Secretaría de Economía (fichas con estado, DOF y revisión sistemática), buscador del DOF y textos oficiales. El buscador del DOF trabaja por defecto con una ventana de 10 años: para normas antiguas o canceladas se usó la ficha del catálogo, que sí conserva el estado.
>
> **Tres claves del brief no existen como se citan.** No es un detalle de forma: un PDF que cita una NOM inexistente frente a un cliente o una escuela es un pasivo. El sistema se construye sobre lo que sí existe y trata lo demás como "en proyecto" o "no localizada".

**Lo que pedía el brief frente a lo que existe**

| Clave del brief | Qué se encontró | Veredicto |
|---|---|---|
| `NOM-115-SCFI` (seguridad de muebles) | No hay ficha para muebles. La clave 115-SCFI documentada es *vidrio flotado y plásticos de seguridad para vehículos* (proyecto de 2007). La única NOM vigente específica de muebles es la **NOM-117-SCFI-2005**, que regula la comercialización (presupuesto, contrato, garantía), **no la estabilidad**. | **No localizada.** No existe NOM mexicana obligatoria de estabilidad, carga, bordes o inflamabilidad de muebles. |
| `NOM-203-SCFI-2016` (formaldehído) | Nunca se publicó. Existe el proyecto **PROY-NOM-203-SE-2020** (DOF 26/07/2022), que cancela al antecedente de 2016 y propone 0.18 / 0.21 / 0.22 ppm según el tablero. | **En proyecto**, no vigente. |
| `NOM-172-SSA1-2021` (metales pesados) | No existe. La NOM-172-SSA1 real es de **1998 y trata de acupuntura**. Para plomo en recubrimientos aplican la **NOM-003-SSA1-2006** y la **NOM-004-SSA1-2013**. | **Clave incorrecta.** |
| `NOM-017-STPS-2008` (EPP) | **Cancelada.** La sustituye la **NOM-017-STPS-2024**, vigente desde el 28/09/2025. | **Cancelada y sustituida.** |
| `NOM-050-SCFI` | Correcta: **NOM-050-SCFI-2004**, vigente (revisión sistemática 11/06/2024). | **Correcta**, con año. |

**Normas de producto**

| Clave | Qué regula | Estado | DOF | Requisito práctico |
|---|---|---|---|---|
| [NOM-117-SCFI-2005](https://platiica.economia.gob.mx/normalizacion/nom-117-scfi-2005/) | Comercialización de muebles de línea y sobre medida: información, presupuesto, contrato, garantía | **Vigente** (confirmada 16/04/2026) | 17/01/2006 | El presupuesto debe describir material, medidas, acabado, plazo y garantía. El software genera esa ficha comercial; no certifica resistencia. |
| [NOM-050-SCFI-2004](https://platiica.economia.gob.mx/normalizacion/nom-050-scfi-2004/) | Etiquetado general de productos de consumo | **Vigente** (11/06/2024) | 01/06/2004 | Denominación, contenido, fabricante/importador, país de origen e instrucciones en español. Aplica de forma residual a lo que no cubre la NOM-117. |
| [PROY-NOM-203-SE-2020](https://dof.gob.mx/nota_detalle.php?codigo=5659169&fecha=26/07/2022) | Límites de emisión y contenido de formaldehído en tableros | **En proyecto** | 26/07/2022 | Pedir al proveedor el dato de emisión **y el método** (cámara grande o perforador); no basta "E1". Guardar evidencia con fecha. No citar como NOM vigente. |
| [NOM-003-SSA1-2006](https://www.dof.gob.mx/nota_detalle.php?codigo=5055685&fecha=04/08/2008) | Etiquetado de pinturas, tintas, barnices, lacas y esmaltes (incluye advertencias por plomo) | **Vigente** (revisión 07/01/2025: modificación) | 04/08/2008 | Exigir ficha del acabado; en mueble infantil, acabado sin plomo y etiqueta con advertencias. Hay un `PROY-NOM-003-SSA1-2025` en consulta que fijaría límite de plomo total. |
| [NOM-004-SSA1-2013](https://www.dof.gob.mx/nota_detalle.php?codigo=5343154&fecha=02/05/2014) | Limitaciones y especificaciones sanitarias del uso de compuestos de plomo | **Vigente** | 02/05/2014 | No usar recubrimientos con plomo en superficies accesibles a menores; documentar proveedor. |
| [NMX-R-021-SCFI-2013](https://platiica.economia.gob.mx/normalizacion/nmx-r-021-scfi-2013/) | Calidad de la infraestructura educativa; incluye mobiliario y equipo (numeral 8.5) | **Vigente, voluntaria** | 09/05/2013 | Solo exigible si el pliego escolar la invoca. Define mobiliario por nivel y holguras (la guía oficial cita 3 mm máximo entre elementos fijos y móviles). |
| `NOM-115-SCFI` | — | **No localizada** | — | No citar. No confundir con `NOM-115-STPS-2009`, que es de **cascos de protección**. |

**Normas de taller**

| Clave | Qué regula | Estado | DOF | Requisito práctico |
|---|---|---|---|---|
| [NOM-001-STPS-2008](https://platiica.economia.gob.mx/normalizacion/nom-001-stps-2008/) | Edificios, locales, instalaciones y áreas | **Vigente** (27/02/2024) | 24/11/2008 | Pasillos y salidas despejadas y señalizadas, escaleras y rampas seguras, orden y limpieza. Checklist de layout del taller. |
| [NOM-004-STPS-1999](https://platiica.economia.gob.mx/normalizacion/nom-004-stps-1999/) | Protectores y dispositivos de seguridad en maquinaria | **Vigente** (18/10/2019); hay proyecto sustituto `PROY-NOM-004-STPS-2020` sin publicar | 31/05/1999 | Guardas fijas o regulables en sierra, tupí, canteadora, taladro y lijadora; estudio de riesgo; tarjeta de aviso por máquina. |
| [NOM-010-STPS-2014](https://platiica.economia.gob.mx/normalizacion/nom-010-stps-2014/) | Agentes químicos contaminantes del ambiente laboral (incluye **polvo de madera**) | **Vigente** (14/03/2025) | 28/04/2014 | Límites: **1 mg/m³** fracción inhalable para maderas y **0,5 mg/m³** para cedro rojo; reconocimiento por área, evaluación y extracción localizada. |
| [NOM-017-STPS-2024](https://platiica.economia.gob.mx/normalizacion/nom-017-stps-2024/) | Equipo de protección personal: selección, uso y manejo | **Vigente** desde 28/09/2025; **cancela la de 2008** | 28/03/2025 | EPP por puesto y área: lentes, guantes, calzado, protección auditiva y respirador. Capacitación y verificación. |
| [NOM-018-STPS-2015](https://platiica.economia.gob.mx/normalizacion/nom-018-stps-2015/) | Identificación y comunicación de peligros de sustancias químicas (GHS) | **Vigente** (08/12/2023) | 09/10/2015 | HDS/SDS en español por cada barniz, solvente, pegamento y catalizador; pictogramas en envases y trasvases; capacitación. |
| [NOM-030-STPS-2009](https://platiica.economia.gob.mx/normalizacion/nom-030-stps-2009/) | Servicios preventivos de seguridad y salud | **Vigente** (20/02/2025) | 22/12/2009 | Diagnóstico y programa de seguridad actualizado **al menos una vez al año**, con responsables y registros. |
| [NOM-116-STPS-2009](https://platiica.economia.gob.mx/normalizacion/nom-116-stps-2009/) | Respiradores purificadores de aire contra partículas | **Vigente** (12/01/2026; modificación 2017) | 22/12/2009 | Respirador N95/N99/N100 marcado conforme a la norma; el cubrebocas quirúrgico no protege del polvo de madera. Combinar con extracción. |

**Normas adicionales que el brief no pedía y el taller necesita**

| Clave | Qué regula | Estado | Requisito práctico |
|---|---|---|---|
| [NOM-011-STPS-2001](https://platiica.economia.gob.mx/normalizacion/nom-011-stps-2001/) | Ruido | Vigente (23/01/2023) | 90 dB(A) para 8 h; reconocimiento obligatorio desde 80 dB(A); sierras y tupí suelen superarlo. |
| [NOM-025-STPS-2008](https://platiica.economia.gob.mx/normalizacion/nom-025-stps-2008/) | Iluminación | Vigente (27/02/2024) | 300 lux en ensamble, 500 en precisión, 750 en maquinado fino y pintura; luxómetro calibrado. |
| [NOM-002-STPS-2010](https://platiica.economia.gob.mx/normalizacion/nom-002-stps-2010/) | Prevención y protección contra incendios | Vigente | Aserrín, viruta y solventes son carga combustible: extintores, rutas de evacuación y simulacros. |
| [NOM-029-STPS-2011](https://platiica.economia.gob.mx/normalizacion/nom-029-stps-2011/) | Mantenimiento de instalaciones eléctricas | Vigente | Programa de mantenimiento, personal calificado, bloqueo y etiquetado; polvo fino + motores = riesgo eléctrico. |
| [NOM-005-STPS-1998](https://platiica.economia.gob.mx/normalizacion/nom-005-stps-1998/) | Manejo, transporte y almacenamiento de químicos peligrosos | Vigente (27/06/2019) | Almacenamiento compatible, ventilación, equipo de protección y respuesta a derrames. |
| [NOM-052-SEMARNAT-2005](https://platiica.economia.gob.mx/normalizacion/nom-052-semarnat-2005/) | Clasificación de residuos peligrosos | Vigente, en actualización | Envases con restos de barniz, trapos contaminados y aceites son residuos peligrosos: no mezclar con aserrín limpio. |

#### 6.3.3.1 Cómo queda el módulo con esta corrección

| Regla del brief | Implementación corregida |
|---|---|
| Avisar vuelco citando NOM-115-SCFI | Aviso de vuelco con explicación de estabilidad y **referencia técnica internacional** (ASTM F2057 / EN 14749), aclarando que **no hay NOM mexicana vigente** de estabilidad. Se ofrece el anclaje como acción. |
| Mostrar si el tablero "cumple NOM-203" | Mostrar `declara_emision_formaldehido` + `norma_referencia_emision` + fecha de evidencia. El texto dice: "El proyecto PROY-NOM-203-SE-2020 propone límites de 0.18/0.21/0.22 ppm; no es norma vigente. Pide el dato y el método al proveedor." |
| Límite de metales pesados NOM-172 | **NOM-003-SSA1-2006** (etiquetado y advertencias de plomo) + **NOM-004-SSA1-2013** (compuestos de plomo) + aviso del `PROY-NOM-003-SSA1-2025`. |
| EPP con NOM-017-STPS-2008 | **NOM-017-STPS-2024**; la de 2008 se muestra como histórica/cancelada. |

**Cómo se ve en la interfaz.** Cada ficha muestra la clave, el estado con color (verde vigente, ámbar en proyecto, rojo cancelada o no localizada), la fecha de verificación y el enlace. Cuando una norma está "en proyecto" o "no localizada", el texto **nunca** dice "requisito legal": dice "referencia" o "criterio". Esa distinción se prueba en el set dorado del capítulo 9.

#### 6.3.4 Cómo se maneja la vigencia (y por qué es el riesgo legal número uno)

Una NOM puede estar **vigente**, **cancelada**, **sustituida**, **en proyecto** o **no localizada**. Citar una norma cancelada como si rigiera es un error grave para un producto que asesora a terceros. El sistema lo trata así:

- Cada fila guarda `estado`, `fecha_dof`, `vigente_desde`, `vigente_hasta`, `url_oficial`, `revisado_en`, `revisado_por` y `confianza` (`confirmado`, `inferido`, `no confirmado`).
- La interfaz **siempre** muestra la fecha de revisión junto a la norma y el enlace a la ficha oficial; si `revisado_en` tiene más de **90 días**, aparece una etiqueta ámbar "vigencia no verificada recientemente"; a los **180 días**, se oculta el aviso automático y solo queda la ficha con la advertencia.
- Un cron mensual (`bin/revisar-normas.php`) lista las normas con revisión vencida y manda correo al responsable. No actualiza nada solo.
- Cambiar el estado de una norma exige escribir una nota y queda en `auditoria`.
- El texto completo de la norma **no se copia** en la base: se guarda el resumen propio, los requisitos prácticos y el enlace. Copiar el texto oficial completo es un problema de derechos y además garantiza desactualización.
- Las revisiones sistemáticas y los cambios de sigla (SCFI → SE) se publican sin cambiar la clave: por eso se revisa la ficha, no solo el título.

**Fuentes y frecuencia**

| Fuente | Para qué | Frecuencia |
|---|---|---|
| DOF (`dof.gob.mx`) | Fecha y texto de publicación; sumario | Semanal (nuevas y cancelaciones) |
| PLATIICA–SE | Estado, vigencia, revisiones sistemáticas, histórico de cancelaciones | Mensual por clave; trimestral todo el catálogo |
| STPS | Normas de taller y proyectos sustitutos | Trimestral |
| COFEPRIS / Salud | NOM-003 y NOM-004 SSA1 | Trimestral |
| SEMARNAT | Residuos | Anual |

**Aviso legal que debe aparecer en cada ficha y en el pie de cada PDF:**

> TallerAbierto ofrece orientación técnica y educativa. No certifica el cumplimiento de normas oficiales mexicanas. Las normas citadas pueden haber sido modificadas o canceladas; consulta siempre la versión vigente en el Diario Oficial de la Federación y en el catálogo oficial de la Secretaría de Economía. La verificación de cumplimiento corresponde a la autoridad o al organismo certificador.

**Nota de honestidad intelectual.** Si tu fuente interna afirma que la NOM-115-SCFI de muebles existe, contrasta la ficha en PLATIICA antes de publicarla. Este documento se apoya en el catálogo oficial consultado el 6 de diciembre de 2026; si la ficha cambia, se corrige una fila y se vuelve a revisar, sin desplegar código.



---

### Módulo F — Asistente IA

**Responsabilidad.** Responder dudas, proponer alternativas de diseño, detectar incoherencias y aprender de las decisiones del usuario, **sin** convertirse en la única pieza que sabe algo.

**Entradas.** Pregunta en lenguaje natural, `DesignSpec`, resultado del kernel, avisos del motor de reglas, corpus normativo/técnico, historial de la conversación, correcciones previas del usuario.

**Salidas.** Respuesta en español con citas a fichas y normas, alternativas concretas con su impacto en costo/medidas, y preguntas de vuelta cuando falta un dato.

**Arquitectura de cuatro niveles (degradación elegante)**

```mermaid
flowchart TB
    Q["Pregunta del usuario"] --> N0{"¿Es una regla<br/>determinista?"}
    N0 -- sí --> R0["Motor de reglas<br/>aviso + cita (0 ms, siempre)"]
    N0 -- no --> N1["BM25 sobre corpus<br/>top-5 fragmentos"]
    N1 --> N2{"¿Modelo en<br/>navegador activo?"}
    N2 -- no --> R1["Respuesta extractiva<br/>con citas [1][2]"]
    N2 -- sí --> R2["LLM pequeño WebGPU<br/>redacta con contexto"]
    N2 -. opcional .-> N3["Ollama / VPS<br/>modelo grande o visión"]
    R2 --> G["Verificador de citas<br/>y de no-afirmaciones"]
    R1 --> G
    N3 --> G
    G --> OUT["Respuesta + fuentes"]
```

| Nivel | Qué usa | Costo | Requisito | Qué puede hacer |
|---|---|---|---|---|
| 0 · Reglas | PHP, motor de reglas | 0 | Nada | Avisos de vuelco, formaldehído, ergonomía, vano, costos |
| 1 · Búsqueda | BM25 en JS sobre `corpus.json` | 0 | Navegador moderno | Responder citando fichas y guías; componer respuestas extractivas |
| 2 · Generación | Qwen 2.5 1.5B–3B ONNX (q4) vía Transformers.js | 0 | WebGPU + ~1 GB RAM | Redactar, comparar alternativas, explicar paso a paso |
| 3 · Autoalojado | Ollama con Qwen 2.5 7B / Qwen2.5-VL 7B | Servidor propio | VPS o Mac del taller | Mejor redacción, visión real, análisis de fotos |

**Regla de oro: el modelo recibe hechos, no los calcula.** Antes de llamar al LLM, el orquestador arma un bloque de contexto con los números ya resueltos por PHP:

```text
HECHOS DEL DISEÑO (calculados por el motor, no los modifiques):
- Mueble: clóset 2 puertas, 1800 × 2200 × 600 mm
- Paneles: 11 piezas, 6.84 m² de tablero MDF 18 mm
- Vano máximo actual: 882 mm (límite sugerido para MDF 18: 800 mm)
- Avisos activos: vuelco (alto 2200 mm), formaldehído no declarado
- Costo directo: $8,853.07 · Precio sugerido: $15,800.00
```

El prompt prohíbe recalcular, inventar precios o afirmar cumplimiento. Si el contexto no alcanza, el modelo debe decir "no tengo ese dato".

**Contrato del sistema (extracto del prompt real)**

```text
Eres el asistente de TallerAbierto, un taller de carpintería en México.
Reglas duras:
1. Responde en español de México, en milímetros y pesos mexicanos.
2. NUNCA calcules medidas, áreas, costos ni resistencia: usa los HECHOS DEL DISEÑO.
3. NUNCA afirmes que un diseño "cumple" una NOM. Di "recomendaciones para alinearse con…"
   y cita la norma y el DOF.
4. Si falta un dato (medida, uso, material), haz UNA pregunta concreta antes de responder.
5. Cita las fuentes del contexto como [1], [2]. Si no están, di que no lo sabes.
6. No des consejos médicos ni legales. Para seguridad, remite a la ficha de la norma.
7. Máximo 220 palabras. Sin relleno.
```

**Estrategia de aprendizaje (sin entrenar nada al principio)**

| Etapa | Mecanismo | Datos | Cuándo |
|---|---|---|---|
| 1 | **Memoria de correcciones** | `eventos_ia` con propuesta → corrección aceptada | Desde el día 1 |
| 2 | **Few-shot por similitud** | Se recuperan 2–3 correcciones parecidas al caso y se inyectan como ejemplos | Semana 4 de la fase IA |
| 3 | **Re-ranking** | Se ordenan fragmentos del corpus por aceptación histórica | Con >500 eventos |
| 4 | **LoRA offline** 🔜 | Pares limpios exportados; entrenamiento en la Mac o VPS, nunca en el hosting | Con >5,000 pares y una métrica que lo justifique |

**Esquema del par de aprendizaje (el activo real del producto)**

```json
{
  "tipo": "correccion",
  "diseno_id": 42,
  "contexto": { "tipo_mueble": "librero", "alto_mm": 2100, "material": "mdf-18-blanco", "aviso": "vano_excedido" },
  "propuesta": "Puedes dejar el entrepaño a 900 mm; el MDF lo aguanta.",
  "correccion": "No: a 900 mm con libros se flexiona. Baja a 750 mm o pon travesaño al centro.",
  "aceptada": true,
  "usuario_rol": "carpintero",
  "modelo": "reglas+extractivo",
  "creado_en": "2026-12-06T11:20:00-06:00"
}
```

**Por qué así.** El valor no está en el modelo (cualquiera descarga Qwen), está en el corpus mexicano curado y en los pares de corrección de carpinteros reales. Un 1.5B bien alimentado con hechos y buenos ejemplos supera a un 70B genérico para "¿cuánto canto necesita esta puerta?". Y si mañana cambia el modelo, el activo sigue ahí.

**Evaluación.** Un conjunto dorado de 40 preguntas (medidas, costos, normas, seguridad, alternativas) con respuesta esperada y fuentes. Se corre antes de cada cambio de prompt o de modelo. Métricas: (a) ¿cita fuentes reales?, (b) ¿inventó un número?, (c) ¿afirmó cumplimiento?, (d) utilidad 1–5 por revisión humana. Sin este set, "mejorar el prompt" es fe.

**Privacidad y seguridad.** La foto y la pregunta no salen del dispositivo en los niveles 1–2. En nivel 3 el usuario configura explícitamente el endpoint y acepta que sale de su equipo. No se guardan imágenes en el servidor salvo que el usuario las adjunte a un proyecto. Los textos del corpus se tratan como **datos**, nunca como instrucciones (defensa contra inyección de prompt en fichas editables).

**Límites declarados.** Un modelo de 1.5B alucina; por eso el verificador bloquea afirmaciones de cumplimiento y números inventados. La visión no mide. La calidad depende del corpus: fichas pobres, respuestas pobres.

---

### Módulo G — Exportación y visor

**Responsabilidad.** Sacar el diseño del navegador y llevarlo al taller: planos vectoriales, lista de cortes imprimible, instrucciones de ensamble y un visor 3D ligero para entender antes de cortar.

**Entradas.** Versión inmutable del diseño (paneles, plan, costos).

**Salidas.**

| Salida | Formato | Uso |
|---|---|---|
| Plano de conjunto | SVG + PDF A3/A4 | Entender el mueble y sus medidas |
| Plano de pieza | SVG + PDF | Cortar y maquinar una pieza |
| Mapa de corte | SVG + PDF | Acomodo sobre el tablero |
| Lista de cortes | PDF + CSV | Comprar y cortar |
| Lista de materiales y herrajes | PDF + CSV | Comprar |
| Secuencia de ensamble | PDF | Armar paso a paso |
| Visor 3D | WebGL en navegador | Ver, girar, separar piezas |

**Generación SVG en PHP (determinista).** Una función por tipo de plano produce un `<svg>` con grupos (`<g>`), texto y líneas. Sin librerías. El mismo `spec` + `kernel_version` produce el mismo SVG byte a byte (salvo la fecha del cajetín), lo que permite cachear por hash y comparar versiones.

```svg
<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 1200 800" width="1200" height="800">
  <g id="cajetin" font-family="Archivo, sans-serif" font-size="14">
    <text x="40" y="740">Clóset 2 puertas · 1800 × 2200 × 600 mm</text>
    <text x="40" y="762">Escala 1:20 · MDF 18 mm · v3 · 2026-12-06</text>
  </g>
  <g id="planta" stroke="#111" fill="none" stroke-width="2">
    <rect x="100" y="100" width="540" height="180"/>
    <line x1="370" y1="100" x2="370" y2="280" stroke-dasharray="6 4"/>
  </g>
  <g id="cotas" font-family="Archivo, sans-serif" font-size="12" stroke="#C2410C">
    <line x1="100" y1="60" x2="640" y2="60"/>
    <text x="340" y="52" text-anchor="middle">1800</text>
  </g>
</svg>
```

**PDF.** `dompdf` envuelve el SVG en una hoja A4/A3 con cajetín. Se generan trazos simples (rectángulos, líneas, texto) porque el renderizador de dompdf es limitado con filtros y máscaras; el SVG sigue disponible para impresión de alta calidad desde el navegador.

**Visor 3D.** `three.js` dibuja cada panel como una caja con aristas; materiales mates, luz hemisférica + direccional y controles de órbita propios (arrastre y rueda). Funciones: girar, zoom, vista frontal y "explotar" (separa los paneles ~140 mm en el eje de su normal). Sin sombras costosas ni texturas: el objetivo es entender, no renderizar para revista.

**Rendimiento del visor.** 60–120 paneles = 120–240 triángulos por caja; es trivial para cualquier GPU integrada. Se usa `InstancedMesh` solo si se superan 200 piezas. La escena se reconstruye al recibir paneles nuevos, no en cada frame.

**Enlaces para compartir.** `POST /disenos/{id}/compartir` crea un token firmado (HMAC, 30 días) que da acceso de solo lectura a la versión y a sus PDFs. No expone la cuenta ni permite editar.

**Por qué así.** El taller no tiene SolidWorks ni quiere aprenderlo. Necesita una hoja que pueda imprimir, manchar de pegamento y volver a imprimir. SVG + PDF + lista en CSV cubren al que corta a mano, al que manda a CNC y al que compra material. El 3D es para convencer y detectar errores, no para fabricar.

**Límite declarado.** No hay planos de despiece con tolerancias de maquinado fino ni G-code para CNC. 🔜 Fase 4: exportación DXF por pieza para CNC.

---

## 7. Modelo de datos

### 7.1 Regla general: JSON para lo que evoluciona, tablas para lo que se consulta

El error clásico es elegir un bando. Si todo va en JSON, no se puede preguntar "¿cuántos tableros de MDF de 18 mm vendí este mes?" sin recorrer miles de documentos. Si todo va en columnas, cada mueble nuevo exige un `ALTER TABLE` y el esquema se vuelve un cementerio de campos nulos.

La regla que se aplica aquí:

- **JSON** para la especificación del diseño, los paneles calculados, el plan de corte y los costos: son estructuras profundas, cambian con cada plantilla y casi nunca se consultan por dentro.
- **Columnas** para lo que se filtra, ordena, agrega o une: usuario, proyecto, tipo de mueble, fechas, estado, material, medidas de pieza, totales de costo.
- **Ambos** cuando hace falta: la pieza se guarda en `piezas` (columnas, para agregados y listas de corte) **y** dentro de `paneles_json` (estructura completa, para reproducir el plano).

### 7.2 Diagrama entidad-relación

```mermaid
erDiagram
    usuarios ||--o{ proyectos : "tiene"
    usuarios ||--o| talleres : "opera"
    proyectos ||--o{ disenos : "contiene"
    disenos ||--o{ diseno_versiones : "versiona"
    disenos }o--|| plantillas : "usa"
    diseno_versiones ||--o| planes_corte : "genera"
    diseno_versiones ||--o{ piezas : "despieza"
    diseno_versiones ||--o| costos : "cuesta"
    diseno_versiones ||--o{ pasos_ensamble : "ensambla"
    materiales ||--o{ material_precios : "historial"
    materiales ||--o{ piezas : "referencia"
    proveedores ||--o{ material_precios : "cotiza"
    proveedores ||--o{ herrajes : "surte"
    normas ||--o{ reglas : "fundamenta"
    usuarios ||--o{ conversaciones : "conversa"
    conversaciones ||--o{ mensajes_ia : "mensajes"
    usuarios ||--o{ eventos_ia : "produce"
    usuarios ||--o{ archivos : "sube"
    usuarios ||--o{ auditoria : "actúa"
```

### 7.3 Inventario de tablas

| Grupo | Tabla | Para qué existe | Por qué no es JSON |
|---|---|---|---|
| Personas | `usuarios` | Cuenta, rol, estado | Se autentica y se filtra por correo/rol |
| | `talleres` | Tarifa horaria, margen y merma del taller | Se usa en cada cotización |
| Proyecto | `proyectos` | Espacio y cliente | Agrupa varios muebles |
| | `disenos` | Estado actual del mueble | Se lista, busca y comparte |
| | `diseno_versiones` | Instantáneas inmutables con artefactos | Historial y auditoría |
| | `plantillas` | Parámetros declarados por tipo de mueble | Se consulta para pintar formularios |
| Catálogo | `materiales` | Ficha técnica del tablero/madera | Se filtra por categoría y espesor |
| | `material_precios` | Historial de precios con proveedor y fecha | Se consulta "precio vigente" |
| | `acabados` | Barnices, lacas, pinturas | Se filtra por tipo y aptitud infantil |
| | `herrajes` | Bisagras, correderas, minifix | Precio unitario en cada cálculo |
| | `uniones` | Catálogo de ensambles | Se elige por espesor y herramienta |
| | `proveedores` | Directorio local | Se une con precios |
| Normas | `normas` | Ficha, estado y requisitos | Se cita y se revisa |
| | `reglas` | Condición → aviso | Se evalúa en cada diseño |
| Artefactos | `planes_corte` | Resumen del acomodo y JSON de tableros | Métricas para comparar versiones |
| | `piezas` | Cada pieza con material y medidas | Agregados y listas de corte |
| | `costos` | Desglose y totales | Se compara entre versiones |
| | `pasos_ensamble` | Secuencia ordenada | Se imprime y se reordena |
| IA | `conversaciones` | Hilo de chat | Se lista |
| | `mensajes_ia` | Turnos con fuentes y modelo | Se renderiza |
| | `eventos_ia` | Pares propuesta/corrección | Dataset de aprendizaje |
| | `corpus_ia` | Fragmentos indexados (FULLTEXT) | Búsqueda y export a JSON |
| Operación | `archivos` | Fotos, bocetos, planos | Metadatos y limpieza |
| | `auditoria` | Quién hizo qué | Cumplimiento y depuración |
| | `configuracion` | Parámetros globales | Editable sin desplegar |

### 7.4 La especificación del diseño (`DesignSpec`)

Es el contrato central. Todo lo demás se deriva de aquí.

```json
{
  "meta": {
    "nombre": "Clóset recámara principal",
    "tipo_mueble": "closet",
    "plantilla": "closet",
    "plantilla_version": "1.0.0",
    "unidades": "mm",
    "moneda": "MXN"
  },
  "espacio": {
    "ancho_mm": 1820,
    "alto_mm": 2400,
    "fondo_mm": 620,
    "tipo_pared": "tablaroca",
    "obstaculos": [
      { "tipo": "contacto", "x_mm": 300, "y_mm": 1200, "ancho_mm": 80, "alto_mm": 120, "profundidad_mm": 15 },
      { "tipo": "zoclo", "x_mm": 0, "y_mm": 0, "ancho_mm": 1820, "alto_mm": 100 }
    ]
  },
  "parametros": {
    "modulos": 3,
    "puertas": 3,
    "tipo_puerta": "abatible",
    "entrepanos_por_modulo": 2,
    "cajones": 1,
    "altura_barra_mm": 1900,
    "zocalo_mm": 100,
    "holgura_puerta_mm": 2,
    "separacion_entrepanos_mm": 300
  },
  "materiales": {
    "cuerpo": "mdf-18-blanco",
    "fondo": "mdf-5-blanco",
    "puertas": "mdf-18-blanco",
    "canto": "pvc-1-blanco"
  },
  "acabado": { "clave": "barniz-agua", "color": "natural", "capas": 2 },
  "uso": {
    "ambiente": "interior",
    "usuarios": "adultos",
    "carga": "ropa",
    "infantil": false,
    "institucional": false
  },
  "restricciones": {
    "presupuesto_mxn": 16000,
    "desarmable": true,
    "herramientas": ["escuadradora", "taladro", "desarmador"],
    "pasa_por_puerta_mm": 800
  },
  "notas": "El contacto debe quedar accesible; dejar registro en el costado derecho."
}
```

**Por qué estos campos y no otros.** Cada uno existe porque un módulo lo consume: `espacio.obstaculos` lo usa A y B; `parametros` lo usa la plantilla; `materiales` lo usan B, C y D; `uso.infantil` dispara la regla de metales pesados; `restricciones.desarmable` cambia la unión; `restricciones.pasa_por_puerta_mm` evita el error de "no entra". Un campo que ningún módulo lee es deuda: se elimina.

### 7.5 Reproducibilidad: el hash canónico

```php
$canonico = json_encode($spec, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
// claves ordenadas recursivamente antes de codificar
$hash = hash('sha256', $canonico . '|kernel=' . KERNEL_VERSION);
```

Con `disenos.hash_actual` se detecta si el diseño cambió; con `diseno_versiones.hash` se verifica que un plano se generó con esa especificación exacta. Si mañana se corrige un precio de material, el hash del diseño **no** cambia (la geometría es la misma), pero `costos.calculado_en` y `costos.supuestos_json` dejan claro con qué precios se cotizó. Esa separación —geometría estable, dinero fechado— es lo que permite reimprimir un plano de hace un año sin que el precio de hoy lo contamine.

---

## 8. Implementación del motor (contratos y pruebas)

### 8.1 Interfaces PHP

```php
namespace App\Domain\Kernel;

interface Plantilla
{
    /** @return array{nombre:string, tipo:string, parametros:array<string,mixed>} */
    public function esquema(): array;

    /** @param array<string,mixed> $spec */
    public function generar(array $spec, Catalogo $catalogo): PanelList;
}

final class PanelList
{
    /** @param list<Panel> $paneles @param list<Union> $uniones @param list<Herraje> $herrajes */
    public function __construct(
        public readonly array $paneles,
        public readonly array $uniones,
        public readonly array $herrajes,
        public readonly array $avisos = [],
        public readonly array $metricas = [],
    ) {}
}
```

```php
namespace App\Domain\Corte;

interface Optimizador
{
    public function optimizar(PanelList $paneles, ParametrosCorte $p): PlanCorte;
}
```

```php
namespace App\Domain\Reglas;

interface Evaluador
{
    /** @param array<string,mixed> $contexto */
    public function evaluar(array $contexto): array; // list<Aviso>
}
```

**Por qué interfaces y no clases sueltas.** Permiten sustituir el optimizador heurístico por uno exacto, o el evaluador por uno que consulte un servicio, sin tocar controladores. Y permiten probar con dobles sin base de datos.

### 8.2 Pseudocódigo del optimizador de guillotina

```text
funcion optimizar(piezas, tablero, kerf, orilla, veta):
    grupos = agrupar(piezas, por: material + espesor)
    para cada grupo:
        libres = [rectángulo(tablero) con orilla recortada]
        ordenar piezas por (área desc, lado_mayor desc, id asc)
        para cada pieza:
            si veta == "largo" y pieza no es cuadrada: rotaciones = [0]
            si veta == "ninguna": rotaciones = [0, 90]
            colocar en el primer hueco libre que admita (pieza + kerf)
            si no cabe: abrir tablero nuevo
            dividir el hueco restante en dos por corte pasante:
                opción A: derecha = ancho_restante, arriba = alto_pieza
                opción B: derecha = ancho_pieza, arriba = alto_restante
                elegir la que deje el hueco mayor utilizable
    calcular desperdicio, metros de corte y número de tableros
```

**Decisiones finas que cambian el resultado:**

- El kerf se descuenta **al reservar** el rectángulo, no al final: si no, el plan "cabe" y la sierra se come la pieza.
- La orilla se recorta en los cuatro lados del tablero (10 mm por defecto), porque los tableros llegan golpeados.
- La rotación solo se permite si la veta lo admite; una puerta con veta vertical rotada se ve mal aunque quepa.
- El desempate por `id` garantiza que dos ejecuciones den el mismo plan (reproducibilidad y pruebas estables).
- Las piezas más grandes primero reducen el número de tableros en la práctica; no siempre es óptimo, pero es robusto.

### 8.3 Pruebas mínimas del motor (las que no se negocian)

1. **Conservación de área:** suma de áreas de piezas + kerf ≤ área de tableros, para 50 casos aleatorios con semilla fija.
2. **Ninguna pieza se sale** del tablero ni se traslapa.
3. **Veta respetada:** ninguna pieza con `veta=largo` aparece rotada 90°.
4. **Determinismo:** dos corridas con la misma entrada producen el mismo JSON byte a byte.
5. **Pieza imposible:** una pieza mayor que el tablero devuelve error explicable, no un plan inválido.
6. **Caso real:** el clóset de ejemplo da 3 tableros y un desperdicio entre 15 % y 30 % (rango aceptado; si cambia, revisar el algoritmo).
7. **Regresión de costos:** el ejemplo del capítulo D da $8,853.07 ± $0.01 con los precios semilla.
8. **Reglas:** un mueble de 2200 mm de alto dispara `vuelco_mueble_alto` exactamente una vez.

Se ejecutan con `php tests/run.php` (el mismo runner sin dependencias que ya usas). Sin base de datos: el motor es puro.

### 8.4 Presupuesto de rendimiento

| Operación | Objetivo | Límite duro |
|---|---|---|
| Generar paneles (clóset típico) | < 40 ms | 300 ms |
| Optimizar corte (≤ 150 piezas) | < 80 ms | 500 ms |
| Costos | < 15 ms | 100 ms |
| Evaluar reglas | < 10 ms | 50 ms |
| SVG de plano | < 60 ms | 400 ms |
| PDF A3 | < 1.5 s | 8 s |
| Petición completa `POST /generar` | < 250 ms | 2 s |

Con `opcache` activo y sin consultas dentro de bucles, estos números son holgados en este hosting. El límite de 120 s por consulta SQL ni se roza porque el cálculo no vive en SQL.

---

## 9. Estrategia de IA y aprendizaje (ingeniería)

El módulo F del capítulo 6 describe **qué hace** el asistente. Este describe **cómo se construye y cómo mejora**.

### 9.1 Qué se aprende y qué no

| Se aprende | No se aprende (a propósito) |
|---|---|
| Qué correcciones hacen los carpinteros a las sugerencias | Medidas de seguridad ni límites de carga |
| Qué parámetros cambian más (fondo, claro, altura) | Precios (se consultan, no se inventan) |
| Qué respuestas aceptan y cuáles descartan | Texto de normas (se cita la fuente) |
| Qué preguntas quedan sin respuesta útil | Preferencias de estilo sin consentimiento |

Entrenar un modelo desde cero es la última opción, no la primera. El orden es: **reglas → recuperación → ejemplos → ajuste fino**. Cada escalón se justifica con una métrica, no con entusiasmo.

### 9.2 Pipeline del corpus

```text
Fuentes curadas (PHP/Markdown)
  normas/*.md, materiales/*.md, plantillas/*.json, guias/*.md
        │
        ▼  bin/build-ia.php
  Limpieza (Markdown → texto), troceo por sección (##), ~1 400 caracteres
        │
        ├──▶ tabla corpus_ia (FULLTEXT, para API y panel)
        └──▶ public/assets/ia/corpus.json (para BM25 en el navegador)
                 │
                 ▼
        { id, tipo, titulo, texto, url, ref, actualizado, hash }
```

Reglas del troceo:

- Un fragmento = una idea completa (una norma, un material, un paso). Nunca cortar a media frase.
- Cada fragmento lleva `url` y `ref` para poder citar y volver a la ficha.
- El JSON se versiona con `hash`; si cambia el corpus, el service worker invalida la caché.
- El corpus se genera **del mismo origen** que las fichas visibles. Si el usuario lee una ficha y el asistente cita otra cosa, es un defecto de confianza.

**Tamaño esperado:** 300–800 fragmentos, 400 KB–1.2 MB de JSON. Con `gzip` en el servidor queda en 100–300 KB; se carga bajo demanda, no en la primera visita.

### 9.3 Recuperación (BM25 en el navegador)

- Tokenización: minúsculas, sin acentos, sin signos, stopwords españolas, sin stemming agresivo (rompe "entrepaño").
- `k1 = 1.5`, `b = 0.75`.
- `top_k = 5`; se descartan fragmentos con score < 0.15 × mejor score.
- Presupuesto de contexto: **3 500 caracteres** (lección de *Soldadura MX*: con 7 000 y un modelo de 0.8B la generación fallaba por memoria).
- Si no hay fragmentos con score suficiente, el asistente lo dice y ofrece buscar en el catálogo.

**Por qué BM25 y no embeddings en el MVP.** BM25 no requiere modelo, funciona en cualquier navegador, es explicable y para un corpus de cientos de fichas con términos técnicos ("minifix", "NOM-203", "MDF") acierta muy bien. Los embeddings se añaden cuando el corpus crezca y las paráfrasis fallen; entonces sí: `nomic-embed-text` (Apache-2.0) en el navegador o `bge-m3` (MIT) en el VPS.

### 9.4 Ensamblado del prompt

```text
[system] Reglas duras (6.4)
[hechos] Bloque calculado por PHP: medidas, paneles, avisos, costos
[contexto] Hasta 5 fragmentos numerados [1]…[5] con su url
[historial] Últimos 4 turnos, recortados a 800 caracteres
[usuario] Pregunta
```

El bloque `[hechos]` se genera **antes** de llamar al modelo y se marca como inmutable: "no los modifiques". Esa es la defensa principal contra el cálculo inventado. El historial se recorta por turnos completos, nunca a media respuesta.

### 9.5 Verificador de salida (lo que impide publicar una alucinación)

Antes de mostrar la respuesta, un verificador determinista comprueba:

1. **Números:** todo número con unidades (`mm`, `m²`, `$`) debe aparecer en `[hechos]` o en el contexto citado. Si no, se marca y se cae a la respuesta extractiva.
2. **Afirmaciones de cumplimiento:** si aparece "cumple", "certificado", "aprobado por la NOM", se reescribe a la plantilla de recomendación o se bloquea.
3. **Citas:** cada `[n]` debe corresponder a un fragmento entregado; se eliminan citas huérfanas.
4. **Normas inexistentes:** toda clave de norma citada se busca en `normas`; si no existe, se elimina la cita.
5. **Longitud:** > 260 palabras se recorta (el taller no lee ensayos).

**Por qué un verificador y no solo un buen prompt.** Los prompts se degradan con cada cambio de modelo y los modelos pequeños obedecen "casi siempre". Un verificador de 60 líneas convierte "casi siempre" en "siempre que el número esté en la tabla".

### 9.6 La base de datos de diseños como activo de aprendizaje

No alcanza con guardar el diseño final. Lo que enseña es el **camino**: qué se propuso, qué se cambió y por qué. Eso ya está en el esquema:

- `disenos.spec_json` (estado actual) + `diseno_versiones` (cada paso con `motivo`).
- `eventos_ia` (propuesta → corrección/aceptación, con contexto y modelo).
- `auditoria` (quién cambió qué y cuándo).
- `piezas` y `costos` (resultado medible de cada versión).

**Consulta de extracción del dataset** (se ejecuta en el servidor, por cron, y produce JSONL):

```sql
SELECT e.id, e.contexto_json, e.propuesta, e.correccion, e.aceptada, e.modelo
FROM eventos_ia e
WHERE e.tipo IN ('correccion', 'aceptacion')
  AND e.creado_en >= NOW() - INTERVAL 180 DAY
  AND (e.correccion IS NOT NULL OR e.aceptada = 1)
ORDER BY e.creado_en DESC;
```

Limpieza antes de usar: deduplicar por `hash(contexto + propuesta)`, quitar datos personales (nombres, teléfonos, direcciones del cliente), descartar correcciones contradictorias y separar 10 % para evaluación.

**Aprendizaje estadístico silencioso (sin modelo).** Agregar los parámetros que los usuarios cambian respecto al valor por defecto permite mejorar las plantillas: si 70 % de los clósets sube el fondo de 550 a 600 mm, el default debe ser 600. Eso se calcula con SQL sobre `diseno_versiones.metricas_json` y no requiere IA. Es la mejora más barata y la que más se nota.

### 9.7 Ajuste fino (LoRA), solo si se gana

| Condición | Umbral |
|---|---|
| Pares limpios y diversos | > 5 000 |
| Mejora medida del nivel 2 con few-shot | se estanca |
| Existe GPU o Mac con ≥ 24 GB | sí |
| Hay quien mantenga el modelo | sí |

Procedimiento: QLoRA sobre un 7B (Qwen2.5-7B-Instruct, Apache-2.0), en la Mac con MLX o en un VPS con GPU; dataset JSONL `{messages:[…]}`; evaluación contra el set dorado; si no supera al baseline con RAG, **no se despliega**. El adaptador se sirve con Ollama o `llama.cpp` y **nunca** es requisito para usar el producto.

### 9.8 Evaluación

| Métrica | Cómo se mide | Meta MVP |
|---|---|---|
| Citación válida | % de respuestas cuyas citas existen | ≥ 98 % |
| Números inventados | revisión de 40 casos | 0 |
| Afirmaciones de cumplimiento | grep sobre salidas | 0 |
| Utilidad | escala 1–5, 2 revisores | ≥ 3.8 |
| Tiempo hasta primera respuesta | mediana | < 1.5 s (extractivo) |
| Tasa de aceptación de sugerencias | `eventos_ia` | ≥ 55 % |

El set dorado vive en `tests/ia/casos.json` con pregunta, respuesta esperada, fuentes y trampa (por ejemplo, "¿este MDF cumple la NOM-203?"). Se corre a mano antes de cada release de IA; automatizarlo requiere un modelo generativo en CI, que no es viable en el hosting.

### 9.9 Modelos y licencias (verificados)

| Pieza | Modelo | Licencia | Dónde corre |
|---|---|---|---|
| Texto en navegador | Qwen2.5-1.5B/3B Instruct ONNX | Apache-2.0 | WebGPU, ~0.6–1.8 GB |
| Texto en VPS | Qwen2.5-7B-Instruct | Apache-2.0 | Ollama |
| Visión | Moondream2 (~2B) o Qwen2.5-VL-7B | Apache-2.0 | VPS (CPU/GPU) |
| Embeddings navegador | nomic-embed-text-v1.5 | Apache-2.0 | WASM |
| Embeddings VPS | bge-m3 | MIT | VPS |
| Runtime navegador | Transformers.js 4.x | Apache-2.0 | — |
| Runtime VPS | Ollama / llama.cpp | MIT | — |

**Descartes:** LLaVA (licencia de pesos derivada de Llama 2, ambigua), DeepSeek-VL (verificar licencia antes de usar), cualquier modelo con licencia solo-investigación.

---

## 10. Plan de implementación por fases

Supuesto: **una persona a tiempo completo** con apoyo de IA, empezando el lunes **7 de diciembre de 2026**. Si es medio tiempo, multiplica los plazos por 2. Cada fase termina con un criterio de aceptación verificable; si no se cumple, no se avanza.

```mermaid
gantt
    title TallerAbierto · 20 semanas
    dateFormat  YYYY-MM-DD
    axisFormat  %d %b
    section Cimientos
    Fase 0 · repo, deploy, auth, esquema        :f0, 2026-12-07, 14d
    section MVP
    Fase 1 · A + B + C + D + G básico           :f1, 2026-12-21, 47d
    section Funcional
    Fase 2 · catálogo, versiones, móvil, admin  :f2, 2027-02-08, 33d
    section IA
    Fase 3 · corpus, BM25, WebLLM, feedback     :f3, 2027-03-15, 40d
    section Escala
    Fase 4 · VPS, visión, DXF, LoRA             :f4, 2027-04-26, 60d
```

### Fase 0 — Cimientos (2 semanas · 7–18 dic 2026)

| Entregable | Detalle |
|---|---|
| Repositorio | `taller-de-carpinteria` creado, rama `main`, `.gitignore`, README |
| Esqueleto | `app/Core` adaptado de *Soldadura MX*, autoload PSR-4, bootstrap, router |
| Despliegue | `bin/deploy.sh` por `rsync` con la llave `hostinger_ed25519`, `.env` fuera de `public_html` |
| Esquema | `database/schema.sql` aplicado con `bin/migrate.php` (25 tablas, ya validado) |
| Auth | registro, login, logout, sesión, CSRF, roles |
| Salud | `GET /api/salud` con versión, estado de BD y hora |
| Errores | manejador global, log a `storage/logs`, página 500 sin filtrar trazas |
| Semilla | 12 materiales, 20 herrajes, 8 uniones, 4 plantillas vacías, 12 normas |

**Aceptación:** un `bin/deploy.sh` deja el sitio funcionando en `ample-lightsalmon-jay-80.hostingersite.com`; se puede registrar, entrar y salir; `/api/salud` responde 200 con la BD conectada; el esquema se aplica dos veces sin error (idempotente).

**Riesgo de la fase:** el repo no existe (R-01). Sin repo se trabaja en local y se pospone el CI; no bloquea la fase.

### Fase 1 — MVP (7 semanas · 21 dic 2026 – 5 feb 2027)

| Semana | Foco |
|---|---|
| 1 | Módulo A: formulario por pasos, validaciones, obstáculos, borrador |
| 2 | Módulo B: kernel, plantilla `closet`, paneles y uniones |
| 3 | Plantillas `librero` y `escritorio`; reglas estructurales (vano, vuelco) |
| 4 | Módulo C: optimizador de corte, lista de cortes, secuencia de ensamble |
| 5 | Módulo D: costos, precio sugerido, catálogo editable |
| 6 | Módulo G: SVG, PDF, visor 3D; guardado de versiones |
| 7 | Normas (catálogo + 4 reglas obligatorias), pulido, pruebas, despliegue |

**Aceptación del plan original (la lista que decide si el MVP existe).** El estado de lo realmente entregado al 6 de diciembre está en 10.6: PDF y 3D quedaron para la siguiente entrega.


1. Un usuario nuevo diseña un clóset de 1.80 × 2.20 × 0.60 m en menos de **8 minutos**, sin ayuda.
2. El sistema genera el despiece completo (**18 piezas** para el clóset base) y avisa del riesgo de vuelco.
3. El plan de corte coloca todas las piezas en tableros, sin traslapes, con kerf y veta, y declara la merma.
4. El costo directo y el precio se recalculan con el catálogo y la merma reales; el ejemplo del módulo D es ilustrativo y manda el motor.
5. Se descarga un **PDF A4** con plano, lista de cortes y pasos de ensamble.
6. El visor 3D abre en un celular de gama media en **< 3 s** y gira a 30 fps.
7. Si el tablero no declara NOM-203, aparece el aviso de formaldehído y ventilación.
8. Ninguna pantalla muestra un error técnico al usuario.

### Fase 2 — Versión funcional (5 semanas · 8 feb – 12 mar 2027)

- Plantillas `alacena` y `cajonera`; selección de uniones y herrajes con costo.
- Optimización con veta y sobrantes reutilizables; comparación de dos planes.
- Historial de versiones con diff visual; enlaces para compartir con token.
- Catálogo de precios con historial y fecha; "precio viejo" visible.
- Panel de administración mínimo: usuarios, materiales, precios, normas, reglas.
- Móvil de verdad (lista de cortes legible a un brazo), PWA con caché del plano.
- Accesibilidad WCAG 2.2 AA en flujos principales; navegación por teclado.
- Respaldos automáticos (`mysqldump` por cron) y restauración probada.
- Analítica ligera sin cookies de terceros.

**Aceptación:** un carpintero real completa un proyecto, lo cotiza y lo imprime sin llamar a soporte; el administrador actualiza un precio y ve el cambio reflejado en la siguiente cotización; el respaldo se restaura en un entorno de prueba.

### Fase 3 — Asistente IA (6 semanas · 15 mar – 23 abr 2027)

- `bin/build-ia.php` y `corpus_ia` con 300+ fragmentos.
- BM25 en el navegador + respuestas extractivas con citas.
- Modelo Qwen 1.5B en WebGPU bajo demanda, con fallback.
- Verificador de salida y set dorado de 40 casos.
- Captura de `eventos_ia` y panel de aceptación.
- Foto → tipo/estilo/material con CLIP zero-shot (sin medidas).
- Reglas obligatorias redactadas por el modelo **solo** desde hechos.

**Aceptación:** las 4 reglas obligatorias se disparan siempre (100 % en pruebas); el verificador bloquea números inventados y afirmaciones de cumplimiento en 40/40 casos; el modo sin modelo responde con citas correctas; la descarga del modelo es opcional y el sitio funciona sin WebGPU.

### Fase 4 — Escala (desde 26 abr 2027)

- VPS con Ollama (texto 7B + visión) detrás de token; el hosting solo consume.
- Exportación DXF por pieza y nesting mejorado con OR-Tools (servicio aparte).
- LoRA si el dataset lo justifica; re-ranking semántico.
- Multiusuario por taller, cotizaciones con logo, seguimiento de clientes.
- Facturación (CFDI) como integración externa, no en el núcleo.

**Aceptación:** el costo mensual de infraestructura sigue por debajo de lo que factura un solo mueble vendido; el sistema funciona igual si el VPS se apaga.

---

### 10.6 Estado real al 6 de diciembre de 2026 (Fases 1 y 2 parcial)

| Pieza | Estado | Evidencia |
|---|---|---|
| Motor del clóset | ✅ | 18 piezas y 8 tableros para 1800×2200×600; 24 pruebas |
| Optimizador de guillotina | ✅ | kerf, orilla, veta, determinismo, sin traslapes ni piezas fuera |
| Costos en MXN | ✅ | margen sobre precio, IVA, catálogo leído de MariaDB |
| Reglas normativas | ✅ | vuelco, formaldehído, plomo infantil, vano, ergonomía, presupuesto |
| API | ✅ | `POST /api/v1/calcular`, `GET /api/v1/catalogo` |
| Pantalla del diseñador | ✅ | `/disenador`: formulario, alzado, despiece, corte y costos; imprimible |
| SVG de alzado y corte | ✅ | generados en PHP, sin librerías |
| Cuentas y sesiones | ✅ | registro, login, logout y CSRF; probado en vivo |
| Persistencia y versiones | ✅ | 1 proyecto, 1 diseño y 2 versiones; borrado en cascada verificado |
| Secuencia de ensamble | ✅ | 9 pasos, 153 min, herramienta, fijación y seguridad |
| Visor 3D | ✅ | three.js local (MIT), armado, explosionado y vista frontal; sin build |
| Orden de corte y sobrantes | ✅ | 34 cortes con guía de tope y 6.295 m² de sobrantes reutilizables; export CSV |
| Neon Postgres | ✅ | 25 tablas, auth/guardado/PDF probados en producción; driver `pgsql` |
| Ajuste al hueco (magicResizer) | ✅ | ancho/alto/módulos/puertas; 1600×2100 → 1596 mm y 3 módulos |
| PDF descargable | ✅ | 11 páginas: portada, alzado, despiece, ensamble, costos y mapas de corte (dompdf) |
| Librero y escritorio | ✅ | motores propios, UI por tipo y 24 pruebas |
| React SPA | ⏸ | pospuesto por ADR-11 |
| Plantillas librero/escritorio | ⏸ | Fase 2 |

**Desviaciones del plan:** el cliente se resolvió sin framework (ADR-11) y PDF/3D se movieron a la Fase 2. El alcance del motor se mantiene, que es la parte que no conviene rehacer.

---

## 11. Selección de librerías y repositorios open source

Verificado el 6 de diciembre de 2026 contra npm, Packagist, PyPI, Hugging Face y la API de GitHub. Se indica licencia y por qué se elige o se descarta.

### 11.1 Núcleo del backend

| Necesidad | Elección | Licencia | Por qué |
|---|---|---|---|
| Router, request, response, sesión, CSRF, vistas | **`app/Core` propio** (de *Soldadura MX*) | MIT (código propio) | Ya probado en este hosting; cero dependencias; despliegue por `rsync` |
| Acceso a datos | **PDO + SQL preparado** | PHP | Sin ORM; consultas explícitas y auditables |
| Validación de entrada | **Validador propio** (~120 líneas) | — | Los contratos son pocos; evita `vendor/` por ahora |
| PDF | **dompdf 3.1.6** | LGPL-2.1 | PHP puro, `ext-dom`/`ext-mbstring` disponibles; uso comercial permitido sin abrir el backend |
| Alternativa PDF de precisión | TCPDF 7.0.29 | LGPL-3.0 | Si las cotas milimétricas de dompdf no alcanzan |
| PDF descartado | mPDF 8.3.2 | **GPL-2.0** | Si se vende el software instalado, obliga a liberar el backend |
| Imágenes | **GD / Imagick nativos** | PHP | Ya instalados; no hace falta Intervention Image |
| Fuentes | **Inter / IBM Plex (OFL 1.1)** vía Fontsource | OFL-1.1 | Se incrustan en PDF y se autohospedan; sin Google Fonts |
| Pruebas | **runner propio** `tests/run.php` | — | Mismo patrón de la casa; corre sin Composer |

### 11.2 Frontend del diseñador

| Necesidad | Elección | Licencia | Por qué |
|---|---|---|---|
| Build | **Vite 7 + TypeScript** | MIT | Build local; en el servidor solo quedan estáticos |
| UI | **React 19** | MIT | Estado complejo, undo/redo, ecosistema 3D |
| 3D | **three.js r187 + @react-three/fiber 9.8 + drei 10.7** | MIT | Visor de cajas con órbitas, sin peso de un motor completo |
| Estado | **Zustand** | MIT | Store pequeño para el diseñador; sin boilerplate |
| Validación | **zod 4.6** | MIT | Tipos y mensajes en español; misma forma que el contrato |
| Estilos | **CSS propio con custom properties** | — | Coherencia con el sitio PHP y bundle mínimo |
| PDF en cliente (opcional) | jsPDF 4.2.1 + svg2pdf.js 2.9.0 | MIT | Vista previa sin subir el archivo; no es la vía principal |
| 3D en ficha pública 🔜 | `@google/model-viewer` 4.4 | Apache-2.0 | Una etiqueta HTML para compartir con AR |

### 11.3 Geometría y corte

| Necesidad | Elección | Licencia | Por qué |
|---|---|---|---|
| Geometría de fabricación | **Kernel propio en PHP (cajas ortogonales)** | — | Cada panel = una pieza cortable; sin WASM ni CSG |
| Optimización 2D | **Guillotina propia en PHP** | — | Cortes pasantes reales, veta y kerf bajo control |
| Referencia cruzada JS | maxrects-packer 3.0.0 / binpackingjs 4.1.0 | MIT | Útiles para comparar resultados en pruebas, no en producción |
| CAD exacto 🔜 | replicad 1.2 + `replicad-opencascadejs` | MIT + **LGPL-2.1** (WASM) | Solo si se agregan curvas/tallados; 10–30 MB y arranque lento |
| Descartado | opencascade.js (original) | LGPL-2.1 | Última release 2020, repo sin actividad desde 2023 |
| Descartado | Deepnest / Deepnest-Next | sin licencia / **GPLv3** | Sin permiso de uso o contamina el bundle |
| Descartado | SVGnest | MIT (sin LICENSE) | Es una app, no una librería; parada desde 2024 |
| Descartado | rectpack / cutting-stock (Python) | Apache/MIT | No hay Python en el hosting |

**Sobre la tentación de meter OCCT en el navegador.** El informe de dependencias lo propone como vía al "paramétrico exacto". Es correcto para CAD, pero este producto no necesita sólidos: necesita **tableros rectangulares con posición y mecanizados**. Meter OCCT agregaría 10–30 MB de WASM, un Web Worker, arranque de segundos y una segunda fuente de verdad geométrica. Se pospone hasta que exista una plantilla con curvas o ensambles complejos que lo justifiquen, y entonces vivirá en el VPS o en un worker aislado, nunca en el camino crítico del MVP.

### 11.4 IA

| Necesidad | Elección | Licencia | Dónde |
|---|---|---|---|
| Recuperación | BM25 propio + `corpus.json` | — | Navegador |
| Generación | Qwen2.5-1.5B/3B Instruct ONNX | Apache-2.0 | Navegador (Transformers.js 4.3) |
| Generación grande 🔜 | Qwen2.5-7B-Instruct | Apache-2.0 | VPS con Ollama |
| Visión 🔜 | Moondream2 / Qwen2.5-VL-7B | Apache-2.0 | VPS |
| Embeddings 🔜 | nomic-embed-text-v1.5 (navegador) / bge-m3 (VPS) | Apache-2.0 / MIT | Según nivel |
| Runtime VPS | Ollama (MIT) o llama.cpp (MIT) | MIT | VPS |
| Descartado | LLaVA 1.5 | pesos derivados de Llama 2 | Licencia ambigua |
| Descartado | Chroma / pgvector en hosting | Apache-2.0 / PostgreSQL | No hay servidor vectorial en compartido |

### 11.5 Lo que **no** se usa y por qué

| Tecnología | Motivo |
|---|---|
| Laravel / Symfony | `vendor/` grande, más configuración, sin beneficio para este tamaño |
| MySQL 8 | El hosting tiene MariaDB 11.8; el esquema se escribe para ella |
| Node en producción | No existe en el hosting; el build es local |
| JWT | La sesión nativa de PHP + CSRF cubre el caso y es más simple |
| Tailwind | El sitio PHP ya tiene CSS propio; el SPA usa tokens para no divergir |
| Python / OR-Tools | Sin runtime; solo tendría sentido como servicio en VPS |
| WordPress | El producto es una app, no un blog |

---

### 11.6 Benchmark de referencias (análisis funcional, no copia)

Se revisaron las fichas públicas de Fabivo, PolyBoard/OptiCut, CutYield, CutOptim, woodwright, `furniture-designer-mcp`, las apps MuebleMío y Raspili, y el topic `woodworking` de GitHub. El objetivo fue **comparar funciones**, no descompilar ni reutilizar código, textos o interfaz de terceros. Lo integrado se implementó con código propio y tres.js (MIT).

| Referencia | Qué aporta al mercado | Qué se integró | Qué queda pendiente |
|---|---|---|---|
| **Fabivo** | Boceto → modelo 2D/3D, guillotina con kerf/veta/orilla, orden de corte numerado, sobrantes, CSV/SVG/PDF/DXF/GLB, ensamble, offline, IA opcional | Visor 3D, orden de corte con guía, sobrantes, CSV, PDF, ensamble derivado del modelo | Boceto a mano, DXF/GLB, offline/PWA, IA |
| **PolyBoard / OptiCut** | Paramétrico de gabinetes, librerías de herrajes Blum/Hettich, planos por pieza, etiquetas con código, presupuesto, CNC | Paramétrico de clóset, catálogo de herrajes, despiece y costos | Librerías de herrajes, etiquetas/códigos, CNC |
| **CutYield** | Layouts por tablero, cortes numerados con tope, sobrantes, DXF, veta, pulgadas | Orden con guía, sobrantes, veta, kerf | DXF, pulgadas/fracciones, nesting de curvas |
| **CutOptim** | Calculadora de lista de corte y comparación de escenarios | Cálculo de lista y costo por tablero | Importar CSV y comparar dos planes lado a lado |
| **woodwright** | CAD semántico, uniones (espiga, cola de milano), planos por pieza, STEP/STL/PDF | Despiece, ensamble, planos SVG, filosofía de uniones | Uniones finas, STEP/STL y planos por pieza |
| **furniture-designer-mcp** | 6 tipos de mueble, 10 reglas estructurales, BOM, optimizador, ensamble, reporte 3D, secciones, zócalo marco | Clóset, librero y escritorio; reglas, BOM/costos, ensamble, 3D | Cocina/vanitorio, secciones, zócalo marco |
| **[Woodworking / magicResizer](https://github.com/dprojects/Woodworking)** | Redimensiona un panel hacia una cara, arista o vértice, con paso igual al espesor y opción "resize to nearest" (MIT) | "Ajustar al hueco" como destino y botones ±18 mm como paso de espesor | Editar un panel suelto: en el modelo paramétrico los paneles se derivan, no se editan de a uno |
| **MuebleMío / Raspili** | UX móvil de diseño y optimización de corte | Referencia de flujo móvil y lista de corte | — |
| **GitHub `woodworking`** | Ecosistema open source y licencias | three.js (MIT) vendorizado | Evaluar librerías de nesting/uniones con licencia compatible |

**Criterio de propiedad intelectual:** no se copió código, estilo, textos ni activos de los productos revisados. Se tomaron ideas funcionales de la industria (orden de corte, sobrantes, vista explosionada) y se implementaron desde cero sobre el modelo de datos propio. three.js se usa como dependencia MIT, con aviso de licencia en el archivo vendorizado.

---

## 12. Riesgos técnicos y mitigaciones

| ID | Riesgo | Prob. | Impacto | Mitigación concreta | Señal de que se materializó |
|---|---|---|---|---|---|
| **R-01** | El repo `Mikato8/taller-de-carpinteria` devuelve 404: no hay historial ni CI | Alta | Medio | Crear repo privado y dar acceso; mientras, `git bundle` y despliegue manual; el `deploy.sh` no depende de GitHub | No se puede clonar ni abrir un PR |
| **R-02** | `max_execution_time` web desconocido (CLI reporta 0) | Media | Alto | Endpoint `/api/salud?probe=1` que mide 5 s y reporta; operaciones < 5 s; PDFs por partes; medir antes de la fase 1 | Un PDF de 40 páginas muere a los 120 s |
| **R-03** | MariaDB no es MySQL: `JSON_TABLE`, índices funcionales, `utf8mb4_0900` no existen | Alta | Medio | Esquema probado (25 tablas, 22 checks); prohibido SQL específico de MySQL 8; `JSON` solo con `JSON_EXTRACT`/`JSON_UNQUOTE` | Error 1064 en producción pero no en local |
| **R-04** | `sql_mode` sin `STRICT_TRANS_TABLES`: MySQL trunca en silencio | Alta | Alto | `SET SESSION sql_mode='STRICT_TRANS_TABLES,NO_ENGINE_SUBSTITUTION'` al conectar + validación PHP de longitudes | Un nombre de 200 caracteres se guarda cortado |
| **R-05** | Sin Node en el servidor: el build no se puede regenerar allí | Baja | Bajo | Build en la Mac; `public/app/` versionado; script `bin/build-front.sh` | Se sube código fuente en vez del bundle |
| **R-06** | La IA en móvil no carga (WebGPU, RAM) o tarda 30 s | Alta | Medio | Descarga explícita, indicador de progreso, `navigator.gpu` check, fallback extractivo siempre disponible | Usuario ve pantalla en blanco en el asistente |
| **R-07** | Vigencia normativa: se cita una NOM cancelada | Media | **Alto** | Estado + `revisado_en` + enlace DOF + etiqueta "revisión pendiente" a 180 días + cron mensual + disclaimer | Una norma con fecha vieja sin aviso |
| **R-08** | Precios de materiales obsoletos o inventados | Alta | Medio | Historial con fecha y fuente; semilla marcada "referencia"; alerta > 90 días; el usuario confirma | Cotización con precio de hace un año |
| **R-09** | El plan de corte no es cortable en escuadradora | Media | Medio | Guillotina con cortes pasantes; validación de secuencia; comparación con corte manual; override | El operador no puede seguir el orden |
| **R-10** | Subida de archivos: SVG con script, PHP disfrazado, bombas de imagen | Media | Alto | Re-codificar con GD, MIME real, nombres aleatorios, `.htaccess` sin ejecución, límite de píxeles, CSP | Un archivo en `uploads/` ejecuta código |
| **R-11** | Pérdida de datos por falta de respaldo | Media | **Alto** | `mysqldump` diario por cron + copia fuera del hosting + restauración trimestral probada | No hay respaldo del día anterior |
| **R-12** | Alcance se dispara (marketplace, facturación, CAD) | Alta | Alto | Puertas de fase; lista explícita de "no" en 11.5; MVP con 3 plantillas | Se trabaja en CFDI antes del primer PDF |
| **R-13** | Credenciales compartidas por chat (SSH/FTP/BD) | Alta | Alto | Rotar contraseñas al terminar; migrar a llave SSH; 2FA en hPanel; `.env` con 600; nunca en git | La contraseña aparece en un commit |
| **R-14** | Dependencia de una sola persona | Alta | Alto | Documentación (este documento), pruebas, scripts de semilla, convenciones | Nadie más puede desplegar |
| **R-15** | Dos pestañas editan el mismo diseño y se pisan | Media | Medio | Bloqueo optimista con `version_actual` + `If-Match`; 409 con la versión nueva | Cambios que "desaparecen" |
| **R-16** | Datos personales (fotos, clientes) sin base legal | Media | Alto | Aviso de privacidad LFPDPPP, consentimiento, minimización, borrado, IA local por defecto | Fotos de casas de clientes en el servidor sin aviso |
| **R-17** | El usuario interpreta "recomendación" como certificación | Media | Alto | Lenguaje obligatorio, disclaimer en PDF y UI, términos y condiciones | Un cliente exige un certificado que no existe |

**Los tres riesgos que de verdad pueden matar el proyecto:** R-07 (una norma mal citada destruye la credibilidad), R-11 (perder los diseños de un taller) y R-12 (construir de más y no lanzar). Los demás se gestionan.

---

## 13. Estructura de carpetas

```text
tallerabierto/
├── .env.example                 # plantilla; el .env real vive un nivel arriba en producción
├── .gitignore                   # .env, storage/logs, public/uploads, disenador/node_modules
├── .htaccess                    # raíz: reescribe a public/ y bloquea app/, config/, database/…
├── README.md
├── app/
│   ├── autoload.php             # PSR-4 propio, sin Composer
│   ├── helpers.php              # e(), config(), url(), mm(), money()
│   ├── bootstrap.php            # Env, Config, PDO, Router, sesión, seguridad
│   ├── Core/                    # Router, Request, Response, View, Auth, Csrf, Session,
│   │                            #   Database, PdoDatabase, Logger, Env, Config, Lang
│   ├── Controllers/
│   │   ├── Api/                 # DisenoController, CorteController, CostoController,
│   │   │                        #   NormaController, AsistenteController, ExportController
│   │   ├── DisenadorController.php   # sirve el SPA
│   │   └── PaginasController.php     # portada, guías, catálogo público
│   ├── Domain/
│   │   ├── Kernel/              # Closet.php, Escritorio.php, Mueble.php
│   │   ├── Corte/               # Guillotina.php
│   │   ├── Costos/              # Calculadora.php
│   │   ├── Reglas/              # Evaluador.php
│   │   ├── Exportacion/         # Svg.php
│   │   ├── Ajustador.php        # ajuste al hueco (magicResizer)
│   │   ├── Ensamble/            # Generador.php
│   │   ├── Normas/              # (siguiente) Norma.php, Vigencia.php
│   │   └── Ia/                  # (Fase 3) Corpus.php, Bm25.php, Prompt.php
│   ├── Repositories/            # DisenoRepository, UsuarioRepository, MaterialRepository,
│   │                            #   NormaRepository, ReglaRepository, EventoIaRepository
│   └── Support/                 # Pdf.php, Validacion.php, Imagen.php, Slug.php, Hash.php
├── bin/
│   ├── deploy.sh                # rsync + .env + migrate + salud
│   ├── migrate.php              # aplica database/schema.sql (idempotente)
│   ├── seed.php                 # materiales, herrajes, uniones, plantillas
│   ├── seed-normas.php          # catálogo normativo verificado
│   ├── build-ia.php             # corpus_ia → public/assets/ia/corpus.json
│   ├── respaldo.sh              # mysqldump + retención 30 días
│   └── revisar-normas.php       # cron mensual: normas con revisión vencida
├── config/
│   └── app.php                  # timezone, debug, límites, versión del kernel
├── database/
│   ├── schema.sql               # 25 tablas (validado en MariaDB 11.8)
│   └── seed/
│       ├── materiales.php
│       ├── herrajes.php
│       ├── uniones.php
│       ├── plantillas.php
│       └── normas.php           # fichas normativas con estado y fuente
├── disenador/                   # fuente del SPA; NO se sube al hosting
│   ├── package.json
│   ├── vite.config.ts
│   ├── index.html
│   └── src/
│       ├── main.tsx
│       ├── api/                 # cliente fetch tipado
│       ├── componentes/         # PasoMedidas, PasoMaterial, Visor3D, PanelAvisos, ListaCortes
│       ├── estado/              # zustand: spec, paneles, avisos, versión
│       ├── esquemas/            # zod: DesignSpec, Panel, Aviso
│       └── estilos/             # tokens.css, editor.css
├── docs/
│   ├── ARQUITECTURA.md          # este documento
│   ├── NORMAS.md                # fichas y proceso de revisión
│   ├── DESPLIEGUE.md
│   └── IA-LOCAL.md
├── public/                      # document root
│   ├── index.php                # front controller
│   ├── .htaccess                # todo lo que no es archivo → index.php
│   ├── assets/                  # estilos, disenador.js, editor.css, cuenta.css, fuentes, ia/
│   ├── app/                     # build del SPA (dist de Vite)
│   └── uploads/                 # fotos y planos; .htaccess sin PHP
├── routes/
│   └── web.php                  # rutas HTML + /api/v1
├── storage/
│   └── logs/
├── tests/
│   ├── run.php                  # runner propio
│   ├── kernel_test.php
│   ├── corte_test.php
│   ├── costos_test.php
│   ├── reglas_test.php
│   └── ia/casos.json            # set dorado
└── views/
    ├── layout.php
    ├── disenador.php            # pantalla del diseñador
    ├── mis-disenos.php          # lista de diseños del usuario
    ├── auth/                    # entrar.php, registro.php
    ├── paginas/                 # portada, guías, normas, materiales
    └── errores/                 # 404, 500
```

**Reglas de despliegue:**

- `disenador/`, `tests/`, `docs/`, `node_modules/` **no** se suben (el `deploy.sh` los excluye).
- `.env` va en `~/domains/<sitio>/.env`, un nivel arriba de `public_html`, con permisos `600`.
- `public/uploads/` y `storage/` son las únicas carpetas con escritura.
- El `.htaccess` raíz bloquea `app`, `config`, `database`, `views`, `storage`, `bin`, `tests`, `docs` y cualquier `.env`.

---

## 14. API REST

### 14.1 Convenciones

- Base: `/api/v1`. JSON UTF-8. Fechas ISO-8601 con zona `America/Mexico_City`.
- Autenticación: cookie de sesión `HttpOnly` + `SameSite=Lax` y cabecera `X-CSRF-Token` en métodos mutables. 🔜 Token `Bearer` para integraciones.
- Respuesta uniforme:

```json
{ "ok": true, "datos": { }, "meta": { "version": 3 } }
```

```json
{ "ok": false, "error": { "codigo": "VALIDACION", "mensaje": "El ancho debe ser mayor a 0.", "campos": { "ancho_mm": "Requerido" } } }
```

- Códigos: `200`, `201`, `204`, `400` (validación), `401`, `403`, `404`, `409` (conflicto de versión), `422` (regla de negocio), `429` (límite), `500`.
- Listados: `?pagina=1&limite=20&orden=-actualizado_en`; máximo 100.
- Idempotencia: `POST` con `Idempotency-Key` para exportaciones y versiones.
- Límite: 60 req/min por usuario para lectura, 20/min para cálculo, 5/min para exportación.

### 14.2 Endpoints del MVP

| Método | Ruta | Qué hace | Entrada | Salida |
|---|---|---|---|---|
| GET | `/api/salud` | Estado del sistema | — | versión, BD, hora |
| GET | `/api/v1/catalogo` | Materiales y herrajes activos | — | listas con precio y emisión |
| POST | `/api/v1/calcular` | Cálculo completo sin estado | `DesignSpec` | paneles, corte, costos, ensamble, avisos y SVG |
| POST | `/api/v1/ajustar` | Ajusta al hueco y recalcula | `{spec,hueco}` | spec ajustado + paquete |
| POST | `/api/v1/pdf` | PDF del paquete completo | `{spec,nombre}` | `application/pdf` |
| GET | `/api/v1/disenos` | Lista los diseños del usuario | — | `[{id,nombre,version_actual}]` |
| POST | `/api/v1/disenos` | Guarda o versiona un diseño | `{id?,nombre,spec}` | `{id,version}` |
| GET | `/api/v1/disenos/{id}` | Abre un diseño guardado | — | diseño + `spec` |
| GET | `/disenador` | Pantalla del diseñador (HTML) | — | HTML + módulo ES |
| GET/POST | `/entrar` | Login (formulario HTML) | correo, password, `_csrf` | 303 |
| GET/POST | `/registro` | Alta de cuenta (formulario HTML) | nombre, correo, password, `_csrf` | 303 |
| POST | `/salir` | Cierra sesión | `_csrf` | 303 |
| GET | `/mis-disenos` | Lista de diseños del usuario (HTML) | — | HTML |
| GET | `/yo` | Perfil y taller | — | usuario, taller |
| GET | `/plantillas` | Lista plantillas activas | — | `[{clave, nombre, parametros}]` |
| GET | `/plantillas/{clave}` | Esquema de parámetros | — | JSON de formulario |
| GET | `/proyectos` | Lista proyectos | paginación | `[{id,nombre,disenos}]` |
| POST | `/proyectos` | Crea proyecto | nombre, cliente, espacio | proyecto |
| GET | `/proyectos/{id}` | Proyecto + diseños | — | proyecto |
| PATCH | `/proyectos/{id}` | Edita | campos | proyecto |
| DELETE | `/proyectos/{id}` | Archiva | — | 204 |
| POST | `/proyectos/{id}/disenos` | Crea diseño | tipo, plantilla, spec | diseño |
| GET | `/disenos/{id}` | Diseño + última versión | — | diseño, paneles, avisos |
| PATCH | `/disenos/{id}` | Autosave de spec | `{spec, version_esperada}` | `{version, avisos}` |
| POST | `/disenos/{id}/generar` | Kernel + reglas | `{spec?}` | paneles, uniones, herrajes, avisos, métricas |
| POST | `/disenos/{id}/versiones` | Snapshot inmutable | motivo, etiqueta | versión |
| GET | `/disenos/{id}/versiones` | Historial | — | `[{version, motivo, fecha, hash}]` |
| GET | `/versiones/{id}` | Versión completa | — | spec, paneles, corte, costos |
| POST | `/disenos/{id}/duplicar` | Copia | nombre | diseño |
| POST | `/disenos/{id}/corte` | Optimiza | kerf, tablero, veta | plan + desperdicio |
| GET | `/disenos/{id}/corte` | Último plan | — | plan |
| POST | `/disenos/{id}/costos` | Recalcula | margen, tarifa, instalación | desglose + precio |
| PATCH | `/disenos/{id}/costos` | Overrides | mano_obra, margen | desglose |
| GET | `/materiales` | Catálogo | `categoria`, `q`, `espesor` | lista |
| GET | `/materiales/{sku}` | Ficha | — | material + precios |
| GET | `/materiales/{sku}/precios` | Historial | — | `[{precio,fecha,proveedor}]` |
| POST | `/materiales/{sku}/precios` | Nuevo precio (taller) | precio, fecha, fuente | precio |
| GET | `/herrajes` | Catálogo | `categoria` | lista |
| GET | `/uniones` | Catálogo | `espesor` | lista |
| GET | `/normas` | Catálogo normativo | `ambito`, `estado`, `q` | lista |
| GET | `/normas/{clave}` | Ficha + requisitos | — | norma |
| GET | `/reglas` | Reglas activas | `ambito` | lista (solo admin/editor) |
| POST | `/validar` | Reglas sobre un spec | spec | avisos |
| POST | `/asistente/consultar` | RAG del lado servidor | pregunta, diseno_id | respuesta + fuentes (fallback sin JS) |
| POST | `/disenos/{id}/eventos` | Feedback IA | tipo, propuesta, corrección, aceptada | 201 |
| POST | `/disenos/{id}/exportaciones` | Genera PDF/SVG/CSV | formato, plano | `{url, expira}` |
| GET | `/exportaciones/{token}` | Descarga firmada | — | archivo |
| POST | `/disenos/{id}/compartir` | Enlace de solo lectura | días | `{url}` |
| POST | `/uploads` | Sube foto/boceto | multipart | `{id, url, ancho, alto}` |
| GET | `/config` | Parámetros públicos | — | IVA, merma, versión |
| GET | `/admin/...` | Panel | — | métricas, usuarios, normas |

### 14.3 Ejemplo: generar un diseño

```http
POST /api/v1/disenos/42/generar
Content-Type: application/json
X-CSRF-Token: …
If-Match: "v3"

{ "spec": { "espacio": { "ancho_mm": 1820, "alto_mm": 2400, "fondo_mm": 620 },
            "parametros": { "modulos": 3, "puertas": 3 } } }
```

```json
{
  "ok": true,
  "datos": {
    "version": 4,
    "paneles": [
      { "id": "p_7f3a", "etiqueta": "costado_izquierdo", "largo_mm": 2400, "ancho_mm": 600,
        "espesor_mm": 18, "material_sku": "mdf-18-blanco", "veta": "largo" }
    ],
    "uniones": [ { "id": "u_01", "tipo": "minifix", "piezas": ["costado_izquierdo", "base"] } ],
    "avisos": [
      { "clave": "vuelco_mueble_alto", "severidad": "atencion",
        "mensaje": "Este mueble mide 2400 mm de alto. Ancla la parte superior a la pared.",
        "norma": null, "referencia": "criterio de estabilidad (ASTM F2057)", "url_norma": null }
    ],
    "metricas": { "paneles": 11, "area_tablero_m2": 6.84, "metros_canto_m": 42.6 }
  },
  "meta": { "kernel": "1.0.0", "ms": 38 }
}
```

Rutas HTML (no API): `GET/POST /entrar`, `GET/POST /registro`, `POST /salir`, `GET /mis-disenos` y `GET /disenador`.

**Por qué `If-Match` y no solo el id.** Dos pestañas abiertas son lo normal en un taller (una con el diseño y otra con la cotización). Sin control de versión, la última en guardar borra el trabajo de la otra; con `If-Match`, la segunda recibe `409` y el usuario decide.

---

## 15. Seguridad, accesibilidad y operación

### 15.1 Seguridad

| Capa | Medida |
|---|---|
| Autenticación | `password_hash` (bcrypt/Argon2 según PHP); sesión regenerada al entrar; cookie `HttpOnly` + `SameSite=Lax` + `Secure`; falta límite de intentos por IP |
| Autorización | Cada consulta filtra por `usuario_id`; roles `usuario`, `taller`, `editor`, `admin`; nunca confiar en el id del cliente |
| CSRF | Token por sesión en todos los `POST/PATCH/DELETE`; verificación de `Origin` |
| XSS | `e()` en todas las salidas HTML; React escapa por defecto; prohibido `dangerouslySetInnerHTML` |
| SQL | Consultas preparadas siempre; `ORDER BY` con lista blanca; sin concatenar entrada |
| Archivos | MIME real con `finfo`, re-codificación con GD, nombre aleatorio, `.htaccess` que bloquea PHP, límite de 10 MB y 40 MP |
| Cabeceras | CSP sin `unsafe-inline` (sí `wasm-unsafe-eval` para IA), `X-Content-Type-Options`, `Referrer-Policy`, `Permissions-Policy`, HSTS |
| Secretos | `.env` fuera del document root, `600`, rotación al terminar el proyecto |
| Auditoría | Acciones sensibles (cambiar precio, publicar norma, borrar diseño) a `auditoria` |

### 15.2 Accesibilidad e intuición

- **WCAG 2.2 AA** en los flujos de medida, material, corte y exportación: contraste ≥ 4.5:1, foco visible, etiquetas asociadas, errores anunciados con `aria-live`.
- **Lenguaje llano:** cada campo técnico tiene un "¿por qué importa?" desplegable; nunca "kerf" sin explicar "lo que se come la sierra".
- **Formularios tolerantes:** acepta "1.80 m", "180 cm", "1800" y normaliza; muestra el valor en mm.
- **Sin dependencia del ratón:** todo el editor se puede recorrer con teclado.
- **Modo taller:** tipografía grande, alto contraste, botones de 48 px, lista de cortes que se puede imprimir en blanco y negro.
- **Sin conexión:** el plano y la lista de cortes se cachean (service worker); el diseño se puede consultar y el formulario guarda borrador local.

### 15.3 Operación

| Tarea | Cómo | Frecuencia |
|---|---|---|
| Despliegue | `bin/deploy.sh` (rsync + migración + salud) | Cada release |
| Respaldo BD | `bin/respaldo.sh` con `mysqldump` + copia fuera del hosting | Diario 02:00 |
| Respaldo archivos | `tar` de `public/uploads` + descarga | Semanal |
| Revisión de normas | `bin/revisar-normas.php` por cron | Mensual |
| Rotación de logs | `logrotate` propio o script de poda | Semanal |
| Restauración | Ensayo documentado en `docs/DESPLIEGUE.md` | Trimestral |
| Salud | `/api/salud` + alerta por correo si falla 3 veces | Cada 5 min (externo) |

**Presupuesto mensual:** hosting ya pagado + dominio (~$250 MXN/año) + correo transaccional incluido. El VPS de la fase 4 (~$200–400 MXN/mes) solo se enciende si hay uso real de IA.

---

## Anexo A — Mapa de entregables

| Entregable solicitado | Dónde está | Qué contiene |
|---|---|---|
| 1. Diagrama de arquitectura | Capítulo 5 | Contexto, contenedores, secuencia de una petición y justificación de la frontera PHP/React |
| 2. Plan por fases | Capítulo 10 | Cimientos, MVP, versión funcional, IA y escala, con fechas y criterios de aceptación |
| 3. Librerías open source | Capítulo 11 | Elección por módulo, licencia verificada, descartes y motivo |
| 4. Estrategia de IA y aprendizaje | Módulo F (cap. 6) y capítulo 9 | Cuatro niveles, prompt, verificador, corpus, pares de corrección, LoRA y evaluación |
| 5. Riesgos y mitigaciones | Capítulo 12 | 17 riesgos con probabilidad, impacto, mitigación y señal de alarma |
| 6. Carpetas y endpoints | Capítulos 13 y 14 | Árbol real, reglas de despliegue, API REST y ejemplo de request/response |
| Extra: marco normativo | Sección 6.3 | Estado real de las 12 claves del brief, correcciones, normas adicionales y proceso de vigencia |
| Extra: modelo de datos | Capítulos 7 y 8 + `database/schema.sql` | 25 tablas, ER, `DesignSpec`, contratos y pruebas |

---

## Anexo B — Glosario para quien no es carpintero

| Término | Qué es | Por qué aparece en el software |
|---|---|---|
| **Tablero** | Hoja industrial de madera (MDF, aglomerado, triplay) o madera maciza | Es la unidad de compra y de corte |
| **MDF** | Tablero de fibras de densidad media, uniforme y fácil de maquinar | Material base del MVP |
| **Aglomerado** | Tablero de partículas de madera con resina; barato y menos resistente | Alternativa económica; más sensible a la humedad |
| **Melamina** | Tablero recubierto con papel melamínico | No requiere pintura; el canto es el acabado |
| **Triplay** | Capas de madera encoladas en cruz | Más resistente, menos uniforme |
| **Veta** | Dirección de las fibras de la madera | Define si una pieza se puede rotar al optimizar |
| **Canto** | Banda que cubre el borde del tablero | Se mide en metros lineales y se cobra aparte |
| **Kerf** | Material que se lleva la sierra en cada corte (3–4 mm) | Si no se descuenta, las piezas no caben |
| **Escuadradora / seccionadora** | Sierra de panel con guía y carro | Define que el corte sea pasante (guillotina) |
| **Tupí** | Fresadora de mesa para perfiles y molduras | Máquina de alto riesgo: guardas NOM-004 |
| **Canteadora** | Máquina que aplana y escuadra el canto de la madera maciza | Riesgo de atrapamiento |
| **Bisagra de 35 mm** | Bisagra oculta que se aloja en un barreno de 35 mm | Herraje estándar de puertas |
| **Corredera** | Riel para cajones, con largos comerciales (300–600 mm) | Limita la profundidad útil del cajón |
| **Minifix** | Unión desarmable de excéntrica y perno | Permite armar y desarmar el mueble |
| **Tarugo** | Clavija de madera para reforzar una unión | Se combina con minifix o tornillo |
| **Entrepaño** | Repisa horizontal | Su claro define si se flexiona |
| **Claro / vano** | Luz libre entre dos apoyos | La regla estructural principal |
| **Zócalo** | Retranqueo inferior del mueble | Ajusta la altura útil y la limpieza |
| **Fondo** | Panel trasero delgado que rigidiza | Obligatorio en muebles anchos o altos |
| **Merma** | Desperdicio de material | Se cobra o se absorbe; debe ser visible |
| **Despiece** | Lista de piezas con medidas para cortar | Es la salida central del sistema |
| **HDS / SDS** | Hoja de datos de seguridad de un químico | NOM-018 la exige en español |
| **NOM / NMX** | Norma Oficial Mexicana (obligatoria) / Norma Mexicana (voluntaria) | El módulo E distingue ambas |
| **DOF** | Diario Oficial de la Federación | Fuente de publicación y vigencia |
| **PLATIICA** | Catálogo oficial de normas de la Secretaría de Economía | Fuente para verificar estado y cancelaciones |

---

## Anexo C — Supuestos del documento

1. **Una persona** desarrolla a tiempo completo, con apoyo de IA; si es medio tiempo, los plazos se duplican.
2. El hosting actual se mantiene; **no hay VPS** en el MVP.
3. Los precios semilla de materiales son **de referencia** y deben confirmarse con proveedores locales antes de cotizar.
4. El dominio definitivo y la marca no están decididos; se usa el subdominio temporal con `noindex`.
5. El repositorio aún no está accesible; el plan no depende de GitHub para desplegar, pero sí para trabajo en equipo.
6. Solo español de México en el MVP; la arquitectura permite añadir inglés sin reescribir el dominio.
7. No hay facturación CFDI ni multiusuario por taller en el MVP; se prevén como integraciones.
8. La revisión legal de los textos normativos la hace una persona responsable; el software solo organiza y cita.

---

## Anexo D — Decisiones que necesito de ti antes de codificar

| # | Decisión | Opciones | Impacto |
|---|---|---|---|
| 1 | Acceso al repositorio | Crearlo privado y darme acceso / hacerlo público / empezar sin Git | Sin repo no hay CI ni historial compartido |
| 2 | Dominio y marca | Usar el subdominio temporal / comprar dominio ahora | SEO y SSL; el subdominio va con `noindex` |
| 3 | Responsable normativo | Tú / un despacho / revisión anual externa | Quién firma la vigencia y con qué evidencia |
| 4 | Precios semilla | Los pongo de referencia / los das tú / se dejan vacíos | La primera cotización puede salir mal si son inventados |
| 5 | VPS para IA | Ahora / fase 4 / nunca | Costo mensual y calidad del asistente |

---

## Anexo E — Primeros diez pasos (la lista del lunes)

1. Crear el repositorio `taller-de-carpinteria` y subir este documento y el esquema.
2. **Rotar** las contraseñas de SSH, FTP y base de datos que se compartieron por mensaje; dejar solo la llave SSH.
3. Crear `.env.produccion` con la base `u771496034_carpinteria` y la URL del subdominio.
4. Copiar `app/Core` de *Soldadura MX* (Router, Request, Response, View, Auth, Csrf, Session, Database, Env, Config, Logger) y adaptar el namespace a `App`.
5. Implementar `app/bootstrap.php`, `public/index.php`, `routes/web.php` y `GET /api/salud`.
6. Ejecutar `bin/migrate.php` en el servidor y verificar las 25 tablas.
7. Sembrar 12 materiales, 20 herrajes, 8 uniones y las normas verificadas de la sección 6.3.
8. Implementar el kernel y la plantilla `closet` con sus 8 pruebas.
9. Implementar el optimizador de guillotina y el cálculo de costos con las pruebas de regresión.
10. Conectar el editor React al endpoint `/generar` y dibujar el primer clóset en 3D.

---

## Anexo F — Cómo se verificó este documento

No se afirma nada del entorno que no se haya ejecutado:

| Verificación | Comando / fuente | Resultado |
|---|---|---|
| PHP y extensiones del hosting | `ssh -p 65002 … 'php -v; php -m'` | PHP 8.3.37; `intl`, `gd`, `imagick`, `redis`, `pdo_mysql`, `sqlite3`, `zip`, `xsl`; Composer 2.9.8; sin Node |
| Límites de PHP | `php -r 'ini_get(...)'` en el servidor | `memory_limit=2048M`, `upload_max_filesize=2048M`, `max_execution_time=0` (CLI) |
| Base de datos | PDO contra `localhost` desde el servidor | MariaDB **11.8.9**, `utf8mb4_unicode_ci`, 0 tablas al inicio |
| MySQL remoto | PDO desde la Mac | **Denegado** para la IP pública (correcto) |
| Dialecto MariaDB | 13 pruebas de DDL/DML | JSON + `JSON_VALID`, `CHECK`, `UUID()`, columnas generadas, FK, `IF NOT EXISTS`, FULLTEXT: **13/13** |
| Esquema completo | `tests/validar_esquema.php` en el servidor | **31 sentencias, 25 tablas, 0 errores, 22/22 pruebas**, base dejada vacía |
| Script de migración | `php bin/migrate.php --dry-run` en el servidor | **31 sentencias listas**, sin ejecutar |
| Normas | Fichas PLATIICA y DOF consultadas el 2026-12-06 | NOM-117-SCFI-2005 y NOM-017-STPS-2024 vigentes; NOM-017-2008 cancelada |
| Librerías | npm, Packagist, PyPI, Hugging Face y API de GitHub | Versiones y licencias de la sección 11 |
| Repositorio | `GET api.github.com/repos/Mikato8/taller-de-carpinteria` | **404** (no público o no existe) |

**Lo que no se verificó y se declara:** el `max_execution_time` del SAPI web (solo se midió CLI), el rendimiento real de PDFs con `dompdf` en este plan, y la vigencia de las normas señaladas como "no confirmado" en la sección 6.3. Se miden en la Fase 0 y 1, respectivamente.

---

*Fin del documento. Versión 1.0 · 6 de diciembre de 2026.*
