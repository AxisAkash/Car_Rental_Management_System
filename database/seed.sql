-- Demo data for a fresh local database:  php database/migrate.php --seed
-- Never run this on a database that already holds real customers.
--
-- Every password below is the hash of a long random string that nobody knows.
-- The demo accounts are opened with the "Try as member / admin" buttons (DEMO_MODE).
-- Create your own admin with:  php database/create-admin.php "Your Name" you@example.com
-- Dates are relative to today, so the dashboard always shows recent activity.

INSERT INTO users (name, email, password_hash, role, address, phone) VALUES
('Demo Admin', 'demo.admin@nordvale.demo', '$2y$10$hzV6lMS4ZsYRl.2fttxL4eAM.9WCL1EUL1QiR0soCNXV6RejU9L7u', 'admin', 'Gulshan Avenue, Dhaka 1212', '+880 1700-000001'),
('Demo Member', 'demo.member@nordvale.demo', '$2y$10$sZpgQvtKdrA0BNxXGJZIa.X2nCQspAjAmsYhjTGQ1hCA4QGsUMgCC', 'member', 'Road 27, Dhanmondi, Dhaka 1209', '+880 1700-000002'),
('Sample Member A', 'member.a@example.com', '$2y$10$mUepOz8xbfWfpMYiOyvl2.tPAi8.U0A7ZZ21HuXl8orrtakUZ.4LS', 'member', 'Mirpur DOHS, Dhaka 1216', '+880 1700-000003'),
('Sample Member B', 'member.b@example.com', '$2y$10$mUepOz8xbfWfpMYiOyvl2.tPAi8.U0A7ZZ21HuXl8orrtakUZ.4LS', 'member', 'Uttara Sector 7, Dhaka 1230', '+880 1700-000004');

-- image_path is NULL, so each car shows the line illustration for its type.
INSERT INTO cars (name, model, type, price_per_day, availability_status, image_path, description) VALUES
('Toyota Axio', '2019 Hybrid', 'Private car', 3800.00, 'available', NULL, 'A quiet, fuel-saving hybrid sedan for city errands and office days. Seats four adults with room for luggage in the boot.'),
('Toyota Premio', '2020 F-EX', 'Private car', 4500.00, 'available', NULL, 'Comfortable mid-size sedan with a smooth automatic gearbox and strong air conditioning for Dhaka traffic.'),
('Honda Civic', '2022 Turbo', 'Private car', 6200.00, 'available', NULL, 'Sporty sedan with a modern cabin, Apple CarPlay and Android Auto. Good for weddings and business meetings.'),
('Toyota Noah', '2018 Si', 'Microbus', 7500.00, 'available', NULL, 'Seven-seat microbus with sliding doors. A family favourite for trips to Cox''s Bazar and Sylhet.'),
('Toyota HiAce', '2017 Commuter', 'Microbus', 9500.00, 'available', NULL, 'Twelve seats and plenty of luggage space for office outings, airport groups and picnics.'),
('Mitsubishi L200', '2020 Double Cab', 'Pick-up', 7800.00, 'available', NULL, 'Double-cab pick-up for moving goods, event equipment or a weekend out of town.'),
('Toyota Land Cruiser Prado', '2021 TX', 'SUV', 14500.00, 'available', NULL, 'Seven-seat four-wheel-drive SUV with high ground clearance for highways and rough roads alike.'),
('Mercedes-Benz E-Class', '2021 E200', 'Luxury car', 22500.00, 'unavailable', NULL, 'Executive sedan for VIP guests and special occasions. Currently in for scheduled service.');

SET @m1 = (SELECT id FROM users WHERE email = 'demo.member@nordvale.demo');
SET @m2 = (SELECT id FROM users WHERE email = 'member.a@example.com');
SET @m3 = (SELECT id FROM users WHERE email = 'member.b@example.com');
SET @axio = (SELECT id FROM cars WHERE name = 'Toyota Axio');
SET @premio = (SELECT id FROM cars WHERE name = 'Toyota Premio');
SET @civic = (SELECT id FROM cars WHERE name = 'Honda Civic');
SET @noah = (SELECT id FROM cars WHERE name = 'Toyota Noah');
SET @hiace = (SELECT id FROM cars WHERE name = 'Toyota HiAce');
SET @l200 = (SELECT id FROM cars WHERE name = 'Mitsubishi L200');
SET @prado = (SELECT id FROM cars WHERE name = 'Toyota Land Cruiser Prado');

INSERT INTO orders (user_id, car_id, start_date, end_date, total_cost, status, payment_method, order_date) VALUES
(@m2, @noah,   CURDATE() - INTERVAL 160 DAY, CURDATE() - INTERVAL 156 DAY, 30000.00, 'completed', 'bkash',            NOW() - INTERVAL 165 DAY),
(@m3, @premio, CURDATE() - INTERVAL 130 DAY, CURDATE() - INTERVAL 128 DAY,  9000.00, 'completed', 'nagad',            NOW() - INTERVAL 132 DAY),
(@m1, @prado,  CURDATE() - INTERVAL 100 DAY, CURDATE() - INTERVAL 97 DAY,  43500.00, 'completed', 'credit_card',      NOW() - INTERVAL 104 DAY),
(@m2, @hiace,  CURDATE() - INTERVAL 70 DAY,  CURDATE() - INTERVAL 69 DAY,   9500.00, 'cancelled', NULL,               NOW() - INTERVAL 75 DAY),
(@m3, @l200,   CURDATE() - INTERVAL 45 DAY,  CURDATE() - INTERVAL 43 DAY,  15600.00, 'completed', 'bank_transfer',    NOW() - INTERVAL 48 DAY),
(@m1, @civic,  CURDATE() - INTERVAL 20 DAY,  CURDATE() - INTERVAL 18 DAY,  12400.00, 'completed', 'bkash',            NOW() - INTERVAL 22 DAY),
(@m2, @axio,   CURDATE() - INTERVAL 1 DAY,   CURDATE() + INTERVAL 3 DAY,   15200.00, 'confirmed', 'cash_on_delivery', NOW() - INTERVAL 4 DAY),
(@m1, @noah,   CURDATE() + INTERVAL 6 DAY,   CURDATE() + INTERVAL 9 DAY,   22500.00, 'confirmed', 'nagad',            NOW() - INTERVAL 2 DAY),
(@m3, @prado,  CURDATE() + INTERVAL 12 DAY,  CURDATE() + INTERVAL 14 DAY,  29000.00, 'pending',   NULL,               NOW() - INTERVAL 1 DAY);

INSERT INTO payments (order_id, amount, payment_method, transaction_id, payment_date)
SELECT id, total_cost, payment_method, CONCAT('DEMO-', LPAD(id, 6, '0')), order_date + INTERVAL 1 HOUR
FROM orders WHERE payment_method IS NOT NULL;

INSERT INTO order_status_history (order_id, from_status, to_status, note, created_at)
SELECT id, NULL, 'pending', 'Order placed', order_date FROM orders;

INSERT INTO order_status_history (order_id, from_status, to_status, note, created_at)
SELECT id, 'pending', 'confirmed', 'Payment received', order_date + INTERVAL 1 HOUR FROM orders WHERE payment_method IS NOT NULL;

INSERT INTO order_status_history (order_id, from_status, to_status, note, created_at)
SELECT id, 'confirmed', 'completed', 'Car returned', end_date FROM orders WHERE status = 'completed';

INSERT INTO order_status_history (order_id, from_status, to_status, note, created_at)
SELECT id, 'pending', 'cancelled', 'Cancelled by member', order_date + INTERVAL 1 DAY FROM orders WHERE status = 'cancelled';

INSERT INTO blogs (user_id, title, content, created_at) VALUES
(@m1, 'Airport pick-up at 5 a.m. went smoothly', 'Booked the Prado the night before for an early flight from Shahjalal. The invoice was ready straight away and paying by card took a minute.', NOW() - INTERVAL 95 DAY),
(@m2, 'Tip: book the Noah early for Eid', 'Microbuses go fast before the holidays. I booked three weeks ahead and could still pick my dates on the calendar.', NOW() - INTERVAL 30 DAY);
