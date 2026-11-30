-- =====================================================================
-- Issue Voucher System - full database schema
-- =====================================================================
-- Creates the `issue_voucher_system` database and every table the app
-- uses. Safe for a fresh install. Tables use IF NOT EXISTS, so running
-- it again will not drop existing data, but it also will not alter
-- tables that already exist.
--
-- How to run (XAMPP):
--   phpMyAdmin -> SQL tab -> paste this file -> Go
--   or:  C:\xampp\mysql\bin\mysql.exe -u root -p < database\schema.sql
--
-- Demo logins created at the bottom (see README.md):
--   admin / admin123 (Administrator) and staff / staff123 (Staff)
-- CHANGE THESE PASSWORDS after your first login - they are public.
-- =====================================================================

CREATE DATABASE IF NOT EXISTS issue_voucher_system
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;

USE issue_voucher_system;

SET NAMES utf8mb4;

-- ---------------------------------------------------------------------
-- users: system logins (index.php, includes/auth.php)
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS users (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    username    VARCHAR(50)  NOT NULL,
    password    VARCHAR(255) NOT NULL,              -- password_hash() output
    full_name   VARCHAR(100) NOT NULL,
    email       VARCHAR(100) DEFAULT NULL,
    role        VARCHAR(30)  NOT NULL DEFAULT 'staff',
    is_active   TINYINT(1)   NOT NULL DEFAULT 1,
    last_login  DATETIME     DEFAULT NULL,
    created_at  TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at  TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY uq_users_username (username),
    KEY idx_users_active (is_active)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- locations: offices / units that assets and kits move between
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS locations (
    id             INT AUTO_INCREMENT PRIMARY KEY,
    location_name  VARCHAR(100) NOT NULL,
    building       VARCHAR(100) DEFAULT NULL,
    floor          VARCHAR(20)  DEFAULT NULL,
    room           VARCHAR(50)  DEFAULT NULL,
    created_at     TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_locations_name (location_name)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- assets: equipment register (modules/assets)
-- current_location holds the location NAME as text (the app writes
-- locations.location_name into it), so it is not a foreign key.
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS assets (
    id                INT AUTO_INCREMENT PRIMARY KEY,
    asset_type        VARCHAR(50)  NOT NULL,          -- Computer, Laptop, Printer, Scanner, Other
    device_name       VARCHAR(150) NOT NULL,
    serial_number     VARCHAR(50)  NOT NULL,
    icn               VARCHAR(50)  DEFAULT NULL,      -- Item Control Number
    item_condition    VARCHAR(30)  DEFAULT NULL,      -- New, Good, Fair, Poor, Damaged
    model             VARCHAR(100) DEFAULT NULL,
    manufacturer      VARCHAR(100) DEFAULT NULL,
    purchase_date     DATE         DEFAULT NULL,
    warranty_end      DATE         DEFAULT NULL,
    current_location  VARCHAR(100) DEFAULT NULL,
    status            ENUM('available','issued','maintenance') NOT NULL DEFAULT 'available',
    created_at        TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at        TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY uq_assets_serial (serial_number),
    KEY idx_assets_type (asset_type),
    KEY idx_assets_status (status),
    KEY idx_assets_device_name (device_name)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- issue_vouchers: asset hand-overs (modules/vouchers)
-- ON DELETE RESTRICT on asset_id keeps voucher history intact: an asset
-- that has ever been issued cannot be deleted.
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS issue_vouchers (
    id                    INT AUTO_INCREMENT PRIMARY KEY,
    voucher_number        VARCHAR(20)   NOT NULL,     -- e.g. IV2026-04821
    account               VARCHAR(100)  DEFAULT NULL,
    requisition_number    VARCHAR(100)  DEFAULT NULL,
    authority_reference   VARCHAR(150)  DEFAULT NULL,
    asset_id              INT  NOT NULL,
    issued_by             INT  NOT NULL,
    received_by           INT  NOT NULL,
    from_location         INT  NOT NULL,
    to_location           INT  NOT NULL,
    item_condition        VARCHAR(30)   DEFAULT NULL,
    quantity              INT  NOT NULL DEFAULT 1,
    item_price            DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    total_price           DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    issue_date            DATE          NOT NULL,
    expected_return_date  DATE          DEFAULT NULL,
    actual_return_date    DATE          DEFAULT NULL,
    purpose               TEXT          DEFAULT NULL,
    status                ENUM('issued','returned') NOT NULL DEFAULT 'issued',
    created_at            TIMESTAMP     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at            TIMESTAMP     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY uq_vouchers_number (voucher_number),
    KEY idx_vouchers_asset_status (asset_id, status),
    KEY idx_vouchers_status (status),
    KEY idx_vouchers_issue_date (issue_date),
    KEY idx_vouchers_created_at (created_at),
    CONSTRAINT fk_vouchers_asset         FOREIGN KEY (asset_id)      REFERENCES assets(id)    ON DELETE RESTRICT,
    CONSTRAINT fk_vouchers_issued_by     FOREIGN KEY (issued_by)     REFERENCES users(id)     ON DELETE RESTRICT,
    CONSTRAINT fk_vouchers_received_by   FOREIGN KEY (received_by)   REFERENCES users(id)     ON DELETE RESTRICT,
    CONSTRAINT fk_vouchers_from_location FOREIGN KEY (from_location) REFERENCES locations(id) ON DELETE RESTRICT,
    CONSTRAINT fk_vouchers_to_location   FOREIGN KEY (to_location)   REFERENCES locations(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- voucher_copies: the 3-copy paper trail (createVoucherCopies())
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS voucher_copies (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    voucher_id  INT NOT NULL,
    copy_type   ENUM('original','office_copy','receiver_copy') NOT NULL,
    holder_id   INT NOT NULL,
    held_at     TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_voucher_copy (voucher_id, copy_type),
    CONSTRAINT fk_copies_voucher FOREIGN KEY (voucher_id) REFERENCES issue_vouchers(id) ON DELETE CASCADE,
    CONSTRAINT fk_copies_holder  FOREIGN KEY (holder_id)  REFERENCES users(id)          ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- kit_issues: toolkit hand-overs (modules/kit-issues)
-- Recipient is free text because technicians may not have logins.
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS kit_issues (
    id                    INT AUTO_INCREMENT PRIMARY KEY,
    kit_issue_no          VARCHAR(20)  NOT NULL,      -- e.g. KIT2026-04821
    issue_date            DATE         NOT NULL,
    issued_by             INT NOT NULL,
    received_by_name      VARCHAR(100) NOT NULL,
    toolkit_description   TEXT         NOT NULL,
    quantity              INT NOT NULL DEFAULT 1,
    from_office           INT NOT NULL,
    to_office             INT NOT NULL,
    kit_condition         ENUM('New','Old','Repairable','Good','Damaged') NOT NULL DEFAULT 'Good',
    expected_return_date  DATE         DEFAULT NULL,
    actual_return_date    DATE         DEFAULT NULL,
    remarks               TEXT         DEFAULT NULL,
    status                ENUM('issued','returned') NOT NULL DEFAULT 'issued',
    created_at            TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at            TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY uq_kit_issue_no (kit_issue_no),
    KEY idx_kit_status (status),
    KEY idx_kit_condition (kit_condition),
    KEY idx_kit_created_at (created_at),
    CONSTRAINT fk_kit_issued_by   FOREIGN KEY (issued_by)   REFERENCES users(id)     ON DELETE RESTRICT,
    CONSTRAINT fk_kit_from_office FOREIGN KEY (from_office) REFERENCES locations(id) ON DELETE RESTRICT,
    CONSTRAINT fk_kit_to_office   FOREIGN KEY (to_office)   REFERENCES locations(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- audit_log: activity trail (logActivity())
-- No FK on user_id so log rows survive if a user is removed.
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS audit_log (
    id          BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id     INT  DEFAULT NULL,
    action      VARCHAR(255)  NOT NULL,
    table_name  VARCHAR(50)   DEFAULT NULL,
    record_id   INT  DEFAULT NULL,
    details     TEXT          DEFAULT NULL,
    ip_address  VARCHAR(45)   DEFAULT NULL,           -- fits IPv6
    created_at  TIMESTAMP     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    KEY idx_audit_record (table_name, record_id),
    KEY idx_audit_user (user_id),
    KEY idx_audit_created_at (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================================
-- Starter data
-- =====================================================================

-- Demo accounts (listed in README.md). Change or deactivate both before
-- real use: these passwords are public.
--   admin / admin123  - Administrator (can also manage user accounts)
--   staff / staff123  - Staff (vouchers, assets, kit issues, reports)
INSERT IGNORE INTO users (username, password, full_name, email, role, is_active) VALUES
    ('admin', '$2y$12$z3m.JtS2gZMWXB83GVfnnOXuD8VFc.Q0NgkDAfoaRFv01oVK1TJUe',
     'System Administrator', NULL, 'admin', 1),
    ('staff', '$2y$12$8n8DolTtNm1z1joMY8DXbeMs/9.JC3uwhOmQejzYd9ItSlgsl3sp6',
     'Demo Staff User', NULL, 'staff', 1);

-- Example locations. Vouchers need at least two different locations.
-- Rename or replace these with your real offices.
INSERT IGNORE INTO locations (location_name, building, floor, room) VALUES
    ('Head Office',  NULL, NULL, NULL),
    ('IT Store',     NULL, NULL, NULL),
    ('Field Office', NULL, NULL, NULL);
