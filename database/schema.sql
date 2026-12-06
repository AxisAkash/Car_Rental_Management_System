-- Database is already created on InfinityFree.
-- Do not create database here.
-- USE statement removed because phpMyAdmin already selected the database.
SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS login_attempts;
DROP TABLE IF EXISTS remember_tokens;
DROP TABLE IF EXISTS payments;
DROP TABLE IF EXISTS blogs;
DROP TABLE IF EXISTS orders;
DROP TABLE IF EXISTS cars;
DROP TABLE IF EXISTS users;
SET FOREIGN_KEY_CHECKS = 1;

CREATE TABLE users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(120) NOT NULL,
    email VARCHAR(160) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    role ENUM('admin','member') NOT NULL DEFAULT 'member',
    profile_picture VARCHAR(255) NULL,
    address TEXT NOT NULL,
    phone VARCHAR(35) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_users_role (role),
    INDEX idx_users_email (email)
) ENGINE=InnoDB;

CREATE TABLE cars (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(150) NOT NULL,
    model VARCHAR(120) NOT NULL,
    type VARCHAR(60) NOT NULL,
    price_per_day DECIMAL(10,2) NOT NULL,
    availability_status ENUM('available','unavailable') NOT NULL DEFAULT 'available',
    image_path VARCHAR(255) NULL,
    description TEXT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_cars_type (type),
    INDEX idx_cars_status (availability_status),
    CHECK (price_per_day > 0)
) ENGINE=InnoDB;

CREATE TABLE orders (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    car_id INT NOT NULL,
    start_date DATE NOT NULL,
    end_date DATE NOT NULL,
    total_cost DECIMAL(10,2) NOT NULL,
    status ENUM('pending','confirmed','cancelled') NOT NULL DEFAULT 'pending',
    payment_method VARCHAR(40) NULL,
    order_date TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_orders_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    CONSTRAINT fk_orders_car FOREIGN KEY (car_id) REFERENCES cars(id) ON DELETE RESTRICT,
    INDEX idx_orders_user (user_id),
    INDEX idx_orders_car (car_id),
    INDEX idx_orders_status (status),
    INDEX idx_orders_dates (start_date, end_date),
    CHECK (end_date > start_date),
    CHECK (total_cost >= 0)
) ENGINE=InnoDB;

CREATE TABLE payments (
    id INT AUTO_INCREMENT PRIMARY KEY,
    order_id INT NOT NULL,
    amount DECIMAL(10,2) NOT NULL,
    payment_method ENUM('credit_card','bkash','nagad','bank_transfer','cash_on_delivery') NOT NULL,
    transaction_id VARCHAR(120) NULL,
    payment_date TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_payments_order FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE,
    INDEX idx_payments_order (order_id),
    CHECK (amount >= 0)
) ENGINE=InnoDB;

CREATE TABLE blogs (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    title VARCHAR(180) NOT NULL,
    content TEXT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_blogs_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_blogs_user (user_id),
    INDEX idx_blogs_created (created_at)
) ENGINE=InnoDB;

-- Extra support table for secure Remember Me login. It does not alter the shared schema.
CREATE TABLE remember_tokens (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    token_hash CHAR(64) NOT NULL UNIQUE,
    expires_at DATETIME NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_remember_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_remember_expires (expires_at)
) ENGINE=InnoDB;

CREATE TABLE login_attempts (
    id INT AUTO_INCREMENT PRIMARY KEY,
    email VARCHAR(160) NOT NULL,
    ip_address VARCHAR(45) NOT NULL,
    attempted_at DATETIME NOT NULL,
    INDEX idx_login_attempts_lookup (email, ip_address, attempted_at)
) ENGINE=InnoDB;

-- Demo accounts used by the "Try as member / admin" buttons (DEMO_MODE).
-- Their passwords are long random strings nobody knows, so they can only be
-- opened through the demo buttons. Create your real admin with database/create-admin.php.
INSERT INTO users (name, email, password_hash, role, address, phone) VALUES
('Demo Admin', 'demo.admin@nordvale.demo', '$2y$10$hzV6lMS4ZsYRl.2fttxL4eAM.9WCL1EUL1QiR0soCNXV6RejU9L7u', 'admin', 'Gulshan Avenue, Dhaka 1212', '+880 1700-000001'),
('Demo Member', 'demo.member@nordvale.demo', '$2y$10$sZpgQvtKdrA0BNxXGJZIa.X2nCQspAjAmsYhjTGQ1hCA4QGsUMgCC', 'member', 'Dhanmondi, Dhaka 1209', '+880 1700-000002');

INSERT INTO cars (name, model, type, price_per_day, availability_status, image_path, description) VALUES
('Toyota Corolla Premium', '2022 Hybrid', 'Private car', 4500.00, 'available', 'assets/images/fleet-sedan.svg', 'Comfortable fuel-efficient private car for family and city trips.'),
('Honda Civic Executive', '2023 Turbo', 'Private car', 6200.00, 'available', 'assets/images/fleet-sedan.svg', 'Stylish sedan with premium interior and smooth driving performance.'),
('Noah Microbus Comfort', '2021', 'Microbus', 8500.00, 'available', 'assets/images/fleet-microbus.svg', 'Spacious microbus suitable for family tours and group travel.'),
('Mitsubishi L200 Carrier', '2020', 'Pick-up', 7800.00, 'available', 'assets/images/fleet-pickup.svg', 'Reliable pick-up for light goods transport and commercial trips.'),
('Toyota Prado Luxury', '2023', 'SUV', 14500.00, 'available', 'assets/images/fleet-suv.svg', 'Premium SUV for VIP travel, long-distance comfort, and business events.'),
('BMW 5 Series Elite', '2022', 'Luxury car', 22500.00, 'unavailable', 'assets/images/fleet-executive.svg', 'Luxury executive car for premium client and event rental.');

INSERT INTO blogs (user_id, title, content) VALUES
(2, 'Smooth booking experience', 'The system made it easy to browse cars, generate an invoice, and confirm payment.'),
(1, 'Admin moderation notice', 'Please keep blog posts helpful and relevant to rental experiences.');
