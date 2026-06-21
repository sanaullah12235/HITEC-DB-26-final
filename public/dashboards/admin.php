<?php
/**
 * student_management.php / admin.php - Comprehensive Registry Operations View
 */
session_start();
require_once('../../config/db.php');

// Track page anomalies & successes safely
$db_error = null;
$db_success = null;
$studentsList = [];
$programs = [];
$departments = []; // Added for dynamic faculty department registration selection
$totalDatabaseRecords = 0;

try {
    // 1. Instantly pull total live count from the database schema context
    $totalDatabaseRecords = $pdo->query("SELECT COUNT(*) FROM students")->fetchColumn();

    // 2. Fetch all available Academic Programs for potential input assignment operations
    $progStmt = $pdo->query("SELECT program_id, program_name FROM programs ORDER BY program_name ASC");
    if ($progStmt) {
        $programs = $progStmt->fetchAll(PDO::FETCH_ASSOC);
    }

    // Fetch all functional University Departments for deployment into the Faculty registration sequence
    $deptStmt = $pdo->query("SELECT dept_id, dept_name FROM departments ORDER BY dept_name ASC");
    if ($deptStmt) {
        $departments = $deptStmt->fetchAll(PDO::FETCH_ASSOC);
    }

    // 3. Robust Retrieval Query mapping Student profiles to their respective program tracks
    // and aggregating exact course enrollment loads from the schema relationships
    $stmt = $pdo->query("
        SELECT 
            s.student_id,
            s.reg_number,
            s.full_name,
            s.current_semester,
            p.program_name,
            COUNT(e.enrollment_id) as course_load
        FROM students s
        LEFT JOIN programs p ON s.program_id = p.program_id
        LEFT JOIN enrollments e ON s.student_id = e.student_id
        GROUP BY s.student_id, s.reg_number, s.full_name, s.current_semester, p.program_name
        ORDER BY s.reg_number ASC
    ");

    if ($stmt) {
        $studentsList = $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

} catch (PDOException $e) {
    $db_error = $e->getMessage();
}

// 4. Input pipeline to add fresh entry targets into the structural relational setup
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    if ($_POST['action'] === 'register_student') {
        try {
            $full_name = trim($_POST['full_name']);
            $reg_number = trim($_POST['reg_number']);
            $program_id = trim($_POST['program_id']);
            $current_semester = isset($_POST['current_semester']) ? intval($_POST['current_semester']) : 1;

            // Verify registration number uniqueness explicitly before allowing database insertion
            $checkStmt = $pdo->prepare("SELECT COUNT(*) FROM students WHERE reg_number = :reg_number");
            $checkStmt->execute([':reg_number' => $reg_number]);
            
            if ($checkStmt->fetchColumn() > 0) {
                $db_error = "Registration Number '$reg_number' is already assigned to another student profile.";
            } else {
                $insertStmt = $pdo->prepare("
                    INSERT INTO students (full_name, reg_number, program_id, current_semester) 
                    VALUES (:full_name, :reg_number, :program_id, :current_semester)
                ");
                $insertStmt->execute([
                    ':full_name' => $full_name,
                    ':reg_number' => $reg_number,
                    ':program_id' => $program_id,
                    ':current_semester' => $current_semester
                ]);

                $_SESSION['msg_flash'] = "Student registry configuration appended seamlessly.";
                header("Location: " . $_SERVER['PHP_SELF']);
                exit();
            }
        } catch (PDOException $e) {
            $db_error = "Database constraint conflict: " . $e->getMessage();
        }
    }
    
    // Core Pipeline Extension: Asynchronously catch requests attempting to dispatch new Faculty configurations
    if ($_POST['action'] === 'register_faculty') {
        try {
            $full_name = trim($_POST['faculty_name']);
            $email = trim($_POST['faculty_email']);
            $dept_id = trim($_POST['dept_id']);
            $designation = trim($_POST['designation']);
            
            // Standard fallback token validation - hashes default password to match standard application workflow logic
            $default_password = password_hash("Hitec@123", PASSWORD_BCRYPT);

            // Verify if user email string conflicts with standard structural profiles inside database space
            $checkEmail = $pdo->prepare("SELECT COUNT(*) FROM useraccounts WHERE email = :email");
            $checkEmail->execute([':email' => $email]);

            if ($checkEmail->fetchColumn() > 0) {
                $db_error = "Account Profile Creation Terminated: The email address '$email' is already registered.";
            } else {
                $pdo->beginTransaction();

                // FIXED: Generate the unique ID on the application level to bypass lastval sequence definitions completely
                $generatedUserId = bin2hex(random_bytes(16)); 

                // Build authentic login infrastructure account profile mapping
                $userStmt = $pdo->prepare("
                    INSERT INTO useraccounts (user_id, email, password, role, password_changed, is_active) 
                    VALUES (:user_id, :email, :password, 'Faculty', false, true)
                ");
                $userStmt->execute([
                    ':user_id' => $generatedUserId,
                    ':email' => $email,
                    ':password' => $default_password
                ]);

                // Build relational secondary parameters targeting specific faculty department entities
                $facultyStmt = $pdo->prepare("
                    INSERT INTO faculty (user_id, dept_id, full_name, designation) 
                    VALUES (:user_id, :dept_id, :full_name, :designation)
                ");
                $facultyStmt->execute([
                    ':user_id' => $generatedUserId,
                    ':dept_id' => $dept_id,
                    ':full_name' => $full_name,
                    ':designation' => $designation
                ]);

                $pdo->commit();
                $_SESSION['msg_flash'] = "Faculty configuration registry profile created flawlessly.";
                header("Location: " . $_SERVER['PHP_SELF']);
                exit();
            }
        } catch (PDOException $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            $db_error = "Transactional infrastructure deployment fault: " . $e->getMessage();
        }
    }

    // Core Pipeline Extension: Process Department Addition
    if ($_POST['action'] === 'register_department') {
        try {
            $dept_name = trim($_POST['dept_name']);
            $dept_code = strtoupper(trim($_POST['dept_code']));

            $checkDept = $pdo->prepare("SELECT COUNT(*) FROM departments WHERE dept_code = :dept_code");
            $checkDept->execute([':dept_code' => $dept_code]);

            if ($checkDept->fetchColumn() > 0) {
                $db_error = "Department profile creation terminated: Code '$dept_code' is already assigned.";
            } else {
                $generatedDeptId = bin2hex(random_bytes(16));
                $insertDept = $pdo->prepare("
                    INSERT INTO departments (dept_id, dept_name, dept_code) 
                    VALUES (:dept_id, :dept_name, :dept_code)
                ");
                $insertDept->execute([
                    ':dept_id' => $generatedDeptId,
                    ':dept_name' => $dept_name,
                    ':dept_code' => $dept_code
                ]);

                $_SESSION['msg_flash'] = "Department structural profile added successfully.";
                header("Location: " . $_SERVER['PHP_SELF']);
                exit();
            }
        } catch (PDOException $e) {
            $db_error = "Database execution fault: " . $e->getMessage();
        }
    }
}

if (isset($_SESSION['msg_flash'])) {
    $db_success = $_SESSION['msg_flash'];
    unset($_SESSION['msg_flash']);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Student Management | HiSUP</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        .top-nav-search {
            padding: 0.5rem 1rem;
            border: 1px solid #cbd5e0;
            border-radius: 20px;
            font-size: 0.85rem;
            width: 250px;
            outline: none;
        }
        .management-container-box {
            background: white;
            border-radius: 12px;
            padding: 2rem;
            box-shadow: 0 4px 6px rgba(0,0,0,0.02);
            margin-top: 1.5rem;
        }
        .header-action-row {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 1.5rem;
        }
        .search-inner-box {
            padding: 0.4rem 0.8rem;
            border: 1px solid #edf2f7;
            border-radius: 6px;
            font-size: 0.85rem;
        }
        .eye-action-trigger {
            background: none;
            border: none;
            cursor: pointer;
            color: #4a5568;
            padding: 0.25rem;
        }
        .eye-action-trigger:hover {
            color: #1a365d;
        }
    </style>
</head>
<body>
    <div class="app-container">
        <aside class="sidebar">
            <div class="sidebar-header">
                <h2>Hi<span>SUP</span></h2>
                <small>Elite Control Hub</small>
            </div>
            <nav class="sidebar-menu">
                <a href="#" class="menu-item" onclick="switchManagementView('overview', this)"><i class="fas fa-chart-line"></i> <span>Overview</span></a>
                <a href="#" class="menu-item active" onclick="switchManagementView('students', this)"><i class="fas fa-user-graduate"></i> <span>Students</span></a>
                <a href="#" class="menu-item" onclick="switchManagementView('faculty', this)"><i class="fas fa-chalkboard-teacher"></i> <span>Faculty</span></a>
                <a href="#" class="menu-item" onclick="switchManagementView('departments', this)"><i class="fas fa-university"></i> <span>Departments</span></a>
                <a href="#" class="menu-item" onclick="switchManagementView('courses', this)"><i class="fas fa-book"></i> <span>Courses</span></a>
                <a href="#" class="menu-item" onclick="switchManagementView('bulk', this)"><i class="fas fa-file-import"></i> <span>Bulk Actions</span></a>
            </nav>
            <div class="sidebar-footer">
                <a href="../index.php" class="menu-item" style="color: #feb2b2;"><i class="fas fa-sign-out-alt"></i> <span>Sign Out</span></a>
            </div>
        </aside>

        <main class="main-content">
            <header class="header">
                <div>
                    <h1>System Dashboard</h1>
                    <p>Analytical overview of HITEC Smart University</p>
                </div>
                <div style="display: flex; align-items: center; gap: 1.5rem;">
                    <div style="position: relative;">
                        <i class="fas fa-search" style="position: absolute; right: 12px; top: 10px; color: #a0aec0;"></i>
                        <input type="text" id="topNavFilter" onkeyup="executeGlobalRegistryFilter()" placeholder="BCS-26-555" class="top-nav-search">
                    </div>
                    <div class="user-profile">
                        <span>Administrator</span>
                        <img src="https://ui-avatars.com/api/?name=Admin&background=1a365d&color=fff" alt="Admin" style="width: 35px; border-radius: 50%;">
                    </div>
                </div>
            </header>

            <?php if ($db_error): ?>
                <div style="background: #fff5f5; color: #c53030; padding: 1rem; margin-top:1rem; border-radius: 8px; border-left: 5px solid #e53e3e;">
                    <strong>Notice:</strong> <?= htmlspecialchars($db_error) ?>
                </div>
            <?php endif; ?>
            <?php if ($db_success): ?>
                <div style="background: #f0fff4; color: #22543d; padding: 1rem; margin-top:1rem; border-radius: 8px; border-left: 5px solid #38a169;">
                    <strong>Success:</strong> <?= htmlspecialchars($db_success) ?>
                </div>
            <?php endif; ?>

            <div class="management-container-box" id="workspaceMainDisplayContainer">
                <div class="header-action-row">
                    <h2 id="dynamicSectionHeading">Student Management</h2>
                    <div id="dynamicActionControls" style="display: flex; gap: 1rem; align-items: center;">
                        <input type="text" id="tableInlineFilter" onkeyup="executeInlineTableSearch()" placeholder="Search students..." class="search-inner-box">
                        <button class="btn btn-primary" onclick="triggerAddRegistryModal()" style="padding: 0.5rem 1rem; font-size: 0.85rem; border-radius: 6px; background: #1a365d; color: white; border: none; cursor: pointer;">
                            <i class="fas fa-plus"></i> Add Student
                        </button>
                    </div>
                </div>

                <div id="tableWrapperViewport" style="max-height: 600px; overflow-y: auto;">
                    <table id="registryInteractiveTable">
                        <thead>
                            <tr>
                                <th>REG #</th>
                                <th>FULL NAME</th>
                                <th>PROGRAM</th>
                                <th>LOAD</th>
                                <th style="text-align: center;">ACTIONS</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (!empty($studentsList)): foreach ($studentsList as $row): ?>
                            <tr class="registry-row-record">
                                <td class="target-reg-cell" style="font-weight: 700; color: #2d3748;"><?= htmlspecialchars($row['reg_number'] ?? '') ?></td>
                                <td class="target-name-cell"><?= htmlspecialchars($row['full_name'] ?? '') ?></td>
                                <td><?= htmlspecialchars($row['program_name'] ?? 'Unassigned Track') ?></td>
                                <td>
                                    <span class="badge" style="background: #e6fffa; color: #234e52; font-weight: 600; padding: 0.25rem 0.7rem; border-radius: 12px;">
                                        <?= htmlspecialchars($row['course_load']) ?> Courses
                                    </span>
                                </td>
                                <td style="text-align: center;">
                                    <button type="button" class="eye-action-trigger" 
                                            onclick="launchInspectionProfile('<?= addslashes(htmlspecialchars($row['full_name'])) ?>', '<?= addslashes(htmlspecialchars($row['reg_number'])) ?>', '<?= addslashes(htmlspecialchars($row['program_name'] ?? 'General')) ?>', '<?= $row['current_semester'] ?? 1 ?>', '<?= $row['course_load'] ?>')">
                                        <i class="fas fa-eye"></i>
                                    </button>
                                </td>
                            </tr>
                            <?php endforeach; else: ?>
                            <tr><td colspan="5" style="text-align: center; padding: 3rem; color: #a0aec0;">No database matches found.</td></tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>

                <div style="margin-top: 1.5rem; font-size: 0.85rem; color: #718096;" id="recordCounterSummaryLabel">
                    Showing first <?= count($studentsList) ?> of <?= $totalDatabaseRecords ?> records.
                </div>
            </div>
        </main>
    </div>

    <div id="profileInspectionModal" style="display: none; position: fixed; z-index: 99999; left: 0; top: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.4); align-items: center; justify-content: center; font-family: sans-serif;">
        <div style="background: white; width: 440px; padding: 2rem; border-radius: 12px; box-shadow: 0 10px 25px rgba(0,0,0,0.15);">
            <div style="display: flex; justify-content: space-between; align-items: center; border-bottom: 1px solid #edf2f7; padding-bottom: 1rem; margin-bottom: 1.5rem;">
                <h3 style="margin: 0; color: #1a365d; font-size: 1.25rem;"><i class="fas fa-user-circle"></i> Student Profile File</h3>
                <i class="fas fa-times" onclick="dismissInspectionModal()" style="cursor: pointer; color: #a0aec0;"></i>
            </div>
            <div style="display: flex; flex-direction: column; gap: 1.25rem;">
                <div>
                    <label style="font-size: 0.75rem; color: #718096; font-weight: 600; text-transform: uppercase;">Full Identity Name</label>
                    <div id="viewNameValue" style="font-size: 1.1rem; font-weight: 700; color: #2d3748; margin-top: 0.2rem;">-</div>
                </div>
                <div>
                    <label style="font-size: 0.75rem; color: #718096; font-weight: 600; text-transform: uppercase;">University Registration Code</label>
                    <div style="margin-top: 0.2rem;"><span id="viewRegValue" style="font-family: monospace; background: #edf2f7; padding: 0.25rem 0.6rem; border-radius: 4px; color: #2b6cb0; font-weight: 600;">-</span></div>
                </div>
                <div>
                    <label style="font-size: 0.75rem; color: #718096; font-weight: 600; text-transform: uppercase;">Enrolled Program Path</label>
                    <div id="viewProgramValue" style="font-size: 0.95rem; color: #4a5568; margin-top: 0.2rem;">-</div>
                </div>
                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1rem;">
                    <div>
                        <label style="font-size: 0.75rem; color: #718096; font-weight: 600; text-transform: uppercase;">Current Semester</label>
                        <div id="viewSemesterValue" style="font-size: 0.95rem; color: #4a5568; font-weight: 600; margin-top: 0.2rem;">-</div>
                    </div>
                    <div>
                        <label style="font-size: 0.75rem; color: #718096; font-weight: 600; text-transform: uppercase;">Active Course Count</label>
                        <div id="viewLoadValue" style="font-size: 0.95rem; color: #234e52; font-weight: 600; margin-top: 0.2rem;">-</div>
                    </div>
                </div>
            </div>
            <div style="margin-top: 2rem; display: flex; justify-content: flex-end;">
                <button type="button" onclick="dismissInspectionModal()" style="background: #1a365d; color: white; border: none; padding: 0.6rem 1.5rem; border-radius: 6px; cursor: pointer; font-weight: 500;">Close View</button>
            </div>
        </div>
    </div>

    <div id="addRegistryModal" style="display: none; position: fixed; z-index: 9999; left: 0; top: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.4); align-items: center; justify-content: center; font-family: sans-serif;">
        <div style="background: white; width: 400px; padding: 2rem; border-radius: 12px;">
            <h3 style="margin-top: 0; margin-bottom: 1.5rem; color: #1a365d;">Register New Student</h3>
            <form method="POST" action="">
                <input type="hidden" name="action" value="register_student">
                <div style="margin-bottom: 1rem;">
                    <label style="display: block; font-size: 0.85rem; font-weight: 600; margin-bottom: 0.4rem;">Full Name *</label>
                    <input type="text" name="full_name" required style="width: 100%; padding: 0.55rem; border: 1px solid #cbd5e0; border-radius: 6px; box-sizing: border-box;">
                </div>
                <div style="margin-bottom: 1rem;">
                    <label style="display: block; font-size: 0.85rem; font-weight: 600; margin-bottom: 0.4rem;">Registration Number *</label>
                    <input type="text" name="reg_number" required placeholder="e.g. BCS-26-060" style="width: 100%; padding: 0.55rem; border: 1px solid #cbd5e0; border-radius: 6px; box-sizing: border-box;">
                </div>
                <div style="margin-bottom: 1rem;">
                    <label style="display: block; font-size: 0.85rem; font-weight: 600; margin-bottom: 0.4rem;">Program Assignment *</label>
                    <select name="program_id" required style="width: 100%; padding: 0.55rem; border: 1px solid #cbd5e0; border-radius: 6px; background: white; box-sizing: border-box;">
                        <option value="" disabled selected>-- Select Program Route --</option>
                        <?php foreach ($programs as $p): ?>
                            <option value="<?= htmlspecialchars($p['program_id']) ?>"><?= htmlspecialchars($p['program_name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div style="margin-bottom: 1.5rem;">
                    <label style="display: block; font-size: 0.85rem; font-weight: 600; margin-bottom: 0.4rem;">Current Semester No.</label>
                    <input type="number" name="current_semester" value="1" min="1" max="8" style="width: 100%; padding: 0.55rem; border: 1px solid #cbd5e0; border-radius: 6px; box-sizing: border-box;">
                </div>
                <div style="display: flex; justify-content: flex-end; gap: 1rem;">
                    <button type="button" onclick="dismissAddRegistryModal()" style="background: #e2e8f0; border: none; padding: 0.6rem 1.2rem; border-radius: 6px; cursor: pointer;">Cancel</button>
                    <button type="submit" style="background: #1a365d; color: white; border: none; padding: 0.6rem 1.2rem; border-radius: 6px; cursor: pointer;">Save Record</button>
                </div>
            </form>
        </div>
    </div>

    <div id="addFacultyRegistryModal" style="display: none; position: fixed; z-index: 9999; left: 0; top: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.4); align-items: center; justify-content: center; font-family: sans-serif;">
        <div style="background: white; width: 400px; padding: 2rem; border-radius: 12px;">
            <h3 style="margin-top: 0; margin-bottom: 1.5rem; color: #1a365d;">Register New Faculty Member</h3>
            <form method="POST" action="">
                <input type="hidden" name="action" value="register_faculty">
                <div style="margin-bottom: 1rem;">
                    <label style="display: block; font-size: 0.85rem; font-weight: 600; margin-bottom: 0.4rem;">Full Name *</label>
                    <input type="text" name="faculty_name" required style="width: 100%; padding: 0.55rem; border: 1px solid #cbd5e0; border-radius: 6px; box-sizing: border-box;">
                </div>
                <div style="margin-bottom: 1rem;">
                    <label style="display: block; font-size: 0.85rem; font-weight: 600; margin-bottom: 0.4rem;">Official Email Address *</label>
                    <input type="email" name="faculty_email" required placeholder="e.g. name@hitec.edu.pk" style="width: 100%; padding: 0.55rem; border: 1px solid #cbd5e0; border-radius: 6px; box-sizing: border-box;">
                </div>
                <div style="margin-bottom: 1rem;">
                    <label style="display: block; font-size: 0.85rem; font-weight: 600; margin-bottom: 0.4rem;">Department Assignment *</label>
                    <select name="dept_id" required style="width: 100%; padding: 0.55rem; border: 1px solid #cbd5e0; border-radius: 6px; background: white; box-sizing: border-box;">
                        <option value="" disabled selected>-- Select Department Track --</option>
                        <?php foreach ($departments as $d): ?>
                            <option value="<?= htmlspecialchars($d['dept_id']) ?>"><?= htmlspecialchars($d['dept_name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div style="margin-bottom: 1.5rem;">
                    <label style="display: block; font-size: 0.85rem; font-weight: 600; margin-bottom: 0.4rem;">Academic Designation *</label>
                    <select name="designation" required style="width: 100%; padding: 0.55rem; border: 1px solid #cbd5e0; border-radius: 6px; background: white; box-sizing: border-box;">
                        <option value="Professor">Professor</option>
                        <option value="Associate Professor">Associate Professor</option>
                        <option value="Assistant Professor">Assistant Professor</option>
                        <option value="Lecturer" selected>Lecturer</option>
                        <option value="Lab Instructor">Lab Instructor</option>
                    </select>
                </div>
                <div style="display: flex; justify-content: flex-end; gap: 1rem;">
                    <button type="button" onclick="dismissFacultyRegistryModal()" style="background: #e2e8f0; border: none; padding: 0.6rem 1.2rem; border-radius: 6px; cursor: pointer;">Cancel</button>
                    <button type="submit" style="background: #1a365d; color: white; border: none; padding: 0.6rem 1.2rem; border-radius: 6px; cursor: pointer;">Save Faculty</button>
                </div>
            </form>
        </div>
    </div>

    <div id="addDeptRegistryModal" style="display: none; position: fixed; z-index: 9999; left: 0; top: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.4); align-items: center; justify-content: center; font-family: sans-serif;">
        <div style="background: white; width: 400px; padding: 2rem; border-radius: 12px;">
            <h3 style="margin-top: 0; margin-bottom: 1.5rem; color: #1a365d;">Register New Department</h3>
            <form method="POST" action="">
                <input type="hidden" name="action" value="register_department">
                <div style="margin-bottom: 1rem;">
                    <label style="display: block; font-size: 0.85rem; font-weight: 600; margin-bottom: 0.4rem;">Department Name *</label>
                    <input type="text" name="dept_name" required placeholder="e.g. Mechanical Engineering" style="width: 100%; padding: 0.55rem; border: 1px solid #cbd5e0; border-radius: 6px; box-sizing: border-box;">
                </div>
                <div style="margin-bottom: 1.5rem;">
                    <label style="display: block; font-size: 0.85rem; font-weight: 600; margin-bottom: 0.4rem;">Department Code *</label>
                    <input type="text" name="dept_code" required placeholder="e.g. ME" style="width: 100%; padding: 0.55rem; border: 1px solid #cbd5e0; border-radius: 6px; box-sizing: border-box;">
                </div>
                <div style="display: flex; justify-content: flex-end; gap: 1rem;">
                    <button type="button" onclick="dismissDeptRegistryModal()" style="background: #e2e8f0; border: none; padding: 0.6rem 1.2rem; border-radius: 6px; cursor: pointer;">Cancel</button>
                    <button type="submit" style="background: #1a365d; color: white; border: none; padding: 0.6rem 1.2rem; border-radius: 6px; cursor: pointer;">Save Department</button>
                </div>
            </form>
        </div>
    </div>

    <div id="addCourseRegistryModal" style="display: none; position: fixed; z-index: 9999; left: 0; top: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.4); align-items: center; justify-content: center; font-family: sans-serif;">
        <div style="background: white; width: 400px; padding: 2rem; border-radius: 12px;">
            <h3 style="margin-top: 0; margin-bottom: 1.5rem; color: #1a365d;">Create New Course Mapping</h3>
            <form method="POST" action="admin_router.php?render=courses">
                <input type="hidden" name="action" value="add_course">
                <div style="margin-bottom: 1rem;">
                    <label style="display: block; font-size: 0.85rem; font-weight: 600; margin-bottom: 0.4rem;">Course Code *</label>
                    <input type="text" name="course_code" required placeholder="e.g. CS-201" style="width: 100%; padding: 0.55rem; border: 1px solid #cbd5e0; border-radius: 6px; box-sizing: border-box;">
                </div>
                <div style="margin-bottom: 1rem;">
                    <label style="display: block; font-size: 0.85rem; font-weight: 600; margin-bottom: 0.4rem;">Course Title *</label>
                    <input type="text" name="course_title" required placeholder="e.g. Data Structures" style="width: 100%; padding: 0.55rem; border: 1px solid #cbd5e0; border-radius: 6px; box-sizing: border-box;">
                </div>
                <div style="margin-bottom: 1rem;">
                    <label style="display: block; font-size: 0.85rem; font-weight: 600; margin-bottom: 0.4rem;">Section Identifier *</label>
                    <input type="text" name="section_name" required placeholder="e.g. A" style="width: 100%; padding: 0.55rem; border: 1px solid #cbd5e0; border-radius: 6px; box-sizing: border-box;">
                </div>
                <div style="margin-bottom: 1.5rem;">
                    <label style="display: block; font-size: 0.85rem; font-weight: 600; margin-bottom: 0.4rem;">Assign Instructor (Optional)</label>
                    <select name="faculty_id" style="width: 100%; padding: 0.55rem; border: 1px solid #cbd5e0; border-radius: 6px; background: white; box-sizing: border-box;">
                        <option value="">-- Leave Unassigned --</option>
                        <?php
                        // Dynamically look up active instructors inside current global context inside the view safely
                        $facLookup = $pdo->query("SELECT faculty_id, full_name FROM faculty ORDER BY full_name ASC");
                        if ($facLookup) {
                            foreach($facLookup->fetchAll(PDO::FETCH_ASSOC) as $facRow) {
                                echo "<option value=\"".htmlspecialchars($facRow['faculty_id'])."\">".htmlspecialchars($facRow['full_name'])."</option>";
                            }
                        }
                        ?>
                    </select>
                </div>
                <div style="display: flex; justify-content: flex-end; gap: 1rem;">
                    <button type="button" onclick="dismissCourseRegistryModal()" style="background: #e2e8f0; border: none; padding: 0.6rem 1.2rem; border-radius: 6px; cursor: pointer;">Cancel</button>
                    <button type="submit" style="background: #1a365d; color: white; border: none; padding: 0.6rem 1.2rem; border-radius: 6px; cursor: pointer;">Save Course</button>
                </div>
            </form>
        </div>
    </div>

    <script>
    function switchManagementView(targetSection, clickedMenuLink) {
        // Toggle side menu button states cleanly
        document.querySelectorAll('.sidebar-menu .menu-item').forEach(item => {
            item.classList.remove('active');
        });
        if (clickedMenuLink) {
            clickedMenuLink.classList.add('active');
        }

        const containerBox = document.getElementById('workspaceMainDisplayContainer');

        if (targetSection === 'students') {
            // Restore local data grid context perfectly by reloading
            window.location.reload();
            return;
        }

        // Show a standard animated interface loader to indicate a dynamic network call
        containerBox.innerHTML = `
            <div style="text-align: center; padding: 6rem; color: #718096;">
                <i class="fas fa-circle-notch fa-spin fa-2x" style="margin-bottom: 1rem; color: #1a365d;"></i>
                <p style="font-size: 0.9rem; font-weight: 500;">Retrieving institutional datasets...</p>
            </div>`;

        // Asynchronously request data fragment from router
        fetch(`admin_router.php?render=${targetSection}`)
            .then(res => {
                if (!res.ok) throw new Error("Server transmission error.");
                return res.text();
            })
            .then(htmlContent => {
                containerBox.innerHTML = htmlContent;
                
                // Intercept and bind dynamic button actions instantly for injected AJAX templates
                bindDynamicActionIntercepts(targetSection);
            })
            .catch(error => {
                containerBox.innerHTML = `
                    <div style="text-align: center; padding: 5rem; color: #e53e3e;">
                        <i class="fas fa-exclamation-circle fa-2x" style="margin-bottom: 1rem;"></i>
                        <h3>System Load Error</h3>
                        <p style="font-size: 0.85rem; color: #718096;">${error.message}</p>
                    </div>`;
            });
    }

    // Extensible Binding Engine: Overrides asynchronous action triggers without hardcoding variations inside specific dashboard components
    function bindDynamicActionIntercepts(section) {
        if (section === 'faculty') {
            const addFacultyBtn = document.querySelector('#workspaceMainDisplayContainer .btn-primary, #workspaceMainDisplayContainer button[onclick*="Faculty"]');
            if (addFacultyBtn) {
                addFacultyBtn.removeAttribute('onclick');
                addFacultyBtn.addEventListener('click', function(e) {
                    e.preventDefault();
                    triggerFacultyRegistryModal();
                });
            }
        }

        // INTERCEPTOR ADDED: Intercepts the "Add Dept" trigger inside the dynamically injected departments view template cleanly
        if (section === 'departments') {
            const addDeptBtn = document.querySelector('#workspaceMainDisplayContainer .btn-primary, #workspaceMainDisplayContainer button[onclick*="Dept"]');
            if (addDeptBtn) {
                addDeptBtn.removeAttribute('onclick');
                addDeptBtn.addEventListener('click', function(e) {
                    e.preventDefault();
                    triggerDeptRegistryModal();
                });
            }
        }

        // FIXED: Interceptor added to successfully redirect course injection window workflows cleanly
        if (section === 'courses') {
            const addCourseBtn = document.querySelector('#workspaceMainDisplayContainer .btn-primary, #workspaceMainDisplayContainer button[onclick*="Course"]');
            if (addCourseBtn) {
                addCourseBtn.removeAttribute('onclick');
                addCourseBtn.addEventListener('click', function(e) {
                    e.preventDefault();
                    triggerCourseRegistryModal();
                });
            }
        }
    }

    // Modal Control Pipelines
    function triggerFacultyRegistryModal() {
        document.getElementById('addFacultyRegistryModal').style.display = 'flex';
    }
    function dismissFacultyRegistryModal() {
        document.getElementById('addFacultyRegistryModal').style.display = 'none';
    }
    function triggerDeptRegistryModal() {
        document.getElementById('addDeptRegistryModal').style.display = 'flex';
    }
    function dismissDeptRegistryModal() {
        document.getElementById('addDeptRegistryModal').style.display = 'none';
    }
    // FIXED: Active modal states handlers cleanly wired into global scope mappings
    function triggerCourseRegistryModal() {
        document.getElementById('addCourseRegistryModal').style.display = 'flex';
    }
    function dismissCourseRegistryModal() {
        document.getElementById('addCourseRegistryModal').style.display = 'none';
    }
    function triggerAddRegistryModal() {
        document.getElementById('addRegistryModal').style.display = 'flex';
    }
    function dismissAddRegistryModal() {
        document.getElementById('addRegistryModal').style.display = 'none';
    }
    function dismissInspectionModal() {
        document.getElementById('profileInspectionModal').style.display = 'none';
    }
    function launchInspectionProfile(name, reg, prog, sem, load) {
        document.getElementById('viewNameValue').innerText = name;
        document.getElementById('viewRegValue').innerText = reg;
        document.getElementById('viewProgramValue').innerText = prog;
        document.getElementById('viewSemesterValue').innerText = sem;
        document.getElementById('viewLoadValue').innerText = load + " Courses";
        document.getElementById('profileInspectionModal').style.display = 'flex';
    }
    </script>
</body>
</html>