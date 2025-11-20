-- MySQL dump 10.13  Distrib 8.0.41, for Win64 (x86_64)
--
-- Host: 127.0.0.1    Database: interfaces
-- ------------------------------------------------------
-- Server version	8.0.41

/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!50503 SET NAMES utf8 */;
/*!40103 SET @OLD_TIME_ZONE=@@TIME_ZONE */;
/*!40103 SET TIME_ZONE='+00:00' */;
/*!40014 SET @OLD_UNIQUE_CHECKS=@@UNIQUE_CHECKS, UNIQUE_CHECKS=0 */;
/*!40014 SET @OLD_FOREIGN_KEY_CHECKS=@@FOREIGN_KEY_CHECKS, FOREIGN_KEY_CHECKS=0 */;
/*!40101 SET @OLD_SQL_MODE=@@SQL_MODE, SQL_MODE='NO_AUTO_VALUE_ON_ZERO' */;
/*!40111 SET @OLD_SQL_NOTES=@@SQL_NOTES, SQL_NOTES=0 */;

--
-- Table structure for table `comentarios`
--

DROP TABLE IF EXISTS `comentarios`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `comentarios` (
  `id` int NOT NULL AUTO_INCREMENT,
  `id_usuario` int DEFAULT NULL,
  `nombre_anonimo` varchar(50) DEFAULT NULL,
  `tipo` enum('pelicula','musica') NOT NULL,
  `id_referencia` int NOT NULL,
  `contenido` text NOT NULL,
  `fecha` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `id_usuario` (`id_usuario`),
  CONSTRAINT `comentarios_ibfk_1` FOREIGN KEY (`id_usuario`) REFERENCES `usuarios` (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `comentarios`
--

LOCK TABLES `comentarios` WRITE;
/*!40000 ALTER TABLE `comentarios` DISABLE KEYS */;
INSERT INTO `comentarios` VALUES (1,1,NULL,'pelicula',4,'Me gusta esta pelicula :D, es bonita','2025-11-20 14:29:27');
/*!40000 ALTER TABLE `comentarios` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `foro_musica`
--

DROP TABLE IF EXISTS `foro_musica`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `foro_musica` (
  `id` int NOT NULL AUTO_INCREMENT,
  `id_usuario` int DEFAULT NULL,
  `titulo` varchar(150) NOT NULL,
  `contenido` text NOT NULL,
  `imagen_url` varchar(255) DEFAULT NULL,
  `estado` enum('pendiente','aprobado') DEFAULT 'aprobado',
  `fecha` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `id_usuario` (`id_usuario`),
  CONSTRAINT `foro_musica_ibfk_1` FOREIGN KEY (`id_usuario`) REFERENCES `usuarios` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `foro_musica`
--

LOCK TABLES `foro_musica` WRITE;
/*!40000 ALTER TABLE `foro_musica` DISABLE KEYS */;
/*!40000 ALTER TABLE `foro_musica` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `foro_peliculas`
--

DROP TABLE IF EXISTS `foro_peliculas`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `foro_peliculas` (
  `id` int NOT NULL AUTO_INCREMENT,
  `id_usuario` int DEFAULT NULL,
  `titulo` varchar(150) NOT NULL,
  `contenido` text NOT NULL,
  `imagen_url` varchar(255) DEFAULT NULL,
  `estado` enum('pendiente','aprobado') DEFAULT 'aprobado',
  `fecha` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `id_usuario` (`id_usuario`),
  CONSTRAINT `foro_peliculas_ibfk_1` FOREIGN KEY (`id_usuario`) REFERENCES `usuarios` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `foro_peliculas`
--

LOCK TABLES `foro_peliculas` WRITE;
/*!40000 ALTER TABLE `foro_peliculas` DISABLE KEYS */;
/*!40000 ALTER TABLE `foro_peliculas` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `likes`
--

DROP TABLE IF EXISTS `likes`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `likes` (
  `id` int NOT NULL AUTO_INCREMENT,
  `id_usuario` int NOT NULL,
  `tipo` enum('pelicula','musica','muro') NOT NULL,
  `id_referencia` int NOT NULL,
  `fecha` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `id_usuario` (`id_usuario`),
  CONSTRAINT `likes_ibfk_1` FOREIGN KEY (`id_usuario`) REFERENCES `usuarios` (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=26 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `likes`
--

LOCK TABLES `likes` WRITE;
/*!40000 ALTER TABLE `likes` DISABLE KEYS */;
INSERT INTO `likes` VALUES (18,2,'pelicula',2,'2025-11-20 09:09:59'),(20,2,'musica',1,'2025-11-20 09:10:24'),(21,1,'muro',4,'2025-11-20 20:54:15'),(23,1,'muro',3,'2025-11-20 20:55:37'),(24,1,'muro',2,'2025-11-20 20:56:42'),(25,1,'muro',6,'2025-11-20 21:01:08');
/*!40000 ALTER TABLE `likes` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `muro_recomendaciones`
--

DROP TABLE IF EXISTS `muro_recomendaciones`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `muro_recomendaciones` (
  `id` int NOT NULL AUTO_INCREMENT,
  `id_usuario` int NOT NULL,
  `mensaje` text NOT NULL,
  `categoria` enum('pelicula','musica','otro') DEFAULT 'otro',
  `likes` int NOT NULL DEFAULT '0',
  `fecha` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `id_usuario` (`id_usuario`),
  CONSTRAINT `muro_recomendaciones_ibfk_1` FOREIGN KEY (`id_usuario`) REFERENCES `usuarios` (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=9 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `muro_recomendaciones`
--

LOCK TABLES `muro_recomendaciones` WRITE;
/*!40000 ALTER TABLE `muro_recomendaciones` DISABLE KEYS */;
INSERT INTO `muro_recomendaciones` VALUES (2,2,'hey :D','musica',2,'2025-11-20 00:17:45'),(3,2,'hola!','pelicula',0,'2025-11-20 00:28:53'),(4,1,'cuidado >:txd','otro',0,'2025-11-20 00:35:50'),(6,1,'hola me gusta undisputed','pelicula',0,'2025-11-20 15:01:04'),(8,1,'hola','pelicula',0,'2025-11-20 15:55:34');
/*!40000 ALTER TABLE `muro_recomendaciones` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `muro_respuestas`
--

DROP TABLE IF EXISTS `muro_respuestas`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `muro_respuestas` (
  `id` int NOT NULL AUTO_INCREMENT,
  `muro_id` int NOT NULL,
  `id_usuario` int NOT NULL,
  `mensaje` text NOT NULL,
  `fecha` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `muro_id` (`muro_id`),
  KEY `id_usuario` (`id_usuario`),
  CONSTRAINT `muro_respuestas_ibfk_1` FOREIGN KEY (`muro_id`) REFERENCES `muro_recomendaciones` (`id`) ON DELETE CASCADE,
  CONSTRAINT `muro_respuestas_ibfk_2` FOREIGN KEY (`id_usuario`) REFERENCES `usuarios` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=9 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `muro_respuestas`
--

LOCK TABLES `muro_respuestas` WRITE;
/*!40000 ALTER TABLE `muro_respuestas` DISABLE KEYS */;
INSERT INTO `muro_respuestas` VALUES (1,2,2,'hey','2025-11-20 00:28:40'),(2,2,2,':D','2025-11-20 00:28:45'),(3,3,2,':>','2025-11-20 00:29:01'),(7,4,1,'jeje jerejere','2025-11-20 14:39:44'),(8,8,1,'hola','2025-11-20 15:55:51');
/*!40000 ALTER TABLE `muro_respuestas` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `musica`
--

DROP TABLE IF EXISTS `musica`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `musica` (
  `id` int NOT NULL AUTO_INCREMENT,
  `titulo` varchar(150) NOT NULL,
  `genero` varchar(100) DEFAULT NULL,
  `artista` varchar(100) DEFAULT NULL,
  `descripcion` text,
  `imagen_url` varchar(255) DEFAULT NULL,
  `video_url` varchar(255) DEFAULT NULL,
  `fecha_subida` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `id_admin` int DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `id_admin` (`id_admin`),
  CONSTRAINT `musica_ibfk_1` FOREIGN KEY (`id_admin`) REFERENCES `usuarios` (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=7 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `musica`
--

LOCK TABLES `musica` WRITE;
/*!40000 ALTER TABLE `musica` DISABLE KEYS */;
INSERT INTO `musica` VALUES (1,'Titanium','ELECTRONICA','David Guetta','Éxito global con voz poderosa de Sia y producción explosiva de Guetta. Un referente del EDM.','https://res.cloudinary.com/drhxvaazl/image/upload/v1761177924/musica/musica/music0.3_1761177918.jpg','https://www.youtube.com/watch?v=JRfuAukYTKg&list=RDJRfuAukYTKg&start_radio=1','2025-10-23 00:05:22',NULL),(3,'Lose Yourself','RAP','Eminem','Uno de los himnos del rap mundial. Con letra motivacional y un beat intenso, consolidó a Eminem como leyenda.','https://res.cloudinary.com/drhxvaazl/image/upload/v1763605479/musica/musica/music0.1_1763605477.jpg','https://www.youtube.com/watch?v=xFYQQPAOz7Y&list=RDxFYQQPAOz7Y&start_radio=1','2025-11-20 02:24:38',NULL),(4,'Thriller','POP','Michael Jackson','El tema pop más famoso de la historia. Innovador en sonido y video, mezcla misterio y ritmo inolvidable.','https://res.cloudinary.com/drhxvaazl/image/upload/v1763605813/musica/musica/music0.2_1763605812.jpg','https://www.youtube.com/watch?v=sOnqjkJTMaA&list=RDsOnqjkJTMaA&start_radio=1','2025-11-20 02:30:14',NULL),(5,'Twinz (Deep Cover ’98)','RAP','Big Pun','Un clásico del rap latino en EE. UU., con un flow agresivo y técnico. Big Pun muestra su potencia lírica junto a Fat Joe.','https://res.cloudinary.com/drhxvaazl/image/upload/v1763605816/musica/musica/music1_1763605814.jpg','https://www.youtube.com/watch?v=AiwvPmRTv6M&list=RDAiwvPmRTv6M&start_radio=1','2025-11-20 02:30:15',NULL),(6,'That’z My Name','RAP','Sly Boogy','Un tema underground con estilo callejero y beat pesado, característico del rap de la Costa Oeste en esa época.','https://res.cloudinary.com/drhxvaazl/image/upload/v1763605817/musica/musica/music2_1763605815.jpg','https://www.youtube.com/watch?v=xVh4ORk3gFs&list=RDxVh4ORk3gFs&start_radio=1','2025-11-20 02:30:17',NULL);
/*!40000 ALTER TABLE `musica` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `peliculas`
--

DROP TABLE IF EXISTS `peliculas`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `peliculas` (
  `id` int NOT NULL AUTO_INCREMENT,
  `titulo` varchar(150) NOT NULL,
  `categoria` varchar(100) DEFAULT NULL,
  `director` varchar(100) DEFAULT NULL,
  `descripcion` text,
  `imagen_url` varchar(255) DEFAULT NULL,
  `video_url` varchar(255) DEFAULT NULL,
  `fecha_subida` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `id_admin` int DEFAULT NULL,
  `rating_promedio` float DEFAULT '0',
  PRIMARY KEY (`id`),
  KEY `id_admin` (`id_admin`),
  CONSTRAINT `peliculas_ibfk_1` FOREIGN KEY (`id_admin`) REFERENCES `usuarios` (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=8 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `peliculas`
--

LOCK TABLES `peliculas` WRITE;
/*!40000 ALTER TABLE `peliculas` DISABLE KEYS */;
INSERT INTO `peliculas` VALUES (1,'Mad Max: Fury Road','Acción','George Miller','prueba','https://res.cloudinary.com/drhxvaazl/image/upload/v1761106677/peliculas_ritmoclip/peli0.1.jpg','https://www.youtube.com/watch?v=GvsFoGIuRX4','2025-10-22 04:17:57',NULL,0),(2,'Schindler’s List (La Lista de Schindler)','Biográfico','Steven Spielberg','Oskar Schindler (Liam Neeson), un empresario alemán, salva a más de mil judíos durante el Holocausto empleándolos en su fábrica. Una historia desgarradora sobre el coraje, la humanidad y la tragedia histórica, filmada en blanco y negro para intensificar su impacto emocional.','https://res.cloudinary.com/drhxvaazl/image/upload/v1761178168/peliculas/peliculas/peli0.4_1761178165.jpg','https://www.youtube.com/watch?v=7q-ETFeMxwI','2025-10-23 00:09:26',NULL,3),(3,'La La Land','Drama','Damien Chazelle','Mia (Emma Stone) y Sebastian (Ryan Gosling) persiguen sus sueños en Los Ángeles mientras viven un intenso romance. Una mezcla de música, baile y emoción que celebra la pasión, los sacrificios y la magia del amor en el camino hacia los sueños personales.','https://res.cloudinary.com/drhxvaazl/image/upload/v1761178170/peliculas/peliculas/peli0.2_1761178167.jpg','https://www.youtube.com/watch?v=45s24h98iOc','2025-10-23 00:09:28',NULL,3),(5,'Undisputed III: Redemption','Acción/Suspenso','Isaac Florentine','Un campeón de lucha profesional es trasladado a una prisión ucraniana para participar en un torneo en el que se competirá a vida o muerte con apuestas millonarias y en el que el vencedor obtendrá la libertad.','https://res.cloudinary.com/drhxvaazl/image/upload/v1763647894/peliculas/peliculas/undisputed_1763647890.jpg','https://www.youtube.com/watch?v=1bp_yqbpxEk','2025-11-20 14:11:35',NULL,7),(6,'Forrest Gump','Drama','Robert Zemeckis','Forrest (Tom Hanks), un hombre con un bajo coeficiente intelectual pero un corazón puro, narra su vida mientras se convierte accidentalmente en testigo y protagonista de eventos históricos de Estados Unidos. Una historia emotiva sobre amor, perseverancia y destino.','https://res.cloudinary.com/drhxvaazl/image/upload/v1763654000/peliculas/peliculas/peli10_1763653998.jpg','https://www.youtube.com/watch?v=Cyh1LpxnaxI','2025-11-20 15:53:21',NULL,4),(7,'Back to the Future','Ciencia ficcion','Robert Zemeckis','Marty McFly (Michael J. Fox) viaja accidentalmente al pasado en un DeLorean modificado por el excéntrico Doc Brown. Allí debe asegurarse de que sus padres se enamoren para no desaparecer del futuro. Una aventura divertida y emocionante que se convirtió en ícono cultural.','https://res.cloudinary.com/drhxvaazl/image/upload/v1763654003/peliculas/peliculas/peli11_1763654002.jpg','https://www.youtube.com/watch?v=qvsgGtivCgs','2025-11-20 15:53:23',NULL,4);
/*!40000 ALTER TABLE `peliculas` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `respuestas_foro`
--

DROP TABLE IF EXISTS `respuestas_foro`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `respuestas_foro` (
  `id` int NOT NULL AUTO_INCREMENT,
  `foro_tipo` enum('peliculas','musica') NOT NULL,
  `id_foro` int NOT NULL,
  `id_usuario` int DEFAULT NULL,
  `nombre_anonimo` varchar(50) DEFAULT NULL,
  `contenido` text NOT NULL,
  `fecha` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `id_usuario` (`id_usuario`),
  CONSTRAINT `respuestas_foro_ibfk_1` FOREIGN KEY (`id_usuario`) REFERENCES `usuarios` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `respuestas_foro`
--

LOCK TABLES `respuestas_foro` WRITE;
/*!40000 ALTER TABLE `respuestas_foro` DISABLE KEYS */;
/*!40000 ALTER TABLE `respuestas_foro` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `usuarios`
--

DROP TABLE IF EXISTS `usuarios`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `usuarios` (
  `id` int NOT NULL AUTO_INCREMENT,
  `nombre_usuario` varchar(50) NOT NULL,
  `correo` varchar(100) NOT NULL,
  `contrasena` varchar(255) NOT NULL,
  `rol` enum('admin','usuario') DEFAULT 'usuario',
  `fecha_registro` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `nombre_usuario` (`nombre_usuario`),
  UNIQUE KEY `correo` (`correo`)
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `usuarios`
--

LOCK TABLES `usuarios` WRITE;
/*!40000 ALTER TABLE `usuarios` DISABLE KEYS */;
INSERT INTO `usuarios` VALUES (1,'admin','admin@ritmoclip.com','$2y$10$UD5WZh92sGgeby94LlLaKulPyb1Q/WD9jIodADj60b0MVnTUZ3pou','admin','2025-10-21 01:47:34'),(2,'prueba','prueba@correo.com','$2y$10$9yips.c9EMhoc5a.eczIOe0l8lLW6lJ78c88eu0UPDmkZ3PhOXSYC','usuario','2025-10-22 23:06:16');
/*!40000 ALTER TABLE `usuarios` ENABLE KEYS */;
UNLOCK TABLES;
/*!40103 SET TIME_ZONE=@OLD_TIME_ZONE */;

/*!40101 SET SQL_MODE=@OLD_SQL_MODE */;
/*!40014 SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS */;
/*!40014 SET UNIQUE_CHECKS=@OLD_UNIQUE_CHECKS */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
/*!40111 SET SQL_NOTES=@OLD_SQL_NOTES */;

-- Dump completed on 2025-11-20 11:23:22
