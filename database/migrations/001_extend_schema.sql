-- Migration 001: расширение схемы «ТрекеPet» под требования ТЗ.
-- Применять на существующую базу trekepet_db. Данные сохраняются.

ALTER TABLE Users
    ADD COLUMN is_blocked TINYINT(1) NOT NULL DEFAULT 0 AFTER role,
    ADD COLUMN blocked_at DATETIME NULL DEFAULT NULL AFTER is_blocked;

ALTER TABLE Pets
    ADD COLUMN is_sterilized TINYINT(1) NULL DEFAULT NULL AFTER weight;

ALTER TABLE Events
    ADD COLUMN category VARCHAR(32) NULL DEFAULT NULL AFTER event_type,
    ADD COLUMN created_by INT NULL DEFAULT NULL AFTER event_date,
    ADD KEY idx_events_pet_date (id_pet, event_date),
    ADD CONSTRAINT fk_events_created_by FOREIGN KEY (created_by) REFERENCES Users(id_user) ON DELETE SET NULL;

UPDATE Events SET category = 'other' WHERE category IS NULL;

CREATE TABLE IF NOT EXISTS Weight_Log (
    id_weight INT NOT NULL AUTO_INCREMENT,
    id_pet INT NOT NULL,
    weight DECIMAL(6,2) NOT NULL,
    measured_at DATETIME NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id_weight),
    KEY idx_weight_pet_date (id_pet, measured_at),
    CONSTRAINT fk_weight_pet FOREIGN KEY (id_pet) REFERENCES Pets(id_pet) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO Weight_Log (id_pet, weight, measured_at)
SELECT p.id_pet, p.weight, NOW()
  FROM Pets p
 WHERE p.weight IS NOT NULL
   AND NOT EXISTS (SELECT 1 FROM Weight_Log w WHERE w.id_pet = p.id_pet);

ALTER TABLE Reminders
    MODIFY COLUMN id_event INT NULL DEFAULT NULL,
    ADD COLUMN id_pet INT NULL DEFAULT NULL AFTER id_event,
    ADD COLUMN repeat_interval INT NULL DEFAULT NULL AFTER remind_date,
    ADD COLUMN repeat_unit ENUM('day','week','month','year') NULL DEFAULT NULL AFTER repeat_interval,
    ADD COLUMN repeat_until DATE NULL DEFAULT NULL AFTER repeat_unit,
    ADD KEY idx_reminders_pet_date (id_pet, remind_date),
    ADD CONSTRAINT fk_reminders_pet FOREIGN KEY (id_pet) REFERENCES Pets(id_pet) ON DELETE CASCADE;

UPDATE Reminders r
JOIN Events e ON e.id_event = r.id_event
SET r.id_pet = e.id_pet
WHERE r.id_pet IS NULL;

ALTER TABLE Vet_Access
    ADD COLUMN access_type ENUM('temporary','permanent') NOT NULL DEFAULT 'permanent' AFTER id_pet,
    ADD COLUMN expires_at DATETIME NULL DEFAULT NULL AFTER access_type,
    ADD COLUMN is_active TINYINT(1) NOT NULL DEFAULT 1 AFTER expires_at,
    ADD COLUMN revoked_at DATETIME NULL DEFAULT NULL AFTER is_active;

ALTER TABLE Family_Access
    ADD COLUMN created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP;

CREATE TABLE IF NOT EXISTS Vet_Comments (
    id_comment INT NOT NULL AUTO_INCREMENT,
    id_pet INT NOT NULL,
    id_event INT NULL DEFAULT NULL,
    id_vet INT NOT NULL,
    comment TEXT NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id_comment),
    KEY idx_comments_pet (id_pet, created_at),
    CONSTRAINT fk_comments_pet FOREIGN KEY (id_pet) REFERENCES Pets(id_pet) ON DELETE CASCADE,
    CONSTRAINT fk_comments_event FOREIGN KEY (id_event) REFERENCES Events(id_event) ON DELETE CASCADE,
    CONSTRAINT fk_comments_vet FOREIGN KEY (id_vet) REFERENCES Users(id_user) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Индекс для выборки активных доступов врача.
ALTER TABLE Vet_Access
    ADD KEY idx_vet_access_active (id_vet, is_active, expires_at);
