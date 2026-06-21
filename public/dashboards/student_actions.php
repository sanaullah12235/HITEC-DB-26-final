<?php
/**
 * student_actions.php - Secure action processor for async operations
 */
session_start();
require_once('../../config/db.php'); // Adjust path based on your hierarchy

// Ensure output is strictly treated as JSON for the JavaScript fetch API
header('Content-Type: application/json');

// 1. SESSION ALIGNMENT CHECK
$user_id = $_SESSION['user_id'] ?? null;
if (!$user_id || strtolower($_SESSION['role'] ?? '') !== 'student') {
    echo json_encode(['success' => false, 'message' => 'Unauthorized operation rejected.']);
    exit;
}

$action = $_POST['action'] ?? '';

if ($action === 'update_password') {
    $current_pass = $_POST['current_password'] ?? '';
    $new_pass = $_POST['new_password'] ?? '';
    $conf_pass = $_POST['confirm_password'] ?? '';

    // Field integrity verification
    if (empty($current_pass) || empty($new_pass) || empty($conf_pass)) {
        echo json_encode(['success' => false, 'message' => 'All credential fields are required.']);
        exit;
    }

    if ($new_pass !== $conf_pass) {
        echo json_encode(['success' => false, 'message' => 'New password confirmation does not match.']);
        exit;
    }

    try {
        // Fetch current securely hashed credentials matching our Supabase lower-case table
        $stmt = $pdo->prepare("SELECT password FROM useraccounts WHERE user_id = ? LIMIT 1");
        $stmt->execute([$user_id]);
        $user = $stmt->fetch();

        // Verify matches historical record hash
        if (!$user || !password_verify($current_pass, $user['password'])) {
            echo json_encode(['success' => false, 'message' => 'The current password you provided is incorrect.']);
            exit;
        }

        // Apply updated hash chain entry
        $new_hashed_pass = password_hash($new_pass, PASSWORD_DEFAULT);
        $update_stmt = $pdo->prepare("UPDATE useraccounts SET password = ?, password_changed = TRUE WHERE user_id = ?");
        $update_stmt->execute([$new_hashed_pass, $user_id]);

        echo json_encode(['success' => true, 'message' => 'Password changed securely!']);
        exit;

    } catch (PDOException $e) {
        echo json_encode(['success' => false, 'message' => 'System error during execution: ' . $e->getMessage()]);
        exit;
    }
}

// Fallback response for unmapped execution routes
echo json_encode(['success' => false, 'message' => 'Invalid portal action parameter provided.']);
exit;