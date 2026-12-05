-- 001: booking system
-- Engine InnoDB is required (transactions + row locks prevent double booking).

CREATE TABLE IF NOT EXISTS services (
    id               INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    slug             VARCHAR(60)  NOT NULL UNIQUE,
    name             VARCHAR(120) NOT NULL,
    duration_minutes SMALLINT UNSIGNED NOT NULL DEFAULT 300,
    is_bookable      TINYINT(1) NOT NULL DEFAULT 1,
    sort_order       SMALLINT NOT NULL DEFAULT 0,
    created_at       DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT IGNORE INTO services (slug, name, duration_minutes, sort_order)
VALUES ('wall-printing', 'Wall printing', 300, 1);

-- One row per calendar day that has ever been booked. Used only as a lock:
-- a booking transaction locks the day row (SELECT ... FOR UPDATE) before
-- counting existing bookings, so two customers can never take the same day.
CREATE TABLE IF NOT EXISTS booking_days (
    day DATE PRIMARY KEY
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS bookings (
    id                 INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    ref                CHAR(10)     NOT NULL UNIQUE,
    service_id         INT UNSIGNED NOT NULL,
    booking_date       DATE         NOT NULL,
    start_time         TIME         NOT NULL,
    status             ENUM('pending','confirmed','declined','cancelled','completed') NOT NULL DEFAULT 'pending',
    customer_name      VARCHAR(80)  NOT NULL,
    customer_phone     VARCHAR(16)  NOT NULL,
    customer_email     VARCHAR(160) NULL,
    district           VARCHAR(40)  NOT NULL,
    address            VARCHAR(300) NOT NULL,
    area_sqft          DECIMAL(8,2) NULL,
    estimate_lkr       INT UNSIGNED NULL,
    notes              VARCHAR(1000) NULL,
    owner_message      VARCHAR(500) NULL,
    manage_salt        CHAR(32)     NOT NULL,   -- per-booking secret, part of the signed manage link
    ip_hash            CHAR(64)     NULL,
    created_at         DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at         DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    decided_at         DATETIME     NULL,
    KEY idx_date_status (booking_date, status),
    CONSTRAINT fk_booking_service FOREIGN KEY (service_id) REFERENCES services(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Audit trail of every status change (who did what, when).
CREATE TABLE IF NOT EXISTS booking_events (
    id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    booking_id  INT UNSIGNED NOT NULL,
    event       VARCHAR(30)  NOT NULL,
    actor       ENUM('customer','owner','system') NOT NULL,
    detail      VARCHAR(500) NULL,
    created_at  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    KEY idx_booking (booking_id),
    CONSTRAINT fk_event_booking FOREIGN KEY (booking_id) REFERENCES bookings(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Holidays, leave and any other day you can't take work.
CREATE TABLE IF NOT EXISTS blocked_dates (
    day        DATE PRIMARY KEY,
    reason     VARCHAR(120) NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Simple fixed-window rate limiting (per hashed IP and action).
CREATE TABLE IF NOT EXISTS rate_limits (
    k         CHAR(64) PRIMARY KEY,
    hits      INT UNSIGNED NOT NULL,
    reset_at  DATETIME NOT NULL
) ENGINE=InnoDB;
