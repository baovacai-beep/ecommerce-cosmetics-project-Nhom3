-- ============================================================================
-- BAKEMATE MIGRATION ROLLBACK: STAGE 3B RECIPE FAVORITES & RECIPE REVIEWS
-- Canh bao: Chi chay rollback khi can go bo hoan toan 2 bang moi trong QA/Staging.
-- ============================================================================

SET NAMES utf8mb4;

DROP TABLE IF EXISTS recipe_reviews;
DROP TABLE IF EXISTS recipe_favorites;
