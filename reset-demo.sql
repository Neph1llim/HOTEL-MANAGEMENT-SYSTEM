-- Bella Vista RESET DEMO. One import restores the whole demo: phpMyAdmin > bellavista > Import > this file > Go.
-- WARNING: this DELETES every guest, reservation, payment, voucher, minigame claim, notification, change log entry and deletion request, restores the 7 default rooms and rates,
-- deletes every admin account and resets the admin login to admin / admin123 (a super admin), and then loads the sample data again. Do not run it on real data.
-- The editable website content (text and images) is left as it is.
-- Demo logins: admin / admin123  |  maria@demo.com, juan@demo.com, carlo@demo.com, ana@demo.com, liza@demo.com / guest123
-- MINIGAME DEMO (Rewards page > Daily minigames, 1 claim per game per day, max 5 points each):
--   juan@demo.com   95 points, nothing claimed today: play and claim a game and he reaches 100, so the Spin button unlocks.
--   maria@demo.com  128 points, claimed both games YESTERDAY only: both games are playable today.
--   carlo@demo.com  79 points, Golden Token Toss already claimed today (+4): shows "Claimed today"; Resort Harvest Catch is still open.
--   ana@demo.com / liza@demo.com  no completed stay: both games show "Complete a stay to earn minigame points."
-- (This file = clear-all-data.sql + demo-data.sql. Keep all three in sync if you change one.)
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

-- Guests (password for every demo guest: guest123). Pedro Ramos is a walk-in guest with no online account.
INSERT INTO guests (id, name,first_name, last_name, email, phone, pass, points, vip) VALUES
    (1, 'Maria Santos', 'Maria', 'Santos', 'mariasantos@gmail.com', '09173169876', '$2y$10$W99YhPeaem5MncVs2EBWbehW47L8RwfA27Yw//kDeKVDwEh9OhwoK', 128, 0),
    (2, 'Juan Dela Cruz','Juan', 'Dela Cruz', 'juandecruz@gmail.com', '09871239865', '$2y$10$W99YhPeaem5MncVs2EBWbehW47L8RwfA27Yw//kDeKVDwEh9OhwoK', 95, 0),
    (3, 'Carlo Mendoza','Carlo', 'Mendoza', 'carloMendoza@gmail.com', '09179871356', '$2y$10$W99YhPeaem5MncVs2EBWbehW47L8RwfA27Yw//kDeKVDwEh9OhwoK', 79, 1),
    (4, 'Ana Reyes', 'Ana', 'Reyes', 'anaReyez@gmail.com', '091711657894', '$2y$10$W99YhPeaem5MncVs2EBWbehW47L8RwfA27Yw//kDeKVDwEh9OhwoK', 0, 0),
    (5, 'Liza Bautista', 'Liza', 'Bautista', 'lizaBautista@gmail.com', '09171110005', '$2y$10$W99YhPeaem5MncVs2EBWbehW47L8RwfA27Yw//kDeKVDwEh9OhwoK', 0, 0),
    (6, 'Pedro Ramos', 'Pedro', 'Ramos', NULL, '09171110006', NULL, 0, 0);

-- Vouchers: Maria has an unused 50% voucher; Juan's 75% voucher was already used on BVD0004.
INSERT INTO vouchers (id, guest_id, prize, kind, pct, status, created_at) VALUES
    (1, 1, '50% discount voucher', 'pct', 50, 'unused', DATE_SUB(NOW(), INTERVAL 40 DAY)),
    (2, 2, '75% discount voucher + meal stubs', 'pct', 75, 'used', DATE_SUB(NOW(), INTERVAL 30 DAY));

-- Minigame claims (points are already included in each guest's balance above)
INSERT INTO minigame_claims (guest_id, game, day, points, created_at) VALUES
    (1, 'toss', DATE_SUB(CURDATE(), INTERVAL 1 DAY), 5, DATE_SUB(NOW(), INTERVAL 1 DAY)),
    (1, 'catch', DATE_SUB(CURDATE(), INTERVAL 1 DAY), 3, DATE_SUB(NOW(), INTERVAL 1 DAY)),
    (3, 'toss', CURDATE(), 4, NOW());

-- Reservations in every status. All dates are relative to the day you import this file.
--  BVD0001-0005 completed (points already awarded)
--  BVD0006 approved, guest is in the room today, balance unpaid  -> try "Collect balance"
--  BVD0007-0008 approved, upcoming
--  BVD0009 pending, payment proof waiting                        -> try "Verify"
--  BVD0010 pending, no payment yet (24-hour hold running)
--  BVD0011 pending, 23 hours old: auto-cancels about an hour after import (shows the expiry rule)
--  BVD0012 cancelled, refund pending                             -> try "Refund" > Refunded
--  BVD0013 cancelled, refunded
--  BVD0014 cancelled less than 3 days before check-in, non-refundable
--  BVD0015 cancelled automatically (no payment in 24 hours)
--  BVD0016 walk-in booking paid in cash
INSERT INTO reservations
    (id, ref, guest_id, room_id, checkin, checkout, pax, extra_fee, discount, total, downpayment, voucher_id,
     status, source, cancel_reason, cancelled_at, refund_status, refund_amount, refund_note, created_at)
VALUES
    (1, 'BVD0001', 1, 1, DATE_ADD(CURDATE(), INTERVAL -20 DAY), DATE_ADD(CURDATE(), INTERVAL -18 DAY), 2, 0, 0, 7000, 3500, NULL, 'completed', 'online', NULL, NULL, 'none', 0, NULL, DATE_SUB(NOW(), INTERVAL 30 DAY)),
    (2, 'BVD0002', 1, 7, DATE_ADD(CURDATE(), INTERVAL -45 DAY), DATE_ADD(CURDATE(), INTERVAL -44 DAY), 30, 0, 0, 15000, 7500, NULL, 'completed', 'online', NULL, NULL, 'none', 0, NULL, DATE_SUB(NOW(), INTERVAL 55 DAY)),
    (3, 'BVD0003', 2, 7, DATE_ADD(CURDATE(), INTERVAL -60 DAY), DATE_ADD(CURDATE(), INTERVAL -59 DAY), 30, 0, 0, 15000, 7500, NULL, 'completed', 'online', NULL, NULL, 'none', 0, NULL, DATE_SUB(NOW(), INTERVAL 70 DAY)),
    (4, 'BVD0004', 2, 4, DATE_ADD(CURDATE(), INTERVAL -12 DAY), DATE_ADD(CURDATE(), INTERVAL -9 DAY), 5, 0, 13500, 4500, 2250, 2, 'completed', 'online', NULL, NULL, 'none', 0, NULL, DATE_SUB(NOW(), INTERVAL 20 DAY)),
    (5, 'BVD0005', 3, 7, DATE_ADD(CURDATE(), INTERVAL -30 DAY), DATE_ADD(CURDATE(), INTERVAL -29 DAY), 35, 2500, 0, 17500, 8750, NULL, 'completed', 'online', NULL, NULL, 'none', 0, NULL, DATE_SUB(NOW(), INTERVAL 40 DAY)),
    (6, 'BVD0006', 4, 2, DATE_ADD(CURDATE(), INTERVAL -1 DAY), DATE_ADD(CURDATE(), INTERVAL 2 DAY), 3, 3000, 0, 13500, 6750, NULL, 'approved', 'online', NULL, NULL, 'none', 0, NULL, DATE_SUB(NOW(), INTERVAL 5 DAY)),
    (7, 'BVD0007', 1, 5, DATE_ADD(CURDATE(), INTERVAL 5 DAY), DATE_ADD(CURDATE(), INTERVAL 8 DAY), 4, 0, 0, 18000, 9000, NULL, 'approved', 'online', NULL, NULL, 'none', 0, NULL, DATE_SUB(NOW(), INTERVAL 2 DAY)),
    (8, 'BVD0008', 2, 3, DATE_ADD(CURDATE(), INTERVAL 10 DAY), DATE_ADD(CURDATE(), INTERVAL 12 DAY), 2, 0, 0, 7000, 3500, NULL, 'approved', 'online', NULL, NULL, 'none', 0, NULL, DATE_SUB(NOW(), INTERVAL 1 DAY)),
    (9, 'BVD0009', 5, 1, DATE_ADD(CURDATE(), INTERVAL 3 DAY), DATE_ADD(CURDATE(), INTERVAL 4 DAY), 2, 0, 0, 3500, 1750, NULL, 'pending', 'online', NULL, NULL, 'none', 0, NULL, DATE_SUB(NOW(), INTERVAL 30 MINUTE)),
    (10, 'BVD0010', 3, 6, DATE_ADD(CURDATE(), INTERVAL 14 DAY), DATE_ADD(CURDATE(), INTERVAL 16 DAY), 5, 0, 600, 11400, 5700, NULL, 'pending', 'online', NULL, NULL, 'none', 0, NULL, DATE_SUB(NOW(), INTERVAL 3 HOUR)),
    (11, 'BVD0011', 5, 3, DATE_ADD(CURDATE(), INTERVAL 25 DAY), DATE_ADD(CURDATE(), INTERVAL 26 DAY), 2, 0, 0, 3500, 1750, NULL, 'pending', 'online', NULL, NULL, 'none', 0, NULL, DATE_SUB(NOW(), INTERVAL 23 HOUR)),
    (12, 'BVD0012', 1, 1, DATE_ADD(CURDATE(), INTERVAL 15 DAY), DATE_ADD(CURDATE(), INTERVAL 17 DAY), 2, 0, 0, 7000, 3500, NULL, 'cancelled', 'online', 'guest', DATE_SUB(NOW(), INTERVAL 2 DAY), 'pending', 3500, NULL, DATE_SUB(NOW(), INTERVAL 6 DAY)),
    (13, 'BVD0013', 2, 2, DATE_ADD(CURDATE(), INTERVAL 8 DAY), DATE_ADD(CURDATE(), INTERVAL 10 DAY), 2, 0, 0, 7000, 3500, NULL, 'cancelled', 'online', 'guest', DATE_SUB(NOW(), INTERVAL 4 DAY), 'refunded', 3500, 'GCash DEMO-REFUND-01', DATE_SUB(NOW(), INTERVAL 9 DAY)),
    (14, 'BVD0014', 4, 2, DATE_ADD(CURDATE(), INTERVAL 2 DAY), DATE_ADD(CURDATE(), INTERVAL 3 DAY), 2, 0, 0, 3500, 1750, NULL, 'cancelled', 'online', 'guest', DATE_SUB(NOW(), INTERVAL 1 DAY), 'none', 0, NULL, DATE_SUB(NOW(), INTERVAL 3 DAY)),
    (15, 'BVD0015', 3, 1, DATE_ADD(CURDATE(), INTERVAL 7 DAY), DATE_ADD(CURDATE(), INTERVAL 8 DAY), 2, 0, 0, 3500, 1750, NULL, 'cancelled', 'online', 'expired', DATE_SUB(NOW(), INTERVAL 2 DAY), 'none', 0, NULL, DATE_SUB(NOW(), INTERVAL 3 DAY)),
    (16, 'BVD0016', 6, 3, CURDATE(), DATE_ADD(CURDATE(), INTERVAL 1 DAY), 2, 0, 0, 3500, 1750, NULL, 'approved', 'walkin', NULL, NULL, 'none', 0, NULL, DATE_SUB(NOW(), INTERVAL 1 HOUR));

-- Payments (proof image is a labelled placeholder in uploads/demo-proof.png)
INSERT INTO payments (id, reservation_id, amount, ref_no, proof, kind, method, status, created_at) VALUES
    (1, 1, 3500, 'DEMO-0001', 'demo-proof.png', 'down', 'online', 'verified', DATE_SUB(NOW(), INTERVAL 30 DAY)),
    (2, 1, 3500, 'BAL-BVD0001', NULL, 'balance', 'cash', 'verified', DATE_SUB(NOW(), INTERVAL 20 DAY)),
    (3, 2, 7500, 'DEMO-0002', 'demo-proof.png', 'down', 'online', 'verified', DATE_SUB(NOW(), INTERVAL 55 DAY)),
    (4, 2, 7500, 'BAL-BVD0002', NULL, 'balance', 'cash', 'verified', DATE_SUB(NOW(), INTERVAL 45 DAY)),
    (5, 3, 7500, 'DEMO-0003', 'demo-proof.png', 'down', 'online', 'verified', DATE_SUB(NOW(), INTERVAL 70 DAY)),
    (6, 3, 7500, 'BAL-BVD0003', NULL, 'balance', 'cash', 'verified', DATE_SUB(NOW(), INTERVAL 60 DAY)),
    (7, 4, 2250, 'DEMO-0004', 'demo-proof.png', 'down', 'online', 'verified', DATE_SUB(NOW(), INTERVAL 20 DAY)),
    (8, 4, 2250, 'BAL-BVD0004', NULL, 'balance', 'cash', 'verified', DATE_SUB(NOW(), INTERVAL 12 DAY)),
    (9, 5, 8750, 'DEMO-0005', 'demo-proof.png', 'down', 'online', 'verified', DATE_SUB(NOW(), INTERVAL 40 DAY)),
    (10, 5, 8750, 'BAL-BVD0005', NULL, 'balance', 'cash', 'verified', DATE_SUB(NOW(), INTERVAL 30 DAY)),
    (11, 6, 6750, 'DEMO-0006', 'demo-proof.png', 'down', 'online', 'verified', DATE_SUB(NOW(), INTERVAL 5 DAY)),
    (12, 7, 9000, 'DEMO-0007', 'demo-proof.png', 'down', 'online', 'verified', DATE_SUB(NOW(), INTERVAL 2 DAY)),
    (13, 8, 3500, 'DEMO-0008', 'demo-proof.png', 'down', 'online', 'verified', DATE_SUB(NOW(), INTERVAL 1 DAY)),
    (14, 9, 1750, 'DEMO-0009', 'demo-proof.png', 'down', 'online', 'pending', DATE_SUB(NOW(), INTERVAL 20 MINUTE)),
    (15, 12, 3500, 'DEMO-0012', 'demo-proof.png', 'down', 'online', 'verified', DATE_SUB(NOW(), INTERVAL 6 DAY)),
    (16, 13, 3500, 'DEMO-0013', 'demo-proof.png', 'down', 'online', 'verified', DATE_SUB(NOW(), INTERVAL 9 DAY)),
    (17, 14, 1750, 'DEMO-0014', 'demo-proof.png', 'down', 'online', 'verified', DATE_SUB(NOW(), INTERVAL 3 DAY)),
    (18, 16, 1750, 'WALK-IN', NULL, 'down', 'cash', 'verified', DATE_SUB(NOW(), INTERVAL 1 HOUR));

-- Guest notifications
INSERT INTO notifications (id, guest_id, msg, is_read, created_at) VALUES
    (1, 1, 'Payment verified. Reservation BVD0007 is approved. The balance of ₱9,000.00 is payable at check-in.', 0, DATE_SUB(NOW(), INTERVAL 2 DAY)),
    (2, 1, 'You cancelled reservation BVD0012. Your refund of ₱3,500.00 is pending. The hotel will contact you.', 0, DATE_SUB(NOW(), INTERVAL 2 DAY)),
    (3, 1, 'Thank you for staying with us! Reservation BVD0001 is completed and you earned 70 points.', 1, DATE_SUB(NOW(), INTERVAL 18 DAY)),
    (4, 2, 'Your refund of ₱3,500.00 for reservation BVD0013 has been processed.', 0, DATE_SUB(NOW(), INTERVAL 3 DAY)),
    (5, 2, 'Payment verified. Reservation BVD0008 is approved. The balance of ₱3,500.00 is payable at check-in.', 1, DATE_SUB(NOW(), INTERVAL 1 DAY)),
    (6, 3, 'Reservation BVD0010 received. Please pay the downpayment of ₱5,700.00 and upload your proof of payment within 24 hours, or the room will be released.', 0, DATE_SUB(NOW(), INTERVAL 3 HOUR)),
    (7, 4, 'Payment verified. Reservation BVD0006 is approved. The balance of ₱6,750.00 is payable at check-in.', 1, DATE_SUB(NOW(), INTERVAL 5 DAY)),
    (8, 5, 'Reservation BVD0011 received. Please pay the downpayment of ₱1,750.00 and upload your proof of payment within 24 hours, or the room will be released.', 0, DATE_SUB(NOW(), INTERVAL 23 HOUR)),
    (9, 5, 'Payment proof for BVD0009 submitted. The hotel will verify it shortly.', 0, DATE_SUB(NOW(), INTERVAL 20 MINUTE));

-- Change logs (Admin > Reports > Change logs). Dates are relative to the day you import this file.
INSERT INTO change_logs (admin, area, item, summary, created_at) VALUES
    ('admin', 'room', 'Room A', 'Rate: ₱3,000 → ₱3,500', DATE_SUB(NOW(), INTERVAL 12 DAY)),
    ('admin', 'room', 'FR3', 'Name: "FR 3" → "FR3"', DATE_SUB(NOW(), INTERVAL 9 DAY)),
    ('admin', 'room', 'Event Hall', 'Maximum capacity: 35 → 40', DATE_SUB(NOW(), INTERVAL 7 DAY)),
    ('admin', 'points', 'Points rate', 'Points rate: 2% → 1% of the stay total', DATE_SUB(NOW(), INTERVAL 5 DAY)),
    ('admin', 'reward', '50% discount voucher', 'Probability: 25% → 30%', DATE_SUB(NOW(), INTERVAL 4 DAY)),
    ('admin', 'reward', 'Free Family Room, 2 nights', 'Reward added (probability 2.4%)', DATE_SUB(NOW(), INTERVAL 3 DAY)),
    ('admin', 'reward_type', 'Free food', 'Renamed "Food voucher" → "Free food"', DATE_SUB(NOW(), INTERVAL 2 DAY)),
    ('admin', 'room', 'Room B', 'Show on website: off → on', DATE_SUB(NOW(), INTERVAL 1 DAY));
