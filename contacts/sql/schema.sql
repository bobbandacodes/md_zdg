-- ZAMBEZI DIAMOND Group - Internal Contacts Directory
-- Subdomain target: call.zambezidiamond.co.zm

CREATE TABLE IF NOT EXISTS contact_companies (
    id INT AUTO_INCREMENT PRIMARY KEY,
    code VARCHAR(20) UNIQUE NOT NULL,
    name VARCHAR(150) NOT NULL,
    sort_order INT DEFAULT 100
);

INSERT IGNORE INTO contact_companies (code, name, sort_order) VALUES
('ZDG','Zambezi Diamond Group',10),
('ZDL','Zambezi Diamond Limited',20),
('ZDC','ZDC Limited',30),
('IBS','IBS Limited',40),
('BR','Blu Reef Limited',50);

CREATE TABLE IF NOT EXISTS contact_admins (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(80) UNIQUE NOT NULL,
    password_hash VARCHAR(255) NOT NULL,
    full_name VARCHAR(150) NOT NULL,
    is_super TINYINT(1) NOT NULL DEFAULT 0,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS contacts (
    id INT AUTO_INCREMENT PRIMARY KEY,
    company_id INT NOT NULL,
    full_name VARCHAR(150) NOT NULL,
    position VARCHAR(150) NOT NULL,
    position_rank INT NOT NULL DEFAULT 99,
    phone VARCHAR(40) NOT NULL,
    email VARCHAR(150) NULL,
    notes VARCHAR(500) NULL,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (company_id) REFERENCES contact_companies(id) ON DELETE CASCADE
);

CREATE INDEX idx_contacts_company_rank ON contacts (company_id, position_rank, full_name);
