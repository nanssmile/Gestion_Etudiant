CREATE TABLE IF NOT EXISTS inscriptions (
  id INT NOT NULL AUTO_INCREMENT,
  student_id INT UNSIGNED NOT NULL,
  annee_academique VARCHAR(9) COLLATE utf8mb4_unicode_ci NOT NULL,
  type ENUM('inscription', 'reinscription') COLLATE utf8mb4_unicode_ci NOT NULL,
  statut ENUM('en_attente', 'validee', 'refusee') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'en_attente',
  created_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_inscription_etudiant_annee (student_id, annee_academique),
  CONSTRAINT inscriptions_ibfk_1
    FOREIGN KEY (student_id) REFERENCES etudiants (matricule)
    ON DELETE CASCADE
    ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
