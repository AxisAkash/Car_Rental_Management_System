-- Adds only the two demo accounts used by the "Try as member / admin" buttons.
-- Safe to run on a live database: it inserts nothing else and skips existing emails.
-- The passwords are hashes of long random strings nobody knows, so these accounts
-- can only be opened through the demo buttons (DEMO_MODE = true).

INSERT IGNORE INTO users (name, email, password_hash, role, address, phone) VALUES
('Demo Admin', 'demo.admin@nordvale.demo', '$2y$10$hzV6lMS4ZsYRl.2fttxL4eAM.9WCL1EUL1QiR0soCNXV6RejU9L7u', 'admin', 'Gulshan Avenue, Dhaka 1212', '+880 1700-000001'),
('Demo Member', 'demo.member@nordvale.demo', '$2y$10$sZpgQvtKdrA0BNxXGJZIa.X2nCQspAjAmsYhjTGQ1hCA4QGsUMgCC', 'member', 'Road 27, Dhanmondi, Dhaka 1209', '+880 1700-000002');
