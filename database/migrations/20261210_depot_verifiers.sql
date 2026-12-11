-- Safe additive migration for databases created before depot_verifiers was added.
-- Take a backup and review the target schema before applying.
CREATE TABLE IF NOT EXISTS depot_verifiers (
  depot_id INT UNSIGNED NOT NULL,
  user_id INT UNSIGNED NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (depot_id, user_id),
  CONSTRAINT fk_verifier_depot FOREIGN KEY (depot_id) REFERENCES depots(id) ON DELETE CASCADE,
  CONSTRAINT fk_verifier_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  INDEX idx_verifier_user (user_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Assignments are deployment-specific. Add only reviewed, authorized user/depot IDs, e.g.:
-- INSERT INTO depot_verifiers (depot_id, user_id) VALUES (REAL_DEPOT_ID, REAL_VERIFIER_USER_ID);
