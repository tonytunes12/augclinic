<?php
// ─── Database Configuration ───────────────────────────────────────────────────
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'auc_clinic');

// ─── Session: start once ─────────────────────────────────────────────────────
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// ─── Database connection ─────────────────────────────────────────────────────
function getDB() {
    static $conn = null;
    if ($conn === null) {
        $conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
        if ($conn->connect_error) {
            // Don't die with JSON - show a clean error page
            http_response_code(500);
            die('
<!DOCTYPE html><html><head><title>DB Error</title>
<style>body{font-family:sans-serif;display:flex;align-items:center;justify-content:center;min-height:100vh;background:#f8f5f0;margin:0}
.box{background:white;border-radius:12px;padding:36px;max-width:480px;text-align:center;box-shadow:0 4px 20px rgba(0,0,0,.1)}
h2{color:#c53030;margin-bottom:12px}p{color:#718096;font-size:.9rem;line-height:1.6}code{background:#f1f5f9;padding:2px 8px;border-radius:4px;font-size:.85rem}
</style></head><body><div class="box">
<h2>⚠ Database Error</h2>
<p>Could not connect to MySQL.<br>
Make sure <strong>XAMPP is running</strong> and the database <code>auc_clinic</code> exists.</p>
<p>Then visit <a href="setup.php">setup.php</a> to create the database automatically.</p>
<p style="font-size:.8rem;color:#a0aec0;margin-top:16px">Error: ' . htmlspecialchars($conn->connect_error) . '</p>
</div></body></html>');
        }
        $conn->set_charset('utf8mb4');
    }
    return $conn;
}

// ─── Auth helpers ─────────────────────────────────────────────────────────────
function isLoggedIn() {
    return !empty($_SESSION['user_id']) && !empty($_SESSION['role']);
}

/**
 * Call at top of every protected page.
 * $role = null  → any logged-in user allowed
 * $role = 'doctor' → only doctors allowed, others sent to their own dashboard
 */
function requireLogin($role = null) {
    if (!isLoggedIn()) {
        // Destroy potentially corrupt session, then go to login
        session_unset();
        session_destroy();
        header('Location: index.php');
        exit;
    }

    if ($role !== null && $_SESSION['role'] !== $role) {
        // Logged in as wrong role → send to correct dashboard, not loop
        redirectToDashboard();
    }
}

function redirectToDashboard() {
    $role = $_SESSION['role'] ?? '';
    $map  = [
        'student'    => 'student-dashboard.php',
        'nurse'      => 'nurse-dashboard.php',
        'doctor'     => 'doctor-dashboard.php',
        'pharmacist' => 'pharmacist-dashboard.php',
        'admin'      => 'admin-dashboard.php',
    ];

    // ── KEY FIX: if role is missing/invalid, destroy session and go to login
    if (!isset($map[$role])) {
        session_unset();
        session_destroy();
        header('Location: index.php');
        exit;
    }

    header('Location: ' . $map[$role]);
    exit;
}

// ─── Login ────────────────────────────────────────────────────────────────────
function loginUser($identifier, $password) {
    $db   = getDB();
    $stmt = $db->prepare(
        "SELECT * FROM users WHERE email = ? OR matric_number = ? LIMIT 1"
    );
    $stmt->bind_param("ss", $identifier, $identifier);
    $stmt->execute();
    $user = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if ($user && password_verify($password, $user['password'])) {
        // Regenerate session ID to prevent fixation attacks
        session_regenerate_id(true);

        $_SESSION['user_id'] = $user['id'];
        $_SESSION['name']    = $user['name'];
        $_SESSION['role']    = $user['role'];
        $_SESSION['email']   = $user['email'];
        $_SESSION['matric']  = $user['matric_number'];
        $_SESSION['dept']    = $user['department'];

        return ['success' => true, 'role' => $user['role']];
    }

    return ['success' => false, 'message' => 'Invalid email/matric or password.'];
}

// ─── Notifications ────────────────────────────────────────────────────────────
function getUnreadNotifications($user_id) {
    $db   = getDB();
    $stmt = $db->prepare(
        "SELECT COUNT(*) as cnt FROM notifications WHERE user_id = ? AND is_read = 0"
    );
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    return (int)($row['cnt'] ?? 0);
}

// ─── Helpers ──────────────────────────────────────────────────────────────────
function generateAppNumber() {
    return 'F-' . str_pad(mt_rand(1, 9999), 4, '0', STR_PAD_LEFT);
}

function jsonResponse($data) {
    header('Content-Type: application/json');
    echo json_encode($data);
    exit;
}
?>
