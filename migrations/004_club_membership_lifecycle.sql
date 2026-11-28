-- Owner-ratified lifecycle. Apply after 001 and 002. 003 was a CLI-only preview.
-- Apply offline after a verified backup. MariaDB commits each DDL statement.
ALTER TABLE clubs
  ADD COLUMN archived_at DATETIME NULL,
  ADD COLUMN lifecycle_version BIGINT UNSIGNED NOT NULL DEFAULT 0;

ALTER TABLE membres
  ADD COLUMN ended_at DATETIME NULL,
  ADD KEY ix_membership_club_active (id_club, ended_at, id_membre);

CREATE TABLE club_membership_audit (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  actor_id INT NOT NULL,
  club_id INT NOT NULL,
  member_id INT NULL,
  action ENUM('archive','reactivate','leave','remove') NOT NULL,
  reason VARCHAR(500) NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_membership_termination (member_id),
  KEY ix_lifecycle_club_history (club_id, id),
  FOREIGN KEY (actor_id) REFERENCES users(id_user) ON DELETE RESTRICT,
  FOREIGN KEY (club_id) REFERENCES clubs(id_club) ON DELETE RESTRICT,
  FOREIGN KEY (member_id) REFERENCES membres(id_membre) ON DELETE RESTRICT,
  CONSTRAINT ck_lifecycle_audit_details CHECK (
    (action IN ('archive','reactivate') AND member_id IS NULL AND reason IS NULL) OR
    (action='leave' AND member_id IS NOT NULL AND reason IS NULL) OR
    (action='remove' AND member_id IS NOT NULL AND reason IS NOT NULL AND CHAR_LENGTH(TRIM(reason))>0)
  )
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
