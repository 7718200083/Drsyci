CREATE TABLE IF NOT EXISTS remember_tokens (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id INT UNSIGNED NOT NULL,
  selector CHAR(24) CHARACTER SET ascii COLLATE ascii_bin NOT NULL UNIQUE,
  validator_hash CHAR(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  password_fingerprint CHAR(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  expires_at DATETIME NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_remember_token_user (user_id),
  INDEX idx_remember_token_expires (expires_at),
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);
