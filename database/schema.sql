CREATE DATABASE IF NOT EXISTS university CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE university;

CREATE TABLE users (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(150) NOT NULL,
  email VARCHAR(150) UNIQUE,
  mobile VARCHAR(20),
  password_hash VARCHAR(255) NOT NULL,
  password_change_required BOOLEAN NOT NULL DEFAULT FALSE,
  role ENUM('admin','center','student') NOT NULL,
  status ENUM('active','blocked','pending') DEFAULT 'active',
  last_login DATETIME NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE centers (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id INT UNSIGNED,
  center_code VARCHAR(30) UNIQUE,
  name VARCHAR(150) NOT NULL,
  owner VARCHAR(150),
  address TEXT,
  district VARCHAR(100),
  state VARCHAR(100),
  logo VARCHAR(255),
  status ENUM('pending','active','blocked') DEFAULT 'pending',
  commission_percent DECIMAL(5,2) DEFAULT 0,
  wallet_balance DECIMAL(12,2) DEFAULT 0,
  deleted_at DATETIME NULL,
  FOREIGN KEY (user_id) REFERENCES users(id)
);

CREATE TABLE center_documents (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  center_id INT UNSIGNED NOT NULL UNIQUE,
  stored_name VARCHAR(40) NOT NULL UNIQUE,
  original_name VARCHAR(255) NOT NULL,
  mime_type VARCHAR(100) NOT NULL,
  file_size INT UNSIGNED NOT NULL,
  uploaded_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (center_id) REFERENCES centers(id) ON DELETE CASCADE
);

CREATE TABLE departments (id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY, name VARCHAR(150), code VARCHAR(30), status ENUM('active','inactive') DEFAULT 'active');
CREATE TABLE courses (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY, department_id INT UNSIGNED, name VARCHAR(150), code VARCHAR(30),
  duration VARCHAR(30), total_semesters TINYINT, total_fee DECIMAL(12,2), status ENUM('active','inactive') DEFAULT 'active',
  FOREIGN KEY (department_id) REFERENCES departments(id)
);
CREATE TABLE subjects (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY, course_id INT UNSIGNED, semester_no TINYINT, name VARCHAR(150),
  code VARCHAR(30), credit TINYINT, theory_marks INT, practical_marks INT, pass_marks INT,
  FOREIGN KEY (course_id) REFERENCES courses(id)
);
CREATE TABLE sessions_batches (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY, session_name VARCHAR(100), start_date DATE, end_date DATE, is_active BOOLEAN DEFAULT FALSE
);
CREATE TABLE students (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY, user_id INT UNSIGNED, reg_no VARCHAR(50) UNIQUE, center_id INT UNSIGNED,
  course_id INT UNSIGNED, session_id INT UNSIGNED, name VARCHAR(150), father VARCHAR(150), mother VARCHAR(150),
  dob DATE, gender VARCHAR(20), mobile VARCHAR(20), email VARCHAR(150), address TEXT, photo VARCHAR(255),
  signature VARCHAR(255), status ENUM('active','blocked','pending') DEFAULT 'pending', deleted_at DATETIME NULL,
  FOREIGN KEY (user_id) REFERENCES users(id), FOREIGN KEY (center_id) REFERENCES centers(id),
  FOREIGN KEY (course_id) REFERENCES courses(id), FOREIGN KEY (session_id) REFERENCES sessions_batches(id)
);
CREATE TABLE admissions (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY, student_id INT UNSIGNED, center_id INT UNSIGNED,
  admission_date DATE, fee_paid DECIMAL(12,2), approval_status ENUM('pending','approved','rejected') DEFAULT 'pending',
  approved_by INT UNSIGNED, FOREIGN KEY (student_id) REFERENCES students(id), FOREIGN KEY (center_id) REFERENCES centers(id)
);
CREATE TABLE fee_structures (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY, course_id INT UNSIGNED, fee_type VARCHAR(50),
  amount DECIMAL(12,2), due_days INT, fine_rule VARCHAR(255),
  FOREIGN KEY (course_id) REFERENCES courses(id)
);
CREATE TABLE fee_payments (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY, student_id INT UNSIGNED, center_id INT UNSIGNED,
  receipt_no VARCHAR(50) UNIQUE, amount DECIMAL(12,2), discount DECIMAL(12,2) DEFAULT 0,
  fine DECIMAL(12,2) DEFAULT 0, mode VARCHAR(30), txn_id VARCHAR(100), status ENUM('paid','cancelled','pending') DEFAULT 'paid',
  paid_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP, FOREIGN KEY (student_id) REFERENCES students(id), FOREIGN KEY (center_id) REFERENCES centers(id)
);
CREATE TABLE wallet_transactions (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY, center_id INT UNSIGNED, type ENUM('credit','debit'),
  amount DECIMAL(12,2), balance_before DECIMAL(12,2), balance_after DECIMAL(12,2),
  reference VARCHAR(150), status VARCHAR(30), created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);
CREATE TABLE wallet_requests (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY, center_id INT UNSIGNED, amount DECIMAL(12,2),
  proof_file VARCHAR(255), txn_id VARCHAR(100), status ENUM('pending','approved','rejected') DEFAULT 'pending',
  approved_by INT UNSIGNED
);
CREATE TABLE attendance (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY, student_id INT UNSIGNED, course_id INT UNSIGNED,
  subject_id INT UNSIGNED, date DATE, status ENUM('present','absent','late'), marked_by INT UNSIGNED,
  UNIQUE KEY attendance_day (student_id, subject_id, date)
);
CREATE TABLE exams (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY, name VARCHAR(150), session_id INT UNSIGNED, course_id INT UNSIGNED,
  semester_no TINYINT, start_date DATE, end_date DATE, form_deadline DATE, exam_fee DECIMAL(12,2)
);
CREATE TABLE exam_schedules (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY, exam_id INT UNSIGNED, subject_id INT UNSIGNED,
  exam_date DATE, start_time TIME, end_time TIME,
  UNIQUE KEY exam_subject_schedule (exam_id,subject_id)
);
CREATE TABLE exam_forms (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY, exam_id INT UNSIGNED, student_id INT UNSIGNED,
  center_id INT UNSIGNED, status ENUM('pending','approved','rejected') DEFAULT 'pending', fee_charged DECIMAL(12,2)
);
CREATE TABLE admit_cards (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY, exam_form_id INT UNSIGNED, roll_no VARCHAR(50),
  released BOOLEAN DEFAULT FALSE, generated_at DATETIME
);
CREATE TABLE results (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY, exam_id INT UNSIGNED, student_id INT UNSIGNED,
  subject_id INT UNSIGNED, theory DECIMAL(6,2), practical DECIMAL(6,2), total DECIMAL(6,2),
  grade VARCHAR(5), grade_point DECIMAL(4,2), status ENUM('draft','verified','published') DEFAULT 'draft'
);
CREATE TABLE result_summary (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY, exam_id INT UNSIGNED, student_id INT UNSIGNED,
  total DECIMAL(8,2), percentage DECIMAL(5,2), gpa DECIMAL(4,2), cgpa DECIMAL(4,2),
  result_status ENUM('pass','fail','pending') DEFAULT 'pending'
);
CREATE TABLE certificates (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY, student_id INT UNSIGNED, certificate_no VARCHAR(50) UNIQUE,
  type VARCHAR(50), issue_date DATE, qr_code VARCHAR(255), status ENUM('pending','issued','revoked') DEFAULT 'pending'
);
CREATE TABLE notices (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY, title VARCHAR(200), body TEXT, attachment VARCHAR(255),
  target ENUM('all','center','student') DEFAULT 'all', target_id INT UNSIGNED, publish_at DATETIME,
  created_by INT UNSIGNED
);
CREATE TABLE tickets (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY, user_id INT UNSIGNED, subject VARCHAR(200),
  status ENUM('open','in_progress','closed') DEFAULT 'open', created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);
CREATE TABLE ticket_replies (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY, ticket_id INT UNSIGNED, user_id INT UNSIGNED,
  message TEXT, created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);
CREATE TABLE notifications (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY, user_id INT UNSIGNED, title VARCHAR(200),
  message TEXT, is_read BOOLEAN DEFAULT FALSE, created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);
CREATE TABLE activity_logs (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY, user_id INT UNSIGNED, action VARCHAR(255),
  module VARCHAR(100), ip VARCHAR(45), device VARCHAR(255), created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);
CREATE TABLE settings (`key_name` VARCHAR(100) PRIMARY KEY, `value` TEXT);

CREATE TABLE login_attempts (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  identifier VARCHAR(150),
  ip VARCHAR(45),
  success BOOLEAN DEFAULT FALSE,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_login_attempt_identifier (identifier),
  INDEX idx_login_attempt_created (created_at)
);

CREATE TABLE password_reset_tokens (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id INT UNSIGNED NOT NULL,
  token_hash CHAR(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL UNIQUE,
  expires_at DATETIME NOT NULL,
  used_at DATETIME NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_password_reset_user_created (user_id,created_at),
  INDEX idx_password_reset_expires (expires_at),
  FOREIGN KEY (user_id) REFERENCES users(id)
);

CREATE TABLE remember_tokens (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id INT UNSIGNED NOT NULL,
  selector CHAR(24) CHARACTER SET ascii COLLATE ascii_bin NOT NULL UNIQUE,
  validator_hash CHAR(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  password_fingerprint CHAR(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  expires_at DATETIME NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_remember_token_user (user_id),
  INDEX idx_remember_token_expires (expires_at),
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

CREATE INDEX idx_students_reg_no ON students(reg_no);
CREATE INDEX idx_students_center ON students(center_id);
CREATE INDEX idx_students_mobile ON students(mobile);
