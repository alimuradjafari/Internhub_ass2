CREATE DATABASE IF NOT EXISTS internhub_assign2
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE internhub_assign2;

CREATE TABLE IF NOT EXISTS users (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(120) NOT NULL,
    email VARCHAR(160) NOT NULL UNIQUE,
    role ENUM('student', 'org') NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS internships (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    owner_id INT UNSIGNED NOT NULL,
    title VARCHAR(120) NOT NULL,
    company VARCHAR(120) NOT NULL,
    type ENUM('Paid', 'Unpaid') NOT NULL,
    min_semester TINYINT UNSIGNED NOT NULL,
    required_skill VARCHAR(80) NOT NULL,
    duration VARCHAR(60) NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_internships_owner
        FOREIGN KEY (owner_id) REFERENCES users(id) ON DELETE CASCADE,
    CONSTRAINT chk_min_semester
        CHECK (min_semester BETWEEN 1 AND 8)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS applications (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    student_id INT UNSIGNED NOT NULL,
    internship_id INT UNSIGNED NOT NULL,
    applicant_name VARCHAR(100) NOT NULL,
    applicant_email VARCHAR(160) NOT NULL,
    cv_filename VARCHAR(255) NOT NULL,
    status VARCHAR(40) NOT NULL DEFAULT 'Submitted',
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_applications_student
        FOREIGN KEY (student_id) REFERENCES users(id) ON DELETE CASCADE,
    CONSTRAINT fk_applications_internship
        FOREIGN KEY (internship_id) REFERENCES internships(id) ON DELETE CASCADE
) ENGINE=InnoDB;