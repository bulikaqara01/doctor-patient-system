-- ==========================================
-- 1. KRIJIMI I TABELAVE
-- ==========================================

CREATE TABLE IF NOT EXISTS users (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    name VARCHAR(150) NOT NULL,
    email VARCHAR(255) NOT NULL,
    password VARCHAR(255) NOT NULL,
    role ENUM('admin', 'doctor') NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_users_email (email)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS doctors (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    user_id INT UNSIGNED NOT NULL,
    specialization VARCHAR(120) NOT NULL,
    phone VARCHAR(30) NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_doctors_user (user_id),
    CONSTRAINT fk_doctors_user FOREIGN KEY (user_id) REFERENCES users (id)
        ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS patients (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    full_name VARCHAR(180) NOT NULL,
    birth_date DATE NOT NULL,
    gender ENUM('Female', 'Male', 'Other') NOT NULL,
    phone VARCHAR(30) NULL,
    email VARCHAR(255) NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_patients_name (full_name)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS appointments (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    doctor_id INT UNSIGNED NOT NULL,
    patient_id INT UNSIGNED NOT NULL,
    appointment_date DATE NOT NULL,
    appointment_time TIME NOT NULL,
    reason VARCHAR(500) NOT NULL,
    status ENUM('Pending', 'Completed', 'Cancelled') NOT NULL DEFAULT 'Pending',
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_appointments_doctor_slot (doctor_id, appointment_date, appointment_time, status),
    KEY idx_appointments_patient_date (patient_id, appointment_date),
    CONSTRAINT fk_appointments_doctor FOREIGN KEY (doctor_id) REFERENCES doctors (id)
        ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT fk_appointments_patient FOREIGN KEY (patient_id) REFERENCES patients (id)
        ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS visits (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    appointment_id INT UNSIGNED NOT NULL,
    diagnosis TEXT NOT NULL,
    treatment TEXT NOT NULL,
    notes TEXT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_visits_appointment (appointment_id),
    CONSTRAINT fk_visits_appointment FOREIGN KEY (appointment_id) REFERENCES appointments (id)
        ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB;

-- ==========================================
-- 2. SHTIMI I TË DHËNAVE (ADMIN, DOCTOR, PATIENTS)
-- ==========================================

-- Admin (Email: admin@clinicdesk.local | Password: password)
INSERT INTO users (name, email, password, role)
VALUES (
    'Admin Kryesor',
    'admin@clinicdesk.local',
    '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi',
    'admin'
)
ON DUPLICATE KEY UPDATE name = VALUES(name);

-- Doctor (Email: doctor@clinicdesk.local | Password: password)
INSERT INTO users (name, email, password, role)
VALUES (
    'Dr. Arben Krasniqi',
    'doctor@clinicdesk.local',
    '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi',
    'doctor'
)
ON DUPLICATE KEY UPDATE name = VALUES(name);

INSERT INTO doctors (user_id, specialization, phone)
SELECT id, 'Mjekësi e Përgjithshme', '+383 44 123 456'
FROM users
WHERE email = 'doctor@clinicdesk.local'
ON DUPLICATE KEY UPDATE
    specialization = VALUES(specialization),
    phone = VALUES(phone);

-- Pacientët
INSERT INTO patients (full_name, birth_date, gender, phone, email)
VALUES
    ('Elena Berisha', '1995-04-12', 'Female', '+383 49 111 222', 'elena.berisha@example.com'),
    ('Driton Hoxha', '1988-09-23', 'Male', '+383 45 333 444', 'driton.hoxha@example.com'),
    ('Valbona Gashi', '2001-01-30', 'Female', NULL, NULL);