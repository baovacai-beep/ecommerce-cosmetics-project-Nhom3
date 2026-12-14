-- ============================================================================
-- BAKEMATE - MIGRATION PATCH: ADMIN & STAFF V2 (ADDITIVE & IDEMPOTENT)
-- Bo sung 2 bang con thieu (payment_transactions, site_settings) cho cac DB
-- da chay ban bakemate_hosting.sql hoac 2026_12_admin_staff_v2.sql truoc do.
-- Khong xoa du lieu, an toan khi chay lap lai.
-- ============================================================================

SET NAMES utf8mb4;

CREATE TABLE IF NOT EXISTS payment_transactions (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    order_id INT UNSIGNED NOT NULL,
    gateway VARCHAR(30) NOT NULL,
    external_tx_id VARCHAR(120) NOT NULL UNIQUE,
    amount INT UNSIGNED NOT NULL DEFAULT 0,
    description VARCHAR(500) NULL,
    raw_payload TEXT NULL,
    paid_at DATETIME NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_ptx_order FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS site_settings (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    setting_key VARCHAR(100) NOT NULL UNIQUE,
    setting_value TEXT NULL,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
