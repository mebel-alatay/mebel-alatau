USE mebel_alatau;

-- Таблица: цвета
CREATE TABLE IF NOT EXISTS sofa_colors (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name_en VARCHAR(100) NOT NULL,
    name_ru VARCHAR(100) NOT NULL,
    note TEXT
);

INSERT INTO sofa_colors (name_en, name_ru, note) VALUES
    ('white',       'Белый',        NULL),
    ('gray',        'Серый',        NULL),
    ('dark_gray',   'Тёмно-серый',  NULL),
    ('beige',       'Бежевый',      NULL),
    ('brown',       'Коричневый',   NULL),
    ('black',       'Чёрный',       NULL),
    ('blue',        'Синий',        NULL),
    ('green',       'Зелёный',      NULL),
    ('cream',       'Кремовый',     NULL),
    ('caramel',     'Карамельный',  NULL);

-- Таблица: виды диванов
CREATE TABLE IF NOT EXISTS sofa_views (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL
);

INSERT INTO sofa_views (name) VALUES
    ('Прямой'),
    ('Угловой');

-- Таблица: диваны
CREATE TABLE IF NOT EXISTS sofas (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    name        VARCHAR(255)    NOT NULL,
    photo_url   VARCHAR(500),
    length_cm   INT,
    color_id    INT,
    material    TEXT,
    view_id     INT,
    features    TEXT,
    FOREIGN KEY (color_id) REFERENCES sofa_colors(id) ON DELETE SET NULL,
    FOREIGN KEY (view_id)  REFERENCES sofa_views(id)  ON DELETE SET NULL
);

-- Таблица: проекты подбора дивана через бота
CREATE TABLE IF NOT EXISTS sofa_projects (
    id             INT AUTO_INCREMENT PRIMARY KEY,
    chat_id        BIGINT NOT NULL,
    client_name    VARCHAR(255) NULL,
    source         ENUM('instagram','tiktok','telegram','site') NOT NULL DEFAULT 'telegram',
    color_id       INT NULL,
    price          INT NULL,
    room_photo     TEXT NULL,
    room_prompt    TEXT NULL,
    sofa_photo     TEXT NULL,
    sofa_result    TEXT NULL,
    sofa_id        INT NULL,
    status         ENUM('pending', 'success') NOT NULL DEFAULT 'pending',
    client_status  ENUM('new','consulting','ordered','done','cancelled') NOT NULL DEFAULT 'new',
    created_at     TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at     TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_chat_id (chat_id),
    FOREIGN KEY (sofa_id)   REFERENCES sofas(id)       ON DELETE SET NULL,
    FOREIGN KEY (color_id)  REFERENCES sofa_colors(id) ON DELETE SET NULL
);
