CREATE DATABASE IF NOT EXISTS gestion_etudiants CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE gestion_etudiants;

CREATE TABLE IF NOT EXISTS users (
  id       INT AUTO_INCREMENT PRIMARY KEY,
  nom      VARCHAR(100) NULL,
  email    VARCHAR(150) NOT NULL UNIQUE,
  password VARCHAR(255) NOT NULL,
  role     ENUM('admin','secretaire') NOT NULL DEFAULT 'secretaire',
  photo    VARCHAR(255) NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS departements (
  id      INT AUTO_INCREMENT PRIMARY KEY,
  nom     VARCHAR(100) NOT NULL UNIQUE,
  code    VARCHAR(10) NOT NULL UNIQUE,
  prefixe TINYINT UNSIGNED NOT NULL UNIQUE
);

CREATE TABLE IF NOT EXISTS parcours (
  id             INT AUTO_INCREMENT PRIMARY KEY,
  departement_id INT NOT NULL,
  nom            VARCHAR(100) NOT NULL,
  UNIQUE (departement_id, nom),
  FOREIGN KEY (departement_id) REFERENCES departements(id) ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS etudiants (
  id             INT AUTO_INCREMENT PRIMARY KEY,
  matricule      INT UNSIGNED NOT NULL UNIQUE,
  nom            VARCHAR(80)  NOT NULL,
  prenom         VARCHAR(80)  NOT NULL,
  email          VARCHAR(150) NOT NULL UNIQUE,
  telephone      VARCHAR(16)  NULL,
  date_naissance DATE         NOT NULL,
  lieu_naissance VARCHAR(100) NULL,
  sexe           ENUM('M','F') NOT NULL,
  nationalite    VARCHAR(60)  NOT NULL DEFAULT 'Malagasy',
  adresse        VARCHAR(255) NULL,
  ville          VARCHAR(100) NOT NULL,
  niveau         ENUM('L1','L2','L3','M1','M2') NOT NULL,
  annee_univ     VARCHAR(9)   NOT NULL,
  departement_id INT NOT NULL,
  parcours_id    INT NOT NULL,
  photo          VARCHAR(255) NULL,
  contact_urgence VARCHAR(150) NULL,
  interets       VARCHAR(255) NULL,
  newsletter     TINYINT(1) NOT NULL DEFAULT 0,
  created_at     TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  deleted_at     DATETIME NULL DEFAULT NULL,
  INDEX idx_etudiants_deleted_at (deleted_at),
  FOREIGN KEY (departement_id) REFERENCES departements(id),
  FOREIGN KEY (parcours_id)    REFERENCES parcours(id)
);

CREATE TABLE IF NOT EXISTS inscriptions (
  id               INT AUTO_INCREMENT PRIMARY KEY,
  student_id       INT UNSIGNED NOT NULL,
  annee_academique VARCHAR(9) NOT NULL,
  type             ENUM('inscription','reinscription') NOT NULL,
  statut           ENUM('en_attente','validee','refusee') NOT NULL DEFAULT 'en_attente',
  created_at       TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  UNIQUE (student_id, annee_academique),
  FOREIGN KEY (student_id) REFERENCES etudiants(matricule) ON UPDATE CASCADE ON DELETE CASCADE
);

INSERT INTO departements (nom, code, prefixe) VALUES
 ('Théologie','THEO',10),
 ('Gestion','GES',20),
 ('Informatique','INFO',30);
INSERT INTO parcours (departement_id, nom) VALUES
 (3,'Génie logiciel'),(3,'Réseaux et systèmes'),
 (2,'Comptabilité et finance'),(2,'Marketing'),
 (1,'Théologie biblique'),(1,'Théologie pratique');

-- Compte de test : admin@example.com / admin123 (mot de passe stocké sous forme de hash)
INSERT INTO users (nom, email, password, role) VALUES ('Administrateur', 'admin@example.com', '$2y$10$Q/Rj9b3SzqIu/5Yvjx.C8OGzzSMLzpYwLgRQZ8RsTSGFi0m3w1MuW', 'admin');

-- Au moins 20 étudiants
INSERT INTO etudiants (matricule, nom, prenom, email, telephone, date_naissance, lieu_naissance, sexe, nationalite, ville, niveau, annee_univ, departement_id, parcours_id, interets, newsletter) VALUES
 (30000,'Rakoto','Aina','aina.rakoto@example.mg','0341234567','2005-03-14','Antananarivo','F','Malagasy','Antananarivo','L2','2026-2027',3,1,'Informatique,Musique',1),
 (30001,'Rasoanaivo','Mialy','mialy.rasoanaivo@example.mg','0342345678','2004-08-21','Fianarantsoa','F','Malagasy','Fianarantsoa','L3','2026-2027',3,2,'Lecture,Musique',1),
 (30002,'Andrianarivelo','Tiana','tiana.andrianarivelo@example.mg','0323456789','2005-01-17','Antsirabe','M','Malagasy','Antsirabe','L1','2026-2027',3,1,'Sport,Informatique',0),
 (30003,'Razafindrabe','Lova','lova.razafindrabe@example.mg','0334567890','2003-12-05','Mahajanga','F','Malagasy','Mahajanga','L3','2026-2027',3,2,'Voyage,Art',1),
 (30004,'Randrianasolo','Hery','hery.randrianasolo@example.mg','0345678901','2005-05-09','Antananarivo','M','Malagasy','Antananarivo','L1','2026-2027',3,1,'Sport',0),
 (30005,'Raharison','Ny','ny.raharison@example.mg','0326789012','2004-09-12','Toamasina','F','Malagasy','Toamasina','L2','2026-2027',3,2,'Informatique,Musique',1),
 (30006,'Ratsimba','Zo','zo.ratsimba@example.mg','0337890123','2005-02-28','Toliara','M','Malagasy','Toliara','L1','2026-2027',3,1,'Lecture',0),
 (30007,'Fanomezantsoa','Sitraka','sitraka.fanomezantsoa@example.mg','0348901234','2004-06-16','Antananarivo','M','Malagasy','Antananarivo','L2','2026-2027',3,2,'Sport,Voyage',1),
 (20000,'Randria','Tojo','tojo.randria@example.mg','0331122334','2004-11-02','Toamasina','M','Malagasy','Toamasina','L3','2026-2027',2,3,'Sport',0),
 (20001,'Razafy','Noro','noro.razafy@example.mg','0342233445','2005-04-10','Antananarivo','F','Malagasy','Antananarivo','L1','2026-2027',2,2,'Lecture,Musique',1),
 (20002,'Rakotomalala','Dina','dina.rakotomalala@example.mg','0323344556','2004-02-18','Fianarantsoa','F','Malagasy','Fianarantsoa','L2','2026-2027',2,3,'Voyage',0),
 (20003,'Andriamihaja','Mika','mika.andriamihaja@example.mg','0334455667','2003-10-23','Mahajanga','M','Malagasy','Mahajanga','L3','2026-2027',2,2,'Informatique',1),
 (20004,'Ravelomanana','Soa','soa.ravelomanana@example.mg','0345566778','2005-07-01','Antsirabe','F','Malagasy','Antsirabe','L1','2026-2027',2,3,'Art,Musique',1),
 (20005,'Ramiaramanana','Tantely','tantely.ramiaramanana@example.mg','0326677889','2004-12-19','Antananarivo','F','Malagasy','Antananarivo','L2','2026-2027',2,2,'Sport',0),
 (20006,'Herimanana','Jean','jean.herimanana@example.mg','0337788990','2003-09-27','Toliara','M','Malagasy','Toliara','L3','2026-2027',2,3,'Lecture',1),
 (10000,'Rafalimanana','Eva','eva.rafalimanana@example.mg','0348899001','2005-03-30','Antananarivo','F','Malagasy','Antananarivo','L1','2026-2027',1,5,'Lecture,Art',1),
 (10001,'Rajaonarison','Paul','paul.rajaonarison@example.mg','0329900112','2004-05-08','Toamasina','M','Malagasy','Toamasina','L2','2026-2027',1,6,'Musique',0),
 (10002,'Rabearivelo','Fara','fara.rabearivelo@example.mg','0331011223','2003-11-14','Fianarantsoa','F','Malagasy','Fianarantsoa','L3','2026-2027',1,5,'Voyage',1),
 (10003,'Ramiandrisoa','Mamy','mamy.ramiandrisoa@example.mg','0342122334','2005-01-25','Mahajanga','M','Malagasy','Mahajanga','L1','2026-2027',1,6,'Sport',0),
 (10004,'Rasolofomanana','Haja','haja.rasolofomanana@example.mg','0323233445','2004-07-07','Antsirabe','F','Malagasy','Antsirabe','L2','2026-2027',1,5,'Lecture,Informatique',1);

INSERT INTO inscriptions (student_id, annee_academique, type, statut) VALUES
 (30000,'2026-2027','inscription','validee'),
 (30001,'2026-2027','inscription','validee'),
 (20000,'2026-2027','inscription','validee'),
 (10000,'2026-2027','inscription','validee');
