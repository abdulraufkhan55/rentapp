-- Rental Management System Database Schema
CREATE DATABASE IF NOT EXISTS rent_db;
USE rent_db;

-- 1. Users Table
CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(100) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    role ENUM('Admin', 'Staff') DEFAULT 'Admin',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 2. Houses Table
CREATE TABLE IF NOT EXISTS houses (
    id INT AUTO_INCREMENT PRIMARY KEY,
    house_name VARCHAR(100) NOT NULL,
    house_number VARCHAR(50) NOT NULL,
    address TEXT NOT NULL,
    floor VARCHAR(50) NOT NULL,
    rooms INT NOT NULL,
    base_rent DECIMAL(10,2) NOT NULL,
    security_deposit DECIMAL(10,2) NOT NULL,
    status ENUM('Vacant', 'Occupied') DEFAULT 'Vacant',
    notes TEXT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_house_status (status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 3. Tenants Table
CREATE TABLE IF NOT EXISTS tenants (
    id INT AUTO_INCREMENT PRIMARY KEY,
    house_id INT NOT NULL,
    tenant_name VARCHAR(100) NOT NULL,
    father_name VARCHAR(100) NOT NULL,
    cnic VARCHAR(20) NOT NULL,
    mobile VARCHAR(20) NOT NULL,
    alternate_mobile VARCHAR(20) NULL,
    address TEXT NOT NULL,
    joining_date DATE NOT NULL,
    monthly_rent DECIMAL(10,2) NOT NULL,
    security_deposit DECIMAL(10,2) NOT NULL,
    rent_due_day INT NOT NULL DEFAULT 5,
    rent_increase_after_months INT NOT NULL DEFAULT 12,
    rent_increase_amount DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    water_bill_type ENUM('Fixed', 'Meter Reading') NOT NULL DEFAULT 'Fixed',
    default_water_bill DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    notes TEXT NULL,
    status ENUM('Active', 'Inactive') DEFAULT 'Active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (house_id) REFERENCES houses(id) ON DELETE RESTRICT,
    INDEX idx_tenant_status (status),
    INDEX idx_tenant_cnic (cnic),
    INDEX idx_tenant_mobile (mobile)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 4. Rent Register Table (one record per tenant per month)
CREATE TABLE IF NOT EXISTS rent_register (
    id INT AUTO_INCREMENT PRIMARY KEY,
    tenant_id INT NOT NULL,
    house_id INT NOT NULL,
    rent_month INT NOT NULL, -- 1 to 12
    rent_year INT NOT NULL,
    rent_amount DECIMAL(10,2) NOT NULL,
    water_bill DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    previous_balance DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    total_due DECIMAL(10,2) NOT NULL,
    received_amount DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    balance DECIMAL(10,2) NOT NULL,
    status ENUM('Paid', 'Partial', 'Unpaid') DEFAULT 'Unpaid',
    payment_date DATE NULL,
    payment_method VARCHAR(50) NULL,
    remarks TEXT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (tenant_id) REFERENCES tenants(id) ON DELETE CASCADE,
    FOREIGN KEY (house_id) REFERENCES houses(id) ON DELETE RESTRICT,
    UNIQUE KEY uq_tenant_month_year (tenant_id, rent_month, rent_year),
    INDEX idx_rent_month_year (rent_year, rent_month),
    INDEX idx_rent_status (status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 5. Payments Table (individual payment transactions)
CREATE TABLE IF NOT EXISTS payments (
    id INT AUTO_INCREMENT PRIMARY KEY,
    rent_register_id INT NOT NULL,
    tenant_id INT NOT NULL,
    house_id INT NOT NULL,
    payment_date DATE NOT NULL,
    received_amount DECIMAL(10,2) NOT NULL,
    payment_method VARCHAR(50) NOT NULL,
    remarks TEXT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (rent_register_id) REFERENCES rent_register(id) ON DELETE CASCADE,
    FOREIGN KEY (tenant_id) REFERENCES tenants(id) ON DELETE CASCADE,
    FOREIGN KEY (house_id) REFERENCES houses(id) ON DELETE RESTRICT,
    INDEX idx_payment_date (payment_date)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 6. Rent Increase Log
CREATE TABLE IF NOT EXISTS rent_increase_log (
    id INT AUTO_INCREMENT PRIMARY KEY,
    tenant_id INT NOT NULL,
    old_rent DECIMAL(10,2) NOT NULL,
    new_rent DECIMAL(10,2) NOT NULL,
    effective_month VARCHAR(7) NOT NULL, -- Format: 'YYYY-MM'
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (tenant_id) REFERENCES tenants(id) ON DELETE CASCADE,
    UNIQUE KEY uq_tenant_eff_month (tenant_id, effective_month)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Seed default Admin User (Email: admin@rent.com, Password: admin123)
INSERT INTO users (name, email, password, role)
VALUES ('Admin User', 'admin@rent.com', '$2y$10$q0/bygxQNrkgCJ1KmxTUneyDrO/J1IEcm6kjmE5Dyx16DXhLg/mkm', 'Admin')
ON DUPLICATE KEY UPDATE id=id;
