-- HiSUP Unified Schema & Realistic Seeder
-- Optimized for Supabase/PostgreSQL

-- ==========================================
-- 1. CLEANUP
-- ==========================================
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

-- ==========================================
-- 2. TABLES
-- ==========================================

CREATE TABLE Departments (
    dept_id UUID PRIMARY KEY DEFAULT gen_random_uuid(),
    dept_name VARCHAR(100) NOT NULL UNIQUE,
    dept_code VARCHAR(10) NOT NULL UNIQUE,
    created_at TIMESTAMPTZ DEFAULT NOW()
);

CREATE TABLE Programs (
    program_id UUID PRIMARY KEY DEFAULT gen_random_uuid(),
    dept_id UUID REFERENCES Departments(dept_id) ON DELETE CASCADE,
    program_name VARCHAR(100) NOT NULL,
    duration_years INT CHECK (duration_years > 0),
    total_credit_hours INT CHECK (total_credit_hours > 0),
    UNIQUE(dept_id, program_name)
);

CREATE TABLE UserAccounts (
    user_id UUID PRIMARY KEY DEFAULT gen_random_uuid(),
    email VARCHAR(100) UNIQUE NOT NULL,
    role VARCHAR(20) CHECK (role IN ('Admin', 'Student', 'Faculty', 'Finance')),
    is_active BOOLEAN DEFAULT TRUE,
    last_login TIMESTAMPTZ,
    created_at TIMESTAMPTZ DEFAULT NOW()
);

CREATE TABLE Faculty (
    faculty_id UUID PRIMARY KEY DEFAULT gen_random_uuid(),
    user_id UUID REFERENCES UserAccounts(user_id) ON DELETE CASCADE,
    dept_id UUID REFERENCES Departments(dept_id),
    full_name VARCHAR(100) NOT NULL,
    designation VARCHAR(50),
    hire_date DATE DEFAULT CURRENT_DATE
);

CREATE TABLE Students (
    student_id UUID PRIMARY KEY DEFAULT gen_random_uuid(),
    user_id UUID REFERENCES UserAccounts(user_id) ON DELETE CASCADE,
    program_id UUID REFERENCES Programs(program_id),
    reg_number VARCHAR(20) UNIQUE NOT NULL,
    full_name VARCHAR(100) NOT NULL,
    current_semester INT DEFAULT 1,
    cgpa NUMERIC(3,2) DEFAULT 0.00 CHECK (cgpa >= 0 AND cgpa <= 4.0),
    admission_date DATE DEFAULT CURRENT_DATE
);

CREATE TABLE Staff (
    staff_id UUID PRIMARY KEY DEFAULT gen_random_uuid(),
    user_id UUID REFERENCES UserAccounts(user_id) ON DELETE CASCADE,
    full_name VARCHAR(100) NOT NULL,
    department VARCHAR(50),
    role_description TEXT
);

CREATE TABLE Courses (
    course_id UUID PRIMARY KEY DEFAULT gen_random_uuid(),
    dept_id UUID REFERENCES Departments(dept_id),
    course_code VARCHAR(15) UNIQUE NOT NULL,
    course_title VARCHAR(150) NOT NULL,
    credit_hours INT CHECK (credit_hours BETWEEN 1 AND 5)
);

CREATE TABLE Sections (
    section_id UUID PRIMARY KEY DEFAULT gen_random_uuid(),
    course_id UUID REFERENCES Courses(course_id) ON DELETE CASCADE,
    faculty_id UUID REFERENCES Faculty(faculty_id) ON DELETE SET NULL,
    section_name CHAR(1) NOT NULL,
    semester_label VARCHAR(20) NOT NULL,
    max_seats INT DEFAULT 50,
    current_seats INT DEFAULT 0,
    UNIQUE(course_id, section_name, semester_label)
);

CREATE TABLE Enrollments (
    enrollment_id UUID PRIMARY KEY DEFAULT gen_random_uuid(),
    student_id UUID REFERENCES Students(student_id) ON DELETE CASCADE,
    section_id UUID REFERENCES Sections(section_id) ON DELETE CASCADE,
    enrollment_date TIMESTAMPTZ DEFAULT NOW(),
    status VARCHAR(20) DEFAULT 'Enrolled' CHECK (status IN ('Enrolled', 'Dropped', 'Completed')),
    UNIQUE(student_id, section_id)
);

CREATE TABLE Grades (
    grade_id UUID PRIMARY KEY DEFAULT gen_random_uuid(),
    enrollment_id UUID REFERENCES Enrollments(enrollment_id) ON DELETE CASCADE UNIQUE,
    absolute_marks NUMERIC(5,2) CHECK (absolute_marks >= 0 AND absolute_marks <= 100),
    grade_point NUMERIC(3,2) CHECK (grade_point >= 0 AND grade_point <= 4.0),
    letter_grade VARCHAR(2),
    updated_at TIMESTAMPTZ DEFAULT NOW()
);

CREATE TABLE AttendanceRecords (
    attendance_id UUID PRIMARY KEY DEFAULT gen_random_uuid(),
    enrollment_id UUID REFERENCES Enrollments(enrollment_id) ON DELETE CASCADE,
    attendance_date DATE DEFAULT CURRENT_DATE,
    status CHAR(1) CHECK (status IN ('P', 'A', 'L', 'E')),
    UNIQUE(enrollment_id, attendance_date)
);

CREATE TABLE FeeStructure (
    fee_id UUID PRIMARY KEY DEFAULT gen_random_uuid(),
    program_id UUID REFERENCES Programs(program_id),
    semester INT NOT NULL,
    tuition_fee NUMERIC(12,2) NOT NULL,
    misc_fee NUMERIC(12,2) DEFAULT 0,
    UNIQUE(program_id, semester)
);

CREATE TABLE FeePayments (
    payment_id UUID PRIMARY KEY DEFAULT gen_random_uuid(),
    student_id UUID REFERENCES Students(student_id) ON DELETE CASCADE,
    amount_paid NUMERIC(12,2) NOT NULL,
    balance_amount NUMERIC(12,2) DEFAULT 0,
    payment_date TIMESTAMPTZ DEFAULT NOW(),
    payment_method VARCHAR(50),
    receipt_number VARCHAR(50) UNIQUE
);

-- ==========================================
-- 3. DUMMY DATA SEEDING (PAKISTANI CONTEXT)
-- ==========================================

DO $$
DECLARE
    dept_cs_id UUID;
    prog_bs_cs_id UUID;
    
    u_admin_id UUID;
    u_finance_id UUID;
    
    u_faculty_1_id UUID;
    u_faculty_2_id UUID;
    u_faculty_3_id UUID;
    
    f_1_id UUID;
    f_2_id UUID;
    f_3_id UUID;
    
    c_1_id UUID; c_2_id UUID; c_3_id UUID;
    c_4_id UUID; c_5_id UUID; c_6_id UUID;
    
    s_1_id UUID; s_2_id UUID; s_3_id UUID;
    s_4_id UUID; s_5_id UUID; s_6_id UUID;

    sec_1_id UUID; sec_2_id UUID; sec_3_id UUID;
    sec_4_id UUID; sec_5_id UUID; sec_6_id UUID;

BEGIN
    -- 1. Departments & Programs
    INSERT INTO Departments (dept_name, dept_code) VALUES ('Computer Science', 'CS') RETURNING dept_id INTO dept_cs_id;
    INSERT INTO Programs (dept_id, program_name, duration_years, total_credit_hours) 
    VALUES (dept_cs_id, 'BS Computer Science', 4, 130) RETURNING program_id INTO prog_bs_cs_id;

    -- 2. Admin & Finance Users
    INSERT INTO UserAccounts (email, role) VALUES ('admin@hitec.edu.pk', 'Admin') RETURNING user_id INTO u_admin_id;
    INSERT INTO UserAccounts (email, role) VALUES ('finance@hitec.edu.pk', 'Finance') RETURNING user_id INTO u_finance_id;

    -- 3. Faculty
    INSERT INTO UserAccounts (email, role) VALUES ('tariq@hitec.edu.pk', 'Faculty') RETURNING user_id INTO u_faculty_1_id;
    INSERT INTO UserAccounts (email, role) VALUES ('sajid@hitec.edu.pk', 'Faculty') RETURNING user_id INTO u_faculty_2_id;
    INSERT INTO UserAccounts (email, role) VALUES ('hina@hitec.edu.pk', 'Faculty') RETURNING user_id INTO u_faculty_3_id;

    INSERT INTO Faculty (user_id, dept_id, full_name, designation) VALUES (u_faculty_1_id, dept_cs_id, 'Dr. Tariq Mahmood', 'Professor') RETURNING faculty_id INTO f_1_id;
    INSERT INTO Faculty (user_id, dept_id, full_name, designation) VALUES (u_faculty_2_id, dept_cs_id, 'Prof. Sajid Rizwan', 'Associate Professor') RETURNING faculty_id INTO f_2_id;
    INSERT INTO Faculty (user_id, dept_id, full_name, designation) VALUES (u_faculty_3_id, dept_cs_id, 'Ms. Hina Bashir', 'Assistant Professor') RETURNING faculty_id INTO f_3_id;

    -- 4. Courses
    INSERT INTO Courses (dept_id, course_code, course_title, credit_hours) VALUES (dept_cs_id, 'CS-201', 'Data Structures', 4) RETURNING course_id INTO c_1_id;
    INSERT INTO Courses (dept_id, course_code, course_title, credit_hours) VALUES (dept_cs_id, 'CS-301', 'Database Systems', 4) RETURNING course_id INTO c_2_id;
    INSERT INTO Courses (dept_id, course_code, course_title, credit_hours) VALUES (dept_cs_id, 'CS-401', 'Software Engineering', 3) RETURNING course_id INTO c_3_id;
    INSERT INTO Courses (dept_id, course_code, course_title, credit_hours) VALUES (dept_cs_id, 'CS-101', 'Intro to Computing', 3) RETURNING course_id INTO c_4_id;
    INSERT INTO Courses (dept_id, course_code, course_title, credit_hours) VALUES (dept_cs_id, 'CS-501', 'Assembly Language', 3) RETURNING course_id INTO c_5_id;
    INSERT INTO Courses (dept_id, course_code, course_title, credit_hours) VALUES (dept_cs_id, 'CS-601', 'Artificial Intelligence', 3) RETURNING course_id INTO c_6_id;

    -- 5. Sections (Faculty Loads)
    INSERT INTO Sections (course_id, faculty_id, section_name, semester_label) VALUES (c_2_id, f_1_id, 'A', 'Spring 2026') RETURNING section_id INTO sec_1_id; -- Dr Tariq: DB
    INSERT INTO Sections (course_id, faculty_id, section_name, semester_label) VALUES (c_1_id, f_2_id, 'A', 'Spring 2026') RETURNING section_id INTO sec_2_id; -- Prof Sajid: DS
    INSERT INTO Sections (course_id, faculty_id, section_name, semester_label) VALUES (c_3_id, f_3_id, 'A', 'Spring 2026') RETURNING section_id INTO sec_3_id; -- Ms Hina: SE
    
    -- Other sections (Unstaffed for now)
    INSERT INTO Sections (course_id, section_name, semester_label) VALUES (c_4_id, 'A', 'Spring 2026') RETURNING section_id INTO sec_4_id;
    INSERT INTO Sections (course_id, section_name, semester_label) VALUES (c_5_id, 'A', 'Spring 2026') RETURNING section_id INTO sec_5_id;
    INSERT INTO Sections (course_id, section_name, semester_label) VALUES (c_6_id, 'A', 'Spring 2026') RETURNING section_id INTO sec_6_id;

    -- 6. Students
    INSERT INTO UserAccounts (email, role) VALUES ('ahmad@hitec.edu.pk', 'Student') RETURNING user_id INTO u_admin_id;
    INSERT INTO Students (user_id, program_id, reg_number, full_name, current_semester) 
    VALUES (u_admin_id, prog_bs_cs_id, 'BCS-26-001', 'Ahmad Hassan', 4) RETURNING student_id INTO s_1_id;

    INSERT INTO UserAccounts (email, role) VALUES ('zainab@hitec.edu.pk', 'Student') RETURNING user_id INTO u_admin_id;
    INSERT INTO Students (user_id, program_id, reg_number, full_name, current_semester) 
    VALUES (u_admin_id, prog_bs_cs_id, 'BCS-26-002', 'Zainab Bibi', 4) RETURNING student_id INTO s_2_id;

    INSERT INTO UserAccounts (email, role) VALUES ('ali@hitec.edu.pk', 'Student') RETURNING user_id INTO u_admin_id;
    INSERT INTO Students (user_id, program_id, reg_number, full_name, current_semester) 
    VALUES (u_admin_id, prog_bs_cs_id, 'BCS-26-003', 'Muhammad Ali', 4) RETURNING student_id INTO s_3_id;

    INSERT INTO UserAccounts (email, role) VALUES ('fatima@hitec.edu.pk', 'Student') RETURNING user_id INTO u_admin_id;
    INSERT INTO Students (user_id, program_id, reg_number, full_name, current_semester) 
    VALUES (u_admin_id, prog_bs_cs_id, 'BCS-26-004', 'Fatima Zahra', 4) RETURNING student_id INTO s_4_id;

    INSERT INTO UserAccounts (email, role) VALUES ('omar@hitec.edu.pk', 'Student') RETURNING user_id INTO u_admin_id;
    INSERT INTO Students (user_id, program_id, reg_number, full_name, current_semester) 
    VALUES (u_admin_id, prog_bs_cs_id, 'BCS-26-005', 'Omar Farooq', 4) RETURNING student_id INTO s_5_id;

    INSERT INTO UserAccounts (email, role) VALUES ('aisha@hitec.edu.pk', 'Student') RETURNING user_id INTO u_admin_id;
    INSERT INTO Students (user_id, program_id, reg_number, full_name, current_semester) 
    VALUES (u_admin_id, prog_bs_cs_id, 'BCS-26-006', 'Aisha Khan', 4) RETURNING student_id INTO s_6_id;

    -- 7. Enrollments (Each student in all 6 courses)
    INSERT INTO Enrollments (student_id, section_id)
    SELECT s.student_id, sec.section_id 
    FROM Students s, Sections sec;

    -- 8. Grades (Realistic Marks 60-95)
    INSERT INTO Grades (enrollment_id, absolute_marks, grade_point, letter_grade)
    SELECT enrollment_id, 75 + (random() * 20), 3.5, 'A-' FROM Enrollments;

    -- 9. Financials (Outstanding Balances)
    INSERT INTO FeeStructure (program_id, semester, tuition_fee, misc_fee) VALUES (prog_bs_cs_id, 4, 85000, 15000);
    
    INSERT INTO FeePayments (student_id, amount_paid, balance_amount, receipt_number)
    SELECT student_id, 45000, 55000, 'RCPT-' || student_id FROM Students;

END $$;
