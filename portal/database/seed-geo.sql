-- Coordenadas aproximadas por colonia para el mapa del MVP.
-- Se sustituirán por el domicilio exacto al verificar cada taller.
UPDATE directorio.talleres SET lat = v.lat, lng = v.lng
FROM (VALUES
 ('Doctores', 20.6685, -103.3540),
 ('Americana', 20.6712, -103.3720),
 ('Tlaquepaque Centro', 20.6398, -103.3125),
 ('Analco', 20.6648, -103.3455),
 ('Santa Tere', 20.6810, -103.3730),
 ('Providencia', 20.7005, -103.3900),
 ('Moderna', 20.6620, -103.3605),
 ('Zapopan Centro', 20.7215, -103.3915),
 ('Jardines del Bosque', 20.6710, -103.3955),
 ('Roma', 20.6650, -103.3800),
 ('Chapalita', 20.6655, -103.4055),
 ('Centro', 20.6730, -103.3470),
 ('Oblatos', 20.6800, -103.3150),
 ('Zapopan', 20.7215, -103.3915),
 ('Tetlán', 20.6650, -103.2900),
 ('Tlaquepaque', 20.6398, -103.3125),
 ('Tonalá Centro', 20.6240, -103.2435)
) AS v(colonia, lat, lng)
WHERE directorio.talleres.colonia = v.colonia;
