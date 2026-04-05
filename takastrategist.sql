-- TakaStrategist - Database Setup
-- Usage: 
-- Import this file via phpMyAdmin or run: mysql -u root -p < takastrategist.sql

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

-- Create and select database
CREATE DATABASE IF NOT EXISTS TakaStrategist
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;

USE TakaStrategist;

-- Table: users
CREATE TABLE IF NOT EXISTS users (
    id                INT          AUTO_INCREMENT PRIMARY KEY,
    username          VARCHAR(100) NOT NULL,
    email             VARCHAR(150) NOT NULL UNIQUE,
    password_hash     VARCHAR(255) NOT NULL,
    full_name         VARCHAR(150) DEFAULT NULL,
    is_admin          TINYINT(1)   NOT NULL DEFAULT 0,
    status            ENUM('active', 'inactive') NOT NULL DEFAULT 'active',
    email_verified    TINYINT(1)   NOT NULL DEFAULT 0,
    email_verified_at DATETIME     DEFAULT NULL,
    created_at        DATETIME     NOT NULL,
    updated_at        DATETIME     DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Table: categories
CREATE TABLE IF NOT EXISTS categories (
    id      INT          AUTO_INCREMENT PRIMARY KEY,
    name    VARCHAR(100) NOT NULL,
    type    ENUM('income', 'expense') NOT NULL,
    user_id INT          DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Table: transactions
CREATE TABLE IF NOT EXISTS transactions (
    id               INT            AUTO_INCREMENT PRIMARY KEY,
    user_id          INT            NOT NULL,
    amount           DECIMAL(12, 2) NOT NULL,
    type             ENUM('income', 'expense') NOT NULL,
    category_id      INT            NOT NULL,
    description      VARCHAR(255)   DEFAULT NULL,
    transaction_date DATE           NOT NULL,
    created_at       DATETIME       NOT NULL,
    CONSTRAINT fk_transaction_user     FOREIGN KEY (user_id)     REFERENCES users(id)      ON DELETE CASCADE,
    CONSTRAINT fk_transaction_category FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Table: budgets
CREATE TABLE IF NOT EXISTS budgets (
    id         INT            AUTO_INCREMENT PRIMARY KEY,
    user_id    INT            NOT NULL,
    month_year VARCHAR(7)     NOT NULL COMMENT 'Format: YYYY-MM',
    amount     DECIMAL(12, 2) NOT NULL,
    created_at DATETIME       NOT NULL,
    UNIQUE KEY unique_user_month (user_id, month_year),
    CONSTRAINT fk_budget_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Table: contact_messages
CREATE TABLE IF NOT EXISTS contact_messages (
    id         INT          AUTO_INCREMENT PRIMARY KEY,
    name       VARCHAR(150) NOT NULL,
    email      VARCHAR(150) NOT NULL,
    message    TEXT         NOT NULL,
    created_at DATETIME     NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Table: email_verifications
CREATE TABLE IF NOT EXISTS email_verifications (
    id         INT         AUTO_INCREMENT PRIMARY KEY,
    user_id    INT         NOT NULL,
    token      VARCHAR(64) NOT NULL,
    expires_at DATETIME    NOT NULL,
    used       TINYINT(1)  NOT NULL DEFAULT 0,
    created_at TIMESTAMP   NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY unique_token (token),
    CONSTRAINT fk_email_verification_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Table: remember_tokens
CREATE TABLE IF NOT EXISTS remember_tokens (
    id         INT         AUTO_INCREMENT PRIMARY KEY,
    user_id    INT         NOT NULL,
    token      VARCHAR(64) NOT NULL,
    expires_at DATETIME    NOT NULL,
    created_at TIMESTAMP   NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY unique_remember_token (token),
    CONSTRAINT fk_remember_token_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Table: password_resets
CREATE TABLE IF NOT EXISTS password_resets (
    id         INT         AUTO_INCREMENT PRIMARY KEY,
    user_id    INT         NOT NULL,
    token      VARCHAR(64) NOT NULL,
    expires_at DATETIME    NOT NULL,
    used       TINYINT(1)  NOT NULL DEFAULT 0,
    created_at TIMESTAMP   NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY unique_reset_token (token),
    CONSTRAINT fk_password_reset_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Seed: Default categories (system-wide, user_id = NULL)
INSERT INTO categories (name, type, user_id) VALUES
-- Income categories
('Salary',     'income',  NULL),
('Freelance',  'income',  NULL),
('Business',   'income',  NULL),
('Investment', 'income',  NULL),
('Gift',       'income',  NULL),
('Others',     'income',  NULL),

-- Expense categories
('Food & Dining',  'expense', NULL),
('Transport',      'expense', NULL),
('Shopping',       'expense', NULL),
('Utilities',      'expense', NULL),
('Healthcare',     'expense', NULL),
('Education',      'expense', NULL),
('Entertainment',  'expense', NULL),
('Rent',           'expense', NULL),
('Others',         'expense', NULL);

-- Seed: Default admin account
-- Email: admin@takastrategist.com
-- Password: Admin@1234
-- Change the password immediately after first login.
-- Hash generated with: password_hash('Admin@1234', PASSWORD_DEFAULT)

INSERT INTO users (username, email, password_hash, full_name, is_admin, status, email_verified, email_verified_at, created_at)
VALUES (
    'admin',
    'admin@takastrategist.com',
    '$2y$12$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi',
    'Site Admin',
    1,
    'active',
    1,
    NOW(),
    NOW()
);

SET FOREIGN_KEY_CHECKS = 1;
