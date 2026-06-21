<?php
/**
 * fetch_dashboard_metrics.php - High-Performance Attendance Aggregator
 * Fetches logs and groups them into clean arrays for UI visualization.
 */

// 1. VERIFY SESSION AND CREDENTIALS
$student_user_id = $_SESSION['user_id'] ?? null;
if (!$student_user_id) {
    return []; // Return empty structure safely if unauthenticated
}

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

// 2. FETCH ALL LOGS FOR THIS STUDENT VIA REST API
$ch = curl_init("$sb_url/rest/v1/attendance?student_id=eq.$student_user_id");
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_HTTPHEADER, [
    "apikey: $sb_key",
    "Authorization: Bearer $sb_key",
    "Content-Type: application/json"
]);

$response = curl_exec($ch);
$attendance_logs = json_decode($response, true) ?: [];
curl_close($ch);

// 3. SERVER-SIDE AGGREGATION ENGINE
$attendance_metrics = [];

foreach ($attendance_logs as $log) {
    $c_id = $log['course_id'];
    
    if (!isset($attendance_metrics[$c_id])) {
        $attendance_metrics[$c_id] = [
            'total_conducted' => 0,
            'total_present'   => 0,
            'percentage'      => 0
        ];
    }
    
    // Total conducted calculation
    $attendance_metrics[$c_id]['total_conducted']++;
    
    // Presence check (Count 'Present' or 'Leave' as present sessions)
    if ($log['status'] === 'Present' || $log['status'] === 'Leave') {
        $attendance_metrics[$c_id]['total_present']++;
    }
}

// 4. COMPUTE PERCENTAGES
foreach ($attendance_metrics as $c_id => $data) {
    if ($data['total_conducted'] > 0) {
        $attendance_metrics[$c_id]['percentage'] = round(($data['total_present'] / $data['total_conducted']) * 100);
    }
}

// Returns the $attendance_metrics array to the parent page (e.g., student_router.php)
// Structure: $attendance_metrics[course_id] = ['total_conducted' => X, 'total_present' => Y, 'percentage' => Z]
return $attendance_metrics;
