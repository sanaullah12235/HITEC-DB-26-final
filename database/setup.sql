-- HiSUP Large-Scale Setup & Realistic Seeder
-- Scale: 250 Students, 10 Faculty, 5 Sections
-- Every student enrolled in all 5 sections.

-- 1. CLEANUP & STRUCTURAL UPDATES
DROP VIEW IF EXISTS vw_StudentDashboard CASCADE;
DROP VIEW IF EXISTS vw_FeeDefaulters CASCADE;
DROP TABLE IF EXISTS AuditLog CASCADE;
DROP TABLE IF EXISTS Results CASCADE;
DROP TABLE IF EXISTS ExamSchedule CASCADE;
DROP TABLE IF EXISTS HostelAllotments CASCADE;
DROP TABLE IF EXISTS Hostels CASCADE;
DROP TABLE IF EXISTS LibraryIssues CASCADE;
DROP TABLE IF EXISTS LibraryItems CASCADE;
DROP TABLE IF EXISTS FeePayments CASCADE;
DROP TABLE IF EXISTS FeeStructure CASCADE;
DROP TABLE IF EXISTS AttendanceRecords CASCADE;
DROP TABLE IF EXISTS Grades CASCADE;
DROP TABLE IF EXISTS Enrollments CASCADE;
DROP TABLE IF EXISTS Sections CASCADE;
DROP TABLE IF EXISTS Courses CASCADE;
DROP TABLE IF EXISTS Staff CASCADE;
DROP TABLE IF EXISTS Students CASCADE;
DROP TABLE IF EXISTS Faculty CASCADE;
DROP TABLE IF EXISTS UserAccounts CASCADE;
DROP TABLE IF EXISTS Programs CASCADE;
DROP TABLE IF EXISTS Departments CASCADE;

-- Core Tables
CREATE TABLE Departments (
    dept_id UUID PRIMARY KEY DEFAULT gen_random_uuid(),
    dept_name VARCHAR(100) NOT NULL UNIQUE,
    dept_code VARCHAR(10) NOT NULL UNIQUE
);

CREATE TABLE Programs (
    program_id UUID PRIMARY KEY DEFAULT gen_random_uuid(),
    dept_id UUID REFERENCES Departments(dept_id) ON DELETE CASCADE,
    program_name VARCHAR(100) NOT NULL,
    UNIQUE(dept_id, program_name)
);

CREATE TABLE UserAccounts (
    user_id UUID PRIMARY KEY DEFAULT gen_random_uuid(),
    email VARCHAR(100) UNIQUE NOT NULL,
    password VARCHAR(255) DEFAULT 'Hitec@123',
    password_changed BOOLEAN DEFAULT FALSE,
    role VARCHAR(20) CHECK (role IN ('Admin', 'Student', 'Faculty', 'Finance')),
    is_active BOOLEAN DEFAULT TRUE,
    created_at TIMESTAMPTZ DEFAULT NOW()
);

CREATE TABLE Faculty (
    faculty_id UUID PRIMARY KEY DEFAULT gen_random_uuid(),
    user_id UUID REFERENCES UserAccounts(user_id) ON DELETE CASCADE,
    dept_id UUID REFERENCES Departments(dept_id),
    full_name VARCHAR(100) NOT NULL,
    designation VARCHAR(50)
);

CREATE TABLE Students (
    student_id UUID PRIMARY KEY DEFAULT gen_random_uuid(),
    user_id UUID REFERENCES UserAccounts(user_id) ON DELETE CASCADE,
    program_id UUID REFERENCES Programs(program_id),
    reg_number VARCHAR(20) UNIQUE NOT NULL,
    full_name VARCHAR(100) NOT NULL,
    current_semester INT DEFAULT 4
);

CREATE TABLE Courses (
    course_id UUID PRIMARY KEY DEFAULT gen_random_uuid(),
    dept_id UUID REFERENCES Departments(dept_id),
    course_code VARCHAR(15) UNIQUE NOT NULL,
    course_title VARCHAR(150) NOT NULL
);

CREATE TABLE Sections (
    section_id UUID PRIMARY KEY DEFAULT gen_random_uuid(),
    course_id UUID REFERENCES Courses(course_id) ON DELETE CASCADE,
    faculty_id UUID REFERENCES Faculty(faculty_id) ON DELETE SET NULL,
    section_name CHAR(1) NOT NULL,
    semester_label VARCHAR(20) DEFAULT 'Spring 2026',
    max_seats INT DEFAULT 300,
    current_seats INT DEFAULT 0
);

CREATE TABLE Enrollments (
    enrollment_id UUID PRIMARY KEY DEFAULT gen_random_uuid(),
    student_id UUID REFERENCES Students(student_id) ON DELETE CASCADE,
    section_id UUID REFERENCES Sections(section_id) ON DELETE CASCADE,
    UNIQUE(student_id, section_id)
);

CREATE TABLE Grades (
    grade_id UUID PRIMARY KEY DEFAULT gen_random_uuid(),
    enrollment_id UUID REFERENCES Enrollments(enrollment_id) ON DELETE CASCADE UNIQUE,
    absolute_marks NUMERIC(5,2) DEFAULT 0,
    grade_point NUMERIC(3,2) DEFAULT 0,
    letter_grade VARCHAR(2) DEFAULT 'I'
);

CREATE TABLE FeePayments (
    payment_id UUID PRIMARY KEY DEFAULT gen_random_uuid(),
    student_id UUID REFERENCES Students(student_id) ON DELETE CASCADE,
    amount_paid NUMERIC(12,2) DEFAULT 0,
    balance_amount NUMERIC(12,2) DEFAULT 55000,
    payment_date TIMESTAMPTZ DEFAULT NOW()
);

-- 2. AUTOMATED LARGE-SCALE DATA GENERATION
DO $$
DECLARE
    dept_cs_id UUID;
    prog_cs_id UUID;
    new_user_id UUID;
    new_faculty_id UUID;
    new_student_id UUID;
    new_course_id UUID;
    fac_ids UUID[] := '{}';
    sec_ids UUID[] := '{}';
    i INT;
    names_fac TEXT[] := ARRAY['Dr. Ahmad Hassan', 'Prof. Zainab Bibi', 'Dr. Tariq Mahmood', 'Ms. Hina Bashir', 'Prof. Sajid Rizwan', 'Dr. Omar Farooq', 'Ms. Aisha Khan', 'Prof. Muhammad Ali', 'Dr. Fatima Zahra', 'Mr. Usman Khalid'];
    course_names TEXT[] := ARRAY['Data Structures', 'Object Oriented Programming', 'Computer Architecture', 'Database Systems', 'Software Engineering'];
    course_codes TEXT[] := ARRAY['CS-201', 'CS-202', 'CS-301', 'CS-302', 'CS-401'];
BEGIN
    -- Departments & Programs
    INSERT INTO Departments (dept_name, dept_code) VALUES ('Computer Science', 'CS') RETURNING dept_id INTO dept_cs_id;
    INSERT INTO Programs (dept_id, program_name) VALUES (dept_cs_id, 'BS Computer Science') RETURNING program_id INTO prog_cs_id;

    -- Admin
    INSERT INTO UserAccounts (email, role, password) VALUES ('admin@hitec.edu.pk', 'Admin', 'Hitec@123');

    -- Generate 10 Faculty
    FOR i IN 1..10 LOOP
        INSERT INTO UserAccounts (email, role, password) 
        VALUES ('faculty' || i || '@hitec.edu.pk', 'Faculty', 'Hitec@123') RETURNING user_id INTO new_user_id;
        
        INSERT INTO Faculty (user_id, dept_id, full_name, designation) 
        VALUES (new_user_id, dept_cs_id, names_fac[i], 'Professor') RETURNING faculty_id INTO new_faculty_id;
        
        fac_ids := array_append(fac_ids, new_faculty_id);
    END LOOP;

    -- Create 5 Core Courses & Sections (Assigning first 5 faculty)
    FOR i IN 1..5 LOOP
        INSERT INTO Courses (dept_id, course_code, course_title) 
        VALUES (dept_cs_id, course_codes[i], course_names[i]) RETURNING course_id INTO new_course_id;
        
        INSERT INTO Sections (course_id, faculty_id, section_name) 
        VALUES (new_course_id, fac_ids[i], 'A') RETURNING section_id INTO new_student_id;
        
        sec_ids := array_append(sec_ids, new_student_id);
    END LOOP;

    -- Generate 250 Students
    FOR i IN 1..250 LOOP
        INSERT INTO UserAccounts (email, role, password) 
        VALUES ('student' || i || '@hitec.edu.pk', 'Student', 'Hitec@123') RETURNING user_id INTO new_user_id;
        
        INSERT INTO Students (user_id, program_id, reg_number, full_name) 
        VALUES (new_user_id, prog_cs_id, 'BCS-26-' || LPAD(i::text, 3, '0'), 'Student Name ' || i) RETURNING student_id INTO new_student_id;

        -- Automatically Enroll in ALL 5 sections
        FOR j IN 1..5 LOOP
            INSERT INTO Enrollments (student_id, section_id) VALUES (new_student_id, sec_ids[j]);
        END LOOP;
        
        -- Add Baseline Fee record
        INSERT INTO FeePayments (student_id) VALUES (new_student_id);
    END LOOP;

    -- Populate Grades (65-90) for all 1250 enrollments (250 students * 5 sections)
    INSERT INTO Grades (enrollment_id, absolute_marks, grade_point, letter_grade)
    SELECT enrollment_id, 65 + (random() * 25), 3.0, 'B' FROM Enrollments;

END $$;
