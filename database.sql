-- AnunsyoTanaw: Ad Space Rental
-- Import into the configured project database.
-- This script drops and recreates only this project's four tables and sample rows.
-- Sample login password for all three users: demo123
-- These are demonstration accounts only; replace them for any public deployment.

SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS payments;
DROP TABLE IF EXISTS bookings;
DROP TABLE IF EXISTS ad_spaces;
DROP TABLE IF EXISTS users;
SET FOREIGN_KEY_CHECKS = 1;

-- Create this database table.
CREATE TABLE users (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  full_name VARCHAR(150) NOT NULL,
  email VARCHAR(255) NOT NULL,
  password_hash VARCHAR(255) NOT NULL,
  role ENUM('sales_staff', 'advertiser') NOT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_users_email (email)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Create this database table.
CREATE TABLE ad_spaces (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  location VARCHAR(200) NOT NULL,
  size VARCHAR(100) NOT NULL,
  monthly_rate DECIMAL(10, 2) NOT NULL,
  status ENUM('available', 'occupied', 'maintenance') NOT NULL DEFAULT 'available',
  PRIMARY KEY (id),
  -- Add a database constraint.
  CONSTRAINT chk_ad_spaces_monthly_rate CHECK (monthly_rate >= 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Create this database table.
CREATE TABLE bookings (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  advertiser_id INT UNSIGNED NOT NULL,
  ad_space_id INT UNSIGNED NOT NULL,
  start_date DATE NOT NULL,
  end_date DATE NOT NULL,
  fee DECIMAL(10, 2) NOT NULL,
  status ENUM('requested', 'confirmed', 'cancelled') NOT NULL DEFAULT 'requested',
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_bookings_space_dates (ad_space_id, start_date, end_date),
  KEY idx_bookings_advertiser (advertiser_id),
  -- Add a database constraint.
  CONSTRAINT fk_bookings_advertiser
    -- Add a database constraint.
    FOREIGN KEY (advertiser_id) REFERENCES users (id)
    ON UPDATE CASCADE ON DELETE RESTRICT,
  -- Add a database constraint.
  CONSTRAINT fk_bookings_ad_space
    -- Add a database constraint.
    FOREIGN KEY (ad_space_id) REFERENCES ad_spaces (id)
    ON UPDATE CASCADE ON DELETE RESTRICT,
  -- Add a database constraint.
  CONSTRAINT chk_bookings_fee CHECK (fee >= 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Create this database table.
CREATE TABLE payments (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  booking_id INT UNSIGNED NOT NULL,
  amount DECIMAL(10, 2) NOT NULL,
  paid_at DATETIME NOT NULL,
  payment_method ENUM('cash', 'bank_transfer', 'gcash', 'other') NOT NULL,
  PRIMARY KEY (id),
  KEY idx_payments_booking (booking_id),
  -- Add a database constraint.
  CONSTRAINT fk_payments_booking
    -- Add a database constraint.
    FOREIGN KEY (booking_id) REFERENCES bookings (id)
    ON UPDATE CASCADE ON DELETE RESTRICT,
  -- Add a database constraint.
  CONSTRAINT chk_payments_amount CHECK (amount >= 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Insert project seed or test data.
INSERT INTO users (id, full_name, email, password_hash, role) VALUES
  (1, 'Sample Sales Staff', 'staff@example.test', '$2y$10$mSu5OXZ6z8PJivyHkExSAOa5FpP0lxd4BKT0IPW.7ecWGFRUT2Bka', 'sales_staff'),
  (2, 'Sample Advertiser One', 'advertiser1@example.test', '$2y$10$mSu5OXZ6z8PJivyHkExSAOa5FpP0lxd4BKT0IPW.7ecWGFRUT2Bka', 'advertiser'),
  (3, 'Sample Advertiser Two', 'advertiser2@example.test', '$2y$10$mSu5OXZ6z8PJivyHkExSAOa5FpP0lxd4BKT0IPW.7ecWGFRUT2Bka', 'advertiser');

-- Insert project seed or test data.
INSERT INTO ad_spaces (id, location, size, monthly_rate, status) VALUES
  (1, 'Rizal Avenue Waiting Shed', '2m x 1m', 1500.00, 'available'),
  (2, 'Public Market North Wall', '4m x 2m', 3500.00, 'available'),
  (3, 'Town Plaza Waiting Shed', '2m x 1m', 1800.00, 'maintenance');

-- PASS sample: this non-overlapping January booking is valid for ad space 1.
-- Insert project seed or test data.
INSERT INTO bookings (id, advertiser_id, ad_space_id, start_date, end_date, fee, status) VALUES
  (1, 2, 1, '2027-01-01', '2027-01-31', 1500.00, 'confirmed'),
  (2, 3, 2, '2027-01-01', '2027-01-31', 3500.00, 'requested');

-- Insert project seed or test data.
INSERT INTO payments (id, booking_id, amount, paid_at, payment_method) VALUES
  (1, 1, 1500.00, '2027-01-01 09:00:00', 'gcash');

-- Test these through the PHP booking endpoint; do not insert them directly.
-- PASS: advertiser 3 requests ad space 1 from 2027-02-01 through 2027-02-28.
--       No active booking overlaps, so the request should be accepted.
-- FAIL test input (submit this booking through PHP; it must be rejected):
-- INSERT INTO bookings (advertiser_id, ad_space_id, start_date, end_date, fee, status)
-- VALUES (3, 1, '2027-01-15', '2027-02-14', 3000.00, 'requested');
-- It overlaps confirmed booking 1. Do not execute this INSERT directly because
-- it bypasses PHP and would store a booking that the business rule forbids.
-- The overlap rule is enforced by PHP; importing an invalid booking here would
-- seed bad data rather than test that the request is correctly rejected.


