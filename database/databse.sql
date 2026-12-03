-- ===================================================================
-- COMPLETE DATABASE SCHEMA
-- Counterfeit Soap Verification System
-- Version: 1.0
-- Created: February 2026
-- ===================================================================

-- ===================================================================
-- DATABASE CREATION
-- ===================================================================

DROP DATABASE IF EXISTS soap_verification_system;
CREATE DATABASE soap_verification_system
CHARACTER SET utf8mb4
COLLATE utf8mb4_unicode_ci;

USE soap_verification_system;

-- ===================================================================
-- TABLE: roles
-- Stores user roles (admin, verifier, retailer, consumer)
-- ===================================================================

DROP TABLE IF EXISTS roles;
CREATE TABLE roles (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(50) NOT NULL UNIQUE COMMENT 'Role name: admin, retailer, consumer',
    display_name VARCHAR(100) NOT NULL COMMENT 'Display name: Administrator, Retailer, Consumer',
    description TEXT NULL COMMENT 'Role description',
    level INT DEFAULT 0 COMMENT 'Role level: 3=admin, 2=retailer, 1=consumer',
    created_at TIMESTAMP NULL DEFAULT NULL,
    updated_at TIMESTAMP NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Insert default roles
INSERT INTO roles (name, display_name, description, level) VALUES
('admin', 'Administrator', 'System administrator with full access', 3),
('retailer', 'Retailer', 'Retailer who can verify and report products', 2),
('consumer', 'Consumer', 'Regular consumer with basic verification access', 1),
('verifier', 'Product Registration Administrator', 'Reviews retailer submissions and manages manufacturer codes', 2);

-- ===================================================================
-- TABLE: users
-- Stores all system users
-- ===================================================================

DROP TABLE IF EXISTS users;
CREATE TABLE users (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) NOT NULL UNIQUE,
    email VARCHAR(100) NOT NULL UNIQUE,
    email_verified_at TIMESTAMP NULL DEFAULT NULL,
    password VARCHAR(255) NOT NULL,
    role_id BIGINT UNSIGNED NOT NULL DEFAULT 3,
    first_name VARCHAR(50) NULL DEFAULT NULL,
    last_name VARCHAR(50) NULL DEFAULT NULL,
    phone VARCHAR(20) NULL DEFAULT NULL,
    address TEXT NULL,
    city VARCHAR(50) NULL DEFAULT NULL,
    county VARCHAR(50) NULL DEFAULT NULL,
    country VARCHAR(50) DEFAULT 'Kenya',
    postal_code VARCHAR(20) NULL DEFAULT NULL,
    profile_image VARCHAR(255) NULL DEFAULT NULL,
    verification_token VARCHAR(100) NULL DEFAULT NULL,
    is_active BOOLEAN DEFAULT TRUE,
    is_verified BOOLEAN DEFAULT FALSE,
    last_login_at TIMESTAMP NULL DEFAULT NULL,
    last_login_ip VARCHAR(45) NULL DEFAULT NULL,
    remember_token VARCHAR(100) NULL DEFAULT NULL,
    created_at TIMESTAMP NULL DEFAULT NULL,
    updated_at TIMESTAMP NULL DEFAULT NULL,
    
    INDEX idx_email (email),
    INDEX idx_username (username),
    INDEX idx_role_id (role_id),
    INDEX idx_phone (phone),
    INDEX idx_is_active (is_active),
    INDEX idx_created_at (created_at),
    
    FOREIGN KEY (role_id) REFERENCES roles(id) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ===================================================================
-- TABLE: password_reset_tokens
-- Stores password reset tokens
-- ===================================================================

DROP TABLE IF EXISTS password_reset_tokens;
CREATE TABLE password_reset_tokens (
    email VARCHAR(100) NOT NULL PRIMARY KEY,
    token VARCHAR(255) NOT NULL,
    created_at TIMESTAMP NULL DEFAULT NULL,
    
    INDEX idx_token (token)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ===================================================================
-- TABLE: sessions
-- User session management
-- ===================================================================

DROP TABLE IF EXISTS sessions;
CREATE TABLE sessions (
    id VARCHAR(255) NOT NULL PRIMARY KEY,
    user_id BIGINT UNSIGNED NULL DEFAULT NULL,
    ip_address VARCHAR(45) NULL DEFAULT NULL,
    user_agent TEXT NULL,
    payload LONGTEXT NOT NULL,
    last_activity INT NOT NULL,
    
    INDEX idx_user_id (user_id),
    INDEX idx_last_activity (last_activity),
    
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ===================================================================
-- TABLE: brands
-- Stores soap brands/manufacturers
-- ===================================================================

DROP TABLE IF EXISTS brands;
CREATE TABLE brands (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL UNIQUE,
    slug VARCHAR(120) NOT NULL UNIQUE,
    description TEXT NULL,
    logo VARCHAR(255) NULL,
    website VARCHAR(255) NULL,
    email VARCHAR(100) NULL,
    phone VARCHAR(20) NULL,
    address TEXT NULL,
    city VARCHAR(50) NULL,
    country VARCHAR(50) DEFAULT 'Kenya',
    registration_number VARCHAR(100) NULL COMMENT 'Business registration number',
    tax_id VARCHAR(100) NULL COMMENT 'Tax identification number',
    is_active BOOLEAN DEFAULT TRUE,
    created_by BIGINT UNSIGNED NULL,
    created_at TIMESTAMP NULL DEFAULT NULL,
    updated_at TIMESTAMP NULL DEFAULT NULL,
    
    INDEX idx_name (name),
    INDEX idx_slug (slug),
    INDEX idx_is_active (is_active),
    INDEX idx_created_by (created_by),
    
    FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ===================================================================
-- TABLE: categories
-- Product categories
-- ===================================================================

DROP TABLE IF EXISTS categories;
CREATE TABLE categories (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL UNIQUE,
    slug VARCHAR(120) NOT NULL UNIQUE,
    description TEXT NULL,
    parent_id BIGINT UNSIGNED NULL COMMENT 'For hierarchical categories',
    icon VARCHAR(255) NULL,
    is_active BOOLEAN DEFAULT TRUE,
    created_at TIMESTAMP NULL DEFAULT NULL,
    updated_at TIMESTAMP NULL DEFAULT NULL,
    
    INDEX idx_parent_id (parent_id),
    INDEX idx_slug (slug),
    INDEX idx_is_active (is_active),
    
    FOREIGN KEY (parent_id) REFERENCES categories(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Insert default categories
INSERT INTO categories (name, slug, description, is_active) VALUES
('Soap', 'soap', 'All types of soap products including bar soap, liquid soap, etc.', 1),
('Bar Soap', 'bar-soap', 'Solid bar soap products', 1),
('Liquid Soap', 'liquid-soap', 'Liquid hand soap and body wash', 1);

-- Update parent categories
UPDATE categories SET parent_id = 1 WHERE id IN (2, 3);

-- ===================================================================
-- TABLE: products
-- Stores all genuine soap products
-- ===================================================================

DROP TABLE IF EXISTS products;
CREATE TABLE products (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    product_code VARCHAR(50) NOT NULL UNIQUE COMMENT 'Unique verification code',
    barcode VARCHAR(50) NOT NULL UNIQUE COMMENT 'Product barcode (EAN-13)',
    qr_code VARCHAR(255) NULL COMMENT 'QR code image path',
    name VARCHAR(200) NOT NULL,
    slug VARCHAR(220) NOT NULL UNIQUE,
    brand_id BIGINT UNSIGNED NOT NULL,
    category_id BIGINT UNSIGNED NULL,
    subcategory_id BIGINT UNSIGNED NULL,
    batch_number VARCHAR(50) NULL,
    manufacture_date DATE NULL,
    expiry_date DATE NULL,
    description TEXT NULL,
    ingredients TEXT NULL,
    weight DECIMAL(10, 2) NULL COMMENT 'Weight in grams',
    dimensions VARCHAR(100) NULL COMMENT 'Dimensions in cm (LxWxH)',
    color VARCHAR(50) NULL,
    scent VARCHAR(100) NULL,
    image VARCHAR(255) NULL COMMENT 'Main product image',
    images JSON NULL COMMENT 'Additional product images',
    price DECIMAL(10, 2) NULL,
    currency VARCHAR(3) DEFAULT 'KES',
    is_active BOOLEAN DEFAULT TRUE,
    is_featured BOOLEAN DEFAULT FALSE,
    retailer_id BIGINT UNSIGNED NULL,
    verification_count INT UNSIGNED DEFAULT 0,
    views_count INT UNSIGNED DEFAULT 0,
    created_by BIGINT UNSIGNED NULL,
    created_at TIMESTAMP NULL DEFAULT NULL,
    updated_at TIMESTAMP NULL DEFAULT NULL,
    deleted_at TIMESTAMP NULL DEFAULT NULL COMMENT 'Soft delete',
    
    INDEX idx_product_code (product_code),
    INDEX idx_barcode (barcode),
    INDEX idx_brand_id (brand_id),
    INDEX idx_category_id (category_id),
    INDEX idx_subcategory_id (subcategory_id),
    INDEX idx_is_active (is_active),
    INDEX idx_batch_number (batch_number),
    INDEX idx_manufacture_date (manufacture_date),
    INDEX idx_expiry_date (expiry_date),
    INDEX idx_created_at (created_at),
    INDEX idx_verification_count (verification_count),
    
    FULLTEXT INDEX ft_name (name),
    FULLTEXT INDEX ft_description (description),
    
    FOREIGN KEY (brand_id) REFERENCES brands(id) ON DELETE RESTRICT ON UPDATE CASCADE,
    FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE SET NULL,
    FOREIGN KEY (subcategory_id) REFERENCES categories(id) ON DELETE SET NULL,
    FOREIGN KEY (retailer_id) REFERENCES users(id) ON DELETE SET NULL,
    FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ===================================================================
-- TABLE: manufacturer_codes
-- Unused serials are claimed only when a verifier approves a submission.
-- ===================================================================

CREATE TABLE manufacturer_codes (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    serial_code VARCHAR(50) NOT NULL UNIQUE,
    brand_id BIGINT UNSIGNED NOT NULL,
    status ENUM('unused', 'claimed', 'revoked') NOT NULL DEFAULT 'unused',
    created_by BIGINT UNSIGNED NOT NULL,
    source_reference VARCHAR(255) NOT NULL,
    claimed_product_id BIGINT UNSIGNED NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_manufacturer_codes_brand_status (brand_id, status),
    FOREIGN KEY (brand_id) REFERENCES brands(id) ON DELETE RESTRICT,
    FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE RESTRICT,
    FOREIGN KEY (claimed_product_id) REFERENCES products(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ===================================================================
-- TABLE: product_submissions
-- Retailer product submissions awaiting verifier review.
-- ===================================================================

CREATE TABLE product_submissions (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    retailer_id BIGINT UNSIGNED NOT NULL,
    brand_id BIGINT UNSIGNED NOT NULL,
    name VARCHAR(200) NOT NULL,
    serial_code VARCHAR(50) NOT NULL,
    barcode VARCHAR(50) NOT NULL,
    batch_number VARCHAR(50) NULL,
    price DECIMAL(10, 2) NULL,
    description TEXT NULL,
    status ENUM('pending', 'requested_info', 'approved', 'rejected') NOT NULL DEFAULT 'pending',
    reviewer_id BIGINT UNSIGNED NULL,
    matched_code_id BIGINT UNSIGNED NULL,
    reviewer_notes TEXT NULL,
    retailer_response TEXT NULL,
    reviewed_at TIMESTAMP NULL DEFAULT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_submissions_status_created (status, created_at),
    INDEX idx_submissions_retailer (retailer_id, created_at),
    FOREIGN KEY (retailer_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (brand_id) REFERENCES brands(id) ON DELETE RESTRICT,
    FOREIGN KEY (reviewer_id) REFERENCES users(id) ON DELETE SET NULL,
    FOREIGN KEY (matched_code_id) REFERENCES manufacturer_codes(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ===================================================================
-- TABLE: product_batches
-- Tracks product manufacturing batches
-- ===================================================================

DROP TABLE IF EXISTS product_batches;
CREATE TABLE product_batches (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    product_id BIGINT UNSIGNED NOT NULL,
    batch_number VARCHAR(50) NOT NULL,
    manufacture_date DATE NOT NULL,
    expiry_date DATE NOT NULL,
    quantity_produced INT UNSIGNED NULL,
    quantity_remaining INT UNSIGNED NULL,
    quality_check_status ENUM('pending', 'passed', 'failed', 'recalled') DEFAULT 'pending',
    quality_check_date DATE NULL,
    quality_check_by BIGINT UNSIGNED NULL,
    quality_check_notes TEXT NULL,
    batch_notes TEXT NULL,
    created_by BIGINT UNSIGNED NULL,
    created_at TIMESTAMP NULL DEFAULT NULL,
    updated_at TIMESTAMP NULL DEFAULT NULL,
    
    UNIQUE KEY unique_batch (product_id, batch_number),
    INDEX idx_product_id (product_id),
    INDEX idx_batch_number (batch_number),
    INDEX idx_expiry_date (expiry_date),
    INDEX idx_quality_status (quality_check_status),
    
    FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE,
    FOREIGN KEY (quality_check_by) REFERENCES users(id) ON DELETE SET NULL,
    FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ===================================================================
-- TABLE: verifications
-- Stores all product verification attempts
-- ===================================================================

DROP TABLE IF EXISTS verifications;
CREATE TABLE verifications (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id BIGINT UNSIGNED NOT NULL,
    product_id BIGINT UNSIGNED NULL COMMENT 'Null if product not found',
    verification_code VARCHAR(50) NOT NULL COMMENT 'The code that was verified',
    verification_method ENUM('barcode', 'product_code', 'qr_code') NOT NULL DEFAULT 'barcode',
    is_authentic BOOLEAN NOT NULL DEFAULT FALSE,
    ip_address VARCHAR(45) NULL,
    user_agent TEXT NULL,
    device_type VARCHAR(50) NULL COMMENT 'mobile, desktop, tablet',
    device_info JSON NULL COMMENT 'Detailed device information',
    location_data JSON NULL COMMENT 'Geolocation data if available',
    response_time_ms INT UNSIGNED NULL COMMENT 'Response time in milliseconds',
    created_at TIMESTAMP NULL DEFAULT NULL,
    
    INDEX idx_user_id (user_id),
    INDEX idx_product_id (product_id),
    INDEX idx_verification_code (verification_code),
    INDEX idx_verification_method (verification_method),
    INDEX idx_is_authentic (is_authentic),
    INDEX idx_created_at (created_at),
    INDEX idx_ip_address (ip_address),
    
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ===================================================================
-- TABLE: reports
-- Stores counterfeit product reports from users
-- ===================================================================

DROP TABLE IF EXISTS reports;
CREATE TABLE reports (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id BIGINT UNSIGNED NOT NULL,
    product_name VARCHAR(200) NOT NULL,
    barcode_or_code VARCHAR(50) NULL,
    brand_name VARCHAR(100) NULL,
    location VARCHAR(200) NOT NULL COMMENT 'Where the product was purchased/found',
    latitude DECIMAL(10, 8) NULL,
    longitude DECIMAL(11, 8) NULL,
    purchase_date DATE NULL,
    price_paid DECIMAL(10, 2) NULL,
    description TEXT NOT NULL,
    images JSON NULL COMMENT 'Uploaded images of suspected counterfeit',
    status ENUM('pending', 'investigating', 'verified_counterfeit', 'resolved', 'dismissed') DEFAULT 'pending',
    severity ENUM('low', 'medium', 'high', 'critical') DEFAULT 'medium',
    admin_notes TEXT NULL,
    resolved_by BIGINT UNSIGNED NULL,
    resolved_at TIMESTAMP NULL DEFAULT NULL,
    created_at TIMESTAMP NULL DEFAULT NULL,
    updated_at TIMESTAMP NULL DEFAULT NULL,
    
    INDEX idx_user_id (user_id),
    INDEX idx_status (status),
    INDEX idx_severity (severity),
    INDEX idx_location (location(100)),
    INDEX idx_created_at (created_at),
    INDEX idx_brand_name (brand_name),
    INDEX idx_barcode (barcode_or_code),
    
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (resolved_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ===================================================================
-- TABLE: alerts
-- System alerts for counterfeit incidents
-- ===================================================================

DROP TABLE IF EXISTS alerts;
CREATE TABLE alerts (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(200) NOT NULL,
    description TEXT NOT NULL,
    alert_type ENUM('warning', 'danger', 'info', 'success') NOT NULL,
    severity ENUM('low', 'medium', 'high', 'critical') NOT NULL,
    product_id BIGINT UNSIGNED NULL,
    brand_id BIGINT UNSIGNED NULL,
    report_id BIGINT UNSIGNED NULL,
    location VARCHAR(200) NULL,
    affected_regions JSON NULL,
    is_active BOOLEAN DEFAULT TRUE,
    expires_at TIMESTAMP NULL DEFAULT NULL,
    created_by BIGINT UNSIGNED NULL,
    created_at TIMESTAMP NULL DEFAULT NULL,
    updated_at TIMESTAMP NULL DEFAULT NULL,
    
    INDEX idx_alert_type (alert_type),
    INDEX idx_severity (severity),
    INDEX idx_is_active (is_active),
    INDEX idx_product_id (product_id),
    INDEX idx_brand_id (brand_id),
    INDEX idx_report_id (report_id),
    INDEX idx_expires_at (expires_at),
    
    FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE SET NULL,
    FOREIGN KEY (brand_id) REFERENCES brands(id) ON DELETE SET NULL,
    FOREIGN KEY (report_id) REFERENCES reports(id) ON DELETE SET NULL,
    FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ===================================================================
-- TABLE: user_activity_logs
-- Tracks user activities for audit purposes
-- ===================================================================

DROP TABLE IF EXISTS user_activity_logs;
CREATE TABLE user_activity_logs (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id BIGINT UNSIGNED NOT NULL,
    action VARCHAR(100) NOT NULL COMMENT 'Action performed (login, verify, report, etc.)',
    entity_type VARCHAR(50) NULL COMMENT 'Type of entity affected (product, report, etc.)',
    entity_id BIGINT UNSIGNED NULL,
    old_data JSON NULL,
    new_data JSON NULL,
    ip_address VARCHAR(45) NULL,
    user_agent TEXT NULL,
    created_at TIMESTAMP NULL DEFAULT NULL,
    
    INDEX idx_user_id (user_id),
    INDEX idx_action (action),
    INDEX idx_created_at (created_at),
    INDEX idx_entity (entity_type, entity_id),
    
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ===================================================================
-- TABLE: notifications
-- User notifications system
-- ===================================================================

DROP TABLE IF EXISTS notifications;
CREATE TABLE notifications (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id BIGINT UNSIGNED NOT NULL,
    type VARCHAR(50) NOT NULL COMMENT 'verification_result, report_update, alert, etc.',
    title VARCHAR(200) NOT NULL,
    message TEXT NOT NULL,
    data JSON NULL,
    is_read BOOLEAN DEFAULT FALSE,
    read_at TIMESTAMP NULL DEFAULT NULL,
    created_at TIMESTAMP NULL DEFAULT NULL,
    
    INDEX idx_user_id (user_id),
    INDEX idx_is_read (is_read),
    INDEX idx_created_at (created_at),
    INDEX idx_type (type),
    
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ===================================================================
-- TABLE: system_settings
-- Stores application configuration settings
-- ===================================================================

DROP TABLE IF EXISTS system_settings;
CREATE TABLE system_settings (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    setting_key VARCHAR(100) NOT NULL UNIQUE,
    setting_value TEXT NULL,
    setting_type ENUM('string', 'integer', 'boolean', 'json', 'array', 'float') DEFAULT 'string',
    description TEXT NULL,
    group_name VARCHAR(50) DEFAULT 'general',
    is_public BOOLEAN DEFAULT FALSE,
    created_at TIMESTAMP NULL DEFAULT NULL,
    updated_at TIMESTAMP NULL DEFAULT NULL,
    
    INDEX idx_setting_key (setting_key),
    INDEX idx_group_name (group_name)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Insert default system settings
INSERT INTO system_settings (setting_key, setting_value, setting_type, description, group_name) VALUES
('app_name', 'Soap Verification System', 'string', 'Application name', 'general'),
('app_version', '1.0.0', 'string', 'Application version', 'general'),
('max_verifications_per_day', '50', 'integer', 'Maximum verifications per user per day', 'security'),
('enable_public_verification', 'false', 'boolean', 'Allow verification without login', 'verification'),
('alert_threshold', '10', 'integer', 'Number of reports before auto-alert', 'alerts'),
('maintenance_mode', 'false', 'boolean', 'System maintenance mode', 'system'),
('email_notifications', 'true', 'boolean', 'Enable email notifications', 'notifications'),
('sms_notifications', 'false', 'boolean', 'Enable SMS notifications', 'notifications'),
('default_country', 'Kenya', 'string', 'Default country', 'general'),
('currency', 'KES', 'string', 'Default currency', 'general'),
('items_per_page', '20', 'integer', 'Default items per page', 'pagination'),
('verification_retention_days', '365', 'integer', 'Days to keep verification records', 'data_retention'),
('activity_log_retention_days', '180', 'integer', 'Days to keep activity logs', 'data_retention');

-- ===================================================================
-- TABLE: api_tokens
-- API tokens for third-party integrations
-- ===================================================================

DROP TABLE IF EXISTS api_tokens;
CREATE TABLE api_tokens (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id BIGINT UNSIGNED NOT NULL,
    name VARCHAR(100) NOT NULL,
    token VARCHAR(64) NOT NULL UNIQUE,
    abilities JSON NULL,
    last_used_at TIMESTAMP NULL DEFAULT NULL,
    expires_at TIMESTAMP NULL DEFAULT NULL,
    created_at TIMESTAMP NULL DEFAULT NULL,
    updated_at TIMESTAMP NULL DEFAULT NULL,
    
    INDEX idx_token (token),
    INDEX idx_user_id (user_id),
    INDEX idx_expires_at (expires_at),
    
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ===================================================================
-- TABLE: jobs
-- Queue jobs table
-- ===================================================================

DROP TABLE IF EXISTS jobs;
CREATE TABLE jobs (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    queue VARCHAR(255) NOT NULL,
    payload LONGTEXT NOT NULL,
    attempts TINYINT UNSIGNED NOT NULL,
    reserved_at INT UNSIGNED NULL,
    available_at INT UNSIGNED NOT NULL,
    created_at INT UNSIGNED NOT NULL,
    
    INDEX idx_queue (queue)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ===================================================================
-- TABLE: failed_jobs
-- For handling failed queue jobs
-- ===================================================================

DROP TABLE IF EXISTS failed_jobs;
CREATE TABLE failed_jobs (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    uuid VARCHAR(255) NOT NULL UNIQUE,
    connection TEXT NOT NULL,
    queue TEXT NOT NULL,
    payload LONGTEXT NOT NULL,
    exception LONGTEXT NOT NULL,
    failed_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    
    INDEX idx_uuid (uuid)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ===================================================================
-- VIEWS
-- ===================================================================

-- ===================================================================
-- VIEW: product_verification_summary
-- Shows verification statistics per product
-- ===================================================================

CREATE OR REPLACE VIEW product_verification_summary AS
SELECT 
    p.id AS product_id,
    p.name AS product_name,
    p.product_code,
    p.barcode,
    b.id AS brand_id,
    b.name AS brand_name,
    COUNT(v.id) AS total_verifications,
    SUM(CASE WHEN v.is_authentic = 1 THEN 1 ELSE 0 END) AS authentic_verifications,
    SUM(CASE WHEN v.is_authentic = 0 THEN 1 ELSE 0 END) AS counterfeit_verifications,
    ROUND(COALESCE((SUM(CASE WHEN v.is_authentic = 1 THEN 1 ELSE 0 END) / NULLIF(COUNT(v.id), 0)) * 100, 0), 2) AS authenticity_rate,
    MAX(v.created_at) AS last_verified_at,
    p.verification_count AS total_verification_attempts,
    p.is_active
FROM products p
LEFT JOIN brands b ON p.brand_id = b.id
LEFT JOIN verifications v ON p.id = v.product_id
GROUP BY p.id, p.name, p.product_code, p.barcode, b.id, b.name, p.verification_count, p.is_active;

-- ===================================================================
-- VIEW: daily_verification_stats
-- Daily verification statistics
-- ===================================================================

CREATE OR REPLACE VIEW daily_verification_stats AS
SELECT 
    DATE(v.created_at) AS date,
    COUNT(v.id) AS total_verifications,
    SUM(CASE WHEN v.is_authentic = 1 THEN 1 ELSE 0 END) AS authentic_count,
    SUM(CASE WHEN v.is_authentic = 0 THEN 1 ELSE 0 END) AS counterfeit_count,
    COUNT(DISTINCT v.user_id) AS unique_users,
    COUNT(DISTINCT v.product_id) AS unique_products,
    ROUND((SUM(CASE WHEN v.is_authentic = 1 THEN 1 ELSE 0 END) / NULLIF(COUNT(v.id), 0)) * 100, 2) AS authenticity_rate
FROM verifications v
WHERE v.created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)
GROUP BY DATE(v.created_at)
ORDER BY date DESC;

-- ===================================================================
-- VIEW: user_activity_summary
-- User activity summary
-- ===================================================================

CREATE OR REPLACE VIEW user_activity_summary AS
SELECT 
    u.id AS user_id,
    u.username,
    u.email,
    CONCAT(u.first_name, ' ', u.last_name) AS full_name,
    r.name AS role,
    r.display_name AS role_display,
    COUNT(DISTINCT v.id) AS total_verifications,
    SUM(CASE WHEN v.is_authentic = 1 THEN 1 ELSE 0 END) AS authentic_found,
    SUM(CASE WHEN v.is_authentic = 0 THEN 1 ELSE 0 END) AS counterfeit_found,
    COUNT(DISTINCT rep.id) AS reports_submitted,
    COUNT(DISTINCT CASE WHEN rep.status = 'pending' THEN rep.id END) AS pending_reports,
    MAX(v.created_at) AS last_verification,
    u.last_login_at,
    u.is_active,
    u.created_at AS registered_at
FROM users u
LEFT JOIN roles r ON u.role_id = r.id
LEFT JOIN verifications v ON u.id = v.user_id
LEFT JOIN reports rep ON u.id = rep.user_id
GROUP BY u.id, u.username, u.email, u.first_name, u.last_name, r.name, r.display_name, u.last_login_at, u.is_active, u.created_at;

-- ===================================================================
-- VIEW: counterfeit_hotspots
-- Identifies hotspots for counterfeit products
-- ===================================================================

CREATE OR REPLACE VIEW counterfeit_hotspots AS
SELECT 
    rep.location,
    COUNT(rep.id) AS report_count,
    COUNT(DISTINCT rep.user_id) AS unique_reporters,
    COUNT(DISTINCT rep.product_name) AS unique_products,
    MAX(rep.severity) AS max_severity,
    AVG(CASE 
        WHEN rep.severity = 'critical' THEN 5
        WHEN rep.severity = 'high' THEN 4
        WHEN rep.severity = 'medium' THEN 3
        WHEN rep.severity = 'low' THEN 2
        ELSE 1
    END) AS avg_severity_score,
    MIN(rep.created_at) AS first_report_date,
    MAX(rep.created_at) AS latest_report_date,
    GROUP_CONCAT(DISTINCT rep.product_name SEPARATOR ', ') AS affected_products
FROM reports rep
WHERE rep.status != 'dismissed'
  AND rep.created_at >= DATE_SUB(NOW(), INTERVAL 6 MONTH)
GROUP BY rep.location
HAVING report_count >= 3
ORDER BY report_count DESC;

-- ===================================================================
-- VIEW: brand_performance_metrics
-- Performance metrics per brand
-- ===================================================================

CREATE OR REPLACE VIEW brand_performance_metrics AS
SELECT 
    b.id AS brand_id,
    b.name AS brand_name,
    COUNT(DISTINCT p.id) AS total_products,
    COUNT(DISTINCT v.id) AS total_verifications,
    COUNT(DISTINCT v.user_id) AS unique_verifiers,
    SUM(CASE WHEN v.is_authentic = 1 THEN 1 ELSE 0 END) AS authentic_verifications,
    SUM(CASE WHEN v.is_authentic = 0 THEN 1 ELSE 0 END) AS counterfeit_verifications,
    COUNT(DISTINCT rep.id) AS total_reports,
    SUM(CASE WHEN rep.severity = 'critical' THEN 1 ELSE 0 END) AS critical_reports,
    ROUND(COALESCE((SUM(CASE WHEN v.is_authentic = 1 THEN 1 ELSE 0 END) / NULLIF(COUNT(v.id), 0)) * 100, 0), 2) AS verification_success_rate,
    ROUND(COUNT(v.id) / NULLIF(COUNT(DISTINCT p.id), 0), 2) AS avg_verifications_per_product,
    b.is_active
FROM brands b
LEFT JOIN products p ON b.id = p.brand_id AND p.deleted_at IS NULL
LEFT JOIN verifications v ON p.id = v.product_id
LEFT JOIN reports rep ON rep.brand_name = b.name
GROUP BY b.id, b.name, b.is_active;

-- ===================================================================
-- STORED PROCEDURES
-- ===================================================================

DELIMITER //

-- ===================================================================
-- PROCEDURE: sp_record_verification
-- Records a product verification with proper error handling
-- ===================================================================

DROP PROCEDURE IF EXISTS sp_record_verification//

CREATE PROCEDURE sp_record_verification(
    IN p_user_id BIGINT,
    IN p_verification_code VARCHAR(50),
    IN p_method VARCHAR(20),
    IN p_ip_address VARCHAR(45),
    IN p_user_agent TEXT,
    IN p_device_info JSON,
    OUT p_verification_id BIGINT,
    OUT p_is_authentic BOOLEAN,
    OUT p_product_id BIGINT
)
BEGIN
    DECLARE v_start_time TIMESTAMP(3);
    DECLARE v_response_time INT;
    DECLARE v_product_found BIGINT;
    DECLARE v_authentic BOOLEAN;
    
    SET v_start_time = NOW(3);
    
    -- Find product by barcode or product code
    SELECT id INTO v_product_found 
    FROM products 
    WHERE (barcode = p_verification_code OR product_code = p_verification_code)
      AND is_active = 1
      AND deleted_at IS NULL
    LIMIT 1;
    
    SET v_authentic = IF(v_product_found IS NOT NULL, TRUE, FALSE);
    
    -- Calculate response time in milliseconds
    SET v_response_time = TIMESTAMPDIFF(MICROSECOND, v_start_time, NOW(3)) / 1000;
    
    -- Insert verification record
    INSERT INTO verifications (
        user_id, product_id, verification_code, verification_method,
        is_authentic, ip_address, user_agent, device_info, response_time_ms, created_at
    ) VALUES (
        p_user_id, v_product_found, p_verification_code, p_method,
        v_authentic, p_ip_address, p_user_agent, p_device_info, v_response_time, NOW()
    );
    
    SET p_verification_id = LAST_INSERT_ID();
    SET p_is_authentic = v_authentic;
    SET p_product_id = v_product_found;
    
    -- Update product verification count if authentic
    IF v_authentic THEN
        UPDATE products 
        SET verification_count = verification_count + 1 
        WHERE id = v_product_found;
    END IF;
    
    -- Log user activity
    INSERT INTO user_activity_logs (user_id, action, entity_type, entity_id, ip_address, user_agent, created_at)
    VALUES (p_user_id, 'verify', 'product', v_product_found, p_ip_address, p_user_agent, NOW());
    
END//

-- ===================================================================
-- PROCEDURE: sp_generate_counterfeit_alert
-- Automatically generates alerts when counterfeit reports exceed threshold
-- ===================================================================

DROP PROCEDURE IF EXISTS sp_generate_counterfeit_alert//

CREATE PROCEDURE sp_generate_counterfeit_alert(
    IN p_product_name VARCHAR(200),
    IN p_brand_name VARCHAR(100),
    IN p_report_id BIGINT
)
BEGIN
    DECLARE v_report_count INT;
    DECLARE v_threshold INT;
    DECLARE v_product_id BIGINT;
    DECLARE v_brand_id BIGINT;
    
    -- Get threshold from settings
    SELECT CAST(setting_value AS UNSIGNED) INTO v_threshold
    FROM system_settings 
    WHERE setting_key = 'alert_threshold';
    
    SET v_threshold = IFNULL(v_threshold, 10);
    
    -- Find matching product
    SELECT id INTO v_product_id
    FROM products 
    WHERE name LIKE CONCAT('%', p_product_name, '%')
       OR product_code = p_product_name
    LIMIT 1;
    
    -- Find matching brand
    SELECT id INTO v_brand_id
    FROM brands 
    WHERE name LIKE CONCAT('%', p_brand_name, '%')
    LIMIT 1;
    
    -- Count recent reports for this product
    SELECT COUNT(*) INTO v_report_count
    FROM reports 
    WHERE product_name LIKE CONCAT('%', p_product_name, '%')
      AND created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY);
    
    -- Create alert if threshold exceeded and no active alert exists
    IF v_report_count >= v_threshold THEN
        -- Check if active alert already exists
        IF NOT EXISTS (
            SELECT 1 FROM alerts 
            WHERE (product_id = v_product_id OR (product_id IS NULL AND title LIKE CONCAT('%', p_product_name, '%')))
              AND is_active = 1
        ) THEN
            INSERT INTO alerts (
                title, description, alert_type, severity, 
                product_id, brand_id, report_id, is_active, 
                expires_at, created_at
            ) VALUES (
                CONCAT('High Counterfeit Activity: ', p_product_name),
                CONCAT(v_report_count, ' counterfeit reports have been filed for ', 
                       p_product_name, ' in the last 30 days. Immediate investigation recommended.'),
                'danger',
                CASE 
                    WHEN v_report_count >= v_threshold * 2 THEN 'critical'
                    WHEN v_report_count >= v_threshold THEN 'high'
                    ELSE 'medium'
                END,
                v_product_id,
                v_brand_id,
                p_report_id,
                TRUE,
                DATE_ADD(NOW(), INTERVAL 90 DAY),
                NOW()
            );
        END IF;
    END IF;
    
END//



-- ===================================================================
-- PROCEDURE: sp_cleanup_old_data
-- Cleans up old data based on retention policies
-- ===================================================================

DROP PROCEDURE IF EXISTS sp_cleanup_old_data//

CREATE PROCEDURE sp_cleanup_old_data()
BEGIN
    DECLARE v_verification_retention_days INT DEFAULT 365;
    DECLARE v_activity_log_retention_days INT DEFAULT 180;
    
    -- Get retention settings
    SELECT CAST(setting_value AS UNSIGNED) INTO v_verification_retention_days
    FROM system_settings 
    WHERE setting_key = 'verification_retention_days';
    
    SELECT CAST(setting_value AS UNSIGNED) INTO v_activity_log_retention_days
    FROM system_settings 
    WHERE setting_key = 'activity_log_retention_days';
    
    -- Delete old verifications
    DELETE FROM verifications 
    WHERE created_at < DATE_SUB(NOW(), INTERVAL v_verification_retention_days DAY);
    
    -- Delete old activity logs
    DELETE FROM user_activity_logs 
    WHERE created_at < DATE_SUB(NOW(), INTERVAL v_activity_log_retention_days DAY);
    
    -- Delete old notifications
    DELETE FROM notifications 
    WHERE is_read = 1 
      AND read_at < DATE_SUB(NOW(), INTERVAL 90 DAY);
    
    -- Delete expired sessions
    DELETE FROM sessions 
    WHERE last_activity < UNIX_TIMESTAMP(DATE_SUB(NOW(), INTERVAL 30 DAY));
    
END//

DELIMITER ;

-- ============================================
-- TABLE: contact_messages
-- Stores messages from the contact form
-- ============================================

DROP TABLE IF EXISTS contact_messages;

CREATE TABLE contact_messages (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(100) NOT NULL,
    subject VARCHAR(200) NOT NULL,
    message TEXT NOT NULL,
    status ENUM('unread', 'read', 'replied', 'archived') DEFAULT 'unread',
    is_read BOOLEAN DEFAULT FALSE,
    read_at TIMESTAMP NULL DEFAULT NULL,
    replied_at TIMESTAMP NULL DEFAULT NULL,
    admin_notes TEXT NULL,
    ip_address VARCHAR(45) NULL,
    user_agent TEXT NULL,
    created_at TIMESTAMP NULL DEFAULT NULL,
    updated_at TIMESTAMP NULL DEFAULT NULL,
    
    INDEX idx_email (email),
    INDEX idx_status (status),
    INDEX idx_is_read (is_read),
    INDEX idx_created_at (created_at),
    INDEX idx_subject (subject(50))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ===================================================================
-- SAMPLE DATA FOR TESTING
-- ===================================================================

-- Insert sample admin user (password: password)
INSERT INTO users (username, email, password, role_id, first_name, last_name, phone, is_active, is_verified, created_at) VALUES
('admin', 'admin@soapverify.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 1, 'System', 'Administrator', '+254700000001', 1, 1, NOW()),
('retailer1', 'retailer@example.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 2, 'John', 'Retailer', '+254700000002', 1, 1, NOW()),
('consumer1', 'consumer@example.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 3, 'Jane', 'Consumer', '+254700000003', 1, 1, NOW()),
('verifier1', 'verifier@example.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 4, 'Pat', 'Verifier', '+254700000004', 1, 1, NOW());

-- Insert sample brands
INSERT INTO brands (name, slug, description, website, is_active, created_at) VALUES
('Dove', 'dove', 'Dove is a personal care brand owned by Unilever', 'https://www.dove.com', 1, NOW()),
('Lux', 'lux', 'Lux is a beauty soap brand by Unilever', 'https://www.lux.com', 1, NOW()),
('Nivea', 'nivea', 'Nivea is a German personal care brand', 'https://www.nivea.com', 1, NOW()),
('Palmolive', 'palmolive', 'Palmolive is a personal care brand by Colgate-Palmolive', 'https://www.palmolive.com', 1, NOW());

-- Insert sample products
INSERT INTO products (product_code, barcode, name, slug, brand_id, batch_number, manufacture_date, expiry_date, description, weight, price, is_active, created_at) VALUES
('DOVE-001-2024', '8901030800001', 'Dove Beauty Cream Bar', 'dove-beauty-cream-bar', 1, 'BATCH-001', '2024-01-01', '2026-01-01', 'Dove Beauty Cream Bar with 1/4 moisturizing cream', 100.00, 150.00, 1, NOW()),
('DOVE-002-2024', '8901030800002', 'Dove Men+Care', 'dove-men-care', 1, 'BATCH-002', '2024-01-15', '2026-01-15', 'Dove Men+Care soap for men', 100.00, 180.00, 1, NOW()),
('LUX-001-2024', '8901030900001', 'Lux Soft Touch', 'lux-soft-touch', 2, 'BATCH-001', '2024-02-01', '2026-02-01', 'Lux Soft Touch with fragrance', 100.00, 140.00, 1, NOW()),
('NIVEA-001-2024', '8901031000001', 'Nivea Creme Care', 'nivea-creme-care', 3, 'BATCH-001', '2024-01-20', '2026-01-20', 'Nivea Creme Care soap', 100.00, 160.00, 1, NOW());

-- Insert sample verifications
INSERT INTO verifications (user_id, product_id, verification_code, verification_method, is_authentic, ip_address, created_at) VALUES
(3, 1, '8901030800001', 'barcode', 1, '192.168.1.1', DATE_SUB(NOW(), INTERVAL 1 DAY)),
(3, 2, 'DOVE-002-2024', 'product_code', 1, '192.168.1.1', DATE_SUB(NOW(), INTERVAL 2 DAY)),
(3, NULL, '1234567890123', 'barcode', 0, '192.168.1.1', DATE_SUB(NOW(), INTERVAL 3 DAY));

-- Insert sample reports
INSERT INTO reports (user_id, product_name, barcode_or_code, brand_name, location, description, status, severity, created_at) VALUES
(3, 'Suspected Fake Dove Soap', '8901030800005', 'Dove', 'Nairobi CBD', 'The packaging looks different from the original, and the smell is different', 'pending', 'medium', NOW()),
(2, 'Counterfeit Lux', '8901030900008', 'Lux', 'Mombasa Road', 'The soap does not lather properly and causes skin irritation', 'investigating', 'high', DATE_SUB(NOW(), INTERVAL 5 DAY));

-- ===================================================================
-- ADDITIONAL INDEXES FOR PERFORMANCE OPTIMIZATION
-- ===================================================================

-- Composite indexes for common queries
CREATE INDEX idx_verifications_user_date ON verifications(user_id, created_at DESC);
CREATE INDEX idx_verifications_product_date ON verifications(product_id, created_at DESC);
CREATE INDEX idx_products_brand_active ON products(brand_id, is_active);
CREATE INDEX idx_reports_status_date ON reports(status, created_at DESC);
CREATE INDEX idx_reports_location_status ON reports(location(100), status);

