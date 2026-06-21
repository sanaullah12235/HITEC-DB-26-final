<?php
/**
 * seed_history.php - Historical Attendance Data Seeder
 * Generates 1 month of logs for 5 core courses.
 */
require_once('../../config/db.php');

// 1. CONFIGURATION AND SESSION HANDLING
session_start();
$student_user_id = $_SESSION['user_id'] ?? null;

if (!$student_user_id) {
    die("Error: Please log in as a Student first, then refresh this page to automatically seed your account history.");
}

$faculty_id = null; // Will be fetched

// Extract Supabase Credentials from .env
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

try {
    // 2. DISCOVER COURSE IDs FOR THE 5 TARGET SUBJECTS
    $target_courses = [
        'CS-301' => 'Database Systems',
        'CS-201' => 'Data Structures',
        'CS-401' => 'Software Engineering',
        'CS-302' => 'Computer Architecture',
        'CS-202' => 'Object Oriented Programming'
    ];
    
    $course_codes = "'" . implode("','", array_keys($target_courses)) . "'";
    $courses = $pdo->query("SELECT course_id, course_code FROM Courses WHERE course_code IN ($course_codes)")->fetchAll(PDO::FETCH_KEY_PAIR);
    
    // Get a valid faculty ID
    $faculty_id = $pdo->query("SELECT user_id FROM UserAccounts WHERE role = 'Faculty' LIMIT 1")->fetchColumn();

    if (!$faculty_id || count($courses) < 5) {
        die("Error: Missing courses or faculty in database. Run your SQL seeder first.");
    }

    $payload = [];
    
    // 3. GENERATE 30-DAY LOGS (Excluding Weekends)
    for ($i = 30; $i >= 0; $i--) {
        $ts = strtotime("-$i days");
        if (date('N', $ts) >= 6) continue; // Skip Sat/Sun
        
        $date = date('Y-m-d', $ts);
        
        foreach ($courses as $c_id => $c_code) {
            $rand = rand(1, 100);
            $status = ($rand <= 85) ? 'Present' : (($rand <= 95) ? 'Absent' : 'Leave');

            $payload[] = [
                'student_id'      => $student_user_id,
                'faculty_id'      => $faculty_id,
                'course_id'       => $c_id,
                'attendance_date' => $date,
                'status'          => $status
            ];
        }
    }

    // 4. BULK INSERT VIA SUPABASE REST API
    $ch = curl_init("$sb_url/rest/v1/attendance");
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($payload));
    curl_setopt($ch, CURLOPT_HTTPHEADER, [
        "apikey: $sb_key",
        "Authorization: Bearer $sb_key",
        "Content-Type: application/json",
        "Prefer: resolution=merge-duplicates"
    ]);

    $response = curl_exec($ch);
    $status_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    if ($status_code == 201 || $status_code == 200) {
        echo "Successfully seeded " . count($payload) . " attendance records for Student: $student_user_id";
    } else {
        echo "Error ($status_code): " . $response;
    }

} catch (Exception $e) {
    die("Seeder Failed: " . $e->getMessage());
}
