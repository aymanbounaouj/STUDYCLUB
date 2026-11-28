-- PROPOSAL ONLY. No USE statement, no original DB target, no execution authorization.
-- Existing users stay active; no passwords or roles are rewritten.
ALTER TABLE users
  ADD COLUMN is_active TINYINT(1) NOT NULL DEFAULT 1,
  ADD COLUMN session_version BIGINT UNSIGNED NOT NULL DEFAULT 0;
CREATE TABLE account_policy_lock (id TINYINT PRIMARY KEY) ENGINE=InnoDB;
INSERT INTO account_policy_lock (id) VALUES (1);
CREATE TABLE account_audit (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  actor_id INT NOT NULL,
  target_id INT NOT NULL,
  action ENUM('disable','reactivate','role','revoke','provision','bootstrap') NOT NULL,
  previous_role VARCHAR(16) NULL,
  next_role VARCHAR(16) NOT NULL,
  previous_active TINYINT(1) NULL,
  next_active TINYINT(1) NOT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (actor_id) REFERENCES users(id_user) ON DELETE RESTRICT,
  FOREIGN KEY (target_id) REFERENCES users(id_user) ON DELETE RESTRICT
) ENGINE=InnoDB;
