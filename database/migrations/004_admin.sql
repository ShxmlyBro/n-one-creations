-- 004: admin panel (admins, editable settings, transport cost per booking)

CREATE TABLE IF NOT EXISTS admins (
    id             INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name           VARCHAR(80)  NOT NULL,
    email          VARCHAR(160) NOT NULL UNIQUE,
    password_hash  VARCHAR(255) NOT NULL,
    is_active      TINYINT(1)   NOT NULL DEFAULT 1,
    must_change_password TINYINT(1) NOT NULL DEFAULT 0,
    last_login_at  DATETIME     NULL,
    created_at     DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at     DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Values edited in Admin > Settings. They override the defaults in config/site.php.
CREATE TABLE IF NOT EXISTS settings (
    k           VARCHAR(80)  PRIMARY KEY,
    v           TEXT         NOT NULL,          -- JSON-encoded value
    updated_by  INT UNSIGNED NULL,
    updated_at  DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Transport is agreed privately with the customer, entered by an admin,
-- and shown to the customer only once the booking is confirmed.
ALTER TABLE bookings
    ADD COLUMN transport_lkr INT UNSIGNED NULL AFTER estimate_lkr,
    ADD COLUMN admin_notes   VARCHAR(2000) NULL AFTER owner_message,
    ADD COLUMN source        ENUM('website','admin') NOT NULL DEFAULT 'website' AFTER status;

ALTER TABLE booking_events
    MODIFY actor ENUM('customer','owner','system','admin') NOT NULL,
    ADD COLUMN admin_id INT UNSIGNED NULL AFTER actor;

ALTER TABLE enquiries
    ADD COLUMN admin_notes VARCHAR(2000) NULL AFTER status;
