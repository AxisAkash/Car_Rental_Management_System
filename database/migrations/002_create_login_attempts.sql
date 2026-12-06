-- 002: failed login attempts for throttling (5 per email + IP per 15 minutes).

CREATE TABLE IF NOT EXISTS login_attempts (
    id INT AUTO_INCREMENT PRIMARY KEY,
    email VARCHAR(160) NOT NULL,
    ip_address VARCHAR(45) NOT NULL,
    attempted_at DATETIME NOT NULL,
    INDEX idx_login_attempts_lookup (email, ip_address, attempted_at)
) ENGINE=InnoDB;

INSERT IGNORE INTO schema_migrations (migration) VALUES ('002_create_login_attempts');
