-- 004: members are deactivated, never deleted, so orders and payments stay intact.
-- The orders -> users foreign key changes from ON DELETE CASCADE to RESTRICT:
-- the database itself now refuses to delete a user who has rental history.

ALTER TABLE users
    ADD COLUMN is_active TINYINT(1) NOT NULL DEFAULT 1 AFTER role,
    ADD INDEX idx_users_active (is_active);

ALTER TABLE orders DROP FOREIGN KEY fk_orders_user;

ALTER TABLE orders
    ADD CONSTRAINT fk_orders_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE RESTRICT;

INSERT IGNORE INTO schema_migrations (migration) VALUES ('004_deactivate_members_instead_of_delete');
