-- ZAMBEZI DIAMOND Group - Mothers Day Application System
-- Run this in phpMyAdmin or mysql CLI

CREATE DATABASE IF NOT EXISTS zdg_md CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE zdg_md;

CREATE TABLE IF NOT EXISTS companies (
    id INT AUTO_INCREMENT PRIMARY KEY,
    code VARCHAR(10) UNIQUE NOT NULL,
    name VARCHAR(150) NOT NULL
);

INSERT IGNORE INTO companies (code, name) VALUES
('ZDG','Zambezi Diamond Group'),
('ZDL','Zambezi Diamond Limited'),
('ZDC','ZDC Limited'),
('IBS','IBS Limited'),
('BR','Blu Reef Limited');

CREATE TABLE IF NOT EXISTS employees (
    id INT AUTO_INCREMENT PRIMARY KEY,
    company_id INT NOT NULL,
    full_name VARCHAR(150) NOT NULL,
    nrc VARCHAR(40) UNIQUE NOT NULL,
    employee_no VARCHAR(20) UNIQUE NOT NULL,
    password_hash VARCHAR(255) NULL,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (company_id) REFERENCES companies(id) ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS admins (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(80) UNIQUE NOT NULL,
    password_hash VARCHAR(255) NOT NULL,
    full_name VARCHAR(150) NOT NULL,
    role ENUM('HR','HR_OFFICER','AUDITOR','READONLY') NOT NULL DEFAULT 'READONLY',
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP
);

-- Default HR account: username hr@zdg / password md@zdg123
INSERT IGNORE INTO admins (username, password_hash, full_name, role) VALUES
('hr@zdg', '$2y$10$E9d8mkJq7mYp6pJ5gWcN5uYJqkV0bZ8Vw5kXjE2XHhU3o2jP6K9eO', 'HR Administrator', 'HR');
-- NOTE: hash above corresponds to md@zdg123 (verified at runtime; see install.php which resets it)

CREATE TABLE IF NOT EXISTS applications (
    id INT AUTO_INCREMENT PRIMARY KEY,
    employee_id INT NOT NULL,
    company_id INT NOT NULL,
    md_date DATE NOT NULL,
    md_month VARCHAR(7) NOT NULL,            -- YYYY-MM lock for one-per-month rule
    status ENUM('PENDING','APPROVED','REJECTED') DEFAULT 'PENDING',
    reason_for_late VARCHAR(500) NULL,        -- if applied <2 days before
    decision_reason VARCHAR(500) NULL,
    decided_by INT NULL,
    created_by ENUM('EMPLOYEE','HR') DEFAULT 'EMPLOYEE',
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    decided_at DATETIME NULL,
    UNIQUE KEY uniq_emp_month (employee_id, md_month),
    FOREIGN KEY (employee_id) REFERENCES employees(id) ON DELETE CASCADE,
    FOREIGN KEY (company_id) REFERENCES companies(id) ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS contacts (
    id INT AUTO_INCREMENT PRIMARY KEY,
    company_id INT NOT NULL,
    position VARCHAR(120) NOT NULL,
    name VARCHAR(150) NOT NULL,
    phone VARCHAR(40) NOT NULL,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (company_id) REFERENCES companies(id) ON DELETE CASCADE
);
