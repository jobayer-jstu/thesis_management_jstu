-- Thesis Hub Database Schema + Seed Data
-- Run this in your MySQL database (e.g. via phpMyAdmin or CLI)

CREATE DATABASE IF NOT EXISTS thesis_hub CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE thesis_hub;

CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(255) NOT NULL,
    email VARCHAR(255) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    role ENUM('student','teacher','admin') NOT NULL DEFAULT 'student',
    department VARCHAR(255),
    student_id VARCHAR(100),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS theses (
    id INT AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(500) NOT NULL,
    abstract TEXT,
    student_id INT NOT NULL,
    supervisor_id INT,
    status ENUM('draft','submitted','under_review','approved','rejected') NOT NULL DEFAULT 'draft',
    department VARCHAR(255),
    year INT,
    soft_copy_url VARCHAR(1000),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (student_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (supervisor_id) REFERENCES users(id) ON DELETE SET NULL
);

CREATE TABLE IF NOT EXISTS deadlines (
    id INT AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(500) NOT NULL,
    description TEXT,
    due_date DATE NOT NULL,
    created_by INT NOT NULL,
    target_role VARCHAR(50),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS submissions (
    id INT AUTO_INCREMENT PRIMARY KEY,
    thesis_id INT NOT NULL,
    student_id INT NOT NULL,
    status ENUM('pending','reviewed','approved','rejected') NOT NULL DEFAULT 'pending',
    feedback_notes TEXT,
    grade VARCHAR(10),
    notes TEXT,
    submitted_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    reviewed_at TIMESTAMP NULL,
    FOREIGN KEY (thesis_id) REFERENCES theses(id) ON DELETE CASCADE,
    FOREIGN KEY (student_id) REFERENCES users(id) ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS source_code (
    id INT AUTO_INCREMENT PRIMARY KEY,
    thesis_id INT NOT NULL,
    uploaded_by INT NOT NULL,
    file_name VARCHAR(500) NOT NULL,
    file_url VARCHAR(1000) NOT NULL,
    description TEXT,
    language VARCHAR(100),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (thesis_id) REFERENCES theses(id) ON DELETE CASCADE,
    FOREIGN KEY (uploaded_by) REFERENCES users(id) ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS research_materials (
    id INT AUTO_INCREMENT PRIMARY KEY,
    type ENUM('video','note','dataset') NOT NULL,
    title VARCHAR(500) NOT NULL,
    description TEXT,
    url VARCHAR(1000),
    file_url VARCHAR(1000),
    uploaded_by INT NOT NULL,
    tags VARCHAR(500),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (uploaded_by) REFERENCES users(id) ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS publications (
    id INT AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(500) NOT NULL,
    authors VARCHAR(500) NOT NULL,
    journal VARCHAR(255),
    year INT,
    abstract TEXT,
    doi VARCHAR(255),
    url VARCHAR(1000),
    created_by INT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS activity (
    id INT AUTO_INCREMENT PRIMARY KEY,
    type VARCHAR(100) NOT NULL,
    description TEXT NOT NULL,
    user_id INT,
    user_name VARCHAR(255),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Seed Data
INSERT IGNORE INTO users (name, email, password_hash, role, department, student_id) VALUES
('Dr. Admin',    'admin@thesis.edu',   '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin',   'Administration',       NULL),
('Prof. Rahman',  'teacher@thesis.edu', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'teacher', 'Computer Science',      NULL),
('Prof. Sultana', 'sultana@thesis.edu', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'teacher', 'Electrical Engineering', NULL),
('Karim Ahmed',   'student@thesis.edu', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'student', 'Computer Science',      'CSE-2021-001'),
('Nadia Islam',   'nadia@thesis.edu',   '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'student', 'Computer Science',      'CSE-2021-002'),
('Rahim Uddin',   'rahim@thesis.edu',   '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'student', 'Electrical Engineering', 'EEE-2021-001');

-- Note: All passwords are "password" (hashed with bcrypt)

INSERT INTO theses (title, abstract, student_id, supervisor_id, status, department, year, soft_copy_url) VALUES
('Deep Learning for Bangla OCR',
 'A novel approach to optical character recognition for the Bangla script using convolutional neural networks.',
 4, 2, 'approved', 'Computer Science', 2024, 'https://example.com/thesis1.pdf'),
('IoT-Based Smart Home Automation',
 'Design and implementation of a low-cost smart home automation system using ESP32 microcontrollers.',
 5, 2, 'under_review', 'Computer Science', 2024, 'https://example.com/thesis2.pdf'),
('Renewable Energy Forecasting Using LSTM',
 'Predicting solar energy output using Long Short-Term Memory neural networks for grid management.',
 6, 3, 'submitted', 'Electrical Engineering', 2024, NULL);

INSERT INTO deadlines (title, description, due_date, created_by, target_role) VALUES
('Final Thesis Submission Deadline', 'All students must submit their final thesis paper by this date. No extensions will be granted.', '2025-06-30', 2, 'student'),
('Progress Report Submission',       'Submit mid-term progress reports for supervisor review.', '2025-05-31', 2, 'student'),
('Defense Presentation Registration','Register for the thesis defense presentation slot.', '2025-07-15', 1, 'student');

INSERT INTO submissions (thesis_id, student_id, status, feedback_notes, grade, notes) VALUES
(1, 4, 'approved', 'Excellent work. The methodology is sound and results are well-presented.', 'A+', 'Final version with all corrections applied.'),
(2, 5, 'pending',  NULL, NULL, 'First submission for review.');

INSERT INTO source_code (thesis_id, uploaded_by, file_name, file_url, description, language) VALUES
(1, 4, 'bangla_ocr_model.py',      'https://github.com/example/bangla-ocr',            'Main CNN model training script',              'Python'),
(1, 2, 'dataset_preprocessing.py', 'https://github.com/example/bangla-ocr/preprocessing','Dataset cleaning and augmentation scripts',  'Python'),
(2, 5, 'smart_home_esp32.ino',     'https://github.com/example/smart-home',             'ESP32 firmware for sensor control',           'C++');

INSERT INTO research_materials (type, title, description, url, file_url, uploaded_by, tags) VALUES
('video',   'Introduction to Deep Learning for NLP',           'Comprehensive video course covering transformers and attention mechanisms.', 'https://www.youtube.com/watch?v=example1', NULL, 2, 'deep learning,nlp,transformers'),
('note',    'Research Methodology Guide for CS Students',      'A structured guide covering literature review, hypothesis formation, and experiment design.', NULL, 'https://example.com/research-guide.pdf', 2, 'methodology,research'),
('dataset', 'Bangla Handwritten Character Dataset',            'Dataset containing 50,000 labeled handwritten Bangla characters for OCR training.', NULL, 'https://example.com/bangla-dataset.zip', 4, 'bangla,ocr,dataset'),
('video',   'LSTM and Time Series Forecasting Tutorial',       'Hands-on tutorial on using LSTM networks for energy forecasting.', 'https://www.youtube.com/watch?v=example2', NULL, 3, 'lstm,time-series,energy'),
('note',    'IoT Protocols Comparison: MQTT vs HTTP vs CoAP', 'Detailed notes comparing IoT communication protocols for embedded systems.', NULL, 'https://example.com/iot-protocols.pdf', 5, 'iot,mqtt,protocols');

INSERT INTO publications (title, authors, journal, year, abstract, doi, url, created_by) VALUES
('Bangla Script Recognition Using Deep Convolutional Networks',
 'Rahman M., Ahmed K.', 'IEEE Access', 2024,
 'This paper presents a novel deep learning architecture achieving 97.3% accuracy on Bangla OCR tasks.',
 '10.1109/ACCESS.2024.0001', 'https://ieeexplore.ieee.org/example', 1),
('Energy-Efficient IoT Architectures for Smart Buildings',
 'Sultana F., Islam N.', 'Energies (MDPI)', 2023,
 'A comparative study of low-power IoT protocols and their application in building automation systems.',
 '10.3390/energies16010001', 'https://www.mdpi.com/example', 1);

INSERT INTO activity (type, description, user_name) VALUES
('submission', 'Karim Ahmed submitted thesis for review',                                             'Karim Ahmed'),
('approval',   'Prof. Rahman approved thesis: Deep Learning for Bangla OCR',                         'Prof. Rahman'),
('deadline',   'New deadline set: Final Thesis Submission Deadline',                                  'Prof. Rahman'),
('upload',     'Research material uploaded: Bangla Handwritten Character Dataset',                    'Karim Ahmed'),
('publication','New publication added: Bangla Script Recognition Using Deep Convolutional Networks',  'Dr. Admin'),
('registered', 'New student registered: Rahim Uddin',                                                'Dr. Admin');
