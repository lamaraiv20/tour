
/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;
/*!40103 SET @OLD_TIME_ZONE=@@TIME_ZONE */;
/*!40103 SET TIME_ZONE='+00:00' */;
/*!40014 SET @OLD_UNIQUE_CHECKS=@@UNIQUE_CHECKS, UNIQUE_CHECKS=0 */;
/*!40014 SET @OLD_FOREIGN_KEY_CHECKS=@@FOREIGN_KEY_CHECKS, FOREIGN_KEY_CHECKS=0 */;
/*!40101 SET @OLD_SQL_MODE=@@SQL_MODE, SQL_MODE='NO_AUTO_VALUE_ON_ZERO' */;
/*!40111 SET @OLD_SQL_NOTES=@@SQL_NOTES, SQL_NOTES=0 */;
DROP TABLE IF EXISTS `administradores`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `administradores` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `nombre_completo` varchar(150) NOT NULL,
  `usuario` varchar(50) NOT NULL,
  `email` varchar(150) DEFAULT NULL,
  `password_hash` varchar(255) NOT NULL COMMENT 'Hash bcrypt/argon2, nunca texto plano',
  `rol` enum('superadmin','admin') NOT NULL DEFAULT 'admin',
  `activo` tinyint(1) NOT NULL DEFAULT 1,
  `ultimo_acceso` datetime DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `usuario` (`usuario`),
  UNIQUE KEY `email` (`email`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `administradores` WRITE;
/*!40000 ALTER TABLE `administradores` DISABLE KEYS */;
INSERT INTO `administradores` VALUES (1,'Administrador Principal','admin','admin@mitoursempresa.com','$2y$10$5tvFUAeqr0Yoxe3uV0o4puXsex2wYgirf9tsF8K63ujc3627f4CKO','superadmin',1,'2026-06-19 15:12:05','2026-06-19 15:10:21','2026-06-19 19:12:05');
/*!40000 ALTER TABLE `administradores` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `categorias`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `categorias` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `nombre` varchar(100) NOT NULL,
  `slug` varchar(120) NOT NULL,
  `descripcion` varchar(255) DEFAULT NULL,
  `icono` varchar(60) DEFAULT NULL COMMENT 'Clase de icono o emoji para el frontend',
  `orden` smallint(5) unsigned NOT NULL DEFAULT 0,
  `activo` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `nombre` (`nombre`),
  UNIQUE KEY `slug` (`slug`)
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `categorias` WRITE;
/*!40000 ALTER TABLE `categorias` DISABLE KEYS */;
INSERT INTO `categorias` VALUES (1,'Aventura','aventura','Tours de adrenalina y actividades al aire libre',NULL,1,1,'2026-06-19 15:10:21'),(2,'Cultural','cultural','Tours históricos y patrimoniales',NULL,2,1,'2026-06-19 15:10:21'),(3,'Naturaleza','naturaleza','Tours de paisajes y vida silvestre',NULL,3,1,'2026-06-19 15:10:21');
/*!40000 ALTER TABLE `categorias` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `clientes`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `clientes` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `nombre_completo` varchar(150) NOT NULL,
  `numero_celular` varchar(20) NOT NULL COMMENT 'Identifica al cliente entre visitas, sin password',
  `carnet` varchar(30) DEFAULT NULL,
  `telefono_remplazo` varchar(20) DEFAULT NULL,
  `email` varchar(150) DEFAULT NULL,
  `ciudad` varchar(100) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `numero_celular` (`numero_celular`),
  KEY `idx_clientes_celular` (`numero_celular`)
) ENGINE=InnoDB AUTO_INCREMENT=8 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `clientes` WRITE;
/*!40000 ALTER TABLE `clientes` DISABLE KEYS */;
INSERT INTO `clientes` VALUES (1,'Juan Pérez','70123456',NULL,NULL,NULL,NULL,'2026-06-19 15:10:21','2026-06-19 15:10:21'),(3,'prueba','49848465',NULL,NULL,NULL,NULL,'2026-06-19 15:34:17','2026-06-19 15:34:17'),(5,'prueba','58465165','62625626','589456165','drjghjres278@gmail.com',NULL,'2026-06-19 16:35:58','2026-06-19 16:35:58'),(6,'jbh hub','65416510','58651','845561','la.mara.iv2004@gmail.com',NULL,'2026-06-19 17:05:38','2026-06-19 17:05:38'),(7,'JUAN ADOLFO RAMIRES','123123123','12312312','12345676543','la.mara.iv2004@gmail.com',NULL,'2026-06-19 20:08:16','2026-06-19 20:08:16');
/*!40000 ALTER TABLE `clientes` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `configuracion_sitio`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `configuracion_sitio` (
  `id` tinyint(3) unsigned NOT NULL DEFAULT 1,
  `nombre_empresa` varchar(150) NOT NULL,
  `whatsapp_numero` varchar(20) NOT NULL COMMENT 'Formato internacional, ej: 59171234567',
  `mensaje_whatsapp_plantilla` varchar(500) NOT NULL DEFAULT 'Hola, me interesa el paquete: {paquete}. Fecha: {fecha}. Personas: {personas}. Mi nombre es {nombre}.',
  `email_contacto` varchar(150) DEFAULT NULL,
  `direccion` varchar(255) DEFAULT NULL,
  `facebook_url` varchar(255) DEFAULT NULL,
  `instagram_url` varchar(255) DEFAULT NULL,
  `logo_url` varchar(500) DEFAULT NULL,
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  CONSTRAINT `chk_single_row` CHECK (`id` = 1)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `configuracion_sitio` WRITE;
/*!40000 ALTER TABLE `configuracion_sitio` DISABLE KEYS */;
INSERT INTO `configuracion_sitio` VALUES (1,'BoliviaXplore','59170000000','Hola, me interesa el paquete: {paquete}. Fecha: {fecha}. Personas: {personas}. Mi nombre es {nombre}.','contacto@mitoursempresa.com',NULL,NULL,NULL,NULL,'2026-06-19 15:41:36');
/*!40000 ALTER TABLE `configuracion_sitio` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `destinos`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `destinos` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `nombre` varchar(150) NOT NULL,
  `pais` varchar(100) NOT NULL DEFAULT 'Bolivia',
  `departamento_region` varchar(100) DEFAULT NULL,
  `descripcion` text DEFAULT NULL,
  `activo` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `destinos` WRITE;
/*!40000 ALTER TABLE `destinos` DISABLE KEYS */;
INSERT INTO `destinos` VALUES (1,'Salar de Uyuni','Bolivia','Potosí','El desierto de sal más grande del mundo',1,'2026-06-19 15:10:21'),(2,'La Paz','Bolivia','La Paz','Sede de gobierno y puerta de entrada a los Yungas',1,'2026-06-19 15:10:21');
/*!40000 ALTER TABLE `destinos` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `pagos`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `pagos` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `reserva_id` int(10) unsigned NOT NULL,
  `monto` decimal(10,2) NOT NULL,
  `metodo_pago` enum('efectivo','transferencia','qr','tarjeta','otro') NOT NULL DEFAULT 'efectivo',
  `comprobante_url` varchar(500) DEFAULT NULL COMMENT 'Foto/PDF del comprobante de pago',
  `referencia` varchar(100) DEFAULT NULL,
  `registrado_por` int(10) unsigned DEFAULT NULL,
  `fecha_pago` datetime NOT NULL DEFAULT current_timestamp(),
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `fk_pagos_reserva` (`reserva_id`),
  KEY `fk_pagos_admin` (`registrado_por`),
  CONSTRAINT `fk_pagos_admin` FOREIGN KEY (`registrado_por`) REFERENCES `administradores` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_pagos_reserva` FOREIGN KEY (`reserva_id`) REFERENCES `reservas` (`id`) ON DELETE CASCADE,
  CONSTRAINT `chk_monto_pago` CHECK (`monto` > 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `pagos` WRITE;
/*!40000 ALTER TABLE `pagos` DISABLE KEYS */;
/*!40000 ALTER TABLE `pagos` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `paquete_galeria`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `paquete_galeria` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `paquete_id` int(10) unsigned NOT NULL,
  `url_imagen` varchar(500) NOT NULL,
  `texto_alt` varchar(255) DEFAULT NULL,
  `orden` smallint(5) unsigned NOT NULL DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `fk_galeria_paquete` (`paquete_id`),
  CONSTRAINT `fk_galeria_paquete` FOREIGN KEY (`paquete_id`) REFERENCES `paquetes` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=31 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `paquete_galeria` WRITE;
/*!40000 ALTER TABLE `paquete_galeria` DISABLE KEYS */;
INSERT INTO `paquete_galeria` VALUES (1,1,'https://ejemplo.com/imagenes/uyuni1.jpg',NULL,1,'2026-06-19 15:10:21'),(2,1,'https://ejemplo.com/imagenes/uyuni2.jpg',NULL,2,'2026-06-19 15:10:21'),(4,3,'https://images.unsplash.com/photo-1531168556467-80aace0d0144?q=80&w=1200&auto=format&fit=crop','Paisaje',1,'2026-06-19 19:06:44'),(5,4,'https://images.unsplash.com/photo-1531168556467-80aace0d0144?q=80&w=1200&auto=format&fit=crop','Paisaje',1,'2026-06-19 19:06:44'),(6,5,'https://images.unsplash.com/photo-1531168556467-80aace0d0144?q=80&w=1200&auto=format&fit=crop','Paisaje',1,'2026-06-19 19:06:44'),(11,3,'https://images.unsplash.com/photo-1526392060635-9d6019884377?q=80&w=1200&auto=format&fit=crop','Montanas',2,'2026-06-19 19:06:44'),(12,4,'https://images.unsplash.com/photo-1526392060635-9d6019884377?q=80&w=1200&auto=format&fit=crop','Montanas',2,'2026-06-19 19:06:44'),(13,5,'https://images.unsplash.com/photo-1526392060635-9d6019884377?q=80&w=1200&auto=format&fit=crop','Montanas',2,'2026-06-19 19:06:44'),(18,3,'https://images.unsplash.com/photo-1531968455001-5c5272a41129?q=80&w=1200&auto=format&fit=crop','Ciudad',3,'2026-06-19 19:06:44'),(19,4,'https://images.unsplash.com/photo-1531968455001-5c5272a41129?q=80&w=1200&auto=format&fit=crop','Ciudad',3,'2026-06-19 19:06:44'),(20,5,'https://images.unsplash.com/photo-1531968455001-5c5272a41129?q=80&w=1200&auto=format&fit=crop','Ciudad',3,'2026-06-19 19:06:44'),(26,2,'assets/img/galeria/p2_48c2edf187.png','TIWANACU',99,'2026-06-19 20:38:17'),(27,2,'assets/img/galeria/p2_26a2bee1df.png','TIWANACU',99,'2026-06-19 20:38:17'),(28,2,'assets/img/galeria/p2_b8b5dbcb59.png','TIWANACU',99,'2026-06-19 20:38:17'),(29,2,'assets/img/galeria/p2_7c12a5b727.png','TIWANACU',99,'2026-06-19 20:38:17'),(30,2,'assets/img/galeria/p2_c0577523ae.png','TIWANACU',99,'2026-06-19 20:38:17');
/*!40000 ALTER TABLE `paquete_galeria` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `paquete_incluye`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `paquete_incluye` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `paquete_id` int(10) unsigned NOT NULL,
  `item` varchar(255) NOT NULL,
  `tipo` enum('incluye','no_incluye') NOT NULL DEFAULT 'incluye',
  `orden` smallint(5) unsigned NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`),
  KEY `fk_incluye_paquete` (`paquete_id`),
  CONSTRAINT `fk_incluye_paquete` FOREIGN KEY (`paquete_id`) REFERENCES `paquetes` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=44 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `paquete_incluye` WRITE;
/*!40000 ALTER TABLE `paquete_incluye` DISABLE KEYS */;
INSERT INTO `paquete_incluye` VALUES (1,1,'Transporte 4x4','incluye',0),(2,1,'Guía bilingüe','incluye',0),(3,1,'Alimentación completa','incluye',0),(4,1,'Entradas a parques','incluye',0),(5,1,'Bebidas alcohólicas','no_incluye',0),(6,1,'Propinas','no_incluye',0),(7,2,'Transporte ida y vuelta','incluye',1),(8,2,'Guía turístico profesional','incluye',2),(9,2,'Almuerzo (3 opciones a elección)','incluye',3),(11,2,'Entradas a los atractivos','incluye',5),(13,2,'Propinas','no_incluye',1),(14,2,'Gastos personales','no_incluye',2),(15,3,'Transporte ida y vuelta','incluye',1),(16,3,'Guía turístico profesional','incluye',2),(17,3,'Almuerzo (3 opciones a elección)','incluye',3),(19,3,'Entradas a los atractivos','incluye',5),(21,3,'Propinas','no_incluye',1),(22,3,'Gastos personales','no_incluye',2),(23,4,'Transporte ida y vuelta','incluye',1),(24,4,'Guía turístico profesional','incluye',2),(25,4,'Almuerzo (3 opciones a elección)','incluye',3),(27,4,'Entradas a los atractivos','incluye',5),(29,4,'Propinas','no_incluye',1),(30,4,'Gastos personales','no_incluye',2),(31,5,'Transporte ida y vuelta','incluye',1),(32,5,'Guía turístico profesional','incluye',2),(33,5,'Almuerzo (3 opciones a elección)','incluye',3),(35,5,'Entradas a los atractivos','incluye',5),(37,5,'Propinas','no_incluye',1),(38,5,'Gastos personales','no_incluye',2),(39,1,'Sándwich de palta o mortadela + Coca-Cola 300ml','incluye',5),(40,2,'Sándwich de palta o mortadela + Coca-Cola 300ml','incluye',5),(41,3,'Sándwich de palta o mortadela + Coca-Cola 300ml','incluye',5),(42,4,'Sándwich de palta o mortadela + Coca-Cola 300ml','incluye',5),(43,5,'Sándwich de palta o mortadela + Coca-Cola 300ml','incluye',5);
/*!40000 ALTER TABLE `paquete_incluye` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `paquete_itinerario`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `paquete_itinerario` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `paquete_id` int(10) unsigned NOT NULL,
  `dia_numero` smallint(5) unsigned NOT NULL,
  `titulo` varchar(200) DEFAULT NULL,
  `descripcion` text DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_itinerario_dia` (`paquete_id`,`dia_numero`),
  CONSTRAINT `fk_itinerario_paquete` FOREIGN KEY (`paquete_id`) REFERENCES `paquetes` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `paquete_itinerario` WRITE;
/*!40000 ALTER TABLE `paquete_itinerario` DISABLE KEYS */;
INSERT INTO `paquete_itinerario` VALUES (1,1,1,'Salar de Uyuni y tren cementerio','Salida desde Uyuni, cementerio de trenes, Colchani y el salar.'),(2,1,2,'Lagunas de colores','Laguna Cañapa, Hedionda, géiseres Sol de Mañana y aguas termales.'),(3,1,3,'Desierto de Siloli y retorno','Árbol de piedra, laguna Verde y retorno a Uyuni.');
/*!40000 ALTER TABLE `paquete_itinerario` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `paquete_menu`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `paquete_menu` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `paquete_id` int(10) unsigned NOT NULL,
  `tipo` enum('almuerzo','refrigerio') NOT NULL DEFAULT 'almuerzo',
  `nombre` varchar(150) NOT NULL,
  `descripcion` varchar(300) DEFAULT NULL,
  `activo` tinyint(1) NOT NULL DEFAULT 1,
  `orden` smallint(5) unsigned NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`),
  KEY `idx_menu_paquete` (`paquete_id`),
  CONSTRAINT `fk_menu_paquete` FOREIGN KEY (`paquete_id`) REFERENCES `paquetes` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=31 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `paquete_menu` WRITE;
/*!40000 ALTER TABLE `paquete_menu` DISABLE KEYS */;
INSERT INTO `paquete_menu` VALUES (2,3,'almuerzo','Pollo a la plancha','Pechuga de pollo, arroz, papa dorada y ensalada fresca.',1,1),(3,4,'almuerzo','Pollo a la plancha','Pechuga de pollo, arroz, papa dorada y ensalada fresca.',1,1),(4,5,'almuerzo','Pollo a la plancha','Pechuga de pollo, arroz, papa dorada y ensalada fresca.',1,1),(8,2,'almuerzo','Trucha frita del altiplano','Trucha fresca, papa, mote de maíz y ensalada.',1,2),(9,3,'almuerzo','Trucha frita del altiplano','Trucha fresca, papa, mote de maíz y ensalada.',1,2),(10,4,'almuerzo','Trucha frita del altiplano','Trucha fresca, papa, mote de maíz y ensalada.',1,2),(11,5,'almuerzo','Trucha frita del altiplano','Trucha fresca, papa, mote de maíz y ensalada.',1,2),(16,3,'almuerzo','Opción vegetariana','Quinua, verduras salteadas, queso y ensalada.',1,3),(17,4,'almuerzo','Opción vegetariana','Quinua, verduras salteadas, queso y ensalada.',1,3),(18,5,'almuerzo','Opción vegetariana','Quinua, verduras salteadas, queso y ensalada.',1,3),(23,3,'refrigerio','Sándwich de palta o mortadela + Coca-Cola 300ml','Sándwich de palta o mortadela + Coca-Cola 300ml',1,1),(24,4,'refrigerio','Sándwich de palta o mortadela + Coca-Cola 300ml','Sándwich de palta o mortadela + Coca-Cola 300ml',1,1),(25,5,'refrigerio','Sándwich de palta o mortadela + Coca-Cola 300ml','Sándwich de palta o mortadela + Coca-Cola 300ml',1,1),(29,2,'refrigerio','YOGURT + GALLETAS DULCES','vaso de 200ml de yogut mas bolsa de galletas 10 unidades',1,0),(30,2,'almuerzo','lechon al horno','lechon al horno ,papa al horno . postre al horno, ensalada de lechuga , camote',1,0);
/*!40000 ALTER TABLE `paquete_menu` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `paquetes`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `paquetes` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `categoria_id` int(10) unsigned DEFAULT NULL,
  `destino_id` int(10) unsigned DEFAULT NULL,
  `nombre` varchar(200) NOT NULL,
  `slug` varchar(220) NOT NULL,
  `descripcion_corta` varchar(500) DEFAULT NULL,
  `descripcion_completa` text DEFAULT NULL,
  `duracion_dias` smallint(5) unsigned NOT NULL DEFAULT 1,
  `duracion_noches` smallint(5) unsigned NOT NULL DEFAULT 0,
  `precio_adulto` decimal(10,2) NOT NULL,
  `precio_nino` decimal(10,2) DEFAULT NULL,
  `moneda` varchar(10) NOT NULL DEFAULT 'BOB',
  `dificultad` enum('baja','media','alta') NOT NULL DEFAULT 'baja',
  `punto_encuentro` varchar(255) DEFAULT NULL,
  `hora_inicio` time NOT NULL DEFAULT '06:30:00',
  `hora_fin` time DEFAULT NULL,
  `imagen_principal` varchar(500) DEFAULT NULL,
  `video_url` varchar(500) DEFAULT NULL,
  `recomendaciones` text DEFAULT NULL,
  `requisitos` text DEFAULT NULL,
  `destacado` tinyint(1) NOT NULL DEFAULT 0,
  `estado` enum('activo','inactivo','agotado') NOT NULL DEFAULT 'activo',
  `calificacion_promedio` decimal(2,1) NOT NULL DEFAULT 0.0,
  `total_vistas` int(10) unsigned NOT NULL DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `slug` (`slug`),
  KEY `fk_paquetes_destino` (`destino_id`),
  KEY `idx_paquetes_estado` (`estado`),
  KEY `idx_paquetes_categoria` (`categoria_id`),
  KEY `idx_paquetes_destacado` (`destacado`),
  FULLTEXT KEY `ft_paquetes_busqueda` (`nombre`,`descripcion_corta`,`descripcion_completa`),
  CONSTRAINT `fk_paquetes_categoria` FOREIGN KEY (`categoria_id`) REFERENCES `categorias` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_paquetes_destino` FOREIGN KEY (`destino_id`) REFERENCES `destinos` (`id`) ON DELETE SET NULL,
  CONSTRAINT `chk_precio_adulto` CHECK (`precio_adulto` >= 0)
) ENGINE=InnoDB AUTO_INCREMENT=6 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `paquetes` WRITE;
/*!40000 ALTER TABLE `paquetes` DISABLE KEYS */;
INSERT INTO `paquetes` VALUES (1,3,1,'Salar de Uyuni 3 Días','salar-de-uyuni-3-dias','Recorre el salar más grande del mundo en 3 días inolvidables','Tour completo que incluye Salar de Uyuni, lagunas de colores, géiseres y desierto de Siloli.',3,2,850.00,600.00,'BOB','media','Oficina central, Uyuni (Av. Potosí)','06:30:00','18:00:00',NULL,NULL,NULL,NULL,1,'activo',0.0,0,'2026-06-19 15:10:21','2026-06-19 20:55:16'),(2,2,2,'TIWANACU','city-tour-la-paz-telefrico','Recorre el centro histórico, mercados tradicionales y vuela sobre la ciudad en el teleférico más alto del mundo.',NULL,1,0,110.00,100.00,'BOB','baja','Plaza San Francisco, La Paz (frente a la iglesia)','06:30:00','13:30:00','assets/img/galeria/p2_b8b5dbcb59.png',NULL,NULL,NULL,1,'activo',0.0,0,'2026-06-19 16:08:49','2026-06-19 20:55:16'),(3,3,2,'Valle de la Luna y Muela del Diablo','valle-de-la-luna-muela-del-diablo','Caminata entre formaciones de arcilla únicas a pocos minutos del centro de La Paz.',NULL,1,0,180.00,100.00,'BOB','media','Plaza San Francisco, La Paz (frente a la iglesia)','06:30:00','12:30:00','https://images.unsplash.com/photo-1526392060635-9d6019884377?q=80&w=1000&auto=format&fit=crop',NULL,NULL,NULL,0,'activo',0.0,0,'2026-06-19 16:08:49','2026-06-19 20:55:16'),(4,1,2,'Chacaltaya y Valle de las Ánimas','chacaltaya-valle-animas','Sube a más de 5.000 msnm y descubre el impresionante Valle de las Ánimas y sus formaciones.',NULL,1,0,320.00,200.00,'BOB','alta','Plaza San Francisco, La Paz (frente a la iglesia)','06:30:00','16:00:00','https://images.unsplash.com/photo-1531168556467-80aace0d0144?q=80&w=1000&auto=format&fit=crop',NULL,NULL,NULL,1,'activo',0.0,0,'2026-06-19 16:08:49','2026-06-19 20:55:16'),(5,2,2,'Tiwanaku Arqueológico','tiwanaku-arqueologico','Viaja al corazón de la civilización preincaica más importante de los Andes.',NULL,1,0,300.00,180.00,'BOB','baja','Plaza San Francisco, La Paz (frente a la iglesia)','06:30:00','17:00:00','https://images.unsplash.com/photo-1531968455001-5c5272a41129?q=80&w=1000&auto=format&fit=crop',NULL,NULL,NULL,0,'activo',0.0,0,'2026-06-19 16:08:49','2026-06-19 20:55:16');
/*!40000 ALTER TABLE `paquetes` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `reserva_historial`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `reserva_historial` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `reserva_id` int(10) unsigned NOT NULL,
  `estado_anterior` varchar(30) DEFAULT NULL,
  `estado_nuevo` varchar(30) NOT NULL,
  `admin_id` int(10) unsigned DEFAULT NULL,
  `comentario` varchar(255) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `fk_historial_reserva` (`reserva_id`),
  KEY `fk_historial_admin` (`admin_id`),
  CONSTRAINT `fk_historial_admin` FOREIGN KEY (`admin_id`) REFERENCES `administradores` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_historial_reserva` FOREIGN KEY (`reserva_id`) REFERENCES `reservas` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `reserva_historial` WRITE;
/*!40000 ALTER TABLE `reserva_historial` DISABLE KEYS */;
INSERT INTO `reserva_historial` VALUES (1,6,'pendiente','confirmado',1,'Cambio de estado','2026-06-19 21:41:05');
/*!40000 ALTER TABLE `reserva_historial` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `reserva_pasajeros`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `reserva_pasajeros` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `reserva_id` int(10) unsigned NOT NULL,
  `nombre_completo` varchar(150) NOT NULL,
  `tipo` enum('adulto','nino') NOT NULL DEFAULT 'adulto',
  `almuerzo_menu_id` int(10) unsigned DEFAULT NULL,
  `es_titular` tinyint(1) NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`),
  KEY `idx_pas_reserva` (`reserva_id`),
  CONSTRAINT `fk_pas_reserva` FOREIGN KEY (`reserva_id`) REFERENCES `reservas` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=16 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `reserva_pasajeros` WRITE;
/*!40000 ALTER TABLE `reserva_pasajeros` DISABLE KEYS */;
INSERT INTO `reserva_pasajeros` VALUES (4,5,'prueba','adulto',8,1),(5,5,'antonio','adulto',1,0),(6,5,'bubeun','nino',15,0),(7,6,'jbh hub','adulto',9,1),(8,6,'ytuyh','adulto',9,0),(9,6,'vbguhn','adulto',2,0),(10,6,'vhbn','adulto',16,0),(11,6,'cfxgvhbjn','adulto',2,0),(12,6,'cfgvbhn','nino',2,0),(13,6,'fyghjk','nino',9,0),(14,7,'JUAN ADOLFO RAMIRES','adulto',3,1),(15,8,'JUAN ADOLFO RAMIRES','adulto',3,1);
/*!40000 ALTER TABLE `reserva_pasajeros` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `reservas`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `reservas` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `codigo_reserva` varchar(20) DEFAULT NULL COMMENT 'Ej: RES-2026-00001, se autogenera',
  `cliente_id` int(10) unsigned NOT NULL,
  `paquete_id` int(10) unsigned NOT NULL,
  `salida_id` int(10) unsigned DEFAULT NULL COMMENT 'Fecha de salida elegida, si aplica',
  `fecha_tour_deseada` date DEFAULT NULL COMMENT 'Fecha libre si el paquete no maneja salidas fijas',
  `cantidad_adultos` smallint(5) unsigned NOT NULL DEFAULT 1,
  `cantidad_ninos` smallint(5) unsigned NOT NULL DEFAULT 0,
  `monto_total` decimal(10,2) NOT NULL DEFAULT 0.00,
  `monto_pagado` decimal(10,2) NOT NULL DEFAULT 0.00,
  `estado` enum('pendiente','contactado','confirmado','pagado','completado','cancelado') NOT NULL DEFAULT 'pendiente',
  `mensaje_whatsapp` text DEFAULT NULL COMMENT 'Texto enviado a WhatsApp, ej: "Me interesa este paquete..."',
  `notas_admin` text DEFAULT NULL COMMENT 'Notas internas del administrador',
  `atendido_por` int(10) unsigned DEFAULT NULL,
  `fecha_reserva` timestamp NOT NULL DEFAULT current_timestamp(),
  `fecha_confirmacion` datetime DEFAULT NULL,
  `fecha_pago` datetime DEFAULT NULL,
  `ip_origen` varchar(45) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `codigo_reserva` (`codigo_reserva`),
  KEY `fk_reservas_salida` (`salida_id`),
  KEY `fk_reservas_admin` (`atendido_por`),
  KEY `idx_reservas_estado` (`estado`),
  KEY `idx_reservas_cliente` (`cliente_id`),
  KEY `idx_reservas_paquete` (`paquete_id`),
  KEY `idx_reservas_fecha` (`fecha_reserva`),
  CONSTRAINT `fk_reservas_admin` FOREIGN KEY (`atendido_por`) REFERENCES `administradores` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_reservas_cliente` FOREIGN KEY (`cliente_id`) REFERENCES `clientes` (`id`),
  CONSTRAINT `fk_reservas_paquete` FOREIGN KEY (`paquete_id`) REFERENCES `paquetes` (`id`),
  CONSTRAINT `fk_reservas_salida` FOREIGN KEY (`salida_id`) REFERENCES `salidas` (`id`) ON DELETE SET NULL,
  CONSTRAINT `chk_personas` CHECK (`cantidad_adultos` >= 1 and `cantidad_ninos` >= 0)
) ENGINE=InnoDB AUTO_INCREMENT=9 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `reservas` WRITE;
/*!40000 ALTER TABLE `reservas` DISABLE KEYS */;
INSERT INTO `reservas` VALUES (1,'RES-2026-00001',1,1,1,NULL,2,0,1700.00,0.00,'pendiente','Hola, me interesa el paquete Salar de Uyuni 3 Días para el 10 de julio, somos 2 personas.',NULL,NULL,'2026-06-19 15:10:21',NULL,NULL,NULL,'2026-06-19 15:10:21','2026-06-19 15:10:21'),(3,'TR-5141CD',3,1,NULL,'2026-07-02',2,1,2300.00,0.00,'pendiente','https://wa.me/59170000000?text=Hola%2C%20me%20interesa%20el%20paquete%3A%20Salar%20de%20Uyuni%203%20D%C3%ADas.%20Fecha%3A%202026-07-02.%20Personas%3A%202%20adulto%28s%29%2C%201%20ni%C3%B1o%28s%29.%20Mi%20nombre%20es%20prueba.',NULL,NULL,'2026-06-19 15:34:17',NULL,NULL,'::1','2026-06-19 15:34:17','2026-06-19 15:34:17'),(5,'TR-33E490',5,2,3,'2026-06-25',2,1,650.00,0.00,'pendiente','https://wa.me/59170000000?text=Hola%2C%20me%20interesa%20el%20paquete%3A%20City%20Tour%20La%20Paz%20%2B%20Teleferico.%20Fecha%3A%20Jue%2025%20jun%202026.%20Personas%3A%202%20adulto%28s%29%2C%201%20ni%C3%B1o%28s%29.%20Mi%20nombre%20es%20prueba.',NULL,NULL,'2026-06-19 16:35:58',NULL,NULL,'::1','2026-06-19 16:35:58','2026-06-19 16:35:58'),(6,'TR-E3EA41',6,3,4,'2026-06-25',5,2,1100.00,385.00,'confirmado','https://wa.me/59170000000?text=Hola%2C%20me%20interesa%20el%20paquete%3A%20Valle%20de%20la%20Luna%20y%20Muela%20del%20Diablo.%20Fecha%3A%20Jue%2025%20jun%202026.%20Personas%3A%205%20adulto%28s%29%2C%202%20ni%C3%B1o%28s%29.%20Mi%20nombre%20es%20jbh%20hub.',NULL,1,'2026-06-19 17:05:38','2026-06-19 17:41:05',NULL,'::1','2026-06-19 17:05:38','2026-06-19 21:41:05'),(7,'TR-E63CA8',7,4,12,'2026-06-28',1,0,320.00,0.00,'pendiente','https://wa.me/59170000000?text=Hola%2C%20me%20interesa%20el%20paquete%3A%20Chacaltaya%20y%20Valle%20de%20las%20%C3%81nimas.%20Fecha%3A%20Dom%2028%20jun%202026.%20Personas%3A%201%20adulto%28s%29.%20Mi%20nombre%20es%20JUAN%20ADOLFO%20RAMIRES.',NULL,NULL,'2026-06-19 20:08:16',NULL,NULL,'::1','2026-06-19 20:08:16','2026-06-19 20:08:16'),(8,'TR-BF7F66',7,4,12,'2026-06-28',1,0,320.00,0.00,'pendiente','https://wa.me/59170000000?text=Hola%2C%20me%20interesa%20el%20paquete%3A%20Chacaltaya%20y%20Valle%20de%20las%20%C3%81nimas.%20Fecha%3A%20Dom%2028%20jun%202026.%20Personas%3A%201%20adulto%28s%29.%20Mi%20nombre%20es%20JUAN%20ADOLFO%20RAMIRES.',NULL,NULL,'2026-06-19 20:11:17',NULL,NULL,'::1','2026-06-19 20:11:17','2026-06-19 20:11:17');
/*!40000 ALTER TABLE `reservas` ENABLE KEYS */;
UNLOCK TABLES;
/*!50003 SET @saved_cs_client      = @@character_set_client */ ;
/*!50003 SET @saved_cs_results     = @@character_set_results */ ;
/*!50003 SET @saved_col_connection = @@collation_connection */ ;
/*!50003 SET character_set_client  = utf8mb4 */ ;
/*!50003 SET character_set_results = utf8mb4 */ ;
/*!50003 SET collation_connection  = utf8mb4_general_ci */ ;
/*!50003 SET @saved_sql_mode       = @@sql_mode */ ;
/*!50003 SET sql_mode              = 'NO_ZERO_IN_DATE,NO_ZERO_DATE,NO_ENGINE_SUBSTITUTION' */ ;
DELIMITER ;;
/*!50003 CREATE*/ /*!50017 */ /*!50003 TRIGGER trg_reservas_before_insert
BEFORE INSERT ON reservas
FOR EACH ROW
BEGIN
    DECLARE v_precio_adulto DECIMAL(10,2);
    DECLARE v_precio_nino   DECIMAL(10,2);
    DECLARE v_precio_especial DECIMAL(10,2);
    DECLARE v_next_id BIGINT;

    IF NEW.monto_total = 0 OR NEW.monto_total IS NULL THEN
        SELECT precio_adulto, precio_nino INTO v_precio_adulto, v_precio_nino
        FROM paquetes WHERE id = NEW.paquete_id;

        IF NEW.salida_id IS NOT NULL THEN
            SELECT precio_especial INTO v_precio_especial FROM salidas WHERE id = NEW.salida_id;
            IF v_precio_especial IS NOT NULL THEN
                SET v_precio_adulto = v_precio_especial;
            END IF;
        END IF;

        SET NEW.monto_total = (v_precio_adulto * NEW.cantidad_adultos)
                             + (IFNULL(v_precio_nino, v_precio_adulto) * NEW.cantidad_ninos);
    END IF;

    IF NEW.codigo_reserva IS NULL THEN
        SELECT AUTO_INCREMENT INTO v_next_id
        FROM INFORMATION_SCHEMA.TABLES
        WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'reservas';

        SET NEW.codigo_reserva = CONCAT('RES-', YEAR(CURDATE()), '-', LPAD(v_next_id, 5, '0'));
    END IF;
END */;;
DELIMITER ;
/*!50003 SET sql_mode              = @saved_sql_mode */ ;
/*!50003 SET character_set_client  = @saved_cs_client */ ;
/*!50003 SET character_set_results = @saved_cs_results */ ;
/*!50003 SET collation_connection  = @saved_col_connection */ ;
/*!50003 SET @saved_cs_client      = @@character_set_client */ ;
/*!50003 SET @saved_cs_results     = @@character_set_results */ ;
/*!50003 SET @saved_col_connection = @@collation_connection */ ;
/*!50003 SET character_set_client  = utf8mb4 */ ;
/*!50003 SET character_set_results = utf8mb4 */ ;
/*!50003 SET collation_connection  = utf8mb4_general_ci */ ;
/*!50003 SET @saved_sql_mode       = @@sql_mode */ ;
/*!50003 SET sql_mode              = 'NO_ZERO_IN_DATE,NO_ZERO_DATE,NO_ENGINE_SUBSTITUTION' */ ;
DELIMITER ;;
/*!50003 CREATE*/ /*!50017 */ /*!50003 TRIGGER trg_reservas_after_update
AFTER UPDATE ON reservas
FOR EACH ROW
BEGIN
    -- Ocupar cupo al confirmar/pagar
    IF NEW.salida_id IS NOT NULL
       AND OLD.estado NOT IN ('confirmado','pagado','completado')
       AND NEW.estado IN ('confirmado','pagado','completado') THEN
        UPDATE salidas
        SET cupo_ocupado = cupo_ocupado + (NEW.cantidad_adultos + NEW.cantidad_ninos)
        WHERE id = NEW.salida_id;
    END IF;

    -- Liberar cupo si se cancela una reserva que ya lo ocupaba
    IF NEW.salida_id IS NOT NULL
       AND OLD.estado IN ('confirmado','pagado','completado')
       AND NEW.estado = 'cancelado' THEN
        UPDATE salidas
        SET cupo_ocupado = GREATEST(0, cupo_ocupado - (NEW.cantidad_adultos + NEW.cantidad_ninos))
        WHERE id = NEW.salida_id;
    END IF;

    -- Historial de cambio de estado
    IF OLD.estado <> NEW.estado THEN
        INSERT INTO reserva_historial (reserva_id, estado_anterior, estado_nuevo, admin_id, comentario)
        VALUES (NEW.id, OLD.estado, NEW.estado, NEW.atendido_por, 'Cambio de estado');
    END IF;
END */;;
DELIMITER ;
/*!50003 SET sql_mode              = @saved_sql_mode */ ;
/*!50003 SET character_set_client  = @saved_cs_client */ ;
/*!50003 SET character_set_results = @saved_cs_results */ ;
/*!50003 SET collation_connection  = @saved_col_connection */ ;
DROP TABLE IF EXISTS `salidas`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `salidas` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `paquete_id` int(10) unsigned NOT NULL,
  `fecha_salida` date NOT NULL,
  `fecha_retorno` date DEFAULT NULL,
  `hora_salida` time DEFAULT NULL,
  `cupo_maximo` smallint(5) unsigned NOT NULL DEFAULT 20,
  `cupo_ocupado` smallint(5) unsigned NOT NULL DEFAULT 0,
  `precio_especial` decimal(10,2) DEFAULT NULL COMMENT 'Si difiere del precio base del paquete',
  `estado` enum('disponible','agotado','cancelado','finalizado') NOT NULL DEFAULT 'disponible',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_salidas_paquete_fecha` (`paquete_id`,`fecha_salida`),
  KEY `idx_salidas_estado` (`estado`),
  CONSTRAINT `fk_salidas_paquete` FOREIGN KEY (`paquete_id`) REFERENCES `paquetes` (`id`) ON DELETE CASCADE,
  CONSTRAINT `chk_cupo_ocupado` CHECK (`cupo_ocupado` <= `cupo_maximo`)
) ENGINE=InnoDB AUTO_INCREMENT=38 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `salidas` WRITE;
/*!40000 ALTER TABLE `salidas` DISABLE KEYS */;
INSERT INTO `salidas` VALUES (1,1,'2026-07-10','2026-07-12',NULL,15,0,NULL,'disponible','2026-06-19 15:10:21','2026-06-19 15:10:21'),(2,1,'2026-07-20','2026-07-22',NULL,15,0,NULL,'disponible','2026-06-19 15:10:21','2026-06-19 15:10:21'),(3,2,'2026-06-25',NULL,'06:30:00',20,3,NULL,'disponible','2026-06-19 16:25:56','2026-06-19 16:35:58'),(4,3,'2026-06-25',NULL,'06:30:00',20,14,NULL,'disponible','2026-06-19 16:25:56','2026-06-19 21:41:05'),(5,4,'2026-06-25',NULL,'06:30:00',20,0,NULL,'disponible','2026-06-19 16:25:56','2026-06-19 16:31:39'),(6,5,'2026-06-25',NULL,'06:30:00',20,0,NULL,'disponible','2026-06-19 16:25:56','2026-06-19 16:25:56'),(11,3,'2026-06-28',NULL,'06:30:00',20,0,NULL,'disponible','2026-06-19 16:25:56','2026-06-19 16:25:56'),(12,4,'2026-06-28',NULL,'06:30:00',20,2,NULL,'disponible','2026-06-19 16:25:56','2026-06-19 20:11:17'),(13,5,'2026-06-28',NULL,'06:30:00',20,0,NULL,'disponible','2026-06-19 16:25:56','2026-06-19 16:25:56'),(18,3,'2026-07-02',NULL,'06:30:00',20,0,NULL,'disponible','2026-06-19 16:25:56','2026-06-19 16:25:56'),(19,4,'2026-07-02',NULL,'06:30:00',20,0,NULL,'disponible','2026-06-19 16:25:56','2026-06-19 16:25:56'),(20,5,'2026-07-02',NULL,'06:30:00',20,0,NULL,'disponible','2026-06-19 16:25:56','2026-06-19 16:25:56'),(24,2,'2026-07-06',NULL,'06:30:00',20,0,NULL,'disponible','2026-06-19 16:25:56','2026-06-19 16:25:56'),(25,3,'2026-07-06',NULL,'06:30:00',20,0,NULL,'disponible','2026-06-19 16:25:56','2026-06-19 16:25:56'),(26,4,'2026-07-06',NULL,'06:30:00',20,0,NULL,'disponible','2026-06-19 16:25:56','2026-06-19 16:25:56'),(27,5,'2026-07-06',NULL,'06:30:00',20,0,NULL,'disponible','2026-06-19 16:25:56','2026-06-19 16:25:56'),(32,3,'2026-07-12',NULL,'06:30:00',20,0,NULL,'disponible','2026-06-19 16:25:56','2026-06-19 16:25:56'),(33,4,'2026-07-12',NULL,'06:30:00',20,0,NULL,'disponible','2026-06-19 16:25:56','2026-06-19 16:25:56'),(34,5,'2026-07-12',NULL,'06:30:00',20,0,NULL,'disponible','2026-06-19 16:25:56','2026-06-19 16:25:56');
/*!40000 ALTER TABLE `salidas` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `vista_dashboard_resumen`;
/*!50001 DROP VIEW IF EXISTS `vista_dashboard_resumen`*/;
SET @saved_cs_client     = @@character_set_client;
SET character_set_client = utf8;
/*!50001 CREATE VIEW `vista_dashboard_resumen` AS SELECT
 1 AS `total_pendientes`,
  1 AS `total_confirmadas`,
  1 AS `total_pagadas`,
  1 AS `total_canceladas`,
  1 AS `ingresos_totales` */;
SET character_set_client = @saved_cs_client;
DROP TABLE IF EXISTS `vista_disponibilidad`;
/*!50001 DROP VIEW IF EXISTS `vista_disponibilidad`*/;
SET @saved_cs_client     = @@character_set_client;
SET character_set_client = utf8;
/*!50001 CREATE VIEW `vista_disponibilidad` AS SELECT
 1 AS `paquete_id`,
  1 AS `paquete_nombre`,
  1 AS `salida_id`,
  1 AS `fecha_salida`,
  1 AS `fecha_retorno`,
  1 AS `cupo_maximo`,
  1 AS `cupo_ocupado`,
  1 AS `cupo_disponible`,
  1 AS `estado` */;
SET character_set_client = @saved_cs_client;
DROP TABLE IF EXISTS `vista_reservas_admin`;
/*!50001 DROP VIEW IF EXISTS `vista_reservas_admin`*/;
SET @saved_cs_client     = @@character_set_client;
SET character_set_client = utf8;
/*!50001 CREATE VIEW `vista_reservas_admin` AS SELECT
 1 AS `id`,
  1 AS `codigo_reserva`,
  1 AS `cliente_nombre`,
  1 AS `cliente_celular`,
  1 AS `paquete_nombre`,
  1 AS `fecha_salida`,
  1 AS `fecha_tour_deseada`,
  1 AS `cantidad_adultos`,
  1 AS `cantidad_ninos`,
  1 AS `monto_total`,
  1 AS `monto_pagado`,
  1 AS `saldo_pendiente`,
  1 AS `estado`,
  1 AS `fecha_reserva`,
  1 AS `atendido_por_nombre`,
  1 AS `notas_admin` */;
SET character_set_client = @saved_cs_client;
/*!50001 DROP VIEW IF EXISTS `vista_dashboard_resumen`*/;
/*!50001 SET @saved_cs_client          = @@character_set_client */;
/*!50001 SET @saved_cs_results         = @@character_set_results */;
/*!50001 SET @saved_col_connection     = @@collation_connection */;
/*!50001 SET character_set_client      = utf8mb4 */;
/*!50001 SET character_set_results     = utf8mb4 */;
/*!50001 SET collation_connection      = utf8mb4_general_ci */;
/*!50001 CREATE ALGORITHM=UNDEFINED */
/*!50013 SQL SECURITY INVOKER */
/*!50001 VIEW `vista_dashboard_resumen` AS select sum(case when `reservas`.`estado` = 'pendiente' then 1 else 0 end) AS `total_pendientes`,sum(case when `reservas`.`estado` = 'confirmado' then 1 else 0 end) AS `total_confirmadas`,sum(case when `reservas`.`estado` = 'pagado' then 1 else 0 end) AS `total_pagadas`,sum(case when `reservas`.`estado` = 'cancelado' then 1 else 0 end) AS `total_canceladas`,sum(`reservas`.`monto_pagado`) AS `ingresos_totales` from `reservas` */;
/*!50001 SET character_set_client      = @saved_cs_client */;
/*!50001 SET character_set_results     = @saved_cs_results */;
/*!50001 SET collation_connection      = @saved_col_connection */;
/*!50001 DROP VIEW IF EXISTS `vista_disponibilidad`*/;
/*!50001 SET @saved_cs_client          = @@character_set_client */;
/*!50001 SET @saved_cs_results         = @@character_set_results */;
/*!50001 SET @saved_col_connection     = @@collation_connection */;
/*!50001 SET character_set_client      = utf8mb4 */;
/*!50001 SET character_set_results     = utf8mb4 */;
/*!50001 SET collation_connection      = utf8mb4_general_ci */;
/*!50001 CREATE ALGORITHM=UNDEFINED */
/*!50013 SQL SECURITY INVOKER */
/*!50001 VIEW `vista_disponibilidad` AS select `p`.`id` AS `paquete_id`,`p`.`nombre` AS `paquete_nombre`,`s`.`id` AS `salida_id`,`s`.`fecha_salida` AS `fecha_salida`,`s`.`fecha_retorno` AS `fecha_retorno`,`s`.`cupo_maximo` AS `cupo_maximo`,`s`.`cupo_ocupado` AS `cupo_ocupado`,`s`.`cupo_maximo` - `s`.`cupo_ocupado` AS `cupo_disponible`,`s`.`estado` AS `estado` from (`salidas` `s` join `paquetes` `p` on(`p`.`id` = `s`.`paquete_id`)) where `s`.`fecha_salida` >= curdate() order by `s`.`fecha_salida` */;
/*!50001 SET character_set_client      = @saved_cs_client */;
/*!50001 SET character_set_results     = @saved_cs_results */;
/*!50001 SET collation_connection      = @saved_col_connection */;
/*!50001 DROP VIEW IF EXISTS `vista_reservas_admin`*/;
/*!50001 SET @saved_cs_client          = @@character_set_client */;
/*!50001 SET @saved_cs_results         = @@character_set_results */;
/*!50001 SET @saved_col_connection     = @@collation_connection */;
/*!50001 SET character_set_client      = utf8mb4 */;
/*!50001 SET character_set_results     = utf8mb4 */;
/*!50001 SET collation_connection      = utf8mb4_general_ci */;
/*!50001 CREATE ALGORITHM=UNDEFINED */
/*!50013 SQL SECURITY INVOKER */
/*!50001 VIEW `vista_reservas_admin` AS select `r`.`id` AS `id`,`r`.`codigo_reserva` AS `codigo_reserva`,`c`.`nombre_completo` AS `cliente_nombre`,`c`.`numero_celular` AS `cliente_celular`,`p`.`nombre` AS `paquete_nombre`,`s`.`fecha_salida` AS `fecha_salida`,`r`.`fecha_tour_deseada` AS `fecha_tour_deseada`,`r`.`cantidad_adultos` AS `cantidad_adultos`,`r`.`cantidad_ninos` AS `cantidad_ninos`,`r`.`monto_total` AS `monto_total`,`r`.`monto_pagado` AS `monto_pagado`,`r`.`monto_total` - `r`.`monto_pagado` AS `saldo_pendiente`,`r`.`estado` AS `estado`,`r`.`fecha_reserva` AS `fecha_reserva`,`a`.`nombre_completo` AS `atendido_por_nombre`,`r`.`notas_admin` AS `notas_admin` from ((((`reservas` `r` join `clientes` `c` on(`c`.`id` = `r`.`cliente_id`)) join `paquetes` `p` on(`p`.`id` = `r`.`paquete_id`)) left join `salidas` `s` on(`s`.`id` = `r`.`salida_id`)) left join `administradores` `a` on(`a`.`id` = `r`.`atendido_por`)) order by `r`.`fecha_reserva` desc */;
/*!50001 SET character_set_client      = @saved_cs_client */;
/*!50001 SET character_set_results     = @saved_cs_results */;
/*!50001 SET collation_connection      = @saved_col_connection */;
/*!40103 SET TIME_ZONE=@OLD_TIME_ZONE */;

/*!40101 SET SQL_MODE=@OLD_SQL_MODE */;
/*!40014 SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS */;
/*!40014 SET UNIQUE_CHECKS=@OLD_UNIQUE_CHECKS */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
/*!40111 SET SQL_NOTES=@OLD_SQL_NOTES */;

