-- TallerAbierto · verificación automática de correo para nuevas inscripciones
ALTER TABLE directorio.talleres
    ADD COLUMN IF NOT EXISTS correo_verificado_en     TIMESTAMPTZ,
    ADD COLUMN IF NOT EXISTS token_verificacion_hash  CHAR(64),
    ADD COLUMN IF NOT EXISTS token_verificacion_expira TIMESTAMPTZ,
    ADD COLUMN IF NOT EXISTS whatsapp_verificado_en   TIMESTAMPTZ;

CREATE INDEX IF NOT EXISTS idx_talleres_token_verificacion
    ON directorio.talleres (token_verificacion_hash)
    WHERE token_verificacion_hash IS NOT NULL;

COMMENT ON COLUMN directorio.talleres.correo_verificado_en IS 'Correo confirmado por enlace de un solo uso';
COMMENT ON COLUMN directorio.talleres.whatsapp_verificado_en IS 'Reservado para OTP de WhatsApp (fase 2)';
