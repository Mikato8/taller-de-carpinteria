-- TallerAbierto · migración de confianza (perfiles de maestros)
-- Añade los campos que sostienen la capa de confianza: persona, foto, galería,
-- experiencia, respuesta, miembro desde y verificación por niveles.
-- Idempotente: se puede correr varias veces.

ALTER TABLE directorio.talleres
    ADD COLUMN IF NOT EXISTS responsable      VARCHAR(120),
    ADD COLUMN IF NOT EXISTS foto             VARCHAR(200),
    ADD COLUMN IF NOT EXISTS galeria          JSONB NOT NULL DEFAULT '[]'::jsonb,
    ADD COLUMN IF NOT EXISTS anos_experiencia SMALLINT,
    ADD COLUMN IF NOT EXISTS trabajos         INTEGER,
    ADD COLUMN IF NOT EXISTS respuesta_min    SMALLINT,
    ADD COLUMN IF NOT EXISTS miembro_desde    DATE,
    ADD COLUMN IF NOT EXISTS verificado_en    DATE,
    ADD COLUMN IF NOT EXISTS ver_nivel        SMALLINT NOT NULL DEFAULT 0;

ALTER TABLE directorio.resenas
    ADD COLUMN IF NOT EXISTS verificada BOOLEAN NOT NULL DEFAULT false,
    ADD COLUMN IF NOT EXISTS trabajo    VARCHAR(160),
    ADD COLUMN IF NOT EXISTS respuesta  TEXT;

COMMENT ON COLUMN directorio.talleres.responsable IS 'Nombre de la persona que responde por el oficio';
COMMENT ON COLUMN directorio.talleres.foto IS 'Ruta relativa de la foto de portada (assets/oficios/...)';
COMMENT ON COLUMN directorio.talleres.ver_nivel IS '0 sin verificar, 1 identidad, 2 identidad+domicilio, 3 identidad+domicilio+referencias';
COMMENT ON COLUMN directorio.resenas.verificada IS 'Reseña ligada a una solicitud de contacto con trabajo confirmado';
