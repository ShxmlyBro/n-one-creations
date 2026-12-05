-- 003: messages sent through the contact form
CREATE TABLE IF NOT EXISTS enquiries (
    id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    ref             CHAR(10)      NOT NULL UNIQUE,
    name            VARCHAR(80)   NOT NULL,
    phone           VARCHAR(16)   NULL,
    email           VARCHAR(160)  NULL,
    topic           VARCHAR(40)   NOT NULL,
    preferred       ENUM('whatsapp','call','email') NOT NULL DEFAULT 'whatsapp',
    district        VARCHAR(40)   NULL,
    message         VARCHAR(2000) NOT NULL,
    status          ENUM('new','replied','closed') NOT NULL DEFAULT 'new',
    ip_hash         CHAR(64)      NULL,
    created_at      DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at      DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    KEY idx_status_created (status, created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
