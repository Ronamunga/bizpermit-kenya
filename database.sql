-- =====================================================================
--  BizPermit Kenya - database schema + starter data
--  Import this file in phpMyAdmin (Import tab). Safe to import once.
-- =====================================================================
CREATE DATABASE IF NOT EXISTS bizpermit CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE bizpermit;

CREATE TABLE IF NOT EXISTS users (
    user_id       INT AUTO_INCREMENT PRIMARY KEY,
    full_name     VARCHAR(100) NOT NULL,
    email         VARCHAR(120) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    role          ENUM('business','admin') NOT NULL DEFAULT 'business',
    created_at    TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS businesses (
    business_id       INT AUTO_INCREMENT PRIMARY KEY,
    user_id           INT NOT NULL,
    business_name     VARCHAR(150) NOT NULL,
    business_activity VARCHAR(150) NOT NULL,
    location          VARCHAR(150) NOT NULL,
    created_at        TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS authorities (
    authority_id   INT AUTO_INCREMENT PRIMARY KEY,
    authority_name VARCHAR(150) NOT NULL UNIQUE,
    level          ENUM('County','National') NOT NULL DEFAULT 'County',
    website        VARCHAR(200) NULL
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS license_types (
    type_id         INT AUTO_INCREMENT PRIMARY KEY,
    authority_id    INT NOT NULL,
    type_name       VARCHAR(150) NOT NULL,
    description     TEXT NULL,
    validity_months INT NOT NULL DEFAULT 12,
    UNIQUE KEY uq_type (authority_id, type_name),
    FOREIGN KEY (authority_id) REFERENCES authorities(authority_id) ON DELETE RESTRICT
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS licenses (
    license_id     INT AUTO_INCREMENT PRIMARY KEY,
    business_id    INT NOT NULL,
    type_id        INT NOT NULL,
    license_number VARCHAR(80) NOT NULL,
    issue_date     DATE NOT NULL,
    expiry_date    DATE NOT NULL,
    status         ENUM('Active','Expiring Soon','Expired') NOT NULL DEFAULT 'Active',
    FOREIGN KEY (business_id) REFERENCES businesses(business_id) ON DELETE CASCADE,
    FOREIGN KEY (type_id)     REFERENCES license_types(type_id)  ON DELETE RESTRICT
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS applications (
    application_id   INT AUTO_INCREMENT PRIMARY KEY,
    license_id       INT NOT NULL,
    reference_number VARCHAR(80) NOT NULL,
    submission_date  DATE NOT NULL,
    status           ENUM('Submitted','Under Review','Approved','Rejected') NOT NULL DEFAULT 'Submitted',
    follow_up_notes  TEXT NULL,
    FOREIGN KEY (license_id) REFERENCES licenses(license_id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS documents (
    document_id    INT AUTO_INCREMENT PRIMARY KEY,
    license_id     INT NOT NULL,
    document_name  VARCHAR(150) NOT NULL,
    file_reference VARCHAR(255) NOT NULL,
    uploaded_at    TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (license_id) REFERENCES licenses(license_id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS reminders (
    reminder_id   INT AUTO_INCREMENT PRIMARY KEY,
    license_id    INT NOT NULL,
    reminder_date DATE NOT NULL,
    message       VARCHAR(255) NOT NULL,
    is_read       TINYINT(1) NOT NULL DEFAULT 0,
    FOREIGN KEY (license_id) REFERENCES licenses(license_id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS issue_reports (
    issue_id    INT AUTO_INCREMENT PRIMARY KEY,
    business_id INT NOT NULL,
    license_id  INT NULL,
    description TEXT NOT NULL,
    status      ENUM('Open','In Progress','Resolved') NOT NULL DEFAULT 'Open',
    reported_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (business_id) REFERENCES businesses(business_id) ON DELETE CASCADE,
    FOREIGN KEY (license_id)  REFERENCES licenses(license_id)    ON DELETE SET NULL
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- Starter data
-- Administrator login:  admin@bizpermit.co.ke  /  Admin@123   (change it after first login!)
-- ---------------------------------------------------------------------
INSERT IGNORE INTO users (full_name, email, password_hash, role) VALUES
('System Administrator', 'admin@bizpermit.co.ke', '$2y$12$fcuVqYPvasl3V2ZVUwGxkuonLnEt/OMNY6VsMMD4Z30V4VjlLHEuC', 'admin');

INSERT IGNORE INTO authorities (authority_name, level, website) VALUES
('Nairobi City County Government', 'County',   'https://nairobi.go.ke'),
('Kenya Revenue Authority',        'National', 'https://www.kra.go.ke'),
('National Environment Management Authority (NEMA)', 'National', 'https://www.nema.go.ke'),
('Kenya Bureau of Standards (KEBS)', 'National', 'https://www.kebs.org');

INSERT IGNORE INTO license_types (authority_id, type_name, description, validity_months)
SELECT authority_id, 'Single Business Permit', 'Annual county permit to operate a business.', 12 FROM authorities WHERE authority_name = 'Nairobi City County Government';
INSERT IGNORE INTO license_types (authority_id, type_name, description, validity_months)
SELECT authority_id, 'Fire Safety Certificate', 'Confirms premises meet fire safety requirements.', 12 FROM authorities WHERE authority_name = 'Nairobi City County Government';
INSERT IGNORE INTO license_types (authority_id, type_name, description, validity_months)
SELECT authority_id, 'Health Certificate', 'Public health clearance for food and service businesses.', 12 FROM authorities WHERE authority_name = 'Nairobi City County Government';
INSERT IGNORE INTO license_types (authority_id, type_name, description, validity_months)
SELECT authority_id, 'Tax Compliance Certificate', 'Proof that tax obligations are up to date.', 12 FROM authorities WHERE authority_name = 'Kenya Revenue Authority';
INSERT IGNORE INTO license_types (authority_id, type_name, description, validity_months)
SELECT authority_id, 'Environmental Compliance License', 'Environmental licence for regulated activities.', 12 FROM authorities WHERE authority_name = 'National Environment Management Authority (NEMA)';
INSERT IGNORE INTO license_types (authority_id, type_name, description, validity_months)
SELECT authority_id, 'Standardization Mark Permit', 'Permit to use the KEBS quality mark on products.', 12 FROM authorities WHERE authority_name = 'Kenya Bureau of Standards (KEBS)';
