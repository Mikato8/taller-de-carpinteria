-- TallerAbierto · logo opcional y portada 16:10
ALTER TABLE directorio.talleres
    ADD COLUMN IF NOT EXISTS logo VARCHAR(200);

COMMENT ON COLUMN directorio.talleres.logo IS 'Ruta del logo PNG con transparencia (uploads/logos/...)';
