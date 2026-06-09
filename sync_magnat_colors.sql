USE mebel_alatau;

-- Add color_code to sofa_colors if not exists (MySQL-compatible)
SET @s = (SELECT IF(
    (SELECT COUNT(*) FROM information_schema.COLUMNS
     WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='sofa_colors' AND COLUMN_NAME='color_code') = 0,
    'ALTER TABLE sofa_colors ADD COLUMN color_code VARCHAR(20) NULL DEFAULT NULL',
    'SELECT 1'
));
PREPARE st FROM @s; EXECUTE st; DEALLOCATE PREPARE st;

-- Add photo_url to sofa_color_options if not exists
SET @s = (SELECT IF(
    (SELECT COUNT(*) FROM information_schema.COLUMNS
     WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='sofa_color_options' AND COLUMN_NAME='photo_url') = 0,
    'ALTER TABLE sofa_color_options ADD COLUMN photo_url VARCHAR(255) NULL DEFAULT NULL',
    'SELECT 1'
));
PREPARE st FROM @s; EXECUTE st; DEALLOCATE PREPARE st;

-- Insert Magnat colors (dark gray anthracite)
INSERT INTO sofa_colors (name_ru, name_en, hex_color, color_code)
VALUES ('Темно-серый', 'Dark Gray', '#424242', '424242')
ON DUPLICATE KEY UPDATE hex_color='#424242', color_code='424242';

-- Steel blue gray
INSERT INTO sofa_colors (name_ru, name_en, hex_color, color_code)
VALUES ('Серо-голубой', 'Steel Blue', '#7a96ab', '7a96ab')
ON DUPLICATE KEY UPDATE hex_color='#7a96ab', color_code='7a96ab';

-- Emerald green
INSERT INTO sofa_colors (name_ru, name_en, hex_color, color_code)
VALUES ('Изумрудный', 'Emerald', '#2d7a52', '2d7a52')
ON DUPLICATE KEY UPDATE hex_color='#2d7a52', color_code='2d7a52';

-- Dark gray
INSERT INTO sofa_colors (name_ru, name_en, hex_color, color_code)
VALUES ('Серый', 'Gray', '#4a4a4a', '4a4a4a')
ON DUPLICATE KEY UPDATE hex_color='#4a4a4a', color_code='4a4a4a';

-- Sync ALL color_codes from hex_color
UPDATE sofa_colors
SET color_code = LOWER(REPLACE(hex_color, '#', ''))
WHERE hex_color IS NOT NULL AND hex_color != '';

SELECT id, name_ru, hex_color, color_code FROM sofa_colors ORDER BY id;
