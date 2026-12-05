-- 002: flag bookings made for a date less than `short_notice_days` away,
-- so the owner sees them first and the customer is asked to call.
ALTER TABLE bookings ADD COLUMN short_notice TINYINT(1) NOT NULL DEFAULT 0 AFTER status;
