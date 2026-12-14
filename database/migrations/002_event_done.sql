-- Migration 002: отметка выполнения записей дневника.
-- Применять на существующую базу trekepet_db. Данные сохраняются.

ALTER TABLE Events
    ADD COLUMN is_done TINYINT(1) NOT NULL DEFAULT 0 AFTER created_by,
    ADD COLUMN done_at DATETIME NULL DEFAULT NULL AFTER is_done,
    ADD KEY idx_events_pet_done (id_pet, is_done);
