-- ============================================================
-- Веб-приложение «ТрекеPet» — установочный дамп базы данных
-- СУБД: MySQL 8.0+
-- Кодировка: utf8mb4 / utf8mb4_unicode_ci
--
-- Состав: структура всех таблиц + демонстрационные данные.
-- Демо-аккаунты (пароли указаны в README.md):
--   admin@trekepet.ru  / Admin123!
--   owner@trekepet.ru  / Owner123!
--   family@trekepet.ru / Family123!
--   vet@trekepet.ru    / Vet12345!
-- ============================================================

CREATE DATABASE IF NOT EXISTS `trekepet_db`
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;

USE `trekepet_db`;

SET NAMES utf8mb4;

/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!50503 SET NAMES utf8mb4 */;
/*!40103 SET @OLD_TIME_ZONE=@@TIME_ZONE */;
/*!40103 SET TIME_ZONE='+00:00' */;
/*!40014 SET @OLD_UNIQUE_CHECKS=@@UNIQUE_CHECKS, UNIQUE_CHECKS=0 */;
/*!40014 SET @OLD_FOREIGN_KEY_CHECKS=@@FOREIGN_KEY_CHECKS, FOREIGN_KEY_CHECKS=0 */;
/*!40101 SET @OLD_SQL_MODE=@@SQL_MODE, SQL_MODE='NO_AUTO_VALUE_ON_ZERO' */;
/*!40111 SET @OLD_SQL_NOTES=@@SQL_NOTES, SQL_NOTES=0 */;
DROP TABLE IF EXISTS `Articles`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `Articles` (
  `id_article` int NOT NULL AUTO_INCREMENT,
  `id_admin` int NOT NULL,
  `title` varchar(200) COLLATE utf8mb4_unicode_ci NOT NULL,
  `content` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `image_url` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  PRIMARY KEY (`id_article`),
  KEY `articles_ibfk_1` (`id_admin`),
  CONSTRAINT `articles_ibfk_1` FOREIGN KEY (`id_admin`) REFERENCES `Users` (`id_user`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=8 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `Events`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `Events` (
  `id_event` int NOT NULL AUTO_INCREMENT,
  `id_pet` int NOT NULL,
  `event_type` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `category` varchar(32) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `description` text COLLATE utf8mb4_unicode_ci,
  `event_date` datetime NOT NULL,
  `created_by` int DEFAULT NULL,
  `is_done` tinyint(1) NOT NULL DEFAULT '0',
  `done_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id_event`),
  KEY `idx_events_pet_date` (`id_pet`,`event_date`),
  KEY `idx_events_pet_done` (`id_pet`,`is_done`),
  KEY `fk_events_created_by` (`created_by`),
  CONSTRAINT `events_ibfk_1` FOREIGN KEY (`id_pet`) REFERENCES `Pets` (`id_pet`) ON DELETE CASCADE,
  CONSTRAINT `fk_events_created_by` FOREIGN KEY (`created_by`) REFERENCES `Users` (`id_user`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=12 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `Family_Access`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `Family_Access` (
  `id_user` int NOT NULL,
  `id_pet` int NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id_user`,`id_pet`),
  KEY `id_pet` (`id_pet`),
  CONSTRAINT `family_access_ibfk_1` FOREIGN KEY (`id_user`) REFERENCES `Users` (`id_user`) ON DELETE CASCADE,
  CONSTRAINT `family_access_ibfk_2` FOREIGN KEY (`id_pet`) REFERENCES `Pets` (`id_pet`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `Pets`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `Pets` (
  `id_pet` int NOT NULL AUTO_INCREMENT,
  `id_owner` int NOT NULL,
  `name` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `species` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `breed` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `birth_date` date DEFAULT NULL,
  `weight` float DEFAULT NULL,
  `is_sterilized` tinyint(1) DEFAULT NULL,
  `avatar_url` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  PRIMARY KEY (`id_pet`),
  KEY `pets_ibfk_1` (`id_owner`),
  CONSTRAINT `pets_ibfk_1` FOREIGN KEY (`id_owner`) REFERENCES `Users` (`id_user`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=10 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `Reminders`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `Reminders` (
  `id_reminder` int NOT NULL AUTO_INCREMENT,
  `id_event` int DEFAULT NULL,
  `id_pet` int DEFAULT NULL,
  `title` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `remind_date` datetime NOT NULL,
  `repeat_interval` int DEFAULT NULL,
  `repeat_unit` enum('day','week','month','year') COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `repeat_until` date DEFAULT NULL,
  `is_active` tinyint(1) DEFAULT '1',
  PRIMARY KEY (`id_reminder`),
  KEY `id_event` (`id_event`),
  KEY `idx_reminders_pet_date` (`id_pet`,`remind_date`),
  CONSTRAINT `fk_reminders_pet` FOREIGN KEY (`id_pet`) REFERENCES `Pets` (`id_pet`) ON DELETE CASCADE,
  CONSTRAINT `reminders_ibfk_1` FOREIGN KEY (`id_event`) REFERENCES `Events` (`id_event`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=6 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `Users`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `Users` (
  `id_user` int NOT NULL AUTO_INCREMENT,
  `email` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `password_hash` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `name` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `role` enum('Owner','Vet','Admin') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'Owner',
  `is_blocked` tinyint(1) NOT NULL DEFAULT '0',
  `blocked_at` datetime DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id_user`),
  UNIQUE KEY `email` (`email`)
) ENGINE=InnoDB AUTO_INCREMENT=9 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `Vet_Access`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `Vet_Access` (
  `id_vet` int NOT NULL,
  `id_pet` int NOT NULL,
  `access_type` enum('temporary','permanent') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'permanent',
  `expires_at` datetime DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT '1',
  `revoked_at` datetime DEFAULT NULL,
  `granted_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id_vet`,`id_pet`),
  KEY `id_pet` (`id_pet`),
  KEY `idx_vet_access_active` (`id_vet`,`is_active`,`expires_at`),
  CONSTRAINT `vet_access_ibfk_1` FOREIGN KEY (`id_vet`) REFERENCES `Users` (`id_user`) ON DELETE CASCADE,
  CONSTRAINT `vet_access_ibfk_2` FOREIGN KEY (`id_pet`) REFERENCES `Pets` (`id_pet`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `Vet_Comments`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `Vet_Comments` (
  `id_comment` int NOT NULL AUTO_INCREMENT,
  `id_pet` int NOT NULL,
  `id_event` int DEFAULT NULL,
  `id_vet` int NOT NULL,
  `comment` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id_comment`),
  KEY `idx_comments_pet` (`id_pet`,`created_at`),
  KEY `fk_comments_event` (`id_event`),
  KEY `fk_comments_vet` (`id_vet`),
  CONSTRAINT `fk_comments_event` FOREIGN KEY (`id_event`) REFERENCES `Events` (`id_event`) ON DELETE CASCADE,
  CONSTRAINT `fk_comments_pet` FOREIGN KEY (`id_pet`) REFERENCES `Pets` (`id_pet`) ON DELETE CASCADE,
  CONSTRAINT `fk_comments_vet` FOREIGN KEY (`id_vet`) REFERENCES `Users` (`id_user`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `Weight_Log`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `Weight_Log` (
  `id_weight` int NOT NULL AUTO_INCREMENT,
  `id_pet` int NOT NULL,
  `weight` decimal(6,2) NOT NULL,
  `measured_at` datetime NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id_weight`),
  KEY `idx_weight_pet_date` (`id_pet`,`measured_at`),
  CONSTRAINT `fk_weight_pet` FOREIGN KEY (`id_pet`) REFERENCES `Pets` (`id_pet`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=16 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40103 SET TIME_ZONE=@OLD_TIME_ZONE */;

/*!40101 SET SQL_MODE=@OLD_SQL_MODE */;
/*!40014 SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS */;
/*!40014 SET UNIQUE_CHECKS=@OLD_UNIQUE_CHECKS */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
/*!40111 SET SQL_NOTES=@OLD_SQL_NOTES */;

-- Демонстрационные данные «ТрекеPet».
-- Скрипт идемпотентен: повторный запуск не создаёт дубликаты.
-- Пароли: Admin123!, Owner123!, Family123!, Vet12345!

USE trekepet_db;

INSERT INTO Users (name, email, password_hash, role, is_blocked)
VALUES
    ('Администратор', 'admin@trekepet.ru', '$2y$10$Xop170pIbJ/3k87rj9BmI.UTO3FP3ak6eeAROtUK4goaT/agr0mX2', 'Admin', 0),
    ('Анна Владельцева', 'owner@trekepet.ru', '$2y$10$WcdI21uOtzLUecC2EYqOseZDkFMC.1QhqZvnJwyYOpkZl.tMBMuD.', 'Owner', 0),
    ('Мария Родственникова', 'family@trekepet.ru', '$2y$10$rGAniAe7scn3C6LJQ.CerOtyyvu1SdVttP6AAQfXbIcvCfNaJYG0m', 'Owner', 0),
    ('Игорь Ветров', 'vet@trekepet.ru', '$2y$10$9SiWjrkGh0f0x2O5cx1gZOpQAOuGDinTW0znJAuzWzNzSkXm1lv3W', 'Vet', 0)
ON DUPLICATE KEY UPDATE
    name = VALUES(name),
    password_hash = VALUES(password_hash),
    role = VALUES(role),
    is_blocked = 0,
    blocked_at = NULL;

SET @owner_id = (SELECT id_user FROM Users WHERE email = 'owner@trekepet.ru' LIMIT 1);
SET @family_id = (SELECT id_user FROM Users WHERE email = 'family@trekepet.ru' LIMIT 1);
SET @vet_id = (SELECT id_user FROM Users WHERE email = 'vet@trekepet.ru' LIMIT 1);

INSERT INTO Pets (id_owner, name, species, breed, birth_date, weight, is_sterilized, avatar_url)
SELECT @owner_id, 'Барсик', 'Кошка', 'Британская короткошёрстная', '2022-04-12', 4.50, 1,
       'https://images.unsplash.com/photo-1574158622682-e40e69881006?auto=format&fit=crop&w=400&q=80'
 WHERE NOT EXISTS (
       SELECT 1 FROM Pets WHERE id_owner = @owner_id AND name = 'Барсик'
 );

SET @pet_created = ROW_COUNT();
SET @pet_id = (SELECT id_pet FROM Pets WHERE id_owner = @owner_id AND name = 'Барсик' ORDER BY id_pet LIMIT 1);

INSERT INTO Weight_Log (id_pet, weight, measured_at)
SELECT @pet_id, 4.20, DATE_SUB(NOW(), INTERVAL 60 DAY) FROM DUAL WHERE @pet_created = 1;
INSERT INTO Weight_Log (id_pet, weight, measured_at)
SELECT @pet_id, 4.35, DATE_SUB(NOW(), INTERVAL 30 DAY) FROM DUAL WHERE @pet_created = 1;
INSERT INTO Weight_Log (id_pet, weight, measured_at)
SELECT @pet_id, 4.30, DATE_SUB(NOW(), INTERVAL 14 DAY) FROM DUAL WHERE @pet_created = 1;
INSERT INTO Weight_Log (id_pet, weight, measured_at)
SELECT @pet_id, 4.50, DATE_SUB(NOW(), INTERVAL 2 DAY) FROM DUAL WHERE @pet_created = 1;

INSERT INTO Events (id_pet, event_type, category, description, event_date, created_by)
SELECT @pet_id, 'Рутинное', 'feeding', 'Утреннее кормление: 80 г влажного корма', DATE_SUB(NOW(), INTERVAL 1 DAY), @owner_id
 WHERE @pet_created = 1;
INSERT INTO Events (id_pet, event_type, category, description, event_date, created_by)
SELECT @pet_id, 'Рутинное', 'walking', 'Игры с игрушкой-удочкой, 20 минут', DATE_SUB(NOW(), INTERVAL 12 HOUR), @family_id
 WHERE @pet_created = 1;
INSERT INTO Events (id_pet, event_type, category, description, event_date, created_by)
SELECT @pet_id, 'Медицинское', 'medication', 'Антипаразитарная обработка (капли на холку)', DATE_SUB(NOW(), INTERVAL 3 DAY), @owner_id
 WHERE @pet_created = 1;
INSERT INTO Events (id_pet, event_type, category, description, event_date, created_by)
SELECT @pet_id, 'Медицинское', 'vet_visit', 'Плановый осмотр, ветеринар отметил здоровые зубы', DATE_SUB(NOW(), INTERVAL 10 DAY), @owner_id
 WHERE @pet_created = 1;

INSERT INTO Reminders (id_event, id_pet, title, remind_date, repeat_interval, repeat_unit, repeat_until, is_active)
SELECT NULL, @pet_id, 'Ревакцинация комплексной вакциной', DATE_ADD(NOW(), INTERVAL 3 DAY), NULL, NULL, NULL, 1
 WHERE @pet_created = 1;
INSERT INTO Reminders (id_event, id_pet, title, remind_date, repeat_interval, repeat_unit, repeat_until, is_active)
SELECT NULL, @pet_id, 'Обработка от паразитов', DATE_ADD(NOW(), INTERVAL 5 DAY), 1, 'month', DATE_ADD(CURDATE(), INTERVAL 1 YEAR), 1
 WHERE @pet_created = 1;
INSERT INTO Reminders (id_event, id_pet, title, remind_date, repeat_interval, repeat_unit, repeat_until, is_active)
SELECT NULL, @pet_id, 'Купить корм', DATE_ADD(NOW(), INTERVAL 8 DAY), NULL, NULL, NULL, 1
 WHERE @pet_created = 1;

INSERT IGNORE INTO Family_Access (id_user, id_pet) VALUES (@family_id, @pet_id);

INSERT INTO Vet_Access (id_vet, id_pet, access_type, expires_at, is_active, revoked_at)
VALUES (@vet_id, @pet_id, 'permanent', NULL, 1, NULL)
ON DUPLICATE KEY UPDATE
    access_type = 'permanent',
    expires_at = NULL,
    is_active = 1,
    revoked_at = NULL;

INSERT INTO Vet_Comments (id_pet, id_event, id_vet, comment)
SELECT @pet_id, NULL, @vet_id,
       'Питомец здоров. Продолжайте ежемесячную обработку от паразитов и контроль веса раз в две недели.'
 WHERE @pet_created = 1;

INSERT INTO Articles (id_admin, title, content, image_url)
SELECT u.id_user, '10 правил здорового питания для кошек',
       'Сбалансированный рацион — основа здоровья кошки. В статье собраны базовые правила: подбирайте корм по возрасту и весу, не смешивайте промышленный и домашний рацион без консультации врача, следите за свежестью воды, ограничьте лакомства и не кормите питомца со стола.',
       'https://images.unsplash.com/photo-1514888286974-6c03e2ca1dba?auto=format&fit=crop&w=800&q=80'
  FROM Users u
 WHERE u.email = 'admin@trekepet.ru'
   AND NOT EXISTS (SELECT 1 FROM Articles WHERE title = '10 правил здорового питания для кошек' LIMIT 1);

INSERT INTO Articles (id_admin, title, content, image_url)
SELECT u.id_user, 'Как приучить собаку к прогулкам',
       'Регулярные прогулки важны не только для физической активности, но и для социализации. Начните с коротких выходов в спокойное время, поощряйте спокойное поведение, постепенно увеличивайте маршрут и всегда берите с собой воду и пакеты для уборки.',
       'https://images.unsplash.com/photo-1552053831-71594a27632d?auto=format&fit=crop&w=800&q=80'
  FROM Users u
 WHERE u.email = 'admin@trekepet.ru'
   AND NOT EXISTS (SELECT 1 FROM Articles WHERE title = 'Как приучить собаку к прогулкам' LIMIT 1);

INSERT INTO Articles (id_admin, title, content, image_url)
SELECT u.id_user, 'Первая помощь питомцу: что важно знать',
       'При появлении тревожных симптомов сохраняйте спокойствие и не занимайтесь самолечением. Зафиксируйте время появления симптомов, ограничьте доступ к опасным предметам, свяжитесь с ветеринарной клиникой и следуйте рекомендациям врача. Для экстренных случаев заранее сохраните телефон ближайшей круглосуточной клиники.',
       'https://images.unsplash.com/photo-1548199973-03cce0bbc87b?auto=format&fit=crop&w=800&q=80'
  FROM Users u
 WHERE u.email = 'admin@trekepet.ru'
   AND NOT EXISTS (SELECT 1 FROM Articles WHERE title = 'Первая помощь питомцу: что важно знать' LIMIT 1);

-- Демонстрационные данные завершены.