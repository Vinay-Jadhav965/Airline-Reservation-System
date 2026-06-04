-- Airline Reservation System Database
-- Created for PHP Airline Reservation System

-- Create database
CREATE DATABASE IF NOT EXISTS airlines;
USE airlines;

-- Create admin table
CREATE TABLE admin (
    id INT(11) NOT NULL AUTO_INCREMENT,
    username VARCHAR(50) NOT NULL,
    password VARCHAR(255) NOT NULL,
    email VARCHAR(100) DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY username (username)
);

-- Insert default admin
INSERT INTO admin (username, password, email) VALUES 
('admin', '827ccb0eea8a706c4c34a16891f84e7b', 'admin@airlines.com');

-- Create flights table
CREATE TABLE flights (
    id INT(11) NOT NULL AUTO_INCREMENT,
    flight_number VARCHAR(20) NOT NULL,
    flight_name VARCHAR(100) NOT NULL,
    source VARCHAR(100) NOT NULL,
    destination VARCHAR(100) NOT NULL,
    departure_time TIME NOT NULL,
    arrival_time TIME NOT NULL,
    departure_date DATE NOT NULL,
    arrival_date DATE NOT NULL,
    total_seats INT(11) NOT NULL DEFAULT 150,
    available_seats INT(11) NOT NULL,
    base_price DECIMAL(10,2) NOT NULL,
    class_type ENUM('Economy', 'Business', 'First Class') NOT NULL DEFAULT 'Economy',
    status ENUM('Active', 'Cancelled', 'Delayed') NOT NULL DEFAULT 'Active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY flight_number (flight_number)
);

-- Create bookings table
CREATE TABLE bookings (
    id INT(11) NOT NULL AUTO_INCREMENT,
    booking_reference VARCHAR(20) NOT NULL,
    flight_id INT(11) NOT NULL,
    passenger_name VARCHAR(100) NOT NULL,
    passenger_email VARCHAR(100) NOT NULL,
    passenger_phone VARCHAR(20) NOT NULL,
    passenger_age INT(3) NOT NULL,
    passenger_gender ENUM('Male', 'Female', 'Other') NOT NULL,
    seat_numbers TEXT NOT NULL,
    number_of_seats INT(11) NOT NULL,
    total_amount DECIMAL(10,2) NOT NULL,
    booking_status ENUM('Confirmed', 'Pending', 'Cancelled') NOT NULL DEFAULT 'Confirmed',
    payment_status ENUM('Paid', 'Unpaid', 'Refunded') NOT NULL DEFAULT 'Paid',
    booking_date TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY booking_reference (booking_reference),
    FOREIGN KEY (flight_id) REFERENCES flights(id) ON DELETE CASCADE
);

-- Create passengers table
CREATE TABLE passengers (
    id INT(11) NOT NULL AUTO_INCREMENT,
    booking_id INT(11) NOT NULL,
    passenger_name VARCHAR(100) NOT NULL,
    passenger_age INT(3) NOT NULL,
    passenger_gender ENUM('Male', 'Female', 'Other') NOT NULL,
    seat_number VARCHAR(10) NOT NULL,
    PRIMARY KEY (id),
    FOREIGN KEY (booking_id) REFERENCES bookings(id) ON DELETE CASCADE
);

-- Create seats table
CREATE TABLE seats (
    id INT(11) NOT NULL AUTO_INCREMENT,
    flight_id INT(11) NOT NULL,
    seat_number VARCHAR(10) NOT NULL,
    seat_class ENUM('Economy', 'Business', 'First Class') NOT NULL,
    is_available BOOLEAN NOT NULL DEFAULT TRUE,
    price DECIMAL(8,2) NOT NULL,
    PRIMARY KEY (id),
    FOREIGN KEY (flight_id) REFERENCES flights(id) ON DELETE CASCADE,
    UNIQUE KEY flight_seat (flight_id, seat_number)
);

-- Insert sample flights
INSERT INTO flights (flight_number, flight_name, source, destination, departure_time, arrival_time, departure_date, arrival_date, total_seats, available_seats, base_price, class_type) VALUES 
('AI101', 'Air India Express', 'Delhi', 'Mumbai', '08:00:00', '10:30:00', '2026-03-14', '2026-03-14', 150, 120, 3500.00, 'Economy'),
('AI102', 'Air India Express', 'Mumbai', 'Delhi', '11:00:00', '13:30:00', '2026-03-14', '2026-03-14', 150, 100, 3500.00, 'Economy'),
('AI201', 'Air India Business', 'Delhi', 'Bangalore', '09:00:00', '12:00:00', '2026-03-14', '2026-03-14', 80, 60, 8500.00, 'Business'),
('AI202', 'Air India Business', 'Bangalore', 'Delhi', '13:00:00', '16:00:00', '2026-03-14', '2026-03-14', 80, 70, 8500.00, 'Business'),
('AI301', 'Air India First', 'Delhi', 'Chennai', '07:00:00', '10:30:00', '2026-03-14', '2026-03-14', 40, 25, 15000.00, 'First Class'),
('AI302', 'Air India First', 'Chennai', 'Delhi', '11:30:00', '15:00:00', '2026-03-14', '2026-03-14', 40, 30, 15000.00, 'First Class');

-- Insert sample seats for flight AI101
INSERT INTO seats (flight_id, seat_number, seat_class, is_available, price) VALUES 
(1, '1A', 'Economy', TRUE, 3500.00), (1, '1B', 'Economy', TRUE, 3500.00), (1, '1C', 'Economy', TRUE, 3500.00),
(1, '2A', 'Economy', TRUE, 3500.00), (1, '2B', 'Economy', TRUE, 3500.00), (1, '2C', 'Economy', TRUE, 3500.00),
(1, '3A', 'Economy', TRUE, 3500.00), (1, '3B', 'Economy', TRUE, 3500.00), (1, '3C', 'Economy', TRUE, 3500.00),
(1, '4A', 'Economy', TRUE, 3500.00), (1, '4B', 'Economy', TRUE, 3500.00), (1, '4C', 'Economy', TRUE, 3500.00),
(1, '5A', 'Economy', TRUE, 3500.00), (1, '5B', 'Economy', TRUE, 3500.00), (1, '5C', 'Economy', TRUE, 3500.00);

-- Create discounts table
CREATE TABLE discounts (
    id INT(11) NOT NULL AUTO_INCREMENT,
    discount_code VARCHAR(20) NOT NULL,
    discount_percentage DECIMAL(5,2) NOT NULL,
    min_amount DECIMAL(10,2) DEFAULT NULL,
    max_usage INT(11) DEFAULT NULL,
    current_usage INT(11) DEFAULT 0,
    valid_from DATE NOT NULL,
    valid_to DATE NOT NULL,
    is_active BOOLEAN NOT NULL DEFAULT TRUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY discount_code (discount_code)
);

-- Insert sample discounts
INSERT INTO discounts (discount_code, discount_percentage, min_amount, max_usage, valid_from, valid_to) VALUES
('SAVE10', 10.00, 2000.00, 100, '2026-01-01', '2026-12-31'),
('SAVE20', 20.00, 5000.00, 50, '2026-01-01', '2026-12-31'),
('EARLY15', 15.00, 3000.00, 75, '2026-01-01', '2026-06-30');
