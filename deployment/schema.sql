-- Data-free baseline proposal for an approved EMPTY installation only.
-- No USE/CREATE DATABASE statements. Never run against existing or original data.
-- Membership/account lifecycle migrations are separate approvals.

-- TABLE USERS
CREATE TABLE users (
  id_user INT AUTO_INCREMENT PRIMARY KEY,
  nom VARCHAR(100) NOT NULL,
  prenom VARCHAR(100) NOT NULL,
  email VARCHAR(150) UNIQUE NOT NULL,
  mot_de_passe VARCHAR(255) NOT NULL,
  role ENUM('admin','etudiant','encadrant') DEFAULT 'etudiant',
  date_creation DATETIME DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- TABLE CLUBS
CREATE TABLE clubs (
  id_club INT AUTO_INCREMENT PRIMARY KEY,
  nom_club VARCHAR(100) NOT NULL,
  description TEXT,
  responsable_id INT,
  date_creation DATETIME DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (responsable_id) REFERENCES users(id_user) ON DELETE SET NULL
) ENGINE=InnoDB;

-- TABLE MEMBRES
CREATE TABLE membres (
  id_membre INT AUTO_INCREMENT PRIMARY KEY,
  id_user INT NOT NULL,
  id_club INT NOT NULL,
  role_membre ENUM('Président','Secrétaire','Membre') DEFAULT 'Membre',
  date_adhesion DATE DEFAULT (CURRENT_DATE),
  FOREIGN KEY (id_user) REFERENCES users(id_user) ON DELETE CASCADE,
  FOREIGN KEY (id_club) REFERENCES clubs(id_club) ON DELETE CASCADE
) ENGINE=InnoDB;

-- TABLE EVENEMENTS
CREATE TABLE evenements (
  id_event INT AUTO_INCREMENT PRIMARY KEY,
  titre VARCHAR(150) NOT NULL,
  description TEXT,
  date_event DATE NOT NULL,
  id_club INT,
  statut ENUM('à venir','terminé') DEFAULT 'à venir',
  FOREIGN KEY (id_club) REFERENCES clubs(id_club) ON DELETE CASCADE
) ENGINE=InnoDB;

-- TABLE MESSAGES
CREATE TABLE messages (
  id_msg INT AUTO_INCREMENT PRIMARY KEY,
  id_emetteur INT NOT NULL,
  id_recepteur INT NOT NULL,
  contenu TEXT NOT NULL,
  date_envoi DATETIME DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (id_emetteur) REFERENCES users(id_user),
  FOREIGN KEY (id_recepteur) REFERENCES users(id_user)
) ENGINE=InnoDB;

-- TABLE NOTIFICATIONS (optionnelle)
CREATE TABLE notifications (
  id_notif INT AUTO_INCREMENT PRIMARY KEY,
  message TEXT NOT NULL,
  id_user INT,
  date_notif DATETIME DEFAULT CURRENT_TIMESTAMP,
  lu BOOLEAN DEFAULT FALSE,
  FOREIGN KEY (id_user) REFERENCES users(id_user)
) ENGINE=InnoDB;
