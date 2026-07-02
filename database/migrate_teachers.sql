-- Migration: add teacher-per-subject feature
-- Run once against the existing school_hub database

USE school_hub;

-- 1. Add subject column to users (stores which subject a teacher teaches)
ALTER TABLE users ADD COLUMN subject VARCHAR(100) NULL AFTER class;

-- 2. Add teacher_id column to assignments (which teacher the student submitted to)
ALTER TABLE assignments ADD COLUMN teacher_id INT NULL AFTER student_id;
ALTER TABLE assignments ADD CONSTRAINT fk_assignmen t_teacher
    FOREIGN KEY (teacher_id) REFERENCES users(id) ON DELETE SET NULL;

-- 3. Remove old generic teacher account (optional – comment out if you want to keep it)
DELETE FROM users WHERE username = 'giaovien';

-- 4. Insert one teacher per subject (password: Teacher@123)
INSERT INTO users (username, email, password, full_name, subject, role) VALUES
('gv_toan',     'gv.toan@school.edu.vn',     '$2y$12$oJwfV8yHmTXik1n67wv2sub0vLOySvWygn2LqHzL4SzWVNb0lierK', 'Nguyễn Văn Toán', 'Toán học',  'teacher'),
('gv_vatly',    'gv.vatly@school.edu.vn',    '$2y$12$oJwfV8yHmTXik1n67wv2sub0vLOySvWygn2LqHzL4SzWVNb0lierK', 'Trần Văn Lý',     'Vật lý',    'teacher'),
('gv_hoahoc',   'gv.hoahoc@school.edu.vn',   '$2y$12$oJwfV8yHmTXik1n67wv2sub0vLOySvWygn2LqHzL4SzWVNb0lierK', 'Lê Thị Hoa',      'Hóa học',   'teacher'),
('gv_sinhhoc',  'gv.sinhhoc@school.edu.vn',  '$2y$12$oJwfV8yHmTXik1n67wv2sub0vLOySvWygn2LqHzL4SzWVNb0lierK', 'Phạm Thị Sinh',   'Sinh học',  'teacher'),
('gv_nguvan',   'gv.nguvan@school.edu.vn',    '$2y$12$oJwfV8yHmTXik1n67wv2sub0vLOySvWygn2LqHzL4SzWVNb0lierK', 'Nguyễn Thị Mai',  'Ngữ văn',   'teacher'),
('gv_tienganh', 'gv.tienganh@school.edu.vn', '$2y$12$oJwfV8yHmTXik1n67wv2sub0vLOySvWygn2LqHzL4SzWVNb0lierK', 'Trần Thị Lan',    'Tiếng Anh', 'teacher'),
('gv_lichsu',   'gv.lichsu@school.edu.vn',    '$2y$12$oJwfV8yHmTXik1n67wv2sub0vLOySvWygn2LqHzL4SzWVNb0lierK', 'Lê Văn Hùng',     'Lịch sử',   'teacher'),
('gv_dialy',    'gv.dialy@school.edu.vn',     '$2y$12$oJwfV8yHmTXik1n67wv2sub0vLOySvWygn2LqHzL4SzWVNb0lierK', 'Phạm Văn Đức',    'Địa lý',    'teacher'),
('gv_tinhoc',   'gv.tinhoc@school.edu.vn',    '$2y$12$oJwfV8yHmTXik1n67wv2sub0vLOySvWygn2LqHzL4SzWVNb0lierK', 'Nguyễn Văn Nam',  'Tin học',   'teacher'),
('gv_gdcd',     'gv.gdcd@school.edu.vn',      '$2y$12$oJwfV8yHmTXik1n67wv2sub0vLOySvWygn2LqHzL4SzWVNb0lierK', 'Trần Thị Hà',     'GDCD',      'teacher'),
('gv_theduc',   'gv.theduc@school.edu.vn',    '$2y$12$oJwfV8yHmTXik1n67wv2sub0vLOySvWygn2LqHzL4SzWVNb0lierK', 'Lê Văn Mạnh',     'Thể dục',   'teacher'),
('gv_kinhte',   'gv.kinhte@school.edu.vn',    '$2y$12$oJwfV8yHmTXik1n67wv2sub0vLOySvWygn2LqHzL4SzWVNb0lierK', 'Phạm Thị Thu',    'Kinh tế',   'teacher');
