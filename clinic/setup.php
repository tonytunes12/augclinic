<?php
// ─────────────────────────────────────────────────────────────────
//  AUC Clinic – Database Setup Script
//  Visit: http://localhost/clinic/setup.php  (run once, then delete)
// ─────────────────────────────────────────────────────────────────

define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'auc_clinic');

$errors = [];
$success = [];

$conn = new mysqli(DB_HOST, DB_USER, DB_PASS);
if ($conn->connect_error) {
    die('<div style="font-family:sans-serif;color:red;padding:40px">❌ Cannot connect to MySQL: ' . $conn->connect_error . '<br>Make sure XAMPP/WAMP/LAMP is running.</div>');
}

// SQL statements
$sqls = [
    "CREATE DATABASE IF NOT EXISTS `auc_clinic` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci",
    "USE `auc_clinic`",

    "CREATE TABLE IF NOT EXISTS `users` (
        `id` INT AUTO_INCREMENT PRIMARY KEY,
        `name` VARCHAR(100) NOT NULL,
        `email` VARCHAR(100) UNIQUE,
        `matric_number` VARCHAR(20) UNIQUE,
        `password` VARCHAR(255) NOT NULL,
        `role` ENUM('student','nurse','doctor','pharmacist','admin') NOT NULL DEFAULT 'student',
        `department` VARCHAR(100),
        `phone` VARCHAR(20),
        `gender` ENUM('Male','Female','Other'),
        `date_of_birth` DATE,
        `blood_group` VARCHAR(5),
        `genotype` VARCHAR(5),
        `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB",

    "CREATE TABLE IF NOT EXISTS `appointments` (
        `id` INT AUTO_INCREMENT PRIMARY KEY,
        `student_id` INT NOT NULL,
        `appointment_number` VARCHAR(20) UNIQUE,
        `appointment_type` VARCHAR(50) DEFAULT 'General Consultation',
        `reason` TEXT,
        `status` ENUM('pending','approved','rejected','in_consultation','completed','cancelled') DEFAULT 'pending',
        `priority` ENUM('normal','urgent','emergency') DEFAULT 'normal',
        `nurse_id` INT,
        `nurse_notes` TEXT,
        `approved_at` TIMESTAMP NULL,
        `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (`student_id`) REFERENCES `users`(`id`) ON DELETE CASCADE,
        FOREIGN KEY (`nurse_id`) REFERENCES `users`(`id`) ON DELETE SET NULL
    ) ENGINE=InnoDB",

    "CREATE TABLE IF NOT EXISTS `consultations` (
        `id` INT AUTO_INCREMENT PRIMARY KEY,
        `appointment_id` INT NOT NULL,
        `doctor_id` INT NOT NULL,
        `symptoms` TEXT,
        `diagnosis` TEXT,
        `doctor_notes` TEXT,
        `status` ENUM('pending','completed','forwarded') DEFAULT 'pending',
        `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (`appointment_id`) REFERENCES `appointments`(`id`) ON DELETE CASCADE,
        FOREIGN KEY (`doctor_id`) REFERENCES `users`(`id`) ON DELETE CASCADE
    ) ENGINE=InnoDB",

    "CREATE TABLE IF NOT EXISTS `prescriptions` (
        `id` INT AUTO_INCREMENT PRIMARY KEY,
        `consultation_id` INT NOT NULL,
        `appointment_id` INT NOT NULL,
        `student_id` INT NOT NULL,
        `doctor_id` INT NOT NULL,
        `status` ENUM('pending','dispensed','partial') DEFAULT 'pending',
        `pharmacist_id` INT,
        `pharmacist_notes` TEXT,
        `dispensed_at` TIMESTAMP NULL,
        `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (`consultation_id`) REFERENCES `consultations`(`id`) ON DELETE CASCADE,
        FOREIGN KEY (`appointment_id`) REFERENCES `appointments`(`id`) ON DELETE CASCADE,
        FOREIGN KEY (`student_id`) REFERENCES `users`(`id`) ON DELETE CASCADE,
        FOREIGN KEY (`doctor_id`) REFERENCES `users`(`id`) ON DELETE CASCADE
    ) ENGINE=InnoDB",

    "CREATE TABLE IF NOT EXISTS `prescription_items` (
        `id` INT AUTO_INCREMENT PRIMARY KEY,
        `prescription_id` INT NOT NULL,
        `drug_name` VARCHAR(100) NOT NULL,
        `dosage` VARCHAR(100),
        `direction` TEXT,
        `quantity` INT DEFAULT 1,
        FOREIGN KEY (`prescription_id`) REFERENCES `prescriptions`(`id`) ON DELETE CASCADE
    ) ENGINE=InnoDB",

    "CREATE TABLE IF NOT EXISTS `emergencies` (
        `id` INT AUTO_INCREMENT PRIMARY KEY,
        `student_id` INT NOT NULL,
        `description` TEXT NOT NULL,
        `location` VARCHAR(200),
        `status` ENUM('open','responded','resolved') DEFAULT 'open',
        `responded_by` INT,
        `response_notes` TEXT,
        `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (`student_id`) REFERENCES `users`(`id`) ON DELETE CASCADE
    ) ENGINE=InnoDB",

    "CREATE TABLE IF NOT EXISTS `notifications` (
        `id` INT AUTO_INCREMENT PRIMARY KEY,
        `user_id` INT NOT NULL,
        `title` VARCHAR(200),
        `message` TEXT,
        `is_read` TINYINT DEFAULT 0,
        `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE
    ) ENGINE=InnoDB",
];

foreach ($sqls as $sql) {
    if (!$conn->query($sql)) {
        $errors[] = "SQL Error: " . $conn->error . "<br><small>$sql</small>";
    }
}

// Insert default accounts (password = "password" for all)
$defaultUsers = [
    ['Admin User',       'admin@auc.edu.ng',        null,       'admin',       'Administration'],
    ['Dr. Ayoade',       'doctor@auc.edu.ng',        null,       'doctor',      'Clinic'],
    ['Nurse Amaka',      'nurse@auc.edu.ng',         null,       'nurse',       'Front Desk'],
    ['Pharm. Bello',     'pharmacist@auc.edu.ng',    null,       'pharmacist',  'Pharmacy'],
    ['Anthony Oyetunde', 'anthony@student.auc.edu.ng', '23/0235', 'student',   'Computer Science'],
];

$hashed = password_hash('password', PASSWORD_BCRYPT);

foreach ($defaultUsers as $u) {
    $stmt = $conn->prepare("INSERT IGNORE INTO users (name, email, matric_number, password, role, department) VALUES (?,?,?,?,?,?)");
    $stmt->bind_param("ssssss", $u[0], $u[1], $u[2], $hashed, $u[3], $u[4]);
    if ($stmt->execute()) {
        if ($stmt->affected_rows > 0) $success[] = "Created: <strong>{$u[0]}</strong> ({$u[3]})";
    } else {
        if (strpos($conn->error, 'Duplicate') === false) {
            $errors[] = "Failed to insert {$u[0]}: " . $conn->error;
        }
    }
    $stmt->close();
}

$conn->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>AUC Clinic – Setup</title>
<link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@600&family=Source+Sans+3:wght@400;600&display=swap" rel="stylesheet">
<style>
*, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }
body { font-family: 'Source Sans 3', sans-serif; background: #f8f5f0; min-height: 100vh; display: flex; align-items: center; justify-content: center; padding: 20px; }
.wrap { background: white; border-radius: 16px; box-shadow: 0 10px 40px rgba(0,0,0,0.1); max-width: 620px; width: 100%; overflow: hidden; }
.hero { background: #1a2744; color: white; padding: 32px; text-align: center; }
.hero h1 { font-family: 'Playfair Display', serif; font-size: 1.8rem; margin-bottom: 8px; }
.hero p { opacity: 0.7; font-size: 0.9rem; }
.body { padding: 28px 32px; }
.section { margin-bottom: 20px; }
.section h2 { font-size: 0.8rem; text-transform: uppercase; letter-spacing: 0.06em; color: #718096; font-weight: 600; margin-bottom: 10px; }
.item { padding: 10px 14px; border-radius: 8px; font-size: 0.875rem; margin-bottom: 6px; display: flex; align-items: center; gap: 10px; }
.item.ok { background: #f0fff4; color: #276749; }
.item.err { background: #fff5f5; color: #c53030; }
.accounts { border: 1px solid #e2e8f0; border-radius: 10px; overflow: hidden; margin-bottom: 20px; }
.acc-row { display: grid; grid-template-columns: 1fr 1fr 1fr; padding: 10px 14px; font-size: 0.82rem; border-bottom: 1px solid #e2e8f0; }
.acc-row:last-child { border-bottom: none; }
.acc-row.head { background: #f8f5f0; font-weight: 600; font-size: 0.72rem; text-transform: uppercase; color: #718096; }
.acc-row span.role { display: inline-block; padding: 2px 8px; border-radius: 10px; font-size: 0.7rem; font-weight: 600; text-transform: uppercase; }
.role-admin { background: #ede9fe; color: #5b21b6; }
.role-doctor { background: #dbeafe; color: #1e40af; }
.role-nurse { background: #d1fae5; color: #065f46; }
.role-pharmacist { background: #fef3c7; color: #92400e; }
.role-student { background: #fee2e2; color: #991b1b; }
.warning { background: #fffbeb; border: 1px solid #fcd34d; border-radius: 8px; padding: 12px 14px; font-size: 0.82rem; color: #92400e; margin-bottom: 20px; }
.btn { display: inline-flex; align-items: center; gap: 6px; padding: 12px 24px; border-radius: 8px; font-family: 'Source Sans 3', sans-serif; font-size: 0.9rem; font-weight: 600; text-decoration: none; background: #8b1a2b; color: white; border: none; cursor: pointer; }
.btn:hover { opacity: 0.9; }
</style>
</head>
<body>
<div class="wrap">
    <div class="hero">
        <div style="font-size:2.5rem;margin-bottom:12px">🏥</div>
        <h1>AUC Clinic Setup</h1>
        <p>Adeleke University Clinic Management System</p>
    </div>
    <div class="body">

        <?php if (!empty($errors)): ?>
        <div class="section">
            <h2>❌ Errors</h2>
            <?php foreach ($errors as $e): ?>
            <div class="item err">⚠ <?= $e ?></div>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>

        <div class="section">
            <h2><?= empty($errors) ? '✅ Database Setup Complete' : 'Tables Created' ?></h2>
            <?php foreach ([
                'users','appointments','consultations','prescriptions',
                'prescription_items','emergencies','notifications'
            ] as $t): ?>
            <div class="item ok">✓ Table <strong>`<?= $t ?>`</strong> ready</div>
            <?php endforeach; ?>
        </div>

        <div class="section">
            <h2>Default Test Accounts</h2>
            <div class="accounts">
                <div class="acc-row head">
                    <span>Name / Login</span><span>Role</span><span>Password</span>
                </div>
                <?php foreach ([
                    ['admin@auc.edu.ng',        'Admin User',       'admin'],
                    ['doctor@auc.edu.ng',        'Dr. Ayoade',       'doctor'],
                    ['nurse@auc.edu.ng',         'Nurse Amaka',      'nurse'],
                    ['pharmacist@auc.edu.ng',    'Pharm. Bello',     'pharmacist'],
                    ['23/0235',                  'Anthony Oyetunde', 'student'],
                ] as $acc): ?>
                <div class="acc-row">
                    <span style="font-weight:600;word-break:break-all"><?= $acc[0] ?></span>
                    <span><span class="role role-<?= $acc[2] ?>"><?= ucfirst($acc[2]) ?></span></span>
                    <span style="font-family:monospace;background:#f1f5f9;padding:2px 8px;border-radius:4px">password</span>
                </div>
                <?php endforeach; ?>
            </div>
        </div>

        <div class="warning">
            ⚠ <strong>Security:</strong> Delete or rename this file (<code>setup.php</code>) after setup. Do not leave it accessible in production.
        </div>

        <a href="index.php" class="btn">→ Go to Login Page</a>
    </div>
</div>
</body>
</html>
