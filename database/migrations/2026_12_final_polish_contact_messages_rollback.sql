-- ============================================================================
-- BAKEMATE ROLLBACK: FINAL FUNCTIONAL POLISH — CONTACT MESSAGES
-- Chi dung khi can hoan tac migration bo sung bang `contact_messages` (34 -> 33 bang).
-- Khong anh huong den bang `contacts` hoac `contacts.staff_reply`.
-- ============================================================================

DROP TABLE IF EXISTS contact_messages;
