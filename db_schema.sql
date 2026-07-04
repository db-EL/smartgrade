-- ============================================================
-- SmartGrade — Complete Database Schema v3.0
-- Engine: MySQL 8.0+ / MariaDB 10.3+
-- Charset: utf8mb4
-- Matric format: DE.2021/6167
-- Department: Computer Engineering (and many more)
-- ============================================================

SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS audit_log;
DROP TABLE IF EXISTS gpa_records;
DROP TABLE IF EXISTS results;
DROP TABLE IF EXISTS students;
DROP TABLE IF EXISTS courses;
DROP TABLE IF EXISTS departments;
DROP TABLE IF EXISTS academic_sessions;
DROP TABLE IF EXISTS grade_config;
DROP TABLE IF EXISTS users;
DROP VIEW IF EXISTS v_student_results;
DROP VIEW IF EXISTS v_course_stats;
SET FOREIGN_KEY_CHECKS = 1;

-- ============================================================
-- TABLE: users
-- ============================================================
CREATE TABLE users (
  id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  fullname    VARCHAR(150) NOT NULL,
  email       VARCHAR(150) NOT NULL UNIQUE,
  password    VARCHAR(255) NOT NULL,
  role        ENUM('admin','lecturer','student') NOT NULL DEFAULT 'student',
  is_active   TINYINT(1)  NOT NULL DEFAULT 1,
  last_login  DATETIME,
  created_at  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  INDEX idx_role  (role),
  INDEX idx_email (email)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- TABLE: academic_sessions
-- ============================================================
CREATE TABLE academic_sessions (
  id           INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  session_name VARCHAR(20)  NOT NULL UNIQUE,
  is_current   TINYINT(1)  NOT NULL DEFAULT 0,
  start_date   DATE,
  end_date     DATE,
  created_at   DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- TABLE: departments (FIX #6 — Computer Engineering + many faculties)
-- ============================================================
CREATE TABLE departments (
  id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name        VARCHAR(150) NOT NULL,
  code        VARCHAR(10)  NOT NULL UNIQUE,
  faculty     VARCHAR(150) NOT NULL,
  hod_name    VARCHAR(150),
  created_at  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- TABLE: grade_config
-- ============================================================
CREATE TABLE grade_config (
  id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  grade       VARCHAR(2)    NOT NULL UNIQUE,
  min_score   DECIMAL(5,2) NOT NULL,
  max_score   DECIMAL(5,2) NOT NULL,
  grade_point DECIMAL(3,1) NOT NULL,
  remark      VARCHAR(60)  NOT NULL,
  updated_at  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- TABLE: students (FIX #3 — matric format DE.2021/6167)
-- ============================================================
CREATE TABLE students (
  id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id         INT UNSIGNED NOT NULL UNIQUE,
  matric_number   VARCHAR(30)  NOT NULL UNIQUE COMMENT 'Format: DE.YYYY/NNNN e.g. DE.2021/6167',
  department_id   INT UNSIGNED NOT NULL,
  level           SMALLINT UNSIGNED NOT NULL DEFAULT 100,
  entry_session   VARCHAR(20)  NOT NULL,
  gender          ENUM('male','female','other'),
  date_of_birth   DATE,
  phone           VARCHAR(20),
  address         TEXT,
  created_at      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  INDEX idx_matric (matric_number),
  INDEX idx_dept   (department_id),
  INDEX idx_level  (level),
  FOREIGN KEY (user_id)       REFERENCES users(id)       ON DELETE CASCADE,
  FOREIGN KEY (department_id) REFERENCES departments(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- TABLE: courses
-- ============================================================
CREATE TABLE courses (
  id            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  course_code   VARCHAR(15)  NOT NULL,
  course_name   VARCHAR(200) NOT NULL,
  credit_units  TINYINT UNSIGNED NOT NULL DEFAULT 3,
  department_id INT UNSIGNED NOT NULL,
  lecturer_id   INT UNSIGNED,
  level         SMALLINT UNSIGNED NOT NULL DEFAULT 100,
  semester      ENUM('first','second') NOT NULL DEFAULT 'first',
  session_id    INT UNSIGNED NOT NULL,
  is_active     TINYINT(1)  NOT NULL DEFAULT 1,
  created_at    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_course_session (course_code, session_id),
  INDEX idx_dept     (department_id),
  INDEX idx_lecturer (lecturer_id),
  FOREIGN KEY (department_id) REFERENCES departments(id)        ON DELETE RESTRICT,
  FOREIGN KEY (lecturer_id)   REFERENCES users(id)              ON DELETE SET NULL,
  FOREIGN KEY (session_id)    REFERENCES academic_sessions(id)  ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- TABLE: results
-- ============================================================
CREATE TABLE results (
  id           INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  student_id   INT UNSIGNED NOT NULL,
  course_id    INT UNSIGNED NOT NULL,
  ca_score     DECIMAL(5,2) NOT NULL DEFAULT 0.00,
  exam_score   DECIMAL(5,2) NOT NULL DEFAULT 0.00,
  total_score  DECIMAL(5,2) GENERATED ALWAYS AS (ca_score + exam_score) STORED,
  grade        VARCHAR(2),
  grade_point  DECIMAL(3,1),
  semester     ENUM('first','second') NOT NULL,
  session_id   INT UNSIGNED NOT NULL,
  entered_by   INT UNSIGNED,
  is_published TINYINT(1)  NOT NULL DEFAULT 0,
  created_at   DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at   DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE KEY uq_result (student_id, course_id, session_id),
  INDEX idx_student (student_id),
  INDEX idx_course  (course_id),
  INDEX idx_session (session_id),
  FOREIGN KEY (student_id)  REFERENCES students(id)          ON DELETE CASCADE,
  FOREIGN KEY (course_id)   REFERENCES courses(id)           ON DELETE RESTRICT,
  FOREIGN KEY (session_id)  REFERENCES academic_sessions(id) ON DELETE RESTRICT,
  FOREIGN KEY (entered_by)  REFERENCES users(id)             ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- TABLE: gpa_records
-- ============================================================
CREATE TABLE gpa_records (
  id             INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  student_id     INT UNSIGNED NOT NULL,
  session_id     INT UNSIGNED NOT NULL,
  semester       ENUM('first','second') NOT NULL,
  gpa            DECIMAL(4,2) NOT NULL DEFAULT 0.00,
  total_units    INT UNSIGNED NOT NULL DEFAULT 0,
  total_points   DECIMAL(8,2) NOT NULL DEFAULT 0.00,
  cgpa           DECIMAL(4,2) NOT NULL DEFAULT 0.00,
  classification VARCHAR(60),
  computed_at    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE KEY uq_gpa (student_id, session_id, semester),
  FOREIGN KEY (student_id) REFERENCES students(id)          ON DELETE CASCADE,
  FOREIGN KEY (session_id) REFERENCES academic_sessions(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- TABLE: audit_log
-- ============================================================
CREATE TABLE audit_log (
  id         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id    INT UNSIGNED,
  action     VARCHAR(100) NOT NULL,
  table_name VARCHAR(60),
  record_id  INT UNSIGNED,
  ip_address VARCHAR(45),
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_user    (user_id),
  INDEX idx_created (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- SEED: Academic Sessions
-- ============================================================
INSERT INTO academic_sessions (session_name, is_current, start_date, end_date) VALUES
('2022/2023', 0, '2022-09-01', '2023-07-31'),
('2023/2024', 0, '2023-09-01', '2024-07-31'),
('2024/2025', 1, '2024-09-01', '2025-07-31');

-- ============================================================
-- SEED: Departments (FIX #6 — Computer Engineering + 6 Faculties)
-- ============================================================
INSERT INTO departments (name, code, faculty) VALUES
-- Faculty of Engineering & Technology
('Computer Engineering',              'CPE', 'Faculty of Engineering & Technology'),
('Electrical & Electronics Engineering','EEE', 'Faculty of Engineering & Technology'),
('Mechanical Engineering',            'MEE', 'Faculty of Engineering & Technology'),
('Civil Engineering',                 'CVE', 'Faculty of Engineering & Technology'),
('Chemical Engineering',              'CHE', 'Faculty of Engineering & Technology'),
('Materials & Metallurgical Engineering','MME','Faculty of Engineering & Technology'),
('Agricultural Engineering',          'AGE', 'Faculty of Engineering & Technology'),
('Petroleum Engineering',             'PTE', 'Faculty of Engineering & Technology'),

-- Faculty of Computing & Information Technology
('Computer Science',                  'CSC', 'Faculty of Computing & Information Technology'),
('Information Technology',            'ITE', 'Faculty of Computing & Information Technology'),
('Cybersecurity',                     'CYB', 'Faculty of Computing & Information Technology'),
('Software Engineering',              'SWE', 'Faculty of Computing & Information Technology'),
('Data Science & Artificial Intelligence','DSA','Faculty of Computing & Information Technology'),

-- Faculty of Natural & Applied Sciences
('Physics',                           'PHY', 'Faculty of Natural & Applied Sciences'),
('Chemistry',                         'CHM', 'Faculty of Natural & Applied Sciences'),
('Mathematics',                       'MTH', 'Faculty of Natural & Applied Sciences'),
('Statistics',                        'STA', 'Faculty of Natural & Applied Sciences'),
('Microbiology',                      'MCB', 'Faculty of Natural & Applied Sciences'),
('Biochemistry',                      'BCH', 'Faculty of Natural & Applied Sciences'),
('Environmental Science',             'EVS', 'Faculty of Natural & Applied Sciences'),

-- Faculty of Management Sciences
('Business Administration',           'BUA', 'Faculty of Management Sciences'),
('Accounting',                        'ACC', 'Faculty of Management Sciences'),
('Finance',                           'FIN', 'Faculty of Management Sciences'),
('Marketing',                         'MKT', 'Faculty of Management Sciences'),
('Economics',                         'ECO', 'Faculty of Management Sciences'),
('Public Administration',             'PUA', 'Faculty of Management Sciences'),

-- Faculty of Social Sciences & Humanities
('Mass Communication',                'MAC', 'Faculty of Social Sciences & Humanities'),
('Sociology',                         'SOC', 'Faculty of Social Sciences & Humanities'),
('Political Science',                 'POL', 'Faculty of Social Sciences & Humanities'),
('Psychology',                        'PSY', 'Faculty of Social Sciences & Humanities'),
('Philosophy',                        'PHI', 'Faculty of Social Sciences & Humanities'),
('History & International Studies',   'HIS', 'Faculty of Social Sciences & Humanities'),
('English & Literary Studies',        'ELS', 'Faculty of Social Sciences & Humanities'),

-- Faculty of Medical & Health Sciences
('Nursing Science',                   'NRS', 'Faculty of Medical & Health Sciences'),
('Medical Laboratory Science',        'MLS', 'Faculty of Medical & Health Sciences'),
('Public Health',                     'PBH', 'Faculty of Medical & Health Sciences'),
('Physiotherapy',                     'PHT', 'Faculty of Medical & Health Sciences'),
('Pharmacy',                          'PHA', 'Faculty of Medical & Health Sciences');

-- ============================================================
-- SEED: Grade Config (NUC Standard)
-- ============================================================
INSERT INTO grade_config (grade, min_score, max_score, grade_point, remark) VALUES
('A', 70.00, 100.00, 5.0, 'Excellent'),
('B', 60.00,  69.99, 4.0, 'Very Good'),
('C', 50.00,  59.99, 3.0, 'Good'),
('D', 45.00,  49.99, 2.0, 'Pass'),
('E', 40.00,  44.99, 1.0, 'Conditional Pass'),
('F',  0.00,  39.99, 0.0, 'Fail');

-- ============================================================
-- SEED: Users (password = smartgrade2025, real bcrypt hash)
-- ============================================================
INSERT INTO users (fullname, email, password, role) VALUES
('System Administrator',     'admin@smartgrade.ng',    '$2y$12$OTkzh3BcqvTXHrWMh3wYSu0m38F.HYl.h7ijEqzaMTCewr39YuuSi', 'admin'),
('Dr. Emmanuel Okafor',      'e.okafor@smartgrade.ng', '$2y$12$OTkzh3BcqvTXHrWMh3wYSu0m38F.HYl.h7ijEqzaMTCewr39YuuSi', 'lecturer'),
('Dr. Ngozi Adeyemi',        'n.adeyemi@smartgrade.ng','$2y$12$OTkzh3BcqvTXHrWMh3wYSu0m38F.HYl.h7ijEqzaMTCewr39YuuSi', 'lecturer'),
('Prof. Ibrahim Musa',       'i.musa@smartgrade.ng',   '$2y$12$OTkzh3BcqvTXHrWMh3wYSu0m38F.HYl.h7ijEqzaMTCewr39YuuSi', 'lecturer'),
('Chukwuemeka Daniel Obi',   'c.obi@smartgrade.ng',    '$2y$12$OTkzh3BcqvTXHrWMh3wYSu0m38F.HYl.h7ijEqzaMTCewr39YuuSi', 'student'),
('Fatima Bello Abubakar',    'f.bello@smartgrade.ng',  '$2y$12$OTkzh3BcqvTXHrWMh3wYSu0m38F.HYl.h7ijEqzaMTCewr39YuuSi', 'student'),
('Taiwo Adewale Abiodun',    't.abiodun@smartgrade.ng','$2y$12$OTkzh3BcqvTXHrWMh3wYSu0m38F.HYl.h7ijEqzaMTCewr39YuuSi', 'student'),
('Amaka Chidinma Osei',      'a.osei@smartgrade.ng',   '$2y$12$OTkzh3BcqvTXHrWMh3wYSu0m38F.HYl.h7ijEqzaMTCewr39YuuSi', 'student'),
('Oluwaseun Michael Adeyemi','s.adeyemi@smartgrade.ng','$2y$12$OTkzh3BcqvTXHrWMh3wYSu0m38F.HYl.h7ijEqzaMTCewr39YuuSi', 'student'),
('Nnamdi Victor Eze',        'n.eze@smartgrade.ng',    '$2y$12$OTkzh3BcqvTXHrWMh3wYSu0m38F.HYl.h7ijEqzaMTCewr39YuuSi', 'student');

-- ============================================================
-- SEED: Students (FIX #3 — matric format DE.2021/NNNN)
-- dept_id 1 = Computer Engineering
-- ============================================================
INSERT INTO students (user_id, matric_number, department_id, level, entry_session, gender) VALUES
(5,  'DE.2021/6167', 1, 300, '2021/2022', 'male'),
(6,  'DE.2021/6168', 1, 300, '2021/2022', 'female'),
(7,  'DE.2021/6169', 1, 300, '2021/2022', 'male'),
(8,  'DE.2021/6170', 1, 300, '2021/2022', 'female'),
(9,  'DE.2021/6171', 1, 300, '2021/2022', 'male'),
(10, 'DE.2021/6172', 1, 300, '2021/2022', 'male');

-- ============================================================
-- SEED: Courses (Computer Engineering — 300L 2024/2025)
-- ============================================================
INSERT INTO courses (course_code, course_name, credit_units, department_id, lecturer_id, level, semester, session_id) VALUES
('CPE 301', 'Digital Electronics',                   3, 1, 2, 300, 'first', 3),
('CPE 303', 'Microprocessors & Microcontrollers',    3, 1, 2, 300, 'first', 3),
('CPE 305', 'Computer Networks & Communication',     3, 1, 3, 300, 'first', 3),
('CPE 307', 'Embedded Systems Design',               3, 1, 3, 300, 'first', 3),
('CPE 309', 'Data Structures & Algorithms',          3, 1, 4, 300, 'first', 3),
('MTH 301', 'Numerical Methods for Engineers',       2, 1, 4, 300, 'first', 3),
('EEE 303', 'Signals & Systems',                     2, 1, 2, 300, 'first', 3),
('GST 301', 'Entrepreneurship & Innovation',         1, 1, NULL, 300, 'first', 3),
('CPE 302', 'Software Engineering Principles',       3, 1, 2, 300, 'second', 3),
('CPE 304', 'Operating Systems',                     3, 1, 3, 300, 'second', 3),
('CPE 306', 'Computer Architecture',                 3, 1, 4, 300, 'second', 3),
('CPE 308', 'VLSI Design',                           2, 1, 2, 300, 'second', 3),
('MTH 302', 'Engineering Mathematics IV',            2, 1, NULL, 300, 'second', 3),
('GST 302', 'Technical Report Writing',              1, 1, NULL, 300, 'second', 3);

-- ============================================================
-- SEED: Results (300L First Semester 2024/2025)
-- ============================================================
INSERT INTO results (student_id, course_id, ca_score, exam_score, grade, grade_point, semester, session_id, entered_by, is_published) VALUES
-- Student 1: Chukwuemeka Daniel Obi (DE.2021/6167)
(1,1, 36,54,'A',5.0,'first',3,2,1),(1,2,34,48,'A',5.0,'first',3,2,1),
(1,3,30,38,'B',4.0,'first',3,3,1),(1,4,32,44,'A',5.0,'first',3,3,1),
(1,5,28,40,'B',4.0,'first',3,4,1),(1,6,18,30,'B',4.0,'first',3,4,1),
(1,7,30,42,'A',5.0,'first',3,2,1),(1,8,8,16,'B',4.0,'first',3,2,1),
-- Student 2: Fatima Bello Abubakar
(2,1,38,55,'A',5.0,'first',3,2,1),(2,2,36,52,'A',5.0,'first',3,2,1),
(2,3,32,40,'B',4.0,'first',3,3,1),(2,4,28,38,'B',4.0,'first',3,3,1),
(2,5,30,42,'A',5.0,'first',3,4,1),(2,6,16,28,'B',4.0,'first',3,4,1),
(2,7,34,46,'A',5.0,'first',3,2,1),(2,8,9,16,'B',4.0,'first',3,2,1),
-- Student 3: Taiwo Adewale Abiodun
(3,1,30,40,'B',4.0,'first',3,2,1),(3,2,28,36,'B',4.0,'first',3,2,1),
(3,3,25,32,'C',3.0,'first',3,3,1),(3,4,26,34,'C',3.0,'first',3,3,1),
(3,5,22,30,'C',3.0,'first',3,4,1),(3,6,14,24,'C',3.0,'first',3,4,1),
(3,7,26,36,'B',4.0,'first',3,2,1),(3,8,6,12,'C',3.0,'first',3,2,1),
-- Student 4: Amaka Chidinma Osei
(4,1,34,50,'A',5.0,'first',3,2,1),(4,2,32,46,'A',5.0,'first',3,2,1),
(4,3,28,36,'B',4.0,'first',3,3,1),(4,4,30,40,'B',4.0,'first',3,3,1),
(4,5,24,34,'C',3.0,'first',3,4,1),(4,6,15,26,'B',4.0,'first',3,4,1),
(4,7,28,40,'B',4.0,'first',3,2,1),(4,8,7,14,'B',4.0,'first',3,2,1),
-- Student 5: Oluwaseun Michael Adeyemi
(5,1,20,28,'C',3.0,'first',3,2,1),(5,2,18,26,'C',3.0,'first',3,2,1),
(5,3,15,20,'D',2.0,'first',3,3,1),(5,4,16,22,'D',2.0,'first',3,3,1),
(5,5,12,18,'F',0.0,'first',3,4,1),(5,6,10,18,'D',2.0,'first',3,4,1),
(5,7,18,26,'C',3.0,'first',3,2,1),(5,8,4,8,'F',0.0,'first',3,2,1),
-- Student 6: Nnamdi Victor Eze
(6,1,32,46,'A',5.0,'first',3,2,1),(6,2,30,42,'A',5.0,'first',3,2,1),
(6,3,26,36,'B',4.0,'first',3,3,1),(6,4,28,38,'B',4.0,'first',3,3,1),
(6,5,24,34,'C',3.0,'first',3,4,1),(6,6,16,26,'B',4.0,'first',3,4,1),
(6,7,28,38,'B',4.0,'first',3,2,1),(6,8,7,14,'B',4.0,'first',3,2,1);

-- ============================================================
-- SEED: GPA Records
-- ============================================================
INSERT INTO gpa_records (student_id, session_id, semester, gpa, total_units, total_points, cgpa, classification) VALUES
(1, 3, 'first', 4.63, 20, 92.5,  4.63, 'First Class'),
(2, 3, 'first', 4.50, 20, 90.0,  4.50, 'First Class'),
(3, 3, 'first', 3.35, 20, 67.0,  3.35, 'Second Class Lower'),
(4, 3, 'first', 4.25, 20, 85.0,  4.25, 'Second Class Upper'),
(5, 3, 'first', 2.10, 20, 42.0,  2.10, 'Second Class Lower'),
(6, 3, 'first', 4.00, 20, 80.0,  4.00, 'Second Class Upper');

-- ============================================================
-- VIEWS
-- ============================================================
CREATE OR REPLACE VIEW v_student_results AS
SELECT
  r.id AS result_id,
  s.matric_number,
  u.fullname AS student_name,
  d.name     AS department,
  d.faculty,
  s.level,
  c.course_code,
  c.course_name,
  c.credit_units,
  r.ca_score,
  r.exam_score,
  r.total_score,
  r.grade,
  r.grade_point,
  (c.credit_units * r.grade_point) AS quality_points,
  r.semester,
  a.session_name,
  r.is_published
FROM results r
JOIN students s         ON r.student_id   = s.id
JOIN users u            ON s.user_id      = u.id
JOIN courses c          ON r.course_id    = c.id
JOIN departments d      ON s.department_id = d.id
JOIN academic_sessions a ON r.session_id  = a.id;

CREATE OR REPLACE VIEW v_course_stats AS
SELECT
  c.id AS course_id,
  c.course_code,
  c.course_name,
  c.credit_units,
  c.level,
  c.semester,
  a.session_name,
  COUNT(r.id) AS total_students,
  ROUND(AVG(r.total_score),2) AS avg_score,
  MAX(r.total_score) AS highest_score,
  MIN(r.total_score) AS lowest_score,
  SUM(CASE WHEN r.grade='A' THEN 1 ELSE 0 END) AS count_a,
  SUM(CASE WHEN r.grade='B' THEN 1 ELSE 0 END) AS count_b,
  SUM(CASE WHEN r.grade='C' THEN 1 ELSE 0 END) AS count_c,
  SUM(CASE WHEN r.grade='D' THEN 1 ELSE 0 END) AS count_d,
  SUM(CASE WHEN r.grade='E' THEN 1 ELSE 0 END) AS count_e,
  SUM(CASE WHEN r.grade='F' THEN 1 ELSE 0 END) AS count_f,
  ROUND(
    SUM(CASE WHEN r.grade != 'F' THEN 1 ELSE 0 END) * 100.0 / NULLIF(COUNT(r.id),0),
  1) AS pass_rate
FROM courses c
JOIN results r          ON c.id          = r.course_id
JOIN academic_sessions a ON r.session_id = a.id
GROUP BY c.id, a.id, r.semester;

-- ============================================================
-- Login credentials (ALL use password: smartgrade2025)
-- Admin:    admin@smartgrade.ng
-- Lecturer: e.okafor@smartgrade.ng  /  n.adeyemi@smartgrade.ng
-- Student:  c.obi@smartgrade.ng  (matric: DE.2021/6167)
--           f.bello@smartgrade.ng (matric: DE.2021/6168)
-- ============================================================
