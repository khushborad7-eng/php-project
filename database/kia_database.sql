-- Kia Website Database
-- Import this in phpMyAdmin (create database 'kia_website' first, then run this)

CREATE DATABASE IF NOT EXISTS kia_website;
USE kia_website;

-- Users (customer registration)
CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    first_name VARCHAR(100) NOT NULL,
    last_name VARCHAR(100) NOT NULL,
    email VARCHAR(255) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    phone VARCHAR(20),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Admins
CREATE TABLE IF NOT EXISTS admins (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Cars (dynamic from admin)
CREATE TABLE IF NOT EXISTS cars (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    slug VARCHAR(100) NOT NULL UNIQUE,
    description TEXT,
    price_range VARCHAR(100),
    image VARCHAR(255) DEFAULT 'car_default.jpg',
    display_order INT DEFAULT 0,
    is_active TINYINT(1) DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Contact form submissions
CREATE TABLE IF NOT EXISTS contact_submissions (
    id INT AUTO_INCREMENT PRIMARY KEY,
    first_name VARCHAR(100) NOT NULL,
    last_name VARCHAR(100) NOT NULL,
    email VARCHAR(255) NOT NULL,
    phone VARCHAR(20),
    topic VARCHAR(100),
    message TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Test drive / booking requests (optional)
CREATE TABLE IF NOT EXISTS test_drive_requests (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NULL,
    car_model VARCHAR(100),
    name VARCHAR(100),
    email VARCHAR(255),
    phone VARCHAR(20),
    preferred_date DATE,
    message TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
);

-- Default admin: username = admin, password = password (CHANGE IN PRODUCTION!)
INSERT INTO admins (username, password) VALUES 
('admin', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi');

-- Insert default cars (from your current site)
INSERT INTO cars (name, slug, description, price_range, image, display_order) VALUES
('EV6', 'ev6', 'Latest Update: Kia has announced that more EV6 units might make their way to India. Kia EV6 Variants: The carmaker\'s first EV is sold in a single top of the line GT trim which is further split into two variants.', 'Rs 59.95 lakh - Rs 64.95 lakh', 'car1.jpg', 1),
('Seltos', 'seltos', 'Kia\'s compact SUV. The Seltos is offered in two broad trims: Tech (HT) Line and GT Line. Seating Capacity: The Seltos is a five seater.', 'Rs 10.49 lakh - Rs 18.65 lakh', 'car2.jpg', 2),
('Carens', 'carens', 'Kia Carens comes in 19 variants. Top model price in petrol is ₹ 17.50 Lakh. Base model price in diesel is ₹ 11.40 Lakh.', '₹ 9.59 Lakh - ₹ 17.70 Lakh', 'car3.jpg', 3),
('Seltos X Line', 'seltos-x-line', 'Kia Seltos X-Line AT D. It returns a certified mileage of 18.0 kmpl.', 'Rs 18.65 Lakh', 'car2.jpg', 4);
