<?php
/**
 * db.php - Unified Serverless & Local Database Connection for HiSUP
 */

$config = [];
$envPath = __DIR__ . '/../.env';

// 1. Local Fallback: Parse .env if running on localhost
if (file_exists($envPath)) {
    $lines = file($envPath, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    foreach ($lines as $line) {
        if (strpos(trim($line), '#') === 0) continue;
        $parts = explode('=', $line, 2);
        if (count($parts) === 2) {
            $config[trim($parts[0])] = trim($parts[1]);
        }
    }
}

// 2. Map Credentials (Checks Vercel Cloud System First, Fallbacks to Local .env)
$host = getenv('SUPABASE_DB_HOST') ?: ($config['SUPABASE_DB_HOST'] ?? 'aws-1-ap-northeast-1.pooler.supabase.com');
$db   = getenv('SUPABASE_DB_NAME') ?: ($config['SUPABASE_DB_NAME'] ?? 'postgres');
$user = getenv('SUPABASE_DB_USER') ?: ($config['SUPABASE_DB_USER'] ?? 'postgres');
$pass = getenv('SUPABASE_DB_PASSWORD') ?: ($config['SUPABASE_DB_PASS'] ?? 'h1GVmhXRZywVhSuK'); 
$port = getenv('SUPABASE_DB_PORT') ?: ($config['SUPABASE_DB_PORT'] ?? '6543'); // Defaults to optimized 6543 pooler

$pdo = null;
$db_error = null;

// 3. Secure Execution Layer
if (!empty($host) && !empty($pass)) {
    try {
        // Build robust Data Source Name string
        $dsn = "pgsql:host=$host;port=$port;dbname=$db;sslmode=require;";
        
        $pdo = new PDO($dsn, $user, $pass, [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
            PDO::ATTR_TIMEOUT            => 10 // Gives the handshake a healthy 10s buffer window
        ]);

    } catch (PDOException $e) {
        $db_error = $e->getMessage();
    }
} else {
    $db_error = "Database credentials missing in both environment variables and local configurations.";
}

/**
 * UI Helper: Formats connection errors beautifully if called on a visible page
 */
function checkConnection($db_error) {
    if ($db_error) {
        echo "<div style='background:#fff5f5; color:#c53030; padding:1.5rem; border:2px solid #feb2b2; margin:2rem; border-radius:12px; font-family:sans-serif;'>";
        echo "<h2 style='margin-top:0;'>⚠️ Database Connection Issue</h2>";
        echo "<p><strong>Error Payload:</strong> <code>" . htmlspecialchars($db_error) . "</code></p>";
        echo "</div>";
    }
}

/**
 * Global User Role Utility
 */
function getUserRole($pdo, $userId) {
    if (!$pdo) return null;
    $stmt = $pdo->prepare("SELECT role FROM UserAccounts WHERE user_id = ?");
    $stmt->execute([$userId]);
    $user = $stmt->fetch();
    return $user ? $user['role'] : null;
}
?>