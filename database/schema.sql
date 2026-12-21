-- =====================================================================
-- schema.sql - Warranty and Service Management System (WarrantyDesk)
-- Creates the database and the 5 tables from the ER diagram.
-- Run this FIRST, then seed.sql.
-- WARNING: running it again deletes all tables and their data.
-- =====================================================================
 
CREATE DATABASE IF NOT EXISTS warranty_db CHARACTER SET utf8mb4;
 
USE warranty_db;
 
-- Delete old tables first, so this file can be imported again to reset everything
-- (child tables first, because of the foreign keys)
DROP TABLE IF EXISTS service_logs;
DROP TABLE IF EXISTS claims;
DROP TABLE IF EXISTS warranties;
DROP TABLE IF EXISTS products;
DROP TABLE IF EXISTS users;
 
 
-- ---------------------------------------------------------------------
-- 1. users: every person who can log in (all 4 roles in one table)
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS users (
  user_id        INT AUTO_INCREMENT PRIMARY KEY,
  full_name      VARCHAR(100) NOT NULL,
  email          VARCHAR(150) NOT NULL UNIQUE,
  password_hash  VARCHAR(255) NOT NULL,
  role           ENUM('admin', 'officer', 'technician', 'customer') NOT NULL DEFAULT 'customer',
  phone          VARCHAR(20),
  address        VARCHAR(255),
  profile_photo  VARCHAR(255) DEFAULT NULL,
  account_status ENUM('active', 'deactivated') NOT NULL DEFAULT 'active',
  created_at     DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
);
 
 
-- ---------------------------------------------------------------------
-- 2. products: product catalogue and its default warranty policy
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS products (
  product_id              INT AUTO_INCREMENT PRIMARY KEY,
  name                    VARCHAR(150) NOT NULL,
  brand                   VARCHAR(100) NOT NULL,
  model                   VARCHAR(100) NOT NULL UNIQUE,
  category                VARCHAR(50)  NOT NULL,
  price                   DECIMAL(10, 2) NOT NULL CHECK (price > 0),
  default_warranty_months INT NOT NULL CHECK (default_warranty_months BETWEEN 1 AND 120)
);
 
 
-- ---------------------------------------------------------------------
-- 3. warranties: one customer + one product + its coverage period
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS warranties (
  warranty_id     INT AUTO_INCREMENT PRIMARY KEY,
  customer_id     INT NOT NULL,
  product_id      INT NOT NULL,
  created_by      INT NOT NULL,                       -- the officer who registered it
  serial_number   VARCHAR(50) NOT NULL UNIQUE,
  invoice_no      VARCHAR(50),
  purchase_date   DATE NOT NULL,
  warranty_months INT NOT NULL CHECK (warranty_months BETWEEN 1 AND 120),
  expiry_date     DATE NOT NULL,                      -- purchase_date + warranty_months
  FOREIGN KEY (customer_id) REFERENCES users (user_id),
  FOREIGN KEY (product_id)  REFERENCES products (product_id),
  FOREIGN KEY (created_by)  REFERENCES users (user_id)
);
 
 
-- ---------------------------------------------------------------------
-- 4. claims: a service request made on one warranty
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS claims (
  claim_id               INT AUTO_INCREMENT PRIMARY KEY,
  warranty_id            INT NOT NULL,
  customer_id            INT NOT NULL,
  assigned_technician_id INT DEFAULT NULL,           -- NULL = not assigned yet
  claim_date             DATE NOT NULL,
  problem_description    TEXT NOT NULL,
  status                 ENUM('Pending', 'In Service', 'Repaired', 'Replaced', 'Rejected', 'Delivered')
                         NOT NULL DEFAULT 'Pending',
  service_note           TEXT,                        -- e.g. the reason for a rejection
  resolved_date          DATE DEFAULT NULL,
  FOREIGN KEY (warranty_id)            REFERENCES warranties (warranty_id),
  FOREIGN KEY (customer_id)            REFERENCES users (user_id),
  FOREIGN KEY (assigned_technician_id) REFERENCES users (user_id)
);
 
 
-- ---------------------------------------------------------------------
-- 5. service_logs: history of the technician's work on a claim
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS service_logs (
  log_id        INT AUTO_INCREMENT PRIMARY KEY,
  claim_id      INT NOT NULL,
  technician_id INT NOT NULL,
  diagnosis     TEXT NOT NULL,
  repair_action TEXT,
  parts_used    VARCHAR(255),
  created_at    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (claim_id)      REFERENCES claims (claim_id),
  FOREIGN KEY (technician_id) REFERENCES users (user_id)
);