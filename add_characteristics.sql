USE mebel_alatau;

CREATE TABLE IF NOT EXISTS sofa_characteristics (
    id         INT AUTO_INCREMENT PRIMARY KEY,
    sofa_id    INT NOT NULL,
    name       VARCHAR(100) NOT NULL,
    value      VARCHAR(255) NOT NULL,
    sort_order INT NOT NULL DEFAULT 0,
    INDEX idx_sofa_id (sofa_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
