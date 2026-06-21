-- HiSUP Database Seeder
-- Run this in the Supabase SQL Editor to populate 100 students and 20 faculty

-- 1. CLEAR EXISTING DATA (Optional, use with caution)
-- TRUNCATE Departments, Programs, UserAccounts, Faculty, Students, Courses, Sections, Enrollments CASCADE;

-- 2. CREATE DEPARTMENTS
INSERT INTO Departments (dept_name, dept_code) VALUES 
('Computer Science', 'CS'),
('Electrical Engineering', 'EE'),
('Mechanical Engineering', 'ME'),
('Management Sciences', 'MS')
ON CONFLICT DO NOTHING;

-- 3. CREATE PROGRAMS
INSERT INTO Programs (dept_id, program_name, duration_years, total_credit_hours)
SELECT dept_id, 'BS Computer Science', 4, 130 FROM Departments WHERE dept_code = 'CS' UNION ALL
SELECT dept_id, 'BS Software Engineering', 4, 132 FROM Departments WHERE dept_code = 'CS' UNION ALL
SELECT dept_id, 'BS Electrical Engineering', 4, 135 FROM Departments WHERE dept_code = 'EE'
ON CONFLICT DO NOTHING;

-- 4. SEED 20 FACULTY MEMBERS
DO $$
DECLARE
    dept_id_cs UUID;
    new_user_id UUID;
BEGIN
    SELECT dept_id INTO dept_id_cs FROM Departments WHERE dept_code = 'CS' LIMIT 1;
    
    FOR i IN 1..20 LOOP
        -- Generate User ID
        new_user_id := gen_random_uuid();
        
        -- Create Account with Email
        INSERT INTO UserAccounts (user_id, email, role) 
        VALUES (new_user_id, 'faculty' || i || '@hitec.edu.pk', 'Faculty');
        
        -- Create Faculty Profile
        INSERT INTO Faculty (faculty_id, user_id, dept_id, full_name, designation)
        VALUES (
            gen_random_uuid(),
            new_user_id,
            dept_id_cs,
            'Faculty Member ' || i,
            'Assistant Professor'
        );
    END LOOP;
END $$;

-- 5. CREATE COURSES & SECTIONS
INSERT INTO Courses (dept_id, course_code, course_title, credit_hours)
SELECT dept_id, 'CS-101', 'Intro to Computing', 3 FROM Departments WHERE dept_code = 'CS' UNION ALL
SELECT dept_id, 'CS-201', 'Object Oriented Programming', 4 FROM Departments WHERE dept_code = 'CS' UNION ALL
SELECT dept_id, 'CS-301', 'Database Systems', 4 FROM Departments WHERE dept_code = 'CS'
ON CONFLICT DO NOTHING;

-- Create Sections for each course, assigned to different faculty
INSERT INTO Sections (course_id, faculty_id, section_name, semester_label, max_seats)
SELECT c.course_id, f.faculty_id, 'A', 'Spring 2026', 150
FROM Courses c, Faculty f
JOIN UserAccounts u ON f.user_id = u.user_id
WHERE c.course_code = 'CS-101' AND u.email = 'faculty1@hitec.edu.pk'
UNION ALL
SELECT c.course_id, f.faculty_id, 'B', 'Spring 2026', 150
FROM Courses c, Faculty f
JOIN UserAccounts u ON f.user_id = u.user_id
WHERE c.course_code = 'CS-201' AND u.email = 'faculty2@hitec.edu.pk';

-- 6. SEED 100 STUDENTS
DO $$
DECLARE
    prog_id UUID;
    new_user_id UUID;
    new_student_id UUID;
    reg_no VARCHAR(20);
BEGIN
    SELECT program_id INTO prog_id FROM Programs WHERE program_name = 'BS Computer Science' LIMIT 1;
    
    FOR i IN 1..100 LOOP
        new_user_id := gen_random_uuid();
        new_student_id := gen_random_uuid();
        reg_no := 'BCS-2026-' || LPAD(i::text, 3, '0');
        
        -- Create Account with generated Email
        INSERT INTO UserAccounts (user_id, email, role) 
        VALUES (new_user_id, LOWER(reg_no) || '@hitec.edu.pk', 'Student');
        
        -- Create Student Profile
        INSERT INTO Students (student_id, user_id, program_id, reg_number, full_name, current_semester, cgpa)
        VALUES (
            new_student_id,
            new_user_id,
            prog_id,
            reg_no,
            'Student Name ' || i,
            (i % 4) + 1,
            3.0 + (i % 10) * 0.1
        );
        
        -- 7. AUTO-ENROLL in some sections
        INSERT INTO Enrollments (student_id, section_id)
        SELECT new_student_id, section_id FROM Sections LIMIT 2
        ON CONFLICT DO NOTHING;
    END LOOP;
END $$;
