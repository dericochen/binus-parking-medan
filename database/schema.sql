-- BINUS @Medan Parking Membership Management System
-- MySQL 8+ / MariaDB 10.11+ Schema

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

CREATE TABLE IF NOT EXISTS users (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    full_name VARCHAR(150) NOT NULL,
    nim VARCHAR(30) NOT NULL UNIQUE,
    phone VARCHAR(30) NULL,
    email VARCHAR(150) NULL,
    password VARCHAR(255) NOT NULL,
    role ENUM('student', 'binus_support') NOT NULL DEFAULT 'student',
    verification_status ENUM('unverified', 'verified') NOT NULL DEFAULT 'unverified',
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_users_role (role)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS vehicles (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    student_id INT UNSIGNED NOT NULL,
    vehicle_type ENUM('Motor', 'Mobil') NOT NULL,
    brand VARCHAR(80) NOT NULL,
    model VARCHAR(80) NOT NULL,
    color VARCHAR(50) NOT NULL,
    license_plate VARCHAR(25) NOT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_vehicles_student FOREIGN KEY (student_id) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_vehicles_student (student_id),
    INDEX idx_vehicles_plate (license_plate)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS parking_periods (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL UNIQUE,
    start_date DATE NOT NULL,
    end_date DATE NOT NULL,
    payment_amount DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    renewal_amount DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    application_open TINYINT(1) NOT NULL DEFAULT 1,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS applications (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    registration_number VARCHAR(40) NOT NULL UNIQUE,
    student_id INT UNSIGNED NOT NULL,
    vehicle_id INT UNSIGNED NOT NULL,
    application_type ENUM('new_membership', 'renewal') NOT NULL,
    parking_period_id INT UNSIGNED NOT NULL,
    status ENUM('SUBMITTED', 'UNDER_REVIEW', 'REVISION_REQUIRED', 'APPROVED', 'REJECTED') NOT NULL DEFAULT 'SUBMITTED',
    doc_gen_status ENUM('none', 'pending', 'generated', 'failed') NOT NULL DEFAULT 'none',
    individual_pdf_path VARCHAR(255) NULL,
    doc_gen_error TEXT NULL,
    approved_by INT UNSIGNED NULL,
    approved_at DATETIME NULL,
    submitted_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_app_student FOREIGN KEY (student_id) REFERENCES users(id) ON DELETE CASCADE,
    CONSTRAINT fk_app_vehicle FOREIGN KEY (vehicle_id) REFERENCES vehicles(id) ON DELETE RESTRICT,
    CONSTRAINT fk_app_period FOREIGN KEY (parking_period_id) REFERENCES parking_periods(id) ON DELETE RESTRICT,
    CONSTRAINT fk_app_approved_by FOREIGN KEY (approved_by) REFERENCES users(id) ON DELETE SET NULL,
    INDEX idx_app_status (status),
    INDEX idx_app_type_period (application_type, parking_period_id),
    INDEX idx_app_student (student_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS payments (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    application_id INT UNSIGNED NOT NULL,
    amount DECIMAL(12,2) NOT NULL,
    payment_date DATE NOT NULL,
    payment_method VARCHAR(80) NOT NULL,
    payment_reference VARCHAR(120) NULL,
    proof_file VARCHAR(255) NOT NULL,
    proof_mime VARCHAR(80) NOT NULL,
    proof_size INT UNSIGNED NOT NULL,
    verification_status ENUM('pending', 'verified', 'rejected') NOT NULL DEFAULT 'pending',
    verified_by INT UNSIGNED NULL,
    verified_at DATETIME NULL,
    CONSTRAINT fk_pay_app FOREIGN KEY (application_id) REFERENCES applications(id) ON DELETE CASCADE,
    CONSTRAINT fk_pay_verifier FOREIGN KEY (verified_by) REFERENCES users(id) ON DELETE SET NULL,
    INDEX idx_pay_app (application_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS application_documents (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    application_id INT UNSIGNED NOT NULL,
    document_type ENUM('ktp', 'stnk', 'other') NOT NULL,
    original_filename VARCHAR(255) NOT NULL,
    stored_filename VARCHAR(255) NOT NULL,
    mime_type VARCHAR(80) NOT NULL,
    file_size INT UNSIGNED NOT NULL,
    uploaded_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_doc_app FOREIGN KEY (application_id) REFERENCES applications(id) ON DELETE CASCADE,
    INDEX idx_doc_app_type (application_id, document_type)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS approval_logs (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    application_id INT UNSIGNED NOT NULL,
    support_user_id INT UNSIGNED NULL,
    action ENUM('SUBMITTED', 'UNDER_REVIEW', 'APPROVED', 'REJECTED', 'REVISION_REQUIRED', 'RESUBMITTED') NOT NULL,
    notes TEXT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_alog_app FOREIGN KEY (application_id) REFERENCES applications(id) ON DELETE CASCADE,
    CONSTRAINT fk_alog_user FOREIGN KEY (support_user_id) REFERENCES users(id) ON DELETE SET NULL,
    INDEX idx_alog_app (application_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS letter_templates (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    template_type ENUM('new_membership', 'renewal') NOT NULL UNIQUE,
    template_name VARCHAR(150) NOT NULL,
    letter_subject VARCHAR(255) NOT NULL,
    recipient_name VARCHAR(150) NOT NULL,
    recipient_address VARCHAR(150) NOT NULL,
    opening_text TEXT NOT NULL,
    attachments_text TEXT NOT NULL,
    closing_text TEXT NOT NULL,
    signatory_name VARCHAR(150) NOT NULL,
    signatory_title VARCHAR(150) NOT NULL,
    number_format VARCHAR(100) NOT NULL DEFAULT '{seq}/{roman_month}/BM-MDN/{year}',
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS generated_letters (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    letter_number VARCHAR(100) NOT NULL UNIQUE,
    application_type ENUM('new_membership', 'renewal') NOT NULL,
    parking_period_id INT UNSIGNED NOT NULL,
    letter_date DATE NOT NULL,
    generated_by INT UNSIGNED NOT NULL,
    file_path VARCHAR(255) NULL,
    generation_status ENUM('generated', 'failed') NOT NULL DEFAULT 'generated',
    generated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_glet_period FOREIGN KEY (parking_period_id) REFERENCES parking_periods(id) ON DELETE RESTRICT,
    CONSTRAINT fk_glet_user FOREIGN KEY (generated_by) REFERENCES users(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS print_batches (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    batch_number VARCHAR(50) NOT NULL UNIQUE,
    generated_letter_id INT UNSIGNED NULL,
    application_type ENUM('new_membership', 'renewal') NOT NULL,
    parking_period_id INT UNSIGNED NOT NULL,
    combined_pdf_path VARCHAR(255) NULL,
    zip_path VARCHAR(255) NULL,
    total_students INT UNSIGNED NOT NULL DEFAULT 0,
    generated_by INT UNSIGNED NOT NULL,
    print_status ENUM('NOT_PRINTED', 'PRINTED') NOT NULL DEFAULT 'NOT_PRINTED',
    printed_by INT UNSIGNED NULL,
    printed_at DATETIME NULL,
    reprint_count INT UNSIGNED NOT NULL DEFAULT 0,
    download_count INT UNSIGNED NOT NULL DEFAULT 0,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_pb_letter FOREIGN KEY (generated_letter_id) REFERENCES generated_letters(id) ON DELETE SET NULL,
    CONSTRAINT fk_pb_period FOREIGN KEY (parking_period_id) REFERENCES parking_periods(id) ON DELETE RESTRICT,
    CONSTRAINT fk_pb_gen_by FOREIGN KEY (generated_by) REFERENCES users(id) ON DELETE RESTRICT,
    CONSTRAINT fk_pb_printed_by FOREIGN KEY (printed_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS print_batch_items (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    print_batch_id INT UNSIGNED NOT NULL,
    application_id INT UNSIGNED NOT NULL,
    CONSTRAINT fk_pbi_batch FOREIGN KEY (print_batch_id) REFERENCES print_batches(id) ON DELETE CASCADE,
    CONSTRAINT fk_pbi_app FOREIGN KEY (application_id) REFERENCES applications(id) ON DELETE CASCADE,
    UNIQUE KEY uq_batch_app (print_batch_id, application_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS notifications (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id INT UNSIGNED NOT NULL,
    title VARCHAR(150) NOT NULL,
    message TEXT NOT NULL,
    is_read TINYINT(1) NOT NULL DEFAULT 0,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_notif_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_notif_user_read (user_id, is_read)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS activity_logs (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id INT UNSIGNED NULL,
    action VARCHAR(80) NOT NULL,
    entity_type VARCHAR(60) NOT NULL,
    entity_id INT UNSIGNED NULL,
    details TEXT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_act_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL,
    INDEX idx_act_created (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS system_settings (
    setting_key VARCHAR(80) PRIMARY KEY,
    setting_value TEXT NOT NULL,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS login_attempts (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    nim VARCHAR(30) NOT NULL,
    ip_address VARCHAR(45) NOT NULL,
    attempted_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_login_nim_ip (nim, ip_address, attempted_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

SET FOREIGN_KEY_CHECKS = 1;
