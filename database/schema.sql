
USE ctru_portal;

CREATE TABLE research_studies (
    id INT AUTO_INCREMENT PRIMARY KEY,
    study_code VARCHAR(50) NOT NULL UNIQUE,
    title VARCHAR(255) NOT NULL,
    status VARCHAR(30) NOT NULL,
    phase VARCHAR(30),
    sponsor VARCHAR(150),
    ethics_approval_number VARCHAR(100),
    ethics_approval_date DATE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE trial_sites (
    id INT AUTO_INCREMENT PRIMARY KEY,
    study_id INT NOT NULL,
    site_name VARCHAR(150) NOT NULL,
    site_code VARCHAR(50),
    enrolled_count INT DEFAULT 0,
    target_enrollment INT DEFAULT 0,
    FOREIGN KEY (study_id) REFERENCES research_studies(id)
);

CREATE TABLE research_subjects (
    id INT AUTO_INCREMENT PRIMARY KEY,
    study_id INT NOT NULL,
    site_id INT,
    subject_screening_code VARCHAR(80) NOT NULL,
    hospital_patient_id VARCHAR(100) NOT NULL,
    status VARCHAR(30) DEFAULT 'on-study',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_study_screening (study_id, subject_screening_code),
    FOREIGN KEY (study_id) REFERENCES research_studies(id),
    FOREIGN KEY (site_id) REFERENCES trial_sites(id)
);

CREATE TABLE adverse_events (
    id INT AUTO_INCREMENT PRIMARY KEY,
    study_id INT NOT NULL,
    subject_id INT NOT NULL,
    event_description TEXT NOT NULL,
    severity VARCHAR(30),
    outcome VARCHAR(50),
    occurred_at DATETIME NOT NULL,
    reported_at DATETIME NOT NULL,
    compliance_status VARCHAR(30) DEFAULT 'ON_TIME',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (study_id) REFERENCES research_studies(id),
    FOREIGN KEY (subject_id) REFERENCES research_subjects(id)
);

CREATE TABLE audit_logs (
    id BIGINT AUTO_INCREMENT PRIMARY KEY,
    occurred_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    calling_identity VARCHAR(150) NOT NULL,
    action VARCHAR(100) NOT NULL,
    payload_hash CHAR(64) NOT NULL
);

INSERT INTO research_studies
(study_code, title, status, phase, sponsor,
 ethics_approval_number, ethics_approval_date)
VALUES
('CTRU-001', 'Clinical Trial for New Drug',
 'active', 'Phase 3', 'ABC Pharma',
 'IEC-2026-001', '2026-01-15');

INSERT INTO trial_sites
(study_id, site_name, site_code, enrolled_count, target_enrollment)
VALUES
(1, 'Pune Research Hospital', 'SITE-001', 45, 100);

INSERT INTO research_subjects
(study_id, site_id, subject_screening_code,
 hospital_patient_id, status)
VALUES
(1, 1, 'SCR-001', 'PATIENT-PRIVATE-001', 'on-study');

INSERT INTO adverse_events
(study_id, subject_id, event_description,
 severity, outcome, occurred_at, reported_at)
VALUES
(1, 1, 'Reported headache after treatment',
 'moderate', 'recovering',
 '2026-12-01 10:00:00',
 '2026-12-02 12:30:00');
