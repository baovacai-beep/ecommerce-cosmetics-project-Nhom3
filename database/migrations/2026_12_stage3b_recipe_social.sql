-- ============================================================================
-- BAKEMATE MIGRATION: STAGE 3B RECIPE FAVORITES & RECIPE REVIEWS
-- Muc dich: Bo sung 2 bang recipe_favorites va recipe_reviews da duoc Owner
--           phe duyet de hoan thien luu cong thuc yeu thich va danh gia/chia
--           se trai nghiem cong thuc luu tru truc tiep tren CSDL.
-- Dong bo schema: Nang tong so bang chuan hoa 3NF tu 31 bang len 33 bang
--                 (khop database/bakemate_schema.sql, bakemate_hosting.sql & SQLite).
-- Luu y: Khong xoa/sua du lieu cu, khong them cot anh buoc lam (chua can thiet).
--        Chi chay tren CSDL QA co lap truoc khi trien khai chinh thuc.
-- ============================================================================

SET NAMES utf8mb4;

CREATE TABLE IF NOT EXISTS recipe_favorites (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id INT UNSIGNED NOT NULL,
    recipe_id INT UNSIGNED NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uk_rfav_user_recipe (user_id, recipe_id),
    INDEX idx_rfav_recipe (recipe_id),
    CONSTRAINT fk_rfav_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT fk_rfav_recipe FOREIGN KEY (recipe_id) REFERENCES recipes(id) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS recipe_reviews (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    recipe_id INT UNSIGNED NOT NULL,
    user_id INT UNSIGNED NULL,
    reviewer_name VARCHAR(120) NOT NULL,
    rating DECIMAL(2,1) NOT NULL DEFAULT 5.0,
    comment TEXT NOT NULL,
    image_path VARCHAR(255) NULL,
    status ENUM('approved', 'hidden') NOT NULL DEFAULT 'approved',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_rrev_recipe_status (recipe_id, status),
    INDEX idx_rrev_user (user_id),
    CONSTRAINT fk_rrev_recipe FOREIGN KEY (recipe_id) REFERENCES recipes(id) ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT fk_rrev_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
