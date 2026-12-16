-- Shree Sai Enterprise -- database schema (MySQL, database name: demo)
-- Import in phpMyAdmin (Import tab) or:  mysql -u root -p < database.sql
--
-- NOTE on contact columns: the original live table had
--   phone INT(10), message VARCHAR(50), name VARCHAR(20), email VARCHAR(50)
-- which clamped every phone number to 2147483647 and truncated long
-- messages. The types below match what the frontend actually sends
-- (phone: "+91 98765 43210"; message: up to 5000 chars).
-- For an existing database, apply instead:
--   ALTER TABLE contact
--     MODIFY name VARCHAR(100) NOT NULL,
--     MODIFY email VARCHAR(150) NOT NULL,
--     MODIFY phone VARCHAR(20) NOT NULL,
--     MODIFY message TEXT NOT NULL;

CREATE DATABASE IF NOT EXISTS demo CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci;
USE demo;

CREATE TABLE IF NOT EXISTS admins (
  id INT(11) NOT NULL AUTO_INCREMENT,
  name VARCHAR(100) NOT NULL,
  email VARCHAR(150) NOT NULL UNIQUE,
  -- password_hash() output (bcrypt), NEVER plaintext. password_verify() in login.php.
  password VARCHAR(255) NOT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS products (
  id INT(11) NOT NULL AUTO_INCREMENT,
  name VARCHAR(150) NOT NULL,
  company VARCHAR(150) NOT NULL,
  composition TEXT NULL,
  packaging VARCHAR(150) NULL,
  mrp DECIMAL(10,2) NULL,
  storage VARCHAR(255) NULL,
  image VARCHAR(255) NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS companies (
  id INT(11) NOT NULL AUTO_INCREMENT,
  name VARCHAR(150) NOT NULL,
  description TEXT NULL,
  logo VARCHAR(255) NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS contact (
  id INT(11) NOT NULL AUTO_INCREMENT,
  name VARCHAR(100) NOT NULL,
  email VARCHAR(150) NOT NULL,
  phone VARCHAR(20) NOT NULL,
  message TEXT NOT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Default admin (generated for password: Admin@12345)
-- >>> CHANGE THIS PASSWORD after first login. <<<
-- To use a different password, generate a new hash with:
--   php -r "echo password_hash('YOUR_PASSWORD', PASSWORD_DEFAULT);"
-- then UPDATE admins SET password = '<hash>' WHERE email = 'admin@shreesai.com';
INSERT INTO admins (name, email, password) VALUES (
  'SHREE SAI ENTERPRISE',
  'admin@shreesai.com',
  '$2y$10$n/lC5SM6OaXpiv.NT8fYXePT6eGNVhAvW5o/TeOa7fcXadYMarq9m'
) ON DUPLICATE KEY UPDATE name = VALUES(name);

-- Demo admin (generated for password: Demo@12345), shown on the login
-- page for quick testing. >>> DELETE OR CHANGE THIS in production. <<<
INSERT INTO admins (name, email, password) VALUES (
  'Demo Admin',
  'demo@shreesai.com',
  '$2y$10$eK.auii2E8wkY8Hz0ed2AOO8CQVroA7DhAA.3TpUS.DPs85twJcgi'
) ON DUPLICATE KEY UPDATE name = VALUES(name), password = VALUES(password);
