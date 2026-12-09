-- Bella Vista DATABASE. Fresh install: phpMyAdmin > Import > this file > Go.
-- Creates the database, all tables, the 7 default rooms and the default admin (admin / admin123, a super admin).
-- Safe to run more than once: existing tables and rows are left untouched.
CREATE DATABASE IF NOT EXISTS bellavista CHARACTER SET utf8mb4;
USE bellavista;

CREATE TABLE IF NOT EXISTS rooms (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(30),
    type ENUM ('standard', 'family', 'hall'),
    rate INT,
    base_cap INT,
    max_cap INT,
    active TINYINT DEFAULT 1,
    deleted TINYINT DEFAULT 0,
    image VARCHAR(255) NULL
);

CREATE TABLE IF NOT EXISTS guests (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(80),
    first_name VARCHAR(50) NULL,
    last_name VARCHAR(50) NULL,
    email VARCHAR(100) UNIQUE,
    phone VARCHAR(30),
    pass VARCHAR(255),
    points INT DEFAULT 0,
    vip TINYINT DEFAULT 0
);

CREATE TABLE IF NOT EXISTS vouchers (
    id INT AUTO_INCREMENT PRIMARY KEY,
    guest_id INT,
    prize VARCHAR(60),
    kind VARCHAR(20),
    pct INT DEFAULT 0,
    room_id INT NULL,
    room_type VARCHAR(10) NULL,
    nights TINYINT DEFAULT 2,
    status ENUM ('unused', 'used') DEFAULT 'unused',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    expires_at DATETIME NULL,
    FOREIGN KEY (guest_id) REFERENCES guests (id)
);

CREATE TABLE IF NOT EXISTS reservations (
    id INT AUTO_INCREMENT PRIMARY KEY,
    ref VARCHAR(12) UNIQUE,
    guest_id INT,
    room_id INT,
    checkin DATE,
    checkout DATE,
    pax INT,
    extra_fee DECIMAL(10, 2),
    discount DECIMAL(10, 2),
    total DECIMAL(10, 2),
    downpayment DECIMAL(10, 2),
    voucher_id INT NULL,
    status ENUM ('pending', 'approved', 'cancelled', 'completed') DEFAULT 'pending',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    source ENUM ('online', 'walkin') DEFAULT 'online',
    cancel_reason VARCHAR(12) NULL,
    cancelled_at DATETIME NULL,
    refund_status ENUM ('none', 'pending', 'refunded') DEFAULT 'none',
    refund_amount DECIMAL(10, 2) DEFAULT 0,
    refund_note VARCHAR(120) NULL,
    FOREIGN KEY (guest_id) REFERENCES guests (id),
    FOREIGN KEY (room_id) REFERENCES rooms (id)
);

CREATE TABLE IF NOT EXISTS payments (
    id INT AUTO_INCREMENT PRIMARY KEY,
    reservation_id INT,
    amount DECIMAL(10, 2),
    ref_no VARCHAR(40),
    proof VARCHAR(60) NULL,
    status ENUM ('pending', 'verified', 'rejected') DEFAULT 'pending',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    kind ENUM ('down', 'balance') DEFAULT 'down',
    method ENUM ('online', 'cash') DEFAULT 'online',
    FOREIGN KEY (reservation_id) REFERENCES reservations (id)
);

CREATE TABLE IF NOT EXISTS notifications (
    id INT AUTO_INCREMENT PRIMARY KEY,
    guest_id INT,
    msg VARCHAR(255),
    is_read TINYINT DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX (guest_id, is_read),
    FOREIGN KEY (guest_id) REFERENCES guests (id)
);

CREATE TABLE IF NOT EXISTS admins (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(30) UNIQUE,
    pass VARCHAR(255),
    role ENUM ('admin', 'superadmin') NOT NULL DEFAULT 'admin',
    active TINYINT NOT NULL DEFAULT 1
);

-- Admin roles (Admin > Super admin). role: 'admin' or 'superadmin'. active = 0 blocks the login without deleting the account.
-- Also upgrades a database that was installed before roles existed.
ALTER TABLE admins ADD COLUMN IF NOT EXISTS role ENUM ('admin', 'superadmin') NOT NULL DEFAULT 'admin' AFTER pass;
ALTER TABLE admins ADD COLUMN IF NOT EXISTS active TINYINT NOT NULL DEFAULT 1 AFTER role;

CREATE TABLE IF NOT EXISTS settings (
    k VARCHAR(40) PRIMARY KEY,
    v VARCHAR(255)
);

-- Reward types (Admin > Rewards > Reward types). base = what the type does: pct (discount voucher), free_room (free nights in a room), vip (VIP status), free_food (food voucher).
CREATE TABLE IF NOT EXISTS reward_types (
    code VARCHAR(20) PRIMARY KEY,
    label VARCHAR(60),
    base VARCHAR(10),
    builtin TINYINT DEFAULT 0
);

-- Wheel rewards. For a free_room reward: room_id = one specific room, or room_type = any room of that type
-- ('standard' / 'family'), or both NULL = any Standard or Family room; nights = how many free nights.
CREATE TABLE IF NOT EXISTS wheel_prizes (
    id INT AUTO_INCREMENT PRIMARY KEY,
    label VARCHAR(60),
    kind VARCHAR(20),
    pct INT DEFAULT 0,
    room_id INT NULL,
    room_type VARCHAR(10) NULL,
    nights TINYINT DEFAULT 2,
    chance DECIMAL(5, 2) DEFAULT 0,
    active TINYINT DEFAULT 1
);

-- Daily minigames: one claim per guest, per game, per calendar day (max 5 points each)
CREATE TABLE IF NOT EXISTS minigame_claims (
    guest_id INT NOT NULL,
    game ENUM ('toss', 'catch') NOT NULL,
    day DATE NOT NULL,
    points TINYINT UNSIGNED NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (guest_id, game, day),
    CHECK (points BETWEEN 1 AND 5),
    FOREIGN KEY (guest_id) REFERENCES guests (id)
);

-- Change logs (Admin > Reports > Change logs): who changed what, and when. One row per changed item.
-- area = which part of the admin was changed: room (Rooms & Rates), reward (wheel rewards), reward_type, points (points rate), password (an admin changed their own password), admin (admin accounts, Admin > Super admin).
-- admin = the admin's username at the time (kept as text so the log survives if the account is renamed or removed).
-- item = the room / reward / type name; summary = short description of the change, e.g. Rate: ₱3,500 → ₱4,000.
CREATE TABLE IF NOT EXISTS change_logs (
    id INT AUTO_INCREMENT PRIMARY KEY,
    admin VARCHAR(80) NOT NULL,
    area ENUM ('room', 'reward', 'reward_type', 'points', 'password', 'admin', 'deletion', 'content') NOT NULL,
    item VARCHAR(80) NOT NULL,
    summary VARCHAR(500) NOT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX (created_at),
    INDEX (area)
);

-- area 'admin' = changes to admin accounts (Admin > Super admin), 'password' = an admin changed their own password, 'deletion' = deletion requests (requested, approved, rejected), 'content' = website content (Admin > Website content: text, images, resets). Also upgrades a change_logs table made before it existed.
ALTER TABLE change_logs MODIFY area ENUM ('room', 'reward', 'reward_type', 'points', 'password', 'admin', 'deletion', 'content') NOT NULL;

-- Deletion requests (Admin > Reports > Delete old records; reviewed in Admin > Super admin). An admin asks to delete old reservations (by created month) or payments (by submitted month) in a month range; a super admin approves or rejects.
-- Only completed reservations, and cancelled ones with no refund pending, are eligible (with their payments). record_count = eligible records when requested, then the number actually deleted once approved.
CREATE TABLE IF NOT EXISTS deletion_requests (
    id INT AUTO_INCREMENT PRIMARY KEY,
    target ENUM ('reservations', 'payments') NOT NULL,
    from_month CHAR(7) NOT NULL,
    to_month CHAR(7) NOT NULL,
    requested_by VARCHAR(80) NOT NULL,
    record_count INT NOT NULL DEFAULT 0,
    status ENUM ('pending', 'approved', 'rejected') NOT NULL DEFAULT 'pending',
    reviewed_by VARCHAR(80) NULL,
    reviewed_at DATETIME NULL,
    note VARCHAR(255) NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX (status),
    INDEX (created_at)
);

-- Editable website content (Admin > Website content, super admin only). Only what an admin changed is stored: k = content key, v = the text or the uploaded image path (uploads/site-*),
-- updated_by / updated_at = the last change. A key with no row shows its default text or image. Each change is also written to change_logs (area 'content').
CREATE TABLE IF NOT EXISTS site_content (
    k VARCHAR(60) PRIMARY KEY,
    v TEXT,
    updated_by VARCHAR(80) NULL,
    updated_at DATETIME NULL
);

-- Default rooms (only added when the rooms table is empty)
INSERT INTO rooms (name, type, rate, base_cap, max_cap, active)
SELECT * FROM (
    SELECT 'Room A', 'standard', 3500, 2, 3, 1 UNION ALL
    SELECT 'Room B', 'standard', 3500, 2, 3, 1 UNION ALL
    SELECT 'Room C', 'standard', 3500, 2, 3, 1 UNION ALL
    SELECT 'FR1', 'family', 6000, 5, 5, 1 UNION ALL
    SELECT 'FR2', 'family', 6000, 5, 5, 1 UNION ALL
    SELECT 'FR3', 'family', 6000, 5, 5, 1 UNION ALL
    SELECT 'Event Hall', 'hall', 15000, 30, 40, 1
) AS default_rooms
WHERE NOT EXISTS (SELECT 1 FROM rooms);

-- Points rate (% of a completed stay's total awarded as points). Edit it in Admin > Rewards.
INSERT IGNORE INTO settings (k, v) VALUES ('points_percent', '1');

-- Built-in reward types (they cannot be deleted; add or rename types in Admin > Rewards)
INSERT IGNORE INTO reward_types (code, label, base, builtin) VALUES
    ('pct', 'Discount voucher (% off)', 'pct', 1),
    ('free_room', 'Free room stay', 'free_room', 1),
    ('vip', 'VIP status', 'vip', 1),
    ('free_food', 'Free food', 'free_food', 1);

-- Discount (%) that VIP guests get on every booking. Edit it in Admin > Rewards (the number on the VIP status reward).
INSERT IGNORE INTO settings (k, v) VALUES ('vip_percent', '5');

-- Default wheel rewards (only added when the table is empty). Add, edit or remove them in Admin > Rewards.
INSERT INTO wheel_prizes (label, kind, pct, room_type, nights, chance, active)
SELECT * FROM (
    SELECT '20% discount voucher', 'pct', 20, NULL, 2, 50, 1 UNION ALL
    SELECT '50% discount voucher', 'pct', 50, NULL, 2, 30, 1 UNION ALL
    SELECT '75% discount voucher + meal stubs', 'pct', 75, NULL, 2, 12.5, 1 UNION ALL
    SELECT 'Free Standard Room, 2 nights', 'free_room', 0, 'standard', 2, 5, 1 UNION ALL
    SELECT 'Free Family Room, 2 nights', 'free_room', 0, 'family', 2, 2.4, 1 UNION ALL
    SELECT 'VIP status (5% off every booking)', 'vip', 5, NULL, 2, 0.1, 1
) AS default_prizes
WHERE NOT EXISTS (SELECT 1 FROM wheel_prizes);

-- Default admin: admin / admin123 (change the password after first login). The default admin is the first super admin.
INSERT IGNORE INTO admins (username, pass, role)
VALUES ('admin', '$2y$10$nFrAvGcMwpHIGMI1Y2q35uEA1O2V5qjkKwI.M5WU8WofYmhoxZaTC', 'superadmin');

-- Databases that already had admin accounts: make the default admin a super admin, but only while no super admin exists yet.
UPDATE admins SET role = 'superadmin'
WHERE username = 'admin' AND NOT EXISTS (SELECT 1 FROM (SELECT id FROM admins WHERE role = 'superadmin') AS existing_supers);

-- Voucher expiry. NULL = no expiry. The window (days) is configurable in settings.
ALTER TABLE vouchers ADD COLUMN IF NOT EXISTS expires_at DATETIME NULL AFTER created_at;
INSERT IGNORE INTO settings (k, v) VALUES ('voucher_days', '30');
-- Vouchers issued before this change get a full window starting today
UPDATE vouchers SET expires_at = TIMESTAMP(CURDATE() + INTERVAL 30 DAY, '23:59:59') WHERE expires_at IS NULL;

-- Room images (Admin > Rooms & Rates > Image). image = path of the uploaded file, e.g. assets/img/rooms/room-1-1764636000.jpg.
-- NULL = no upload yet, so the site shows the default image mapped to the room name (room-a.png, fr1.png, event-hall.png, ...).
-- This line also upgrades a database that was installed before room images existed. The folder assets/img/rooms/ must exist and be writable.
ALTER TABLE rooms ADD COLUMN IF NOT EXISTS image VARCHAR(255) NULL AFTER deleted;
