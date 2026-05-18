-- ============================================================
-- TabangTa Database Schema
-- Community Bayanihan Platform
-- ============================================================

CREATE DATABASE IF NOT EXISTS tabangta_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE tabangta_db;

-- ============================================================
-- USERS TABLE
-- ============================================================
CREATE TABLE IF NOT EXISTS users (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    full_name   VARCHAR(100)  NOT NULL,
    username    VARCHAR(50)   UNIQUE NOT NULL,
    email       VARCHAR(150)  UNIQUE NOT NULL,
    password    VARCHAR(255)  NOT NULL,           -- bcrypt hash
    contact     VARCHAR(20)   NOT NULL,
    barangay    VARCHAR(100)  NOT NULL,
    role        ENUM('guest','member','admin') DEFAULT 'member',
    avatar_url  VARCHAR(255)  DEFAULT NULL,
    help_points INT           DEFAULT 0,
    is_muted    TINYINT(1)    DEFAULT 0,
    is_verified TINYINT(1)    DEFAULT 0,
    created_at  TIMESTAMP     DEFAULT CURRENT_TIMESTAMP,
    updated_at  TIMESTAMP     DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- ============================================================
-- CATEGORIES TABLE
-- ============================================================
CREATE TABLE IF NOT EXISTS categories (
    id         INT AUTO_INCREMENT PRIMARY KEY,
    name       VARCHAR(100) NOT NULL,
    slug       VARCHAR(100) UNIQUE NOT NULL,
    color      VARCHAR(20)  DEFAULT '#f97316',   -- badge color
    icon       VARCHAR(50)  DEFAULT '🤝',
    is_active  TINYINT(1)   DEFAULT 1,
    created_at TIMESTAMP    DEFAULT CURRENT_TIMESTAMP
);

-- Default categories
INSERT INTO categories (name, slug, color, icon) VALUES
('Food',               'food',               '#22c55e', '🍚'),
('Medicine',           'medicine',           '#ef4444', '💊'),
('Shelter',            'shelter',            '#3b82f6', '🏠'),
('Transportation',     'transportation',     '#8b5cf6', '🚗'),
('Emergency',          'emergency',          '#dc2626', '🆘'),
('Typhoon Relief',     'typhoon-relief',     '#06b6d4', '🌀'),
('Flood Assistance',   'flood-assistance',   '#0ea5e9', '🌊'),
('Blood Donation',     'blood-donation',     '#f43f5e', '🩸'),
('Others',             'others',             '#6b7280', '📦');

-- ============================================================
-- POSTS TABLE
-- ============================================================
CREATE TABLE IF NOT EXISTS posts (
    id           INT AUTO_INCREMENT PRIMARY KEY,
    user_id      INT          NOT NULL,
    category_id  INT          NOT NULL,
    type         ENUM('need','offer') NOT NULL,
    title        VARCHAR(200) NOT NULL,
    description  TEXT         NOT NULL,
    barangay     VARCHAR(100) NOT NULL,
    contact_opt  VARCHAR(100) DEFAULT NULL,       -- optional contact shown on post
    urgency      ENUM('low','medium','high','emergency') DEFAULT 'medium',
    status       ENUM('active','resolved','removed') DEFAULT 'active',
    is_flagged   TINYINT(1)   DEFAULT 0,
    created_at   TIMESTAMP    DEFAULT CURRENT_TIMESTAMP,
    updated_at   TIMESTAMP    DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id)     REFERENCES users(id)      ON DELETE CASCADE,
    FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE RESTRICT
);

-- ============================================================
-- MESSAGES TABLE (inbox / private conversations)
-- ============================================================
CREATE TABLE IF NOT EXISTS messages (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    sender_id   INT  NOT NULL,
    receiver_id INT  NOT NULL,
    post_id     INT  DEFAULT NULL,               -- optional: message linked to a post
    body        TEXT NOT NULL,
    is_read     TINYINT(1) DEFAULT 0,
    created_at  TIMESTAMP  DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (sender_id)   REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (receiver_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (post_id)     REFERENCES posts(id) ON DELETE SET NULL
);

-- ============================================================
-- REPORTS TABLE (admin moderation)
-- ============================================================
CREATE TABLE IF NOT EXISTS reports (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    reporter_id INT         NOT NULL,
    post_id     INT         DEFAULT NULL,
    user_id     INT         DEFAULT NULL,         -- reported user
    reason      VARCHAR(255) NOT NULL,
    status      ENUM('pending','reviewed','dismissed') DEFAULT 'pending',
    created_at  TIMESTAMP   DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (reporter_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (post_id)     REFERENCES posts(id) ON DELETE CASCADE,
    FOREIGN KEY (user_id)     REFERENCES users(id) ON DELETE CASCADE
);

-- ============================================================
-- NOTIFICATIONS TABLE
-- ============================================================
CREATE TABLE IF NOT EXISTS notifications (
    id         INT AUTO_INCREMENT PRIMARY KEY,
    user_id    INT         NOT NULL,
    type       VARCHAR(50) NOT NULL,             -- 'message','post_resolved','report_action'
    message    TEXT        NOT NULL,
    is_read    TINYINT(1)  DEFAULT 0,
    ref_id     INT         DEFAULT NULL,          -- flexible reference id
    created_at TIMESTAMP   DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

-- ============================================================
-- DEFAULT ADMIN ACCOUNT  (password: Admin@123)
-- ============================================================
INSERT INTO users (full_name, username, email, password, contact, barangay, role, is_verified)
VALUES (
    'TabangTa Admin',
    'admin',
    'admin@tabangta.local',
    '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', -- password: password (bcrypt)
    '09000000000',
    'Barangay Central',
    'admin',
    1
);
