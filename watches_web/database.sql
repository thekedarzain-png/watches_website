CREATE DATABASE IF NOT EXISTS watch_store_db;

USE watch_store_db;

CREATE TABLE IF NOT EXISTS admins (
    id INT AUTO_INCREMENT PRIMARY KEY,
    full_name VARCHAR(100) NOT NULL,
    email VARCHAR(150) NOT NULL UNIQUE,
    username VARCHAR(50) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    role ENUM('admin','super_admin') NOT NULL DEFAULT 'admin',
    status ENUM('active','inactive') NOT NULL DEFAULT 'active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS services (
    id INT AUTO_INCREMENT PRIMARY KEY,
    service_name VARCHAR(100) NOT NULL,
    description TEXT NOT NULL,
    status ENUM('active','inactive') NOT NULL DEFAULT 'active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS watches (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(150) NOT NULL,
    brand VARCHAR(100) NOT NULL,
    category ENUM('Cheapest','Midrange','Premium') NOT NULL,
    price DECIMAL(10,2) NOT NULL,
    description TEXT NOT NULL,
    image_name VARCHAR(255) NOT NULL,
    status ENUM('active','inactive') NOT NULL DEFAULT 'active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS contact_messages (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(150) NOT NULL,
    subject VARCHAR(150) DEFAULT NULL,
    message TEXT NOT NULL,
    status ENUM('new','read','replied') NOT NULL DEFAULT 'new',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT INTO services (service_name, description, status)
VALUES
('Product Consultation', 'Expert guidance to help customers discover the right watch for their style and budget.', 'active'),
('Warranty Support', 'Reliable support for all watch purchases and service inquiries.', 'active'),
('Premium Styling', 'Curated accessories and recommendations for a complete luxury experience.', 'active');

INSERT INTO watches (name, brand, category, price, description, image_name, status)
VALUES
('Classic Silver', 'Timex', 'Cheapest', 120.00, 'A simple and stylish watch for everyday wear.', 'watch-placeholder.svg', 'active'),
('Orbit Blue', 'Casio', 'Cheapest', 145.00, 'A modern entry-level watch with a bold dial.', 'watch-placeholder.svg', 'active'),
('Urban Steel', 'Fossil', 'Midrange', 220.00, 'Perfect for office and casual looks.', 'watch-placeholder.svg', 'active'),
('Signature Black', 'Tissot', 'Midrange', 310.00, 'Elegant design with strong everyday performance.', 'watch-placeholder.svg', 'active'),
('Royal Prestige', 'Rolex', 'Premium', 4800.00, 'Luxury craftsmanship with timeless appeal.', 'watch-placeholder.svg', 'active'),
('Velvet Gold', 'Omega', 'Premium', 6200.00, 'A premium watch that stands out in any setting.', 'watch-placeholder.svg', 'active');

INSERT INTO admins (full_name, email, username, password_hash, role, status)
VALUES
('Administrator', 'admin@watchstore.com', 'admin', '$2y$10$kz7FWAU0EAf.3OU1AHzRzufWtG/tTuICvrqAtaCEnF65T/R.O95Sq', 'admin', 'active');
