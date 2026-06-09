USE mebel_alatau;

-- Добавляем новые поля в sofa_projects
ALTER TABLE sofa_projects
    ADD COLUMN client_name   VARCHAR(255) NULL                                             AFTER chat_id,
    ADD COLUMN source        ENUM('instagram','tiktok','telegram','site') NOT NULL DEFAULT 'telegram' AFTER client_name,
    ADD COLUMN color_id      INT NULL                                                       AFTER source,
    ADD COLUMN price         INT NULL                                                       AFTER color_id,
    ADD COLUMN client_status ENUM('new','consulting','ordered','done','cancelled') NOT NULL DEFAULT 'new' AFTER status,
    ADD CONSTRAINT fk_project_color FOREIGN KEY (color_id) REFERENCES sofa_colors(id) ON DELETE SET NULL;

-- Для существующих записей: откуда клиент = telegram
UPDATE sofa_projects SET source = 'telegram' WHERE source != 'telegram' OR source IS NULL;
