-- TallerAbierto · catálogo abierto de oficios
-- Categorías, oficios propuestos por la comunidad y fecha de alta.
ALTER TABLE directorio.oficios
    ADD COLUMN IF NOT EXISTS categoria  VARCHAR(30) NOT NULL DEFAULT 'tecnico',
    ADD COLUMN IF NOT EXISTS propuesto  BOOLEAN NOT NULL DEFAULT false,
    ADD COLUMN IF NOT EXISTS creado_en  TIMESTAMPTZ NOT NULL DEFAULT now();

CREATE INDEX IF NOT EXISTS idx_oficios_categoria ON directorio.oficios (categoria, activo, orden);

COMMENT ON COLUMN directorio.oficios.categoria IS 'tecnico | servicios | campo | urbano | artesanal';
COMMENT ON COLUMN directorio.oficios.propuesto IS 'true si lo propuso un usuario y aún no lo revisa administración';
