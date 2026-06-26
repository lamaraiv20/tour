-- Migración: detalle de paquete + flujo de reserva completo
USE tours_db;

-- 1) Horarios en paquetes (todos inician 06:30; hora_fin = duración aprox.)
ALTER TABLE paquetes
  ADD COLUMN IF NOT EXISTS hora_inicio TIME NOT NULL DEFAULT '06:30:00' AFTER punto_encuentro,
  ADD COLUMN IF NOT EXISTS hora_fin    TIME NULL AFTER hora_inicio;

-- 2) Datos extra del titular en clientes
ALTER TABLE clientes
  ADD COLUMN IF NOT EXISTS carnet            VARCHAR(30) NULL AFTER numero_celular,
  ADD COLUMN IF NOT EXISTS telefono_remplazo VARCHAR(20) NULL AFTER carnet;

-- 3) Menú por paquete (almuerzo: varias opciones / refrigerio: una)
CREATE TABLE IF NOT EXISTS paquete_menu (
  id          INT UNSIGNED NOT NULL AUTO_INCREMENT,
  paquete_id  INT UNSIGNED NOT NULL,
  tipo        ENUM('almuerzo','refrigerio') NOT NULL DEFAULT 'almuerzo',
  nombre      VARCHAR(150) NOT NULL,
  descripcion VARCHAR(300) NULL,
  activo      TINYINT(1) NOT NULL DEFAULT 1,
  orden       SMALLINT UNSIGNED NOT NULL DEFAULT 0,
  PRIMARY KEY (id),
  KEY idx_menu_paquete (paquete_id),
  CONSTRAINT fk_menu_paquete FOREIGN KEY (paquete_id) REFERENCES paquetes(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 4) Pasajeros de cada reserva (con su elección de almuerzo)
CREATE TABLE IF NOT EXISTS reserva_pasajeros (
  id               INT UNSIGNED NOT NULL AUTO_INCREMENT,
  reserva_id       INT UNSIGNED NOT NULL,
  nombre_completo  VARCHAR(150) NOT NULL,
  tipo             ENUM('adulto','nino') NOT NULL DEFAULT 'adulto',
  almuerzo_menu_id INT UNSIGNED NULL,
  es_titular       TINYINT(1) NOT NULL DEFAULT 0,
  PRIMARY KEY (id),
  KEY idx_pas_reserva (reserva_id),
  CONSTRAINT fk_pas_reserva FOREIGN KEY (reserva_id) REFERENCES reservas(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 5) Horarios de fin aproximados
UPDATE paquetes SET hora_inicio='06:30:00', hora_fin='13:30:00' WHERE id=2;
UPDATE paquetes SET hora_inicio='06:30:00', hora_fin='12:30:00' WHERE id=3;
UPDATE paquetes SET hora_inicio='06:30:00', hora_fin='16:00:00' WHERE id=4;
UPDATE paquetes SET hora_inicio='06:30:00', hora_fin='17:00:00' WHERE id=5;
UPDATE paquetes SET hora_inicio='06:30:00', hora_fin='18:00:00' WHERE id=1;

-- 6) Menús de muestra para los paquetes de La Paz (destino_id=2)
DELETE FROM paquete_menu WHERE paquete_id IN (SELECT id FROM (SELECT id FROM paquetes WHERE destino_id=2) t);

INSERT INTO paquete_menu (paquete_id,tipo,nombre,descripcion,orden)
SELECT id,'almuerzo','Pollo a la plancha','Pechuga de pollo, arroz, papa dorada y ensalada fresca.',1 FROM paquetes WHERE destino_id=2;
INSERT INTO paquete_menu (paquete_id,tipo,nombre,descripcion,orden)
SELECT id,'almuerzo','Trucha frita del altiplano','Trucha fresca, papa, mote de maíz y ensalada.',2 FROM paquetes WHERE destino_id=2;
INSERT INTO paquete_menu (paquete_id,tipo,nombre,descripcion,orden)
SELECT id,'almuerzo','Opción vegetariana','Quinua, verduras salteadas, queso y ensalada.',3 FROM paquetes WHERE destino_id=2;
INSERT INTO paquete_menu (paquete_id,tipo,nombre,descripcion,orden)
SELECT id,'refrigerio','Refrigerio incluido','Sándwich, fruta de estación, barra de cereal y agua/refresco.',1 FROM paquetes WHERE destino_id=2;

-- 7) Fechas de salida disponibles (todas a las 06:30)
DELETE FROM salidas WHERE paquete_id IN (SELECT id FROM (SELECT id FROM paquetes WHERE destino_id=2) t);

INSERT INTO salidas (paquete_id,fecha_salida,hora_salida,cupo_maximo,estado)
SELECT id,'2026-06-25','06:30:00',20,'disponible' FROM paquetes WHERE destino_id=2;
INSERT INTO salidas (paquete_id,fecha_salida,hora_salida,cupo_maximo,estado)
SELECT id,'2026-06-28','06:30:00',20,'disponible' FROM paquetes WHERE destino_id=2;
INSERT INTO salidas (paquete_id,fecha_salida,hora_salida,cupo_maximo,estado)
SELECT id,'2026-07-02','06:30:00',20,'disponible' FROM paquetes WHERE destino_id=2;
INSERT INTO salidas (paquete_id,fecha_salida,hora_salida,cupo_maximo,estado)
SELECT id,'2026-07-06','06:30:00',20,'disponible' FROM paquetes WHERE destino_id=2;
INSERT INTO salidas (paquete_id,fecha_salida,hora_salida,cupo_maximo,estado)
SELECT id,'2026-07-12','06:30:00',20,'disponible' FROM paquetes WHERE destino_id=2;

SELECT 'Migración completada' AS resultado;
