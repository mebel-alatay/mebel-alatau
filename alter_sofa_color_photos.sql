-- Миграция: поддержка фото по цвету для каждого дивана
-- Запустить один раз в MySQL: mysql -u mebel_user -p mebel_alatau < alter_sofa_color_photos.sql

USE mebel_alatau;

-- 1. Добавляем код цвета в таблицу цветов (для сопоставления с файлами типа Magnat15)
ALTER TABLE sofa_colors
    ADD COLUMN IF NOT EXISTS color_code VARCHAR(20) NULL DEFAULT NULL COMMENT 'Код цвета из файла (например 15 для Magnat15.png)';

-- 2. Добавляем поле фото в таблицу связи диван↔цвет (фото конкретного дивана в этом цвете)
ALTER TABLE sofa_color_options
    ADD COLUMN IF NOT EXISTS photo_url VARCHAR(255) NULL DEFAULT NULL COMMENT 'Фото дивана в данном цвете';

-- Проверяем
SELECT 'color_code' AS col, COUNT(*) AS exists_in_sofa_colors
FROM information_schema.COLUMNS
WHERE TABLE_SCHEMA='mebel_alatau' AND TABLE_NAME='sofa_colors' AND COLUMN_NAME='color_code'
UNION ALL
SELECT 'photo_url', COUNT(*)
FROM information_schema.COLUMNS
WHERE TABLE_SCHEMA='mebel_alatau' AND TABLE_NAME='sofa_color_options' AND COLUMN_NAME='photo_url';
