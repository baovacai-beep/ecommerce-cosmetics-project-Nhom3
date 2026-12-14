-- ============================================================================
-- BAKEMATE MIGRATION ROLLBACK: ADMIN & STAFF V2
-- Kiem tra du lieu truoc khi quay lai phien ban ung dung cu.
-- Giu schema mo rong de bao toan du lieu duoc ghi sau khi nang cap.
-- Khoi phuc schema cu chinh xac can dung ban backup truoc nang cap tren DB rieng.
-- Xuat rieng cac thay doi phat sinh sau backup truoc khi chuyen DB.
-- ============================================================================

SET NAMES utf8mb4;

-- Ung dung cu can duoc kiem thu tren ban sao voi cac dung cu chua lien ket.
SELECT COUNT(*) AS unlinked_recipe_tools FROM recipe_tools WHERE product_id IS NULL;
