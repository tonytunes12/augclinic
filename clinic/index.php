<?php
require_once 'includes/config.php';

// Safe redirect - only if session has a valid role
$validRoles = ['student','nurse','doctor','pharmacist','admin'];
if (isLoggedIn() && in_array($_SESSION['role'] ?? '', $validRoles)) {
    redirectToDashboard();
} elseif (!empty($_SESSION['user_id'])) {
    session_unset(); session_destroy(); session_start();
}

$error   = '';
$success = '';
$tab     = 'signin'; // default tab

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // ── Sign In ───────────────────────────────────────────────────────────────
    if (($_POST['action'] ?? '') === 'login') {
        $identifier = trim($_POST['identifier'] ?? '');
        $password   = $_POST['password'] ?? '';
        if (!$identifier || !$password) {
            $error = 'Please fill in all fields.';
            $tab   = 'signin';
        } else {
            $result = loginUser($identifier, $password);
            if ($result['success']) {
                redirectToDashboard();
            } else {
                $error = $result['message'];
                $tab   = 'signin';
            }
        }
    }

    // ── Sign Up ───────────────────────────────────────────────────────────────
    if (($_POST['action'] ?? '') === 'register') {
        $tab     = 'signup';
        $name    = trim($_POST['name'] ?? '');
        $matric  = trim($_POST['matric'] ?? '');
        $email   = trim($_POST['email'] ?? '');
        $pass    = $_POST['password'] ?? '';
        $confirm = $_POST['confirm_password'] ?? '';
        $dept    = trim($_POST['department'] ?? '');
        $gender  = $_POST['gender'] ?? '';

        if (!$name || !$matric || !$email || !$pass || !$confirm) {
            $error = 'Please fill in all required fields.';
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $error = 'Please enter a valid email address.';
        } elseif (strlen($pass) < 6) {
            $error = 'Password must be at least 6 characters.';
        } elseif ($pass !== $confirm) {
            $error = 'Passwords do not match.';
        } else {
            $db     = getDB();
            $hashed = password_hash($pass, PASSWORD_BCRYPT);
            $stmt   = $db->prepare(
                "INSERT INTO users (name, email, matric_number, password, role, department, gender) VALUES (?,?,?,?,'student',?,?)"
            );
            $stmt->bind_param("ssssss", $name, $email, $matric, $hashed, $dept, $gender);
            if ($stmt->execute()) {
                $success = 'Account created successfully! You can now sign in.';
                $tab     = 'signin';
            } else {
                if (strpos($db->error, 'Duplicate') !== false) {
                    $error = 'That email or matric number is already registered.';
                } else {
                    $error = 'Registration failed. Please try again.';
                }
            }
            $stmt->close();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Clinic Portal – Adeleke University</title>
<link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@600;700&family=Source+Sans+3:wght@400;500;600&display=swap" rel="stylesheet">
<style>
*, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }

:root {
    --navy:    #1a2744;
    --crimson: #8b1a2b;
    --crimson-dark: #6d1422;
    --cream:   #f8f5f0;
    --white:   #ffffff;
    --text:    #2d3748;
    --muted:   #718096;
    --border:  #e2e8f0;
    --success: #276749;
    --success-bg: #f0fff4;
    --success-border: #c6f6d5;
    --error:   #c53030;
    --error-bg: #fff5f5;
    --error-border: #fed7d7;
}

body {
    font-family: 'Source Sans 3', sans-serif;
    background: var(--cream);
    min-height: 100vh;
    display: flex;
    align-items: center;
    justify-content: center;
    padding: 20px;
}

/* ── Card ───────────────────────────────────────────── */
.card {
    background: var(--white);
    border-radius: 16px;
    box-shadow: 0 4px 24px rgba(0,0,0,0.09), 0 1px 4px rgba(0,0,0,0.06);
    width: 100%;
    max-width: 436px;
    overflow: hidden;
}

/* ── Header ─────────────────────────────────────────── */
.card-head {
    text-align: center;
    padding: 36px 40px 20px;
}

.logo {
    width: 54px; height: 54px;
    background: var(--crimson);
    border-radius: 50%;
    display: flex; align-items: center; justify-content: center;
    margin: 0 auto 16px;
    color: white;
}

.card-head h1 {
    font-family: 'Playfair Display', serif;
    font-size: 1.65rem;
    color: var(--navy);
    margin-bottom: 4px;
}

.card-head p {
    font-size: 0.875rem;
    color: var(--muted);
}

/* ── Tab switcher ───────────────────────────────────── */
.tabs {
    display: flex;
    margin: 0 32px 0;
    background: #f0ece6;
    border-radius: 10px;
    padding: 4px;
    gap: 4px;
}

.tab-btn {
    flex: 1;
    padding: 9px 0;
    border: none;
    background: transparent;
    border-radius: 8px;
    font-family: 'Source Sans 3', sans-serif;
    font-size: 0.9rem;
    font-weight: 600;
    color: var(--muted);
    cursor: pointer;
    transition: all 0.2s;
}

.tab-btn.active {
    background: var(--white);
    color: var(--navy);
    box-shadow: 0 1px 6px rgba(0,0,0,0.1);
}

/* ── Form area ──────────────────────────────────────── */
.form-section {
    display: none;
    padding: 24px 32px 32px;
}

.form-section.active { display: block; }

/* ── Alert ──────────────────────────────────────────── */
.alert {
    padding: 10px 14px;
    border-radius: 8px;
    font-size: 0.875rem;
    margin-bottom: 16px;
    display: flex;
    align-items: flex-start;
    gap: 8px;
}

.alert svg { flex-shrink: 0; margin-top: 1px; }
.alert-error   { background: var(--error-bg);   color: var(--error);   border: 1px solid var(--error-border); }
.alert-success { background: var(--success-bg); color: var(--success); border: 1px solid var(--success-border); }

/* ── Form group ─────────────────────────────────────── */
.form-group { margin-bottom: 14px; }

.form-group label {
    display: block;
    font-size: 0.875rem;
    font-weight: 600;
    color: var(--text);
    margin-bottom: 6px;
}

.input-wrap { position: relative; }

.input-wrap svg.input-icon {
    position: absolute;
    left: 12px; top: 50%; transform: translateY(-50%);
    pointer-events: none;
    color: var(--muted);
}

.form-group input,
.form-group select {
    width: 100%;
    padding: 10px 14px;
    border: 1.5px solid var(--border);
    border-radius: 8px;
    font-family: 'Source Sans 3', sans-serif;
    font-size: 0.9rem;
    color: var(--text);
    background: var(--white);
    transition: border-color 0.15s, box-shadow 0.15s;
    outline: none;
    appearance: none;
}

.input-wrap input { padding-left: 38px; }

.form-group input:focus,
.form-group select:focus {
    border-color: var(--crimson);
    box-shadow: 0 0 0 3px rgba(139,26,43,0.1);
}

/* Show/hide password toggle */
.pw-toggle {
    position: absolute;
    right: 12px; top: 50%; transform: translateY(-50%);
    background: none; border: none; cursor: pointer;
    color: var(--muted); padding: 2px;
    display: flex; align-items: center;
}

.pw-toggle:hover { color: var(--navy); }

.form-row {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 10px;
}

/* Extras row */
.form-extras {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 18px;
    font-size: 0.84rem;
}

.check-label {
    display: flex;
    align-items: center;
    gap: 7px;
    color: var(--muted);
    cursor: pointer;
    user-select: none;
}

.check-label input[type="checkbox"] {
    width: 15px; height: 15px;
    border: 1.5px solid var(--border);
    border-radius: 3px;
    accent-color: var(--crimson);
    cursor: pointer;
    flex-shrink: 0;
}

/* ── Submit button ──────────────────────────────────── */
.btn-submit {
    width: 100%;
    padding: 13px;
    background: var(--crimson);
    color: white;
    border: none;
    border-radius: 8px;
    font-family: 'Source Sans 3', sans-serif;
    font-size: 0.95rem;
    font-weight: 600;
    cursor: pointer;
    transition: background 0.15s, transform 0.1s;
    margin-top: 4px;
}

.btn-submit:hover  { background: var(--crimson-dark); }
.btn-submit:active { transform: scale(0.98); }

/* ── Divider ────────────────────────────────────────── */
.divider {
    display: flex;
    align-items: center;
    gap: 10px;
    margin: 16px 0;
    color: var(--muted);
    font-size: 0.78rem;
}

.divider::before,
.divider::after {
    content: '';
    flex: 1;
    height: 1px;
    background: var(--border);
}

/* Tablet */
@media (max-width: 600px) {
    body { padding: 0; align-items: flex-end; background: var(--navy); }
    .card { border-radius: 20px 20px 0 0; max-width: 100%; min-height: 88vh; box-shadow: 0 -6px 30px rgba(0,0,0,0.2); }
    .card-head { padding: 28px 24px 16px; }
    .tabs { margin: 0 20px; }
    .form-section { padding: 20px 24px 40px; }
    .form-row { grid-template-columns: 1fr; }
    .card-head h1 { font-size: 1.45rem; }
}
/* Small mobile */
@media (max-width: 380px) {
    .card-head { padding: 22px 18px 14px; }
    .tabs { margin: 0 14px; }
    .form-section { padding: 16px 18px 36px; }
    .form-group input, .form-group select { font-size: 0.875rem; }
    .btn-submit { padding: 12px; font-size: 0.9rem; }
}
</style>
</head>
<body>

<div class="card">

    <!-- Header -->
    <div class="card-head">
        <div class="logo">
            <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="white" stroke-width="2" stroke-linecap="round">
                <circle cx="12" cy="12" r="10"/>
                <line x1="12" y1="8" x2="12" y2="16"/>
                <line x1="8" y1="12" x2="16" y2="12"/>
            </svg>
        </div>
        <h1>Clinic Portal</h1>
        <p>Adeleke University</p>
    </div>

    <!-- Tabs -->
    <div class="tabs">
        <button class="tab-btn <?= $tab === 'signin' ? 'active' : '' ?>" id="tab-signin" onclick="switchTab('signin')">Sign In</button>
        <button class="tab-btn <?= $tab === 'signup' ? 'active' : '' ?>" id="tab-signup" onclick="switchTab('signup')">Sign Up</button>
    </div>

    <!-- ── SIGN IN ─────────────────────────────────────────────────── -->
    <div class="form-section <?= $tab === 'signin' ? 'active' : '' ?>" id="section-signin">

        <?php if ($error && $_POST['action'] === 'login'): ?>
        <div class="alert alert-error">
            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>
            <?= htmlspecialchars($error) ?>
        </div>
        <?php endif; ?>

        <?php if ($success): ?>
        <div class="alert alert-success">
            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><polyline points="20 6 9 17 4 12"/></svg>
            <?= htmlspecialchars($success) ?>
        </div>
        <?php endif; ?>

        <form method="POST" autocomplete="on">
            <input type="hidden" name="action" value="login">

            <div class="form-group">
                <label for="identifier">Email or Matric Number</label>
                <div class="input-wrap">
                    <svg class="input-icon" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"><path d="M20 21v-2a4 4 0 00-4-4H8a4 4 0 00-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
                    <input type="text" id="identifier" name="identifier"
                        placeholder="Enter your email or matric number"
                        value="<?= htmlspecialchars($_POST['identifier'] ?? '') ?>"
                        autocomplete="username" required>
                </div>
            </div>

            <div class="form-group">
                <label for="password-signin">Password</label>
                <div class="input-wrap">
                    <svg class="input-icon" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"><rect x="3" y="11" width="18" height="11" rx="2"/><path d="M7 11V7a5 5 0 0110 0v4"/></svg>
                    <input type="password" id="password-signin" name="password"
                        placeholder="Enter your password"
                        autocomplete="current-password" required>
                    <button type="button" class="pw-toggle" onclick="togglePw('password-signin', this)" title="Show/hide password">
                        <svg width="16" height="16" id="eye-signin" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
                    </button>
                </div>
            </div>

            <div class="form-extras">
                <label class="check-label">
                    <input type="checkbox" name="remember"> Remember me
                </label>
                <label class="check-label" style="cursor:pointer" onclick="togglePw('password-signin', document.querySelector('#eye-signin').closest('button'))">
                    <input type="checkbox" id="show-pw-check" onchange="togglePw('password-signin', this)"> Show password
                </label>
            </div>

            <button type="submit" class="btn-submit">Sign In</button>
        </form>
    </div>

    <!-- ── SIGN UP ─────────────────────────────────────────────────── -->
    <div class="form-section <?= $tab === 'signup' ? 'active' : '' ?>" id="section-signup">

        <?php if ($error && ($_POST['action'] ?? '') === 'register'): ?>
        <div class="alert alert-error">
            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>
            <?= htmlspecialchars($error) ?>
        </div>
        <?php endif; ?>

        <form method="POST" autocomplete="off">
            <input type="hidden" name="action" value="register">

            <div class="form-group">
                <label>Full Name *</label>
                <div class="input-wrap">
                    <svg class="input-icon" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"><path d="M20 21v-2a4 4 0 00-4-4H8a4 4 0 00-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
                    <input type="text" name="name" placeholder="e.g. Anthony Oyetunde"
                        value="<?= htmlspecialchars($_POST['name'] ?? '') ?>" required>
                </div>
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label>Matric Number *</label>
                    <input type="text" name="matric" placeholder="e.g. 23/0235"
                        value="<?= htmlspecialchars($_POST['matric'] ?? '') ?>" required>
                </div>
                <div class="form-group">
                    <label>Gender</label>
                    <select name="gender">
                        <option value="">Select</option>
                        <option value="Male"   <?= ($_POST['gender'] ?? '') === 'Male'   ? 'selected' : '' ?>>Male</option>
                        <option value="Female" <?= ($_POST['gender'] ?? '') === 'Female' ? 'selected' : '' ?>>Female</option>
                        <option value="Other"  <?= ($_POST['gender'] ?? '') === 'Other'  ? 'selected' : '' ?>>Other</option>
                    </select>
                </div>
            </div>

            <div class="form-group">
                <label>Email Address *</label>
                <div class="input-wrap">
                    <svg class="input-icon" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"><path d="M4 4h16c1.1 0 2 .9 2 2v12c0 1.1-.9 2-2 2H4c-1.1 0-2-.9-2-2V6c0-1.1.9-2 2-2z"/><polyline points="22 6 12 13 2 6"/></svg>
                    <input type="email" name="email" placeholder="your@email.com"
                        value="<?= htmlspecialchars($_POST['email'] ?? '') ?>" required>
                </div>
            </div>

            <div class="form-group">
                <label>Department</label>
                <input type="text" name="department" placeholder="e.g. Computer Science"
                    value="<?= htmlspecialchars($_POST['department'] ?? '') ?>">
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label>Password *</label>
                    <div class="input-wrap">
                        <svg class="input-icon" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"><rect x="3" y="11" width="18" height="11" rx="2"/><path d="M7 11V7a5 5 0 0110 0v4"/></svg>
                        <input type="password" name="password" id="pw-new" placeholder="Min. 6 chars" required>
                    </div>
                </div>
                <div class="form-group">
                    <label>Confirm *</label>
                    <div class="input-wrap">
                        <svg class="input-icon" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"><rect x="3" y="11" width="18" height="11" rx="2"/><path d="M7 11V7a5 5 0 0110 0v4"/></svg>
                        <input type="password" name="confirm_password" id="pw-confirm" placeholder="Repeat" required>
                    </div>
                </div>
            </div>

            <!-- Password match indicator -->
            <div id="pw-match" style="font-size:0.78rem;margin-bottom:10px;min-height:18px"></div>

            <button type="submit" class="btn-submit">Create Account</button>
        </form>
    </div>

</div><!-- /card -->

<script>
function switchTab(tab) {
    document.getElementById('section-signin').classList.toggle('active', tab === 'signin');
    document.getElementById('section-signup').classList.toggle('active', tab === 'signup');
    document.getElementById('tab-signin').classList.toggle('active', tab === 'signin');
    document.getElementById('tab-signup').classList.toggle('active', tab === 'signup');
}

function togglePw(inputId, btn) {
    const inp = document.getElementById(inputId);
    if (!inp) return;
    const showing = inp.type === 'text';
    inp.type = showing ? 'password' : 'text';
}

// Password match live check
const pwNew     = document.getElementById('pw-new');
const pwConfirm = document.getElementById('pw-confirm');
const pwMatch   = document.getElementById('pw-match');

function checkMatch() {
    if (!pwConfirm.value) { pwMatch.textContent = ''; return; }
    const ok = pwNew.value === pwConfirm.value;
    pwMatch.textContent = ok ? '✓ Passwords match' : '✗ Passwords do not match';
    pwMatch.style.color = ok ? '#276749' : '#c53030';
}

if (pwNew)     pwNew.addEventListener('input', checkMatch);
if (pwConfirm) pwConfirm.addEventListener('input', checkMatch);
</script>
</body>
</html>
