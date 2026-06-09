CREATE DATABASE IF NOT EXISTS mebel_alatau CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER IF NOT EXISTS 'mebel_user'@'localhost' IDENTIFIED BY 'Mebel@2026!Secure';
GRANT ALL PRIVILEGES ON mebel_alatau.* TO 'mebel_user'@'localhost';
FLUSH PRIVILEGES;
SHOW DATABASES;
