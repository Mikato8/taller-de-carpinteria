-- TallerAbierto · esquema de base de datos
-- Motor: MariaDB 11.8 (hosting Hostinger). Probado contra la instancia real.
-- Idempotente: se puede ejecutar varias veces (CREATE TABLE IF NOT EXISTS).
-- Convenciones:
--   * Dimensiones en milímetros enteros (SMALLINT / INT UNSIGNED).
--   * Dinero en MXN con DECIMAL(12,2); nunca FLOAT.
--   * Fechas en DATETIME(3) con hora de México (la fija PHP).
--   * JSON nativo de MariaDB (alias de LONGTEXT con JSON_VALID).
--   * Sin ENUM: VARCHAR + CHECK para poder crecer sin ALTER de tipo.

SET NAMES utf8mb4;

-- ---------------------------------------------------------------------------
-- 1. Personas y talleres
-- ---------------------------------------------------------------------------

CREATE TABLE IF NOT EXISTS usuarios (
    id              BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    uuid            CHAR(36)        NOT NULL DEFAULT (UUID()),
    nombre          VARCHAR(120)    NOT NULL,
    correo          VARCHAR(190)    NOT NULL,
    password_hash   VARCHAR(255)    NOT NULL,
    rol             VARCHAR(20)     NOT NULL DEFAULT 'usuario',
    estado          VARCHAR(20)     NOT NULL DEFAULT 'activo',
    telefono        VARCHAR(30)     NULL,
    ciudad          VARCHAR(80)     NULL,
    estado_geo      VARCHAR(60)     NULL,
    avatar_ruta     VARCHAR(255)    NULL,
    ultimo_acceso   DATETIME(3)     NULL,
    creado_en       DATETIME(3)     NOT NULL DEFAULT CURRENT_TIMESTAMP(3),
    actualizado_en  DATETIME(3)     NOT NULL DEFAULT CURRENT_TIMESTAMP(3) ON UPDATE CURRENT_TIMESTAMP(3),
    PRIMARY KEY (id),
    UNIQUE KEY uq_usuarios_uuid (uuid),
    UNIQUE KEY uq_usuarios_correo (correo),
    KEY idx_usuarios_estado (estado),
    CONSTRAINT ck_usuarios_rol CHECK (rol IN ('usuario', 'taller', 'editor', 'admin')),
    CONSTRAINT ck_usuarios_estado CHECK (estado IN ('activo', 'pendiente', 'suspendido'))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS talleres (
    id                BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    usuario_id        BIGINT UNSIGNED NOT NULL,
    nombre            VARCHAR(160)    NOT NULL,
    slug              VARCHAR(160)    NOT NULL,
    descripcion       TEXT            NULL,
    ciudad            VARCHAR(80)     NULL,
    estado_geo        VARCHAR(60)     NULL,
    telefono          VARCHAR(30)     NULL,
    whatsapp          VARCHAR(30)     NULL,
    correo            VARCHAR(190)    NULL,
    sitio             VARCHAR(190)    NULL,
    costo_hora_mxn    DECIMAL(10,2)   NOT NULL DEFAULT 180.00,
    margen_default    DECIMAL(5,4)    NOT NULL DEFAULT 0.3500,
    merma_pct         DECIMAL(5,2)    NOT NULL DEFAULT 10.00,
    iva_pct           DECIMAL(5,2)    NOT NULL DEFAULT 16.00,
    creado_en         DATETIME(3)     NOT NULL DEFAULT CURRENT_TIMESTAMP(3),
    actualizado_en    DATETIME(3)     NOT NULL DEFAULT CURRENT_TIMESTAMP(3) ON UPDATE CURRENT_TIMESTAMP(3),
    PRIMARY KEY (id),
    UNIQUE KEY uq_talleres_usuario (usuario_id),
    UNIQUE KEY uq_talleres_slug (slug),
    CONSTRAINT fk_talleres_usuario FOREIGN KEY (usuario_id) REFERENCES usuarios (id) ON DELETE CASCADE,
    CONSTRAINT ck_talleres_margen CHECK (margen_default >= 0 AND margen_default < 1),
    CONSTRAINT ck_talleres_merma CHECK (merma_pct >= 0 AND merma_pct <= 60)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------------
-- 2. Proyectos, diseños e historial
-- ---------------------------------------------------------------------------

CREATE TABLE IF NOT EXISTS proyectos (
    id              BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    uuid            CHAR(36)        NOT NULL DEFAULT (UUID()),
    usuario_id      BIGINT UNSIGNED NOT NULL,
    nombre          VARCHAR(160)    NOT NULL,
    cliente         VARCHAR(160)    NULL,
    tipo_espacio    VARCHAR(40)     NOT NULL DEFAULT 'interior',
    ciudad          VARCHAR(80)     NULL,
    espacio_json    JSON            NULL COMMENT 'Medidas del hueco y obstáculos',
    estado          VARCHAR(20)     NOT NULL DEFAULT 'activo',
    notas           TEXT            NULL,
    creado_en       DATETIME(3)     NOT NULL DEFAULT CURRENT_TIMESTAMP(3),
    actualizado_en  DATETIME(3)     NOT NULL DEFAULT CURRENT_TIMESTAMP(3) ON UPDATE CURRENT_TIMESTAMP(3),
    PRIMARY KEY (id),
    UNIQUE KEY uq_proyectos_uuid (uuid),
    KEY idx_proyectos_usuario (usuario_id, estado),
    CONSTRAINT fk_proyectos_usuario FOREIGN KEY (usuario_id) REFERENCES usuarios (id) ON DELETE CASCADE,
    CONSTRAINT ck_proyectos_estado CHECK (estado IN ('activo', 'archivado', 'cerrado'))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS plantillas (
    id                  BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    clave               VARCHAR(40)     NOT NULL COMMENT 'closet, librero, escritorio...',
    nombre              VARCHAR(120)    NOT NULL,
    tipo_mueble         VARCHAR(40)     NOT NULL,
    version             VARCHAR(20)     NOT NULL DEFAULT '1.0.0',
    parametros_json     JSON            NOT NULL COMMENT 'Esquema de parámetros y valores por defecto',
    reglas_json         JSON            NULL,
    descripcion         TEXT            NULL,
    para_principiante   TEXT            NULL,
    activo              TINYINT(1)      NOT NULL DEFAULT 1,
    creado_en           DATETIME(3)     NOT NULL DEFAULT CURRENT_TIMESTAMP(3),
    actualizado_en      DATETIME(3)     NOT NULL DEFAULT CURRENT_TIMESTAMP(3) ON UPDATE CURRENT_TIMESTAMP(3),
    PRIMARY KEY (id),
    UNIQUE KEY uq_plantillas_clave (clave),
    KEY idx_plantillas_tipo (tipo_mueble, activo),
    CONSTRAINT ck_plantillas_version CHECK (CHAR_LENGTH(version) >= 3)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS disenos (
    id                  BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    uuid                CHAR(36)        NOT NULL DEFAULT (UUID()),
    proyecto_id         BIGINT UNSIGNED NOT NULL,
    usuario_id          BIGINT UNSIGNED NOT NULL,
    nombre              VARCHAR(160)    NOT NULL,
    tipo_mueble         VARCHAR(40)     NOT NULL,
    plantilla_id        BIGINT UNSIGNED NULL,
    plantilla_clave     VARCHAR(40)     NULL,
    spec_json           JSON            NOT NULL COMMENT 'DesignSpec: fuente de verdad actual',
    kernel_version      VARCHAR(20)     NOT NULL DEFAULT '1.0.0',
    estado              VARCHAR(20)     NOT NULL DEFAULT 'borrador',
    version_actual      INT UNSIGNED    NOT NULL DEFAULT 0,
    hash_actual         CHAR(64)        NULL,
    ultima_generacion   DATETIME(3)     NULL,
    creado_en           DATETIME(3)     NOT NULL DEFAULT CURRENT_TIMESTAMP(3),
    actualizado_en      DATETIME(3)     NOT NULL DEFAULT CURRENT_TIMESTAMP(3) ON UPDATE CURRENT_TIMESTAMP(3),
    PRIMARY KEY (id),
    UNIQUE KEY uq_disenos_uuid (uuid),
    KEY idx_disenos_proyecto (proyecto_id, estado),
    KEY idx_disenos_usuario (usuario_id, actualizado_en),
    KEY idx_disenos_tipo (tipo_mueble),
    CONSTRAINT fk_disenos_proyecto FOREIGN KEY (proyecto_id) REFERENCES proyectos (id) ON DELETE CASCADE,
    CONSTRAINT fk_disenos_usuario FOREIGN KEY (usuario_id) REFERENCES usuarios (id) ON DELETE CASCADE,
    CONSTRAINT fk_disenos_plantilla FOREIGN KEY (plantilla_id) REFERENCES plantillas (id) ON DELETE SET NULL,
    CONSTRAINT ck_disenos_estado CHECK (estado IN ('borrador', 'calculado', 'cotizado', 'aprobado', 'archivado'))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS diseno_versiones (
    id               BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    diseno_id        BIGINT UNSIGNED NOT NULL,
    version          INT UNSIGNED    NOT NULL,
    etiqueta         VARCHAR(80)     NULL,
    spec_json        JSON            NOT NULL,
    paneles_json     JSON            NOT NULL COMMENT 'PanelList materializado',
    plan_corte_json  JSON            NULL,
    costos_json      JSON            NULL,
    ensamble_json    JSON            NULL,
    metricas_json    JSON            NULL,
    kernel_version   VARCHAR(20)     NOT NULL,
    hash             CHAR(64)        NOT NULL,
    motivo           VARCHAR(60)     NOT NULL DEFAULT 'manual',
    creado_por       BIGINT UNSIGNED NULL,
    creado_en        DATETIME(3)     NOT NULL DEFAULT CURRENT_TIMESTAMP(3),
    PRIMARY KEY (id),
    UNIQUE KEY uq_versiones_diseno_version (diseno_id, version),
    KEY idx_versiones_diseno (diseno_id, creado_en),
    KEY idx_versiones_hash (hash),
    CONSTRAINT fk_versiones_diseno FOREIGN KEY (diseno_id) REFERENCES disenos (id) ON DELETE CASCADE,
    CONSTRAINT fk_versiones_autor FOREIGN KEY (creado_por) REFERENCES usuarios (id) ON DELETE SET NULL,
    CONSTRAINT ck_versiones_motivo CHECK (motivo IN ('manual', 'exportacion', 'cotizacion', 'aprobacion', 'autoguardado'))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------------
-- 3. Catálogo técnico
-- ---------------------------------------------------------------------------

CREATE TABLE IF NOT EXISTS proveedores (
    id          BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    nombre      VARCHAR(160)    NOT NULL,
    ciudad      VARCHAR(80)     NULL,
    estado_geo  VARCHAR(60)     NULL,
    telefono    VARCHAR(30)     NULL,
    sitio       VARCHAR(190)    NULL,
    notas       TEXT            NULL,
    creado_en   DATETIME(3)     NOT NULL DEFAULT CURRENT_TIMESTAMP(3),
    PRIMARY KEY (id),
    KEY idx_proveedores_ciudad (ciudad, estado_geo)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS materiales (
    id                    BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    sku                   VARCHAR(60)     NOT NULL,
    nombre                VARCHAR(190)    NOT NULL,
    categoria             VARCHAR(40)     NOT NULL COMMENT 'tablero_fibra, tablero_particulas, madera_solida, triplay, melamina',
    espesor_mm            SMALLINT UNSIGNED NULL,
    largo_mm              SMALLINT UNSIGNED NULL,
    ancho_mm              SMALLINT UNSIGNED NULL,
    unidad_venta          VARCHAR(20)     NOT NULL DEFAULT 'm2',
    precio_m2_mxn         DECIMAL(10,2)   NULL,
    precio_pieza_mxn      DECIMAL(10,2)   NULL,
    densidad_kg_m3        DECIMAL(8,2)    NULL,
    modulo_elastico_mpa   DECIMAL(10,2)   NULL,
    formaldehido_clase    VARCHAR(20)     NULL COMMENT 'E0, E1, E2, sin_declarar',
    declara_emision_formaldehido TINYINT(1) NOT NULL DEFAULT 0,
    evidencia_emision     VARCHAR(255)    NULL COMMENT 'Ficha, certificado o correo del proveedor con fecha',
    norma_referencia_emision VARCHAR(60) NULL COMMENT 'PROY-NOM-203-SE-2020 u otra referencia declarada',
    maquinabilidad_json   JSON            NULL,
    acabados_json         JSON            NULL,
    para_principiante     TEXT            NULL,
    cuidados_json         JSON            NULL,
    activo                TINYINT(1)      NOT NULL DEFAULT 1,
    creado_en             DATETIME(3)     NOT NULL DEFAULT CURRENT_TIMESTAMP(3),
    actualizado_en        DATETIME(3)     NOT NULL DEFAULT CURRENT_TIMESTAMP(3) ON UPDATE CURRENT_TIMESTAMP(3),
    PRIMARY KEY (id),
    UNIQUE KEY uq_materiales_sku (sku),
    KEY idx_materiales_categoria (categoria, espesor_mm, activo),
    CONSTRAINT ck_materiales_categoria CHECK (categoria IN ('tablero_fibra', 'tablero_particulas', 'madera_solida', 'triplay', 'melamina', 'canto', 'otro')),
    CONSTRAINT ck_materiales_formaldehido CHECK (formaldehido_clase IS NULL OR formaldehido_clase IN ('E0', 'E1', 'E2', 'sin_declarar'))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS material_precios (
    id             BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    material_id    BIGINT UNSIGNED NOT NULL,
    proveedor_id   BIGINT UNSIGNED NULL,
    precio_mxn     DECIMAL(10,2)   NOT NULL,
    unidad         VARCHAR(20)     NOT NULL DEFAULT 'm2',
    vigente_desde  DATE            NOT NULL,
    fuente         VARCHAR(190)    NULL COMMENT 'Factura, cotización, sitio, nota',
    capturado_por  BIGINT UNSIGNED NULL,
    creado_en      DATETIME(3)     NOT NULL DEFAULT CURRENT_TIMESTAMP(3),
    PRIMARY KEY (id),
    KEY idx_precios_material (material_id, vigente_desde),
    CONSTRAINT fk_precios_material FOREIGN KEY (material_id) REFERENCES materiales (id) ON DELETE CASCADE,
    CONSTRAINT fk_precios_proveedor FOREIGN KEY (proveedor_id) REFERENCES proveedores (id) ON DELETE SET NULL,
    CONSTRAINT fk_precios_autor FOREIGN KEY (capturado_por) REFERENCES usuarios (id) ON DELETE SET NULL,
    CONSTRAINT ck_precios_positivo CHECK (precio_mxn > 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS acabados (
    id                      BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    clave                   VARCHAR(40)     NOT NULL,
    nombre                  VARCHAR(160)    NOT NULL,
    tipo                    VARCHAR(30)     NOT NULL,
    base                    VARCHAR(20)     NOT NULL DEFAULT 'agua',
    capas                   TINYINT UNSIGNED NULL,
    voc_g_l                 DECIMAL(8,2)    NULL,
    metales_pesados_declara TINYINT(1)      NOT NULL DEFAULT 0,
    apto_infantil           TINYINT(1)      NOT NULL DEFAULT 0,
    precio_m2_mxn           DECIMAL(10,2)   NULL,
    acabado_json            JSON            NULL,
    cuidados_json           JSON            NULL,
    para_principiante       TEXT            NULL,
    activo                  TINYINT(1)      NOT NULL DEFAULT 1,
    creado_en               DATETIME(3)     NOT NULL DEFAULT CURRENT_TIMESTAMP(3),
    PRIMARY KEY (id),
    UNIQUE KEY uq_acabados_clave (clave),
    CONSTRAINT ck_acabados_tipo CHECK (tipo IN ('barniz', 'laca', 'pintura', 'aceite', 'cera', 'laminado', 'sin_acabado')),
    CONSTRAINT ck_acabados_base CHECK (base IN ('agua', 'solvente', 'ninguna'))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS herrajes (
    id                BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    sku               VARCHAR(60)     NOT NULL,
    nombre            VARCHAR(160)    NOT NULL,
    categoria         VARCHAR(40)     NOT NULL,
    especificacion    VARCHAR(255)    NULL,
    parametros_json   JSON            NULL,
    precio_mxn        DECIMAL(10,2)   NOT NULL DEFAULT 0,
    unidad            VARCHAR(20)     NOT NULL DEFAULT 'pieza',
    proveedor_id      BIGINT UNSIGNED NULL,
    activo            TINYINT(1)      NOT NULL DEFAULT 1,
    creado_en         DATETIME(3)     NOT NULL DEFAULT CURRENT_TIMESTAMP(3),
    actualizado_en    DATETIME(3)     NOT NULL DEFAULT CURRENT_TIMESTAMP(3) ON UPDATE CURRENT_TIMESTAMP(3),
    PRIMARY KEY (id),
    UNIQUE KEY uq_herrajes_sku (sku),
    KEY idx_herrajes_categoria (categoria, activo),
    CONSTRAINT fk_herrajes_proveedor FOREIGN KEY (proveedor_id) REFERENCES proveedores (id) ON DELETE SET NULL,
    CONSTRAINT ck_herrajes_categoria CHECK (categoria IN ('bisagra', 'corredera', 'minifix', 'tarugo', 'tornillo', 'jalador', 'pata', 'anclaje', 'soporte', 'otro'))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS uniones (
    id                    BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    clave                 VARCHAR(40)     NOT NULL,
    nombre                VARCHAR(120)    NOT NULL,
    tipo                  VARCHAR(30)     NOT NULL,
    espesor_min_mm        SMALLINT UNSIGNED NULL,
    espesor_max_mm        SMALLINT UNSIGNED NULL,
    herramienta           VARCHAR(190)    NULL,
    fijacion              VARCHAR(190)    NULL,
    resistencia_relativa  VARCHAR(20)     NOT NULL DEFAULT 'media',
    desarmable            TINYINT(1)      NOT NULL DEFAULT 0,
    tiempo_min            DECIMAL(6,2)    NOT NULL DEFAULT 0,
    costo_mxn             DECIMAL(10,2)   NOT NULL DEFAULT 0,
    parametros_json       JSON            NULL,
    notas                 TEXT            NULL,
    activo                TINYINT(1)      NOT NULL DEFAULT 1,
    creado_en             DATETIME(3)     NOT NULL DEFAULT CURRENT_TIMESTAMP(3),
    PRIMARY KEY (id),
    UNIQUE KEY uq_uniones_clave (clave),
    CONSTRAINT ck_uniones_resistencia CHECK (resistencia_relativa IN ('baja', 'media', 'alta')),
    CONSTRAINT ck_uniones_tipo CHECK (tipo IN ('minifix', 'tarugo', 'tornillo', 'espiga', 'ranura', 'cola_milano', 'bolsillo', 'clavo', 'otro'))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Instalaciones previas: VARCHAR(10) truncaba 'sin_declarar' con sql_mode estricto.
ALTER TABLE materiales MODIFY COLUMN formaldehido_clase VARCHAR(20) NULL COMMENT 'E0, E1, E2, sin_declarar';

-- ---------------------------------------------------------------------------
-- 4. Normativa y reglas
-- ---------------------------------------------------------------------------

CREATE TABLE IF NOT EXISTS normas (
    id              BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    clave           VARCHAR(60)     NOT NULL,
    titulo          VARCHAR(255)    NOT NULL,
    tipo            VARCHAR(10)     NOT NULL DEFAULT 'NOM',
    dependencia     VARCHAR(20)     NULL COMMENT 'SE, STPS, SSA, SEMARNAT, ONNCCE',
    ambito          VARCHAR(20)     NOT NULL DEFAULT 'producto',
    anio            SMALLINT UNSIGNED NULL,
    estado          VARCHAR(20)     NOT NULL DEFAULT 'no confirmado',
    fecha_dof       DATE            NULL,
    vigente_desde   DATE            NULL,
    vigente_hasta   DATE            NULL,
    confianza       VARCHAR(20)     NOT NULL DEFAULT 'no confirmado',
    url_oficial     VARCHAR(500)    NULL,
    resumen_llano   TEXT            NULL,
    requisitos_json JSON            NULL,
    aplica_a_json   JSON            NULL,
    revisado_en     DATE            NULL,
    revisado_por    VARCHAR(120)    NULL,
    notas           TEXT            NULL,
    creado_en       DATETIME(3)     NOT NULL DEFAULT CURRENT_TIMESTAMP(3),
    actualizado_en  DATETIME(3)     NOT NULL DEFAULT CURRENT_TIMESTAMP(3) ON UPDATE CURRENT_TIMESTAMP(3),
    PRIMARY KEY (id),
    UNIQUE KEY uq_normas_clave (clave),
    KEY idx_normas_ambito (ambito, estado),
    CONSTRAINT ck_normas_tipo CHECK (tipo IN ('NOM', 'NMX', 'NOM-NMX', 'otra')),
    CONSTRAINT ck_normas_ambito CHECK (ambito IN ('producto', 'taller', 'ambos')),
    CONSTRAINT ck_normas_estado CHECK (estado IN ('vigente', 'cancelada', 'sustituida', 'en proyecto', 'no localizada', 'no confirmado')),
    CONSTRAINT ck_normas_confianza CHECK (confianza IN ('confirmado', 'inferido', 'no confirmado'))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS reglas (
    id              BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    clave           VARCHAR(60)     NOT NULL,
    ambito          VARCHAR(20)     NOT NULL DEFAULT 'diseno',
    titulo          VARCHAR(190)    NOT NULL,
    cuando_json     JSON            NOT NULL COMMENT 'DSL de condiciones, sin eval',
    severidad       VARCHAR(20)     NOT NULL DEFAULT 'atencion',
    mensaje         TEXT            NOT NULL,
    explicacion     TEXT            NULL,
    norma_id        BIGINT UNSIGNED NULL,
    accion          VARCHAR(255)    NULL,
    activo          TINYINT(1)      NOT NULL DEFAULT 1,
    creado_en       DATETIME(3)     NOT NULL DEFAULT CURRENT_TIMESTAMP(3),
    actualizado_en  DATETIME(3)     NOT NULL DEFAULT CURRENT_TIMESTAMP(3) ON UPDATE CURRENT_TIMESTAMP(3),
    PRIMARY KEY (id),
    UNIQUE KEY uq_reglas_clave (clave),
    KEY idx_reglas_ambito (ambito, activo),
    CONSTRAINT fk_reglas_norma FOREIGN KEY (norma_id) REFERENCES normas (id) ON DELETE SET NULL,
    CONSTRAINT ck_reglas_severidad CHECK (severidad IN ('info', 'atencion', 'bloqueante')),
    CONSTRAINT ck_reglas_ambito CHECK (ambito IN ('diseno', 'taller', 'material', 'acabado'))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------------
-- 5. Artefactos calculados (por versión)
-- ---------------------------------------------------------------------------

CREATE TABLE IF NOT EXISTS planes_corte (
    id                BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    version_id        BIGINT UNSIGNED NOT NULL,
    algoritmo         VARCHAR(40)     NOT NULL DEFAULT 'guillotine-2stage-v1',
    kerf_mm           DECIMAL(4,2)    NOT NULL DEFAULT 3.20,
    orilla_mm         SMALLINT UNSIGNED NOT NULL DEFAULT 10,
    tableros          SMALLINT UNSIGNED NOT NULL DEFAULT 0,
    area_piezas_m2    DECIMAL(10,4)   NOT NULL DEFAULT 0,
    area_tableros_m2  DECIMAL(10,4)   NOT NULL DEFAULT 0,
    desperdicio_pct   DECIMAL(5,2)    NOT NULL DEFAULT 0,
    metros_corte      DECIMAL(10,2)   NOT NULL DEFAULT 0,
    detalle_json      JSON            NOT NULL COMMENT 'Tableros con piezas posicionadas y cortes',
    creado_en         DATETIME(3)     NOT NULL DEFAULT CURRENT_TIMESTAMP(3),
    PRIMARY KEY (id),
    UNIQUE KEY uq_planes_version (version_id),
    CONSTRAINT fk_planes_version FOREIGN KEY (version_id) REFERENCES diseno_versiones (id) ON DELETE CASCADE,
    CONSTRAINT ck_planes_desperdicio CHECK (desperdicio_pct >= 0 AND desperdicio_pct <= 100)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS piezas (
    id             BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    version_id     BIGINT UNSIGNED NOT NULL,
    etiqueta       VARCHAR(80)     NOT NULL,
    rol            VARCHAR(30)     NOT NULL DEFAULT 'estructura',
    material_id    BIGINT UNSIGNED NULL,
    material_sku   VARCHAR(60)     NULL,
    largo_mm       SMALLINT UNSIGNED NOT NULL,
    ancho_mm       SMALLINT UNSIGNED NOT NULL,
    espesor_mm     SMALLINT UNSIGNED NOT NULL,
    cantidad       SMALLINT UNSIGNED NOT NULL DEFAULT 1,
    veta           VARCHAR(10)     NOT NULL DEFAULT 'largo',
    tablero_idx    SMALLINT UNSIGNED NULL,
    x_mm           SMALLINT UNSIGNED NULL,
    y_mm           SMALLINT UNSIGNED NULL,
    rotada         TINYINT(1)      NOT NULL DEFAULT 0,
    canto_mm       DECIMAL(8,2)    NOT NULL DEFAULT 0,
    creado_en      DATETIME(3)     NOT NULL DEFAULT CURRENT_TIMESTAMP(3),
    PRIMARY KEY (id),
    KEY idx_piezas_version (version_id),
    KEY idx_piezas_material (material_sku),
    CONSTRAINT fk_piezas_version FOREIGN KEY (version_id) REFERENCES diseno_versiones (id) ON DELETE CASCADE,
    CONSTRAINT fk_piezas_material FOREIGN KEY (material_id) REFERENCES materiales (id) ON DELETE SET NULL,
    CONSTRAINT ck_piezas_veta CHECK (veta IN ('largo', 'ancho', 'ninguna')),
    CONSTRAINT ck_piezas_medidas CHECK (largo_mm >= 1 AND ancho_mm >= 1 AND espesor_mm >= 1)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS costos (
    id                  BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    version_id          BIGINT UNSIGNED NOT NULL,
    moneda              CHAR(3)         NOT NULL DEFAULT 'MXN',
    material_mxn        DECIMAL(12,2)   NOT NULL DEFAULT 0,
    cantos_mxn          DECIMAL(12,2)   NOT NULL DEFAULT 0,
    herrajes_mxn        DECIMAL(12,2)   NOT NULL DEFAULT 0,
    mano_obra_mxn       DECIMAL(12,2)   NOT NULL DEFAULT 0,
    consumibles_mxn     DECIMAL(12,2)   NOT NULL DEFAULT 0,
    merma_mxn           DECIMAL(12,2)   NOT NULL DEFAULT 0,
    instalacion_mxn     DECIMAL(12,2)   NOT NULL DEFAULT 0,
    traslado_mxn        DECIMAL(12,2)   NOT NULL DEFAULT 0,
    costo_directo_mxn   DECIMAL(12,2)   NOT NULL DEFAULT 0,
    margen_pct          DECIMAL(5,2)    NOT NULL DEFAULT 35.00,
    precio_sin_iva_mxn  DECIMAL(12,2)   NOT NULL DEFAULT 0,
    iva_pct             DECIMAL(5,2)    NOT NULL DEFAULT 16.00,
    precio_con_iva_mxn  DECIMAL(12,2)   NOT NULL DEFAULT 0,
    utilidad_mxn        DECIMAL(12,2)   NOT NULL DEFAULT 0,
    supuestos_json      JSON            NULL,
    calculado_en        DATETIME(3)     NOT NULL DEFAULT CURRENT_TIMESTAMP(3),
    PRIMARY KEY (id),
    UNIQUE KEY uq_costos_version (version_id),
    CONSTRAINT fk_costos_version FOREIGN KEY (version_id) REFERENCES diseno_versiones (id) ON DELETE CASCADE,
    CONSTRAINT ck_costos_margen CHECK (margen_pct >= 0 AND margen_pct <= 90)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS pasos_ensamble (
    id             BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    version_id     BIGINT UNSIGNED NOT NULL,
    orden          SMALLINT UNSIGNED NOT NULL,
    titulo         VARCHAR(190)    NOT NULL,
    descripcion    TEXT            NULL,
    herramienta    VARCHAR(190)    NULL,
    fijacion       VARCHAR(190)    NULL,
    minutos        DECIMAL(6,2)    NOT NULL DEFAULT 0,
    seguridad_json JSON            NULL,
    piezas_json    JSON            NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_pasos_version_orden (version_id, orden),
    CONSTRAINT fk_pasos_version FOREIGN KEY (version_id) REFERENCES diseno_versiones (id) ON DELETE CASCADE,
    CONSTRAINT ck_pasos_orden CHECK (orden >= 1)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------------
-- 6. Asistente, corpus y archivos
-- ---------------------------------------------------------------------------

CREATE TABLE IF NOT EXISTS conversaciones (
    id              BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    usuario_id      BIGINT UNSIGNED NOT NULL,
    diseno_id       BIGINT UNSIGNED NULL,
    titulo          VARCHAR(120)    NULL,
    creado_en       DATETIME(3)     NOT NULL DEFAULT CURRENT_TIMESTAMP(3),
    actualizado_en  DATETIME(3)     NOT NULL DEFAULT CURRENT_TIMESTAMP(3) ON UPDATE CURRENT_TIMESTAMP(3),
    PRIMARY KEY (id),
    KEY idx_conversaciones_usuario (usuario_id, actualizado_en),
    CONSTRAINT fk_conversaciones_usuario FOREIGN KEY (usuario_id) REFERENCES usuarios (id) ON DELETE CASCADE,
    CONSTRAINT fk_conversaciones_diseno FOREIGN KEY (diseno_id) REFERENCES disenos (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS mensajes_ia (
    id              BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    conversacion_id BIGINT UNSIGNED NOT NULL,
    rol             VARCHAR(12)     NOT NULL,
    contenido       MEDIUMTEXT      NOT NULL,
    fuentes_json    JSON            NULL,
    modelo          VARCHAR(80)     NULL,
    tokens_entrada  INT UNSIGNED    NULL,
    tokens_salida   INT UNSIGNED    NULL,
    creado_en       DATETIME(3)     NOT NULL DEFAULT CURRENT_TIMESTAMP(3),
    PRIMARY KEY (id),
    KEY idx_mensajes_conversacion (conversacion_id, id),
    CONSTRAINT fk_mensajes_conversacion FOREIGN KEY (conversacion_id) REFERENCES conversaciones (id) ON DELETE CASCADE,
    CONSTRAINT ck_mensajes_rol CHECK (rol IN ('user', 'assistant', 'system'))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS eventos_ia (
    id               BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    usuario_id       BIGINT UNSIGNED NULL,
    diseno_id        BIGINT UNSIGNED NULL,
    conversacion_id  BIGINT UNSIGNED NULL,
    tipo             VARCHAR(30)     NOT NULL,
    contexto_json    JSON            NULL,
    propuesta        MEDIUMTEXT      NULL,
    correccion       MEDIUMTEXT      NULL,
    aceptada         TINYINT(1)      NULL,
    modelo           VARCHAR(80)     NULL,
    latencia_ms      INT UNSIGNED    NULL,
    creado_en        DATETIME(3)     NOT NULL DEFAULT CURRENT_TIMESTAMP(3),
    PRIMARY KEY (id),
    KEY idx_eventos_tipo (tipo, creado_en),
    KEY idx_eventos_usuario (usuario_id, creado_en),
    CONSTRAINT fk_eventos_usuario FOREIGN KEY (usuario_id) REFERENCES usuarios (id) ON DELETE SET NULL,
    CONSTRAINT fk_eventos_diseno FOREIGN KEY (diseno_id) REFERENCES disenos (id) ON DELETE SET NULL,
    CONSTRAINT fk_eventos_conversacion FOREIGN KEY (conversacion_id) REFERENCES conversaciones (id) ON DELETE SET NULL,
    CONSTRAINT ck_eventos_tipo CHECK (tipo IN ('consulta', 'sugerencia', 'aceptacion', 'correccion', 'descarte'))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS corpus_ia (
    id              BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    tipo            VARCHAR(30)     NOT NULL,
    ref_tabla       VARCHAR(40)     NULL,
    ref_id          BIGINT UNSIGNED NULL,
    titulo          VARCHAR(190)    NOT NULL,
    texto           MEDIUMTEXT      NOT NULL,
    url             VARCHAR(255)    NULL,
    tokens          INT UNSIGNED    NULL,
    actualizado_en  DATETIME(3)     NOT NULL DEFAULT CURRENT_TIMESTAMP(3) ON UPDATE CURRENT_TIMESTAMP(3),
    PRIMARY KEY (id),
    KEY idx_corpus_tipo (tipo),
    FULLTEXT KEY ft_corpus_texto (titulo, texto),
    CONSTRAINT ck_corpus_tipo CHECK (tipo IN ('norma', 'material', 'acabado', 'herramienta', 'guia', 'plantilla', 'faq'))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS archivos (
    id          BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    usuario_id  BIGINT UNSIGNED NULL,
    tipo        VARCHAR(20)     NOT NULL DEFAULT 'foto',
    ruta        VARCHAR(255)    NOT NULL,
    mime        VARCHAR(80)     NOT NULL,
    bytes       INT UNSIGNED    NOT NULL DEFAULT 0,
    ancho_px    INT UNSIGNED    NULL,
    alto_px     INT UNSIGNED    NULL,
    sha256      CHAR(64)        NULL,
    creado_en   DATETIME(3)     NOT NULL DEFAULT CURRENT_TIMESTAMP(3),
    PRIMARY KEY (id),
    KEY idx_archivos_usuario (usuario_id),
    KEY idx_archivos_sha (sha256),
    CONSTRAINT fk_archivos_usuario FOREIGN KEY (usuario_id) REFERENCES usuarios (id) ON DELETE SET NULL,
    CONSTRAINT ck_archivos_tipo CHECK (tipo IN ('foto', 'boceto', 'plano', 'pdf', 'otro'))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------------
-- 7. Operación
-- ---------------------------------------------------------------------------

CREATE TABLE IF NOT EXISTS auditoria (
    id          BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    usuario_id  BIGINT UNSIGNED NULL,
    accion      VARCHAR(60)     NOT NULL,
    entidad     VARCHAR(40)     NULL,
    entidad_id  BIGINT UNSIGNED NULL,
    datos_json  JSON            NULL,
    ip          VARCHAR(45)     NULL,
    user_agent  VARCHAR(255)    NULL,
    creado_en   DATETIME(3)     NOT NULL DEFAULT CURRENT_TIMESTAMP(3),
    PRIMARY KEY (id),
    KEY idx_auditoria_entidad (entidad, entidad_id),
    KEY idx_auditoria_fecha (creado_en),
    CONSTRAINT fk_auditoria_usuario FOREIGN KEY (usuario_id) REFERENCES usuarios (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS configuracion (
    id              BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    clave           VARCHAR(60)     NOT NULL,
    valor_json      JSON            NOT NULL,
    descripcion     VARCHAR(255)    NULL,
    actualizado_en  DATETIME(3)     NOT NULL DEFAULT CURRENT_TIMESTAMP(3) ON UPDATE CURRENT_TIMESTAMP(3),
    PRIMARY KEY (id),
    UNIQUE KEY uq_configuracion_clave (clave)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------------
-- 8. Valores de arranque (idempotentes)
-- ---------------------------------------------------------------------------

INSERT INTO configuracion (clave, valor_json, descripcion)
SELECT 'taller.iva_pct', '16', 'IVA vigente en México'
WHERE NOT EXISTS (SELECT 1 FROM configuracion WHERE clave = 'taller.iva_pct');

INSERT INTO configuracion (clave, valor_json, descripcion)
SELECT 'taller.merma_pct', '10', 'Merma de tablero por defecto'
WHERE NOT EXISTS (SELECT 1 FROM configuracion WHERE clave = 'taller.merma_pct');

INSERT INTO configuracion (clave, valor_json, descripcion)
SELECT 'taller.margen_default', '0.35', 'Margen sobre precio por defecto'
WHERE NOT EXISTS (SELECT 1 FROM configuracion WHERE clave = 'taller.margen_default');

INSERT INTO configuracion (clave, valor_json, descripcion)
SELECT 'corte.kerf_mm', '3.2', 'Kerf de escuadradora en mm'
WHERE NOT EXISTS (SELECT 1 FROM configuracion WHERE clave = 'corte.kerf_mm');

INSERT INTO configuracion (clave, valor_json, descripcion)
SELECT 'corte.orilla_mm', '10', 'Recorte de orilla por lado'
WHERE NOT EXISTS (SELECT 1 FROM configuracion WHERE clave = 'corte.orilla_mm');

-- Fase 3: biblioteca y RAG local (MariaDB)
ALTER TABLE corpus_ia ADD COLUMN IF NOT EXISTS usuario_id BIGINT NULL;
ALTER TABLE corpus_ia ADD COLUMN IF NOT EXISTS documento_id BIGINT NULL;
ALTER TABLE corpus_ia ADD COLUMN IF NOT EXISTS pagina INT NULL;
ALTER TABLE corpus_ia ADD COLUMN IF NOT EXISTS chunk_idx INT NULL;
ALTER TABLE corpus_ia ADD COLUMN IF NOT EXISTS fuente_nombre VARCHAR(255) NULL;
ALTER TABLE corpus_ia ADD COLUMN IF NOT EXISTS hash CHAR(64) NULL;
ALTER TABLE corpus_ia ADD COLUMN IF NOT EXISTS activo TINYINT(1) NOT NULL DEFAULT 1;

CREATE TABLE IF NOT EXISTS biblioteca_documentos (
    id          BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    usuario_id  BIGINT UNSIGNED NOT NULL,
    nombre      VARCHAR(255) NOT NULL,
    ruta        VARCHAR(255) NOT NULL,
    mime        VARCHAR(80) NOT NULL,
    bytes       INT UNSIGNED NOT NULL DEFAULT 0,
    hash        CHAR(64) NOT NULL,
    paginas     SMALLINT UNSIGNED NOT NULL DEFAULT 0,
    fragmentos  SMALLINT UNSIGNED NOT NULL DEFAULT 0,
    estado      VARCHAR(20) NOT NULL DEFAULT 'listo',
    creado_en   DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3),
    KEY idx_biblioteca_usuario (usuario_id, creado_en),
    CONSTRAINT fk_biblioteca_usuario FOREIGN KEY (usuario_id) REFERENCES usuarios (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Fase 2: bocetos sobre foto de referencia (MariaDB)
CREATE TABLE IF NOT EXISTS bocetos (
    id                BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    usuario_id        BIGINT UNSIGNED NOT NULL,
    nombre            VARCHAR(160) NOT NULL,
    imagen_ruta       VARCHAR(255) NULL,
    imagen_mime       VARCHAR(80) NULL,
    ancho_px          INT UNSIGNED NULL,
    alto_px           INT UNSIGNED NULL,
    calibracion_json  JSON NULL,
    trazos_json       JSON NULL,
    espacio_json      JSON NULL,
    creado_en         DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3),
    actualizado_en    DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3),
    KEY idx_bocetos_usuario (usuario_id, actualizado_en),
    CONSTRAINT fk_bocetos_usuario FOREIGN KEY (usuario_id) REFERENCES usuarios (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Editor de planos paramétricos (MariaDB)
CREATE TABLE IF NOT EXISTS planes (
    id               BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    usuario_id       BIGINT UNSIGNED NOT NULL,
    clave            VARCHAR(80) NOT NULL,
    nombre           VARCHAR(160) NOT NULL,
    categoria        VARCHAR(40) NOT NULL DEFAULT 'Taller',
    descripcion      TEXT NULL,
    definicion_json  JSON NOT NULL,
    publico          TINYINT(1) NOT NULL DEFAULT 0,
    creado_en        DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3),
    actualizado_en   DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3),
    UNIQUE KEY uq_planes_usuario_clave (usuario_id, clave),
    KEY idx_planes_usuario (usuario_id, actualizado_en),
    KEY idx_planes_publico (publico, clave),
    CONSTRAINT fk_planes_usuario FOREIGN KEY (usuario_id) REFERENCES usuarios (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dimensiones extraídas del corpus global (MariaDB)
CREATE TABLE IF NOT EXISTS corpus_dimensiones (
    id              BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    corpus_id       BIGINT UNSIGNED NOT NULL,
    fuente_nombre   VARCHAR(255) NOT NULL,
    pagina          INT NULL,
    unidad          VARCHAR(10) NOT NULL,
    valor_original  DECIMAL(12,3) NOT NULL,
    valor_mm        INT NOT NULL,
    tipo            VARCHAR(20) NOT NULL DEFAULT 'otro',
    contexto        TEXT NULL,
    confianza       DECIMAL(3,2) NOT NULL DEFAULT 0.80,
    hash            CHAR(64) NOT NULL,
    creado_en       DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3),
    UNIQUE KEY uq_dimensiones_hash (hash),
    KEY idx_dimensiones_tipo (tipo, valor_mm),
    KEY idx_dimensiones_fuente (fuente_nombre, pagina),
    CONSTRAINT fk_dimensiones_corpus FOREIGN KEY (corpus_id) REFERENCES corpus_ia (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Piezas candidatas agrupadas (MariaDB)
CREATE TABLE IF NOT EXISTS corpus_piezas (
    id              BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    corpus_id       BIGINT UNSIGNED NOT NULL,
    fuente_nombre   VARCHAR(255) NOT NULL,
    pagina          INT NULL,
    nombre          VARCHAR(100) NOT NULL,
    cantidad        INT NOT NULL DEFAULT 1,
    largo_mm        INT NOT NULL,
    ancho_mm        INT NOT NULL,
    espesor_mm      INT NOT NULL,
    confianza       DECIMAL(3,2) NOT NULL DEFAULT 0.55,
    contexto        TEXT NULL,
    hash            CHAR(64) NOT NULL,
    creado_en       DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3),
    UNIQUE KEY uq_piezas_hash (hash),
    KEY idx_piezas_fuente (fuente_nombre, pagina),
    KEY idx_piezas_nombre (nombre),
    CONSTRAINT fk_piezas_corpus FOREIGN KEY (corpus_id) REFERENCES corpus_ia (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Solicitudes para ampliar el conocimiento (MariaDB)
CREATE TABLE IF NOT EXISTS solicitudes_conocimiento (
    id          BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    usuario_id  BIGINT UNSIGNED NULL,
    peticion    TEXT NOT NULL,
    objeto      VARCHAR(160) NULL,
    temas_json  JSON NULL,
    estado      VARCHAR(20) NOT NULL DEFAULT 'pendiente',
    creado_en   DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3),
    CONSTRAINT fk_solicitudes_usuario FOREIGN KEY (usuario_id) REFERENCES usuarios (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Claves de proveedores de IA gratuitos (MariaDB)
CREATE TABLE IF NOT EXISTS proveedores_ia (
    id              BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    usuario_id      BIGINT UNSIGNED NOT NULL,
    proveedor       VARCHAR(30) NOT NULL,
    etiqueta        VARCHAR(120) NOT NULL,
    modelo          VARCHAR(120) NOT NULL,
    base_url        VARCHAR(255) NULL,
    clave_cifrada   TEXT NOT NULL,
    clave_ultimos   VARCHAR(8) NOT NULL,
    activo          TINYINT NOT NULL DEFAULT 0,
    creado_en       DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3),
    actualizado_en  DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3),
    CONSTRAINT fk_proveedores_ia_usuario FOREIGN KEY (usuario_id) REFERENCES usuarios (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

ALTER TABLE proveedores_ia ADD COLUMN IF NOT EXISTS base_url VARCHAR(255) NULL;

-- Endpoint del gateway de visión (MariaDB)
CREATE TABLE IF NOT EXISTS vision_endpoint (
    id              SMALLINT PRIMARY KEY,
    url             VARCHAR(255) NOT NULL,
    token_cifrado   TEXT NOT NULL,
    modelo          VARCHAR(120) NOT NULL,
    actualizado_en  DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
