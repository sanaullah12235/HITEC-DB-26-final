<?php
/**
 * faculty_actions.php - Complete Asynchronous Controller for Faculty Tasks
 * Fixes: Database context variable alignment wrapper on async posts.
 */
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (file_exists('../../config/db.php')) {
    require_once('../../config/db.php');
} else {
    echo json_encode(['success' => false, 'message' => 'Database configuration path mismatch.']);
    exit;
}

// Ensure variable naming alignment across background async threads
if (!isset($pdo) && isset($conn)) {
    $pdo = $conn;
} elseif (!isset($pdo) && isset($db)) {
    $pdo = $db;
}

header('Content-Type: application/json');

$action = $_POST['action'] ?? '';
$user_id = $_SESSION['user_id'] ?? null;

if (!$user_id || !$pdo) {
    echo json_encode(['success' => false, 'message' => 'Session expired or Database driver down.']);
    exit;
}

try {
    switch ($action) {
        case 'submit_attendance':
            $date = $_POST['date'] ?? date('Y-m-d');
            $statuses = $_POST['status'] ?? []; 
            $section_id = $_POST['section_id'] ?? null;

            if (empty($statuses) || !$section_id) {
                echo json_encode(['success' => false, 'message' => 'Incomplete parameters submitted.']);
                break;
            }

            $fac_stmt = $pdo->prepare("SELECT faculty_id FROM faculty WHERE user_id = ?");
            $fac_stmt->execute([$user_id]);
            $faculty_id = $fac_stmt->fetchColumn();

            if (!$faculty_id) {
                echo json_encode(['success' => false, 'message' => 'Faculty identity context missing.']);
                break;
            }

            $config = [];
            $envPath = __DIR__ . '/../../.env';
            if (file_exists($envPath)) {
                $lines = file($envPath, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
                foreach ($lines as $line) {
                    $parts = explode('=', $line, 2);
                    if (count($parts) === 2) $config[trim($parts[0])] = trim($parts[1]);
                }
            }
            $sb_url = rtrim($config['SUPABASE_API_URL'] ?? '', '/');
            $sb_key = $config['SUPABASE_ANON_KEY'] ?? '';

            $pdo->beginTransaction();
            
            $stmt = $pdo->prepare("
                INSERT INTO attendance (attendance_id, student_id, faculty_id, course_id, attendance_date, status) 
                VALUES (gen_random_uuid(), ?, ?, ?, ?, ?) 
                ON CONFLICT (student_id, course_id, attendance_date) DO UPDATE SET status = EXCLUDED.status
            ");
            
            $supabase_payload = [];

            foreach ($statuses as $enrollment_id => $status) {
                $meta_stmt = $pdo->prepare("
                    SELECT e.student_id, s.course_id 
                    FROM enrollments e
                    JOIN sections s ON e.section_id = s.section_id
                    WHERE e.enrollment_id = ?
                ");
                $meta_stmt->execute([$enrollment_id]); 
                $meta_row = $meta_stmt->fetch();

                if ($meta_row) {
                    $student_id = $meta_row['student_id'];
                    $course_id = $meta_row['course_id'];
                    $full_status_text = ($status === 'Absent' || $status === 'A') ? 'Absent' : (($status === 'Leave' || $status === 'L') ? 'Leave' : 'Present');

                    $stmt->execute([$student_id, $faculty_id, $course_id, $date, $full_status_text]);

                    $supabase_payload[] = [
                        'student_id'      => $student_id,
                        'course_id'       => $course_id,
                        'faculty_id'      => $faculty_id,
                        'attendance_date' => $date,
                        'status'          => $full_status_text
                    ];
                }
            }
            
            if (!empty($sb_url) && !empty($sb_key) && !empty($supabase_payload)) {
                $ch = curl_init("$sb_url/rest/v1/attendance");
                curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
                curl_setopt($ch, CURLOPT_POST, true);
                curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($supabase_payload));
                curl_setopt($ch, CURLOPT_HTTPHEADER, [
                    "apikey: $sb_key",
                    "Authorization: Bearer $sb_key",
                    "Content-Type: application/json",
                    "Prefer: resolution=merge-duplicates"
                ]);
                curl_exec($ch);
                curl_close($ch);
            }
            
            $pdo->commit();
            echo json_encode(['success' => true, 'message' => 'Attendance synchronized successfully!']);
            break;

        case 'update_grade':
            $eid = $_POST['enrollment_id'] ?? null;
            $col = $_POST['column'] ?? '';
            $val = floatval($_POST['value'] ?? 0);

            if (!$eid) {
                echo json_encode(['success' => false, 'message' => 'Enrollment reference scope missing.']);
                break;
            }

            $check_stmt = $pdo->prepare("SELECT is_frozen FROM grades WHERE enrollment_id = ?");
            $check_stmt->execute([$eid]);
            $is_frozen = $check_stmt->fetchColumn();

            if ($is_frozen) {
                echo json_encode(['success' => false, 'message' => 'This grade record is frozen and cannot be edited.']);
                break;
            }

            $allowed_cols = ['quiz_1', 'quiz_2', 'assignment_1', 'midterm_marks', 'final_exam'];
            if (!in_array($col, $allowed_cols) || $val < 0 || $val > 100) {
                echo json_encode(['success' => false, 'message' => 'Invalid parameters or value bounds out of range.']);
                break;
            }

            $stmt = $pdo->prepare("UPDATE grades SET $col = ? WHERE enrollment_id = ?");
            $stmt->execute([$val, $eid]);

            $stmt = $pdo->prepare("SELECT quiz_1, quiz_2, assignment_1, midterm_marks, final_exam FROM grades WHERE enrollment_id = ?");
            $stmt->execute([$eid]);
            $g = $stmt->fetch();

            $total = ($g['quiz_1'] * 0.1) + ($g['quiz_2'] * 0.1) + ($g['assignment_1'] * 0.1) + ($g['midterm_marks'] * 0.3) + ($g['final_exam'] * 0.4);
            
            if ($total == 0) {
                $letter = '-';
                $gp = 0.0;
            } else {
                if ($total >= 85) { $gp = 4.0; $letter = 'A'; }
                elseif ($total >= 80) { $gp = 3.7; $letter = 'A-'; }
                elseif ($total >= 75) { $gp = 3.3; $letter = 'B+'; }
                elseif ($total >= 70) { $gp = 3.0; $letter = 'B'; }
                elseif ($total >= 65) { $gp = 2.7; $letter = 'C+'; }
                elseif ($total >= 60) { $gp = 2.3; $letter = 'C'; }
                elseif ($total >= 50) { $gp = 2.0; $letter = 'D'; }
                else { $gp = 0.0; $letter = 'F'; }
            }

            $stmt = $pdo->prepare("UPDATE grades SET absolute_marks = ?, grade_point = ?, letter_grade = ? WHERE enrollment_id = ?");
            $stmt->execute([$total, $gp, $letter, $eid]);

            echo json_encode([
                'success' => true, 
                'new_total' => round($total, 2),
                'new_letter' => $letter
            ]);
            break;

        case 'toggle_freeze':
            $section_id = $_POST['section_id'] ?? null;
            $freeze_status = intval($_POST['freeze_status'] ?? 0);

            if (!$section_id) {
                echo json_encode(['success' => false, 'message' => 'Section scope parameters missing.']);
                break;
            }

            $stmt = $pdo->prepare("
                UPDATE grades 
                SET is_frozen = ? 
                WHERE enrollment_id IN (SELECT enrollment_id FROM enrollments WHERE section_id = ?)
            ");
            $stmt->execute([$freeze_status, $section_id]);

            $msg = $freeze_status ? 'Results successfully frozen across the section.' : 'Grades unfrozen successfully.';
            echo json_encode(['success' => true, 'message' => $msg]);
            break;

        case 'update_password':
            $pass = $_POST['new_password'] ?? '';
            if (strlen($pass) < 6) {
                echo json_encode(['success' => false, 'message' => 'Password must be at least 6 characters long.']);
                break;
            }
            $stmt = $pdo->prepare("UPDATE useraccounts SET password = ?, password_changed = TRUE WHERE user_id = ?");
            $stmt->execute([$pass, $user_id]);
            echo json_encode(['success' => true, 'message' => 'Credentials updated successfully.']);
            break;

        default:
            echo json_encode(['success' => false, 'message' => 'Operational endpoint action unhandled.']);
            break;
    }
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => 'Exception Fault: ' . $e->getMessage()]);
}