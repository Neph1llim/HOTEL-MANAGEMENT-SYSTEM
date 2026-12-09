-- Bella Vista CLEAR ALL DATA. Use this when the demo is over and you want an empty, ready-to-use system.
-- WARNING: deletes every guest, reservation, payment, voucher, minigame claim, notification, change log entry and deletion request,
-- restores the 7 default rooms and rates, deletes every admin account and resets the admin to admin / admin123 (a super admin).
-- Reward settings (points rate, wheel rewards, reward types) and the editable website content (text and images) are left as they are.
USE bellavista;

-- Minigame table (created here too, so this script works even if it was not created yet)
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

-- Change logs table (created here too, so this script works even if it was not created yet)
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

-- area 'admin' = changes to admin accounts (Admin > Super admin), 'password' = an admin changed their own password, 'deletion' = deletion requests (requested, approved, rejected), 'content' = website content (Admin > Website content: text, images, resets). Also upgrades a change_logs table made before it existed (this script adds it here too).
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

-- Editable website content (created here too, so this script works even if it was not created yet; its rows are left as they are). Only what an admin changed is stored: k = content key, v = the text or the uploaded image path (uploads/site-*),
-- updated_by / updated_at = the last change. A key with no row shows its default text or image. Each change is also written to change_logs (area 'content').
CREATE TABLE IF NOT EXISTS site_content (
    k VARCHAR(60) PRIMARY KEY,
    v TEXT,
    updated_by VARCHAR(80) NULL,
    updated_at DATETIME NULL
);

-- Admin roles (Admin > Super admin). role: 'admin' or 'superadmin'. active = 0 blocks the login without deleting the account.
-- Added here too, so this script works on a database installed before roles existed.
ALTER TABLE admins ADD COLUMN IF NOT EXISTS role ENUM ('admin', 'superadmin') NOT NULL DEFAULT 'admin' AFTER pass;
ALTER TABLE admins ADD COLUMN IF NOT EXISTS active TINYINT NOT NULL DEFAULT 1 AFTER role;

-- Room image column (added here too, so this script works on a database installed before room images existed).
-- The rooms below are restored with image = NULL, so they show the default images again.
-- Uploaded files in assets/img/rooms/ are NOT deleted by SQL: remove them from the folder by hand if you want.
ALTER TABLE rooms ADD COLUMN IF NOT EXISTS image VARCHAR(255) NULL AFTER deleted;

-- Clear child tables first so no foreign key blocks the deletes (works with or without FOREIGN_KEY_CHECKS)
DELETE FROM minigame_claims;
DELETE FROM change_logs;
DELETE FROM deletion_requests;
DELETE FROM notifications;
DELETE FROM payments;
DELETE FROM reservations;
DELETE FROM vouchers;
DELETE FROM guests;
DELETE FROM rooms;
DELETE FROM admins;
ALTER TABLE reservations AUTO_INCREMENT = 1;
ALTER TABLE notifications AUTO_INCREMENT = 1;
ALTER TABLE payments AUTO_INCREMENT = 1;
ALTER TABLE vouchers AUTO_INCREMENT = 1;
ALTER TABLE guests AUTO_INCREMENT = 1;
ALTER TABLE rooms AUTO_INCREMENT = 1;
ALTER TABLE admins AUTO_INCREMENT = 1;
ALTER TABLE change_logs AUTO_INCREMENT = 1;
ALTER TABLE deletion_requests AUTO_INCREMENT = 1;

INSERT INTO rooms (id, name, type, rate, base_cap, max_cap, active) VALUES
    (1, 'Room A', 'standard', 3500, 2, 3, 1),
    (2, 'Room B', 'standard', 3500, 2, 3, 1),
    (3, 'Room C', 'standard', 3500, 2, 3, 1),
    (4, 'FR1', 'family', 6000, 5, 5, 1),
    (5, 'FR2', 'family', 6000, 5, 5, 1),
    (6, 'FR3', 'family', 6000, 5, 5, 1),
    (7, 'Event Hall', 'hall', 15000, 30, 40, 1);

-- The default admin is a super admin. Every other admin account is deleted above; create new ones in Admin > Super admin.
INSERT INTO admins (id, username, pass, role) VALUES
    (1, 'admin', '$2y$10$nFrAvGcMwpHIGMI1Y2q35uEA1O2V5qjkKwI.M5WU8WofYmhoxZaTC', 'superadmin');
