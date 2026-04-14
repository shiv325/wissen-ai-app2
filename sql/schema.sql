-- Smart Seat Booking System - Database Schema
-- Run this in your MySQL database

CREATE DATABASE IF NOT EXISTS smart_seat_booking;
USE smart_seat_booking;

-- Employees table
CREATE TABLE IF NOT EXISTS employees (
    id INT PRIMARY KEY AUTO_INCREMENT,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(150) UNIQUE NOT NULL,
    squad_id INT DEFAULT NULL,
    batch TINYINT NOT NULL CHECK (batch IN (1, 2)),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Seats table
CREATE TABLE IF NOT EXISTS seats (
    id INT PRIMARY KEY AUTO_INCREMENT,
    seat_label VARCHAR(20) NOT NULL,
    type ENUM('fixed', 'floating') NOT NULL DEFAULT 'floating',
    assigned_batch INT NULL,
    floor_zone VARCHAR(50) DEFAULT 'A',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Bookings table
CREATE TABLE IF NOT EXISTS bookings (
    id INT PRIMARY KEY AUTO_INCREMENT,
    employee_id INT NOT NULL,
    seat_id INT NOT NULL,
    date DATE NOT NULL,
    status ENUM('booked', 'blocked') NOT NULL DEFAULT 'booked',
    expiry DATETIME NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (employee_id) REFERENCES employees(id) ON DELETE CASCADE,
    FOREIGN KEY (seat_id) REFERENCES seats(id) ON DELETE CASCADE,
    UNIQUE KEY unique_seat_date (seat_id, date)
);

-- Holidays table
CREATE TABLE IF NOT EXISTS holidays (
    id INT PRIMARY KEY AUTO_INCREMENT,
    date DATE NOT NULL UNIQUE,
    description VARCHAR(255) DEFAULT NULL
);

-- Indexes for performance
CREATE INDEX idx_bookings_date ON bookings(date);
CREATE INDEX idx_bookings_employee ON bookings(employee_id);
CREATE INDEX idx_bookings_status ON bookings(status);
CREATE INDEX idx_seats_type ON seats(type);

-- =============================================
-- SEED DATA
-- =============================================

-- Sample Employees (Batch 1)
INSERT INTO employees (name, email, squad_id, batch) VALUES
('Arun Kumar',     'arun@company.com',    1, 1),
('Priya Sharma',   'priya@company.com',   1, 1),
('Rahul Verma',    'rahul@company.com',   2, 1),
('Sneha Nair',     'sneha@company.com',   2, 1),
('Vikram Singh',   'vikram@company.com',  3, 1),
('Pooja Menon',    'pooja@company.com',   3, 1),
('Ankit Gupta',    'ankit@company.com',   4, 1),
('Divya Iyer',     'divya@company.com',   4, 1),
('Rohit Patel',    'rohit@company.com',   5, 1),
('Meena Joshi',    'meena@company.com',   5, 1);

-- Sample Employees (Batch 2)
INSERT INTO employees (name, email, squad_id, batch) VALUES
('Suresh Reddy',   'suresh@company.com',  1, 2),
('Kavya Pillai',   'kavya@company.com',   1, 2),
('Deepak Rao',     'deepak@company.com',  2, 2),
('Anjali Das',     'anjali@company.com',  2, 2),
('Manoj Kumar',    'manoj@company.com',   3, 2),
('Lakshmi TR',     'lakshmi@company.com', 3, 2),
('Arjun Nambiar',  'arjun@company.com',   4, 2),
('Ritu Malhotra',  'ritu@company.com',    4, 2),
('Sanjay Bose',    'sanjay@company.com',  5, 2),
('Tanya Khanna',   'tanya@company.com',   5, 2);

-- Seats: 20 fixed batch-1, 20 fixed batch-2, 10 floating
INSERT INTO seats (seat_label, type, assigned_batch, floor_zone) VALUES
('A-01','fixed',1,'Zone A'),('A-02','fixed',1,'Zone A'),('A-03','fixed',1,'Zone A'),('A-04','fixed',1,'Zone A'),
('A-05','fixed',1,'Zone A'),('A-06','fixed',1,'Zone A'),('A-07','fixed',1,'Zone A'),('A-08','fixed',1,'Zone A'),
('A-09','fixed',1,'Zone A'),('A-10','fixed',1,'Zone A'),
('B-01','fixed',1,'Zone B'),('B-02','fixed',1,'Zone B'),('B-03','fixed',1,'Zone B'),('B-04','fixed',1,'Zone B'),
('B-05','fixed',1,'Zone B'),('B-06','fixed',1,'Zone B'),('B-07','fixed',1,'Zone B'),('B-08','fixed',1,'Zone B'),
('B-09','fixed',1,'Zone B'),('B-10','fixed',1,'Zone B'),
('C-01','fixed',2,'Zone C'),('C-02','fixed',2,'Zone C'),('C-03','fixed',2,'Zone C'),('C-04','fixed',2,'Zone C'),
('C-05','fixed',2,'Zone C'),('C-06','fixed',2,'Zone C'),('C-07','fixed',2,'Zone C'),('C-08','fixed',2,'Zone C'),
('C-09','fixed',2,'Zone C'),('C-10','fixed',2,'Zone C'),
('D-01','fixed',2,'Zone D'),('D-02','fixed',2,'Zone D'),('D-03','fixed',2,'Zone D'),('D-04','fixed',2,'Zone D'),
('D-05','fixed',2,'Zone D'),('D-06','fixed',2,'Zone D'),('D-07','fixed',2,'Zone D'),('D-08','fixed',2,'Zone D'),
('D-09','fixed',2,'Zone D'),('D-10','fixed',2,'Zone D'),
('F-01','floating',NULL,'Float Zone'),('F-02','floating',NULL,'Float Zone'),
('F-03','floating',NULL,'Float Zone'),('F-04','floating',NULL,'Float Zone'),
('F-05','floating',NULL,'Float Zone'),('F-06','floating',NULL,'Float Zone'),
('F-07','floating',NULL,'Float Zone'),('F-08','floating',NULL,'Float Zone'),
('F-09','floating',NULL,'Float Zone'),('F-10','floating',NULL,'Float Zone');

-- Sample Holidays
INSERT INTO holidays (date, description) VALUES
('2025-01-26', 'Republic Day'),
('2025-08-15', 'Independence Day'),
('2025-10-02', 'Gandhi Jayanti'),
('2025-11-01', 'Diwali'),
('2025-12-25', 'Christmas');
