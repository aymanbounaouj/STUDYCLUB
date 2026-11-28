-- REVIEW ONLY / BLOCKED. No automatic runner exists.
-- Requires approved recovery, an explicitly approved non-original target and validated duplicates.
-- First acceptance is on an approved empty disposable database; live activation is separate.
-- Existing memberships are retained as active membership records; no applications are inferred.
-- Duplicate pairs must be reviewed separately: this proposal never deletes or merges legacy data.
-- DDL implicitly commits in MariaDB. Never use a protected or institutional target for rehearsal.
ALTER TABLE membres ADD CONSTRAINT uq_membres_user_club UNIQUE (id_user,id_club);
CREATE TABLE membership_applications (
 id_application BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
 id_user INT NOT NULL,
 id_club INT NOT NULL,
 statut ENUM('pending','approved','rejected','cancelled') NOT NULL DEFAULT 'pending',
 requested_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 reviewed_at DATETIME NULL,
 reviewed_by INT NULL,
 UNIQUE KEY uq_application_user_club(id_user,id_club),
 KEY ix_application_club_status(id_club,statut,requested_at,id_application),
 FOREIGN KEY(id_user) REFERENCES users(id_user) ON DELETE RESTRICT,
 FOREIGN KEY(id_club) REFERENCES clubs(id_club) ON DELETE RESTRICT,
 FOREIGN KEY(reviewed_by) REFERENCES users(id_user) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
