USE gestion_etudiants;

ALTER TABLE etudiants
  ADD COLUMN deleted_at DATETIME NULL DEFAULT NULL,
  ADD INDEX idx_etudiants_deleted_at (deleted_at);
