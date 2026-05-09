-- AUC Clinic Management System Database
-- Adeleke University Clinic

CREATE DATABASE IF NOT EXISTS auc_clinic;
USE auc_clinic;

-- Users table (all roles)
CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(100) UNIQUE,
    matric_number VARCHAR(20) UNIQUE,
    password VARCHAR(255) NOT NULL,
    role ENUM('student','nurse','doctor','pharmacist','admin') NOT NULL DEFAULT 'student',
    department VARCHAR(100),
    phone VARCHAR(20),
    gender ENUM('Male','Female','Other'),
    date_of_birth DATE,
    blood_group VARCHAR(5),
    genotype VARCHAR(5),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Appointments table
CREATE TABLE IF NOT EXISTS appointments (
    id INT AUTO_INCREMENT PRIMARY KEY,
    student_id INT NOT NULL,
    appointment_number VARCHAR(20) UNIQUE,
    appointment_type VARCHAR(50) DEFAULT 'General Consultation',
    reason TEXT,
    status ENUM('pending','approved','rejected','in_consultation','completed','cancelled') DEFAULT 'pending',
    priority ENUM('normal','urgent','emergency') DEFAULT 'normal',
    nurse_id INT,
    nurse_notes TEXT,
    approved_at TIMESTAMP NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (student_id) REFERENCES users(id),
    FOREIGN KEY (nurse_id) REFERENCES users(id)
);

-- Consultations table (doctor fills this)
CREATE TABLE IF NOT EXISTS consultations (
    id INT AUTO_INCREMENT PRIMARY KEY,
    appointment_id INT NOT NULL,
    doctor_id INT NOT NULL,
    symptoms TEXT,
    diagnosis TEXT,
    doctor_notes TEXT,
    status ENUM('pending','completed','forwarded') DEFAULT 'pending',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (appointment_id) REFERENCES appointments(id),
    FOREIGN KEY (doctor_id) REFERENCES users(id)
);

-- Prescriptions table
CREATE TABLE IF NOT EXISTS prescriptions (
    id INT AUTO_INCREMENT PRIMARY KEY,
    consultation_id INT NOT NULL,
    appointment_id INT NOT NULL,
    student_id INT NOT NULL,
    doctor_id INT NOT NULL,
    status ENUM('pending','dispensed','partial') DEFAULT 'pending',
    payment_status ENUM('paid','unpaid','partial_payment') DEFAULT 'unpaid',
    pharmacist_id INT,
    pharmacist_notes TEXT,
    dispensed_at TIMESTAMP NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (consultation_id) REFERENCES consultations(id),
    FOREIGN KEY (appointment_id) REFERENCES appointments(id),
    FOREIGN KEY (student_id) REFERENCES users(id),
    FOREIGN KEY (doctor_id) REFERENCES users(id)
);

-- Prescription items
CREATE TABLE IF NOT EXISTS prescription_items (
    id INT AUTO_INCREMENT PRIMARY KEY,
    prescription_id INT NOT NULL,
    drug_name VARCHAR(100) NOT NULL,
    dosage VARCHAR(100),
    direction TEXT,
    quantity INT DEFAULT 1,
    FOREIGN KEY (prescription_id) REFERENCES prescriptions(id)
);

-- Emergency requests
CREATE TABLE IF NOT EXISTS emergencies (
    id INT AUTO_INCREMENT PRIMARY KEY,
    student_id INT NOT NULL,
    description TEXT NOT NULL,
    location VARCHAR(200),
    can_walk ENUM('yes','no','unknown') DEFAULT 'unknown',
    symptoms VARCHAR(255),
    allergies VARCHAR(255),
    status ENUM('open','responded','resolved') DEFAULT 'open',
    responded_by INT,
    response_notes TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (student_id) REFERENCES users(id)
);

-- Notifications
CREATE TABLE IF NOT EXISTS notifications (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    title VARCHAR(200),
    message TEXT,
    is_read TINYINT DEFAULT 0,
    route_type VARCHAR(50),
    route_id INT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id)
);

-- Insert default admin and staff accounts
INSERT INTO users (name, email, matric_number, password, role, department) VALUES
('Admin User', 'admin@auc.edu.ng', NULL, '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin', 'Administration'),
('Dr. Ayoade', 'doctor@auc.edu.ng', NULL, '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'doctor', 'Clinic'),
('Nurse Amaka', 'nurse@auc.edu.ng', NULL, '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'nurse', 'Front Desk'),
('Pharm. Bello', 'pharmacist@auc.edu.ng', NULL, '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'pharmacist', 'Pharmacy'),
('Anthony Oyetunde', 'anthony@student.auc.edu.ng', '23/0235', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'student', 'Computer Science')
ON DUPLICATE KEY UPDATE name=VALUES(name);

-- Password for all test accounts is: password
