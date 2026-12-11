-- TallerAbierto · datos semilla del MVP (demostración)
-- Los talleres con es_demo = true son ilustrativos: no tienen teléfono ni WhatsApp real.
SET client_encoding TO 'UTF8';

INSERT INTO directorio.oficios (id, slug, nombre, descripcion, icono, orden) VALUES
 (1,'herreria','Herrería y soldadura','Rejas, portones, protecciones y estructura metálica','reja',1),
 (2,'carpinteria','Carpintería y muebles','Clósets, cocinas, muebles a medida y reparación','madera',2),
 (3,'electricidad','Electricidad','Instalaciones, tableros, fallas e iluminación','rayo',3),
 (4,'panaderia','Panadería','Pan de temporada, pastelería y pedidos por encargo','trigo',4),
 (5,'mecanica','Mecánica automotriz','Servicio, diagnóstico, hojalatería y pintura','motor',5),
 (6,'aluminio','Aluminio y cancelería','Ventanas, puertas, domos y barandales','ventana',6),
 (7,'plomeria','Plomería','Fugas, calentadores e instalaciones hidráulicas','tuberia',7),
 (8,'albanileria','Albañilería','Obra, remodelación, aplanados y pisos','ladrillo',8)
ON CONFLICT (id) DO NOTHING;
SELECT setval(pg_get_serial_sequence('directorio.oficios','id'), (SELECT max(id) FROM directorio.oficios));

INSERT INTO directorio.talleres
 (slug,nombre,oficio_id,descripcion,colonia,municipio,precio_desde_centavos,precio_nota,horario,verificado,destacado,rating,resenas_count,es_demo,estado)
VALUES
 ('herreria-ramirez','Herrería Ramírez',1,'Rejas, portones corredizos y protecciones a medida. Trabajamos con perfil cuadrado y redondo, soldadura y acabado anticorrosivo.','Doctores','Guadalajara',180000,'Reja de 2.4 m instalada','Lun a sáb · 9:00–18:00',true,true,4.9,38,true,'publicado'),
 ('forja-y-diseno','Forja y Diseño',1,'Herrería artística y estructuras metálicas para casa y negocio. Diseño previo y presupuesto sin costo.','Americana','Guadalajara',250000,'Portón de 3 m','Lun a vie · 9:00–17:00',true,false,4.7,21,true,'publicado'),
 ('metalurgica-del-sur','Metalúrgica del Sur',1,'Estructuras, escaleras, barandales y mantenimiento de herrería existente.','Tlaquepaque Centro','Tlaquepaque',220000,'Barandal por metro','Lun a sáb · 8:00–17:00',false,false,4.5,12,true,'publicado'),
 ('carpinteria-soto','Carpintería Soto',2,'Clósets, cocinas y muebles a medida en MDF y madera. Corte, ensamble e instalación.','Analco','Guadalajara',420000,'Clóset de 2.40 m','Lun a sáb · 9:00–18:00',true,true,5.0,21,true,'publicado'),
 ('maderas-y-formas','Maderas y Formas',2,'Muebles de pino y encino, reparación de puertas y ajustes de herrajes.','Santa Tere','Guadalajara',250000,'Puerta de pino','Lun a vie · 10:00–19:00',true,false,4.8,17,true,'publicado'),
 ('taller-la-curva','Taller La Curva',2,'Cocinas integrales y closets con diseño. Cotización con plano y lista de corte.','Providencia','Guadalajara',680000,'Cocina lineal de 3 m','Lun a vie · 9:00–18:00',false,false,4.6,9,true,'publicado'),
 ('electricidad-nova','Electricidad Nova',3,'Instalaciones residenciales, cambio de tableros y corrección de fallas. Diagnóstico con medición.','Moderna','Guadalajara',90000,'Visita y diagnóstico','Lun a sáb · 8:00–19:00',true,true,4.9,44,true,'publicado'),
 ('tableros-y-redes','Tableros y Redes',3,'Tableros eléctricos, centros de carga, tierra física y preparación para aire acondicionado.','Zapopan Centro','Zapopan',150000,'Cambio de centro de carga','Lun a vie · 9:00–18:00',true,false,4.7,26,true,'publicado'),
 ('electricos-del-valle','Eléctricos del Valle',3,'Reparación de instalaciones, apagadores, contactos y luminarias. Atención de urgencias.','Jardines del Bosque','Guadalajara',70000,'Revisión de circuito','Todos los días · 8:00–21:00',false,false,4.4,15,true,'publicado'),
 ('panaderia-la-espiga','Panadería La Espiga',4,'Pan de masa madre, conchas y pan de temporada. Pedidos por encargo para eventos.','Roma','Guadalajara',12000,'Hogaza de 800 g','Mar a dom · 6:00–20:00',true,true,4.8,64,true,'publicado'),
 ('obrador-san-miguel','Obrador San Miguel',4,'Pan artesanal y repostería casera. Entrega a domicilio en la zona.','Chapalita','Guadalajara',9000,'Docena de conchas','Lun a sáb · 7:00–19:00',true,false,4.9,37,true,'publicado'),
 ('pasteleria-la-terraza','Pastelería La Terraza',4,'Pasteles, gelatinas y postres por encargo. Diseño para cumpleaños y bautizos.','Centro','Guadalajara',35000,'Pastel para 10 personas','Lun a sáb · 9:00–19:00',false,false,4.6,22,true,'publicado'),
 ('taller-mecanico-cruz','Taller Mecánico Cruz',5,'Servicio preventivo, diagnóstico por escáner y reparación de motor. Presupuesto antes de intervenir.','Oblatos','Guadalajara',45000,'Diagnóstico por escáner','Lun a sáb · 8:00–18:00',true,true,4.8,53,true,'publicado'),
 ('autoservicio-zapopan','Auto Servicio Zapopan',5,'Frenos, suspensión, afinación y cambio de aceite. Refacciones originales y genéricas.','Zapopan','Zapopan',35000,'Afinación menor','Lun a vie · 9:00–18:00',true,false,4.6,31,true,'publicado'),
 ('hojalateria-el-rayo','Hojalatería El Rayo',5,'Hojalatería y pintura, reparación de golpes y pulido. Trabajo con evidencia fotográfica.','Tetlán','Guadalajara',120000,'Reparación de salpicadera','Lun a sáb · 9:00–18:00',false,false,4.5,19,true,'publicado'),
 ('aluminio-central','Aluminio Central',6,'Ventanas, puertas y domos de aluminio y vidrio. Medición e instalación.','Chapalita','Guadalajara',280000,'Ventana de 1.5 m²','Lun a vie · 9:00–18:00',true,true,4.7,28,true,'publicado'),
 ('canceleria-norte','Cancelería Norte',6,'Canceles de baño, barandales y protecciones de aluminio.','Santa Tere','Guadalajara',160000,'Cancel de baño','Lun a sáb · 9:00–17:00',true,false,4.5,14,true,'publicado'),
 ('aluminios-del-lago','Aluminios del Lago',6,'Fachadas y ventanería para locales comerciales. Proyecto y fabricación.','Americana','Guadalajara',450000,'Fachada por m²','Lun a vie · 8:00–18:00',false,false,4.4,8,true,'publicado'),
 ('plomeria-servicio-ya','Plomería Servicio Ya',7,'Fugas, destapes, cambio de tubería y calentadores. Respuesta el mismo día.','Centro','Guadalajara',60000,'Visita y reparación menor','Todos los días · 7:00–21:00',true,true,4.9,61,true,'publicado'),
 ('hidraulica-gdl','Hidráulica GDL',7,'Instalaciones hidráulicas y sanitarias para obra nueva y remodelación.','Moderna','Guadalajara',95000,'Punto hidráulico','Lun a sáb · 8:00–18:00',true,false,4.6,23,true,'publicado'),
 ('fuller-y-asociados','Fuller y Asociados',7,'Cambio de calentadores, bombas y cisternas. Garantía por escrito.','Zapopan Centro','Zapopan',80000,'Cambio de calentador','Lun a vie · 9:00–18:00',false,false,4.5,11,true,'publicado'),
 ('construcciones-hernandez','Construcciones Hernández',8,'Obra y remodelación: aplanados, pisos, muros y banquetas. Presupuesto por etapas.','Tlaquepaque','Tlaquepaque',350000,'Remodelación de baño','Lun a sáb · 8:00–18:00',true,true,4.7,33,true,'publicado'),
 ('albanileria-don-juan','Albañilería Don Juan',8,'Trabajos de albañilería menor: resanes, losetas, bardas y pisos.','Tonalá Centro','Tonalá',180000,'Resane y pintura por m²','Lun a sáb · 8:00–17:00',false,false,4.4,16,true,'publicado'),
 ('obra-fina-gdl','Obra Fina GDL',8,'Acabados finos, plafones, pisos laminados y remodelación de interiores.','Providencia','Guadalajara',450000,'Remodelación de sala','Lun a vie · 9:00–18:00',false,false,4.6,12,true,'publicado')
ON CONFLICT (slug) DO NOTHING;

-- Servicios de ejemplo para las fichas más completas
INSERT INTO directorio.servicios (taller_id, nombre, precio_desde_centavos, unidad, orden)
SELECT t.id, s.nombre, s.precio, s.unidad, s.orden
FROM (VALUES
 ('herreria-ramirez','Reja de protección por metro lineal',95000,'m',1),
 ('herreria-ramirez','Portón corredizo instalado',1800000,'portón',2),
 ('carpinteria-soto','Clóset a medida por metro lineal',220000,'m',1),
 ('carpinteria-soto','Reparación de puerta y herrajes',45000,'servicio',2),
 ('electricidad-nova','Diagnóstico de instalación',50000,'visita',1),
 ('electricidad-nova','Centro de carga 8 circuitos',320000,'servicio',2),
 ('panaderia-la-espiga','Hogaza de masa madre 800 g',12000,'pieza',1),
 ('panaderia-la-espiga','Pedido especial para evento',60000,'pedido',2),
 ('taller-mecanico-cruz','Diagnóstico por escáner',45000,'servicio',1),
 ('taller-mecanico-cruz','Afinación mayor',180000,'servicio',2),
 ('plomeria-servicio-ya','Reparación de fuga',60000,'servicio',1),
 ('plomeria-servicio-ya','Cambio de calentador',220000,'servicio',2)
) AS s(slug, nombre, precio, unidad, orden)
JOIN directorio.talleres t ON t.slug = s.slug
WHERE NOT EXISTS (SELECT 1 FROM directorio.servicios x WHERE x.taller_id = t.id AND x.nombre = s.nombre);

-- Reseñas de ejemplo (ficticias, marcadas por el contexto de demostración)
INSERT INTO directorio.resenas (taller_id, autor_nombre, calificacion, texto)
SELECT t.id, r.autor, r.cal, r.texto
FROM (VALUES
 ('herreria-ramirez','Mariana G.',5,'Llegó puntual, midió y en tres días instaló la reja. Quedó muy bien y limpió al terminar.'),
 ('herreria-ramirez','José Luis R.',5,'Buen precio y trabajo limpio. Me explicó qué perfil convenía para el portón.'),
 ('carpinteria-soto','Ana P.',5,'El clóset quedó exacto. Me pasó el despiece y respetó el presupuesto.'),
 ('carpinteria-soto','Ricardo M.',4,'Buen trabajo, tardó un día más de lo previsto pero avisó.'),
 ('electricidad-nova','Patricia L.',5,'Encontró la falla que otro electricista no pudo. Explicó todo con calma.'),
 ('panaderia-la-espiga','Sofía H.',5,'El pan de masa madre es de otro nivel. El pedido para el cumpleaños llegó a tiempo.'),
 ('taller-mecanico-cruz','Diego A.',5,'Diagnóstico honesto: no me cambió piezas que no hacían falta.'),
 ('plomeria-servicio-ya','Lupita V.',5,'Vinieron el mismo día y arreglaron la fuga del baño. Muy amables.'),
 ('aluminio-central','Héctor N.',5,'Las ventanas quedaron bien selladas y a tiempo.'),
 ('construcciones-hernandez','Rosa E.',4,'Cumplieron con la remodelación y dejaron el área limpia.'),
 ('panaderia-la-espiga','Emilio C.',5,'Pedí conchas para la oficina y volaron. Volveré a pedir.'),
 ('electricidad-nova','Jorge T.',5,'Instaló el centro de carga y etiquetó cada circuito. Muy ordenado.')
) AS r(slug, autor, cal, texto)
JOIN directorio.talleres t ON t.slug = r.slug
WHERE NOT EXISTS (SELECT 1 FROM directorio.resenas x WHERE x.taller_id = t.id AND x.autor_nombre = r.autor);
