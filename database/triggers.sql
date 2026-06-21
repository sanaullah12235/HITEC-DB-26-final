-- HiSUP PL/pgSQL Triggers & Functions
-- Optimized for Supabase SQL Editor

-- ==========================================
-- 1. SEAT MANAGEMENT
-- ==========================================

-- trg_AfterEnrollment: Increment current_seats in Sections
CREATE OR REPLACE FUNCTION fn_AfterEnrollment()
RETURNS TRIGGER AS $$
BEGIN
    UPDATE Sections 
    SET current_seats = current_seats + 1
    WHERE section_id = NEW.section_id;
    RETURN NEW;
END;
$$ LANGUAGE plpgsql;

DROP TRIGGER IF EXISTS trg_AfterEnrollment ON Enrollments;
CREATE TRIGGER trg_AfterEnrollment
AFTER INSERT ON Enrollments
FOR EACH ROW EXECUTE FUNCTION fn_AfterEnrollment();

-- ==========================================
-- 2. ENROLLMENT VALIDATION
-- ==========================================

-- trg_PreventDuplicateEnrollment: Check capacity and prevent duplicates
CREATE OR REPLACE FUNCTION fn_PreventDuplicateEnrollment()
RETURNS TRIGGER AS $$
DECLARE
    seats_available INT;
    already_enrolled BOOLEAN;
BEGIN
    -- Check if student is already enrolled in this section
    SELECT EXISTS (
        SELECT 1 FROM Enrollments 
        WHERE student_id = NEW.student_id AND section_id = NEW.section_id
    ) INTO already_enrolled;

    IF already_enrolled THEN
        RAISE EXCEPTION 'Student is already enrolled in this course section.';
    END IF;

    -- Check capacity
    SELECT (max_seats - current_seats) INTO seats_available 
    FROM Sections WHERE section_id = NEW.section_id;

    IF seats_available <= 0 THEN
        RAISE EXCEPTION 'This section has reached its maximum seat capacity.';
    END IF;

    RETURN NEW;
END;
$$ LANGUAGE plpgsql;

DROP TRIGGER IF EXISTS trg_PreventDuplicateEnrollment ON Enrollments;
CREATE TRIGGER trg_PreventDuplicateEnrollment
BEFORE INSERT ON Enrollments
FOR EACH ROW EXECUTE FUNCTION fn_PreventDuplicateEnrollment();

-- ==========================================
-- 3. AUDIT LOGGING
-- ==========================================

-- trg_AuditLog: Capture data changes
CREATE OR REPLACE FUNCTION fn_AuditLog()
RETURNS TRIGGER AS $$
BEGIN
    INSERT INTO AuditLog (table_name, operation, old_data, new_data, executed_by)
    VALUES (
        TG_TABLE_NAME,
        TG_OP,
        CASE WHEN TG_OP = 'INSERT' THEN NULL ELSE to_jsonb(OLD) END,
        CASE WHEN TG_OP = 'DELETE' THEN NULL ELSE to_jsonb(NEW) END,
        auth.uid()
    );
    RETURN NULL; -- result is ignored since this is an AFTER trigger
END;
$$ LANGUAGE plpgsql;

-- Attach to critical tables
DROP TRIGGER IF EXISTS trg_AuditStudents ON Students;
CREATE TRIGGER trg_AuditStudents AFTER INSERT OR UPDATE OR DELETE ON Students FOR EACH ROW EXECUTE FUNCTION fn_AuditLog();

DROP TRIGGER IF EXISTS trg_AuditGrades ON Grades;
CREATE TRIGGER trg_AuditGrades AFTER INSERT OR UPDATE OR DELETE ON Grades FOR EACH ROW EXECUTE FUNCTION fn_AuditLog();

DROP TRIGGER IF EXISTS trg_AuditFeePayments ON FeePayments;
CREATE TRIGGER trg_AuditFeePayments AFTER INSERT OR UPDATE OR DELETE ON FeePayments FOR EACH ROW EXECUTE FUNCTION fn_AuditLog();

-- ==========================================
-- 4. ADVANCED QUERIES (Functions)
-- ==========================================

-- Recursive CTE for Course Prerequisites (Example Placeholder)
-- Assumes a CoursePrerequisites table exists
/*
WITH RECURSIVE CourseChain AS (
    SELECT course_id, prerequisite_id FROM CoursePrerequisites WHERE course_id = 'target_uuid'
    UNION
    SELECT cp.course_id, cp.prerequisite_id FROM CoursePrerequisites cp
    JOIN CourseChain cc ON cp.course_id = cc.prerequisite_id
)
SELECT * FROM CourseChain;
*/

-- Function to calculate GPA based on marks
CREATE OR REPLACE FUNCTION calculate_gp(marks NUMERIC)
RETURNS NUMERIC AS $$
BEGIN
    IF marks >= 85 THEN RETURN 4.0;
    ELSIF marks >= 80 THEN RETURN 3.7;
    ELSIF marks >= 75 THEN RETURN 3.3;
    ELSIF marks >= 70 THEN RETURN 3.0;
    ELSIF marks >= 65 THEN RETURN 2.7;
    ELSIF marks >= 61 THEN RETURN 2.3;
    ELSIF marks >= 58 THEN RETURN 2.0;
    ELSIF marks >= 55 THEN RETURN 1.7;
    ELSIF marks >= 50 THEN RETURN 1.0;
    ELSE RETURN 0.0;
    END IF;
END;
$$ LANGUAGE plpgsql;
