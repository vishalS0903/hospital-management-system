CREATE DATABASE IF NOT EXISTS hospital_management;
USE hospital_management;

-- =============================================
-- CORE TABLES
-- =============================================

CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(100) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    role ENUM('superadmin', 'doctor', 'patient', 'receptionist') NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS departments (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL UNIQUE,
    description TEXT,
    head_doctor_id INT DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS patients (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    phone VARCHAR(20),
    address TEXT,
    dob DATE,
    blood_group VARCHAR(5),
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS doctors (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    department_id INT DEFAULT NULL,
    department VARCHAR(100),
    specialization VARCHAR(100),
    consultation_fee DECIMAL(10,2) DEFAULT 500.00,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (department_id) REFERENCES departments(id) ON DELETE SET NULL
);

CREATE TABLE IF NOT EXISTS appointments (
    id INT AUTO_INCREMENT PRIMARY KEY,
    patient_id INT NOT NULL,
    doctor_id INT NOT NULL,
    appointment_date DATETIME NOT NULL,
    status ENUM('pending', 'confirmed', 'completed', 'cancelled') DEFAULT 'pending',
    reason TEXT,
    video_link VARCHAR(500) DEFAULT NULL,
    token_number INT DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (patient_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (doctor_id) REFERENCES users(id) ON DELETE CASCADE
);

-- =============================================
-- WARDS & BEDS
-- =============================================

CREATE TABLE IF NOT EXISTS wards (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    department_id INT DEFAULT NULL,
    capacity INT DEFAULT 10,
    FOREIGN KEY (department_id) REFERENCES departments(id) ON DELETE SET NULL
);

CREATE TABLE IF NOT EXISTS beds (
    id INT AUTO_INCREMENT PRIMARY KEY,
    ward_id INT NOT NULL,
    bed_number VARCHAR(20) NOT NULL,
    status ENUM('available', 'occupied', 'maintenance') DEFAULT 'available',
    patient_id INT DEFAULT NULL,
    admitted_at TIMESTAMP NULL DEFAULT NULL,
    FOREIGN KEY (ward_id) REFERENCES wards(id) ON DELETE CASCADE,
    FOREIGN KEY (patient_id) REFERENCES users(id) ON DELETE SET NULL
);

-- =============================================
-- INVENTORY / PHARMACY
-- =============================================

CREATE TABLE IF NOT EXISTS inventory (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(150) NOT NULL,
    category ENUM('medicine', 'equipment', 'supply') DEFAULT 'medicine',
    quantity INT NOT NULL DEFAULT 0,
    unit VARCHAR(30) DEFAULT 'units',
    min_stock INT DEFAULT 10,
    price_per_unit DECIMAL(10,2) DEFAULT 0.00,
    supplier VARCHAR(150),
    expiry_date DATE DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- =============================================
-- PRESCRIPTIONS
-- =============================================

CREATE TABLE IF NOT EXISTS prescriptions (
    id INT AUTO_INCREMENT PRIMARY KEY,
    appointment_id INT NOT NULL,
    doctor_id INT NOT NULL,
    patient_id INT NOT NULL,
    notes TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (appointment_id) REFERENCES appointments(id) ON DELETE CASCADE,
    FOREIGN KEY (doctor_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (patient_id) REFERENCES users(id) ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS prescription_items (
    id INT AUTO_INCREMENT PRIMARY KEY,
    prescription_id INT NOT NULL,
    medicine_name VARCHAR(150) NOT NULL,
    dosage VARCHAR(100),
    frequency VARCHAR(100),
    duration VARCHAR(100),
    FOREIGN KEY (prescription_id) REFERENCES prescriptions(id) ON DELETE CASCADE
);

-- =============================================
-- LAB REQUESTS
-- =============================================

CREATE TABLE IF NOT EXISTS lab_requests (
    id INT AUTO_INCREMENT PRIMARY KEY,
    appointment_id INT NOT NULL,
    doctor_id INT NOT NULL,
    patient_id INT NOT NULL,
    test_name VARCHAR(200) NOT NULL,
    notes TEXT,
    status ENUM('pending', 'processing', 'completed') DEFAULT 'pending',
    report_file VARCHAR(300) DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (appointment_id) REFERENCES appointments(id) ON DELETE CASCADE,
    FOREIGN KEY (doctor_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (patient_id) REFERENCES users(id) ON DELETE CASCADE
);

-- =============================================
-- DOCTOR SCHEDULES & LEAVES
-- =============================================

CREATE TABLE IF NOT EXISTS doctor_schedules (
    id INT AUTO_INCREMENT PRIMARY KEY,
    doctor_id INT NOT NULL,
    day_of_week ENUM('Monday','Tuesday','Wednesday','Thursday','Friday','Saturday','Sunday') NOT NULL,
    start_time TIME NOT NULL,
    end_time TIME NOT NULL,
    is_available TINYINT(1) DEFAULT 1,
    FOREIGN KEY (doctor_id) REFERENCES users(id) ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS leave_requests (
    id INT AUTO_INCREMENT PRIMARY KEY,
    doctor_id INT NOT NULL,
    leave_date DATE NOT NULL,
    reason TEXT,
    status ENUM('pending', 'approved', 'rejected') DEFAULT 'pending',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (doctor_id) REFERENCES users(id) ON DELETE CASCADE
);

-- =============================================
-- BILLING
-- =============================================

CREATE TABLE IF NOT EXISTS bills (
    id INT AUTO_INCREMENT PRIMARY KEY,
    patient_id INT NOT NULL,
    appointment_id INT DEFAULT NULL,
    total_amount DECIMAL(10,2) DEFAULT 0.00,
    discount DECIMAL(10,2) DEFAULT 0.00,
    tax DECIMAL(10,2) DEFAULT 0.00,
    final_amount DECIMAL(10,2) DEFAULT 0.00,
    status ENUM('pending', 'paid', 'cancelled') DEFAULT 'pending',
    payment_method ENUM('cash', 'card', 'online', 'insurance') DEFAULT 'cash',
    created_by INT DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (patient_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (appointment_id) REFERENCES appointments(id) ON DELETE SET NULL,
    FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL
);

CREATE TABLE IF NOT EXISTS bill_items (
    id INT AUTO_INCREMENT PRIMARY KEY,
    bill_id INT NOT NULL,
    description VARCHAR(255) NOT NULL,
    category ENUM('consultation', 'medicine', 'lab', 'room', 'other') DEFAULT 'other',
    amount DECIMAL(10,2) NOT NULL,
    FOREIGN KEY (bill_id) REFERENCES bills(id) ON DELETE CASCADE
);

-- =============================================
-- QUEUE MANAGEMENT
-- =============================================

CREATE TABLE IF NOT EXISTS queue_tokens (
    id INT AUTO_INCREMENT PRIMARY KEY,
    appointment_id INT NOT NULL,
    token_number INT NOT NULL,
    queue_date DATE NOT NULL,
    status ENUM('waiting', 'serving', 'done', 'skipped') DEFAULT 'waiting',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (appointment_id) REFERENCES appointments(id) ON DELETE CASCADE
);

-- =============================================
-- VISITOR MANAGEMENT
-- =============================================

CREATE TABLE IF NOT EXISTS visitors (
    id INT AUTO_INCREMENT PRIMARY KEY,
    visitor_name VARCHAR(100) NOT NULL,
    visitor_phone VARCHAR(20),
    patient_id INT NOT NULL,
    relationship VARCHAR(50),
    purpose TEXT,
    check_in TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    check_out TIMESTAMP NULL DEFAULT NULL,
    FOREIGN KEY (patient_id) REFERENCES users(id) ON DELETE CASCADE
);

-- =============================================
-- NOTIFICATIONS
-- =============================================

CREATE TABLE IF NOT EXISTS notifications (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    title VARCHAR(200) NOT NULL,
    message TEXT NOT NULL,
    is_read TINYINT(1) DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

-- =============================================
-- AUDIT LOGS
-- =============================================

CREATE TABLE IF NOT EXISTS audit_logs (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT DEFAULT NULL,
    user_name VARCHAR(100),
    action VARCHAR(200) NOT NULL,
    details TEXT,
    ip_address VARCHAR(45),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- =============================================
-- SEED DATA
-- =============================================

-- Default users (password for all is: 'password')
INSERT INTO users (name, email, password, role) VALUES 
('Super Admin', 'admin@hospital.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'superadmin'),
('Dr. John Doe', 'doctor@hospital.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'doctor'),
('Jane Smith', 'patient@hospital.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'patient'),
('Alice Brown', 'receptionist@hospital.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'receptionist');

-- Default departments
INSERT INTO departments (name, description) VALUES
('Cardiology', 'Heart and cardiovascular system'),
('Neurology', 'Brain and nervous system'),
('Orthopedics', 'Bones and musculoskeletal system'),
('General Medicine', 'General health and medical care'),
('Pediatrics', 'Child health and development');

-- Doctor profile
INSERT INTO doctors (user_id, department_id, department, specialization, consultation_fee)
VALUES (
    (SELECT id FROM users WHERE email='doctor@hospital.com'),
    (SELECT id FROM departments WHERE name='Cardiology'),
    'Cardiology',
    'Cardiologist',
    500.00
);

-- Patient profile
INSERT INTO patients (user_id, phone, address, dob, blood_group)
VALUES (
    (SELECT id FROM users WHERE email='patient@hospital.com'),
    '9876543210',
    '123 Health Ave, Medical City',
    '1990-01-01',
    'O+'
);

-- Default ward and beds
INSERT INTO wards (name, department_id, capacity) VALUES
('General Ward', (SELECT id FROM departments WHERE name='General Medicine'), 20),
('Cardiac ICU', (SELECT id FROM departments WHERE name='Cardiology'), 10);

INSERT INTO beds (ward_id, bed_number, status) VALUES
(1, 'GW-01', 'available'), (1, 'GW-02', 'available'), (1, 'GW-03', 'available'),
(1, 'GW-04', 'available'), (1, 'GW-05', 'available'),
(2, 'CI-01', 'available'), (2, 'CI-02', 'available'), (2, 'CI-03', 'available');

-- Sample inventory
INSERT INTO inventory (name, category, quantity, unit, min_stock, price_per_unit, supplier, expiry_date) VALUES
('Paracetamol 500mg', 'medicine', 500, 'tablets', 50, 2.50, 'MedSupply Co.', '2026-12-31'),
('Amoxicillin 250mg', 'medicine', 200, 'capsules', 30, 8.00, 'MedSupply Co.', '2026-06-30'),
('Blood Pressure Monitor', 'equipment', 5, 'units', 2, 2500.00, 'MediTech', NULL),
('Surgical Gloves (Box)', 'supply', 8, 'boxes', 10, 350.00, 'SafeHands Ltd.', '2027-01-01'),
('Insulin Syringes', 'supply', 15, 'packs', 5, 120.00, 'PharmaDirect', '2026-09-30');

-- Doctor schedule (Mon-Fri 9AM-5PM)
INSERT INTO doctor_schedules (doctor_id, day_of_week, start_time, end_time) VALUES
((SELECT id FROM users WHERE email='doctor@hospital.com'), 'Monday', '09:00:00', '17:00:00'),
((SELECT id FROM users WHERE email='doctor@hospital.com'), 'Tuesday', '09:00:00', '17:00:00'),
((SELECT id FROM users WHERE email='doctor@hospital.com'), 'Wednesday', '09:00:00', '17:00:00'),
((SELECT id FROM users WHERE email='doctor@hospital.com'), 'Thursday', '09:00:00', '17:00:00'),
((SELECT id FROM users WHERE email='doctor@hospital.com'), 'Friday', '09:00:00', '17:00:00');
