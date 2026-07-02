-- AssignmentHub – School Assignment Portal
-- Run: mysql -u root -p < setup.sql

CREATE DATABASE IF NOT EXISTS school_hub CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE school_hub;

SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS comments;
DROP TABLE IF EXISTS reports;
DROP TABLE IF EXISTS assignments;
DROP TABLE IF EXISTS settings;
DROP TABLE IF EXISTS homework;
DROP TABLE IF EXISTS login_attempts;
DROP TABLE IF EXISTS users;
SET FOREIGN_KEY_CHECKS = 1;

CREATE TABLE users (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    username    VARCHAR(50)  UNIQUE NOT NULL,
    email       VARCHAR(100) UNIQUE NOT NULL,
    password    VARCHAR(255) NOT NULL,
    full_name   VARCHAR(100) NOT NULL,
    student_id  VARCHAR(20)  UNIQUE,
    class       VARCHAR(50),
    subject     VARCHAR(100),
    role        ENUM('student','teacher','admin') DEFAULT 'student',
    created_at  TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at  TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

CREATE TABLE assignments (
    id               INT AUTO_INCREMENT PRIMARY KEY,
    homework_id      INT,
    title            VARCHAR(255) NOT NULL,
    subject          VARCHAR(100) NOT NULL,
    description      TEXT,
    file_path        VARCHAR(500),
    file_name        VARCHAR(255),
    file_size        INT DEFAULT 0,
    file_ext         VARCHAR(10),
    student_id       INT NOT NULL,
    teacher_id       INT,
    status           ENUM('submitted','graded','late','draft') DEFAULT 'submitted',
    grade            VARCHAR(10),
    teacher_comment  TEXT,
    submitted_at     TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at       TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (student_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (teacher_id) REFERENCES users(id) ON DELETE SET NULL
);

CREATE TABLE reports (
    id           INT AUTO_INCREMENT PRIMARY KEY,
    student_id   INT,
    name         VARCHAR(100) NOT NULL,
    email        VARCHAR(100) NOT NULL,
    subject      VARCHAR(255) NOT NULL,
    description  TEXT NOT NULL,
    file_path    VARCHAR(500),
    file_name    VARCHAR(255),
    status       ENUM('open','in_progress','resolved') DEFAULT 'open',
    admin_reply  TEXT,
    created_at   TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at   TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (student_id) REFERENCES users(id) ON DELETE SET NULL
);

CREATE TABLE login_attempts (
    id           INT AUTO_INCREMENT PRIMARY KEY,
    ip           VARCHAR(45) NOT NULL,
    attempted_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_ip_time (ip, attempted_at)
);

CREATE TABLE homework (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    teacher_id  INT NOT NULL,
    title       VARCHAR(255) NOT NULL,
    subject     VARCHAR(100) NOT NULL,
    description TEXT,
    file_path   VARCHAR(500),
    file_name   VARCHAR(255),
    file_size   INT DEFAULT 0,
    file_ext    VARCHAR(10),
    due_date    DATE,
    created_at  TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (teacher_id) REFERENCES users(id) ON DELETE CASCADE
);

CREATE TABLE comments (
    id             INT AUTO_INCREMENT PRIMARY KEY,
    assignment_id  INT NOT NULL,
    user_id        INT NOT NULL,
    content        TEXT NOT NULL,
    created_at     TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (assignment_id) REFERENCES assignments(id) ON DELETE CASCADE,
    FOREIGN KEY (user_id)       REFERENCES users(id)       ON DELETE CASCADE
);

INSERT INTO users (username, email, password, full_name, subject, role) VALUES
('admin', 'admin@school.edu.vn', '$2y$12$dHqgP/13zaEVV6hKSvORt.xAFla5sYUt.qQ5tX1wa7NyE8saVUxzq', 'Administrator', NULL, 'admin');

INSERT INTO users (username, email, password, full_name, subject, role) VALUES
('gv_toan',      'gv.toan@school.edu.vn',      '$2y$12$oJwfV8yHmTXik1n67wv2sub0vLOySvWygn2LqHzL4SzWVNb0lierK', 'Nguyễn Văn Toán',  'Toán học',   'teacher'),
('gv_vatly',     'gv.vatly@school.edu.vn',     '$2y$12$oJwfV8yHmTXik1n67wv2sub0vLOySvWygn2LqHzL4SzWVNb0lierK', 'Trần Văn Lý',      'Vật lý',     'teacher'),
('gv_hoahoc',    'gv.hoahoc@school.edu.vn',    '$2y$12$oJwfV8yHmTXik1n67wv2sub0vLOySvWygn2LqHzL4SzWVNb0lierK', 'Lê Thị Hoa',       'Hóa học',    'teacher'),
('gv_sinhhoc',   'gv.sinhhoc@school.edu.vn',   '$2y$12$oJwfV8yHmTXik1n67wv2sub0vLOySvWygn2LqHzL4SzWVNb0lierK', 'Phạm Thị Sinh',    'Sinh học',   'teacher'),
('gv_nguvan',    'gv.nguvan@school.edu.vn',     '$2y$12$oJwfV8yHmTXik1n67wv2sub0vLOySvWygn2LqHzL4SzWVNb0lierK', 'Nguyễn Thị Mai',   'Ngữ văn',    'teacher'),
('gv_tienganh',  'gv.tienganh@school.edu.vn',  '$2y$12$oJwfV8yHmTXik1n67wv2sub0vLOySvWygn2LqHzL4SzWVNb0lierK', 'Trần Thị Lan',     'Tiếng Anh',  'teacher'),
('gv_lichsu',    'gv.lichsu@school.edu.vn',     '$2y$12$oJwfV8yHmTXik1n67wv2sub0vLOySvWygn2LqHzL4SzWVNb0lierK', 'Lê Văn Hùng',      'Lịch sử',    'teacher'),
('gv_dialy',     'gv.dialy@school.edu.vn',      '$2y$12$oJwfV8yHmTXik1n67wv2sub0vLOySvWygn2LqHzL4SzWVNb0lierK', 'Phạm Văn Đức',     'Địa lý',     'teacher'),
('gv_tinhoc',    'gv.tinhoc@school.edu.vn',     '$2y$12$oJwfV8yHmTXik1n67wv2sub0vLOySvWygn2LqHzL4SzWVNb0lierK', 'Nguyễn Văn Nam',   'Tin học',    'teacher'),
('gv_gdcd',      'gv.gdcd@school.edu.vn',       '$2y$12$oJwfV8yHmTXik1n67wv2sub0vLOySvWygn2LqHzL4SzWVNb0lierK', 'Trần Thị Hà',      'GDCD',       'teacher'),
('gv_theduc',    'gv.theduc@school.edu.vn',     '$2y$12$oJwfV8yHmTXik1n67wv2sub0vLOySvWygn2LqHzL4SzWVNb0lierK', 'Lê Văn Mạnh',      'Thể dục',    'teacher'),
('gv_kinhte',    'gv.kinhte@school.edu.vn',     '$2y$12$oJwfV8yHmTXik1n67wv2sub0vLOySvWygn2LqHzL4SzWVNb0lierK', 'Phạm Thị Thu',     'Kinh tế',    'teacher');

INSERT INTO users (username, email, password, full_name, student_id, class, role) VALUES
('longnguyen', 'long0410@school.edu.vn', '$2y$12$LAe1wyiVBolmL1gheWOyJ.V/XZdk2G8XBSfUbhBgyp9v0AwJQOV6e', 'Nguyễn Thế Hoàng Long', 'HS001', '12A1', 'student'),
('minhpham',   'minhJen@school.edu.vn',  '$2y$12$1KkjYUg3z3QRLj0bjdUGpeQfN/O9LgD/dErYz50mKAS3KMtbxqCcO', 'Phạm Hoàng Minh',        'HS002', '12A1', 'student'),
('thuyle',     'thuy1107@school.edu.vn', '$2y$12$2CQ6DDUNNHy7dMFC6HwT4e62a/S3xxzibdFtVmh2QV/2cOYuFxLk.', 'Lê Thị Thùy',            'HS003', '12A2', 'student'),
('anhduong',   'duong1708@school.edu.vn','$2y$12$cglDMfAmvp0Rte5zwNDD6uyGJiUh/PsBjA6w6e5qYsd6FBY72JsC2', 'Nguyễn Ánh Dương',       'HS004', '12A2', 'student');

CREATE TABLE settings (
    `key`   VARCHAR(100) PRIMARY KEY,
    `value` TEXT
);
INSERT INTO settings (`key`, `value`) VALUES
('site_name',    'AssignmentHub'),
('site_tagline', 'Nền tảng quản lý bài tập học đường'),
('footer_text',  '© 2026 AssignmentHub. Bảo lưu mọi quyền.');
