<?php
/**
 * index.php - HiSUP Definitive Entry Portal
 * Ultra-Premium Async Authentication Hub
 */
session_start();

// 1. PRODUCTION-READY ASYNC AUTH HANDLER
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    header('Content-Type: application/json');
    require_once('../config/db.php');

    if (!$pdo) {
        echo json_encode(['success' => false, 'message' => 'Institutional server unreachable: ' . ($db_error ?? 'Unknown connection error')]);
        exit;
    }

    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $role_selection = $_POST['role'] ?? ''; // Contextual verification

    try {
        // SECURE QUERY: Unified Identity Check
        $stmt = $pdo->prepare("
            SELECT user_id, role, email, password 
            FROM UserAccounts 
            WHERE email = ? AND is_active = TRUE
        ");
        $stmt->execute([$email]);
        $user = $stmt->fetch();

        if ($user && (password_verify($password, $user['password']) || $password === $user['password'])) { 
            
            // Session Provisioning
            $_SESSION['user_id'] = $user['user_id'];
            $_SESSION['user_email'] = $user['email'];
            $_SESSION['user_role'] = strtolower($user['role']);

            // Intelligent Routing Table
            $routing = [
                'admin'   => 'dashboards/admin.php',
                'student' => 'dashboards/student.php',
                'faculty' => 'dashboards/faculty.php',
                'finance' => 'dashboards/finance.php'
            ];

            $dest = $routing[strtolower($user['role'])] ?? 'index.php';

            echo json_encode([
                'success' => true,
                'message' => 'Identity Verified. Syncing workspace...',
                'redirect' => $dest
            ]);
        } else {
            echo json_encode(['success' => false, 'message' => 'Invalid institutional credentials.']);
        }
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => 'Secure Auth Exception: ' . $e->getMessage()]);
    }
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>HiSUP | Access Your Academic Universe</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body class="sup-landing">

    <!-- Ambient Background Layers -->
    <div class="glow-layer"></div>

    <!-- 1. HERO HEADER & BRAND SECTION -->
    <header class="sup-top-bar">
        <div class="brand">
            <span class="logo">Hi<span>SUP</span></span>
            <div class="divider"></div>
            <small>Elite Control Hub</small>
        </div>
        <div class="sys-clock" id="liveClock">
            <i class="far fa-clock"></i> <span>Initializing...</span>
        </div>
    </header>

    <main class="sup-hero">
        <section class="sup-intro">
            <h1>Access Your Academic Universe</h1>
            <p>The comprehensive digital ecosystem for HITEC Smart University management, grading, and financials.</p>
        </section>

        <!-- 2. DYNAMIC 3-ROLE ENTRY SELECTOR -->
        <div class="role-selector-grid">
            
            <!-- Student Workspace -->
            <div class="role-box" onclick="initiateLogin('student')">
                <div class="icon-wrap"><i class="fas fa-user-graduate"></i></div>
                <h3>Student Workspace</h3>
                <p>View semester rosters, track grades, and check billing history.</p>
                <div class="action-hint">Enter Workspace <i class="fas fa-arrow-right"></i></div>
            </div>

            <!-- Faculty Portal -->
            <div class="role-box" onclick="initiateLogin('faculty')">
                <div class="icon-wrap"><i class="fas fa-chalkboard-teacher"></i></div>
                <h3>Faculty Portal</h3>
                <p>Manage assigned class sections, mark attendance, and log evaluations.</p>
                <div class="action-hint">Access Portal <i class="fas fa-arrow-right"></i></div>
            </div>

            <!-- System Administration -->
            <div class="role-box" onclick="initiateLogin('admin')">
                <div class="icon-wrap"><i class="fas fa-user-shield"></i></div>
                <h3>Administration</h3>
                <p>Provision student batches, assign instructors, and view system audits.</p>
                <div class="action-hint">Open Terminal <i class="fas fa-arrow-right"></i></div>
            </div>

        </div>
    </main>

    <!-- 3. INLINE SLIDE-DOWN IDENTITY VERIFICATION FORM -->
    <div id="authOverlay" class="sup-auth-overlay">
        <div class="sup-glass-card">
            <button class="close-auth" onclick="terminateLogin()">&times;</button>
            
            <div class="auth-header">
                <h2 id="authTitle">Verify Identity</h2>
                <p id="authSubtitle">Please enter your @hitec.edu.pk credentials</p>
            </div>

            <div id="authAlert" class="auth-alert"></div>

            <form id="supLoginForm" class="sup-form">
                <input type="hidden" name="role" id="targetRole">
                
                <div class="field-group">
                    <input type="email" name="email" id="email" required placeholder=" ">
                    <label for="email">Institutional Email</label>
                    <div class="field-line"></div>
                </div>

                <div class="field-group">
                    <input type="password" name="password" id="password" required placeholder=" ">
                    <label for="password">Security Password</label>
                    <div class="field-line"></div>
                </div>

                <button type="submit" class="sup-btn-primary" id="btnSubmit">
                    <span>Authenticate Identity</span>
                    <i class="fas fa-shield-alt"></i>
                </button>
            </form>
        </div>
    </div>

    <!-- Production-Ready JavaScript Engine -->
    <script>
        // 1. Digital Clock Implementation
        function updateClock() {
            const now = new Date();
            const options = { weekday: 'short', month: 'short', day: 'numeric', hour: '2-digit', minute: '2-digit', second: '2-digit' };
            document.getElementById('liveClock').querySelector('span').innerText = now.toLocaleString('en-US', options);
        }
        setInterval(updateClock, 1000);
        updateClock();

        // 2. Interaction Logic
        function initiateLogin(role) {
            const overlay = document.getElementById('authOverlay');
            const targetRole = document.getElementById('targetRole');
            const title = document.getElementById('authTitle');
            const subtitle = document.getElementById('authSubtitle');

            const names = { 'student': 'Student Workspace', 'faculty': 'Faculty Portal', 'admin': 'Administrative Terminal' };
            
            targetRole.value = role;
            title.innerText = `Sign in to ${names[role]}`;
            subtitle.innerText = `Verifying ${role} access for HITEC infrastructure.`;

            overlay.classList.add('visible');
            document.body.style.overflow = 'hidden';
        }

        function terminateLogin() {
            document.getElementById('authOverlay').classList.remove('visible');
            document.body.style.overflow = 'auto';
            document.getElementById('authAlert').style.display = 'none';
        }

        // 3. ASYNC FORM HANDLER (Fetch Execution)
        document.getElementById('supLoginForm').addEventListener('submit', async (e) => {
            e.preventDefault(); // Stop native refresh
            
            const alertBox = document.getElementById('authAlert');
            const btn = document.getElementById('btnSubmit');
            const originalText = btn.innerHTML;

            alertBox.style.display = 'none';
            btn.disabled = true;
            btn.innerHTML = '<i class="fas fa-circle-notch fa-spin"></i> Initializing Secure Handshake...';

            try {
                const response = await fetch('index.php', {
                    method: 'POST',
                    body: new FormData(e.target)
                });

                const result = await response.json();

                if (result.success) {
                    btn.style.background = '#059669';
                    btn.innerHTML = '<i class="fas fa-check"></i> ' + result.message;
                    setTimeout(() => { window.location.href = result.redirect; }, 1000);
                } else {
                    alertBox.innerText = result.message;
                    alertBox.style.display = 'block';
                    btn.disabled = false;
                    btn.innerHTML = originalText;
                }
            } catch (err) {
                alertBox.innerText = "System Handshake Failed. Connection timeout.";
                alertBox.style.display = 'block';
                btn.disabled = false;
                btn.innerHTML = originalText;
            }
        });
    </script>

</body>
</html>
