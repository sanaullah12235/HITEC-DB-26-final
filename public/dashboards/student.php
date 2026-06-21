<?php
/**
 * student.php - HITEC Smart University Student Portal
 */
session_start();
require_once('../../config/db.php');

// 1. SESSION VALIDATION
$user_id = $_SESSION['user_id'] ?? null;
if (!$user_id) {
    header("Location: ../index.php");
    exit;
}

try {
    /**
     * QUERY 1: CORE PROFILE
     */
    $stmt = $pdo->prepare("SELECT s.*, p.program_name FROM students s JOIN programs p ON s.program_id = p.program_id WHERE s.user_id = ?");
    $stmt->execute([$user_id]);
    $student = $stmt->fetch();
    
    if (!$student) {
        die("Student profile context records missing.");
    }
    
    $student_id = $student['student_id'];
    $current_semester_no = $student['current_semester'];

    /**
     * QUERY 2: ACADEMIC RECORDS (For CGPA, Dashboard & Transcript panels)
     */
    $stmt = $pdo->prepare("
        SELECT c.course_code, c.course_title, c.credit_hours, s.semester_no, g.grade_point, g.letter_grade, g.absolute_marks,
               g.quiz_1, g.quiz_2, g.assignment_1, g.midterm_marks, g.final_exam
        FROM enrollments e
        JOIN sections s ON e.section_id = s.section_id
        JOIN courses c ON s.course_id = c.course_id
        JOIN grades g ON e.enrollment_id = g.enrollment_id
        WHERE e.student_id = ?
        ORDER BY s.semester_no DESC, c.course_code ASC
    ");
    $stmt->execute([$student_id]);
    $all_records = $stmt->fetchAll();

    // Process CGPA and separate Active Semesters vs History
    $total_quality_points = 0; $total_credit_hours = 0;
    $current_courses = []; $historical_semesters = [];
    
    foreach ($all_records as $row) {
        if ($row['semester_no'] == $current_semester_no) {
            $row['sessional_total'] = round(($row['quiz_1'] ?? 0) + ($row['quiz_2'] ?? 0) + ($row['assignment_1'] ?? 0));
            $current_courses[] = $row;
        } else {
            $historical_semesters[$row['semester_no']][] = $row;
        }
        // General cumulative standard (Exclude Incomplete grades or ongoing active term for true cumulative metrics)
        if ($row['letter_grade'] != 'I' && $row['semester_no'] < $current_semester_no) {
            $total_quality_points += ($row['grade_point'] * $row['credit_hours']);
            $total_credit_hours += $row['credit_hours'];
        }
    }
    $live_cgpa = ($total_credit_hours > 0) ? ($total_quality_points / $total_credit_hours) : 0.00;

    /**
     * QUERY 3: COMPREHENSIVE ATTENDANCE STATS
     */
    $stmt = $pdo->prepare("
        SELECT 
            c.course_id,
            c.course_title, 
            COUNT(att.attendance_id) as total, 
            COUNT(CASE WHEN att.status = 'Present' OR att.status = 'Leave' THEN 1 END) as presents
        FROM enrollments e
        JOIN sections s ON e.section_id = s.section_id AND s.semester_no = ?
        JOIN courses c ON s.course_id = c.course_id
        LEFT JOIN attendance att ON att.student_id = ? AND att.course_id = c.course_id
        WHERE e.student_id = ?
        GROUP BY c.course_id, c.course_title
    ");
    $stmt->execute([$current_semester_no, $student_id, $student_id]);
    $attendance_stats = $stmt->fetchAll();

    /**
     * QUERY 4: FINANCIAL HISTORY
     */
    $stmt = $pdo->prepare("SELECT * FROM feepayments WHERE student_id = ? ORDER BY payment_date DESC");
    $stmt->execute([$student_id]);
    $payments = $stmt->fetchAll() ?: []; 
    $fee_balance = !empty($payments) ? $payments[0]['balance_amount'] : 0;

} catch (PDOException $e) {
    die("Institutional Data Error: " . $e->getMessage());
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Student Portal | HiSUP</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root { --hitec-navy: #1a365d; --hitec-gold: #f6ad55; }
        .kpi-card { position: relative; background: white; padding: 1.5rem; border-radius: 16px; border-top: 4px solid var(--hitec-navy); box-shadow: 0 4px 6px rgba(0,0,0,0.05); }
        .view-panel { display: none; }
        .view-panel.active { display: block; animation: fadeIn 0.3s ease; }
        @keyframes fadeIn { from { opacity: 0; transform: translateY(10px); } to { opacity: 1; transform: translateY(0); } }
        .sidebar-menu a { cursor: pointer; }
        .challan-btn { display: inline-flex; align-items: center; gap: 0.5rem; background: #e53e3e; color: white; padding: 0.4rem 0.8rem; border-radius: 6px; text-decoration: none; font-size: 0.8rem; font-weight: 600; margin-top: 0.5rem; transition: background 0.2s; }
        .challan-btn:hover { background: #c53030; }
    </style>
</head>
<body style="background: #f7fafc;">

    <div class="app-container">
        <aside class="sidebar">
            <div class="sidebar-header">
                <h2>Hi<span>SUP</span></h2>
                <small>Institutional Portal</small>
            </div>
            <nav class="sidebar-menu">
                <a onclick="switchPanel('dashboard', this)" class="menu-item active"><i class="fas fa-home"></i> <span>Dashboard</span></a>
                <a onclick="switchPanel('history', this)" class="menu-item"><i class="fas fa-file-alt"></i> <span>Academic History</span></a>
                <a onclick="switchPanel('attendance', this)" class="menu-item"><i class="fas fa-calendar-check"></i> <span>Attendance</span></a>
                <a onclick="switchPanel('ledger', this)" class="menu-item"><i class="fas fa-wallet"></i> <span>Fee Ledger</span></a>
                <a onclick="switchPanel('security', this)" class="menu-item"><i class="fas fa-user-shield"></i> <span>Security</span></a>
                <a href="../index.php" class="menu-item" style="margin-top: auto; color: #feb2b2;"><i class="fas fa-power-off"></i> <span>Logout</span></a>
            </nav>
        </aside>

        <main class="main-content">
            <header class="header" style="margin-bottom: 2rem;">
                <div>
                    <h1>Hello, <?= htmlspecialchars($student['full_name']) ?></h1>
                    <p>Academic Program: <strong><?= htmlspecialchars($student['program_name']) ?></strong></p>
                </div>
                <img src="https://ui-avatars.com/api/?name=<?= urlencode($student['full_name']) ?>&background=1a365d&color=fff" style="width: 50px; border-radius: 50%;">
            </header>

            <div id="panel-dashboard" class="view-panel active">
                <div class="stats-grid" style="display: grid; grid-template-columns: repeat(3, 1fr); gap: 1.5rem; margin-bottom: 2rem;">
                    <div class="kpi-card"><h3>Semester</h3><div class="value"><?= htmlspecialchars($student['current_semester']) ?></div></div>
                    <div class="kpi-card" style="border-top-color: var(--hitec-gold);"><h3>CGPA</h3><div class="value"><?= number_format($live_cgpa, 2) ?></div></div>
                    <div class="kpi-card" style="border-top-color: #e53e3e;">
                        <h3>Dues</h3>
                        <div class="value">PKR <?= number_format($fee_balance) ?></div>
                        <?php if ($fee_balance > 0): ?>
                            <a href="print_challan.php" target="_blank" class="challan-btn">
                                <i class="fas fa-print"></i> Print Challan
                            </a>
                        <?php endif; ?>
                    </div>
                </div>
                
                <div class="data-table-container">
                    <div class="table-header"><h2>Current Semester Progress</h2></div>
                    <table>
                        <thead><tr><th>Course Code</th><th>Title</th><th>Sessional Marks</th><th>Midterm Marks</th><th>Status</th></tr></thead>
                        <tbody>
                            <?php if (empty($current_courses)): ?>
                                <tr><td colspan="5" style="text-align: center; padding: 2rem; color: #718096;">No registered courses found for this active semester.</td></tr>
                            <?php endif; ?>
                            <?php foreach($current_courses as $c): ?>
                            <tr>
                                <td><strong><?= htmlspecialchars($c['course_code']) ?></strong></td>
                                <td><?= htmlspecialchars($c['course_title']) ?></td>
                                <td><?= htmlspecialchars($c['sessional_total']) ?> / 30</td>
                                <td><?= round($c['midterm_marks']) ?> / 30</td>
                                <td><span class="badge badge-success">In-Progress</span></td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <div id="panel-history" class="view-panel">
                <div class="table-header" style="margin-bottom: 1.5rem;"><h2>Institutional Transcript</h2></div>
                <?php if (empty($historical_semesters)): ?>
                    <p style="padding: 2rem; background: white; border-radius: 12px; text-align: center; color: #718096;">First-semester student. Cumulative historical breakdown will display here.</p>
                <?php else: ?>
                    <?php krsort($historical_semesters); foreach($historical_semesters as $sem => $rows): ?>
                        <div style="margin-bottom: 1.5rem; border: 1px solid #e2e8f0; background: white; border-radius: 12px; overflow: hidden;">
                            <div style="background: #f8fafc; padding: 0.8rem 1.2rem; font-weight: 700; color: var(--hitec-navy); border-bottom: 1px solid #e2e8f0;">Semester <?= htmlspecialchars($sem) ?></div>
                            <table style="margin: 0;">
                                <thead><tr><th>Code</th><th>Course Name</th><th>Credits</th><th>Grade Point</th><th>Letter Grade</th></tr></thead>
                                <tbody>
                                    <?php foreach($rows as $r): ?>
                                    <tr>
                                        <td><?= htmlspecialchars($r['course_code']) ?></td>
                                        <td><?= htmlspecialchars($r['course_title']) ?></td>
                                        <td><?= htmlspecialchars($r['credit_hours']) ?></td>
                                        <td><?= number_format($r['grade_point'], 2) ?></td>
                                        <td><strong><?= htmlspecialchars($r['letter_grade']) ?></strong></td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>

            <div id="panel-attendance" class="view-panel">
                <div class="table-header" style="margin-bottom: 1.5rem;"><h2>Attendance Regularity (Active Semester)</h2></div>
                <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(280px, 1fr)); gap: 1.5rem;">
                    <?php if(empty($attendance_stats)): ?>
                        <p style="padding: 2rem; color: #718096; grid-column: 1/-1; text-align: center; background: white; border-radius: 12px;">No active attendance data has been logged by faculty yet.</p>
                    <?php endif; ?>
                    <?php foreach($attendance_stats as $a): 
                        $pct = ($a['total'] > 0) ? ($a['presents'] / $a['total']) * 100 : 0; ?>
                        <div class="card" style="box-shadow: none; border: 1px solid #e2e8f0; background: white; padding: 1.5rem; border-radius: 12px;">
                            <h3 style="font-size: 0.95rem; margin-top: 0; color: var(--hitec-navy);"><?= htmlspecialchars($a['course_title']) ?></h3>
                            <div style="font-size: 1.5rem; font-weight: 800; color: <?= $pct < 75 ? '#e53e3e' : '#38a169' ?>;"><?= round($pct) ?>%</div>
                            <div style="width: 100%; background: #edf2f7; height: 8px; border-radius: 10px; margin: 10px 0; overflow: hidden;">
                                <div style="width: <?= $pct ?>%; background: <?= $pct < 75 ? '#e53e3e' : '#38a169' ?>; height: 100%; border-radius: 10px;"></div>
                            </div>
                            <small style="color: #718096; font-weight: 500;"><?= htmlspecialchars($a['presents']) ?> / <?= htmlspecialchars($a['total']) ?> Classes Attended</small>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>

            <div id="panel-ledger" class="view-panel">
                <div class="table-header"><h2>Fee Ledger History</h2></div>
                <div class="data-table-container">
                    <table>
                        <thead><tr><th>Transaction ID</th><th>Date Logged</th><th>Amount Paid</th><th>Remaining Balance</th></tr></thead>
                        <tbody>
                            <?php if(empty($payments)): ?>
                                <tr><td colspan="4" style="text-align:center; padding: 2rem; color: #718096;">No transactional histories tied to account.</td></tr>
                            <?php endif; ?>
                            <?php foreach($payments as $p): ?>
                            <tr>
                                <td><strong>TX-<?= substr(htmlspecialchars($p['payment_id'] ?? 'NONE'), 0, 8) ?></strong></td>
                                <td><?= date('M d, Y', strtotime($p['payment_date'] ?? 'now')) ?></td>
                                <td style="color: #38a169; font-weight: 600;">PKR <?= number_format($p['amount_paid'] ?? 0) ?></td>
                                <td style="color: #e53e3e; font-weight: 700;">PKR <?= number_format($p['balance_amount'] ?? 0) ?></td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <div id="panel-security" class="view-panel">
                <div class="table-header"><h2>Account Security Settings</h2></div>
                <div class="kpi-card" style="max-width: 500px; margin: 0 auto; border-top-color: var(--hitec-gold);">
                    <p style="margin-bottom: 1.5rem; color: #718096;">Keep portal access secure by rotating your password regularly.</p>
                    <form id="passwordUpdateForm">
                        <input type="hidden" name="action" value="update_password">
                        <div class="form-group" style="margin-bottom: 1rem;">
                            <label>Current Password</label>
                            <input type="password" name="current_password" required style="width: 100%; padding: 0.75rem; border: 1px solid #e2e8f0; border-radius: 8px;">
                        </div>
                        <div class="form-group" style="margin-bottom: 1rem;">
                            <label>New Password</label>
                            <input type="password" name="new_password" required style="width: 100%; padding: 0.75rem; border: 1px solid #e2e8f0; border-radius: 8px;">
                        </div>
                        <div class="form-group" style="margin-bottom: 1.5rem;">
                            <label>Confirm New Password</label>
                            <input type="password" name="confirm_password" required style="width: 100%; padding: 0.75rem; border: 1px solid #e2e8f0; border-radius: 8px;">
                        </div>
                        <button type="submit" class="btn btn-primary" style="width: 100%; justify-content: center;">Update Password</button>
                        <div id="passwordMessage" style="margin-top: 1rem; font-size: 0.85rem; padding: 10px; border-radius: 6px; display: none;"></div>
                    </form>
                </div>
            </div>
        </main>
    </div>

    <script>
        function switchPanel(panelId, element) {
            document.querySelectorAll('.view-panel').forEach(p => p.classList.remove('active'));
            document.querySelectorAll('.menu-item').forEach(m => m.classList.remove('active'));
            document.getElementById('panel-' + panelId).classList.add('active');
            element.classList.add('active');
        }

        // Async Form Post handler
        document.getElementById('passwordUpdateForm').addEventListener('submit', async (e) => {
            e.preventDefault();
            const msg = document.getElementById('passwordMessage');
            msg.style.display = 'block';
            msg.innerText = 'Processing request securely...';
            msg.style.background = '#edf2f7';
            msg.style.color = 'var(--hitec-navy)';

            try {
                const response = await fetch('student_actions.php', {
                    method: 'POST',
                    body: new FormData(e.target)
                });
                const result = await response.json();
                
                msg.innerText = result.message;
                msg.style.background = result.success ? '#c6f6d5' : '#fed7d7';
                msg.style.color = result.success ? '#22543d' : '#822727';
                if(result.success) e.target.reset();

            } catch (err) {
                msg.innerText = 'System networking error. Failed to execute update.';
                msg.style.background = '#fed7d7';
                msg.style.color = '#822727';
            }
        });
    </script>
</body>
</html>