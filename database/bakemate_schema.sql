-- ============================================================================
-- BAKEMATE E-COMMERCE SYSTEM DATABASE SCHEMA (3NF) & SEED DATA
-- Project: BakeMate (bakemate-ecommerce-project)
-- Module: Feature Database 3NF & Seed Data (feature/database-3nf-seed)
-- Author: Tran Thi Bao Ngoc (Bao Ngoc - Admin / Data Lead)
-- Engine: MySQL 8.0+ / MariaDB 10.4+ | Charset: utf8mb4 | Collation: utf8mb4_unicode_ci
-- Specification:
--   - 34 Normalized Tables (3NF - Third Normal Form)
--   - 2 Stored Procedures with Transaction Locking (`sp_adjust_variant_stock`, `sp_cancel_order_restore_stock`)
--   - Full Seed Data: 45 Products, 108 Variants, 8 Recipes, 8 Blog Posts, 4 Seed Users, 2 Coupons
--   - WARNING: Contains DROP TABLE IF EXISTS. Import ONLY into a dedicated local DB, never into production/Hosting.
-- ============================================================================

CREATE DATABASE IF NOT EXISTS db_bakemate CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE db_bakemate;

SET NAMES utf8mb4;
SET time_zone = '+07:00';
SET FOREIGN_KEY_CHECKS = 0;

DROP TABLE IF EXISTS site_settings;
DROP TABLE IF EXISTS stock_adjustments;
DROP TABLE IF EXISTS order_status_logs;
DROP TABLE IF EXISTS payment_transactions;
DROP TABLE IF EXISTS order_cancel_requests;
DROP TABLE IF EXISTS order_items;
DROP TABLE IF EXISTS orders;
DROP TABLE IF EXISTS cart_items;
DROP TABLE IF EXISTS coupons;
DROP TABLE IF EXISTS wishlist_items;
DROP TABLE IF EXISTS recipe_reviews;
DROP TABLE IF EXISTS recipe_favorites;
DROP TABLE IF EXISTS user_pantry;
DROP TABLE IF EXISTS recipe_tools;
DROP TABLE IF EXISTS recipe_ingredients;
DROP TABLE IF EXISTS recipe_tips;
DROP TABLE IF EXISTS recipe_steps;
DROP TABLE IF EXISTS recipes;
DROP TABLE IF EXISTS product_reviews;
DROP TABLE IF EXISTS product_specs;
DROP TABLE IF EXISTS product_images;
DROP TABLE IF EXISTS product_variants;
DROP TABLE IF EXISTS product_subcategories;
DROP TABLE IF EXISTS products;
DROP TABLE IF EXISTS brands;
DROP TABLE IF EXISTS subcategories;
DROP TABLE IF EXISTS categories;
DROP TABLE IF EXISTS blog_posts;
DROP TABLE IF EXISTS contact_messages;
DROP TABLE IF EXISTS contacts;
DROP TABLE IF EXISTS security_logs;
DROP TABLE IF EXISTS otp_tokens;
DROP TABLE IF EXISTS user_addresses;
DROP TABLE IF EXISTS users;

CREATE TABLE users (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    full_name VARCHAR(120) NOT NULL,
    email VARCHAR(160) NOT NULL UNIQUE,
    phone VARCHAR(20) NULL,
    password_hash VARCHAR(255) NOT NULL,
    role ENUM('customer', 'staff', 'admin') NOT NULL DEFAULT 'customer',
    token_version INT UNSIGNED NOT NULL DEFAULT 1,
    failed_attempts TINYINT UNSIGNED NOT NULL DEFAULT 0,
    lock_until DATETIME NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE user_addresses (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id INT UNSIGNED NOT NULL,
    recipient_name VARCHAR(120) NOT NULL,
    phone VARCHAR(20) NOT NULL,
    province VARCHAR(100) NOT NULL,
    district VARCHAR(100) NOT NULL,
    ward VARCHAR(100) NOT NULL,
    street_address VARCHAR(255) NOT NULL,
    zone_type ENUM('hcm', 'province') NOT NULL DEFAULT 'hcm',
    is_default TINYINT(1) NOT NULL DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_addr_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE otp_tokens (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    email VARCHAR(160) NOT NULL,
    otp_hash VARCHAR(255) NOT NULL,
    purpose VARCHAR(40) NOT NULL DEFAULT 'forgot_password',
    expires_at DATETIME NOT NULL,
    cooldown_until DATETIME NOT NULL,
    attempts TINYINT UNSIGNED NOT NULL DEFAULT 0,
    is_used TINYINT(1) NOT NULL DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_otp_email (email)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE security_logs (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id INT UNSIGNED NULL,
    email VARCHAR(160) NULL,
    event_type VARCHAR(60) NOT NULL DEFAULT 'auth_alert',
    ip_address VARCHAR(64) NULL,
    user_agent VARCHAR(255) NULL,
    detail VARCHAR(500) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_seclog_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE categories (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL UNIQUE,
    slug VARCHAR(120) NOT NULL UNIQUE,
    description VARCHAR(255) NULL,
    image_path VARCHAR(255) NULL,
    sort_order INT UNSIGNED NOT NULL DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE subcategories (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    category_id INT UNSIGNED NOT NULL,
    name VARCHAR(120) NOT NULL UNIQUE,
    slug VARCHAR(140) NOT NULL UNIQUE,
    sort_order INT UNSIGNED NOT NULL DEFAULT 1,
    CONSTRAINT fk_subcat_cat FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE brands (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL UNIQUE,
    slug VARCHAR(120) NOT NULL UNIQUE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE products (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    slug VARCHAR(180) NOT NULL UNIQUE,
    name VARCHAR(200) NOT NULL,
    category_id INT UNSIGNED NOT NULL,
    brand_id INT UNSIGNED NOT NULL,
    packaging_label VARCHAR(120) NOT NULL DEFAULT 'Tiêu chuẩn',
    description TEXT NOT NULL,
    origin VARCHAR(100) NOT NULL DEFAULT 'Việt Nam',
    rating_avg DECIMAL(3,2) NOT NULL DEFAULT 4.80,
    review_count INT UNSIGNED NOT NULL DEFAULT 0,
    sold_count_label VARCHAR(50) NOT NULL DEFAULT 'Mới lên kệ',
    unit_label VARCHAR(40) NOT NULL DEFAULT 'sản phẩm',
    is_perishable TINYINT(1) NOT NULL DEFAULT 0,
    stock_status ENUM('in_stock', 'out_of_stock', 'coming_soon') NOT NULL DEFAULT 'in_stock',
    is_featured TINYINT(1) NOT NULL DEFAULT 0,
    is_new TINYINT(1) NOT NULL DEFAULT 0,
    on_sale TINYINT(1) NOT NULL DEFAULT 0,
    is_hidden TINYINT(1) NOT NULL DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_prod_cat FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT fk_prod_brand FOREIGN KEY (brand_id) REFERENCES brands(id) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE product_subcategories (
    product_id INT UNSIGNED NOT NULL,
    subcategory_id INT UNSIGNED NOT NULL,
    PRIMARY KEY (product_id, subcategory_id),
    CONSTRAINT fk_psub_prod FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT fk_psub_sub FOREIGN KEY (subcategory_id) REFERENCES subcategories(id) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE product_variants (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    product_id INT UNSIGNED NOT NULL,
    option_index TINYINT UNSIGNED NOT NULL DEFAULT 0,
    sku VARCHAR(64) NULL,
    short_label VARCHAR(120) NOT NULL,
    unit_amount DECIMAL(10,2) NOT NULL DEFAULT 1.00,
    unit_type VARCHAR(30) NOT NULL DEFAULT 'sản phẩm',
    price INT UNSIGNED NOT NULL,
    old_price INT UNSIGNED NOT NULL,
    stock_qty INT UNSIGNED NOT NULL DEFAULT 50,
    is_default TINYINT(1) NOT NULL DEFAULT 0,
    UNIQUE KEY uk_prod_opt (product_id, option_index),
    UNIQUE KEY uk_variant_sku (sku),
    CONSTRAINT fk_var_prod FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE product_images (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    product_id INT UNSIGNED NOT NULL,
    image_path VARCHAR(255) NOT NULL,
    sort_order TINYINT UNSIGNED NOT NULL DEFAULT 1,
    CONSTRAINT fk_img_prod FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE product_specs (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    product_id INT UNSIGNED NOT NULL,
    spec_key VARCHAR(120) NOT NULL,
    spec_value VARCHAR(500) NOT NULL,
    sort_order TINYINT UNSIGNED NOT NULL DEFAULT 1,
    CONSTRAINT fk_spec_prod FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE product_reviews (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    product_id INT UNSIGNED NOT NULL,
    user_id INT UNSIGNED NULL,
    reviewer_name VARCHAR(120) NOT NULL,
    rating DECIMAL(2,1) NOT NULL DEFAULT 5.0,
    comment TEXT NOT NULL,
    image_path VARCHAR(255) NULL,
    status ENUM('approved', 'hidden') NOT NULL DEFAULT 'approved',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_rev_prod FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT fk_rev_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE recipes (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    slug VARCHAR(120) NOT NULL UNIQUE,
    code VARCHAR(40) NOT NULL,
    title VARCHAR(200) NOT NULL,
    subtitle VARCHAR(500) NOT NULL,
    category VARCHAR(80) NOT NULL,
    tags_json TEXT NOT NULL,
    rating_avg DECIMAL(3,2) NOT NULL DEFAULT 4.80,
    bake_minutes SMALLINT UNSIGNED NOT NULL DEFAULT 30,
    prep_minutes SMALLINT UNSIGNED NOT NULL DEFAULT 15,
    time_label VARCHAR(60) NOT NULL,
    difficulty VARCHAR(50) NOT NULL,
    default_servings SMALLINT UNSIGNED NOT NULL DEFAULT 4,
    servings_unit VARCHAR(100) NOT NULL,
    yield_label VARCHAR(120) NULL,
    people_label VARCHAR(50) NULL,
    image_path VARCHAR(255) NOT NULL,
    author VARCHAR(120) NOT NULL,
    is_published TINYINT(1) NOT NULL DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE recipe_steps (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    recipe_id INT UNSIGNED NOT NULL,
    step_order TINYINT UNSIGNED NOT NULL,
    instruction TEXT NOT NULL,
    CONSTRAINT fk_step_recipe FOREIGN KEY (recipe_id) REFERENCES recipes(id) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE recipe_tips (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    recipe_id INT UNSIGNED NOT NULL,
    tip_order TINYINT UNSIGNED NOT NULL,
    tip_text TEXT NOT NULL,
    CONSTRAINT fk_tip_recipe FOREIGN KEY (recipe_id) REFERENCES recipes(id) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE recipe_ingredients (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    recipe_id INT UNSIGNED NOT NULL,
    sort_order TINYINT UNSIGNED NOT NULL DEFAULT 1,
    name VARCHAR(180) NOT NULL,
    base_amount DECIMAL(10,2) NOT NULL,
    unit VARCHAR(40) NOT NULL,
    product_id INT UNSIGNED NULL,
    variant_option_index TINYINT UNSIGNED NOT NULL DEFAULT 0,
    package_amount DECIMAL(10,2) NOT NULL DEFAULT 0,
    note VARCHAR(255) NULL,
    CONSTRAINT fk_ring_recipe FOREIGN KEY (recipe_id) REFERENCES recipes(id) ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT fk_ring_prod FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE recipe_tools (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    recipe_id INT UNSIGNED NOT NULL,
    sort_order TINYINT UNSIGNED NOT NULL DEFAULT 1,
    name VARCHAR(180) NOT NULL,
    product_id INT UNSIGNED NULL,
    quantity SMALLINT UNSIGNED NOT NULL DEFAULT 1,
    variant_option_index TINYINT UNSIGNED NOT NULL DEFAULT 0,
    description VARCHAR(255) NULL,
    CONSTRAINT fk_rtool_recipe FOREIGN KEY (recipe_id) REFERENCES recipes(id) ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT fk_rtool_prod FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE user_pantry (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id INT UNSIGNED NOT NULL,
    recipe_id INT UNSIGNED NOT NULL,
    ingredient_key VARCHAR(120) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uk_pantry_user_rec_key (user_id, recipe_id, ingredient_key),
    CONSTRAINT fk_pantry_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT fk_pantry_recipe FOREIGN KEY (recipe_id) REFERENCES recipes(id) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE recipe_favorites (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id INT UNSIGNED NOT NULL,
    recipe_id INT UNSIGNED NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uk_rfav_user_recipe (user_id, recipe_id),
    INDEX idx_rfav_recipe (recipe_id),
    CONSTRAINT fk_rfav_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT fk_rfav_recipe FOREIGN KEY (recipe_id) REFERENCES recipes(id) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE recipe_reviews (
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

CREATE TABLE wishlist_items (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id INT UNSIGNED NOT NULL,
    product_id INT UNSIGNED NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uk_wish_user_prod (user_id, product_id),
    CONSTRAINT fk_wish_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT fk_wish_prod FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE coupons (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    code VARCHAR(40) NOT NULL UNIQUE,
    discount_scope ENUM('product', 'shipping') NOT NULL DEFAULT 'product',
    discount_type ENUM('percent', 'fixed') NOT NULL DEFAULT 'percent',
    discount_value INT UNSIGNED NOT NULL DEFAULT 0,
    min_subtotal INT UNSIGNED NOT NULL DEFAULT 0,
    usage_limit INT UNSIGNED NOT NULL DEFAULT 1000,
    used_count INT UNSIGNED NOT NULL DEFAULT 0,
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    expired_at DATETIME NULL,
    description VARCHAR(255) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE cart_items (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id INT UNSIGNED NOT NULL,
    product_id INT UNSIGNED NOT NULL,
    option_index TINYINT UNSIGNED NOT NULL DEFAULT 0,
    quantity INT UNSIGNED NOT NULL DEFAULT 1,
    recipe_group_id VARCHAR(120) NULL,
    is_selected TINYINT(1) NOT NULL DEFAULT 1,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY uk_cart_item (user_id, product_id, option_index, recipe_group_id),
    CONSTRAINT fk_cart_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT fk_cart_prod FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE orders (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    order_code VARCHAR(30) NOT NULL UNIQUE,
    user_id INT UNSIGNED NULL,
    customer_name VARCHAR(120) NOT NULL,
    customer_phone VARCHAR(20) NOT NULL,
    customer_email VARCHAR(160) NULL,
    province VARCHAR(100) NOT NULL,
    district VARCHAR(100) NOT NULL,
    ward VARCHAR(100) NOT NULL,
    street_address VARCHAR(255) NOT NULL,
    zone_type ENUM('hcm', 'province') NOT NULL DEFAULT 'hcm',
    shipping_method VARCHAR(40) NOT NULL DEFAULT 'fast',
    shipping_method_label VARCHAR(120) NOT NULL DEFAULT 'Giao hàng nhanh',
    shipping_fee INT UNSIGNED NOT NULL DEFAULT 25000,
    payment_method ENUM('cod', 'vietqr', 'ewallet') NOT NULL DEFAULT 'cod',
    ewallet_provider VARCHAR(40) NULL,
    payment_status ENUM('unpaid', 'pending_verify', 'paid') NOT NULL DEFAULT 'unpaid',
    product_coupon_code VARCHAR(40) NULL,
    shipping_coupon_code VARCHAR(40) NULL,
    subtotal INT UNSIGNED NOT NULL DEFAULT 0,
    discount_product INT UNSIGNED NOT NULL DEFAULT 0,
    discount_shipping INT UNSIGNED NOT NULL DEFAULT 0,
    total_amount INT UNSIGNED NOT NULL DEFAULT 0,
    note VARCHAR(500) NULL,
    status ENUM('pending', 'preparing', 'shipping', 'completed', 'cancelled') NOT NULL DEFAULT 'pending',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_ord_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE order_items (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    order_id INT UNSIGNED NOT NULL,
    product_id INT UNSIGNED NULL,
    product_name VARCHAR(200) NOT NULL,
    variant_label VARCHAR(120) NOT NULL,
    option_index TINYINT UNSIGNED NOT NULL DEFAULT 0,
    unit_price INT UNSIGNED NOT NULL,
    quantity INT UNSIGNED NOT NULL,
    line_total INT UNSIGNED NOT NULL,
    recipe_group_id VARCHAR(120) NULL,
    is_perishable TINYINT(1) NOT NULL DEFAULT 0,
    CONSTRAINT fk_oi_order FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT fk_oi_prod FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE order_cancel_requests (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    order_id INT UNSIGNED NOT NULL,
    user_id INT UNSIGNED NULL,
    reason VARCHAR(500) NOT NULL,
    status ENUM('pending', 'approved', 'rejected') NOT NULL DEFAULT 'pending',
    admin_note VARCHAR(500) NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_ocr_order FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT fk_ocr_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE payment_transactions (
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

CREATE TABLE blog_posts (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    slug VARCHAR(140) NOT NULL UNIQUE,
    recipe_slug VARCHAR(120) NULL,
    title VARCHAR(240) NOT NULL,
    category VARCHAR(100) NOT NULL,
    display_mode VARCHAR(40) NOT NULL DEFAULT 'CÔNG THỨC + GIỎ',
    read_time VARCHAR(60) NOT NULL,
    difficulty VARCHAR(40) NOT NULL,
    author VARCHAR(120) NOT NULL,
    published_at_label VARCHAR(40) NOT NULL,
    image_path VARCHAR(255) NOT NULL,
    gallery_json LONGTEXT NULL,
    keywords_text VARCHAR(255) NULL,
    excerpt TEXT NOT NULL,
    steps_json LONGTEXT NOT NULL,
    content_json LONGTEXT NULL,
    video_url VARCHAR(255) NULL,
    video_title VARCHAR(255) NULL,
    is_published TINYINT(1) NOT NULL DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE contacts (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id INT UNSIGNED NULL,
    full_name VARCHAR(120) NOT NULL,
    email VARCHAR(160) NOT NULL,
    phone VARCHAR(20) NULL,
    topic VARCHAR(120) NOT NULL,
    message TEXT NOT NULL,
    status ENUM('new', 'in_progress', 'resolved') NOT NULL DEFAULT 'new',
    staff_reply TEXT NULL,
    handled_by INT UNSIGNED NULL,
    handled_at DATETIME NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_cnt_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL ON UPDATE CASCADE,
    CONSTRAINT fk_cnt_handler FOREIGN KEY (handled_by) REFERENCES users(id) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE contact_messages (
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

CREATE TABLE order_status_logs (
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

CREATE TABLE stock_adjustments (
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

CREATE TABLE site_settings (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    setting_key VARCHAR(100) NOT NULL UNIQUE,
    setting_value TEXT NULL,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO users (id, full_name, email, phone, password_hash, role, token_version) VALUES
  (1, 'Gia Bảo (Admin)', 'superadmin@bakemate.vn', '0901000001', '$2y$10$z2EKPLZ26fdG/V8lkYJUxePANoCCwRLwfKECF7/uzSwVOKyWSCtl2', 'admin', 1),
  (2, 'Bảo Ngọc (Admin)', 'admin@bakemate.vn', '0901000002', '$2y$10$LpykM.Q2y4yieTjB3/Eg0.gjHS7/ZeIjEfmV1ZnBRP.XnLC6BoT1m', 'admin', 1),
  (3, 'Minh Thư (Nhân viên)', 'staff@bakemate.vn', '0901000003', '$2y$10$rhr22H41caiGhzRk6/mBz.YAqUPllFUfnOCAfb5i7bbMH.XzybfBG', 'staff', 1),
  (4, 'Nguyễn Thương (Khách hàng)', 'khachhang@bakemate.vn', '0909123456', '$2y$10$6GPr4qxJ9cmjlwWGToS2re97PwbV.0aGko.MhDogiWY3gr6YepvkW', 'customer', 1);

INSERT INTO user_addresses (user_id, recipient_name, phone, province, district, ward, street_address, zone_type, is_default) VALUES
  (4, 'Nguyễn Thương', '0909123456', 'TP. Hồ Chí Minh', 'Quận 3', 'Phường Võ Thị Sáu', '59C Nguyễn Đình Chiểu', 'hcm', 1);

INSERT INTO categories (id, name, slug, description, image_path, sort_order) VALUES
  (1, 'Nguyên liệu', 'nguyen-lieu', 'Nguyên liệu chọn lọc chuẩn hàm lượng protein, bơ sữa nhập khẩu.', 'images/categories/baking-ingredients.webp', 1),
  (2, 'Dụng cụ', 'dung-cu', 'Cân điện tử, nhiệt kế, phới lồng và khuôn nướng chính xác.', 'images/categories/baking-tools.webp', 2),
  (3, 'Phụ kiện & Đóng gói', 'phu-kien-dong-goi', 'Hộp bánh mica, túi bắt kem, đui inox và cup giấy.', 'images/categories/baking-accessories.jfif', 3);

INSERT INTO subcategories (id, category_id, name, slug, sort_order) VALUES
  (1, 1, 'Bột và nguyên liệu khô', 'bot-va-nguyen-lieu-kho', 1),
  (2, 1, 'Chocolate và tạo vị', 'chocolate-va-tao-vi', 2),
  (3, 1, 'Bơ, sữa và kem', 'bo-sua-va-kem', 3),
  (4, 1, 'Nguyên liệu tạo cấu trúc', 'nguyen-lieu-tao-cau-truc', 4),
  (5, 2, 'Khuôn bánh', 'khuon-banh', 5),
  (6, 2, 'Dụng cụ cân, đong', 'dung-cu-can-dong', 6),
  (7, 2, 'Dụng cụ trộn', 'dung-cu-tron', 7),
  (8, 2, 'Dụng cụ trang trí', 'dung-cu-trang-tri', 8),
  (9, 3, 'Hộp và túi đựng bánh', 'hop-va-tui-dung-banh', 9),
  (10, 3, 'Đế và khay bánh', 'de-va-khay-banh', 10),
  (11, 3, 'Trang trí bánh', 'trang-tri-banh', 11);

INSERT INTO brands (id, name, slug) VALUES
  (1, 'Baker\'s Choice', 'baker-s-choice'),
  (2, 'Meizan', 'meizan'),
  (3, 'Hershey\'s', 'hershey-s'),
  (4, 'Izumi', 'izumi'),
  (5, 'Anchor', 'anchor'),
  (6, 'BakeMate', 'bakemate'),
  (7, 'Biên Hòa', 'bien-hoa'),
  (8, 'BakeMate Fresh', 'bakemate-fresh'),
  (9, '365 Whole Foods Market', '365-whole-foods-market'),
  (10, 'Vinamilk', 'vinamilk'),
  (11, 'Ewald', 'ewald'),
  (12, 'Arm & Hammer', 'arm-and-hammer'),
  (13, 'Mauripan', 'mauripan'),
  (14, 'Philips', 'philips'),
  (15, 'Sanneng', 'sanneng'),
  (16, 'Silikomart', 'silikomart');

INSERT INTO products (id, slug, name, category_id, brand_id, packaging_label, description, origin, rating_avg, review_count, sold_count_label, unit_label, is_perishable, stock_status, is_featured, is_new, on_sale, is_hidden) VALUES
  (1, 'bot-mi-baker-s-choice-so-8-1', 'Bột mì Baker\'s Choice số 8', 1, 1, 'Gói 1kg', 'Bột mì số 8 có hàm lượng protein thấp (8-9%), thích hợp làm bánh bông lan, cupcake, muffin và các loại bánh mềm xốp.', 'Việt Nam', '4.80', 124, '1.8k', 'gói', 0, 'in_stock', 1, 0, 1, 0),
  (2, 'bot-mi-baker-s-choice-so-11-2', 'Bột mì Baker\'s Choice số 11', 1, 1, 'Gói 1kg', 'Bột mì số 11 giàu protein phù hợp làm bánh mì hoa cúc, baguette và các loại bánh cần kết cấu dai, đàn hồi.', 'Việt Nam', '4.70', 86, '1.2k', 'gói', 0, 'in_stock', 1, 0, 1, 0),
  (3, 'bot-mi-da-dung-meizan-3', 'Bột mì đa dụng Meizan', 1, 2, 'Gói 1kg', 'Bột mì đa dụng tiện lợi có thể sử dụng linh hoạt cho bánh quy bơ, muffin, pancake và chế biến thực phẩm.', 'Việt Nam', '4.90', 185, '1.5k', 'gói', 0, 'in_stock', 1, 0, 1, 0),
  (4, 'bot-cacao-nguyen-chat-hershey-s-4', 'Bột cacao nguyên chất Hershey\'s', 1, 3, 'Hộp 100g', 'Bột cacao nguyên chất không đường dùng tạo hương vị chocolate đậm đà cho brownie, bánh quy và mousse.', 'Mỹ', '4.90', 98, '1.1k', 'hộp', 0, 'in_stock', 1, 1, 1, 0),
  (5, 'bot-matcha-lam-banh-5', 'Bột Matcha', 1, 9, 'Gói 100g', 'Bột matcha trà xanh nghiền mịn dùng làm cupcake, chiffon, tiramisu và các món tráng miệng chuẩn vị Nhật.', 'Nhật Bản', '4.80', 74, '680', 'gói', 0, 'in_stock', 1, 1, 1, 0),
  (6, 'whipping-cream-anchor-6', 'Whipping Cream Anchor', 1, 5, 'Hộp 250ml', 'Kem tươi béo mịn 35.1% dùng để đánh bông, chà láng trang trí bánh kem, làm mousse và panna cotta.', 'New Zealand', '4.80', 156, '1.9k', 'hộp', 1, 'in_stock', 0, 0, 1, 0),
  (7, 'can-dien-tu-nha-bep-7', 'Cân điện tử nhà bếp', 2, 6, 'Mẫu 5kg / 1g', 'Cân điện tử độ chia 1g hỗ trợ cân đo chính xác bột, đường, bơ và định lượng chuẩn theo từng công thức bánh.', 'Nhập khẩu', '4.80', 112, '920', 'cái', 0, 'in_stock', 1, 0, 0, 0),
  (8, 'ca-dong-nguyen-lieu-8', 'Ca đong nguyên liệu', 2, 6, 'Ca 500ml', 'Ca đong nhựa nguyên sinh có vạch chia ml và cup rõ nét giúp đo lường nước, sữa và nguyên liệu lỏng.', 'Việt Nam', '4.70', 64, '780', 'cái', 0, 'in_stock', 0, 0, 0, 0),
  (9, 'thia-dong-dinh-luong-9', 'Thìa đong định lượng', 2, 6, 'Bộ 5 thìa', 'Bộ 5 thìa đong tsp/tbsp hỗ trợ định lượng chuẩn các nguyên liệu nhỏ như bột nở, baking soda, muối và vani.', 'Nhập khẩu', '4.80', 79, '1.0k', 'bộ', 0, 'in_stock', 0, 1, 0, 0),
  (10, 'nhiet-ke-dien-tu-nha-bep-10', 'Nhiệt kế điện tử nhà bếp', 2, 6, 'Đầu dò tiêu chuẩn', 'Nhiệt kế đầu dò inox hỗ trợ kiểm tra nhiệt độ đường thắng caramel, nước kích men nở và socola đun chảy.', 'Nhập khẩu', '4.70', 49, '540', 'cái', 0, 'in_stock', 0, 1, 1, 0),
  (11, 'tui-bat-kem-dung-mot-lan-11', 'Túi bắt kem dùng một lần', 3, 6, 'Túi 50 cái', 'Túi bắt kem nhựa PE dày vân nhám chống trượt hỗ trợ tạo hình su kem, trang trí bánh kem và cupcake.', 'Việt Nam', '4.90', 88, '1.4k', 'gói', 0, 'in_stock', 0, 0, 0, 0),
  (12, 'bo-lat-anchor-227g-12', 'Bơ lạt Anchor', 1, 5, 'Khối chuẩn', 'Bơ lạt nhập khẩu New Zealand làm từ sữa bò tươi tự nhiên, mang lại hương thơm béo ngậy cho bánh quy và bánh mì hoa cúc.', 'New Zealand', '3.50', 214, '2.3k', 'khối', 1, 'in_stock', 1, 0, 1, 0),
  (13, 'duong-tinh-luyen-bien-hoa-1kg-13', 'Đường tinh luyện Biên Hòa', 1, 7, 'Túi 1kg', 'Đường cát trắng tinh luyện hạt mịn dễ tan khi đánh cùng trứng và bơ, phù hợp cho mọi loại bánh ngọt.', 'Việt Nam', '4.80', 142, '2.1k', 'túi', 0, 'in_stock', 0, 0, 0, 0),
  (14, 'cream-of-tartar-baker-s-100g-14', 'Bột làm bánh Tartar', 1, 1, 'Hộp 100g', 'Bột ổn định lòng trắng trứng giúp bọt khí bền vững khi đánh bông làm bánh bông lan chiffon và meringue.', 'Nhập khẩu', '4.90', 68, '890', 'hộp', 0, 'in_stock', 0, 0, 1, 0),
  (15, 'trung-ga-tuoi-chuan-vi-vi-10-qua-15', 'Trứng gà', 1, 8, 'Vỉ 10 quả', 'Vỉ 10 trứng gà tươi chọn lọc kích cỡ đồng đều (55-60g/quả), lòng đỏ sánh đậm giúp bánh lên màu vàng ươm.', 'Việt Nam', '4.90', 173, '2.4k', 'vỉ', 1, 'in_stock', 0, 0, 0, 0),
  (16, 'phoi-long-danh-trung-inox-16', 'Phới lồng đánh trứng Inox', 2, 6, 'Cỡ 25cm', 'Phới lồng thép không gỉ tay cầm gỗ chắc chắn giúp đánh bông lòng đỏ, trộn đều hỗn hợp bột và sốt kem mịn mượt.', 'Nhập khẩu', '4.80', 62, '740', 'cái', 0, 'in_stock', 0, 0, 1, 0),
  (17, 'khuon-banh-bong-lan-tron-chong-dinh-20cm-17', 'Khuôn bánh bông lan tròn chống dính', 2, 6, 'Đường kính 20cm', 'Khuôn đế rời đường kính 20cm truyền nhiệt đều và phủ chống dính an toàn, giúp tách bánh bông lan dễ dàng.', 'Nhập khẩu', '4.90', 105, '980', 'cái', 0, 'in_stock', 1, 1, 1, 0),
  (18, 'giay-nen-nuong-banh-chong-dinh-cuon-5m-18', 'Giấy nến nướng bánh chống dính', 3, 6, 'Cuộn 5m × 30cm', 'Giấy nến phủ silicone chống dính 2 mặt chịu nhiệt tới 230°C, giúp lót khay nướng cookie và khuôn bánh sạch sẽ.', 'Việt Nam', '4.80', 132, '1.7k', 'cuộn', 0, 'in_stock', 0, 0, 0, 0),
  (19, 'cup-giay-nuong-banh-cupcake-50-cai-19', 'Cup giấy nướng bánh Cupcake', 3, 6, 'Lốc 50 cup', 'Bộ 50 cup giấy xếp ly dày dặn chống thấm dầu, giữ phom bánh cupcake và muffin đứng đẹp trong lò nướng.', 'Việt Nam', '4.90', 118, '1.6k', 'lốc', 0, 'in_stock', 0, 1, 0, 0),
  (20, 'bo-dui-bat-kem-inox-12-dau-20', 'Bộ đui bắt kem Inox', 3, 6, 'Bộ 12 đui + khớp nối', 'Bộ 12 đui tạo hình sao, hoa hồng, lá, viền sò bằng inox 304 liền khối kèm khớp nối tiện lợi cho trang trí bánh.', 'Nhập khẩu', '4.90', 94, '1.1k', 'bộ', 0, 'in_stock', 0, 1, 1, 0),
  (21, 'hop-giay-dung-banh-kem-co-quai-xach-21', 'Hộp giấy đựng bánh kem có quai xách', 3, 6, 'Set 2 hộp (25×25×18cm)', 'Hộp đựng bánh kích thước 25x25x18cm có quai xách chắc chắn và cửa sổ mica trong suốt sang trọng để mang biếu tặng.', 'Việt Nam', '4.80', 77, '960', 'set', 0, 'in_stock', 0, 0, 0, 0),
  (24, 'sua-tuoi-vinamilk-24', 'Sữa Tươi Tiệt Trùng Không Đường Vinamilk 100%', 1, 10, 'Hộp 1 Lít', 'Sữa tươi 100% nguyên chất không đường, vị thanh nhẹ tự nhiên giúp dễ dàng cân chỉnh độ ngọt chuẩn xác khi làm bánh, pha chế và nấu sốt kem.', 'Việt Nam', '4.90', 312, '4.5k', 'hộp', 1, 'in_stock', 1, 1, 1, 0),
  (25, 'la-gelatine-ewald-bronze-25', 'Lá Gelatine Ewald Bronze', 1, 11, 'Gói chiết lẻ 100g', 'Lá Gelatine Ewald dòng Bronze nhập khẩu chính hãng từ Đức, độ tinh khiết cao giúp tạo độ đông đàn hồi chuẩn xác cho mousse, panna cotta, thạch và kẹo dẻo.', 'Đức', '4.90', 168, '2.3k', 'hộp', 0, 'in_stock', 0, 1, 1, 0),
  (26, 'baking-soda-arm-hammer-26', 'Baking Soda', 1, 12, 'Hộp 226g', 'Bột nở Baking Soda nguyên chất số 1 tại Mỹ, giúp tạo độ xốp, trung hòa axit và hỗ trợ nở bánh quy, bánh muffin, bánh bông lan hiệu quả.', 'Mỹ', '4.90', 245, '3.1k', 'hộp', 0, 'in_stock', 0, 1, 1, 0),
  (27, 'men-no-mauripan-27', 'Men nở', 1, 13, 'Gói lẻ 10g', 'Men nở khô instant Mauripan chuyên dụng cho các loại bánh mì ngọt, bánh mì sandwich, giúp bột nở nhanh, đều và không bị đắng hậu vị.', 'Anh', '4.90', 195, '3.8k', 'gói', 0, 'in_stock', 1, 1, 1, 0),
  (28, 'may-danh-trung-philips-hr3705-28', 'Máy Đánh Trứng Cầm Tay Philips HR3705', 2, 14, 'Nguyên bộ', 'Máy đánh trứng cầm tay Philips HR3705 công suất 300W mạnh mẽ, thiết kế hiện đại với 5 cấp độ tốc độ và chức năng turbo, giúp đánh bông kem, lòng trắng trứng và nhào bột nhẹ nhàng.', 'Hà Lan', '4.90', 142, '890', 'bộ', 0, 'in_stock', 1, 1, 1, 0),
  (29, 'to-tron-inox-sanneng-29', 'Tô Trộn Inox', 2, 15, 'Tô đơn lẻ size 22cm', 'Tô trộn inox 304 cao cấp chuyên dụng làm bánh, lòng sâu chống bắn, sáng bóng, an toàn vệ sinh thực phẩm và chịu nhiệt tốt. Có thể mua lẻ từng kích thước hoặc mua trọn bộ tiện lợi.', 'Trung Quốc', '4.90', 178, '1.4k', 'cái', 0, 'in_stock', 0, 1, 1, 0),
  (30, 'ray-bot-sanneng-30', 'Rây Bột', 2, 15, 'Size 16cm', 'Rây lọc bột inox 304 mắt lưới siêu mịn, thiết kế tay cầm dài chắc chắn kèm tai móc gác lên miệng tô tiện lợi, giúp rây bột tơi xốp và lọc hỗn hợp kem trứng mịn mượt không lợn cợn.', 'Đài Loan', '4.90', 162, '2.1k', 'cái', 0, 'in_stock', 0, 1, 1, 0),
  (31, 'khuon-nuong-cupcake-muffin-31', 'Khuôn Nướng Cupcake & Muffin', 2, 15, 'Khay 6 lỗ chuẩn', 'Khuôn nướng 6 lỗ chuyên dụng làm cupcake và muffin, chất liệu thép carbon chịu nhiệt cao phủ lớp chống dính cao cấp giúp lấy bánh dễ dàng và dễ vệ sinh.', 'Trung Quốc', '4.90', 158, '1.6k', 'cái', 0, 'in_stock', 1, 1, 1, 0),
  (32, 'khuon-silicon-silikomart-32', 'Khuôn Silicon', 2, 16, '5 ô', 'Khuôn silicon thực phẩm cao cấp dẻo dai, chịu nhiệt cực tốt từ -40°C đến 230°C, chuyên dùng làm socola, kẹo dẻo, thạch hoặc bánh nướng nhỏ.', 'Ý', '4.80', 134, '1.1k', 'cái', 0, 'in_stock', 0, 1, 1, 0),
  (33, 'ban-xoay-banh-kem-sanneng-33', 'Bàn Xoay Bánh Kem', 2, 15, 'Đường kính 27.5cm', 'Bàn xoay làm bánh chuyên dụng bằng nhựa ABS cao cấp, trục bi xoay êm ái 360 độ giúp chà láng mặt bánh kem và trang trí bánh dễ dàng, chuẩn xác.', 'Đài Loan', '4.90', 185, '1.5k', 'cái', 0, 'in_stock', 0, 1, 1, 0),
  (34, 'hop-dung-cupcake-sanneng-34', 'Hộp Đựng Cupcake', 3, 15, 'Hộp 1 bánh', 'Hộp giấy đựng cupcake chuyên dụng thiết kế sang trọng, có vỉ định hình giúp cố định bánh chắc chắn không bị dịch chuyển khi vận chuyển.', 'Đài Loan', '4.90', 142, '1.2k', 'cái', 0, 'in_stock', 0, 1, 1, 0),
  (35, 'tui-giay-kraft-dung-banh-35', 'Túi Giấy Kraft Đựng Bánh', 3, 15, 'Size S', 'Túi giấy kraft đựng bánh thiết kế đáy vuông dày dặn, quai xách chắc chắn, sang trọng và lịch sự, phù hợp đựng các hộp bánh đem biếu tặng hoặc giao cho khách.', 'Đài Loan', '4.90', 210, '2.5k', 'cái', 0, 'in_stock', 0, 1, 1, 0),
  (36, 'tui-zip-dung-banh-36', 'Túi Zip Đựng Bánh', 3, 15, 'Size trung bình đa năng', 'Túi zip đựng bánh thiết kế khóa miết kín khít, chất liệu nhựa trong suốt dẻo dai giúp bảo quản bánh cookies, kẹo và các loại hạt khô tránh bị ỉu, ẩm mốc.', 'Đài Loan', '4.90', 165, '2.8k', 'cái', 0, 'in_stock', 0, 1, 1, 0),
  (37, 'de-banh-kem-sanneng-37', 'Đế Bánh Kem', 3, 15, 'Đế tròn 20cm', 'Đế lót bánh kem chuyên dụng cứng cáp, chịu lực tốt, giúp cố định form bánh sinh nhật và bánh gato dễ dàng di chuyển mà không bị biến dạng.', 'Đài Loan', '4.90', 175, '3.4k', 'cái', 0, 'in_stock', 0, 1, 1, 0),
  (38, 'khay-giay-dung-banh-nap-trong-38', 'Khay Giấy Đựng Bánh Kèm Nắp Trong', 3, 15, 'Size S', 'Khay giấy kraft đựng bánh thiết kế đáy vuông kết hợp nắp nhựa trong suốt cao cấp, giúp bảo quản và khoe trọn vẻ đẹp của các loại bánh su kem, bánh cuộn, tiramisu hoặc bánh mì ngọt.', 'Đài Loan', '4.90', 156, '2.3k', 'cái', 0, 'in_stock', 0, 1, 1, 0),
  (39, 'khay-nhom-nuong-banh-sanneng-39', 'Khay Nhôm Nướng Bánh', 2, 15, 'Khay thành thấp', 'Khay nhôm nướng bánh cao cấp chuyên dụng cho lò nướng, thiết kế phẳng đều giúp truyền nhiệt cực tốt, giúp bánh chín vàng đều các mặt. Có phân loại thành cao và thành thấp tùy nhu cầu sử dụng.', 'Đài Loan', '4.90', 192, '2.6k', 'cái', 0, 'in_stock', 0, 1, 1, 0),
  (40, 'de-lot-banh-mousse-40', 'Đế Lót Bánh Mousse', 3, 15, 'Đế mousse mini tròn 5cm', 'Tấm đế lót chuyên dụng cho bánh mousse, tiramisu và bánh ngọt nhỏ, thiết kế gọn gàng giúp cố định bánh đẹp mắt và thuận tiện khi cầm nắm, thưởng thức.', 'Đài Loan', '4.90', 188, '3.1k', 'cái', 0, 'in_stock', 0, 1, 1, 0),
  (41, 'nen-sinh-nhat-sanneng-41', 'Nến Sinh Nhật', 3, 15, 'Nến số 0-9', 'Nến sinh nhật sáp thực vật an toàn ít khói với nhiều mẫu thời thượng: nến số, nến xoắn pastel, nến dài thanh mảnh và nến kim tuyến.', 'Đài Loan', '4.80', 83, '2.1k', 'bộ', 0, 'in_stock', 0, 1, 1, 0),
  (42, 'topper-trang-tri-banh-sinh-nhat-42', 'Topper Trang Trí Bánh Sinh Nhật', 3, 15, 'Topper Happy Birthday', 'Phụ kiện que cắm topper trang trí bánh sinh nhật chất liệu acrylic sáng bóng và giấy ép kim sắc nét, tạo điểm nhấn nổi bật cho chiếc bánh.', 'Đài Loan', '4.90', 91, '1.7k', 'cái', 0, 'in_stock', 0, 1, 1, 0),
  (43, 'sticker-niem-phong-sanneng-43', 'Sticker Niêm Phong', 3, 15, 'Cuộn tiêu chuẩn', 'Tem dán niêm phong hộp bánh và túi bánh handmade sắc nét keo bám chắc, tạo sự chỉn chu chuyên nghiệp cho quà tặng.', 'Đài Loan', '4.90', 119, '3.1k', 'cuộn', 0, 'in_stock', 0, 1, 1, 0),
  (44, 'ruy-bang-sanneng-44', 'Ruy Băng', 3, 15, 'Cuộn 1m', 'Dây ruy băng lụa satin cao cấp bản đẹp giúp thắt nơ hộp bánh kem, hộp cookie biếu tặng cực kỳ tinh tế.', 'Đài Loan', '4.80', 77, '2.0k', 'cuộn', 0, 'in_stock', 0, 1, 1, 0),
  (45, 'hu-nhua-dung-thuc-pham-45', 'Hũ Nhựa Đựng Thực Phẩm', 3, 15, 'Size S', 'Hũ nhựa PET trong suốt nắp vặn kín khí đạt chuẩn an toàn thực phẩm, lý tưởng đựng bánh quy, tiramisu, bông lan trứng muối và hạt khô.', 'Đài Loan', '4.80', 68, '1.6k', 'hũ', 0, 'in_stock', 0, 1, 1, 0),
  (46, 'lo-thuy-tinh-dung-thuc-pham-46', 'Lọ Thủy Tinh Đựng Thực Phẩm', 3, 15, 'Size S', 'Lọ thủy tinh dày chịu nhiệt nắp thiếc/gỗ kín hơi chuyên đựng sữa chua, panna cotta, pudding nướng và bảo quản nguyên liệu bột khô.', 'Đài Loan', '4.90', 72, '1.2k', 'lọ', 0, 'in_stock', 0, 1, 1, 0),
  (47, 'kep-mieng-tui-thuc-pham-47', 'Kẹp Miệng Túi Thực Phẩm', 3, 15, 'Cái tiêu chuẩn 11cm', 'Thanh kẹp miệng túi nhựa PP chắc chắn giúp khóa kín các túi bột mì, đường, hạt và túi bánh ăn dở không bị ẩm.', 'Đài Loan', '4.80', 61, '1.8k', 'cái', 0, 'in_stock', 0, 1, 1, 0);

INSERT INTO product_subcategories (product_id, subcategory_id) VALUES
  (1, 1),
  (2, 1),
  (3, 1),
  (4, 2),
  (5, 2),
  (6, 3),
  (7, 6),
  (8, 6),
  (9, 6),
  (10, 6),
  (11, 8),
  (11, 11),
  (12, 3),
  (13, 1),
  (14, 4),
  (15, 4),
  (16, 7),
  (17, 5),
  (18, 11),
  (19, 11),
  (20, 8),
  (20, 11),
  (21, 9),
  (24, 3),
  (25, 4),
  (26, 4),
  (27, 4),
  (28, 7),
  (29, 7),
  (30, 7),
  (31, 5),
  (32, 5),
  (33, 8),
  (34, 9),
  (35, 9),
  (36, 9),
  (37, 10),
  (38, 10),
  (39, 5),
  (40, 10),
  (41, 11),
  (42, 11),
  (43, 11),
  (44, 11),
  (45, 9),
  (46, 9),
  (47, 9);

INSERT INTO product_variants (product_id, option_index, short_label, unit_amount, unit_type, price, old_price, stock_qty, is_default) VALUES
  (1, 0, 'Gói 1kg', '1000.00', 'g', 52000, 64000, 180, 1),
  (1, 1, 'Túi 500g', '500.00', 'g', 28000, 34000, 180, 0),
  (1, 2, 'Túi 300g', '300.00', 'g', 19000, 24000, 180, 0),
  (1, 3, 'Gói 100g dùng thử', '100.00', 'g', 9000, 12000, 180, 0),
  (2, 0, 'Gói 1kg', '1000.00', 'g', 45000, 54000, 140, 1),
  (2, 1, 'Túi 500g', '500.00', 'g', 25000, 30000, 140, 0),
  (2, 2, 'Túi 300g', '300.00', 'g', 17000, 22000, 140, 0),
  (2, 3, 'Gói 100g dùng thử', '100.00', 'g', 8000, 11000, 140, 0),
  (3, 0, 'Gói 1kg', '1000.00', 'g', 32000, 40000, 150, 1),
  (3, 1, 'Túi 500g', '500.00', 'g', 18000, 23000, 150, 0),
  (3, 2, 'Túi 300g', '300.00', 'g', 13000, 17000, 150, 0),
  (3, 3, 'Gói 100g dùng thử', '100.00', 'g', 6500, 9000, 150, 0),
  (4, 0, 'Hộp 100g', '100.00', 'g', 65000, 78000, 85, 1),
  (4, 1, 'Hộp 226g', '226.00', 'g', 135000, 160000, 85, 0),
  (5, 0, 'Gói 100g', '100.00', 'g', 75000, 90000, 65, 1),
  (5, 1, 'Gói 200g', '200.00', 'g', 140000, 165000, 65, 0),
  (6, 0, 'Hộp 250ml', '250.00', 'ml', 45000, 54000, 90, 1),
  (6, 1, 'Hộp 1 Lít', '1000.00', 'ml', 155000, 180000, 90, 0),
  (7, 0, 'Mẫu 5kg / 1g', '5000.00', 'g', 120000, 120000, 70, 1),
  (8, 0, 'Ca 500ml', '500.00', 'ml', 45000, 45000, 120, 1),
  (8, 1, 'Ca 1000ml', '1000.00', 'ml', 68000, 68000, 120, 0),
  (9, 0, 'Bộ 5 thìa tiêu chuẩn', '1.00', 'sản phẩm', 35000, 35000, 135, 1),
  (9, 1, 'Bộ 8 thìa inox', '1.00', 'sản phẩm', 58000, 58000, 135, 0),
  (10, 0, 'Đầu dò tiêu chuẩn', '1.00', 'sản phẩm', 95000, 115000, 60, 1),
  (10, 1, 'Đầu dò dài chuyên dụng', '1.00', 'sản phẩm', 118000, 140000, 60, 0),
  (11, 0, 'Túi 50 cái cỡ vừa', '1.00', 'sản phẩm', 25000, 25000, 220, 1),
  (11, 1, 'Túi 100 cái cỡ lớn', '1.00', 'sản phẩm', 42000, 42000, 220, 0),
  (12, 0, 'Khối 227g', '227.00', 'g', 68000, 82000, 110, 1),
  (12, 1, 'Combo 2 khối (454g)', '454.00', 'g', 130000, 158000, 110, 0),
  (13, 0, 'Túi 1kg', '1000.00', 'g', 28000, 28000, 200, 1),
  (13, 1, 'Túi 500g', '500.00', 'g', 16000, 16000, 200, 0),
  (14, 0, 'Hộp 100g', '100.00', 'g', 48000, 58000, 95, 1),
  (14, 1, 'Gói 50g dùng thử', '50.00', 'g', 27000, 34000, 95, 0),
  (15, 0, 'Vỉ 10 quả', '10.00', 'quả', 34000, 34000, 80, 1),
  (15, 1, 'Hộp 6 quả', '6.00', 'quả', 22000, 22000, 80, 0),
  (16, 0, 'Cỡ 25cm tiêu chuẩn', '1.00', 'sản phẩm', 42000, 52000, 95, 1),
  (16, 1, 'Cỡ 30cm cán dài', '1.00', 'sản phẩm', 54000, 66000, 95, 0),
  (17, 0, 'Đường kính 20cm (Đế rời)', '1.00', 'sản phẩm', 115000, 140000, 75, 1),
  (17, 1, 'Đường kính 22cm (Đế rời)', '1.00', 'sản phẩm', 135000, 165000, 75, 0),
  (18, 0, 'Cuộn 5m × 30cm', '1.00', 'sản phẩm', 29000, 29000, 190, 1),
  (18, 1, 'Cuộn 10m × 30cm', '1.00', 'sản phẩm', 52000, 52000, 190, 0),
  (19, 0, 'Lốc 50 cup tiêu chuẩn', '1.00', 'sản phẩm', 24000, 24000, 240, 1),
  (19, 1, 'Lốc 100 cup', '1.00', 'sản phẩm', 44000, 44000, 240, 0),
  (20, 0, 'Bộ 12 đui + khớp nối', '1.00', 'sản phẩm', 65000, 79000, 88, 1),
  (20, 1, 'Bộ 24 đui chuyên nghiệp', '1.00', 'sản phẩm', 115000, 140000, 88, 0),
  (21, 0, 'Set 2 hộp (25×25×18cm)', '1.00', 'sản phẩm', 38000, 38000, 145, 1),
  (21, 1, 'Set 5 hộp tiết kiệm', '1.00', 'sản phẩm', 88000, 88000, 145, 0),
  (24, 0, 'Hộp 1 Lít', '1000.00', 'ml', 34000, 39000, 120, 1),
  (24, 1, 'Lốc 4 hộp x 180ml', '720.00', 'ml', 32000, 36000, 120, 0),
  (25, 0, 'Gói chiết lẻ 100g', '100.00', 'g', 45000, 55000, 55, 1),
  (25, 1, 'Hộp 1kg (Đóng gói lớn chuyên dụng)', '1000.00', 'g', 350000, 420000, 55, 0),
  (26, 0, 'Hộp 226g (8 oz)', '226.00', 'g', 32000, 38000, 110, 1),
  (26, 1, 'Gói lớn 454g', '454.00', 'g', 58000, 68000, 110, 0),
  (27, 0, 'Gói lẻ 10g', '10.00', 'g', 5000, 7000, 250, 1),
  (27, 1, 'Hộp 5 gói x 10g', '50.00', 'g', 24000, 30000, 250, 0),
  (28, 0, 'Nguyên bộ (Thân máy, 2 que đánh trứng, 2 que nhào bột)', '1.00', 'bộ', 690000, 850000, 35, 1),
  (29, 0, 'Tô đơn lẻ size 22cm', '1.00', 'cái', 35000, 45000, 60, 1),
  (29, 1, 'Set 5 cái (Đường kính 18cm–26cm)', '5.00', 'cái', 110000, 145000, 60, 0),
  (30, 0, 'Size 16cm', '1.00', 'cái', 28000, 35000, 95, 1),
  (30, 1, 'Size 20cm', '1.00', 'cái', 38000, 46000, 95, 0),
  (31, 0, 'Khay 6 lỗ chuẩn (Size vừa)', '1.00', 'cái', 85000, 110000, 75, 1),
  (31, 1, 'Khay 12 lỗ lớn (Lò chuyên dụng)', '1.00', 'cái', 150000, 185000, 75, 0),
  (32, 0, '5 ô', '1.00', 'cái', 45000, 58000, 80, 1),
  (32, 1, '12 ô', '1.00', 'cái', 70000, 88000, 80, 0),
  (32, 2, '30 ô', '1.00', 'cái', 100000, 125000, 80, 0),
  (33, 0, 'Đường kính 27.5cm', '1.00', 'cái', 75000, 95000, 65, 1),
  (33, 1, 'Đường kính 35cm', '1.00', 'cái', 120000, 150000, 65, 0),
  (34, 0, 'Hộp 1 bánh', '1.00', 'cái', 8000, 13000, 150, 1),
  (34, 1, 'Hộp 4 bánh', '1.00', 'cái', 10000, 15000, 150, 0),
  (34, 2, 'Hộp 6 bánh', '1.00', 'cái', 12000, 17000, 150, 0),
  (35, 0, 'Size S', '1.00', 'cái', 6000, 8000, 300, 1),
  (35, 1, 'Size M', '1.00', 'cái', 8000, 10000, 300, 0),
  (35, 2, 'Size L', '1.00', 'cái', 12000, 15000, 300, 0),
  (35, 3, 'Size XL', '1.00', 'cái', 15000, 19000, 300, 0),
  (36, 0, 'Size trung bình đa năng', '1.00', 'cái', 3000, 4000, 450, 1),
  (37, 0, 'Đế tròn (Đường kính 20cm)', '1.00', 'cái', 4000, 6000, 500, 1),
  (37, 1, 'Đế vuông (Kích thước 20x20cm)', '1.00', 'cái', 4000, 6000, 500, 0),
  (38, 0, 'Size S (Nhỏ)', '1.00', 'cái', 8000, 10000, 220, 1),
  (38, 1, 'Size M (Trung)', '1.00', 'cái', 10000, 13000, 220, 0),
  (38, 2, 'Size L (Lớn)', '1.00', 'cái', 12000, 15000, 220, 0),
  (39, 0, 'Khay thành thấp', '1.00', 'cái', 65000, 80000, 110, 1),
  (39, 1, 'Khay thành cao', '1.00', 'cái', 75000, 92000, 110, 0),
  (40, 0, 'Đế mousse mini tròn 5cm', '1.00', 'cái', 2000, 3000, 600, 1),
  (40, 1, 'Đế mousse tròn 8cm', '1.00', 'cái', 2500, 3500, 600, 0),
  (40, 2, 'Đế mousse vuông 10cm', '1.00', 'cái', 3000, 4000, 600, 0),
  (40, 3, 'Đế mousse bạc 12cm', '1.00', 'cái', 3500, 4500, 600, 0),
  (41, 0, 'Nến số 0-9', '1.00', 'bộ', 5000, 7000, 400, 1),
  (41, 1, 'Nến xoắn', '1.00', 'bộ', 7000, 10000, 400, 0),
  (41, 2, 'Nến dài', '1.00', 'bộ', 6000, 9000, 400, 0),
  (41, 3, 'Nến ngôi sao', '1.00', 'bộ', 8000, 11000, 400, 0),
  (41, 4, 'Nến kim tuyến', '1.00', 'bộ', 9000, 12000, 400, 0),
  (42, 0, 'Topper Happy Birthday', '1.00', 'cái', 10000, 14000, 350, 1),
  (42, 1, 'Topper Acrylic', '1.00', 'cái', 12000, 16000, 350, 0),
  (42, 2, 'Topper Trái tim', '1.00', 'cái', 10000, 14000, 350, 0),
  (42, 3, 'Topper Công chúa', '1.00', 'cái', 15000, 19000, 350, 0),
  (42, 4, 'Topper Hoạt hình', '1.00', 'cái', 14000, 18000, 350, 0),
  (43, 0, 'Cuộn tiêu chuẩn', '1.00', 'cuộn', 2000, 3000, 800, 1),
  (44, 0, 'Cuộn 1m', '1.00', 'cuộn', 5000, 7000, 500, 1),
  (44, 1, 'Cuộn 5m', '1.00', 'cuộn', 18000, 24000, 500, 0),
  (44, 2, 'Ruy băng trang trí hộp bánh', '1.00', 'cuộn', 12000, 16000, 500, 0),
  (44, 3, 'Ruy băng họa tiết bánh ngọt', '1.00', 'cuộn', 15000, 20000, 500, 0),
  (45, 0, 'Size S', '1.00', 'hũ', 5000, 7000, 320, 1),
  (45, 1, 'Size M', '1.00', 'hũ', 7000, 10000, 320, 0),
  (45, 2, 'Size L', '1.00', 'hũ', 10000, 13000, 320, 0),
  (46, 0, 'Size S', '1.00', 'lọ', 12000, 16000, 280, 1),
  (46, 1, 'Size M', '1.00', 'lọ', 16000, 21000, 280, 0),
  (46, 2, 'Size L', '1.00', 'lọ', 22000, 28000, 280, 0),
  (47, 0, 'Cái tiêu chuẩn 11cm', '1.00', 'cái', 3000, 5000, 450, 1);

INSERT INTO product_images (product_id, image_path, sort_order) VALUES
  (1, 'images/products/bot-mi-baker-s-choice-so-8-1.webp', 2),
  (1, 'images/products/bot-mi-baker-s-choice-so-8-2.webp', 1),
  (2, 'images/products/bot-mi-baker-s-choice-so-11-1.webp', 1),
  (2, 'images/products/bot-mi-baker-s-choice-so-11-2.webp', 2),
  (2, 'images/products/bot-mi-baker-s-choice-so-11-3.webp', 3),
  (3, 'images/products/bot-mi-meizan-1.jpg', 1),
  (3, 'images/products/bot-mi-meizan-2.jpg', 2),
  (3, 'images/products/bot-mi-meizan-3.jpg', 3),
  (4, 'images/products/bot-cacao-nguyen-chat-hershey-s-1.jpg', 1),
  (4, 'images/products/bot-cacao-nguyen-chat-hershey-s-2.jpg', 2),
  (4, 'images/products/bot-cacao-nguyen-chat-hershey-s-3.jpg', 3),
  (5, 'images/products/bot-matcha-1.webp', 1),
  (5, 'images/products/bot-matcha-2.webp', 2),
  (6, 'images/products/whipping-cream-anchor-1.jpg', 1),
  (6, 'images/products/whipping-cream-anchor-2.webp', 2),
  (6, 'images/products/whipping-cream-anchor-3.jpg', 3),
  (6, 'images/products/whipping-cream-anchor-4.webp', 4),
  (7, 'images/products/can-dien-tu-1.jpg', 1),
  (7, 'images/products/can-dien-tu-2.jpg', 2),
  (7, 'images/products/can-dien-tu-3.jpg', 3),
  (8, 'images/products/ca-dong-nguyen-lieu-1.webp', 1),
  (8, 'images/products/ca-dong-nguyen-lieu-2.jpg', 2),
  (8, 'images/products/ca-dong-nguyen-lieu-3.webp', 3),
  (8, 'images/products/ca-dong-nguyen-lieu-4.jpg', 4),
  (9, 'images/products/thia-dong-dinh-luong-1.webp', 1),
  (9, 'images/products/thia-dong-dinh-luong-2.jpg', 2),
  (10, 'images/products/nhiet-ke-dien-tu-nha-bep-1.webp', 1),
  (10, 'images/products/nhiet-ke-dien-tu-nha-bep-2.webp', 2),
  (10, 'images/products/nhiet-ke-dien-tu-nha-bep-3.jpg', 3),
  (11, 'images/products/tui-bat-kem-dung-mot-lan-1.webp', 1),
  (11, 'images/products/tui-bat-kem-dung-mot-lan-2.webp', 2),
  (12, 'images/products/bo-lat-anchor-1.jpg', 1),
  (12, 'images/products/bo-lat-anchor-2.jpg', 2),
  (12, 'images/products/bo-lat-anchor-3.webp', 3),
  (13, 'images/products/duong-tinh-luyen-bien-hoa-1.jpg', 1),
  (13, 'images/products/duong-tinh-luyen-bien-hoa-2.jpg', 2),
  (13, 'images/products/duong-tinh-luyen-bien-hoa-3.webp', 3),
  (14, 'images/products/bot-lam-banh-tartar-1.webp', 1),
  (14, 'images/products/bot-lam-banh-tartar-2.png', 2),
  (15, 'images/products/trung-ga-1.jpg', 1),
  (15, 'images/products/trung-ga-2.jpg', 2),
  (15, 'images/products/trung-ga-3.webp', 3),
  (16, 'images/products/phoi-long-danh-trung-inox-1.jpg', 1),
  (16, 'images/products/phoi-long-danh-trung-inox-2.jpg', 2),
  (16, 'images/products/phoi-long-danh-trung-inox-3.jpg', 3),
  (17, 'images/products/khuon-banh-tron-1.jpg', 1),
  (17, 'images/products/khuon-banh-tron-2.jpg', 2),
  (17, 'images/products/khuon-banh-tron-3.jpg', 3),
  (18, 'images/products/giay-nen-1.jpg', 1),
  (18, 'images/products/giay-nen-2.jpg', 2),
  (18, 'images/products/giay-nen-3.jpg', 3),
  (19, 'images/products/cup-giay-1.jpg', 1),
  (19, 'images/products/cup-giay-2.jpg', 2),
  (19, 'images/products/cup-giay-3.jpg', 3),
  (20, 'images/products/bo-dui-bat-kem-inox-1.webp', 1),
  (20, 'images/products/bo-dui-bat-kem-inox-2.webp', 2),
  (20, 'images/products/bo-dui-bat-kem-inox-3.jpg', 3),
  (21, 'images/products/hop-dung-banh-1.jpg', 1),
  (21, 'images/products/hop-dung-banh-2.jpg', 2),
  (21, 'images/products/hop-dung-banh-3.jpg', 3),
  (24, 'images/products/sua-tuoi-vinamilk-1.webp', 1),
  (24, 'images/products/sua-tuoi-vinamilk-2.webp', 2),
  (24, 'images/products/sua-tuoi-vinamilk-3.jpg', 3),
  (25, 'images/products/la-gelatine-ewald-bronze-1.jpg', 1),
  (25, 'images/products/la-gelatine-ewald-bronze-2.jpg', 2),
  (25, 'images/products/la-gelatine-ewald-bronze-3.jpg', 3),
  (26, 'images/products/baking-soda-1.webp', 1),
  (26, 'images/products/baking-soda-2.webp', 2),
  (26, 'images/products/baking-soda-3.webp', 3),
  (27, 'images/products/men-no-1.webp', 1),
  (27, 'images/products/men-no-2.jpg', 2),
  (28, 'images/products/may-danh-trung-cam-tay-philips-hr3705-1.jpg', 1),
  (28, 'images/products/may-danh-trung-cam-tay-philips-hr3705-2.webp', 2),
  (28, 'images/products/may-danh-trung-cam-tay-philips-hr3705-3.jpg', 3),
  (29, 'images/products/to-tron-inox-1.jpg', 1),
  (29, 'images/products/to-tron-inox-2.webp', 2),
  (29, 'images/products/to-tron-inox-3.jpg', 3),
  (30, 'images/products/ray-bot-1.jpg', 1),
  (30, 'images/products/ray-bot-2.jpg', 2),
  (30, 'images/products/ray-bot-3.jpg', 3),
  (30, 'images/products/ray-bot-4.jpg', 4),
  (31, 'images/products/khuon-nuong-cupcake-muffin-6-lo-chong-dinh-1.jpg', 1),
  (31, 'images/products/khuon-nuong-cupcake-muffin-6-lo-chong-dinh-2.jpg', 2),
  (31, 'images/products/khuon-nuong-cupcake-muffin-6-lo-chong-dinh-3.jpg', 3),
  (31, 'images/products/khuon-nuong-cupcake-muffin-6-lo-chong-dinh-4.jpg', 4),
  (32, 'images/products/khuon-silicon-1.jpg', 1),
  (32, 'images/products/khuon-silicon-2.jpg', 2),
  (32, 'images/products/khuon-silicon-3.jpg', 3),
  (32, 'images/products/khuon-silicon-4.jpg', 4),
  (33, 'images/products/ban-xoay-banh-1.jpg', 1),
  (33, 'images/products/ban-xoay-banh-2.jpg', 2),
  (33, 'images/products/ban-xoay-banh-3.jpg', 3),
  (34, 'images/products/hop-cupcake-1.jpg', 1),
  (34, 'images/products/hop-cupcake-2.jpg', 2),
  (34, 'images/products/hop-cupcake-3.jpg', 3),
  (34, 'images/products/hop-cupcake-4.jpg', 4),
  (34, 'images/products/hop-cupcake-5.jpg', 5),
  (35, 'images/products/tui-giay-kraft-dung-banh-1.jpg', 1),
  (35, 'images/products/tui-giay-kraft-dung-banh-2.jpg', 2),
  (35, 'images/products/tui-giay-kraft-dung-banh-3.jpg', 3),
  (36, 'images/products/tui-zip-1.jpg', 1),
  (36, 'images/products/tui-zip-2.jpg', 2),
  (36, 'images/products/tui-zip-3.jpg', 3),
  (37, 'images/products/de-banh-kem-1.jpg', 1),
  (37, 'images/products/de-banh-kem-2.jpg', 2),
  (37, 'images/products/de-banh-kem-3.jpg', 3),
  (38, 'images/products/khay-giay-dung-banh-kem-nap-trong-1.jpg', 1),
  (38, 'images/products/khay-giay-dung-banh-kem-nap-trong-2.jpg', 2),
  (38, 'images/products/khay-giay-dung-banh-kem-nap-trong-3.jpg', 3),
  (39, 'images/products/khay-nhom-nuong-banh-1.jpg', 1),
  (39, 'images/products/khay-nhom-nuong-banh-2.jpg', 2),
  (39, 'images/products/khay-nhom-nuong-banh-3.jpg', 3),
  (39, 'images/products/khay-nhom-nuong-banh-4.jpg', 4),
  (40, 'images/products/de-lot-banh-mousse-1.jpg', 1),
  (41, 'images/products/nen-sinh-nhat-1.jpg', 1),
  (41, 'images/products/nen-sinh-nhat-2.jpg', 2),
  (41, 'images/products/nen-sinh-nhat-3.jpg', 3),
  (41, 'images/products/nen-sinh-nhat-4.jpg', 4),
  (41, 'images/products/nen-sinh-nhat-5.jpg', 5),
  (41, 'images/products/nen-sinh-nhat-6.jpg', 6),
  (41, 'images/products/nen-sinh-nhat-7.jpg', 7),
  (42, 'images/products/topper-trang-tri-banh-sinh-nhat-1.jpg', 1),
  (42, 'images/products/topper-trang-tri-banh-sinh-nhat-2.jpg', 2),
  (42, 'images/products/topper-trang-tri-banh-sinh-nhat-3.jpg', 3),
  (42, 'images/products/topper-trang-tri-banh-sinh-nhat-4.jpg', 4),
  (42, 'images/products/topper-trang-tri-banh-sinh-nhat-5.jpg', 5),
  (42, 'images/products/topper-trang-tri-banh-sinh-nhat-6.jpg', 6),
  (43, 'images/products/sticker-niem-phong-1.png', 1),
  (43, 'images/products/sticker-niem-phong-2.jpg', 2),
  (44, 'images/products/ruy-bang-1.jpg', 1),
  (44, 'images/products/ruy-bang-2.jpg', 2),
  (44, 'images/products/ruy-bang-3.jpg', 3),
  (44, 'images/products/ruy-bang-4.jpg', 4),
  (45, 'images/products/hu-nhua-dung-thuc-pham-1.jpg', 1),
  (45, 'images/products/hu-nhua-dung-thuc-pham-2.jpg', 2),
  (45, 'images/products/hu-nhua-dung-thuc-pham-3.jpg', 3),
  (46, 'images/products/lo-thuy-tinh-dung-thuc-pham-1.jpg', 1),
  (46, 'images/products/lo-thuy-tinh-dung-thuc-pham-2.jpg', 2),
  (46, 'images/products/lo-thuy-tinh-dung-thuc-pham-3.jpg', 3),
  (47, 'images/products/kep-mieng-tui-thuc-pham-1.jpg', 1),
  (47, 'images/products/kep-mieng-tui-thuc-pham-2.jpg', 2),
  (47, 'images/products/kep-mieng-tui-thuc-pham-3.jpg', 3);

INSERT INTO product_specs (product_id, spec_key, spec_value, sort_order) VALUES
  (1, 'Thương hiệu', 'Baker\'s Choice (Interflour Việt Nam)', 1),
  (1, 'Hàm lượng Protein', '8.0% – 9.0% (Bột mì số 8 chuyên bánh mềm xốp)', 2),
  (1, 'Thành phần', '100% lúa mì chọn lọc xay mịn, không chất tẩy trắng', 3),
  (1, 'Công dụng phù hợp', 'Thích hợp làm bánh bông lan, chiffon, cupcake, muffin và các loại bánh mềm xốp.', 4),
  (1, 'Hướng dẫn sử dụng', 'Rây mịn bột trước khi trộn để hỗn hợp tơi xốp và không vón cục.', 5),
  (1, 'Quy cách bảo quản', 'Bảo quản nơi khô ráo, thoáng mát, buộc kín miệng túi sau khi mở.', 6),
  (2, 'Thương hiệu', 'Baker\'s Choice (Interflour Việt Nam)', 1),
  (2, 'Hàm lượng Protein', '11.5% – 13.0% (Tạo màng gluten dai khỏe chuẩn bánh mì)', 2),
  (2, 'Thành phần', '100% lúa mì cứng chất lượng cao', 3),
  (2, 'Công dụng phù hợp', 'Phù hợp làm bánh mì hoa cúc, baguette, bánh mì sữa Hokkaido và đế pizza.', 4),
  (2, 'Hướng dẫn sử dụng', 'Kết hợp cùng men nở và nhồi bột đúng thời gian để đạt độ dai thớ tối ưu.', 5),
  (2, 'Quy cách bảo quản', 'Bảo quản nơi khô ráo, thoáng mát, tránh ẩm mốc.', 6),
  (3, 'Thương hiệu', 'MEIZAN (Tập đoàn FFM Berhad & Wilmar)', 1),
  (3, 'Hàm lượng Protein', '9.5% – 11.5% (Đạt độ đàn hồi dẻo dai chuẩn đa dụng)', 2),
  (3, 'Thành phần', '100% lúa mì hảo hạng nhập khẩu, bổ sung vi chất sắt và kẽm', 3),
  (3, 'Ứng dụng phù hợp', 'Bánh muffin, pancake, bánh quy bơ, bánh bao và các món nướng gia đình.', 4),
  (3, 'Quy cách bảo quản', 'Bảo quản nơi khô ráo, sạch sẽ, thoáng mát, tránh nơi có mùi nồng.', 5),
  (4, 'Thương hiệu', 'Hershey\'s (100% Cacao Natural Unsweetened)', 1),
  (4, 'Thành phần', '100% bột cacao tự nhiên nguyên chất không đường, không chất bảo quản', 2),
  (4, 'Đặc điểm hương vị', 'Màu nâu đậm tự nhiên, vị chocolate nguyên bản, hương thơm nồng ấm', 3),
  (4, 'Ứng dụng phù hợp', 'Tạo hương vị chocolate đậm đà cho brownie, muffin, bánh quy và mousse.', 4),
  (4, 'Quy cách bảo quản', 'Bảo quản nơi khô ráo, đậy kín nắp sau khi dùng.', 5),
  (5, 'Thương hiệu', 'BakeMate Selected (Culinary Matcha)', 1),
  (5, 'Thành phần', '100% lá trà xanh nghiền mịn chuyên dụng làm bánh', 2),
  (5, 'Đặc điểm màu sắc', 'Bột siêu mịn dễ hòa tan, màu xanh dịu tự nhiên và hương trà thanh nhẹ', 3),
  (5, 'Ứng dụng phù hợp', 'Dùng làm cupcake, chiffon, bánh quy và tiramisu trà xanh.', 4),
  (5, 'Quy cách bảo quản', 'Đậy kín túi zip, tránh ánh sáng trực tiếp và nhiệt độ cao.', 5),
  (6, 'Thương hiệu', 'Anchor (Kem tươi sữa bò tiệt trùng không đường)', 1),
  (6, 'Hàm lượng chất béo', '35.1% chất béo sữa tự nhiên, đánh bông mịn đứng form', 2),
  (6, 'Ứng dụng phù hợp', 'Đánh bông chà láng bánh kem, làm nhân su kem, mousse và panna cotta.', 3),
  (6, 'Hướng dẫn sử dụng', 'Làm lạnh hộp kem và âu đánh ở 2 – 4°C trước khi đánh bông.', 4),
  (6, 'Quy cách bảo quản', 'Bảo quản ngăn mát tủ lạnh (2 – 4°C), không cấp đông.', 5),
  (7, 'Thương hiệu', 'BakeMate Kitchen Tools', 1),
  (7, 'Tải trọng & Độ chia', 'Cân tối đa 5kg | Độ chia chính xác 1g', 2),
  (7, 'Tính năng nổi bật', 'Chuyển đổi g / oz / ml; nút Tare trừ bì tiện lợi, màn hình LCD rõ nét', 3),
  (7, 'Công dụng phù hợp', 'Cân đo chính xác từng gram bột, đường, bơ, men nở cho mọi công thức bánh.', 4),
  (7, 'Quy cách bảo quản', 'Lau bằng khăn ẩm nhẹ, tránh ngâm nước, bảo quản nơi khô ráo.', 5),
  (8, 'Thương hiệu', 'BakeMate Kitchen Tools', 1),
  (8, 'Chất liệu', 'Nhựa PP nguyên sinh an toàn thực phẩm, trong suốt', 2),
  (8, 'Thang đo dung tích', 'Vạch chia ml và cup rõ nét hai mặt, vòi rót chống nhỏ giọt', 3),
  (8, 'Công dụng phù hợp', 'Đo lường chính xác lượng nước, sữa tươi, mật ong và chất lỏng.', 4),
  (8, 'Quy cách bảo quản', 'Rửa sạch sau sử dụng, tránh đặt sát nguồn lửa trực tiếp.', 5),
  (9, 'Thương hiệu', 'BakeMate Kitchen Tools', 1),
  (9, 'Quy cách bộ thìa', '5 cỡ chuẩn tsp / tbsp (1.25ml, 2.5ml, 5ml, 7.5ml, 15ml)', 2),
  (9, 'Công dụng phù hợp', 'Định lượng chuẩn các nguyên liệu nhỏ như Cream of Tartar, men nở, vani, muối.', 3),
  (9, 'Hướng dẫn sử dụng', 'Gạt ngang miệng thìa bằng sống dao để đúng dung tích tiêu chuẩn.', 4),
  (9, 'Quy cách bảo quản', 'Lau khô sau khi rửa và móc gọn vào khoen giữ.', 5),
  (10, 'Thương hiệu', 'BakeMate Kitchen Tools', 1),
  (10, 'Dải đo nhiệt độ', '-50°C đến 300°C | Hiển thị nhanh trên màn hình điện tử', 2),
  (10, 'Chất liệu đầu dò', 'Thép không gỉ 304 an toàn thực phẩm, dễ vệ sinh', 3),
  (10, 'Công dụng phù hợp', 'Kiểm tra nhiệt độ sữa ấm kích men nở, đun chảy bơ socola, thắng đường caramel.', 4),
  (10, 'Quy cách bảo quản', 'Lau sạch đầu dò inox, không ngâm thân máy vào nước.', 5),
  (11, 'Thương hiệu', 'BakeMate Packaging & Tools', 1),
  (11, 'Chất liệu', 'Nhựa PE thực phẩm dày dặn, bề mặt vân nhám chống trơn trượt', 2),
  (11, 'Tính tương thích', 'Lắp vừa mọi loại đui bắt kem inox hoặc cắt đầu bóp trực tiếp', 3),
  (11, 'Công dụng phù hợp', 'Trang trí kem cupcake, tạo hình bánh quy bơ và bơm nhân su kem.', 4),
  (11, 'Quy cách bảo quản', 'Bảo quản nơi khô ráo, sạch sẽ, tránh nhiệt độ cao.', 5),
  (12, 'Thương hiệu', 'Anchor (Fonterra New Zealand)', 1),
  (12, 'Thành phần', 'Bơ sữa bò nguyên chất 82.9% chất béo sữa, không muối', 2),
  (12, 'Đặc điểm hương vị', 'Vàng tự nhiên, mềm dẻo ở nhiệt độ phòng, mùi thơm bơ sữa béo ngậy', 3),
  (12, 'Ứng dụng phù hợp', 'Nguyên liệu không thể thiếu cho bánh mì hoa cúc, quy bơ, brownie và croissant.', 4),
  (12, 'Quy cách bảo quản', 'Bảo quản ngăn mát tủ lạnh (2–4°C) hoặc ngăn đông nếu dùng lâu dài.', 5),
  (13, 'Thương hiệu', 'Đường Biên Hòa (TTC Sugar)', 1),
  (13, 'Độ tinh khiết', '≥ 99.8% Sucrose, hạt đường trắng mịn đều, không tẩy trắng', 2),
  (13, 'Công dụng phù hợp', 'Tan nhanh khi đánh bông trứng làm bông lan, nấu caramel và tạo vị ngọt thanh.', 3),
  (13, 'Quy cách bảo quản', 'Đậy kín hộp hoặc buộc chặt túi sau sử dụng, tránh nơi ẩm ướt.', 4),
  (14, 'Thương hiệu', 'Baker\'s Baking Essentials', 1),
  (14, 'Thành phần', '100% Potassium Bitartrate tinh khiết dùng trong làm bánh', 2),
  (14, 'Công dụng nổi bật', 'Ổn định bọt khí lòng trắng trứng giúp bánh bông lan, chiffon nở cao không xẹp.', 3),
  (14, 'Liều lượng khuyên dùng', '1/4 – 1/2 thìa cà phê (khoảng 1–2g) cho 4 lòng trắng trứng.', 4),
  (14, 'Quy cách bảo quản', 'Đậy kín nắp sau khi mở, đặt nơi khô ráo thoáng mát.', 5),
  (15, 'Thương hiệu', 'BakeMate Farm Fresh Eggs', 1),
  (15, 'Khối lượng quả', '55 – 60g/quả đồng đều (đúng chuẩn cân nặng công thức làm bánh)', 2),
  (15, 'Đặc điểm chất lượng', 'Lòng trắng sánh trong dễ đánh bông, lòng đỏ đậm màu tạo hương thơm béo', 3),
  (15, 'Giao hàng & Đóng gói', 'Đựng trong vỉ bảo vệ chống sốc chuyên dụng, giao nhanh trong 2h nội thành.', 4),
  (15, 'Quy cách bảo quản', 'Bảo quản ngăn mát tủ lạnh và để về nhiệt độ phòng trước khi đánh bánh 30 phút.', 5),
  (16, 'Thương hiệu', 'BakeMate Kitchen Tools', 1),
  (16, 'Chất liệu', 'Thép không gỉ 304 đan 10 nan đàn hồi, tay cầm gỗ sồi tự nhiên', 2),
  (16, 'Kích thước', 'Dài 25cm (Tiêu chuẩn) hoặc 30cm (Cán dài đánh âu sâu)', 3),
  (16, 'Công dụng phù hợp', 'Đánh đều lòng đỏ trứng, trộn bột loãng, hòa kem tươi và sốt custard.', 4),
  (16, 'Quy cách bảo quản', 'Rửa sạch ngay sau khi dùng, treo ráo bằng móc inox cuối tay cầm.', 5),
  (17, 'Thương hiệu', 'BakeMate Bakeware', 1),
  (17, 'Chất liệu', 'Hợp kim nhôm Anodized phủ chống dính cao cấp, đế rời tiện tách bánh', 2),
  (17, 'Kích thước chuẩn', 'Đường kính 20cm × Chiều cao 7.5cm (hoặc cỡ 22cm)', 3),
  (17, 'Công dụng phù hợp', 'Nướng cốt bông lan sinh nhật, chiffon, cheesecake và đổ mousse lạnh.', 4),
  (17, 'Quy cách bảo quản', 'Dùng mút mềm vệ sinh sau khi nguội, không dùng cọ sắt làm trầy lớp phủ.', 5),
  (18, 'Thương hiệu', 'BakeMate Baking Essentials', 1),
  (18, 'Chất liệu & An toàn', 'Bột gỗ nguyên chất phủ silicone chống dính 2 mặt, không chứa PFAS', 2),
  (18, 'Khả năng chịu nhiệt', 'Chịu nhiệt lên đến 230°C (an toàn với lò nướng và nồi chiên không dầu)', 3),
  (18, 'Công dụng phù hợp', 'Lót đáy khuôn brownie, bánh bông lan, nướng bánh quy bơ không bám khay.', 4),
  (18, 'Quy cách bảo quản', 'Bảo quản hộp nơi khô ráo, sử dụng thanh răng cưa trên hộp để cắt nhanh.', 5),
  (19, 'Thương hiệu', 'BakeMate Packaging & Tools', 1),
  (19, 'Chất liệu', 'Giấy kraft thực phẩm định lượng dày chống thấm dầu mỡ', 2),
  (19, 'Kích thước chuẩn', 'Đường kính đáy 5cm × Cao 3.8cm (vừa khay 6 hoặc 12 lỗ)', 3),
  (19, 'Công dụng phù hợp', 'Nướng trực tiếp muffin chocolate, cupcake trà xanh giữ phom đứng đẹp.', 4),
  (19, 'Quy cách bảo quản', 'Đậy kín hộp nhựa bảo vệ tránh bụi ẩm và giữ nếp xếp ly.', 5),
  (20, 'Thương hiệu', 'BakeMate Kitchen Tools', 1),
  (20, 'Chất liệu & Phụ kiện', '12 đui Inox 304 đúc liền khối chống gỉ + khớp nối nhựa PP', 2),
  (20, 'Kiểu hoa văn', 'Đui sao mở/đóng, đui cánh hoa hồng, đui lá, viền sò, đui viết nét', 3),
  (20, 'Công dụng phù hợp', 'Trang trí kem cupcake, bánh sinh nhật và bắt bột bánh quy bơ tạo hình.', 4),
  (20, 'Quy cách bảo quản', 'Rửa nước ấm để sạch bơ kem, lau khô và cất trong hộp nhựa kèm theo.', 5),
  (21, 'Thương hiệu', 'BakeMate Packaging & Tools', 1),
  (21, 'Kích thước hộp', '25 × 25 × 18cm (vừa bánh tròn 20cm kèm đế vàng)', 2),
  (21, 'Chất liệu', 'Giấy Ivory 350gsm dày cứng kết hợp cửa sổ mica trong suốt và quai xách', 3),
  (21, 'Công dụng phù hợp', 'Đóng gói bảo vệ bánh kem, mousse, hoa cúc gọn gàng khi biếu tặng bạn bè.', 4),
  (21, 'Quy cách bảo quản', 'Để phẳng ở nơi khô thoáng, gấp gọn theo nếp cấn sẵn khi sử dụng.', 5),
  (24, 'Mã sản phẩm', '#BM-010', 1),
  (24, 'Thương hiệu', 'Vinamilk (Sữa tươi tiệt trùng 100% không đường)', 2),
  (24, 'Thành phần & Dinh dưỡng', '100% sữa bò tươi nguyên chất, hàm lượng chất béo ~3.2g/100ml, giàu canxi và đạm tự nhiên', 3),
  (24, 'Ứng dụng phù hợp', 'Làm cốt bánh bông lan, bánh flan, panna cotta, nhân kem trứng (custard) và nhào bột bánh mì', 4),
  (24, 'Hướng dẫn sử dụng', 'Lắc đều trước khi dùng. Dùng trực tiếp ở nhiệt độ phòng hoặc đun ấm nhẹ tùy theo yêu cầu công thức', 5),
  (24, 'Quy cách bảo quản', 'Bảo quản nơi khô ráo, thoáng mát khi chưa mở nắp. Sau khi mở nắp, đậy kín và bảo quản ngăn mát tủ lạnh (2–4°C), dùng hết trong 3–4 ngày', 6),
  (25, 'Mã sản phẩm', '#BM-011', 1),
  (25, 'Thương hiệu', 'Ewald Gelatine (Dòng Bronze, nhập khẩu Đức)', 2),
  (25, 'Hàm lượng & Đặc tính', '100% nguyên chất, độ bloom chuẩn dòng Bronze, không mùi không vị', 3),
  (25, 'Ứng dụng phù hợp', 'Làm bánh Mousse Chocolate, Panna Cotta, thạch trái cây và các món tráng miệng lạnh', 4),
  (25, 'Hướng dẫn sử dụng', 'Ngâm lá gelatine trong nước lạnh khoảng 5–7 phút cho mềm, vớt ra vắt nhẹ rồi hòa tan vào hỗn hợp ấm', 5),
  (25, 'Quy cách bảo quản', 'Bảo quản nơi khô ráo, thoáng mát, tránh ánh nắng trực tiếp và đậy kín sau khi sử dụng', 6),
  (26, 'Mã sản phẩm', '#BM-012', 1),
  (26, 'Thương hiệu', 'Arm & Hammer (Pure Baking Soda, nhập khẩu Mỹ)', 2),
  (26, 'Thành phần & Đặc tính', '100% Sodium Bicarbonate tinh khiết, chất tạo nở tự nhiên, an toàn thực phẩm', 3),
  (26, 'Ứng dụng phù hợp', 'Làm bánh Cookies bơ, bánh Chocolate Muffin, bánh quy gừng và các dòng bánh cần độ xốp giòn', 4),
  (26, 'Hướng dẫn sử dụng', 'Trộn đều bột baking soda với bột mì (khô) trước khi rây và trộn vào hỗn hợp lỏng để bánh nở đều', 5),
  (26, 'Quy cách bảo quản', 'Bảo quản nơi khô ráo, thoáng mát, đậy kín nắp hộp sau khi sử dụng để tránh bị hút ẩm', 6),
  (27, 'Mã sản phẩm', '#BM-013', 1),
  (27, 'Thương hiệu', 'Mauripan (Instant Dry Yeast, men chịu ngọt cao)', 2),
  (27, 'Thành phần & Đặc tính', 'Men tự nhiên Saccharomyces cerevisiae, độ nở mạnh, không cần kích hoạt trước', 3),
  (27, 'Ứng dụng phù hợp', 'Làm bánh mì hoa cúc, bánh mì ngọt, bánh bao, brioche và các loại bánh mì lên men', 4),
  (27, 'Hướng dẫn sử dụng', 'Trộn trực tiếp men khô vào bột mì (tránh để men tiếp xúc trực tiếp với muối hoặc đá lạnh trước khi trộn đều)', 5),
  (27, 'Quy cách bảo quản', 'Bảo quản nơi khô ráo, thoáng mát. Sau khi cắt gói nên dùng hết hoặc kẹp kín miệng, bảo quản ngăn mát tủ lạnh', 6),
  (28, 'Mã sản phẩm', '#BM-014', 1),
  (28, 'Thương hiệu', 'Philips (HR3705 Daily Collection)', 2),
  (28, 'Thông số kỹ thuật', 'Công suất 300W, 5 tốc độ + Chế độ Turbo tăng cường, chất liệu nhựa cao cấp và thép không gỉ', 3),
  (28, 'Ứng dụng phù hợp', 'Đánh bông Whipping cream, đánh trứng làm bánh bông lan, trộn bột làm bánh mì, cupcake, muffin', 4),
  (28, 'Hướng dẫn sử dụng', 'Lắp chặt que đánh/nhào trước khi cắm điện. Không hoạt động liên tục quá 5 phút mỗi lần để bảo vệ động cơ', 5),
  (28, 'Quy cách bảo quản', 'Vệ sinh que đánh bằng nước ấm và xà phòng sau khi dùng. Lau sạch thân máy bằng khăn mềm, cất nơi khô ráo', 6),
  (29, 'Mã sản phẩm', '#BM-015', 1),
  (29, 'Thương hiệu', 'Sanneng (Inox 304 thực phẩm cao cấp)', 2),
  (29, 'Chất liệu & Kích thước', 'Inox không gỉ dày dặn, có các size tùy chọn từ 18cm đến 26cm (hoặc mua trọn bộ 5 cái)', 3),
  (29, 'Ứng dụng phù hợp', 'Dùng để đánh trứng, trộn bột làm bánh bông lan, nhào bột bánh mì, đựng nguyên liệu làm bánh', 4),
  (29, 'Hướng dẫn sử dụng', 'Rửa sạch trước và sau khi sử dụng. Có thể dùng an toàn trong máy rửa bát', 5),
  (29, 'Quy cách bảo quản', 'Bảo quản nơi khô ráo, thoáng mát sau khi lau khô nước', 6),
  (30, 'Mã sản phẩm', '#BM-016', 1),
  (30, 'Thương hiệu', 'Sanneng (Inox 304 thực phẩm cao cấp)', 2),
  (30, 'Chất liệu & Kích thước', 'Inox không gỉ dày dặn, mắt lưới mịn đan khít, tay cầm dài kèm móc treo tiện dụng', 3),
  (30, 'Ứng dụng phù hợp', 'Rây bột mì, bột cacao, bột matcha trước khi trộn; lọc hỗn hợp trứng sữa làm bánh flan, mousse', 4),
  (30, 'Hướng dẫn sử dụng', 'Gác tai móc của rây lên thành tô trộn, đổ bột vào và gõ nhẹ vào thành rây để bột rơi đều', 5),
  (30, 'Quy cách bảo quản', 'Rửa sạch ngay sau khi dùng để tránh bột khô bám kẹt vào mắt lưới, lau khô trước khi cất', 6),
  (31, 'Mã sản phẩm', '#BM-017', 1),
  (31, 'Thương hiệu', 'Sanneng (Thép carbon phủ chống dính)', 2),
  (31, 'Chất liệu & Kích thước', 'Thép carbon dày dặn, dẫn nhiệt đều, khay gồm 6 lỗ tròn tiêu chuẩn nướng bánh cupcake/muffin', 3),
  (31, 'Ứng dụng phù hợp', 'Nướng bánh Cupcake Matcha, bánh Chocolate Muffin, bánh tart nhỏ và các loại bánh nướng khuôn nhỏ', 4),
  (31, 'Hướng dẫn sử dụng', 'Nên lót thêm giấy lót cup giấy vào khuôn trước khi đổ bột để bánh đẹp hơn và dễ lấy ra', 5),
  (31, 'Quy cách bảo quản', 'Rửa bằng mút mềm và nước ấm, không dùng búi sắt cọ rửa để bảo vệ lớp chống dính, lau khô trước khi cất', 6),
  (32, 'Mã sản phẩm', '#BM-018', 1),
  (32, 'Thương hiệu', 'Silikomart (Silicon thực phẩm nguyên sinh an toàn)', 2),
  (32, 'Chất liệu & Kích thước', 'Silicon dẻo cao cấp chịu nhiệt tốt từ -40°C đến 230°C, bề mặt chống dính tối ưu', 3),
  (32, 'Ứng dụng phù hợp', 'Làm kẹo dẻo, đổ khuôn socola nghệ thuật, thạch trái cây mini và các món tráng miệng', 4),
  (32, 'Hướng dẫn sử dụng', 'Đặt khuôn lên một khay phẳng trước khi đổ nguyên liệu để dễ di chuyển vào tủ lạnh hoặc lò nướng', 5),
  (32, 'Quy cách bảo quản', 'Rửa sạch bằng nước ấm, lau khô hoặc để ráo. Tránh tiếp xúc trực tiếp với ngọn lửa hoặc vật sắc nhọn', 6),
  (33, 'Mã sản phẩm', '#BM-019', 1),
  (33, 'Thương hiệu', 'Sanneng (Nhựa ABS nguyên sinh an toàn thực phẩm)', 2),
  (33, 'Chất liệu & Kích thước', 'Nhựa ABS cứng cáp, đường kính mặt bàn xoay 27.5cm (hoặc 35cm), chiều cao 6.5cm', 3),
  (33, 'Ứng dụng phù hợp', 'Dùng để chà láng cốt bánh gato, bóp kem trang trí bánh sinh nhật, bánh kem mousse và trưng bày bánh', 4),
  (33, 'Hướng dẫn sử dụng', 'Đặt cốt bánh lên tâm bàn xoay, kết hợp cùng dao chà láng để xoay mượt mà khi phủ kem', 5),
  (33, 'Quy cách bảo quản', 'Dùng khăn ẩm lau sạch hoặc rửa nhẹ nhàng sau khi dùng, tránh để nước ngâm trực tiếp vào ổ bi trục xoay', 6),
  (34, 'Mã sản phẩm', '#BM-020', 1),
  (34, 'Thương hiệu', 'Sanneng (Giấy Kraft/Ivory thực phẩm cao cấp)', 2),
  (34, 'Chất liệu & Kích thước', 'Giấy thực phẩm cứng cáp, thiết kế cửa sổ kính trong suốt, khay đựng cố định bánh', 3),
  (34, 'Ứng dụng phù hợp', 'Đóng gói và bảo quản bánh Cupcake, bánh Muffin, bánh tart để làm quà tặng hoặc bán hàng', 4),
  (34, 'Hướng dẫn sử dụng', 'Dựng khung hộp, lót khay định hình bên trong và đặt các viên bánh cupcake đã trang trí vào ngay ngắn', 5),
  (34, 'Quy cách bảo quản', 'Bảo quản nơi khô ráo, thoáng mát, tránh nơi ẩm ướt để giữ độ cứng cho hộp giấy', 6),
  (35, 'Mã sản phẩm', '#BM-021', 1),
  (35, 'Thương hiệu', 'Sanneng (Giấy Kraft nguyên sinh định lượng cao)', 2),
  (35, 'Chất liệu & Kích thước', 'Giấy kraft nâu dày dặn, đáy vuông chịu lực tốt, quai xách xoắn chắc chắn', 3),
  (35, 'Ứng dụng phù hợp', 'Đựng hộp bánh gato, hộp đựng cupcake, hộp bánh cookies làm quà tặng trong các dịp lễ, sinh nhật', 4),
  (35, 'Hướng dẫn sử dụng', 'Mở phẳng đáy túi, đặt hộp bánh ngay ngắn vào bên trong để giữ cố định form dáng', 5),
  (35, 'Quy cách bảo quản', 'Bảo quản nơi khô ráo, thoáng mát, tránh tiếp xúc trực tiếp với nước và độ ẩm cao', 6),
  (36, 'Mã sản phẩm', '#BM-022', 1),
  (36, 'Thương hiệu', 'Sanneng (Nhựa PE thực phẩm cao cấp trong suốt)', 2),
  (36, 'Chất liệu & Kích thước', 'Nhựa PE nguyên sinh dày dặn, đường viền khóa zip chắc chắn, chống thấm khí và ẩm tốt', 3),
  (36, 'Ứng dụng phù hợp', 'Đựng bánh cookies, bánh quy bơ, kẹo dẻo, các loại hạt dinh dưỡng và nguyên liệu làm bánh khô', 4),
  (36, 'Hướng dẫn sử dụng', 'Cho bánh đã nguội hẳn vào túi, miết chặt đường khóa zip từ đầu này sang đầu kia để đóng kín', 5),
  (36, 'Quy cách bảo quản', 'Bảo quản nơi khô ráo, thoáng mát, tránh ánh nắng trực tiếp và nhiệt độ cao', 6),
  (37, 'Mã sản phẩm', '#BM-023', 1),
  (37, 'Thương hiệu', 'Sanneng (Giấy bìa ép cứng cao cấp chống thấm)', 2),
  (37, 'Chất liệu & Kích thước', 'Bìa cứng ép nhiều lớp dày dặn, có hai phân loại dáng tròn và dáng vuông tiện dụng', 3),
  (37, 'Ứng dụng phù hợp', 'Dùng làm đế kê lót dưới cốt bánh kem, bánh gato, bánh sinh nhật để trang trí và vận chuyển', 4),
  (37, 'Hướng dẫn sử dụng', 'Đặt đế bánh lên bàn xoay trước khi chà láng cốt bánh để tiện lợi nhấc bánh ra sau khi hoàn thiện', 5),
  (37, 'Quy cách bảo quản', 'Bảo quản nơi khô ráo, thoáng mát, tránh tiếp xúc trực tiếp với nước hoặc môi trường ẩm ướt', 6),
  (38, 'Mã sản phẩm', '#BM-024', 1),
  (38, 'Thương hiệu', 'Sanneng (Giấy Kraft nguyên sinh & Nhựa PET nguyên sinh)', 2),
  (38, 'Chất liệu & Kích thước', 'Đế khay giấy kraft chống thấm dầu kèm nắp vòm trong suốt PET, có 3 size S, M, L đa dạng lựa chọn', 3),
  (38, 'Ứng dụng phù hợp', 'Đựng bánh Tiramisu, bánh cuộn Swiss Roll, bánh su kem, các loại bánh ngọt mang đi (takeaway)', 4),
  (38, 'Hướng dẫn sử dụng', 'Đặt bánh ngay ngắn vào khay giấy, đậy nắp nhựa PET khớp chặt các gờ để cố định chắc chắn', 5),
  (38, 'Quy cách bảo quản', 'Bảo quản nơi khô ráo, thoáng mát, tránh ánh nắng trực tiếp và nhiệt độ quá cao', 6),
  (39, 'Mã sản phẩm', '#BM-025', 1),
  (39, 'Thương hiệu', 'Sanneng (Hợp kim nhôm đúc thực phẩm cao cấp)', 2),
  (39, 'Chất liệu & Kích thước', 'Nhôm nguyên chất dày dặn, tản nhiệt đều, có 2 phân loại chính gồm dòng thành thấp và dòng thành cao', 3),
  (39, 'Ứng dụng phù hợp', 'Nướng bánh quy, bánh cuộn (thành thấp) hoặc nướng bánh bông lan Đài Loan, bánh gato, bánh mì (thành cao)', 4),
  (39, 'Hướng dẫn sử dụng', 'Nên lót một lớp giấy nến chống dính vào lòng khay trước khi đổ bột để lấy bánh ra dễ dàng và vệ sinh nhanh chóng', 5),
  (39, 'Quy cách bảo quản', 'Rửa sạch bằng mút mềm sau khi dùng, lau khô hoàn toàn và cất ở nơi khô ráo', 6),
  (40, 'Mã sản phẩm', '#BM-026', 1),
  (40, 'Thương hiệu', 'Sanneng (Giấy bìa ép cứng phủ lớp chống thấm thực phẩm)', 2),
  (40, 'Chất liệu & Kích thước', 'Giấy ép cứng cáp, chống thấm nước và dầu tốt, gồm các phân loại tròn 5cm, tròn 8cm, vuông 10cm và bạc 12cm', 3),
  (40, 'Ứng dụng phù hợp', 'Dùng làm đế kê lót các loại bánh mousse, bánh flan gâteaux, bánh ngọt mini phục vụ tiệc hoặc bán take-away', 4),
  (40, 'Hướng dẫn sử dụng', 'Đặt trực tiếp bánh mousse hoặc bánh ngọt nhỏ lên bề mặt đế trước khi trưng bày hoặc đóng gói vào hộp', 5),
  (40, 'Quy cách bảo quản', 'Bảo quản nơi khô ráo, thoáng mát, tránh tiếp xúc trực tiếp với nước hoặc nơi ẩm ướt', 6),
  (41, 'Thương hiệu', 'Sanneng', 1),
  (41, 'Xuất xứ', 'Đài Loan', 2),
  (41, 'Mẫu mã', 'Số 0-9 / Xoắn / Dài / Ngôi sao / Kim tuyến', 3),
  (42, 'Thương hiệu', 'Sanneng', 1),
  (42, 'Xuất xứ', 'Đài Loan', 2),
  (42, 'Phân loại', 'Happy Birthday / Acrylic / Trái tim / Công chúa / Hoạt hình', 3),
  (43, 'Thương hiệu', 'Sanneng', 1),
  (43, 'Xuất xứ', 'Đài Loan', 2),
  (43, 'Quy cách', 'Cuộn tiêu chuẩn sẵn keo dán', 3),
  (44, 'Thương hiệu', 'Sanneng', 1),
  (44, 'Xuất xứ', 'Đài Loan', 2),
  (44, 'Chất liệu', 'Vải lụa Satin mềm mượt bền màu', 3),
  (45, 'Thương hiệu', 'Sanneng', 1),
  (45, 'Xuất xứ', 'Đài Loan', 2),
  (45, 'Kích cỡ', 'Size S / Size M / Size L', 3),
  (46, 'Thương hiệu', 'Sanneng', 1),
  (46, 'Xuất xứ', 'Đài Loan', 2),
  (46, 'Kích cỡ', 'Size S / Size M / Size L', 3),
  (47, 'Thương hiệu', 'Sanneng', 1),
  (47, 'Xuất xứ', 'Đài Loan', 2),
  (47, 'Chiều dài', '11cm tiêu chuẩn', 3);

INSERT INTO coupons (code, discount_scope, discount_type, discount_value, min_subtotal, usage_limit, used_count, is_active, description) VALUES
  ('CHAOBANMOI', 'product', 'percent', 10, 0, 1000, 0, 1, 'Giảm 10% cho đơn hàng đầu tiên'),
  ('FREESHIP20', 'shipping', 'fixed', 20000, 200000, 1000, 0, 1, 'Freeship 20.000 ₫ cho đơn từ 200.000 ₫');

INSERT INTO recipes (id, slug, code, title, subtitle, category, tags_json, rating_avg, bake_minutes, time_label, difficulty, default_servings, servings_unit, yield_label, people_label, image_path, author, is_published) VALUES
  (1, 'recipe-bong-lan', 'RECIPE NO. 01', 'Bánh bông lan cơ bản', 'Cốt bánh mềm ẩm, bông xốp nhẹ tan nhờ bột mì số 8 và kỹ thuật ổn định lòng trắng.', 'Bánh ngọt', '[\"Bánh ngọt\",\"Bánh kem\"]', '4.90', 45, '60 phút', 'Trung bình', 1, 'Số ổ (20cm)', '1 ổ 20cm (4 người ăn)', '4 người', 'images/recipes/banh-bong-lan-co-ban.jpg', 'Minh Thư · BakeMate Studio', 1),
  (2, 'recipe-matcha-cupcake', 'RECIPE NO. 02', 'Bánh cupcake Matcha', 'Những chiếc cupcake mềm xốp, thơm nhẹ vị trà xanh Matcha, kết hợp cùng lớp kem Matcha béo mịn, tạo nên hương vị hài hòa và hấp dẫn.', 'Bánh ngọt', '[\"Bánh ngọt\",\"Bánh kem\"]', '4.80', 22, '50 phút', 'Dễ', 6, 'Số lượng (chiếc)', '6 chiếc (6 người ăn)', '6 người', 'images/recipes/banh-cupcake-matcha.jpg', 'Bảo Ngọc · BakeMate Kitchen', 1),
  (3, 'recipe-banh-quy-bo', 'RECIPE NO. 03', 'Cookies bơ', 'Hương bơ sữa Anchor 82.9% béo ngậy cùng từng đường vân hoa cúc giòn tan.', 'Bánh quy', '[\"Bánh quy\"]', '4.90', 18, '40 phút', 'Dễ', 1, 'Số mẻ (~30 chiếc/mẻ)', '~30 chiếc (6 người ăn)', '6 người', 'images/recipes/cookies-bo.jpg', 'Đen Ny · BakeMate Craft', 1),
  (4, 'recipe-hoa-cuc', 'RECIPE NO. 04', 'Bánh mì hoa cúc', 'Bánh mì hoa cúc có thớ bánh mềm dai, xốp nhẹ, thơm béo mùi bơ sữa và hương thơm đặc trưng. Bánh được tạo hình bện ba đẹp mắt.', 'Bánh mì', '[\"Bánh mì\"]', '4.80', 28, '120 phút', 'Khó', 2, 'Số ổ (450g)', '2 ổ 450g (4 người ăn)', '4 người', 'images/recipes/banh-mi-hoa-cuc.jpg', 'Gia Bảo · BakeMate Kitchen', 1),
  (5, 'recipe-muffin-socola', 'RECIPE NO. 05', 'Bánh Chocolate Muffin', 'Không cần máy đánh trứng — 45 phút có ngay khay muffin cacao Hershey\'s mềm ẩm đậm vị.', 'Bánh ngọt', '[\"Bánh ngọt\"]', '4.90', 25, '45 phút', 'Dễ', 6, 'Số lượng (chiếc)', '6 chiếc (6 người ăn)', '6 người', 'images/recipes/banh-chocolate-muffin.jpg', 'Bảo Ngọc · BakeMate Community', 1),
  (6, 'recipe-brownie', 'RECIPE NO. 06', 'Bánh Brownie', 'Lớp vỏ nứt bóng đẹp đặc trưng bọc lấy phần ruột ẩm dẻo đậm vị cacao nguyên chất.', 'Bánh ngọt', '[\"Bánh ngọt\"]', '4.90', 25, '50 phút', 'Dễ', 1, 'Số khuôn (20cm)', '1 khuôn 20cm (4 người ăn)', '4 người', 'images/recipes/banh-brownie.jpg', 'Nguyễn Thương · BakeMate Baker', 1),
  (7, 'recipe-mousse-socola', 'RECIPE NO. 07', 'Bánh Mousse Chocolate', 'Bánh Mousse Chocolate là món bánh lạnh có kết cấu mềm mịn, xốp nhẹ, mang hương vị chocolate cacao đậm đà tan nhẹ trong miệng.', 'Tráng miệng', '[\"Tráng miệng\",\"Bánh kem\",\"Bánh không cần lò nướng\"]', '4.80', 15, '75 phút', 'Trung bình', 1, 'Số ổ (20cm)', '1 ổ 20cm (4 người ăn)', '4 người', 'images/recipes/banh-mousse-chocolate.jpg', 'Minh Thư · BakeMate Studio', 1),
  (8, 'recipe-pancake', 'RECIPE NO. 08', 'Bánh Pancake mật ong', 'Những chiếc pancake vàng mềm, xốp nhẹ, thơm mùi bơ sữa, kết hợp cùng mật ong ngọt dịu, phù hợp cho bữa sáng hoặc bữa ăn nhẹ.', 'Bánh ngọt', '[\"Bánh ngọt\",\"Bánh không cần lò nướng\"]', '4.80', 10, '25 phút', 'Dễ', 8, 'Số lượng (chiếc)', '8 chiếc (4 người ăn)', '4 người', 'images/recipes/banh-pancake-mat-ong.jpg', 'Nguyễn Thương · BakeMate Baker', 1);

INSERT INTO recipe_steps (recipe_id, step_order, instruction) VALUES
  (1, 1, 'Tách riêng lòng đỏ và lòng trắng trứng gà ở nhiệt độ phòng; làm nóng trước lò nướng ở 165°C trong 15 phút.'),
  (1, 2, 'Khuấy đều lòng đỏ với Sữa tươi Vinamilk, dầu ăn và rây Bột mì số 8 vào trộn đến khi hỗn hợp mịn mượt.'),
  (1, 3, 'Đánh bông lòng trắng trứng với Bột làm bánh Tartar và Đường tinh luyện chia làm 3 lần đến khi đạt chóp mềm uốn cong.'),
  (1, 4, 'Chia hỗn hợp lòng trắng thành 3 phần, trộn nhẹ (fold) vào âu lòng đỏ rồi đổ vào khuôn 20cm nướng 40–45 phút.'),
  (2, 1, 'Chuẩn bị nguyên liệu: Cân đong các nguyên liệu làm cốt bánh và kem Matcha. Rây mịn bột mì và bột Matcha, chuẩn bị khuôn cupcake và giấy lót.'),
  (2, 2, 'Trộn hỗn hợp cốt bánh: Đánh bơ với đường đến khi hỗn hợp mềm mịn. Thêm trứng và sữa tươi không đường Vinamilk, sau đó kết hợp với hỗn hợp bột mì số 8 và Bột Matcha.'),
  (2, 3, 'Chia bột và nướng bánh: Chia đều hỗn hợp vào 6 khuôn cupcake đã lót giấy. Cho vào lò nướng ở 175°C khoảng 20–22 phút cho đến khi bánh chín vàng.'),
  (2, 4, 'Làm kem Matcha và trang trí: Đánh Whipping Cream với đường và Matcha đến khi đạt chóp mềm mịn. Cho kem vào túi bắt kem, trang trí lên cupcake sau khi bánh nguội hoàn toàn.'),
  (3, 1, 'Đánh bông Bơ lạt Anchor với đường tinh luyện đến khi bông mịn sáng màu, thêm trứng gà vào đánh quyện.'),
  (3, 2, 'Rây Bột mì Baker\'s Choice số 8 vào âu, dùng phới trộn đều thành khối bột mịn dẻo.'),
  (3, 3, 'Lắp đui sao lớn vào túi bắt kem, cho bột vào và bóp tạo hình bông hoa trên khay nhôm đã lót giấy nến.'),
  (3, 4, 'Nướng ở 170°C khoảng 15–18 phút đến khi viền bánh ngả vàng thơm giòn, đóng gói trong túi zip giữ độ giòn lâu.'),
  (4, 1, 'Chuẩn bị và trộn nguyên liệu: Cân đong Bột mì số 11, Men nở, đường, muối, trứng gà và Sữa tươi không đường Vinamilk; trộn đến khi hỗn hợp kết dính.'),
  (4, 2, 'Nhào bột và ủ lần một: Nhào bột đến khi khối bột mịn đàn hồi, thêm từng phần Bơ lạt Anchor mềm nhào tiếp đến khi kéo màng mỏng. Đậy kín ủ 50 phút cho nở gấp đôi.'),
  (4, 3, 'Tạo hình và ủ lần hai: Chia bột thành các phần bằng nhau, cán thành dải dài và bện ba tạo hình 2 ổ bánh mì hoa cúc 450g. Đặt lên khay và ủ lần hai 35 phút.'),
  (4, 4, 'Quét mặt và nướng bánh: Quét hỗn hợp trứng lên mặt bánh rồi nướng ở 175°C khoảng 25–28 phút đến khi chín vàng ruộm thơm nức.'),
  (5, 1, 'Làm nóng lò 180°C và xếp cup giấy nướng bánh vào Khuôn Nướng Cupcake & Muffin.'),
  (5, 2, 'Đun chảy Bơ lạt Anchor rồi khuấy tan Bột cacao Hershey\'s cùng đường tinh luyện.'),
  (5, 3, 'Đánh tan trứng với Sữa tươi Vinamilk, đổ vào âu bơ cacao rồi rây Bột mì đa dụng Meizan + Baking Soda vào khuấy vừa quyện.'),
  (5, 4, 'Chia đều bột đầy 2/3 cup giấy và nướng 22–25 phút ở 180°C.'),
  (6, 1, 'Đun cách thủy Bơ lạt Anchor và Bột cacao Hershey\'s ở 50–55°C cho quyện bóng mịn.'),
  (6, 2, 'Đánh trứng gà và đường tinh luyện đến khi hỗn hợp sáng màu, đường tan hoàn toàn rồi trộn vào bơ cacao.'),
  (6, 3, 'Rây nhẹ 85g Bột mì đa dụng Meizan vào hỗn hợp socola, trộn nhẹ vừa hết bột trắng.'),
  (6, 4, 'Đổ vào khuôn lót giấy nến chống dính và nướng ở 175°C trong 24–26 phút.'),
  (7, 1, 'Chuẩn bị nguyên liệu và khuôn bánh: Cân các nguyên liệu theo công thức, chuẩn bị khuôn tròn đế rời 20cm lót đế mousse; ngâm mềm Lá Gelatine Ewald trong nước lạnh.'),
  (7, 2, 'Xử lý hỗn hợp cacao & gelatine: Đun ấm Sữa tươi không đường Vinamilk, khuấy tan Bột cacao Hershey\'s và đường, vắt ráo Lá Gelatine hòa tan đều rồi để nguội về ~30°C.'),
  (7, 3, 'Đánh bông Whipping Cream & trộn mousse: Đánh bông lạnh Whipping Cream Anchor đến chóp mềm mịn, nhẹ nhàng fold cùng sốt cacao để giữ độ thoáng xốp.'),
  (7, 4, 'Làm lạnh và hoàn thiện: Đổ hỗn hợp mousse vào khuôn, dàn phẳng mặt và đặt ngăn mát tủ lạnh ít nhất 4 giờ. Tách khuôn nhẹ nhàng và rắc bột cacao trang trí.'),
  (8, 1, 'Chuẩn bị nguyên liệu: Cân đong Bột mì đa dụng Meizan, Baking Soda, trứng gà, Sữa tươi không đường Vinamilk, Bơ lạt Anchor và đường tinh luyện.'),
  (8, 2, 'Pha hỗn hợp pancake: Rây bột và Baking Soda vào tô, cho trứng gà, Sữa tươi Vinamilk và bơ đun chảy vào khuấy nhẹ vừa quyện mịn không vón cục.'),
  (8, 3, 'Chiên bánh pancake: Làm nóng chảo chống dính lửa nhỏ vừa, phết lớp bơ mỏng, dùng ca đong rót từng phần bột tròn đều; đợi mặt sủi bọt khí se viền rồi lật mặt.'),
  (8, 4, 'Hoàn thiện và thưởng thức: Chiên lần lượt đến khi đủ 8 chiếc pancake vàng đều hai mặt, xếp chồng ra đĩa rưới mật ong và thêm lát bơ.');

INSERT INTO recipe_tips (recipe_id, tip_order, tip_text) VALUES
  (1, 1, 'Dùng trứng gà ở nhiệt độ phòng giúp lòng trắng dễ đánh bông đạt chóp mềm và không bị tách nước.'),
  (1, 2, 'Luôn rây mịn bột mì số 8 trước khi trộn (fold) theo một chiều từ dưới đáy âu lên để giữ trọn bọt khí.'),
  (1, 3, 'Úp ngược khuôn ngay khi lấy ra khỏi lò để cốt bánh giữ độ cao phẳng mịn không bị xẹp mặt.'),
  (2, 1, 'Rây bột Matcha trước khi trộn để hạn chế tình trạng vón cục và giúp màu bánh phân bố đồng đều.'),
  (2, 2, 'Không trộn hỗn hợp bột quá lâu vì có thể khiến cốt cupcake bị chai và mất độ mềm xốp.'),
  (2, 3, 'Đảm bảo cupcake nguội hoàn toàn trước khi bắt kem để tránh lớp kem Matcha bị chảy.'),
  (2, 4, 'Khi đánh Whipping Cream, cần kiểm soát tốc độ và thời gian đánh để kem đạt độ bông phù hợp, không bị tách nước.'),
  (2, 5, 'Bảo quản cupcake đã trang trí kem trong ngăn mát tủ lạnh nếu chưa sử dụng ngay.'),
  (3, 1, 'Bơ lạt chỉ nên để mềm ấn nhẹ lún tay (khoảng 18–20°C), không đun chảy lỏng sẽ làm bánh bị chảy bè khi nướng.'),
  (3, 2, 'Làm lạnh khay bánh đã bắt hình 15 phút trong ngăn mát trước khi đưa vào lò để vân hoa giữ nguyên nét.'),
  (4, 1, 'Bơ lạt nên được bổ sung từ từ trong quá trình nhào để bột hấp thụ tốt, tránh cho toàn bộ bơ vào cùng lúc khiến hỗn hợp khó hòa quyện.'),
  (4, 2, 'Không sử dụng quá nhiều bột áo khi tạo hình vì có thể làm thay đổi tỷ lệ nguyên liệu và khiến bánh bị khô.'),
  (4, 3, 'Cần đảm bảo bột được nhào đủ độ đàn hồi trước khi ủ để bánh có thớ dai và mềm xốp.'),
  (4, 4, 'Không rút ngắn thời gian ủ bột tùy tiện vì bánh có thể không nở đủ.'),
  (4, 5, 'Để bánh nguội hoàn toàn trước khi cho vào túi hoặc hộp kín nhằm hạn chế hơi nước làm bánh bị ẩm.'),
  (5, 1, 'Hòa tan cacao vào bơ ấm giúp khơi dậy hương thơm chocolate sâu hơn hẳn khi trộn khô.'),
  (5, 2, 'Không khuấy quá lâu sau khi rây bột mì đa dụng Meizan để bánh giữ độ tơi xốp đặc trưng.'),
  (6, 1, 'Giữ hỗn hợp bơ + cacao đun cách thủy quanh 50–55°C và đánh tan hoàn toàn đường với trứng để mặt bánh bóng vỡ.'),
  (6, 2, 'Lót dư hai mép giấy nến để dễ dàng nhấc nguyên khối Brownie ra khỏi khay cắt vuông vức.'),
  (7, 1, 'Đảm bảo hỗn hợp cacao đã nguội bớt trước khi trộn với Whipping Cream để tránh làm kem bị tan.'),
  (7, 2, 'Không đánh Whipping Cream quá cứng vì có thể khiến mousse khó hòa quyện và kém mịn.'),
  (7, 3, 'Khi kết hợp các hỗn hợp, nên dùng thao tác fold nhẹ nhàng từ dưới đáy âu lên để giữ độ xốp.'),
  (7, 4, 'Làm lạnh đủ thời gian ít nhất 4 giờ trước khi tháo khuôn để bánh giữ được hình dáng sắc nét.'),
  (8, 1, 'Không khuấy hỗn hợp bột quá lâu vì có thể khiến pancake bị dai và mất độ mềm xốp.'),
  (8, 2, 'Nên để hỗn hợp bột nghỉ khoảng 5–10 phút trước khi chiên giúp bột mịn đều.'),
  (8, 3, 'Sử dụng lửa nhỏ đến vừa để bánh chín đều từ trong ra ngoài không bị cháy mặt.'),
  (8, 4, 'Chỉ lật bánh khi mặt trên xuất hiện các bọt khí nhỏ đều và phần viền bắt đầu se lại.'),
  (8, 5, 'Phết một lớp bơ mỏng lên chảo để tạo mùi thơm, tránh dùng quá nhiều gây ngấy.');

INSERT INTO recipe_ingredients (recipe_id, sort_order, name, base_amount, unit, product_id, variant_option_index, package_amount, note) VALUES
  (1, 1, 'Bột mì Baker\'s Choice số 8', '120.00', 'g', 1, 2, '300.00', NULL),
  (1, 2, 'Đường tinh luyện Biên Hòa', '100.00', 'g', 13, 1, '500.00', NULL),
  (1, 3, 'Trứng gà', '4.00', 'quả', 15, 1, '6.00', NULL),
  (1, 4, 'Sữa Tươi Tiệt Trùng Không Đường Vinamilk 100%', '80.00', 'ml', 24, 1, '720.00', NULL),
  (1, 5, 'Bột làm bánh Tartar', '4.00', 'g', 14, 1, '50.00', NULL),
  (1, 6, 'Tinh chất vani thực phẩm', '5.00', 'ml', NULL, 0, '0.00', 'Chưa có sản phẩm phù hợp'),
  (2, 1, 'Bột mì Baker\'s Choice số 8', '140.00', 'g', 1, 2, '300.00', NULL),
  (2, 2, 'Bột Matcha', '12.00', 'g', 5, 0, '100.00', NULL),
  (2, 3, 'Whipping Cream Anchor', '200.00', 'ml', 6, 0, '250.00', NULL),
  (2, 4, 'Bơ lạt Anchor', '85.00', 'g', 12, 0, '227.00', NULL),
  (2, 5, 'Sữa Tươi Tiệt Trùng Không Đường Vinamilk 100%', '60.00', 'ml', 24, 1, '720.00', NULL),
  (2, 6, 'Đường tinh luyện Biên Hòa', '90.00', 'g', 13, 1, '500.00', NULL),
  (2, 7, 'Trứng gà', '2.00', 'quả', 15, 1, '6.00', NULL),
  (3, 1, 'Bột mì Baker\'s Choice số 8', '180.00', 'g', 1, 2, '300.00', NULL),
  (3, 2, 'Bơ lạt Anchor', '150.00', 'g', 12, 0, '227.00', NULL),
  (3, 3, 'Đường tinh luyện Biên Hòa', '75.00', 'g', 13, 1, '500.00', NULL),
  (3, 4, 'Trứng gà', '1.00', 'quả', 15, 1, '6.00', NULL),
  (3, 5, 'Muối tinh luyện', '2.00', 'g', NULL, 0, '0.00', 'Chưa có sản phẩm phù hợp'),
  (4, 1, 'Bột mì Baker\'s Choice số 11', '260.00', 'g', 2, 2, '300.00', NULL),
  (4, 2, 'Bơ lạt Anchor', '110.00', 'g', 12, 0, '227.00', NULL),
  (4, 3, 'Sữa Tươi Tiệt Trùng Không Đường Vinamilk 100%', '100.00', 'ml', 24, 1, '720.00', NULL),
  (4, 4, 'Men nở', '8.00', 'g', 27, 0, '10.00', NULL),
  (4, 5, 'Trứng gà', '3.00', 'quả', 15, 1, '6.00', NULL),
  (4, 6, 'Đường tinh luyện Biên Hòa', '70.00', 'g', 13, 1, '500.00', NULL),
  (4, 7, 'Tinh chất hoa cam', '5.00', 'ml', NULL, 0, '0.00', 'Chưa có sản phẩm phù hợp'),
  (5, 1, 'Bột mì đa dụng Meizan', '150.00', 'g', 3, 2, '300.00', NULL),
  (5, 2, 'Bột cacao nguyên chất Hershey\'s', '35.00', 'g', 4, 0, '100.00', NULL),
  (5, 3, 'Baking Soda', '5.00', 'g', 26, 0, '226.00', NULL),
  (5, 4, 'Bơ lạt Anchor', '80.00', 'g', 12, 0, '227.00', NULL),
  (5, 5, 'Sữa Tươi Tiệt Trùng Không Đường Vinamilk 100%', '120.00', 'ml', 24, 1, '720.00', NULL),
  (5, 6, 'Đường tinh luyện Biên Hòa', '90.00', 'g', 13, 1, '500.00', NULL),
  (5, 7, 'Trứng gà', '1.00', 'quả', 15, 1, '6.00', NULL),
  (6, 1, 'Bột mì đa dụng Meizan', '85.00', 'g', 3, 3, '100.00', NULL),
  (6, 2, 'Bột cacao nguyên chất Hershey\'s', '50.00', 'g', 4, 0, '100.00', NULL),
  (6, 3, 'Bơ lạt Anchor', '120.00', 'g', 12, 0, '227.00', NULL),
  (6, 4, 'Đường tinh luyện Biên Hòa', '110.00', 'g', 13, 1, '500.00', NULL),
  (6, 5, 'Trứng gà', '2.00', 'quả', 15, 1, '6.00', NULL),
  (6, 6, 'Tinh chất vani & Muối', '3.00', 'g', NULL, 0, '0.00', 'Chưa có sản phẩm phù hợp'),
  (7, 1, 'Whipping Cream Anchor', '250.00', 'ml', 6, 0, '250.00', NULL),
  (7, 2, 'Sữa Tươi Tiệt Trùng Không Đường Vinamilk 100%', '120.00', 'ml', 24, 1, '720.00', NULL),
  (7, 3, 'Bột cacao nguyên chất Hershey\'s', '35.00', 'g', 4, 0, '100.00', NULL),
  (7, 4, 'Lá Gelatine Ewald Bronze', '10.00', 'g', 25, 0, '100.00', NULL),
  (7, 5, 'Đường tinh luyện Biên Hòa', '45.00', 'g', 13, 1, '500.00', NULL),
  (8, 1, 'Bột mì đa dụng Meizan', '150.00', 'g', 3, 2, '300.00', NULL),
  (8, 2, 'Sữa Tươi Tiệt Trùng Không Đường Vinamilk 100%', '180.00', 'ml', 24, 1, '720.00', NULL),
  (8, 3, 'Baking Soda', '4.00', 'g', 26, 0, '226.00', NULL),
  (8, 4, 'Trứng gà', '2.00', 'quả', 15, 1, '6.00', NULL),
  (8, 5, 'Đường tinh luyện Biên Hòa', '40.00', 'g', 13, 1, '500.00', NULL),
  (8, 6, 'Bơ lạt Anchor', '30.00', 'g', 12, 0, '227.00', NULL),
  (8, 7, 'Mật ong nguyên chất', '30.00', 'ml', NULL, 0, '0.00', 'Chưa có sản phẩm phù hợp');

INSERT INTO recipe_tools (recipe_id, sort_order, name, product_id, variant_option_index, description) VALUES
  (1, 1, 'Khuôn bánh bông lan tròn chống dính (20cm)', 17, 0, 'Đế rời dễ tách bánh nguyên vẹn'),
  (1, 2, 'Máy Đánh Trứng Cầm Tay Philips HR3705', 28, 0, 'Đánh bông lòng trắng trứng nhanh mịn'),
  (1, 3, 'Tô Trộn Inox', 29, 0, 'Âu rộng thoải mái trộn bột không tràn'),
  (1, 4, 'Rây Bột', 30, 0, 'Rây mịn bột mì giúp cốt bánh tơi xốp'),
  (1, 5, 'Cân điện tử nhà bếp', 7, 0, 'Cân chính xác định lượng 1g'),
  (1, 6, 'Đế Bánh Kem', 37, 0, 'Đế cứng nâng bánh trang trí gọn đẹp'),
  (2, 1, 'Khuôn Nướng Cupcake & Muffin', 31, 0, 'Khay 6 lỗ giữ dáng cup tròn đều'),
  (2, 2, 'Cup giấy nướng bánh Cupcake', 19, 0, 'Giữ phom đứng và chống thấm dầu'),
  (2, 3, 'Túi bắt kem dùng một lần', 11, 0, 'Bóp kem mượt đều không trượt tay'),
  (2, 4, 'Bộ đui bắt kem Inox', 20, 0, 'Tạo vân hoa hồng & ngôi sao sắc nét'),
  (2, 5, 'Hộp Đựng Cupcake', 34, 1, 'Đóng gói mang tặng lịch sự tiện lợi'),
  (3, 1, 'Khay Nhôm Nướng Bánh', 39, 0, 'Truyền nhiệt đều giúp bánh chín vàng đồng nhất'),
  (3, 2, 'Giấy nến nướng bánh chống dính', 18, 0, 'Lót khay chống dính lấy bánh dễ dàng'),
  (3, 3, 'Túi bắt kem dùng một lần', 11, 0, 'Chịu lực tốt khi bắt bột quy đặc'),
  (3, 4, 'Bộ đui bắt kem Inox', 20, 0, 'Đầu đui sao tạo vân bánh quy bơ'),
  (3, 5, 'Túi Zip Đựng Bánh', 36, 0, 'Bảo quản bánh quy giòn lâu sau khi nướng'),
  (4, 1, 'Cân điện tử nhà bếp', 7, 0, 'Đong chuẩn bột mì, bơ và men'),
  (4, 2, 'Nhiệt kế điện tử nhà bếp', 10, 0, 'Đo chuẩn 38°C kích hoạt men nở'),
  (4, 3, 'Tô Trộn Inox', 29, 0, 'Ủ bột sạch sẽ giữ nhiệt ổn định'),
  (4, 4, 'Khay Nhôm Nướng Bánh', 39, 1, 'Khay thành cao giúp ổ bánh nở vồng đẹp'),
  (5, 1, 'Khuôn Nướng Cupcake & Muffin', 31, 0, 'Khay 6 lỗ vừa khít cho 6 chiếc muffin'),
  (5, 2, 'Cup giấy nướng bánh Cupcake', 19, 0, 'Tiện lợi chia khay nướng sạch sẽ'),
  (5, 3, 'Phới lồng đánh trứng Inox', 16, 0, 'Trộn đều nhanh gọn không cần máy'),
  (5, 4, 'Rây Bột', 30, 0, 'Giúp bột mì và cacao hòa tan không vón cục'),
  (6, 1, 'Giấy nến nướng bánh chống dính', 18, 0, 'Nhấc khối bánh ra cắt vuông sắc nét'),
  (6, 2, 'Nhiệt kế điện tử nhà bếp', 10, 0, 'Canh nhiệt đun cách thủy 50–55°C'),
  (6, 3, 'Tô Trộn Inox', 29, 0, 'Đun cách thủy hỗn hợp bơ cacao đều nhiệt'),
  (6, 4, 'Khay Giấy Đựng Bánh Kèm Nắp Trong', 38, 1, 'Đựng miếng Brownie mang tặng gọn gàng'),
  (7, 1, 'Khuôn bánh bông lan tròn chống dính (20cm)', 17, 0, 'Thiết kế đế rời giúp tách bánh lạnh dễ dàng'),
  (7, 2, 'Đế Lót Bánh Mousse', 40, 2, 'Đế lót cứng nâng từng phần mousse sang trọng'),
  (7, 3, 'Phới lồng đánh trứng Inox', 16, 0, 'Trộn fold kem tươi mịn đều không tách nước'),
  (7, 4, 'Máy Đánh Trứng Cầm Tay Philips HR3705', 28, 0, 'Đánh kem tươi whipping chuẩn độ bông'),
  (8, 1, 'Ca đong nguyên liệu', 8, 0, 'Đong sữa & rót bột tròn đều'),
  (8, 2, 'Thìa đong định lượng', 9, 0, 'Đong chuẩn vani và Baking Soda'),
  (8, 3, 'Rây Bột', 30, 0, 'Rây bột mì cho bánh mịn không vón');

INSERT INTO blog_posts (id, slug, recipe_slug, title, category, display_mode, read_time, difficulty, author, published_at_label, image_path, gallery_json, keywords_text, excerpt, steps_json, content_json, video_url, video_title, is_published) VALUES
  (1, 'post-bong-lan-chiffon', 'recipe-bong-lan', 'Bí quyết làm bánh bông lan Chiffon mềm mịn, nở cao không xẹp mặt', 'Bí quyết làm bánh', 'CÔNG THỨC + GIỎ', 'Khoảng 65–75 phút', 'Trung bình', 'BakeMate Studio', '12/11/2026', 'images/blog/bai-01/1.jpg', '[\"images/blog/bai-01/1.jpg\",\"images/blog/bai-01/2.png\",\"images/blog/bai-01/3.png\"]', 'bông lan, chiffon, bột mì số 8, tartar, combo bánh bông lan', 'Bánh Chiffon nổi tiếng với kết cấu nhẹ, mềm mịn và vị ngọt dịu. Cùng BakeMate khám phá cách đánh lòng trắng trứng, trộn bột và nướng bánh để có thành phẩm bông xốp, nở đều mà không bị xẹp.', '[\"Tách riêng lòng đỏ và lòng trắng trứng gà ở nhiệt độ phòng; làm nóng trước lò ở 165°C trong 15 phút.\",\"Trộn đều lòng đỏ với Sữa tươi Vinamilk, dầu ăn và rây 120g Bột mì số 8 vào khuấy theo một chiều cho mịn mượt.\",\"Đánh bông lòng trắng với 4g Bột làm bánh Tartar và 100g đường tinh luyện theo 3 lần chia cho đến khi đạt chóp mềm uốn cong.\",\"Trộn nhẹ nhàng (fold) hỗn hợp lòng trắng vào âu lòng đỏ theo kỹ thuật hất từ đáy âu lên để không vỡ bọt khí.\",\"Đổ bột vào khuôn tròn 20cm và nướng 40–45 phút ở 160–165°C, úp ngược khuôn ngay khi lấy ra để bánh không bị xẹp mặt.\"]', '{\"yield_note\":\"1 bánh Chiffon khuôn 18 cm\",\"intro_title\":\"Bánh Chiffon có gì đặc biệt?\",\"intro_paragraphs\":[\"Chiffon là một loại bánh bông lan có kết cấu nhẹ và thoáng khí nhờ sử dụng lòng trắng trứng đánh bông. Khác với những loại bánh bơ đặc và chắc, Chiffon mang đến cảm giác mềm mịn, ẩm nhẹ và tan trong miệng.\",\"Tuy nhiên, đây cũng là loại bánh khiến nhiều người mới bắt đầu gặp khó khăn. Bánh có thể nở đẹp trong lò nhưng lại xẹp sau khi lấy ra, hoặc phần ruột bị chai và có nhiều lỗ khí lớn.\",\"Để khắc phục những tình trạng này, điều quan trọng nhất là đánh trứng đúng cách, trộn bột nhẹ tay và để bánh nguội đúng kỹ thuật.\"],\"hero_caption\":\"Ảnh 1: Bánh Chiffon đã nướng và cắt lát\",\"prep_groups\":[{\"label\":\"Phần lòng đỏ\",\"items\":[\"4 lòng đỏ trứng gà\",\"60 g bột mì số 8\",\"40 ml sữa tươi không đường\",\"35 ml dầu ăn\",\"20 g đường\",\"1/2 thìa cà phê vani\"]},{\"label\":\"Phần lòng trắng\",\"items\":[\"4 lòng trắng trứng gà\",\"50 g đường\",\"1/2 thìa cà phê nước cốt chanh hoặc một lượng cream of tartar phù hợp\"]},{\"label\":\"Dụng cụ\",\"items\":[\"Khuôn Chiffon 18 cm có ống giữa và đáy rời, máy đánh trứng, phới lồng, phới dẹt và rây bột\"]}],\"step_blocks\":[{\"title\":\"Bước 1. Chuẩn bị hỗn hợp lòng đỏ\",\"paragraphs\":[\"Cho lòng đỏ trứng, sữa tươi, dầu ăn, đường và vani vào tô. Dùng phới lồng khuấy đều đến khi hỗn hợp đồng nhất.\",\"Rây bột mì vào tô, trộn nhẹ cho đến khi không còn bột khô. Không khuấy quá lâu vì có thể làm hỗn hợp trở nên dai.\"],\"image\":\"images/blog/bai-01/2.png\",\"caption\":\"Ảnh 2: Hỗn hợp lòng đỏ và bột mì sau khi trộn.\"},{\"title\":\"Bước 2. Đánh bông lòng trắng trứng\",\"paragraphs\":[\"Cho lòng trắng vào tô sạch, khô và không dính dầu mỡ. Đánh ở tốc độ thấp cho xuất hiện bọt khí nhỏ, thêm nước cốt chanh rồi chia đường thành ba lần cho vào.\",\"Tiếp tục đánh đến khi lòng trắng tạo chóp đứng nhưng phần đầu hơi cong. Hỗn hợp đạt yêu cầu sẽ bóng mịn, không bị khô hoặc vón cục.\"],\"image\":\"images/blog/bai-01/3.png\",\"caption\":\"Ảnh 3: Lòng trắng trứng đạt trạng thái chóp mềm đến gần chóp cứng.\"},{\"title\":\"Bước 3. Trộn hai hỗn hợp\",\"paragraphs\":[\"Lấy khoảng một phần ba lòng trắng đã đánh bông cho vào hỗn hợp lòng đỏ và trộn nhẹ để làm hỗn hợp bớt đặc.\",\"Sau đó đổ trở lại phần lòng trắng còn lại, dùng phới dẹt thực hiện thao tác hất từ dưới lên và xoay tô. Trộn vừa đủ để hỗn hợp đồng nhất, tránh làm vỡ quá nhiều bọt khí.\"]},{\"title\":\"Bước 4. Nướng bánh\",\"paragraphs\":[\"Làm nóng lò trước ở khoảng 160°C. Đổ bột vào khuôn Chiffon sạch, không chống dính ở thành khuôn để bánh có thể bám và leo lên trong quá trình nướng.\",\"Nướng khoảng 40–50 phút, tùy đặc điểm của lò. Khi bánh có màu vàng đều, mặt bánh đàn hồi và que thử không dính bột ướt thì có thể lấy ra.\"]},{\"title\":\"Bước 5. Úp khuôn và để nguội\",\"paragraphs\":[\"Ngay sau khi lấy khỏi lò, úp ngược khuôn và để bánh nguội hoàn toàn trước khi gỡ khuôn.\",\"Đây là bước quan trọng giúp hạn chế việc bánh co lại hoặc xẹp dưới sức nặng của chính nó.\"]}],\"mistakes_title\":\"Ba lỗi thường gặp khi làm Chiffon\",\"mistakes\":[{\"label\":\"Bánh bị xẹp sau khi nướng\",\"desc\":\"Có thể do bánh chưa chín hoàn toàn, lòng trắng chưa đạt hoặc không úp khuôn khi làm nguội.\"},{\"label\":\"Bánh bị chai, đặc\",\"desc\":\"Thường xuất hiện khi trộn bột quá mạnh làm vỡ bọt khí.\"},{\"label\":\"Bánh nứt mặt quá nhiều\",\"desc\":\"Có thể do nhiệt phía trên cao hoặc khuôn đặt quá gần thanh nhiệt.\"}],\"tips\":[\"Hãy cân nguyên liệu bằng cân điện tử thay vì ước lượng bằng mắt. Đồng thời, làm quen với nhiệt độ thực tế của lò nướng sẽ giúp bạn đạt thành phẩm ổn định hơn sau mỗi lần thực hiện.\"],\"conclusion\":[\"Một chiếc Chiffon mềm mịn không nhất thiết phải đến từ công thức phức tạp. Chỉ cần hiểu đúng vai trò của từng nguyên liệu, thực hiện nhẹ tay và kiên nhẫn ở bước làm nguội, bạn sẽ dễ dàng tạo nên một món bánh thơm ngon để thưởng thức cùng gia đình.\"],\"related_slugs\":[\"post-phan-biet-bot-mi\",\"post-muffin-socola\",\"post-banh-quy-bo\"]}', NULL, NULL, 1),
  (2, 'post-phan-biet-bot-mi', 'recipe-matcha-cupcake', 'Phân biệt bột mì số 8, số 11 và bột mì đa dụng: Chọn đúng bột cho từng loại bánh', 'Hiểu về nguyên liệu', 'CHỮ + HÌNH', '5 phút đọc', 'Dễ', 'BakeMate Studio', '10/11/2026', 'images/blog/bai-02/1.jfif', '[\"images/blog/bai-02/1.jfif\",\"images/blog/bai-02/2.jfif\",\"images/blog/bai-02/3.jpg\"]', 'phân biệt bột mì, bột mì số 8, bột mì số 11, bột mì đa dụng, protein', 'Tại sao làm bánh bông lan dùng bột mì số 11 lại dễ bị cứng, còn làm bánh mì hoa cúc dùng bột số 8 lại kém dai? Bảng đối chiếu protein và cách chọn gói 100g–1kg giúp bạn mua chuẩn ngay từ lần đầu.', '[\"Bột mì Baker\'s Choice số 8 (Cake Flour · 8–9% protein): Mịn nhẹ, ít gluten giúp bông lan, chiffon, cupcake và cookies bơ mềm xốp tơi nhẹ.\",\"Bột mì Baker\'s Choice số 11 (Bread Flour · 11.5–13% protein): Gluten cao tạo mạng lưới giữ khí khỏe, lý tưởng cho bánh mì hoa cúc, sandwich và baguette.\",\"Bột mì đa dụng Meizan (All-Purpose · 9.5–11.5% protein): Cân bằng linh hoạt giữa mềm và giòn, phù hợp làm Chocolate Muffin, Brownie và Pancake.\",\"Gợi ý tiết kiệm tại BakeMate: Cửa hàng có đủ cả 3 sản phẩm Bột mì số 8 (#1), Bột mì số 11 (#2) và Bột mì đa dụng Meizan (#3) với quy cách túi nhỏ 100g\/300g đến 1kg.\"]', NULL, NULL, NULL, 1),
  (3, 'post-banh-mi-hoa-cuc', 'recipe-hoa-cuc', 'Bánh mì hoa cúc thơm bơ sữa: Bí quyết nhào bột mềm dai, kéo sợi đẹp', 'Kỹ thuật & dụng cụ', 'CHỮ + VIDEO', 'Khoảng 5 phút đọc', 'Trung bình', 'BakeMate Studio', '08/11/2026', 'images/blog/bai-03/1.jpg', '[\"images/blog/bai-03/1.jpg\",\"images/blog/bai-03/2.jfif\"]', 'bánh mì hoa cúc, nhào bột, kéo màng, bột mì số 11, men nở, king arthur baking', 'Bánh mì hoa cúc hấp dẫn bởi hương bơ sữa thơm dịu, phần ruột mềm dai và những thớ bánh kéo sợi đẹp mắt. Cùng BakeMate khám phá kỹ thuật nhào bột, kiểm tra gluten và những mẹo đơn giản giúp bánh nở mềm ngay tại nhà.', '[\"Hòa tan 8g Men nở Mauripan với 100ml Sữa tươi Vinamilk ấm 38°C (kiểm tra bằng nhiệt kế điện tử) và đường tinh luyện, để men nổi bọt gạch cua sau 10 phút.\",\"Trộn 260g Bột mì số 11 cùng trứng gà thành khối kết dính, sau đó nhào đẩy-gập (push & fold) nhịp nhàng theo hướng dẫn video của King Arthur Baking.\",\"Thêm từng lát Bơ lạt Anchor mềm vào nhào tiếp 10–12 phút đến khi kéo được màng mỏng đàn hồi (windowpane test) không rách.\",\"Ủ bột lần 1 trong 50 phút cho nở gấp đôi, chia 3 dải thắt bím đặt khuôn, ủ lần 2 thêm 35 phút rồi nướng ở 175°C trong 25–28 phút.\"]', '{\"yield_note\":\"2 ổ bánh mì hoa cúc (~450 g/ổ)\",\"intro_title\":\"Bánh mì hoa cúc có gì đặc biệt?\",\"intro_paragraphs\":[\"Bánh mì hoa cúc được yêu thích nhờ lớp vỏ vàng óng, hương thơm đặc trưng của bơ sữa và phần ruột mềm mại, có thể xé thành từng thớ. Để đạt được kết cấu này, người làm bánh cần chú ý đến việc lựa chọn nguyên liệu, nhào bột và kiểm soát quá trình ủ.\",\"Không ít người mới bắt đầu gặp tình trạng bánh bị đặc ruột, khô cứng hoặc không kéo sợi như mong muốn. Nguyên nhân thường đến từ việc khối bột chưa phát triển đủ gluten hoặc quá trình ủ chưa phù hợp.\"],\"hero_caption\":\"Ảnh 1: Bánh mì hoa cúc\",\"step_blocks\":[{\"title\":\"1. Lựa chọn nguyên liệu phù hợp\",\"paragraphs\":[\"Để bánh mì hoa cúc có độ mềm dai và hương vị thơm ngon, bạn cần chú ý đến các nguyên liệu chính: Bột mì số 11 hỗ trợ phát triển mạng lưới gluten; Men nở giúp bột lên men; Trứng và sữa tươi tạo độ mềm và màu vàng; Bơ lạt mang lại hương thơm đặc trưng; Đường và muối cân bằng vị và điều tiết quá trình lên men. Nên cân nguyên liệu theo công thức thay vì ước lượng bằng mắt để đạt kết quả ổn định.\"]},{\"title\":\"2. Kỹ thuật nhào bột đúng cách (Trộn, Nhào thêm bơ & Kiểm tra đàn hồi)\",\"paragraphs\":[\"Bước 1 — Trộn nguyên liệu: Cho bột mì, men, đường, trứng và sữa vào tô, trộn đến khi hình thành khối bột. Ban đầu bột có thể hơi dính tay, vì vậy không nên vội thêm quá nhiều bột khô.\",\"Bước 2 — Nhào bột và thêm bơ: Dùng lòng bàn tay đẩy bột ra trước, gấp lại rồi xoay khối bột. Khi bột đã bắt đầu có độ đàn hồi, thêm bơ mềm từng phần và tiếp tục nhào đến khi hỗn hợp đồng nhất, bề mặt mịn hơn.\",\"Bước 3 — Kiểm tra độ đàn hồi: Lấy một phần bột nhỏ và nhẹ nhàng kéo giãn. Nếu bột có thể tạo thành lớp màng tương đối mỏng mà không rách ngay, đó là dấu hiệu gluten đã phát triển tốt.\"],\"video_label\":\"How to Knead Bread Dough (King Arthur Baking)\",\"video_article_url\":\"https://www.kingarthurbaking.com/videos/baking-skills/how-to-knead-bread-dough\"},{\"title\":\"3. Ủ bột và tạo hình bánh\",\"paragraphs\":[\"Sau khi nhào đạt yêu cầu, đặt bột vào tô, đậy kín và ủ theo hướng dẫn của công thức đến khi bột nở phù hợp.\",\"Tiếp theo, chia bột thành các phần bằng nhau, tạo thành những dải dài rồi tết lại để tạo hình bánh mì hoa cúc. Sau khi tạo hình, tiếp tục ủ lần hai trước khi nướng. Không nên ủ quá mức vì bánh có thể giảm khả năng giữ cấu trúc.\"],\"image\":\"images/blog/bai-03/2.jfif\",\"caption\":\"Ảnh 2: Khối bột bánh mì hoa cúc được tết thành hình trước khi nướng.\"}],\"mistakes_title\":\"Những lỗi thường gặp\",\"mistakes\":[{\"label\":\"Bánh không nở\",\"desc\":\"Có thể do men hoạt động yếu, nhiệt độ ủ chưa phù hợp hoặc bột chưa phát triển đủ gluten.\"},{\"label\":\"Bánh bị khô, đặc\",\"desc\":\"Thường liên quan đến việc thêm quá nhiều bột mì, tỷ lệ chất lỏng chưa phù hợp hoặc nướng quá lâu.\"},{\"label\":\"Bánh không kéo sợi\",\"desc\":\"Có thể do kỹ thuật nhào chưa đạt, lựa chọn loại bột chưa phù hợp hoặc quá trình tạo hình chưa đúng.\"}],\"tips\":[\"Để bánh mì hoa cúc đạt kết cấu mềm dai, hãy chú ý quan sát trạng thái khối bột thay vì chỉ dựa vào thời gian nhào. Đồng thời, kiểm soát nhiệt độ trong quá trình nhào và ủ để bột phát triển ổn định.\",\"Nếu mới bắt đầu, bạn nên làm theo một công thức cố định và ghi lại kết quả sau mỗi lần thực hiện để dễ dàng cải thiện.\"],\"conclusion\":[\"Bí quyết làm bánh mì hoa cúc thơm ngon không chỉ nằm ở nguyên liệu mà còn ở kỹ thuật nhào và ủ bột. Khi hiểu cách gluten phát triển và biết nhận diện trạng thái bột phù hợp, bạn sẽ tự tin hơn để tạo ra những chiếc bánh mềm dai, thơm bơ sữa ngay tại nhà.\"],\"related_slugs\":[\"post-phan-biet-bot-mi\",\"post-banh-quy-bo\",\"post-bong-lan-chiffon\"]}', 'https://www.youtube.com/embed/KToPmRXEQ3c', 'Video hướng dẫn kỹ thuật nhào bột bánh mì — King Arthur Baking Company', 1),
  (4, 'post-muffin-socola', 'recipe-muffin-socola', 'Muffin Chocolate mềm ẩm: Công thức đơn giản cho người mới bắt đầu', 'Bí quyết làm bánh', 'CÔNG THỨC + GIỎ', '45 phút thực hiện', 'Dễ', 'BakeMate Studio', '06/11/2026', 'images/blog/bai-04/1.jpg', '[\"images/blog/bai-04/1.jpg\",\"images/blog/bai-04/2.png\",\"images/blog/bai-04/3.jfif\"]', 'muffin chocolate, mới bắt đầu, bột cacao, baking soda', 'Không cần máy đánh trứng cầu kỳ — chỉ với phới lồng tay, bột cacao Hershey\'s nguyên chất, bột mì đa dụng Meizan và Baking Soda là bạn đã có mẻ muffin ẩm mịn.', '[\"Xếp 6 cup giấy nướng bánh vào Khuôn Nướng Cupcake & Muffin; làm nóng lò ở 180°C trước 10 phút.\",\"Đun chảy 80g Bơ lạt Anchor và hòa tan đều với 35g Bột cacao Hershey\'s để khơi dậy mùi socola đậm đà.\",\"Đánh tan 1 quả trứng với 120ml Sữa tươi Vinamilk và đường, rây 150g Bột mì đa dụng Meizan + 5g Baking Soda vào trộn vừa quyện.\",\"Chia đều bột đầy 2\/3 cup giấy và nướng ở 180°C trong 22–25 phút cho đến khi tăm xiên vào rút ra sạch.\"]', NULL, NULL, NULL, 1),
  (5, 'post-brownie-giot-am', 'recipe-brownie', '5 bí quyết giúp Brownie có lớp vỏ bóng đẹp, bên trong mềm ẩm', 'Bí quyết làm bánh', 'CHỮ + HÌNH', 'Khoảng 5 phút đọc', 'Dễ – Trung bình', 'BakeMate Studio', '04/11/2026', 'images/blog/bai-05/1.jpg', '[\"images/blog/bai-05/1.jpg\",\"images/blog/bai-05/2.jpg\",\"images/blog/bai-05/3.jfif\"]', 'brownie, vỏ bóng, ẩm dẻo, giấy nến, nhiệt kế', 'Brownie hấp dẫn bởi hương chocolate đậm đà, lớp vỏ mỏng bóng nhẹ và phần ruột mềm ẩm. Cùng BakeMate khám phá 5 bí quyết đơn giản từ cách chọn chocolate, đánh trứng đến kiểm soát nhiệt độ nướng để có những chiếc Brownie thơm ngon ngay tại nhà.', '[\"Bí quyết 1 — Nhiệt độ tan bơ cacao: Giữ ở 50–55°C bằng nhiệt kế điện tử để cacao thơm sâu mà không bị cháy khét.\",\"Bí quyết 2 — Hòa tan đường hoàn toàn: Đánh trứng với 110g đường tinh luyện cho tới khi sệt mịn để tạo lớp màng đường bóng nứt trên mặt.\",\"Bí quyết 3 — Lượng bột tối thiểu: Chỉ dùng 85g Bột mì đa dụng Meizan (gói 100g) và trộn fold nhẹ để ruột bánh mềm dẻo.\",\"Bí quyết 4 & 5 — Lót giấy nến dư mép khuôn và canh đúng 25 phút ở 175°C, để nguội hẳn trước khi cắt thành miếng vuông sắc nét.\"]', '{\"yield_note\":\"1 khay Brownie vuông 20 cm (~9 miếng)\",\"intro_title\":\"Điều gì khiến Brownie trở nên đặc biệt?\",\"intro_paragraphs\":[\"Brownie là món bánh chocolate được yêu thích nhờ hương vị đậm đà và kết cấu mềm ẩm đặc trưng. Khác với bánh bông lan nhẹ xốp, Brownie thường có phần ruột đặc hơn, mềm dẻo và mang đến cảm giác chocolate rõ rệt trong từng miếng bánh.\",\"Một chiếc Brownie hấp dẫn thường có lớp vỏ mỏng hơi bóng, xuất hiện những đường nứt nhẹ trên bề mặt. Tuy nhiên, không ít người gặp tình trạng bánh khô cứng, quá đặc hoặc không tạo được lớp vỏ như mong muốn. Để cải thiện thành phẩm, bạn có thể bắt đầu từ 5 bí quyết dưới đây.\"],\"hero_caption\":\"Ảnh 1: Brownie Chocolate thành phẩm với lớp mặt bóng, nứt nhẹ và phần ruột mềm ẩm khi cắt.\",\"step_blocks\":[{\"title\":\"1. Lựa chọn chocolate phù hợp\",\"paragraphs\":[\"Chocolate là nguyên liệu quyết định phần lớn hương vị của Brownie. Bạn có thể sử dụng chocolate đen với hàm lượng cacao phù hợp để tạo vị đậm đà và cân bằng độ ngọt.\",\"Chocolate cần được làm tan nhẹ nhàng cùng bơ theo hướng dẫn của công thức. Tránh đun ở nhiệt độ quá cao vì hỗn hợp có thể bị quá nóng hoặc ảnh hưởng đến chất lượng thành phẩm.\",\"Nếu công thức sử dụng cả chocolate và bột cacao, không nên tự ý thay thế hoàn toàn nguyên liệu này bằng nguyên liệu kia vì chúng có thành phần chất béo và độ đậm đặc khác nhau.\"]},{\"title\":\"2. Đánh trứng và đường đúng cách\",\"paragraphs\":[\"Trứng không chỉ giúp liên kết nguyên liệu mà còn ảnh hưởng đến kết cấu và bề mặt bánh. Ở nhiều công thức Brownie, việc đánh trứng cùng đường đến khi hỗn hợp sáng màu và hơi đặc có thể góp phần tạo nên lớp vỏ mỏng bóng đẹp sau khi nướng.\",\"Bạn nên sử dụng đường theo định lượng của công thức, tránh giảm quá nhiều vì điều này có thể làm thay đổi cấu trúc bánh.\"],\"image\":\"images/blog/bai-05/2.jpg\",\"caption\":\"Ảnh 2: Hỗn hợp trứng và đường được đánh đến khi sáng màu, có độ sánh nhẹ.\"},{\"title\":\"3. Trộn bột nhẹ tay, tránh trộn quá lâu\",\"paragraphs\":[\"Sau khi kết hợp chocolate, bơ và hỗn hợp trứng, cho bột mì vào rồi dùng phới dẹt trộn nhẹ đến khi không còn bột khô.\",\"Không nên khuấy quá mạnh hoặc quá lâu vì có thể làm thay đổi kết cấu mong muốn của Brownie. Hãy giữ đúng tỷ lệ bột mì, chocolate và chất béo thay vì tự ý thêm bột.\"]},{\"title\":\"4. Kiểm soát nhiệt độ và thời gian nướng\",\"paragraphs\":[\"Nướng quá lâu là một trong những nguyên nhân phổ biến khiến Brownie bị khô. Với khuôn vuông 20 cm, có thể bắt đầu tham khảo mức nhiệt khoảng 170–175°C và theo dõi bánh trong quá trình nướng.\",\"Đối với Brownie mềm ẩm, que thử có thể còn bám một ít vụn bánh ẩm nhưng không nên có bột sống chảy lỏng.\"]},{\"title\":\"5. Để bánh nguội trước khi cắt\",\"paragraphs\":[\"Sau khi lấy khỏi lò, Brownie cần thời gian để ổn định kết cấu. Nếu cắt bánh khi còn quá nóng, phần ruột có thể bị vỡ hoặc dính vào dao.\",\"Hãy để bánh nguội trong khuôn một thời gian, sau đó lấy ra và cắt bằng dao sạch. Bạn có thể lau dao giữa các lần cắt để miếng bánh có đường cắt đẹp hơn.\"],\"image\":\"images/blog/bai-05/3.jfif\",\"caption\":\"Ảnh 3: Những miếng Brownie được cắt vuông vắn.\"}],\"mistakes_title\":\"Ba lỗi thường gặp khi làm Brownie\",\"mistakes\":[{\"label\":\"Bánh bị khô, cứng\",\"desc\":\"Có thể do nướng quá lâu, nhiệt độ cao hoặc sử dụng quá nhiều bột mì.\"},{\"label\":\"Bánh quá đặc, nặng\",\"desc\":\"Thường liên quan đến tỷ lệ nguyên liệu hoặc kỹ thuật đánh trứng và trộn bột chưa phù hợp.\"},{\"label\":\"Mặt bánh không bóng\",\"desc\":\"Có thể do cách hòa tan đường, kỹ thuật đánh trứng hoặc tỷ lệ nguyên liệu trong công thức.\"}],\"tips\":[\"Để Brownie có hương vị thơm ngon và kết cấu mềm ẩm, hãy cân chính xác nguyên liệu, chọn chocolate phù hợp và tránh nướng bánh quá lâu.\",\"Nếu mới bắt đầu, bạn nên làm theo một công thức cố định và chỉ điều chỉnh từng yếu tố sau khi đã hiểu rõ ảnh hưởng của chúng đến thành phẩm.\"],\"conclusion\":[\"Một chiếc Brownie thơm ngon không chỉ phụ thuộc vào chất lượng chocolate mà còn nằm ở cách xử lý trứng, đường, bột mì và thời gian nướng.\",\"Chỉ cần chú ý đến những chi tiết nhỏ trong quá trình thực hiện, bạn sẽ dễ dàng cải thiện kết cấu bánh và tạo nên những miếng Brownie mềm ẩm, đậm vị chocolate để thưởng thức cùng gia đình.\"],\"related_slugs\":[\"post-muffin-socola\",\"post-banh-quy-bo\",\"post-mousse-socola\"]}', NULL, NULL, 1),
  (6, 'post-banh-quy-bo', 'recipe-banh-quy-bo', 'Cân điện tử hay ca đong? Cách đo nguyên liệu chính xác khi làm bánh', 'Kỹ thuật & dụng cụ', 'CHỮ + VIDEO', '6 phút đọc', 'Dễ', 'BakeMate Studio', '02/11/2026', 'images/blog/bai-06/1.png', '[\"images/blog/bai-06/1.png\",\"images/blog/bai-06.png\"]', 'cân điện tử, ca đong, đo bột mì, king arthur baking, gram', 'Cùng một \"cốc\" bột mì nhưng múc trực tiếp có thể nặng hơn tới 30% so với dùng cân điện tử. Xem ngay hướng dẫn chuẩn xác từ King Arthur Baking và cách kết hợp cân + ca đong.', '[\"Nguyên liệu khô (bột mì, đường, cacao, gelatine, men nở): Luôn ưu tiên đo bằng Cân điện tử nhà bếp chia 1g vì sai số bằng 0 và không nén chặt bột.\",\"Khi dùng cup\/ca đong trong tình huống gấp: Áp dụng kỹ thuật \\"Fluff, Spoon & Level\\" (đảo tơi bột, dùng thìa múc nhẹ vào cup và gạt ngang mặt).\",\"Chất lỏng (Sữa tươi Vinamilk, nước, Whipping Cream): Dùng Ca đong nguyên liệu đặt trên mặt phẳng ngang tầm mắt để đọc đúng vạch ml.\",\"Gợi ý từ Shop BakeMate: Trang bị sẵn Cân điện tử nhà bếp (#7), Ca đong nguyên liệu (#8) và Thìa đong định lượng (#9) để làm bánh bách phát bách trúng.\"]', NULL, 'https://www.youtube.com/embed/OFFlyjwocz0', 'Video hướng dẫn cách đong bột mì chính xác — King Arthur Baking Company', 1),
  (7, 'post-mousse-socola', 'recipe-mousse-socola', 'Mousse Chocolate không cần lò nướng: Mềm mịn, mát lạnh và đậm vị cacao', 'Bí quyết làm bánh', 'CÔNG THỨC + GIỎ', 'Khoảng 25 phút + 4 giờ lạnh', 'Dễ', 'BakeMate Studio', '30/10/2026', 'images/blog/bai-07/1.jfif', '[\"images/blog/bai-07/1.jfif\",\"images/blog/bai-07/2.jfif\"]', 'mousse chocolate, không cần lò nướng, whipping cream, lá gelatine ewald', 'Không cần lò nướng hay kỹ thuật làm bánh phức tạp, bạn vẫn có thể tự tay chuẩn bị món Mousse Chocolate mềm mịn, mát lạnh và đậm vị chocolate. Cùng BakeMate khám phá công thức đơn giản để tạo nên món tráng miệng hấp dẫn ngay tại nhà.', '[\"Ngâm mềm 10g Lá Gelatine Ewald trong nước đá lạnh 5–10 phút rồi vắt ráo; hòa tan 35g cacao Hershey\'s với 120ml Sữa tươi Vinamilk ấm và khuấy tan gelatine.\",\"Làm lạnh âu Inox và đánh 250ml Whipping Cream Anchor lạnh đến khi kem sánh đặc tạo vân mềm chảy nhẹ (soft peak).\",\"Trộn nhẹ (fold) sốt cacao đã nguội bớt (~30°C) vào kem tươi theo một chiều cho hòa quyện đều, đổ vào khuôn tròn đế rời 20cm.\",\"Giữ lạnh ngăn mát ít nhất 4 giờ cho bánh định hình hoàn toàn, dùng khăn ấm lau nhẹ quanh thành khuôn rồi tách bánh ra Đế Lót Bánh Mousse.\"]', '{\"yield_note\":\"4 ly Mousse Chocolate (4 người ăn)\",\"intro_title\":\"Mousse Chocolate có gì đặc biệt?\",\"intro_paragraphs\":[\"Mousse Chocolate là món tráng miệng được yêu thích nhờ kết cấu mềm nhẹ, mịn mượt và hương vị chocolate đậm đà. Khác với bánh nướng thông thường, mousse không cần sử dụng lò nướng mà chủ yếu được làm từ chocolate kết hợp cùng kem tươi đánh bông.\",\"Điểm hấp dẫn của món bánh nằm ở sự cân bằng giữa vị đắng nhẹ của chocolate và độ béo của kem tươi. Khi được làm lạnh đúng cách, mousse có kết cấu mềm mịn, tan nhẹ trong miệng và rất thích hợp để thưởng thức trong những ngày thời tiết nóng.\",\"Tuy nhiên, nếu xử lý chocolate hoặc đánh kem chưa đúng, mousse có thể bị lợn cợn, tách lớp hoặc không giữ được độ mềm mịn như mong muốn.\"],\"hero_caption\":\"Ảnh 1: Mousse Chocolate thành phẩm trong ly thủy tinh, trang trí chocolate bào hoặc bột cacao.\",\"prep_groups\":[{\"label\":\"Phần mousse\",\"items\":[\"150 g chocolate đen (khoảng 50–70% cacao)\",\"300 ml whipping cream lạnh\",\"15–25 g đường bột, tùy độ ngọt của chocolate\",\"1/2 thìa cà phê vani\"]},{\"label\":\"Phần trang trí\",\"items\":[\"Chocolate bào hoặc bột cacao\",\"Trái cây tươi (không bắt buộc)\"]},{\"label\":\"Dụng cụ\",\"items\":[\"Tô trộn, máy đánh trứng hoặc phới lồng, phới dẹt, nồi nhỏ và 4 ly đựng mousse\"]}],\"step_blocks\":[{\"title\":\"Bước 1. Làm tan chocolate\",\"paragraphs\":[\"Cắt nhỏ chocolate rồi cho vào tô chịu nhiệt. Đun nóng 100 ml whipping cream đến khi bắt đầu bốc hơi nhẹ, không cần đun sôi mạnh.\",\"Rót kem nóng vào chocolate, để khoảng một phút rồi khuấy nhẹ đến khi chocolate tan hoàn toàn và hỗn hợp trở nên mịn. Để hỗn hợp nguội bớt trước khi kết hợp với phần kem đánh bông.\"],\"image\":\"images/blog/bai-07/2.jfif\",\"caption\":\"Ảnh 2: Chocolate được làm tan.\"},{\"title\":\"Bước 2. Đánh bông whipping cream\",\"paragraphs\":[\"Cho 200 ml whipping cream còn lại vào tô sạch, thêm đường bột và vani.\",\"Dùng máy đánh trứng đánh ở tốc độ vừa đến khi kem tạo chóp mềm, có độ bông nhẹ nhưng vẫn giữ được kết cấu mịn. Không nên đánh quá lâu khiến kem bị quá cứng hoặc tách nước.\"]},{\"title\":\"Bước 3. Trộn hỗn hợp mousse\",\"paragraphs\":[\"Lấy khoảng một phần ba lượng kem đã đánh bông cho vào hỗn hợp chocolate, trộn nhẹ để làm hỗn hợp bớt đặc.\",\"Tiếp tục thêm phần kem còn lại và dùng phới dẹt thực hiện kỹ thuật fold, hất nhẹ từ dưới lên cho đến khi các nguyên liệu hòa quyện. Thao tác nhẹ tay giúp giữ lại độ thoáng khí đặc trưng của mousse.\"]},{\"title\":\"Bước 4. Chia ly và làm lạnh\",\"paragraphs\":[\"Chia hỗn hợp mousse vào 4 ly hoặc cốc nhỏ, đậy kín và đặt trong ngăn mát tủ lạnh ít nhất 4 giờ để mousse ổn định kết cấu.\",\"Không nên dùng ngay sau khi trộn vì mousse cần thời gian làm lạnh để đạt độ đặc và hương vị phù hợp.\"]}],\"mistakes_title\":\"Ba lỗi thường gặp khi làm Mousse Chocolate\",\"mistakes\":[{\"label\":\"Mousse bị lợn cợn\",\"desc\":\"Có thể do chocolate chưa tan hoàn toàn hoặc hỗn hợp chocolate quá nguội, đông lại khi kết hợp với kem.\"},{\"label\":\"Mousse bị tách lớp\",\"desc\":\"Thường liên quan đến việc trộn chocolate khi còn quá nóng hoặc đánh whipping cream quá mức.\"},{\"label\":\"Mousse không đủ độ bông\",\"desc\":\"Có thể do kem chưa được làm lạnh phù hợp hoặc chưa được đánh đến trạng thái cần thiết.\"}],\"tips\":[\"Để mousse có kết cấu mềm mịn, hãy sử dụng whipping cream đủ lạnh và chọn chocolate có hương vị phù hợp với khẩu vị.\",\"Khi trộn chocolate với kem đánh bông, nên thực hiện nhẹ tay và chú ý nhiệt độ của hỗn hợp. Ngoài ra, hãy để mousse làm lạnh đủ thời gian trước khi thưởng thức để đạt hương vị và kết cấu tốt nhất.\"],\"conclusion\":[\"Mousse Chocolate là lựa chọn thú vị cho những ai yêu thích chocolate nhưng không muốn thực hiện các công thức nướng bánh phức tạp.\",\"Chỉ với một vài nguyên liệu quen thuộc và sự khéo léo trong cách đánh kem, trộn chocolate, bạn đã có thể tạo nên món tráng miệng mềm mịn, mát lạnh để thưởng thức cùng gia đình và bạn bè.\"],\"related_slugs\":[\"post-brownie-giot-am\",\"post-muffin-socola\",\"post-banh-quy-bo\"]}', NULL, NULL, 1),
  (8, 'post-pancake-mat-ong', 'recipe-pancake', 'Pancake không bông xốp? 5 lỗi thường gặp khi làm bánh tại nhà', 'Cảm hứng vào bếp', 'CHỮ + HÌNH', '25 phút thực hiện', 'Dễ', 'BakeMate Studio', '28/10/2026', 'images/blog/bai-08/1.jfif', '[\"images/blog/bai-08/1.jfif\",\"images/blog/bai-08/2.jfif\",\"images/blog/bai-08/3.jfif\"]', 'pancake mật ong, lỗi làm pancake, không bông xốp, baking soda, bữa sáng', 'Vì sao mẻ Pancake sáng cuối tuần của bạn bị xẹp mỏng hoặc dai cứng? Kiểm tra ngay 5 lỗi phổ biến từ việc khuấy bột quá kỹ tới nhiệt độ chảo áp mặt bánh.', '[\"Lỗi 1 — Khuấy bột quá lâu: Làm phát triển mạng gluten khiến Pancake bị dai. Chỉ khuấy vừa tan bột khô (vẫn còn vài gợn li ti là chuẩn).\",\"Lỗi 2 — Bỏ qua thời gian bột nghỉ: Hãy để âu bột nghỉ 10 phút giúp tinh bột ngậm ẩm và Baking Soda kịp hoạt hóa.\",\"Lỗi 3 — Đong thiếu cân bằng lỏng\/khô: Dùng Ca đong đo đúng 180ml Sữa tươi Vinamilk cho 150g Bột mì đa dụng Meizan.\",\"Lỗi 4 & 5 — Chảo quá nóng hoặc lật bánh quá sớm: Giữ lửa vừa nhỏ và chỉ lật khi mặt bánh nổi bọt khí vỡ đều quanh mép.\"]', NULL, NULL, NULL, 1);

DROP PROCEDURE IF EXISTS sp_adjust_variant_stock;
DROP PROCEDURE IF EXISTS sp_cancel_order_restore_stock;

DELIMITER //
CREATE PROCEDURE sp_adjust_variant_stock(IN p_product_id INT, IN p_option_index INT, IN p_qty_delta INT)
BEGIN
    DECLARE v_cur_stock INT DEFAULT 0;
    SELECT stock_qty INTO v_cur_stock
    FROM product_variants
    WHERE product_id = p_product_id AND option_index = p_option_index
    FOR UPDATE;

    IF (v_cur_stock + p_qty_delta) < 0 THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'So luong ton kho khong du de thuc hien giao dich.';
    END IF;

    UPDATE product_variants
    SET stock_qty = stock_qty + p_qty_delta
    WHERE product_id = p_product_id AND option_index = p_option_index;
END //

CREATE PROCEDURE sp_cancel_order_restore_stock(IN p_order_id INT)
BEGIN
    DECLARE v_status VARCHAR(30);
    SELECT status INTO v_status FROM orders WHERE id = p_order_id FOR UPDATE;

    IF v_status IS NULL THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Khong tim thay don hang.';
    END IF;

    IF v_status = 'cancelled' OR v_status = 'completed' THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Don hang khong con o trang thai cho phep huy.';
    END IF;

    UPDATE product_variants pv
    INNER JOIN order_items oi ON oi.product_id = pv.product_id AND oi.option_index = pv.option_index
    SET pv.stock_qty = pv.stock_qty + oi.quantity
    WHERE oi.order_id = p_order_id;

    UPDATE orders SET status = 'cancelled' WHERE id = p_order_id;
END //
DELIMITER ;
SET FOREIGN_KEY_CHECKS = 1;
