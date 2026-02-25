-- Micro Finance Management System - Database Script
-- Run this in phpMyAdmin to create the database and tables

CREATE DATABASE IF NOT EXISTS microfinance_db;
USE microfinance_db;

-- Table: clients
CREATE TABLE IF NOT EXISTS clients (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(255) NOT NULL,
    address TEXT,
    address_country VARCHAR(100) DEFAULT NULL,
    address_region VARCHAR(100) DEFAULT NULL,
    address_province VARCHAR(100) DEFAULT NULL,
    address_city VARCHAR(150) DEFAULT NULL,
    address_barangay VARCHAR(150) DEFAULT NULL,
    address_street VARCHAR(255) DEFAULT NULL,
    address_note TEXT DEFAULT NULL,
    contact VARCHAR(50),
    id_image VARCHAR(255) DEFAULT NULL COMMENT 'Path to uploaded ID photo',
    employment_status VARCHAR(100) DEFAULT NULL,
    monthly_income DECIMAL(15, 2) DEFAULT NULL,
    emergency_contact_name VARCHAR(255) DEFAULT NULL,
    emergency_contact_phone VARCHAR(50) DEFAULT NULL,
    emergency_contact_relation VARCHAR(100) DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    archived TINYINT(1) NOT NULL DEFAULT 0
);

-- ALTER TABLE clients ADD COLUMN employment_status VARCHAR(100) DEFAULT NULL AFTER id_image;
-- ALTER TABLE clients ADD COLUMN monthly_income DECIMAL(15, 2) DEFAULT NULL AFTER employment_status;
-- ALTER TABLE clients ADD COLUMN emergency_contact_name VARCHAR(255) DEFAULT NULL AFTER monthly_income;
-- ALTER TABLE clients ADD COLUMN emergency_contact_phone VARCHAR(50) DEFAULT NULL AFTER emergency_contact_name;
-- ALTER TABLE clients ADD COLUMN emergency_contact_relation VARCHAR(100) DEFAULT NULL AFTER emergency_contact_phone;
-- Structured address (run if you already have clients table):
-- ALTER TABLE clients ADD COLUMN address_country VARCHAR(100) DEFAULT NULL AFTER address;
-- ALTER TABLE clients ADD COLUMN address_region VARCHAR(100) DEFAULT NULL AFTER address_country;
-- ALTER TABLE clients ADD COLUMN address_province VARCHAR(100) DEFAULT NULL AFTER address_region;
-- ALTER TABLE clients ADD COLUMN address_city VARCHAR(150) DEFAULT NULL AFTER address_province;
-- ALTER TABLE clients ADD COLUMN address_barangay VARCHAR(150) DEFAULT NULL AFTER address_city;
-- ALTER TABLE clients ADD COLUMN address_street VARCHAR(255) DEFAULT NULL AFTER address_barangay;
-- ALTER TABLE clients ADD COLUMN address_note TEXT DEFAULT NULL AFTER address_street;

-- Table: client_id_images (multiple ID photos per client)
CREATE TABLE IF NOT EXISTS client_id_images (
    id INT AUTO_INCREMENT PRIMARY KEY,
    client_id INT NOT NULL,
    image_path VARCHAR(255) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (client_id) REFERENCES clients(id) ON DELETE CASCADE
);
CREATE INDEX idx_client_id_images_client_id ON client_id_images(client_id);

-- Table: loans
CREATE TABLE IF NOT EXISTS loans (
    id INT AUTO_INCREMENT PRIMARY KEY,
    client_id INT NOT NULL,
    principal DECIMAL(15, 2) NOT NULL,
    interest_rate DECIMAL(5, 2) NOT NULL,
    term INT NOT NULL COMMENT 'Term in months',
    balance DECIMAL(15, 2) NOT NULL,
    status ENUM('active', 'paid', 'defaulted') DEFAULT 'active',
    due_date DATE DEFAULT NULL COMMENT 'Expected maturity (for automated debt monitoring)',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (client_id) REFERENCES clients(id) ON DELETE CASCADE
);

-- Table: payments
CREATE TABLE IF NOT EXISTS payments (
    id INT AUTO_INCREMENT PRIMARY KEY,
    loan_id INT NOT NULL,
    amount_paid DECIMAL(15, 2) NOT NULL,
    payment_date DATE NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (loan_id) REFERENCES loans(id) ON DELETE CASCADE
);

-- Table: users (for login)
CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    totp_secret VARCHAR(64) DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS activity_logs (
    id INT AUTO_INCREMENT PRIMARY KEY,
    action_type VARCHAR(50) NOT NULL,
    message VARCHAR(500) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE INDEX idx_loans_client_id ON loans(client_id);
CREATE INDEX idx_loans_status ON loans(status);
CREATE INDEX idx_payments_loan_id ON payments(loan_id);
