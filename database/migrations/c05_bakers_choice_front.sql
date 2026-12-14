-- Apply only after verifying product 1 and both expected image rows on the target.
-- Backup the two product_images rows before applying; do not import the full seed.
BEGIN;
UPDATE product_images
SET sort_order = CASE image_path
    WHEN 'images/products/bot-mi-baker-s-choice-so-8-1.webp' THEN 2
    WHEN 'images/products/bot-mi-baker-s-choice-so-8-2.webp' THEN 1
    ELSE sort_order END
WHERE product_id = 1
  AND image_path IN (
    'images/products/bot-mi-baker-s-choice-so-8-1.webp',
    'images/products/bot-mi-baker-s-choice-so-8-2.webp'
  );
COMMIT;

-- Verify: the -2.webp row has sort_order 1 and the -1.webp row has 2.
-- Rollback if needed: restore both rows' backed-up sort_order values by id.
