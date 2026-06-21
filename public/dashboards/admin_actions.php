<?php
/**
 * admin_actions.php - High Capacity Admin Handler
 */
session_start();
require_once('../../config/db.php');

header('Content-Type: application/json');

$action = $_POST['action'] ?? '';

if ($action === 'add_user') {
    $role = $_POST['role']; // 'Student' or 'Faculty'
    $name = $_POST['full_name'];
    $email = $_POST['email'];
    $identifier = $_POST['identifier']; // Reg number for student, Designation for faculty
    
    try {
        $pdo->beginTransaction();

        // 1. Create UserAccount with Default Password (Hashed)
        $id_stmt = $pdo->query("SELECT gen_random_uuid()");
        $user_id = $id_stmt->fetchColumn();

        $default_hash = password_hash('Hitec@123', PASSWORD_DEFAULT);
        $stmt = $pdo->prepare("INSERT INTO UserAccounts (user_id, email, role, password) VALUES (?, ?, ?, ?)");
        $stmt->execute([$user_id, $email, $role, $default_hash]);

        // 2. Create Profile
        if ($role === 'Student') {
            $prog_id = $_POST['program_id'];
            $stmt = $pdo->prepare("INSERT INTO Students (user_id, full_name, reg_number, program_id) VALUES (?, ?, ?, ?)");
            $stmt->execute([$user_id, $name, $identifier, $prog_id]);
        } else {
            $dept_id = $_POST['dept_id'];
            $stmt = $pdo->prepare("INSERT INTO Faculty (user_id, full_name, designation, dept_id) VALUES (?, ?, ?, ?)");
            $stmt->execute([$user_id, $name, $identifier, $dept_id]);
        }

        $pdo->commit();
        echo json_encode(['success' => true, 'message' => "$role account created with default password."]);
    } catch (Exception $e) {
        $pdo->rollBack();
        echo json_encode(['success' => false, 'message' => $e->getMessage()]);
    }
}
?>
