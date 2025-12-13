-- SECURE-RELAY Database Schema

CREATE DATABASE IF NOT EXISTS secure_relay;
USE secure_relay;

-- Users Table
CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    full_name VARCHAR(100) NOT NULL,
    email VARCHAR(150) UNIQUE NOT NULL,
    phone_number VARCHAR(20) UNIQUE NOT NULL,
    password_hash VARCHAR(255) NOT NULL,
    risk_score INT DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- Device & SIM Information
-- Tracks the "Known Good" state of user devices
CREATE TABLE IF NOT EXISTS devices (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    device_fingerprint VARCHAR(255) NOT NULL, -- Unique hardware ID or generated fingerprint
    iccid VARCHAR(30) NOT NULL,               -- SIM Card Serial Number
    sim_slot INT DEFAULT 1,
    os_version VARCHAR(50),
    is_trusted BOOLEAN DEFAULT TRUE,
    last_seen TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

-- Risk Events Log
-- Stores all security signals (sim swap, travel, failures)
CREATE TABLE IF NOT EXISTS risk_events (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    event_type ENUM('ICCID_CHANGE', 'DEVICE_RESET', 'OTP_FAILURE', 'NEW_CARRIER', 'SIM_SLOT_CHANGE', 'BEHAVIOR_MISMATCH', 'LOCATION_ANOMALY') NOT NULL,
    risk_points INT NOT NULL,
    description TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

-- Transactions / Payment Requests
CREATE TABLE IF NOT EXISTS transactions (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    merchant_name VARCHAR(100) NOT NULL,
    amount DECIMAL(10, 2) NOT NULL,
    currency VARCHAR(10) DEFAULT 'USD',
    risk_level_at_creation ENUM('LOW', 'MEDIUM', 'HIGH') NOT NULL,
    status ENUM('PENDING', 'APPROVED', 'REJECTED', 'BLOCKED') DEFAULT 'PENDING',
    approval_method ENUM('NONE', 'BIOMETRIC', 'PIN') DEFAULT 'NONE',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    expires_at TIMESTAMP NULL, -- For the 30s window
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

-- Biometric Verification Logs
CREATE TABLE IF NOT EXISTS biometric_logs (
    id INT AUTO_INCREMENT PRIMARY KEY,
    transaction_id INT,
    user_id INT NOT NULL,
    verification_type ENUM('FINGERPRINT', 'FACEID') NOT NULL,
    success BOOLEAN NOT NULL,
    ip_address VARCHAR(45),
    verified_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (transaction_id) REFERENCES transactions(id) ON DELETE SET NULL,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

-- Alert/Notification Queue (Simulating Push/SMS)
CREATE TABLE IF NOT EXISTS notifications (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    type ENUM('PUSH', 'SMS') NOT NULL,
    message TEXT NOT NULL,
    is_read BOOLEAN DEFAULT FALSE,
    sent_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

-- Admin Audit Log
CREATE TABLE IF NOT EXISTS admin_logs (
    id INT AUTO_INCREMENT PRIMARY KEY,
    action VARCHAR(255) NOT NULL,
    target_user_id INT,
    admin_details VARCHAR(255) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);
