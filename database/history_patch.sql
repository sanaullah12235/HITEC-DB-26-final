-- HiSUP Academic History & Transcript Patch
-- Backfills Semesters 1-3 for 250 students

-- 1. STRUCTURAL ENHANCEMENTS
ALTER TABLE Sections ADD COLUMN IF NOT EXISTS semester_no INT DEFAULT 4;
ALTER TABLE Courses ADD COLUMN IF NOT EXISTS credit_hours INT DEFAULT 3;

-- Update existing sections to Sem 4
UPDATE Sections SET semester_no = 4 WHERE semester_label = 'Spring 2026';

-- 2. HISTORICAL DATA SEEDING
DO $$
DECLARE
    v_dept_id UUID;
    v_prog_id UUID;
    v_fac_id UUID;
    v_student RECORD;
    v_course_id UUID;
    v_sec_id UUID;
    v_enr_id UUID;
    
    -- Past Course Data
    past_codes TEXT[] := ARRAY['CS-101', 'CS-102', 'CS-103', 'CS-201', 'CS-202', 'CS-203', 'HU-101', 'MT-101', 'MT-201'];
    past_titles TEXT[] := ARRAY['Intro to Computing', 'Programming Fund', 'Digital Logic', 'Data Structures', 'OOP', 'Discrete Structures', 'English Comp', 'Calculus I', 'Linear Algebra'];
    past_credits INT[] := ARRAY[3, 4, 3, 4, 4, 3, 3, 3, 3];
    
    sem INT;
    c_idx INT;
    v_total_marks NUMERIC;
    v_gp NUMERIC;
    v_letter VARCHAR(2);
BEGIN
    SELECT d.dept_id INTO v_dept_id FROM Departments d WHERE d.dept_code = 'CS' LIMIT 1;
    SELECT p.program_id INTO v_prog_id FROM Programs p LIMIT 1;
    SELECT f.faculty_id INTO v_fac_id FROM Faculty f LIMIT 1;

    -- Create Past Courses
    FOR i IN 1..9 LOOP
        INSERT INTO Courses (dept_id, course_code, course_title, credit_hours) 
        VALUES (v_dept_id, past_codes[i], past_titles[i], past_credits[i])
        ON CONFLICT (course_code) DO UPDATE SET credit_hours = EXCLUDED.credit_hours
        RETURNING course_id INTO v_course_id;

        -- Create Past Sections (Semesters 1 to 3)
        sem := floor((i-1)/3) + 1; -- i=1,2,3 -> Sem 1 | i=4,5,6 -> Sem 2 | i=7,8,9 -> Sem 3
        
        INSERT INTO Sections (course_id, faculty_id, section_name, semester_label, semester_no)
        VALUES (v_course_id, v_fac_id, 'A', 'Past Term ' || sem, sem)
        RETURNING section_id INTO v_sec_id;

        -- Enroll ALL 250 students into these past sections
        FOR v_student IN SELECT student_id FROM Students LOOP
            INSERT INTO Enrollments (student_id, section_id) 
            VALUES (v_student.student_id, v_sec_id)
            RETURNING enrollment_id INTO v_enr_id;

            -- Seed Realistic Historical Grades (Marks 60-95)
            v_total_marks := 60 + (random() * 35);
            
            IF v_total_marks >= 85 THEN v_gp := 4.00; v_letter := 'A';
            ELSIF v_total_marks >= 80 THEN v_gp := 3.66; v_letter := 'A-';
            ELSIF v_total_marks >= 75 THEN v_gp := 3.33; v_letter := 'B+';
            ELSIF v_total_marks >= 70 THEN v_gp := 3.00; v_letter := 'B';
            ELSIF v_total_marks >= 65 THEN v_gp := 2.66; v_letter := 'C+';
            ELSE v_gp := 2.00; v_letter := 'C';
            END IF;

            INSERT INTO Grades (enrollment_id, absolute_marks, grade_point, letter_grade)
            VALUES (v_enr_id, v_total_marks, v_gp, v_letter)
            ON CONFLICT (enrollment_id) DO UPDATE SET 
                absolute_marks = EXCLUDED.absolute_marks, 
                grade_point = EXCLUDED.grade_point, 
                letter_grade = EXCLUDED.letter_grade;
        END LOOP;
    END LOOP;
END $$;
