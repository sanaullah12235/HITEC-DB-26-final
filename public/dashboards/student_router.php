<?php
/**
 * student_router.php - Core routing controller for Student Portal spaces
 */
session_start();

// 1. GATEKEEPER SESSION CHECK
if (!isset($_SESSION['user_id']) || !isset($_SESSION['role'])) {
    session_destroy();
    header("Location: ../index.php?error=auth_required");
    exit;
}

// 2. ROLE AUTHORIZATION CHECK
if (strtolower($_SESSION['role']) !== 'student') {
    header("Location: ../unauthorized.php");
    exit;
}

// 3. PAGE ROUTING CONTROLLER
$page = $_GET['page'] ?? 'dashboard';

switch ($page) {
    case 'dashboard':
    case 'history':
    case 'attendance':
    case 'ledger':
    case 'security':
        // All panels are cleanly built into our unified student view file
        require_once(__DIR__ . '/views/student.php');
        break;

    case 'print_challan':
        require_once(__DIR__ . '/views/print_challan.php');
        break;

    default:
        // Fallback to primary landing context if unknown route
        header("Location: student_router.php?page=dashboard");
        exit;
}