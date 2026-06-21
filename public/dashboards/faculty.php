<?php
/**
 * faculty.php - Complete Modernized Instructor Dashboard Entry Point
 * Fixes: Call to a member function prepare() on null fallback check.
 */
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// 1. Verify and include your database configuration file
if (file_exists('../../config/db.php')) {
    require_once('../../config/db.php');
} else {
    die("Database configuration file path missing at '../../config/db.php'. Please verify folder architecture.");
}

// 2. Common Sense Fix: Fallback check if your database object is named $conn or $db instead of $pdo
if (!isset($pdo) && isset($conn)) {
    $pdo = $conn;
} elseif (!isset($pdo) && isset($db)) {
    $pdo = $db;
}

// If it is still null, throw a clean diagnostic alert instead of a fatal crash
if (!$pdo) {
    die("Database Connection Error: The database object ($pdo, $conn, or $db) could not be found or initialized. Please check your config/db.php file variable naming configuration.");
}

$user_email = $_SESSION['user_email'] ?? null;
if (!$user_email) {
    header("Location: ../index.php");
    exit;
}

try {
    $stmt = $pdo->prepare("
        SELECT 
            f.faculty_id, f.full_name, f.designation, d.dept_name,
            s.section_id, s.section_name, c.course_title, c.course_code,
            (SELECT COUNT(*) FROM enrollments WHERE section_id = s.section_id) as enrolled_count
        FROM faculty f
        JOIN useraccounts u ON f.user_id = u.user_id
        JOIN departments d ON f.dept_id = d.dept_id
        JOIN sections s ON f.faculty_id = s.faculty_id
        JOIN courses c ON s.course_id = c.course_id
        WHERE u.email = ? AND u.is_active = TRUE
        LIMIT 1
    ");
    $stmt->execute([$user_email]);
    $meta = $stmt->fetch();

    if (!$meta) {
        $meta = ['full_name' => 'Faculty Member', 'designation' => 'Instructor', 'dept_name' => 'CS', 'enrolled_count' => 0];
    }

} catch (PDOException $e) {
    die("Discovery Mapping Broken Structural Fault: " . $e->getMessage());
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Faculty Portal | HiSUP</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body style="background:#f8fafc; font-family:system-ui, -apple-system, sans-serif; margin:0;">
    <div class="app-container" style="display:flex; min-height:100vh;">
        <aside class="sidebar" style="width:260px; background:#1a365d; color:#fff; display:flex; flex-direction:column; justify-content:space-between; padding:2rem 1rem;">
            <div>
                <div class="sidebar-header" style="margin-bottom:2rem; padding-left:10px;">
                    <h2 style="margin:0; font-size:1.6rem; font-weight:800; letter-spacing:-0.5px;">Hi<span style="color:#f59e0b;">SUP</span></h2>
                    <small style="opacity:0.6; text-transform:uppercase; font-size:0.75rem; font-weight:700; letter-spacing:1px;">Faculty Terminal</small>
                </div>
                <nav class="sidebar-menu" style="display:flex; flex-direction:column; gap:6px;">
                    <a href="#" class="menu-item active" data-view="classes" style="display:flex; align-items:center; gap:12px; color:#fff; text-decoration:none; padding:12px; border-radius:8px; font-weight:600; font-size:0.95rem;"><i class="fas fa-users" style="width:20px;"></i> <span>My Classes</span></a>
                    <a href="#" class="menu-item" data-view="attendance" style="display:flex; align-items:center; gap:12px; color:#cbd5e1; text-decoration:none; padding:12px; border-radius:8px; font-weight:600; font-size:0.95rem;"><i class="fas fa-calendar-check" style="width:20px;"></i> <span>Mark Attendance</span></a>
                    <a href="#" class="menu-item" data-view="evaluation" style="display:flex; align-items:center; gap:12px; color:#cbd5e1; text-decoration:none; padding:12px; border-radius:8px; font-weight:600; font-size:0.95rem;"><i class="fas fa-file-invoice" style="width:20px;"></i> <span>Evaluation Panel</span></a>
                    <a href="#" class="menu-item" data-view="settings" style="display:flex; align-items:center; gap:12px; color:#cbd5e1; text-decoration:none; padding:12px; border-radius:8px; font-weight:600; font-size:0.95rem;"><i class="fas fa-user-shield" style="width:20px;"></i> <span>Security Settings</span></a>
                </nav>
            </div>
            <div>
                <a href="../index.php" style="display:flex; align-items:center; gap:12px; color:#fca5a5; text-decoration:none; padding:12px; font-weight:600;"><i class="fas fa-power-off"></i> <span>Sign Out</span></a>
            </div>
        </aside>

        <main class="main-content" style="flex:1; padding:2rem;">
            <header class="header" style="display:flex; justify-content:space-between; align-items:center; margin-bottom:2rem; background:#fff; padding:1.25rem 2rem; border-radius:16px; box-shadow:0 4px 20px rgba(0,0,0,0.01);">
                <div>
                    <h1 style="margin:0; font-size:1.5rem; font-weight:700; color:#0f172a;">Welcome, <?= htmlspecialchars($meta['full_name']) ?></h1>
                    <p style="margin:4px 0 0 0; color:#64748b; font-size:0.9rem;">Course Load: <strong><?= htmlspecialchars($meta['course_title'] ?? 'Not Assigned') ?></strong></p>
                </div>
                <div class="user-profile" style="display:flex; align-items:center; gap:12px;">
                    <div style="text-align:right;">
                        <span style="display:block; font-weight:700; color:#1a365d;"><?= htmlspecialchars($meta['designation']) ?></span>
                        <small style="color:#64748b; font-weight:600;"><?= htmlspecialchars($meta['dept_name']) ?></small>
                    </div>
                    <img src="https://ui-avatars.com/api/?name=<?= urlencode($meta['full_name']) ?>&background=1a365d&color=fff" style="width:45px; height:45px; border-radius:50%;">
                </div>
            </header>

            <section class="stats-grid" style="display:grid; grid-template-columns:repeat(auto-fit, minmax(240px, 1fr)); gap:1.5rem; margin-bottom:2rem;">
                <div style="background:#fff; padding:1.5rem; border-radius:16px; box-shadow:0 4px 20px rgba(0,0,0,0.01); border-left:4px solid #1a365d;">
                    <h3 style="margin:0; font-size:0.85rem; color:#64748b; text-transform:uppercase;">Active Section Allocation</h3>
                    <div style="font-size:1.6rem; font-weight:700; color:#0f172a; margin:8px 0;">Section <?= htmlspecialchars($meta['section_name'] ?? 'N/A') ?></div>
                    <p style="margin:0; font-size:0.8rem; color:#64748b;"><i class="fas fa-chalkboard"></i> Main Academic Block Campus</p>
                </div>
                <div style="background:#fff; padding:1.5rem; border-radius:16px; box-shadow:0 4px 20px rgba(0,0,0,0.01); border-left:4px solid #f59e0b;">
                    <h3 style="margin:0; font-size:0.85rem; color:#64748b; text-transform:uppercase;">Student Roster Weight</h3>
                    <div style="font-size:1.6rem; font-weight:700; color:#0f172a; margin:8px 0;"><?= intval($meta['enrolled_count']) ?> Members</div>
                    <p style="margin:0; font-size:0.8rem; color:#64748b;">Active Term Registrations</p>
                </div>
                <div style="background:#fff; padding:1.5rem; border-radius:16px; box-shadow:0 4px 20px rgba(0,0,0,0.01); border-left:4px solid #10b981;">
                    <h3 style="margin:0; font-size:0.85rem; color:#64748b; text-transform:uppercase;">Compliance Sync</h3>
                    <div style="font-size:1.6rem; font-weight:700; color:#10b981; margin:8px 0;">Operational</div>
                    <p style="margin:0; font-size:0.8rem; color:#64748b;"><i class="fas fa-check-circle"></i> Student Portal Link Active</p>
                </div>
            </section>

            <div id="faculty-viewport"></div>
        </main>
    </div>

    <style>
        .menu-item:hover { background: rgba(255,255,255,0.05); color:#fff !important; }
        .menu-item.active { background: #f59e0b !important; color:#1a365d !important; }
    </style>

    <script>
        const viewport = document.getElementById('faculty-viewport');
        const sectionId = '<?= htmlspecialchars($meta['section_id'] ?? '') ?>';

        async function loadView(viewName) {
            if (!sectionId) {
                viewport.innerHTML = '<div style="padding:3rem; text-align:center;">Assignment Mapping Context Missing.</div>';
                return;
            }
            viewport.innerHTML = '<div style="text-align:center; padding:5rem;"><i class="fas fa-spinner fa-spin fa-2x" style="color:#1a365d;"></i></div>';
            try {
                const response = await fetch(`faculty_router.php?render=${viewName}&section_id=${sectionId}`);
                viewport.innerHTML = await response.text();
                
                document.querySelectorAll('.menu-item').forEach(link => {
                    link.classList.remove('active');
                    if(link.getAttribute('data-view') === viewName) link.classList.add('active');
                });
            } catch (err) {
                viewport.innerHTML = '<div style="padding:2rem; color:red;">Communication Pipeline Exception Failure.</div>';
            }
        }

        document.querySelectorAll('.menu-item[data-view]').forEach(item => {
            item.addEventListener('click', (e) => {
                e.preventDefault();
                loadView(item.getAttribute('data-view'));
            });
        });

        document.addEventListener('DOMContentLoaded', () => loadView('classes'));
    </script>
</body>
</html>