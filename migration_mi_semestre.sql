USE gestion_etudiants;

ALTER TABLE users
  ADD COLUMN nom VARCHAR(100) NULL AFTER id,
  ADD COLUMN role ENUM('admin','secretaire') NOT NULL DEFAULT 'secretaire' AFTER password,
  ADD COLUMN created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP;

ALTER TABLE departements
  ADD COLUMN code VARCHAR(10) NULL AFTER nom,
  ADD COLUMN prefixe TINYINT UNSIGNED NULL AFTER code;

UPDATE departements SET code='THEO', prefixe=10 WHERE nom LIKE '%Théo%';
UPDATE departements SET code='GES', prefixe=20 WHERE nom LIKE '%Gestion%';
UPDATE departements SET code='INFO', prefixe=30 WHERE nom LIKE '%Inform%';
UPDATE departements SET code='DROIT', prefixe=40 WHERE nom LIKE '%Droit%';

ALTER TABLE departements
  MODIFY code VARCHAR(10) NOT NULL,
  MODIFY prefixe TINYINT UNSIGNED NOT NULL,
  ADD UNIQUE KEY uq_departements_code (code),
  ADD UNIQUE KEY uq_departements_prefixe (prefixe);

UPDATE etudiants SET matricule = 30000 WHERE matricule LIKE 'INF-%';
UPDATE etudiants SET matricule = 20000 WHERE matricule LIKE 'GES-%';
ALTER TABLE etudiants MODIFY matricule INT UNSIGNED NOT NULL;

CREATE TABLE IF NOT EXISTS inscriptions (
  id INT AUTO_INCREMENT PRIMARY KEY,
  student_id INT UNSIGNED NOT NULL,
  annee_academique VARCHAR(9) NOT NULL,
  type ENUM('inscription','reinscription') NOT NULL,
  statut ENUM('en_attente','validee','refusee') NOT NULL DEFAULT 'en_attente',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_inscription_etudiant_annee (student_id, annee_academique),
  FOREIGN KEY (student_id) REFERENCES etudiants(matricule) ON DELETE CASCADE
);
