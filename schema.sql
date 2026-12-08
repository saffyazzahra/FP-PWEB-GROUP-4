-- ============================================================
-- Campus Lost & Found — Shared Database Schema
-- ============================================================
-- Everyone's code should assume these exact table/column names.

CREATE DATABASE IF NOT EXISTS lost_and_found
  CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE lost_and_found;

-- --------------------------------
-- users — every registered person
-- --------------------------------
CREATE TABLE users (
    id            INT AUTO_INCREMENT PRIMARY KEY,
    username      VARCHAR(50)  NOT NULL UNIQUE,
    email         VARCHAR(100) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    role          ENUM('user', 'admin') NOT NULL DEFAULT 'user',
    status        ENUM('active', 'suspended', 'banned') NOT NULL DEFAULT 'active',
    created_at    TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
);

-- ------------------------------------------------------------
-- categories — admin-managed list (e.g. Electronics, Documents, Bags)
-- ------------------------------------------------------------
CREATE TABLE categories (
    id   INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(50) NOT NULL UNIQUE
);

-- ------------------------------------------------------------
-- items — a posted lost or found item
-- ------------------------------------------------------------
CREATE TABLE items (
    id              INT AUTO_INCREMENT PRIMARY KEY,
    posted_by       INT NOT NULL,
    category_id     INT NOT NULL,
    type            ENUM('lost', 'found') NOT NULL,
    title           VARCHAR(150) NOT NULL,
    description     TEXT,
    photo_path      VARCHAR(255),
    location_lat    DECIMAL(10,7),
    location_lng    DECIMAL(10,7),
    location_label  VARCHAR(255),  -- human-readable address from geocoding
    event_date      DATE,          -- date the item was lost/found (for date-range filter)
    status          ENUM('open', 'claimed', 'resolved', 'removed') NOT NULL DEFAULT 'open',
    created_at      TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,

    FOREIGN KEY (posted_by)   REFERENCES users(id)      ON DELETE RESTRICT,
    FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE RESTRICT,

    INDEX idx_items_category (category_id),
    INDEX idx_items_status (status),
    INDEX idx_items_event_date (event_date),
    INDEX idx_items_location (location_lat, location_lng)
);

-- ------------------------------------------------------------
-- claims — a user claiming ownership of someone else's item
-- Approved/rejected by the item's poster, not by an admin
-- ------------------------------------------------------------
CREATE TABLE claims (
    id                    INT AUTO_INCREMENT PRIMARY KEY,
    item_id               INT NOT NULL,
    claimed_by            INT NOT NULL,
    evidence_description  TEXT,
    evidence_photo        VARCHAR(255),
    status                ENUM('pending', 'approved', 'rejected') NOT NULL DEFAULT 'pending',
    created_at            TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    reviewed_at           TIMESTAMP NULL,

    FOREIGN KEY (item_id)    REFERENCES items(id) ON DELETE CASCADE,
    FOREIGN KEY (claimed_by) REFERENCES users(id) ON DELETE RESTRICT,

    UNIQUE KEY uq_one_claim_per_user_per_item (item_id, claimed_by),
    INDEX idx_claims_status (status)
);

-- ------------------------------------------------------------
-- messages — in-app chat between poster and claimant, scoped to one claim
-- ------------------------------------------------------------
CREATE TABLE messages (
    id            INT AUTO_INCREMENT PRIMARY KEY,
    claim_id      INT NOT NULL,
    sender_id     INT NOT NULL,
    message_text  TEXT NOT NULL,
    sent_at       TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    read_at       TIMESTAMP NULL,

    FOREIGN KEY (claim_id)  REFERENCES claims(id) ON DELETE CASCADE,
    FOREIGN KEY (sender_id) REFERENCES users(id)  ON DELETE RESTRICT,

    INDEX idx_messages_claim (claim_id)
);

-- ------------------------------------------------------------
-- reports — abuse/dispute reports for admin review
-- Must report at least an item or a user (or both)
-- ------------------------------------------------------------
CREATE TABLE reports (
    id                INT AUTO_INCREMENT PRIMARY KEY,
    reporter_id       INT NOT NULL,
    reported_item_id  INT NULL,
    reported_user_id  INT NULL,
    reason            TEXT NOT NULL,
    status            ENUM('pending', 'reviewed', 'dismissed', 'action_taken') NOT NULL DEFAULT 'pending',
    reviewed_by       INT NULL,
    created_at        TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    reviewed_at       TIMESTAMP NULL,

    FOREIGN KEY (reporter_id)      REFERENCES users(id) ON DELETE RESTRICT,
    FOREIGN KEY (reported_item_id) REFERENCES items(id) ON DELETE SET NULL,
    FOREIGN KEY (reported_user_id) REFERENCES users(id) ON DELETE SET NULL,
    FOREIGN KEY (reviewed_by)      REFERENCES users(id) ON DELETE SET NULL,

    CONSTRAINT chk_report_target CHECK (reported_item_id IS NOT NULL OR reported_user_id IS NOT NULL),
    INDEX idx_reports_status (status)
);

-- ------------------------------------------------------------
-- api_keys — for the public /api/items endpoint (Person C)
-- Store a HASH of the key, never the raw key itself
-- ------------------------------------------------------------
CREATE TABLE api_keys (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    key_hash    VARCHAR(255) NOT NULL UNIQUE,
    owner_label VARCHAR(100) NOT NULL,  -- e.g. "C's test client", "mobile app"
    revoked     BOOLEAN NOT NULL DEFAULT FALSE,
    created_at  TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
);

-- ------------------------------------------------------------
-- Starter categories — adjust/add as needed, don't need to agree in advance
-- ------------------------------------------------------------
INSERT INTO categories (name) VALUES
    ('Electronics'),
    ('Documents & Cards'),
    ('Bags & Wallets'),
    ('Clothing'),
    ('Accessories'),
    ('Other');