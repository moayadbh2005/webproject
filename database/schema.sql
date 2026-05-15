CREATE DATABASE IF NOT EXISTS student_course_registration
CHARACTER SET utf8mb4
COLLATE utf8mb4_general_ci;

USE student_course_registration;

CREATE TABLE students (
    id INT AUTO_INCREMENT PRIMARY KEY,
    student_number VARCHAR(30) NOT NULL UNIQUE,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(120) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL
);

CREATE TABLE admins (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(120) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL
);

CREATE TABLE courses (
    id INT AUTO_INCREMENT PRIMARY KEY,
    course_code VARCHAR(30) NOT NULL UNIQUE,
    title VARCHAR(150) NOT NULL,
    description TEXT,
    capacity INT NOT NULL,
    CHECK (capacity > 0)
);

CREATE TABLE course_prerequisites (
    id INT AUTO_INCREMENT PRIMARY KEY,
    course_id INT NOT NULL,
    prerequisite_course_id INT NOT NULL,
    UNIQUE (course_id, prerequisite_course_id),
    FOREIGN KEY (course_id) REFERENCES courses(id) ON DELETE CASCADE,
    FOREIGN KEY (prerequisite_course_id) REFERENCES courses(id) ON DELETE CASCADE
);

CREATE TABLE registrations (
    id INT AUTO_INCREMENT PRIMARY KEY,
    student_id INT NOT NULL,
    course_id INT NOT NULL,
    registration_date DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE (student_id, course_id),
    FOREIGN KEY (student_id) REFERENCES students(id) ON DELETE CASCADE,
    FOREIGN KEY (course_id) REFERENCES courses(id) ON DELETE CASCADE
);

CREATE TABLE completed_courses (
    id INT AUTO_INCREMENT PRIMARY KEY,
    student_id INT NOT NULL,
    course_id INT NOT NULL,
    completion_status VARCHAR(30) NOT NULL DEFAULT 'completed',
    grade VARCHAR(5),
    UNIQUE (student_id, course_id),
    FOREIGN KEY (student_id) REFERENCES students(id) ON DELETE CASCADE,
    FOREIGN KEY (course_id) REFERENCES courses(id) ON DELETE CASCADE
);

INSERT INTO admins (name, email, password) VALUES
('System Admin', 'admin@example.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2uheWG/igi');

INSERT INTO students (student_number, name, email, password) VALUES
('2023001', 'Moayad', 'moayad@example.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2uheWG/igi'),
('2023002', 'Ahmed', 'ahmed@example.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2uheWG/igi');

INSERT INTO courses (course_code, title, description, capacity) VALUES
('CS101', 'برمجة الحاسوب', 'مقدمة في أساسيات البرمجة وحل المشكلات.', 3),
('CS102', 'برمجة الكيانات', 'مفاهيم البرمجة كائنية التوجه مثل الكائنات والوراثة.', 3),
('CS201', 'تراكيب البيانات', 'دراسة القوائم والمكدسات والطوابير والأشجار.', 2),
('DB101', 'برمجة قواعد البيانات', 'تصميم قواعد البيانات واستخدام SQL.', 2),
('WEB101', 'برمجة الانترنت', 'تطوير صفحات الويب باستخدام HTML و CSS و JavaScript و PHP.', 3),
('AI101', 'الذكاء الاصطناعي', 'مقدمة في مفاهيم الذكاء الاصطناعي وتطبيقاته.', 2);

INSERT INTO course_prerequisites (course_id, prerequisite_course_id) VALUES
((SELECT id FROM courses WHERE course_code = 'CS102'), (SELECT id FROM courses WHERE course_code = 'CS101')),
((SELECT id FROM courses WHERE course_code = 'CS201'), (SELECT id FROM courses WHERE course_code = 'CS102')),
((SELECT id FROM courses WHERE course_code = 'WEB101'), (SELECT id FROM courses WHERE course_code = 'DB101')),
((SELECT id FROM courses WHERE course_code = 'AI101'), (SELECT id FROM courses WHERE course_code = 'CS201'));

INSERT INTO completed_courses (student_id, course_id, completion_status, grade) VALUES
((SELECT id FROM students WHERE email = 'moayad@example.com'), (SELECT id FROM courses WHERE course_code = 'CS101'), 'completed', '85'),
((SELECT id FROM students WHERE email = 'moayad@example.com'), (SELECT id FROM courses WHERE course_code = 'DB101'), 'completed', '90'),
((SELECT id FROM students WHERE email = 'ahmed@example.com'), (SELECT id FROM courses WHERE course_code = 'CS101'), 'completed', '88');
