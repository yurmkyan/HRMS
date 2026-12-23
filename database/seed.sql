
USE hrms_db;

INSERT INTO departments (name, description) VALUES
('Մշակում', 'Ինժեներական թիմ'),
('Մարքեթինգ', 'Առաջխաղացում և բրենդ'),
('Վաճառք', 'Աշխատանք հաճախորդների հետ'),
('HR', 'Управление персоналом');

INSERT INTO users (full_name, email, password, role_id, department_id, position, phone, hire_date, salary, status) VALUES
('Demo HR Manager', 'hr@example.com', '$2y$10$EMdSpLF4Pnjsqcw1.S3O8OvU.Tfvp8Lwoq1ElxFwBe76mR9tOJwYe', 2, 4, 'HR Manager', NULL, '2023-02-01', 350000, 'active'),
('Demo Manager', 'manager@example.com', '$2y$10$EMdSpLF4Pnjsqcw1.S3O8OvU.Tfvp8Lwoq1ElxFwBe76mR9tOJwYe', 3, 1, 'Development Team Lead', NULL, '2022-06-15', 450000, 'active'),
('Demo Employee 1', 'employee1@example.com', '$2y$10$EMdSpLF4Pnjsqcw1.S3O8OvU.Tfvp8Lwoq1ElxFwBe76mR9tOJwYe', 4, 1, 'PHP Developer', NULL, '2024-01-10', 300000, 'active'),
('Demo Employee 2', 'employee2@example.com', '$2y$10$EMdSpLF4Pnjsqcw1.S3O8OvU.Tfvp8Lwoq1ElxFwBe76mR9tOJwYe', 4, 2, 'Marketer', NULL, '2023-09-01', 280000, 'active'),
('Demo Employee 3', 'employee3@example.com', '$2y$10$EMdSpLF4Pnjsqcw1.S3O8OvU.Tfvp8Lwoq1ElxFwBe76mR9tOJwYe', 4, 3, 'Sales Manager', NULL, '2024-03-20', 260000, 'active');

INSERT INTO leave_requests (user_id, leave_type_id, start_date, end_date, reason, status) VALUES
(4, 1, '2026-09-20', '2026-09-27', 'Personal leave', 'pending'),
(5, 2, '2026-09-14', '2026-09-16', 'Personal reasons', 'approved'),
(6, 1, '2026-10-01', '2026-10-10', 'Personal trip', 'pending');

INSERT INTO attendance (user_id, work_date, check_in, check_out, status) VALUES
(3, CURDATE(), '09:02:00', '18:05:00', 'present'),
(4, CURDATE(), '09:20:00', NULL, 'late'),
(5, CURDATE(), '08:55:00', '17:50:00', 'present');
