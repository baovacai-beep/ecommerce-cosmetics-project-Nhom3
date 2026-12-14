-- ============================================================================
-- BAKEMATE MIGRATION: FINAL FUNCTIONAL POLISH — CONTACT MESSAGES (2-WAY CHAT)
-- Muc dich: Bo sung dung 1 bang `contact_messages` (da duoc Owner phe duyet)
--           de luu tru lich su hoi thoai hai chieu giua Khach hang da dang nhap
--           va Nhan vien/Quan tri vien, tach biet hoan toan voi `contacts.staff_reply`
--           (ghi chu noi bo, KHONG tu dong cong khai cho khach hang).
-- Dong bo schema: Nang tong so bang chuan hoa 3NF tu 33 bang len 34 bang
--                 (khop database/bakemate_schema.sql, bakemate_hosting.sql & SQLite).
-- Luu y: Migration chi bo sung (additive, idempotent), khong xoa/sua du lieu cu.
--        Chi chay kiem thu tren CSDL QA co lap truoc khi trien khai chinh thuc.
-- ============================================================================

SET NAMES utf8mb4;

CREATE TABLE IF NOT EXISTS contact_messages (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    contact_id INT UNSIGNED NOT NULL,
    sender_user_id INT UNSIGNED NULL,
    sender_role ENUM('customer', 'staff', 'admin') NOT NULL,
    sender_name VARCHAR(120) NOT NULL,
    message TEXT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_cmsg_contact_id (contact_id, id),
    INDEX idx_cmsg_sender_user (sender_user_id),
    CONSTRAINT fk_cmsg_contact FOREIGN KEY (contact_id) REFERENCES contacts(id) ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT fk_cmsg_sender FOREIGN KEY (sender_user_id) REFERENCES users(id) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
