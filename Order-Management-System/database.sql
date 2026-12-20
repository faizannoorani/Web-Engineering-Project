-- =========================================================
-- Order Management System - Database Setup
-- Run once:   sudo mysql < database.sql
-- Creates the database, a dedicated MySQL user, the tables
-- and three starter accounts.
-- =========================================================

DROP DATABASE IF EXISTS oms_db;
CREATE DATABASE oms_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

-- Dedicated database user (the app never uses root)
DROP USER IF EXISTS 'oms_user'@'localhost';
CREATE USER 'oms_user'@'localhost' IDENTIFIED BY 'Oms@12345';
GRANT SELECT, INSERT, UPDATE, DELETE ON oms_db.* TO 'oms_user'@'localhost';
FLUSH PRIVILEGES;

USE oms_db;

-- ---------------------------------------------------------
-- Users: administrators and employees
-- ---------------------------------------------------------
CREATE TABLE users (
    id            INT AUTO_INCREMENT PRIMARY KEY,
    full_name     VARCHAR(100) NOT NULL,
    username      VARCHAR(50)  NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    role          ENUM('admin', 'employee') NOT NULL DEFAULT 'employee',
    created_at    TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- ---------------------------------------------------------
-- Orders submitted by employees
-- ---------------------------------------------------------
CREATE TABLE orders (
    id              INT AUTO_INCREMENT PRIMARY KEY,
    employee_id     INT NOT NULL,
    customer_name   VARCHAR(100) NOT NULL,
    contact         VARCHAR(15)  NOT NULL,
    whatsapp        VARCHAR(15),
    address         TEXT NOT NULL,
    amount          DECIMAL(10,2) NOT NULL,
    description     TEXT,
    payment_method  ENUM('cod', 'partial', 'full') NOT NULL,
    received        DECIMAL(10,2) NOT NULL DEFAULT 0,
    receipt_path    VARCHAR(255),
    status          ENUM('pending', 'approved', 'rejected') NOT NULL DEFAULT 'pending',
    dispatch_status ENUM('not_ready', 'ready', 'dispatched', 'returned') NOT NULL DEFAULT 'not_ready',
    tracking_number VARCHAR(50),
    created_at      TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    reviewed_at     TIMESTAMP NULL,
    FOREIGN KEY (employee_id) REFERENCES users(id)
);

-- ---------------------------------------------------------
-- Starter accounts (change these passwords after first login)
--   admin  / admin123   (Administrator)
--   hamza  / hamza123   (Employee)
--   fatima / fatima123  (Employee)
-- ---------------------------------------------------------
INSERT INTO users (full_name, username, password_hash, role) VALUES
('System Admin', 'admin',  '$2y$10$AZRaFgIZ3Mwa4TeijiiqmO/npvBfwUuLA2K7kCmYRkb4/CCxPXwfS', 'admin'),
('Hamza Raza',   'hamza',  '$2y$10$RD7SY6nGc2ogEIr1/Wy1iOh.eIJBEJk446A6hm0f4V44fR4fFgAbm', 'employee'),
('Fatima Zahra', 'fatima', '$2y$10$SkKMjbqyAsW1nr1RcZ9KJOp1KK8iStdxoT1RZdgTSSQ2I7on.wZxe', 'employee');
