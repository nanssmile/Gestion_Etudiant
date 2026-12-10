USE gestion_etudiants;

ALTER TABLE users
  ADD COLUMN photo VARCHAR(255) NULL AFTER role;
