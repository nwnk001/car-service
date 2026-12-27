USE car_service_erp;

SET NAMES utf8mb4;

INSERT INTO service_catalog (id, name, category, base_price, estimated_minutes) VALUES
('11111111-1111-1111-1111-111111111101', 'Tire change',            'roadside',    45.00, 40),
('11111111-1111-1111-1111-111111111102', 'Battery jump start',     'roadside',    30.00, 20),
('11111111-1111-1111-1111-111111111103', 'Flat tire repair',       'roadside',    35.00, 30),
('11111111-1111-1111-1111-111111111104', 'Brake pad replacement',  'brakes',     120.00, 90),
('11111111-1111-1111-1111-111111111105', 'Oil change',             'maintenance', 60.00, 45),
('11111111-1111-1111-1111-111111111106', 'Battery replacement',    'electrical', 150.00, 30),
('11111111-1111-1111-1111-111111111107', 'Alternator check',       'electrical',  80.00, 60),
('11111111-1111-1111-1111-111111111108', 'Coolant top-up',         'maintenance', 25.00, 15),
('11111111-1111-1111-1111-111111111109', 'Engine diagnostic scan', 'diagnostic',  70.00, 45),
('11111111-1111-1111-1111-111111111110', 'Lockout assistance',     'roadside',    40.00, 20);

-- Default admin (password: admin123 — CHANGE IT)
INSERT INTO users (id, role, phone, email, name, password_hash) VALUES
('22222222-2222-2222-2222-222222222201', 'admin', '+10000000000', 'admin@example.com', 'Platform Admin',
 '$2y$10$e0NRz0Qx8fY9lGqQ1JqQ0uQ7Z6oQkQkQkQkQkQkQkQkQkQkQkQkQk');

-- Test customer (same id used in orders.html)
INSERT INTO users (id, role, phone, email, name, password_hash) VALUES
('22222222-2222-2222-2222-222222222202', 'customer', '+10000000002', 'customer@example.com', 'Test Customer',
 '$2y$10$placeholderplaceholderplaceholderplaceholderplaceholderplaceholde');

-- Test provider (approved, online, used by accept endpoint)
INSERT INTO users (id, role, phone, email, name, password_hash) VALUES
('33333333-3333-3333-3333-333333333301', 'provider', '+10000000001', 'provider@example.com', 'Test Provider',
 '$2y$10$placeholderplaceholderplaceholderplaceholderplaceholderplaceholde');

INSERT INTO provider_profiles (id, user_id, business_name, qualification_status, service_radius_km, base_lat, base_lng, online_status) VALUES
('44444444-4444-4444-4444-444444444401', '33333333-3333-3333-3333-333333333301', 'Colombo Auto Care', 'approved', 25.00, 6.9271, 79.8612, 1);