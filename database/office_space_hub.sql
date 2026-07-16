CREATE DATABASE IF NOT EXISTS office_space_hub CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE office_space_hub;

SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS audit_logs;
DROP TABLE IF EXISTS remember_tokens;
DROP TABLE IF EXISTS contact_messages;
DROP TABLE IF EXISTS notifications;
DROP TABLE IF EXISTS reviews;
DROP TABLE IF EXISTS payments;
DROP TABLE IF EXISTS bookings;
DROP TABLE IF EXISTS favourites;
DROP TABLE IF EXISTS workspace_availability;
DROP TABLE IF EXISTS workspace_amenities;
DROP TABLE IF EXISTS amenities;
DROP TABLE IF EXISTS workspace_images;
DROP TABLE IF EXISTS workspaces;
DROP TABLE IF EXISTS users;
SET FOREIGN_KEY_CHECKS = 1;

CREATE TABLE users (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    full_name VARCHAR(120) NOT NULL,
    email VARCHAR(160) NOT NULL UNIQUE,
    phone VARCHAR(20) NOT NULL,
    password_hash VARCHAR(255) NOT NULL,
    role ENUM('customer','owner','admin') NOT NULL,
    profile_image VARCHAR(255) NULL,
    status ENUM('active','suspended') NOT NULL DEFAULT 'active',
    email_verified_at DATETIME NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_users_role_status (role, status)
) ENGINE=InnoDB;

CREATE TABLE workspaces (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    owner_id INT UNSIGNED NOT NULL,
    name VARCHAR(160) NOT NULL,
    slug VARCHAR(180) NOT NULL UNIQUE,
    description TEXT NOT NULL,
    workspace_type VARCHAR(80) NOT NULL,
    address VARCHAR(220) NOT NULL,
    region VARCHAR(80) NOT NULL,
    district VARCHAR(80) NOT NULL,
    latitude DECIMAL(10,7) NULL,
    longitude DECIMAL(10,7) NULL,
    capacity INT UNSIGNED NOT NULL,
    length_m DECIMAL(8,2) NOT NULL,
    width_m DECIMAL(8,2) NOT NULL,
    area_sqm DECIMAL(10,2) NOT NULL,
    price_per_hour DECIMAL(12,2) NOT NULL,
    price_per_day DECIMAL(12,2) NOT NULL,
    price_per_month DECIMAL(12,2) NOT NULL,
    status ENUM('draft','pending','approved','rejected','suspended') NOT NULL DEFAULT 'pending',
    rejection_reason VARCHAR(255) NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_workspaces_owner FOREIGN KEY (owner_id) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_workspaces_public (status, region, district, workspace_type),
    INDEX idx_workspaces_owner (owner_id, status)
) ENGINE=InnoDB;

CREATE TABLE workspace_images (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    workspace_id INT UNSIGNED NOT NULL,
    image_path VARCHAR(255) NOT NULL,
    is_primary TINYINT(1) NOT NULL DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_images_workspace FOREIGN KEY (workspace_id) REFERENCES workspaces(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE amenities (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(80) NOT NULL UNIQUE,
    icon_class VARCHAR(80) NOT NULL DEFAULT 'fa-solid fa-circle-check',
    status ENUM('active','inactive') NOT NULL DEFAULT 'active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE workspace_amenities (
    workspace_id INT UNSIGNED NOT NULL,
    amenity_id INT UNSIGNED NOT NULL,
    PRIMARY KEY (workspace_id, amenity_id),
    CONSTRAINT fk_wa_workspace FOREIGN KEY (workspace_id) REFERENCES workspaces(id) ON DELETE CASCADE,
    CONSTRAINT fk_wa_amenity FOREIGN KEY (amenity_id) REFERENCES amenities(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE workspace_availability (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    workspace_id INT UNSIGNED NOT NULL,
    available_date DATE NOT NULL,
    start_time TIME NULL,
    end_time TIME NULL,
    is_available TINYINT(1) NOT NULL DEFAULT 1,
    reason VARCHAR(180) NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_availability_workspace FOREIGN KEY (workspace_id) REFERENCES workspaces(id) ON DELETE CASCADE,
    INDEX idx_availability_workspace_date (workspace_id, available_date)
) ENGINE=InnoDB;

CREATE TABLE favourites (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id INT UNSIGNED NOT NULL,
    workspace_id INT UNSIGNED NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_fav_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    CONSTRAINT fk_fav_workspace FOREIGN KEY (workspace_id) REFERENCES workspaces(id) ON DELETE CASCADE,
    UNIQUE KEY uq_fav_user_workspace (user_id, workspace_id)
) ENGINE=InnoDB;

CREATE TABLE bookings (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    booking_reference VARCHAR(30) NOT NULL UNIQUE,
    customer_id INT UNSIGNED NOT NULL,
    workspace_id INT UNSIGNED NOT NULL,
    booking_type ENUM('hourly','daily','monthly') NOT NULL,
    start_datetime DATETIME NOT NULL,
    end_datetime DATETIME NOT NULL,
    quantity INT UNSIGNED NOT NULL,
    unit_price DECIMAL(12,2) NOT NULL,
    base_amount DECIMAL(12,2) NOT NULL,
    service_fee DECIMAL(12,2) NOT NULL DEFAULT 0,
    total_amount DECIMAL(12,2) NOT NULL,
    status ENUM('pending','confirmed','cancelled','completed','rejected') NOT NULL DEFAULT 'pending',
    payment_status ENUM('pending','paid','failed','refunded') NOT NULL DEFAULT 'pending',
    cancellation_reason VARCHAR(255) NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_booking_customer FOREIGN KEY (customer_id) REFERENCES users(id) ON DELETE CASCADE,
    CONSTRAINT fk_booking_workspace FOREIGN KEY (workspace_id) REFERENCES workspaces(id) ON DELETE CASCADE,
    INDEX idx_booking_customer (customer_id, status),
    INDEX idx_booking_workspace_period (workspace_id, start_datetime, end_datetime)
) ENGINE=InnoDB;

CREATE TABLE payments (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    payment_reference VARCHAR(30) NOT NULL UNIQUE,
    booking_id INT UNSIGNED NOT NULL,
    user_id INT UNSIGNED NOT NULL,
    payment_method ENUM('card','mobile_money','paypal') NOT NULL,
    provider_name VARCHAR(80) NULL,
    masked_account VARCHAR(120) NOT NULL,
    amount DECIMAL(12,2) NOT NULL,
    status ENUM('pending','paid','failed','refunded') NOT NULL DEFAULT 'pending',
    transaction_message VARCHAR(255) NULL,
    paid_at DATETIME NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_payment_booking FOREIGN KEY (booking_id) REFERENCES bookings(id) ON DELETE CASCADE,
    CONSTRAINT fk_payment_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_payment_status_date (status, paid_at)
) ENGINE=InnoDB;

CREATE TABLE reviews (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    booking_id INT UNSIGNED NOT NULL UNIQUE,
    customer_id INT UNSIGNED NOT NULL,
    workspace_id INT UNSIGNED NOT NULL,
    rating TINYINT UNSIGNED NOT NULL,
    comment VARCHAR(800) NOT NULL,
    status ENUM('visible','hidden') NOT NULL DEFAULT 'visible',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_review_booking FOREIGN KEY (booking_id) REFERENCES bookings(id) ON DELETE CASCADE,
    CONSTRAINT fk_review_customer FOREIGN KEY (customer_id) REFERENCES users(id) ON DELETE CASCADE,
    CONSTRAINT fk_review_workspace FOREIGN KEY (workspace_id) REFERENCES workspaces(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE notifications (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id INT UNSIGNED NOT NULL,
    title VARCHAR(140) NOT NULL,
    message VARCHAR(500) NOT NULL,
    type VARCHAR(50) NOT NULL DEFAULT 'system',
    related_id INT UNSIGNED NULL,
    is_read TINYINT(1) NOT NULL DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_notification_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_notifications_user_read (user_id, is_read, created_at)
) ENGINE=InnoDB;

CREATE TABLE contact_messages (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    full_name VARCHAR(120) NOT NULL,
    email VARCHAR(160) NOT NULL,
    phone VARCHAR(20) NULL,
    subject VARCHAR(160) NOT NULL,
    message TEXT NOT NULL,
    status ENUM('new','read','resolved') NOT NULL DEFAULT 'new',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE remember_tokens (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id INT UNSIGNED NOT NULL,
    selector VARCHAR(32) NOT NULL UNIQUE,
    hashed_validator CHAR(64) NOT NULL,
    expires_at DATETIME NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_remember_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_remember_expires (expires_at)
) ENGINE=InnoDB;

CREATE TABLE audit_logs (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    admin_id INT UNSIGNED NOT NULL,
    action VARCHAR(80) NOT NULL,
    entity_type VARCHAR(80) NOT NULL,
    entity_id INT UNSIGNED NULL,
    description VARCHAR(500) NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_audit_admin FOREIGN KEY (admin_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

INSERT INTO users (id, full_name, email, phone, password_hash, role, status, email_verified_at, created_at) VALUES
(1, 'System Administrator', 'admin@officespacehub.test', '0712345678', '$2y$10$RwweXn08u4BWx4iA/YVtcuFhuBPL6iPWYW/iOd72PTjio1loBILqq', 'admin', 'active', NOW(), '2025-01-02 09:00:00'),
(2, 'Amina Workspace Owner', 'owner@officespacehub.test', '0756789012', '$2y$10$fxoP.j7fRtXpp3Jj7cNyoO50M8P9VmJ6s2Ux.quxgFdFYwyesViiK', 'owner', 'active', NOW(), '2025-01-05 10:00:00'),
(3, 'Baraka Properties', 'baraka.owner@officespacehub.test', '0765432109', '$2y$10$fxoP.j7fRtXpp3Jj7cNyoO50M8P9VmJ6s2Ux.quxgFdFYwyesViiK', 'owner', 'active', NOW(), '2025-02-02 10:00:00'),
(4, 'Neema Customer', 'customer@officespacehub.test', '0711112222', '$2y$10$fxoP.j7fRtXpp3Jj7cNyoO50M8P9VmJ6s2Ux.quxgFdFYwyesViiK', 'customer', 'active', NOW(), '2025-02-10 11:00:00'),
(5, 'Joseph Kato', 'joseph.customer@officespacehub.test', '0782223333', '$2y$10$fxoP.j7fRtXpp3Jj7cNyoO50M8P9VmJ6s2Ux.quxgFdFYwyesViiK', 'customer', 'active', NOW(), '2025-03-15 12:00:00'),
(6, 'Suspended Demo User', 'suspended@officespacehub.test', '0733334444', '$2y$10$fxoP.j7fRtXpp3Jj7cNyoO50M8P9VmJ6s2Ux.quxgFdFYwyesViiK', 'customer', 'suspended', NOW(), '2025-04-18 08:00:00');

INSERT INTO amenities (id, name, icon_class) VALUES
(1, 'WiFi', 'fa-solid fa-wifi'),
(2, 'Parking', 'fa-solid fa-square-parking'),
(3, 'Coffee', 'fa-solid fa-mug-hot'),
(4, 'Air conditioning', 'fa-solid fa-snowflake'),
(5, 'Projector', 'fa-solid fa-video'),
(6, 'Printing', 'fa-solid fa-print'),
(7, 'Meeting room', 'fa-solid fa-users-rectangle'),
(8, 'Sea view', 'fa-solid fa-water'),
(9, 'Catering', 'fa-solid fa-utensils'),
(10, 'Reception', 'fa-solid fa-bell-concierge');

INSERT INTO workspaces (id, owner_id, name, slug, description, workspace_type, address, region, district, latitude, longitude, capacity, length_m, width_m, area_sqm, price_per_hour, price_per_day, price_per_month, status, rejection_reason, created_at) VALUES
(1, 2, 'The Loft Co-working', 'the-loft-co-working', 'A bright open co-working loft in Masaki with high speed fibre and a community of founders.', 'Co-working space', 'Chole Road, Masaki', 'Dar es Salaam', 'Kinondoni', -6.7540000, 39.2730000, 50, 12.50, 9.20, 115.00, 35000, 250000, 4200000, 'approved', NULL, '2025-01-12 09:00:00'),
(2, 2, 'Skyline Private Office', 'skyline-private-office', 'Premium private suite on the 14th floor with secure access and city views.', 'Private office', 'Mlimani Tower, Mwenge', 'Dar es Salaam', 'Ubungo', -6.7740000, 39.2190000, 8, 6.00, 5.20, 31.20, 30000, 180000, 3200000, 'approved', NULL, '2025-02-10 09:00:00'),
(3, 3, 'Summit Conference Hall', 'summit-conference-hall', 'Large hall for conferences, launches, and training events with audio visual support.', 'Conference hall', 'Riverside Complex', 'Dar es Salaam', 'Ilala', -6.8200000, 39.2800000, 120, 18.00, 12.00, 216.00, 90000, 800000, 9500000, 'approved', NULL, '2025-03-01 09:00:00'),
(4, 2, 'Garden Studio Desks', 'garden-studio-desks', 'Quiet garden-side studio for focused work, writers, designers, and remote teams.', 'Co-working space', 'Mikocheni Garden Lane', 'Dar es Salaam', 'Kinondoni', -6.7560000, 39.2450000, 24, 10.00, 7.00, 70.00, 25000, 160000, 2800000, 'approved', NULL, '2025-03-18 09:00:00'),
(5, 3, 'Executive Suite 12B', 'executive-suite-12b', 'Executive-grade suite with reception services, secure access, and dedicated parking.', 'Private office', 'Haile Selassie Road, Msasani', 'Dar es Salaam', 'Kinondoni', -6.7600000, 39.2700000, 6, 5.60, 4.80, 26.88, 42000, 220000, 3900000, 'approved', NULL, '2025-04-06 09:00:00'),
(6, 2, 'Pitch Room 8 Seats', 'pitch-room-8-seats', 'Compact pitch-ready meeting room with whiteboard, projector, and conference phone.', 'Meeting room', 'Mbweni Office Park', 'Dar es Salaam', 'Kinondoni', -6.6500000, 39.2000000, 8, 5.00, 4.20, 21.00, 45000, 210000, 3000000, 'approved', NULL, '2025-05-09 09:00:00'),
(7, 3, 'Harbor Co-working', 'harbor-co-working', 'Sea-facing coworking space with flexible desks, printing, coffee, and community events.', 'Co-working space', 'Kawe Beach Road', 'Dar es Salaam', 'Kinondoni', -6.7100000, 39.2500000, 60, 14.50, 9.50, 137.75, 32000, 200000, 3600000, 'approved', NULL, '2025-06-02 09:00:00'),
(8, 3, 'Northwind Boardroom', 'northwind-boardroom', 'Premium boardroom with leather chairs, smart TV, and concierge service.', 'Meeting room', 'Samora Avenue, Posta', 'Dar es Salaam', 'Ilala', -6.8160000, 39.2870000, 12, 7.20, 4.60, 33.12, 60000, 360000, 5200000, 'approved', NULL, '2025-07-08 09:00:00'),
(9, 2, 'Innovation Hall', 'innovation-hall', 'A large innovation hall for hackathons, conferences, and corporate events.', 'Conference hall', 'Mabibo Technology Park', 'Dar es Salaam', 'Ubungo', -6.8020000, 39.2100000, 200, 22.00, 14.00, 308.00, 120000, 900000, 11000000, 'approved', NULL, '2025-08-11 09:00:00'),
(10, 2, 'Mbezi Creative Office', 'mbezi-creative-office', 'Neighbourhood workspace for creative teams with parking and a small meeting room.', 'Private office', 'Mbezi Beach Road', 'Dar es Salaam', 'Kinondoni', -6.6900000, 39.2200000, 15, 8.20, 6.00, 49.20, 28000, 150000, 2500000, 'pending', NULL, '2026-01-10 09:00:00'),
(11, 3, 'Arusha Remote Hub', 'arusha-remote-hub', 'Flexible desks and private pods near the CBD for visiting professionals.', 'Co-working space', 'Sokoine Road', 'Arusha', 'Arusha City', -3.3869000, 36.6829000, 32, 11.00, 8.00, 88.00, 22000, 130000, 2200000, 'rejected', 'Please upload clearer workspace photos.', '2026-02-01 09:00:00'),
(12, 3, 'Dodoma Training Room', 'dodoma-training-room', 'Training room with projector, tables, and catering support.', 'Meeting room', 'Nyerere Square', 'Dodoma', 'Dodoma Urban', -6.1629000, 35.7516000, 40, 10.00, 8.00, 80.00, 40000, 260000, 3600000, 'suspended', NULL, '2026-03-01 09:00:00');

INSERT INTO workspace_images (workspace_id, image_path, is_primary) VALUES
(1, 'images/ws1.avif', 1), (1, 'images/ws2.avif', 0),
(2, 'images/ws2.avif', 1), (3, 'images/ws3.avif', 1),
(4, 'images/ws7.avif', 1), (5, 'images/ws5.avif', 1),
(6, 'images/ws9.avif', 1), (7, 'images/ws7.avif', 1),
(8, 'images/ws1.avif', 1), (9, 'images/ws9.avif', 1),
(10, 'images/ws10.avif', 1), (11, 'images/ws.avif', 1), (12, 'images/ws3.avif', 1);

INSERT INTO workspace_amenities (workspace_id, amenity_id) VALUES
(1,1),(1,3),(1,4),(1,6),(2,1),(2,2),(2,4),(2,7),(2,10),
(3,1),(3,4),(3,5),(3,9),(4,1),(4,3),(4,4),(5,1),(5,2),(5,4),(5,10),
(6,1),(6,3),(6,5),(7,1),(7,3),(7,6),(7,8),(8,1),(8,4),(8,5),(8,9),
(9,1),(9,2),(9,5),(9,9),(10,1),(10,2),(10,7),(11,1),(11,3),(12,1),(12,5),(12,9);

INSERT INTO workspace_availability (workspace_id, available_date, is_available, reason) VALUES
(1, DATE_ADD(CURDATE(), INTERVAL 3 DAY), 0, 'Owner maintenance'),
(2, DATE_ADD(CURDATE(), INTERVAL 5 DAY), 0, 'Private event'),
(3, DATE_ADD(CURDATE(), INTERVAL 10 DAY), 0, 'Conference setup');

INSERT INTO favourites (user_id, workspace_id) VALUES (4,1), (4,2), (4,7), (5,3), (5,8);

INSERT INTO bookings (id, booking_reference, customer_id, workspace_id, booking_type, start_datetime, end_datetime, quantity, unit_price, base_amount, service_fee, total_amount, status, payment_status, cancellation_reason, created_at) VALUES
(1, 'BK-20250701', 4, 1, 'daily', '2025-07-20 09:00:00', '2025-07-21 09:00:00', 1, 250000, 250000, 20000, 270000, 'completed', 'paid', NULL, '2025-07-01 11:00:00'),
(2, 'BK-20250801', 4, 2, 'daily', '2025-08-10 09:00:00', '2025-08-11 09:00:00', 1, 180000, 180000, 14400, 194400, 'completed', 'paid', NULL, '2025-08-01 11:00:00'),
(3, 'BK-20250901', 5, 3, 'hourly', '2025-09-15 10:00:00', '2025-09-15 15:00:00', 5, 90000, 450000, 36000, 486000, 'completed', 'paid', NULL, '2025-09-01 11:00:00'),
(4, 'BK-20251001', 4, 4, 'daily', '2025-10-05 09:00:00', '2025-10-07 09:00:00', 2, 160000, 320000, 25600, 345600, 'completed', 'paid', NULL, '2025-10-01 11:00:00'),
(5, 'BK-20251101', 5, 5, 'monthly', '2025-11-01 09:00:00', '2025-12-01 09:00:00', 1, 3900000, 3900000, 312000, 4212000, 'completed', 'paid', NULL, '2025-11-01 11:00:00'),
(6, 'BK-20251201', 4, 6, 'hourly', '2025-12-12 14:00:00', '2025-12-12 17:00:00', 3, 45000, 135000, 10800, 145800, 'cancelled', 'refunded', 'Plans changed', '2025-12-01 11:00:00'),
(7, 'BK-20260101', 5, 7, 'daily', '2026-01-20 09:00:00', '2026-01-21 09:00:00', 1, 200000, 200000, 16000, 216000, 'completed', 'paid', NULL, '2026-01-01 11:00:00'),
(8, 'BK-20260201', 4, 8, 'hourly', '2026-02-18 09:00:00', '2026-02-18 13:00:00', 4, 60000, 240000, 19200, 259200, 'completed', 'paid', NULL, '2026-02-01 11:00:00'),
(9, 'BK-20260301', 5, 9, 'daily', '2026-03-22 09:00:00', '2026-03-23 09:00:00', 1, 900000, 900000, 72000, 972000, 'completed', 'paid', NULL, '2026-03-01 11:00:00'),
(10, 'BK-20260401', 4, 1, 'daily', '2026-04-12 09:00:00', '2026-04-13 09:00:00', 1, 250000, 250000, 20000, 270000, 'completed', 'paid', NULL, '2026-04-01 11:00:00'),
(11, 'BK-20260501', 5, 2, 'hourly', '2026-05-08 08:00:00', '2026-05-08 12:00:00', 4, 30000, 120000, 9600, 129600, 'completed', 'paid', NULL, '2026-05-01 11:00:00'),
(12, 'BK-20260601', 4, 7, 'daily', '2026-06-15 09:00:00', '2026-06-16 09:00:00', 1, 200000, 200000, 16000, 216000, 'confirmed', 'paid', NULL, '2026-06-01 11:00:00'),
(13, 'BK-20260701', 4, 3, 'hourly', DATE_ADD(NOW(), INTERVAL 8 DAY), DATE_ADD(DATE_ADD(NOW(), INTERVAL 8 DAY), INTERVAL 4 HOUR), 4, 90000, 360000, 28800, 388800, 'confirmed', 'paid', NULL, NOW());

INSERT INTO payments (payment_reference, booking_id, user_id, payment_method, provider_name, masked_account, amount, status, transaction_message, paid_at, created_at) VALUES
('PAY-20250701', 1, 4, 'card', 'Demo Card', '**** **** **** 4242', 270000, 'paid', 'Demo payment approved', '2025-07-01 11:03:00', '2025-07-01 11:03:00'),
('PAY-20250801', 2, 4, 'mobile_money', 'M-Pesa', '075****012', 194400, 'paid', 'Demo payment approved', '2025-08-01 11:03:00', '2025-08-01 11:03:00'),
('PAY-20250901', 3, 5, 'paypal', 'PayPal Demo', 'joseph.customer@officespacehub.test', 486000, 'paid', 'Demo payment approved', '2025-09-01 11:03:00', '2025-09-01 11:03:00'),
('PAY-20251001', 4, 4, 'card', 'Demo Card', '**** **** **** 1111', 345600, 'paid', 'Demo payment approved', '2025-10-01 11:03:00', '2025-10-01 11:03:00'),
('PAY-20251101', 5, 5, 'mobile_money', 'Airtel Money', '078****333', 4212000, 'paid', 'Demo payment approved', '2025-11-01 11:03:00', '2025-11-01 11:03:00'),
('PAY-20251201', 6, 4, 'card', 'Demo Card', '**** **** **** 4242', 145800, 'refunded', 'Demo refund recorded', '2025-12-01 11:03:00', '2025-12-01 11:03:00'),
('PAY-20260101', 7, 5, 'card', 'Demo Card', '**** **** **** 4242', 216000, 'paid', 'Demo payment approved', '2026-01-01 11:03:00', '2026-01-01 11:03:00'),
('PAY-20260201', 8, 4, 'paypal', 'PayPal Demo', 'customer@officespacehub.test', 259200, 'paid', 'Demo payment approved', '2026-02-01 11:03:00', '2026-02-01 11:03:00'),
('PAY-20260301', 9, 5, 'mobile_money', 'Tigo Pesa', '078****333', 972000, 'paid', 'Demo payment approved', '2026-03-01 11:03:00', '2026-03-01 11:03:00'),
('PAY-20260401', 10, 4, 'card', 'Demo Card', '**** **** **** 4242', 270000, 'paid', 'Demo payment approved', '2026-04-01 11:03:00', '2026-04-01 11:03:00'),
('PAY-20260501', 11, 5, 'card', 'Demo Card', '**** **** **** 1111', 129600, 'paid', 'Demo payment approved', '2026-05-01 11:03:00', '2026-05-01 11:03:00'),
('PAY-20260601', 12, 4, 'mobile_money', 'M-Pesa', '071****222', 216000, 'paid', 'Demo payment approved', '2026-06-01 11:03:00', '2026-06-01 11:03:00'),
('PAY-20260701', 13, 4, 'card', 'Demo Card', '**** **** **** 4242', 388800, 'paid', 'Demo payment approved', NOW(), NOW());

INSERT INTO reviews (booking_id, customer_id, workspace_id, rating, comment, status, created_at) VALUES
(1, 4, 1, 5, 'Clean space, fast WiFi, and a helpful host.', 'visible', '2025-07-22 10:00:00'),
(2, 4, 2, 5, 'Private and professional. Great for client meetings.', 'visible', '2025-08-12 10:00:00'),
(3, 5, 3, 4, 'Strong venue for workshops. The projector worked well.', 'visible', '2025-09-16 10:00:00'),
(4, 4, 4, 5, 'Quiet garden environment and good coffee.', 'visible', '2025-10-08 10:00:00'),
(8, 4, 8, 4, 'Comfortable boardroom and central location.', 'visible', '2026-02-19 10:00:00');

INSERT INTO notifications (user_id, title, message, type, related_id, is_read, created_at) VALUES
(2, 'New booking received', 'The Loft Co-working received a confirmed booking.', 'booking', 13, 0, NOW()),
(4, 'Payment successful', 'Your demo payment was approved and your booking is confirmed.', 'payment', 13, 0, NOW()),
(3, 'Workspace suspended', 'Dodoma Training Room was suspended by an administrator.', 'admin', 12, 1, '2026-03-15 10:00:00'),
(2, 'Workspace awaiting approval', 'Mbezi Creative Office is in the admin approval queue.', 'workspace', 10, 0, '2026-01-10 09:15:00'),
(4, 'Receipt available', 'You can print your receipt from the bookings page.', 'payment', 12, 1, '2026-06-01 11:05:00');

INSERT INTO contact_messages (full_name, email, phone, subject, message, status, created_at) VALUES
('Grace Mollel', 'grace@example.com', '0715556666', 'Listing question', 'Can I list a small training room in Arusha?', 'new', NOW()),
('Peter Sanga', 'peter@example.com', '0767778888', 'Booking help', 'I need help changing a booking date.', 'read', '2026-05-10 09:00:00');
