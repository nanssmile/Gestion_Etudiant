-- Autorise les liens d'inscription à suivre automatiquement un changement de matricule.
ALTER TABLE inscriptions
  DROP FOREIGN KEY inscriptions_ibfk_1;

ALTER TABLE inscriptions
  ADD CONSTRAINT inscriptions_ibfk_1
  FOREIGN KEY (student_id) REFERENCES etudiants(matricule)
  ON UPDATE CASCADE
  ON DELETE CASCADE;
