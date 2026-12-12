-- TallerAbierto · datos de confianza para los perfiles de ejemplo
-- Rellena persona responsable, foto, galería, experiencia, respuesta y verificación.
-- Solo toca perfiles con es_demo = true.

UPDATE directorio.talleres t
SET responsable      = v.responsable,
    foto             = 'oficios/' || v.oficio || '/' || v.foto || '.jpg',
    galeria          = jsonb_build_array(
                         'oficios/' || v.oficio || '/' || v.foto || '.jpg',
                         'oficios/' || v.oficio || '/' || ((v.foto % 4) + 1) || '.jpg',
                         'oficios/' || v.oficio || '/' || (((v.foto + 1) % 4) + 1) || '.jpg'
                       ),
    anos_experiencia = v.anos,
    trabajos         = v.trabajos,
    respuesta_min    = v.respuesta,
    miembro_desde    = v.miembro,
    verificado_en    = v.verificado,
    ver_nivel        = v.nivel
FROM (VALUES
 ('herreria-ramirez','Juan Ramírez','herreria',1,18,240,45,DATE '2024-02-14',DATE '2024-02-20',3),
 ('forja-y-diseno','Óscar Delgadillo','herreria',2,12,140,60,DATE '2024-06-03',DATE '2024-06-10',2),
 ('metalurgica-del-sur','Rafael Partida','herreria',3,22,310,90,DATE '2024-09-18',DATE '2024-09-25',3),
 ('carpinteria-soto','Martín Soto','carpinteria',1,16,190,40,DATE '2024-01-22',DATE '2024-02-01',3),
 ('maderas-y-formas','Efraín Luna','carpinteria',2,10,120,75,DATE '2024-11-05',DATE '2024-11-12',2),
 ('taller-la-curva','Gerardo Curiel','carpinteria',3,20,260,120,DATE '2024-04-16',DATE '2024-04-24',3),
 ('electricidad-nova','Iván Nava','electricidad',1,14,220,30,DATE '2024-03-08',DATE '2024-03-15',3),
 ('tableros-y-redes','Sergio Huerta','electricidad',2,19,180,60,DATE '2024-07-21',DATE '2024-07-28',2),
 ('electricos-del-valle','Alma Del Valle','electricidad',3,9,95,45,DATE '2025-01-13',DATE '2025-01-20',2),
 ('panaderia-la-espiga','Rosa Espinoza','panaderia',1,25,520,20,DATE '2023-12-01',DATE '2023-12-08',3),
 ('obrador-san-miguel','Miguel Ángel Ríos','panaderia',2,11,240,25,DATE '2024-10-02',DATE '2024-10-09',2),
 ('pasteleria-la-terraza','Teresa Lomelí','panaderia',3,15,300,60,DATE '2024-05-11',DATE '2024-05-18',2),
 ('taller-mecanico-cruz','Cruz Salazar','mecanica',1,21,410,50,DATE '2024-02-27',DATE '2024-03-05',3),
 ('autoservicio-zapopan','Ricardo Aceves','mecanica',2,13,210,65,DATE '2024-08-14',DATE '2024-08-21',2),
 ('hojalateria-el-rayo','Raymundo Plascencia','mecanica',3,17,160,90,DATE '2024-12-03',DATE '2024-12-10',2),
 ('aluminio-central','Adrián Alcalá','aluminio',1,12,150,40,DATE '2024-04-02',DATE '2024-04-09',3),
 ('canceleria-norte','Norma Padilla','aluminio',2,8,90,55,DATE '2025-02-10',DATE '2025-02-17',2),
 ('aluminios-del-lago','Luis Lago','aluminio',3,24,280,120,DATE '2024-06-25',DATE '2024-07-02',3),
 ('plomeria-servicio-ya','José Servín','plomeria',1,16,350,20,DATE '2024-01-08',DATE '2024-01-15',3),
 ('hidraulica-gdl','Héctor Ibarra','plomeria',2,18,200,60,DATE '2024-09-02',DATE '2024-09-09',2),
 ('fuller-y-asociados','Enrique Fuller','plomeria',3,27,330,90,DATE '2024-03-19',DATE '2024-03-26',3),
 ('construcciones-hernandez','Laura Hernández','albanileria',1,19,170,70,DATE '2024-05-06',DATE '2024-05-13',3),
 ('albanileria-don-juan','Juan Robles','albanileria',2,30,240,110,DATE '2024-10-21',DATE '2024-10-28',2),
 ('obra-fina-gdl','Gabriel Fino','albanileria',3,11,85,80,DATE '2025-03-04',DATE '2025-03-11',2)
) AS v(slug, responsable, oficio, foto, anos, trabajos, respuesta, miembro, verificado, nivel)
WHERE t.slug = v.slug AND t.es_demo;

UPDATE directorio.resenas r
SET trabajo = v.trabajo,
    respuesta = v.respuesta
FROM (VALUES
 ('herreria-ramirez','Mariana G.','Reja de 2.4 m instalada','Gracias, Mariana. Cualquier ajuste de la reja nos hablas.'),
 ('herreria-ramirez','José Luis R.','Portón corredizo de 3 m','Gracias por la confianza, José Luis.'),
 ('carpinteria-soto','Ana P.','Clóset a medida 2.40 m','Gracias, Ana. Que lo disfrutes.'),
 ('carpinteria-soto','Ricardo M.','Reparación de puerta','Gracias, Ricardo. Lo del día extra fue por el secado de la madera.'),
 ('electricidad-nova','Patricia L.','Diagnóstico y corrección de falla','Gracias, Patricia. Cualquier cosa nos marcas.'),
 ('panaderia-la-espiga','Sofía H.','Pedido para cumpleaños','Gracias, Sofía. Nos alegra que llegara a tiempo.'),
 ('taller-mecanico-cruz','Diego A.','Diagnóstico por escáner','Gracias, Diego. Preferimos decir la verdad antes que cambiar piezas.'),
 ('plomeria-servicio-ya','Lupita V.','Reparación de fuga en baño','Gracias, Lupita. Para urgencias estamos al pendiente.'),
 ('aluminio-central','Héctor N.','Ventanas de 1.5 m²','Gracias, Héctor. Cualquier ajuste de sellado lo vemos.'),
 ('construcciones-hernandez','Rosa E.','Remodelación de baño','Gracias, Rosa. Nos faltó un detalle de limpieza y lo corregimos.'),
 ('panaderia-la-espiga','Emilio C.','Docena de conchas para oficina','Gracias, Emilio. Buen provecho.'),
 ('electricidad-nova','Jorge T.','Centro de carga 8 circuitos','Gracias, Jorge. Dejamos el diagrama pegado en el tablero.')
) AS v(slug, autor, trabajo, respuesta)
JOIN directorio.talleres t ON t.slug = v.slug
WHERE r.taller_id = t.id AND r.autor_nombre = v.autor;
