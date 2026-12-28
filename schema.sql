CREATE DATABASE IF NOT EXISTS fitness_db
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE fitness_db;

CREATE TABLE IF NOT EXISTS members (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  emri VARCHAR(100) NOT NULL,
  telefoni VARCHAR(30) NOT NULL,
  email VARCHAR(100) DEFAULT NULL,
  plan VARCHAR(30) NOT NULL,
  start_date DATE DEFAULT NULL,
  expiration_date DATE DEFAULT NULL,
  PRIMARY KEY (id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS users (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  emri VARCHAR(100) NOT NULL,
  email VARCHAR(100) NOT NULL,
  password VARCHAR(255) NOT NULL,
  role ENUM('admin', 'user') NOT NULL DEFAULT 'user',
  member_id INT UNSIGNED DEFAULT NULL,
  selected_activity VARCHAR(30) DEFAULT NULL,
  payment_status ENUM('pending', 'awaiting_approval', 'paid', 'rejected') NOT NULL DEFAULT 'pending',
  paid_amount DECIMAL(10,2) DEFAULT NULL,
  paid_at DATETIME DEFAULT NULL,
  payment_reference VARCHAR(50) DEFAULT NULL,
  PRIMARY KEY (id),
  UNIQUE KEY unique_email (email),
  CONSTRAINT fk_user_member FOREIGN KEY (member_id)
    REFERENCES members(id) ON DELETE SET NULL
) ENGINE=InnoDB;

ALTER TABLE members
  ADD COLUMN IF NOT EXISTS start_date DATE DEFAULT NULL,
  ADD COLUMN IF NOT EXISTS expiration_date DATE DEFAULT NULL;

ALTER TABLE users
  ADD COLUMN IF NOT EXISTS selected_activity VARCHAR(30) DEFAULT NULL,
  ADD COLUMN IF NOT EXISTS payment_status ENUM('pending', 'awaiting_approval', 'paid', 'rejected') NOT NULL DEFAULT 'pending',
  ADD COLUMN IF NOT EXISTS paid_amount DECIMAL(10,2) DEFAULT NULL,
  ADD COLUMN IF NOT EXISTS paid_at DATETIME DEFAULT NULL,
  ADD COLUMN IF NOT EXISTS payment_reference VARCHAR(50) DEFAULT NULL;

ALTER TABLE users
  MODIFY COLUMN payment_status ENUM('pending', 'awaiting_approval', 'paid', 'rejected')
  NOT NULL DEFAULT 'pending';

INSERT INTO users (emri, email, password, role, member_id)
SELECT 'Administrator', 'admin@fitness.com',
  '$2y$10$cFD..JqtfOdErnsiSoGH2.6002fvAbmmf494u45ZwgNzQJuZnZzCy',
  'admin', NULL
WHERE NOT EXISTS (SELECT 1 FROM users WHERE email = 'admin@fitness.com');
