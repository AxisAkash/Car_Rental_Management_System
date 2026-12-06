-- 003: add the "completed" order status and keep a history of every status change.
-- Existing rows keep their status; the ENUM only gains a value.

ALTER TABLE orders
    MODIFY status ENUM('pending','confirmed','completed','cancelled') NOT NULL DEFAULT 'pending';

CREATE TABLE IF NOT EXISTS order_status_history (
    id INT AUTO_INCREMENT PRIMARY KEY,
    order_id INT NOT NULL,
    from_status VARCHAR(20) NULL,
    to_status VARCHAR(20) NOT NULL,
    changed_by INT NULL,
    note VARCHAR(255) NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_history_order FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE,
    CONSTRAINT fk_history_user FOREIGN KEY (changed_by) REFERENCES users(id) ON DELETE SET NULL,
    INDEX idx_history_order (order_id, created_at)
) ENGINE=InnoDB;

INSERT IGNORE INTO schema_migrations (migration) VALUES ('003_order_completed_status_and_history');
