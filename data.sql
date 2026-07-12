-- Drop existing tables if they exist (optional - be careful with existing data)
-- DROP TABLE IF EXISTS bookings;
-- DROP TABLE IF EXISTS passenger_credentials;
-- DROP TABLE IF EXISTS passenger_profiles;
-- DROP TABLE IF EXISTS staff_portal;

-- Create Database
CREATE DATABASE IF NOT EXISTS skywing_db;
USE skywing_db;

-- Passenger Profiles Table
CREATE TABLE IF NOT EXISTS passenger_profiles (
    passenger_id INT AUTO_INCREMENT PRIMARY KEY,
    full_name VARCHAR(100) NOT NULL,
    age INT NOT NULL,
    email VARCHAR(100) NOT NULL UNIQUE,
    password VARCHAR(255),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Passenger Credentials Table
CREATE TABLE IF NOT EXISTS passenger_credentials (
    login_id INT AUTO_INCREMENT PRIMARY KEY,
    email VARCHAR(100) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    passenger_id INT NOT NULL,
    FOREIGN KEY (passenger_id) REFERENCES passenger_profiles(passenger_id) ON DELETE CASCADE
);

-- Staff Portal Table
CREATE TABLE IF NOT EXISTS staff_portal (
    staff_id VARCHAR(30) PRIMARY KEY,
    password_hash VARCHAR(255) NOT NULL,
    staff_name VARCHAR(100) NOT NULL
);

-- Bookings Table (COMPLETE with all required columns)
CREATE TABLE IF NOT EXISTS bookings (
    booking_id INT AUTO_INCREMENT PRIMARY KEY,
    passenger_id INT NOT NULL,
    flight_number VARCHAR(20) NOT NULL,
    source_city VARCHAR(100) NOT NULL,
    destination_city VARCHAR(100) NOT NULL,
    journey_date DATE NOT NULL,
    flight_class VARCHAR(50) DEFAULT 'Economy',
    price VARCHAR(50),
    booking_status VARCHAR(20) DEFAULT 'Confirmed',
    booking_ref VARCHAR(30) UNIQUE,
    booked_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (passenger_id) REFERENCES passenger_profiles(passenger_id) ON DELETE CASCADE
);

    CREATE TABLE IF NOT EXISTS orders (
    id INT AUTO_INCREMENT PRIMARY KEY,
    customer_name VARCHAR(100) NOT NULL,
    email VARCHAR(100) NOT NULL,
    menu_item VARCHAR(100) NOT NULL,
    price DECIMAL(10,2) NOT NULL,
    quantity INT NOT NULL,
    order_date TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Insert Staff Records
INSERT INTO staff_portal (staff_id, password_hash, staff_name) VALUES 
('01', 'omyadav', 'Om Yadav'),
('02', 'kajalyadav', 'Kajal Yadav'),
('03', 'sakshi', 'Sakshi Yadav')
ON DUPLICATE KEY UPDATE staff_id=staff_id;

-- Insert a test passenger (for testing)
INSERT INTO passenger_profiles (full_name, age, email, password) VALUES 
('Test User', 25, 'test@example.com', 'test123'),
('John Doe', 30, 'john@example.com', 'john123')
ON DUPLICATE KEY UPDATE email=email;