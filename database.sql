-- 1. Create and Select Database
CREATE DATABASE IF NOT EXISTS panchayat_db
CHARACTER SET utf8mb4
COLLATE utf8mb4_unicode_ci;

USE panchayat_db;

-- 2. Create Complaints Table
CREATE TABLE IF NOT EXISTS complaints (
    id INT AUTO_INCREMENT PRIMARY KEY,
    tracking_id VARCHAR(20) UNIQUE NOT NULL,
    full_name VARCHAR(100) NOT NULL,
    mobile VARCHAR(15) NOT NULL,
    district VARCHAR(50) NOT NULL,
    ward VARCHAR(50) NOT NULL,
    category VARCHAR(50) NOT NULL,
    manual_location TEXT NOT NULL,
    description TEXT NOT NULL,
    media_path VARCHAR(255),
    status VARCHAR(20) DEFAULT 'Pending',
    assigned_item TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- 3. Create Inventory Table
CREATE TABLE IF NOT EXISTS inventory (
    id INT AUTO_INCREMENT PRIMARY KEY,
    item_name VARCHAR(100) UNIQUE NOT NULL,
    category VARCHAR(50) NOT NULL,
    stock INT NOT NULL DEFAULT 0
);

-- 4. Create Citizen Verification Registry Table
CREATE TABLE IF NOT EXISTS citizen_registry (
    id INT AUTO_INCREMENT PRIMARY KEY,
    citizen_name VARCHAR(100) NOT NULL,
    aadhaar_no VARCHAR(30) UNIQUE NOT NULL,
    mobile VARCHAR(15) NOT NULL,
    pincode VARCHAR(10) NOT NULL
);

-- 5. Seed Starter Maintenance Inventory
INSERT IGNORE INTO inventory (item_name, category, stock) VALUES
('PVC Pipe (2 inch)', 'Plumbing', 25),
('Pipe Wrench', 'Plumbing', 10),
('LED Street Bulb (50W)', 'Electrical', 30),
('Copper Wire Roll', 'Electrical', 15),
('Cement Bag (50kg)', 'Construction', 40),
('Pest Control Spray', 'Sanitation', 20);

-- 6. Seed Sample Complaint for Immediate Testing
INSERT IGNORE INTO complaints (tracking_id, full_name, mobile, district, ward, category, manual_location, description, status, assigned_item) VALUES
('GP-12345', 'Ramesh Sharma (Verified)', '9826011001', 'Indore', '452001', 'Water Leakage', 'Near Panchayat Bhawan, Indore | 22.7196,75.8577', 'Main water supply pipeline is leaking near the primary school gate.', 'In Progress', '{"PVC Pipe (2 inch)":2,"Pipe Wrench":1}');
