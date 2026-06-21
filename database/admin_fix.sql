-- HiSUP Admin Portal Data Fix (REVISED)
-- Resolves ambiguity error 42702 by prefixing variables with v_

-- ==========================================
-- 1. CLEANUP
-- ==========================================
TRUNCATE UserAccounts, Students, Faculty, Sections, Enrollments, Grades, Courses, Programs, Departments CASCADE;

-- ==========================================
-- 2. CORE STRUCTURE
-- ==========================================
INSERT INTO Departments (dept_name, dept_code) VALUES ('Computer Science', 'CS');
INSERT INTO Programs (dept_id, program_name) 
SELECT dept_id, 'BS Computer Science' FROM Departments WHERE dept_code = 'CS';

-- 5 Core Courses
INSERT INTO Courses (dept_id, course_code, course_title) VALUES 
((SELECT dept_id FROM Departments WHERE dept_code = 'CS'), 'CS-201', 'Data Structures'),
((SELECT dept_id FROM Departments WHERE dept_code = 'CS'), 'CS-202', 'Object Oriented Programming'),
((SELECT dept_id FROM Departments WHERE dept_code = 'CS'), 'CS-301', 'Database Systems'),
((SELECT dept_id FROM Departments WHERE dept_code = 'CS'), 'CS-302', 'Computer Architecture'),
((SELECT dept_id FROM Departments WHERE dept_code = 'CS'), 'CS-401', 'Software Engineering');

-- ==========================================
-- 3. SEEDING BLOCK
-- ==========================================
DO $$
DECLARE
    v_dept_id UUID;
    v_prog_id UUID;
    v_u_id UUID;
    v_f_id UUID;
    v_s_id UUID;
    v_sec_id UUID;
    
    -- Faculty Names (10)
    fac_names TEXT[] := ARRAY[
        'Dr. Tariq Mahmood', 'Prof. Aisha Khan', 'Dr. Sajid Rizwan', 
        'Ms. Hina Bashir', 'Dr. Omar Farooq', 'Prof. Zainab Bibi', 
        'Dr. Muhammad Ali', 'Ms. Fatima Zahra', 'Dr. Usman Khalid', 
        'Prof. Hamza Malik'
    ];
    
    -- Student Name Components
    first_names TEXT[] := ARRAY[
        'Ahmad', 'Zain', 'Bilal', 'Hamza', 'Omar', 'Usman', 'Ali', 'Mustafa', 'Hassan', 'Abdullah',
        'Zainab', 'Fatima', 'Ayesha', 'Sana', 'Hina', 'Mariam', 'Sara', 'Amna', 'Khadija', 'Noor'
    ];
    last_names TEXT[] := ARRAY[
        'Khan', 'Ahmed', 'Malik', 'Rizwan', 'Mahmood', 'Bashir', 'Farooq', 'Hassan', 'Iqbal', 'Shah',
        'Bibi', 'Zahra', 'Latif', 'Abid', 'Saeed', 'Javed', 'Muneer', 'Khalid', 'Nasir', 'Abbas'
    ];
    
    sec_letters CHAR(1)[] := ARRAY['A', 'B', 'C', 'D', 'E'];
    course_record RECORD;
    i INT;
    f_idx INT := 0;
    v_full_name TEXT;
    v_reg_no TEXT;
    v_target_sec CHAR(1);
BEGIN
    -- Get base IDs using table aliases to further prevent ambiguity
    SELECT d.dept_id INTO v_dept_id FROM Departments d WHERE d.dept_code = 'CS' LIMIT 1;
    SELECT p.program_id INTO v_prog_id FROM Programs p LIMIT 1;

    -- 1. Create Admin
    INSERT INTO UserAccounts (email, role, password) VALUES ('admin@hitec.edu.pk', 'Admin', 'Hitec@123');

    -- 2. Create 10 Faculty
    FOR i IN 1..10 LOOP
        INSERT INTO UserAccounts (email, role, password) 
        VALUES ('faculty' || i || '@hitec.edu.pk', 'Faculty', 'Hitec@123') RETURNING user_id INTO v_u_id;
        
        INSERT INTO Faculty (user_id, dept_id, full_name, designation) 
        VALUES (v_u_id, v_dept_id, fac_names[i], 'Professor');
    END LOOP;

    -- 3. Create Sections for each course (A-E)
    -- Total 25 sections (5 courses * 5 sections)
    FOR course_record IN SELECT course_id FROM Courses LOOP
        FOR i IN 1..5 LOOP
            -- Cycle through faculty (offset by f_idx % 10)
            SELECT f.faculty_id INTO v_f_id FROM Faculty f ORDER BY f.faculty_id OFFSET (f_idx % 10) LIMIT 1;
            
            INSERT INTO Sections (course_id, faculty_id, section_name, semester_label) 
            VALUES (course_record.course_id, v_f_id, sec_letters[i], 'Spring 2026');
            
            f_idx := f_idx + 1;
        END LOOP;
    END LOOP;

    -- 4. Create 250 Students & Enrollments
    FOR i IN 1..250 LOOP
        -- Generate Name
        v_full_name := first_names[(floor(random() * 20) + 1)::int] || ' ' || last_names[(floor(random() * 20) + 1)::int];
        v_reg_no := 'BCS-26-' || LPAD(i::text, 3, '0');
        
        INSERT INTO UserAccounts (email, role, password) 
        VALUES ('student' || i || '@hitec.edu.pk', 'Student', 'Hitec@123') RETURNING user_id INTO v_u_id;
        
        INSERT INTO Students (user_id, program_id, reg_number, full_name, current_semester) 
        VALUES (v_u_id, v_prog_id, v_reg_no, v_full_name, 4) RETURNING student_id INTO v_s_id;

        -- Determine Section Group
        IF i <= 50 THEN v_target_sec := 'A';
        ELSIF i <= 100 THEN v_target_sec := 'B';
        ELSIF i <= 150 THEN v_target_sec := 'C';
        ELSIF i <= 200 THEN v_target_sec := 'D';
        ELSE v_target_sec := 'E';
        END IF;

        -- Enroll in all core courses for that section
        FOR v_sec_id IN SELECT section_id FROM Sections WHERE section_name = v_target_sec LOOP
            INSERT INTO Enrollments (student_id, section_id) 
            VALUES (v_s_id, v_sec_id) RETURNING enrollment_id INTO v_u_id; -- reusing v_u_id for enrollment_id
            
            -- Add Realistic Grade
            INSERT INTO Grades (enrollment_id, absolute_marks, grade_point, letter_grade) 
            VALUES (v_u_id, 70 + (random() * 20), 3.5, 'A');
        END LOOP;
    END LOOP;
END $$;
