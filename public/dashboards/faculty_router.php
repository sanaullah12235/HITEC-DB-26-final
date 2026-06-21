<?php
/**
 * faculty_router.php - Complete Router & View Engine
 * Fixes: Dynamic single-day attendance persistence and strict component grade calculations.
 */
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once('../../config/db.php');

$view = $_GET['render'] ?? 'classes';
$section_id = $_GET['section_id'] ?? null;

if (!$section_id) {
    exit("<div style='padding:2rem; color:#ef4444; font-weight:600;'>Section Context Scope Missing.</div>");
}

switch ($view) {
    case 'classes':
        $stmt = $pdo->prepare("
            SELECT s.full_name, s.reg_number, p.program_name 
            FROM students s
            JOIN enrollments e ON s.student_id = e.student_id
            JOIN programs p ON s.program_id = p.program_id
            WHERE e.section_id = ?
            ORDER BY s.reg_number ASC
        ");
        $stmt->execute([$section_id]);
        $students = $stmt->fetchAll();
        ?>
        <div class="data-table-container" style="background:#fff; padding:1.5rem; border-radius:16px; box-shadow:0 4px 20px rgba(0,0,0,0.025);">
            <div class="table-header" style="display:flex; justify-content:space-between; align-items:center; margin-bottom:1.5rem;">
                <div>
                    <h2 style="margin:0; font-weight:700; color:#1a365d;">Class Roster</h2>
                    <p style="margin:4px 0 0 0; color:#64748b; font-size:0.85rem;">Active student directory assigned to this course node section.</p>
                </div>
                <button class="btn btn-secondary btn-sm" onclick="window.print()" style="background:#f1f5f9; border:none; padding:8px 14px; border-radius:8px; font-weight:600; cursor:pointer;"><i class="fas fa-print"></i> Export PDF</button>
            </div>
            <table style="width:100%; border-collapse:collapse; text-align:left;">
                <thead>
                    <tr style="background:#f8fafc; color:#475569; font-size:0.8rem; text-transform:uppercase;">
                        <th style="padding:12px;">Registration Number</th>
                        <th style="padding:12px;">Student Full Name</th>
                        <th style="padding:12px;">Academic Program</th>
                        <th style="padding:12px;">Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($students)): ?>
                        <tr><td colspan="4" style="text-align:center; padding:2rem; color:#64748b;">No students enrolled in this section.</td></tr>
                    <?php else: ?>
                        <?php foreach($students as $st): ?>
                        <tr style="border-bottom:1px solid #f1f5f9;">
                            <td style="padding:14px;"><strong><?= htmlspecialchars($st['reg_number'] ?? '') ?></strong></td>
                            <td style="padding:14px; color:#334155; font-weight:500;"><?= htmlspecialchars($st['full_name'] ?? '') ?></td>
                            <td style="padding:14px; color:#64748b;"><?= htmlspecialchars($st['program_name'] ?? '') ?></td>
                            <td style="padding:14px;"><span style="background:#d1fae5; color:#065f46; padding:4px 8px; border-radius:12px; font-size:0.75rem; font-weight:600;">Active</span></td>
                        </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
        <?php
        break;

    case 'attendance':
        $date = $_GET['date'] ?? date('Y-m-d');

        // Fetch students enrolled in this section
        $stmt = $pdo->prepare("
            SELECT s.student_id, s.full_name, s.reg_number, e.enrollment_id, sec.course_id
            FROM students s 
            JOIN enrollments e ON s.student_id = e.student_id 
            JOIN sections sec ON e.section_id = sec.section_id
            WHERE e.section_id = ? 
            ORDER BY s.reg_number ASC
        ");
        $stmt->execute([$section_id]);
        $students = $stmt->fetchAll();

        // Check for existing records for this day to allow editing instead of repeating entries
        $existing_attendance = [];
        if (!empty($students)) {
            $course_id = $students[0]['course_id'] ?? null;
            if ($course_id) {
                $att_stmt = $pdo->prepare("SELECT student_id, status FROM attendance WHERE course_id = ? AND attendance_date = ?");
                $att_stmt->execute([$course_id, $date]);
                $existing_attendance = $att_stmt->fetchAll(PDO::FETCH_KEY_PAIR);
            }
        }
        ?>
        <div class="data-table-container" style="background:#fff; border-radius:16px; box-shadow:0 4px 20px rgba(0,0,0,0.03); padding:1.5rem;">
            <div id="attendance-alert" style="display:none; padding:1rem; margin-bottom:1.5rem; border-radius:12px; font-weight:500;"></div>
            
            <div class="table-header" style="display:flex; justify-content:space-between; align-items:center; margin-bottom:1.5rem; flex-wrap:wrap; gap:1rem;">
                <div>
                    <h2 style="font-weight:700; color:#1a365d; margin:0;">Daily Attendance Tracker</h2>
                    <p style="margin:4px 0 0 0; color:#64748b; font-size:0.85rem;">Modify or submit logs for the selected date context below.</p>
                </div>
                <div style="display:flex; gap:0.75rem; align-items:center;">
                    <button type="button" class="btn" onclick="markAllPresent()" style="background:#e6fffa; color:#008767; border:1px solid #b2f5ea; padding:10px 16px; border-radius:8px; font-weight:600; cursor:pointer;"><i class="fas fa-check-double"></i> Mark All Present</button>
                    <input type="date" id="attendanceDate" value="<?= htmlspecialchars($date) ?>" onchange="reloadAttendanceWithDate(this.value)" style="padding:10px; border:1px solid #e2e8f0; border-radius:8px; font-weight:600; color:#1a365d;">
                </div>
            </div>

            <form id="attendanceForm">
                <input type="hidden" name="action" value="submit_attendance">
                <input type="hidden" name="section_id" value="<?= htmlspecialchars($section_id) ?>">
                <table style="width:100%; border-collapse:collapse;">
                    <thead>
                        <tr style="background:#f8fafc; text-align:left; color:#475569; font-size:0.8rem; text-transform:uppercase;">
                            <th style="padding:12px;">Reg #</th>
                            <th style="padding:12px;">Full Name</th>
                            <th style="padding:12px; text-align:center; width:220px;">Presence Matrix</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach($students as $st): 
                            // Check if a saved log already exists, default to Present
                            $saved_status = $existing_attendance[$st['student_id']] ?? 'Present';
                        ?>
                        <tr style="border-bottom:1px solid #f1f5f9;">
                            <td style="padding:14px; font-weight:700; color:#1a365d;"><?= htmlspecialchars($st['reg_number'] ?? '') ?></td>
                            <td style="padding:14px; font-weight:500; color:#334155;"><?= htmlspecialchars($st['full_name'] ?? '') ?></td>
                            <td style="padding:14px;">
                                <div style="display:flex; background:#f1f5f9; padding:4px; border-radius:8px; gap:2px;">
                                    <label class="status-pill present" style="flex:1; text-align:center; padding:6px 0; border-radius:6px; cursor:pointer; font-weight:700; font-size:0.8rem;">
                                        <input type="radio" name="status[<?= $st['enrollment_id'] ?>]" value="Present" <?= $saved_status === 'Present' ? 'checked' : '' ?> style="display:none;"> P
                                    </label>
                                    <label class="status-pill absent" style="flex:1; text-align:center; padding:6px 0; border-radius:6px; cursor:pointer; font-weight:700; font-size:0.8rem;">
                                        <input type="radio" name="status[<?= $st['enrollment_id'] ?>]" value="Absent" <?= $saved_status === 'Absent' ? 'checked' : '' ?> style="display:none;"> A
                                    </label>
                                    <label class="status-pill leave" style="flex:1; text-align:center; padding:6px 0; border-radius:6px; cursor:pointer; font-weight:700; font-size:0.8rem;">
                                        <input type="radio" name="status[<?= $st['enrollment_id'] ?>]" value="Leave" <?= $saved_status === 'Leave' ? 'checked' : '' ?> style="display:none;"> L
                                    </label>
                                </div>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
                <div style="margin-top:1.5rem; text-align:right;">
                    <button type="submit" style="background:#1a365d; color:#fff; border:none; padding:12px 24px; border-radius:8px; font-weight:600; cursor:pointer;"><i class="fas fa-save"></i> Synchronize Attendance</button>
                </div>
            </form>
        </div>

        <style>
            .status-pill { color:#64748b; transition:all 0.15s; }
            .status-pill:has(input:checked).present { background:#10b981; color:#fff; }
            .status-pill:has(input:checked).absent { background:#ef4444; color:#fff; }
            .status-pill:has(input:checked).leave { background:#f59e0b; color:#fff; }
        </style>

        <script>
            function markAllPresent() {
                document.querySelectorAll('.present input').forEach(r => r.checked = true);
            }
            function reloadAttendanceWithDate(selectedDate) {
                const viewport = document.getElementById('faculty-viewport');
                viewport.innerHTML = '<div style="text-align:center; padding:5rem;"><i class="fas fa-spinner fa-spin fa-2x" style="color:#1a365d;"></i></div>';
                fetch(`faculty_router.php?render=attendance&section_id=<?= $section_id ?>&date=${selectedDate}`)
                    .then(res => res.text())
                    .then(html => viewport.innerHTML = html);
            }
            document.getElementById('attendanceForm').addEventListener('submit', async (e) => {
                e.preventDefault();
                const alertBox = document.getElementById('attendance-alert');
                const fd = new FormData(e.target);
                fd.append('date', document.getElementById('attendanceDate').value);
                const res = await fetch('faculty_actions.php', { method: 'POST', body: fd });
                const data = await res.json();
                alertBox.style.display = 'block';
                alertBox.innerText = data.message;
                alertBox.style.backgroundColor = data.success ? '#ecfdf5' : '#fef2f2';
                alertBox.style.color = data.success ? '#065f46' : '#991b1b';
                window.scrollTo({ top: 0, behavior: 'smooth' });
            });
        </script>
        <?php
        break;

    case 'evaluation':
        $stmt = $pdo->prepare("
            SELECT s.full_name, s.reg_number, g.* FROM students s
            JOIN enrollments e ON s.student_id = e.student_id
            JOIN grades g ON e.enrollment_id = g.enrollment_id
            WHERE e.section_id = ?
            ORDER BY s.reg_number ASC
        ");
        $stmt->execute([$section_id]);
        $grades = $stmt->fetchAll();

        $is_section_frozen = false;
        if (!empty($grades)) {
            foreach ($grades as $g) {
                if (!empty($g['is_frozen'])) {
                    $is_section_frozen = true;
                    break;
                }
            }
        }
        ?>
        <div class="data-table-container" style="background:#fff; padding:2rem; border-radius:16px; box-shadow:0 4px 25px rgba(0,0,0,0.025);">
            <div id="evaluation-alert" style="display:none; padding:1rem; margin-bottom:1.5rem; border-radius:12px; font-weight:600;"></div>
            
            <div class="table-header" style="display:flex; justify-content:space-between; align-items:center; margin-bottom:2rem; flex-wrap:wrap; gap:1.5rem;">
                <div>
                    <h2 style="margin:0; font-weight:800; color:#1a365d; font-size:1.4rem;">Evaluation Management</h2>
                    <p style="margin:4px 0 0 0; color:#64748b; font-size:0.85rem;">Manage continuous assessment weighting metrics across active student profiles.</p>
                </div>
                <div>
                    <?php if ($is_section_frozen): ?>
                        <button type="button" onclick="changeFreezeState(0)" style="background:#fef2f2; color:#ef4444; border:1px solid #fee2e2; padding:12px 20px; border-radius:10px; font-weight:700; cursor:pointer; font-size:0.9rem;">
                            <i class="fas fa-unlock"></i> Unfreeze Evaluation Panel
                        </button>
                    <?php else: ?>
                        <button type="button" onclick="changeFreezeState(1)" style="background:#1a365d; color:#fff; border:none; padding:12px 20px; border-radius:10px; font-weight:700; cursor:pointer; font-size:0.9rem; box-shadow:0 4px 12px rgba(26,54,93,0.2);">
                            <i class="fas fa-snowflake"></i> Freeze Result Sheet
                        </button>
                    <?php endif; ?>
                </div>
            </div>

            <?php if ($is_section_frozen): ?>
                <div style="background:#fff8e6; color:#b45309; padding:12px 18px; border-radius:10px; font-size:0.85rem; font-weight:600; margin-bottom:1.5rem; display:flex; align-items:center; gap:10px; border-left:4px solid #f59e0b;">
                    <i class="fas fa-info-circle" style="font-size:1.1rem;"></i> Result sheet is frozen. To modify marks, unfreeze the panel above.
                </div>
            <?php endif; ?>

            <div style="overflow-x:auto;">
                <table style="width:100%; border-collapse:collapse; text-align:center; min-width:850px;">
                    <thead>
                        <tr style="background:#f8fafc; color:#475569; font-size:0.8rem; text-transform:uppercase; letter-spacing:0.5px; border-bottom:2px solid #e2e8f0;">
                            <th style="padding:14px; text-align:left; border-top-left-radius:8px; border-bottom-left-radius:8px;">Student Info</th>
                            <th style="padding:14px;">Quiz 1 (10%)</th>
                            <th style="padding:14px;">Quiz 2 (10%)</th>
                            <th style="padding:14px;">Asgn 1 (10%)</th>
                            <th style="padding:14px;">Midterm (30%)</th>
                            <th style="padding:14px;">Final (40%)</th>
                            <th style="padding:14px;">Calculated Total</th>
                            <th style="padding:14px; border-top-right-radius:8px; border-bottom-right-radius:8px;">Grade</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach($grades as $g): 
                            // Strict real-time mathematical validation
                            $display_total = ($g['quiz_1'] * 0.1) + ($g['quiz_2'] * 0.1) + ($g['assignment_1'] * 0.1) + ($g['midterm_marks'] * 0.3) + ($g['final_exam'] * 0.4);
                            
                            // Determine display letter strictly based on live component calculation total
                            if ($display_total == 0) {
                                $display_letter = '-';
                            } else {
                                if ($display_total >= 85) $display_letter = 'A';
                                elseif ($display_total >= 80) $display_letter = 'A-';
                                elseif ($display_total >= 75) $display_letter = 'B+';
                                elseif ($display_total >= 70) $display_letter = 'B';
                                elseif ($display_total >= 65) $display_letter = 'C+';
                                elseif ($display_total >= 60) $display_letter = 'C';
                                elseif ($display_total >= 50) $display_letter = 'D';
                                else $display_letter = 'F';
                            }
                        ?>
                        <tr style="border-bottom:1px solid #f1f5f9; background: <?= $is_section_frozen ? '#fdfdfd' : '#fff' ?>;">
                            <td style="padding:14px; text-align:left;">
                                <strong style="color:#1a365d; display:block; font-size:0.9rem;"><?= htmlspecialchars($g['reg_number']) ?></strong>
                                <span style="font-size:0.8rem; color:#64748b; font-weight:500;"><?= htmlspecialchars($g['full_name']) ?></span>
                            </td>
                            <td><input type="number" min="0" max="100" step="0.1" class="grade-input" data-eid="<?= $g['enrollment_id'] ?>" data-col="quiz_1" value="<?= floatval($g['quiz_1']) ?>" <?= $is_section_frozen ? 'disabled' : '' ?>></td>
                            <td><input type="number" min="0" max="100" step="0.1" class="grade-input" data-eid="<?= $g['enrollment_id'] ?>" data-col="quiz_2" value="<?= floatval($g['quiz_2']) ?>" <?= $is_section_frozen ? 'disabled' : '' ?>></td>
                            <td><input type="number" min="0" max="100" step="0.1" class="grade-input" data-eid="<?= $g['enrollment_id'] ?>" data-col="assignment_1" value="<?= floatval($g['assignment_1']) ?>" <?= $is_section_frozen ? 'disabled' : '' ?>></td>
                            <td><input type="number" min="0" max="100" step="0.1" class="grade-input" data-eid="<?= $g['enrollment_id'] ?>" data-col="midterm_marks" value="<?= floatval($g['midterm_marks']) ?>" <?= $is_section_frozen ? 'disabled' : '' ?>></td>
                            <td><input type="number" min="0" max="100" step="0.1" class="grade-input" data-eid="<?= $g['enrollment_id'] ?>" data-col="final_exam" value="<?= floatval($g['final_exam']) ?>" <?= $is_section_frozen ? 'disabled' : '' ?>></td>
                            <td style="padding:14px;"><strong id="total-<?= $g['enrollment_id'] ?>" style="color:#0f172a; font-size:1.05rem; background:#f8fafc; padding:6px 12px; border-radius:6px; border:1px solid #e2e8f0;"><?= round($display_total, 1) ?></strong></td>
                            <td style="padding:14px;"><span id="letter-<?= $g['enrollment_id'] ?>" style="font-weight:800; color:#2563eb; font-size:1.1rem;"><?= htmlspecialchars($display_letter) ?></span></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <style>
            .grade-input { width:75px; padding:8px 10px; border:1px solid #cbd5e1; border-radius:8px; text-align:center; font-weight:700; color:#334155; transition: all 0.2s; }
            .grade-input:focus { border-color:#1a365d; box-shadow:0 0 0 3px rgba(26,54,93,0.15); outline:none; }
            .grade-input:disabled { background:#f1f5f9; color:#94a3b8; border-color:#e2e8f0; cursor:not-allowed; }
        </style>

        <script>
            document.querySelectorAll('.grade-input').forEach(input => {
                input.addEventListener('input', async (e) => {
                    const val = parseFloat(e.target.value) || 0;
                    if(val < 0 || val > 100) return;
                    
                    const fd = new FormData();
                    fd.append('action', 'update_grade');
                    fd.append('enrollment_id', e.target.dataset.eid);
                    fd.append('column', e.target.dataset.col);
                    fd.append('value', val);

                    try {
                        const res = await fetch('faculty_actions.php', { method: 'POST', body: fd });
                        const data = await res.json();
                        if(data.success) {
                            document.getElementById(`total-${e.target.dataset.eid}`).innerText = parseFloat(data.new_total).toFixed(1);
                            document.getElementById(`letter-${e.target.dataset.eid}`).innerText = data.new_letter;
                        }
                    } catch(err) {
                        console.error("Evaluation change sync fault:", err);
                    }
                });
            });

            async function changeFreezeState(statusFlag) {
                const alertBox = document.getElementById('evaluation-alert');
                const fd = new FormData();
                fd.append('action', 'toggle_freeze');
                fd.append('section_id', '<?= htmlspecialchars($section_id) ?>');
                fd.append('freeze_status', statusFlag);

                const res = await fetch('faculty_actions.php', { method: 'POST', body: fd });
                const data = await res.json();

                alertBox.style.display = 'block';
                alertBox.innerText = data.message;
                alertBox.style.backgroundColor = data.success ? '#ecfdf5' : '#fef2f2';
                alertBox.style.color = data.success ? '#065f46' : '#991b1b';

                if(data.success) {
                    setTimeout(() => { loadView('evaluation'); }, 1000);
                }
            }
        </script>
        <?php
        break;

    case 'settings':
        ?>
        <div style="max-width:500px; margin:2rem auto; background:#fff; padding:2rem; border-radius:16px; box-shadow:0 4px 20px rgba(0,0,0,0.03);">
            <h3 style="margin-top:0; color:#1a365d; font-weight:700;">Update Security Credentials</h3>
            <form id="settingsForm">
                <input type="hidden" name="action" value="update_password">
                <div style="margin-bottom:1.25rem;">
                    <label style="display:block; margin-bottom:6px; font-weight:600; color:#475569;">New Password</label>
                    <input type="password" name="new_password" style="width:100%; padding:10px; border:1px solid #e2e8f0; border-radius:8px;" required>
                </div>
                <button type="submit" style="width:100%; padding:12px; background:#1a365d; color:#fff; border:none; border-radius:8px; font-weight:600; cursor:pointer;">Save Security Token</button>
            </form>
            <div id="settings-alert" style="display:none; margin-top:1rem; padding:10px; border-radius:6px; font-weight:500; text-align:center;"></div>
        </div>
        <script>
            document.getElementById('settingsForm').addEventListener('submit', async (e) => {
                e.preventDefault();
                const box = document.getElementById('settings-alert');
                const res = await fetch('faculty_actions.php', { method: 'POST', body: new FormData(e.target) });
                const data = await res.json();
                box.style.display = 'block';
                box.innerText = data.message;
                box.style.backgroundColor = data.success ? '#ecfdf5' : '#fef2f2';
                box.style.color = data.success ? '#065f46' : '#991b1b';
            });
        </script>
        <?php
        break;
}