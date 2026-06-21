-- HiSUP Financial Data Fix (REVISED)
-- Matches current FeePayments schema (no receipt_number)

DO $$
DECLARE
    v_student RECORD;
    v_paid NUMERIC;
    v_balance NUMERIC;
    v_counter INT := 1;
BEGIN
    -- 1. CLEANUP existing records
    TRUNCATE FeePayments CASCADE;

    -- 2. LOOP through all students and generate realistic ledger entries
    FOR v_student IN SELECT student_id FROM Students LOOP
        
        -- Logic: Mix of full and partial payments
        IF (v_counter % 4 = 0) THEN
            v_paid := 45000;
            v_balance := 40000;
        ELSE
            v_paid := 85000;
            v_balance := 0;
        END IF;

        INSERT INTO FeePayments (
            payment_id, 
            student_id, 
            amount_paid, 
            balance_amount, 
            payment_date
        ) VALUES (
            gen_random_uuid(),
            v_student.student_id,
            v_paid,
            v_balance,
            CURRENT_DATE - (v_counter % 30 || ' days')::interval
        );

        v_counter := v_counter + 1;
    END LOOP;
END $$;
