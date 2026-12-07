-- ============================================================================
-- BAKEMATE MIGRATION: ADMIN & STAFF V2 UPGRADE
-- Muc dich: Bo sung cac cot va bang ho tro SKU bien the, lich su xu ly don hang,
--           nhat ky dieu chinh ton kho, thoi gian chuan bi cong thuc,
--           dung cu cong thuc khong bat buoc lien ket SP & nguoi xu ly lien he.
-- Luu y: Migration KHONG xoa du lieu cu va GIU NGUYEN cot users.is_super_admin
--        de tuong thich nguoc trong giai doan chuyen doi.
-- Chi chay mot lan tren schema cu, sau khi sao luu va dung ghi vao CSDL.
-- MySQL/MariaDB commit tung lenh DDL. Dung ngay khi gap loi, khong chay voi --force.
-- ============================================================================

SET NAMES utf8mb4;

-- 1. Bo sung cot SKU cho bang product_variants (cho phep NULL de khong loi du lieu cu)
ALTER TABLE product_variants
    ADD COLUMN sku VARCHAR(64) NULL AFTER option_index,
    ADD UNIQUE KEY uk_variant_sku (sku);

-- 2. Bo sung thoi gian chuan bi cho cong thuc
ALTER TABLE recipes
    ADD COLUMN prep_minutes SMALLINT UNSIGNED NOT NULL DEFAULT 15 AFTER bake_minutes;

-- 3. Cho phep recipe_tools khong bat buoc gan product_id & bo sung so luong dung cu
ALTER TABLE recipe_tools
    DROP FOREIGN KEY fk_rtool_prod;

ALTER TABLE recipe_tools
    MODIFY COLUMN product_id INT UNSIGNED NULL,
    ADD COLUMN quantity SMALLINT UNSIGNED NOT NULL DEFAULT 1 AFTER product_id,
    ADD CONSTRAINT fk_rtool_prod FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE SET NULL ON UPDATE CASCADE;

-- 4. Bo sung nguoi xu ly va thoi gian xu ly cho bang contacts
ALTER TABLE contacts
    ADD COLUMN handled_by INT UNSIGNED NULL AFTER staff_reply,
    ADD COLUMN handled_at DATETIME NULL AFTER handled_by,
    ADD CONSTRAINT fk_cnt_handler FOREIGN KEY (handled_by) REFERENCES users(id) ON DELETE SET NULL ON UPDATE CASCADE;

-- 5. Bang lich su xu ly don hang
CREATE TABLE IF NOT EXISTS order_status_logs (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    order_id INT UNSIGNED NOT NULL,
    from_status VARCHAR(30) NULL,
    to_status VARCHAR(30) NOT NULL,
    note VARCHAR(500) NULL,
    actor_id INT UNSIGNED NULL,
    actor_name VARCHAR(120) NULL,
    actor_role VARCHAR(30) NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_osl_order (order_id),
    CONSTRAINT fk_osl_order FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT fk_osl_actor FOREIGN KEY (actor_id) REFERENCES users(id) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 6. Bang nhat ky dieu chinh ton kho theo bien the
CREATE TABLE IF NOT EXISTS stock_adjustments (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    product_id INT UNSIGNED NOT NULL,
    variant_id INT UNSIGNED NULL,
    option_index TINYINT UNSIGNED NOT NULL DEFAULT 0,
    old_qty INT UNSIGNED NOT NULL DEFAULT 0,
    new_qty INT UNSIGNED NOT NULL DEFAULT 0,
    note VARCHAR(500) NULL,
    adjusted_by INT UNSIGNED NULL,
    adjusted_by_name VARCHAR(120) NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_sa_product (product_id),
    CONSTRAINT fk_sa_product FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT fk_sa_variant FOREIGN KEY (variant_id) REFERENCES product_variants(id) ON DELETE SET NULL ON UPDATE CASCADE,
    CONSTRAINT fk_sa_actor FOREIGN KEY (adjusted_by) REFERENCES users(id) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
