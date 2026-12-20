-- ============================================================
-- DATABASE INITIALISATION (Municipal Library - Auth Module)
-- ============================================================

DROP DATABASE IF EXISTS library_db;
CREATE DATABASE library_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE library_db;

-- ============================================================
-- ROLES TABLE
-- ============================================================

DROP TABLE IF EXISTS roles;

CREATE TABLE roles (
    role_id INT AUTO_INCREMENT,
    role_name VARCHAR(50) NOT NULL,

    PRIMARY KEY (role_id),
    UNIQUE KEY uq_roles_role_name (role_name)
) ENGINE=InnoDB
  DEFAULT CHARSET=utf8mb4
  COLLATE=utf8mb4_unicode_ci;

INSERT INTO roles (role_id, role_name) VALUES
    (1, 'member'),
    (2, 'librarian');

-- ============================================================
-- USERS TABLE
-- ============================================================

DROP TABLE IF EXISTS users;

CREATE TABLE users (
    user_id INT AUTO_INCREMENT,
    username VARCHAR(100) NOT NULL,
    email VARCHAR(150) NOT NULL,
    password VARCHAR(255) NOT NULL,
    role_id INT NOT NULL,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,

    PRIMARY KEY (user_id),
    UNIQUE KEY uq_users_username (username),
    UNIQUE KEY uq_users_email (email),
    KEY idx_users_role_id (role_id),

    CONSTRAINT fk_users_role
        FOREIGN KEY (role_id) REFERENCES roles(role_id)
        ON UPDATE CASCADE
        ON DELETE RESTRICT
) ENGINE=InnoDB
  DEFAULT CHARSET=utf8mb4
  COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- REGISTRATION CODES TABLE
-- ============================================================

DROP TABLE IF EXISTS registration_codes;

CREATE TABLE registration_codes (
    id INT AUTO_INCREMENT,
    reg_code VARCHAR(100) NOT NULL,
    role_id INT NOT NULL,
    email VARCHAR(150) DEFAULT NULL,
    expires_at DATETIME NOT NULL,
    used TINYINT(1) DEFAULT 0,

    PRIMARY KEY (id),
    UNIQUE KEY uq_registration_codes_reg_code (reg_code),
    KEY idx_registration_codes_role_id (role_id),
    KEY idx_registration_codes_email (email),

    CONSTRAINT fk_registration_codes_role
        FOREIGN KEY (role_id) REFERENCES roles(role_id)
        ON UPDATE CASCADE
        ON DELETE RESTRICT
) ENGINE=InnoDB
  DEFAULT CHARSET=utf8mb4
  COLLATE=utf8mb4_unicode_ci;

-- Registration codes (email can be pre-filled for a specific user, or NULL for any email)
INSERT INTO registration_codes (reg_code, role_id, email, expires_at, used) VALUES
    ('MEMB2026', 1, NULL, DATE_ADD(NOW(), INTERVAL 1 YEAR), 0),
    ('LIBR2026', 2, NULL, DATE_ADD(NOW(), INTERVAL 1 YEAR), 0);
