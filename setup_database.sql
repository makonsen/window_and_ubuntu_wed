-- ไฟล์: database/setup_database.sql (ปลอดภัยสำหรับเก็บใน GitHub)
CREATE DATABASE IF NOT EXISTS `mydb`
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE `mydb`;

CREATE TABLE IF NOT EXISTS `tarot_cards` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `card_name` VARCHAR(255) NOT NULL,
  `image_path` VARCHAR(255) NOT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;