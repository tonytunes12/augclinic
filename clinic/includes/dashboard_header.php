<?php
require_once __DIR__ . '/icons.php';

// ── Role config ───────────────────────────────────────────────────────────────
$userRole    = $_SESSION['role']   ?? 'student';
$userName    = $_SESSION['name']   ?? 'User';
$userMatric  = $_SESSION['matric'] ?? '';
$userEmail   = $_SESSION['email']  ?? '';
$notifCount  = isLoggedIn() ? getUnreadNotifications($_SESSION['user_id']) : 0;
$currentDate = date('D, d M Y');

// Role colour palette  (accent = sidebar active bg, light = topbar pill bg)
$palette = [
    'student'    => ['accent' => '#8b1a2b', 'light' => '#fff0f2', 'label' => 'Student'],
    'nurse'      => ['accent' => '#1a5c3a', 'light' => '#f0faf5', 'label' => 'Front Desk · Nurse'],
    'doctor'     => ['accent' => '#1a3a8b', 'light' => '#f0f4ff', 'label' => 'Doctor · Clinic'],
    'pharmacist' => ['accent' => '#7a5a1a', 'light' => '#fffbf0', 'label' => 'Pharmacist'],
    'admin'      => ['accent' => '#4a1a8b', 'light' => '#f8f0ff', 'label' => 'Administrator'],
];
$p           = $palette[$userRole] ?? $palette['student'];
$accentColor = $p['accent'];
$accentLight = $p['light'];
$roleLabel   = $p['label'];

// Initials
$initials = '';
foreach (explode(' ', trim($userName)) as $part) {
    $initials .= strtoupper($part[0] ?? '');
}
$initials = substr($initials, 0, 2);
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= htmlspecialchars($pageTitle ?? 'AUC Clinic') ?></title>
<link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@500;600;700&family=Source+Sans+3:wght@300;400;500;600&display=swap" rel="stylesheet">
<style>
/* ── Reset ─────────────────────────────────────────────────────────── */
*, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }

/* ── Variables ─────────────────────────────────────────────────────── */
:root {
    --navy:        #1a2744;
    --navy-hover:  #243057;
    --cream:       #f8f5f0;
    --white:       #ffffff;
    --text:        #2d3748;
    --muted:       #718096;
    --border:      #e2e8f0;
    --accent:      <?= $accentColor ?>;
    --accent-light:<?= $accentLight ?>;
    --sidebar-w:   272px;
    --topbar-h:    64px;
    --success:     #276749;
    --warning:     #b7791f;
    --danger:      #c53030;
    --danger-bg:   #fff5f5;
    --danger-bd:   #fed7d7;
}

body {
    font-family: 'Source Sans 3', sans-serif;
    background: var(--cream);
    color: var(--text);
    display: flex;
    min-height: 100vh;
    overflow-x: hidden;
}

/* ══════════════════════════════════════════════════════
   SIDEBAR
══════════════════════════════════════════════════════ */
.sidebar {
    width: var(--sidebar-w);
    background: var(--navy);
    height: 100vh;
    height: 100dvh;
    display: flex;
    flex-direction: column;
    position: fixed;
    top: 0; left: 0;
    z-index: 100;
    transition: transform 0.28s cubic-bezier(.4,0,.2,1);
    overflow: hidden;
}

/* Brand */
.sidebar-brand {
    padding: 18px 16px;
    display: flex;
    align-items: center;
    gap: 11px;
    border-bottom: 1px solid rgba(255,255,255,0.07);
}

.brand-icon {
    width: 38px; height: 38px;
    background: var(--accent);
    border-radius: 9px;
    display: flex; align-items: center; justify-content: center;
    flex-shrink: 0;
    color: white;
}

.brand-text h2 {
    font-family: 'Playfair Display', serif;
    font-size: 0.975rem;
    color: #ffffff;
    line-height: 1.2;
    letter-spacing: 0.01em;
}

.brand-text span {
    display: block;
    font-size: 0.65rem;
    color: rgba(255,255,255,0.42);
    text-transform: uppercase;
    letter-spacing: 0.1em;
    margin-top: 1px;
}

/* User card */
.sidebar-user {
    margin: 12px 10px;
    background: rgba(255,255,255,0.07);
    border-radius: 10px;
    padding: 12px 13px;
    display: flex;
    align-items: center;
    gap: 10px;
}

.user-avatar {
    width: 36px; height: 36px;
    background: var(--accent);
    border-radius: 50%;
    display: flex; align-items: center; justify-content: center;
    font-weight: 700;
    color: white;
    font-size: 0.8rem;
    flex-shrink: 0;
    letter-spacing: 0.02em;
}

.user-info { flex: 1; min-width: 0; }

.user-info strong {
    display: block;
    color: #ffffff;
    font-size: 0.85rem;
    font-weight: 600;
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
}

.user-info small {
    color: rgba(255,255,255,0.42);
    font-size: 0.7rem;
    display: block;
    margin-top: 1px;
}

.role-badge {
    background: rgba(255,255,255,0.13);
    color: rgba(255,255,255,0.85);
    font-size: 0.62rem;
    padding: 3px 9px;
    border-radius: 20px;
    text-transform: uppercase;
    letter-spacing: 0.06em;
    font-weight: 600;
    white-space: nowrap;
    flex-shrink: 0;
}

/* Nav */
.sidebar-nav {
    flex: 1;
    padding: 6px 10px;
    overflow-y: auto;
}

.nav-item {
    display: flex;
    align-items: center;
    gap: 11px;
    padding: 11px 13px;
    border-radius: 8px;
    color: rgba(255,255,255,0.55);
    text-decoration: none;
    font-size: 0.875rem;
    font-weight: 500;
    transition: background 0.15s, color 0.15s;
    margin-bottom: 6px;
    cursor: pointer;
    border: none;
    background: transparent;
    width: 100%;
    text-align: left;
    position: relative;
}

.nav-item svg { flex-shrink: 0; }

.nav-item:hover {
    background: rgba(255,255,255,0.07);
    color: rgba(255,255,255,0.88);
}

.nav-item.active {
    background: var(--accent);
    color: #ffffff;
}

.nav-item.active svg { opacity: 1; }

/* Left accent bar on active */
.nav-item.active::before {
    content: '';
    position: absolute;
    left: 0; top: 25%; bottom: 25%;
    width: 3px;
    background: rgba(255,255,255,0.6);
    border-radius: 0 2px 2px 0;
}

.nav-label { flex: 1; }

.nav-badge {
    margin-left: auto;
    background: #e53e3e;
    color: white;
    font-size: 0.68rem;
    font-weight: 700;
    min-width: 19px; height: 19px;
    border-radius: 10px;
    display: flex; align-items: center; justify-content: center;
    padding: 0 5px;
    flex-shrink: 0;
}

/* Sidebar footer */
.sidebar-footer {
    padding: 10px;
    border-top: 1px solid rgba(255,255,255,0.07);
}

.sign-out-btn {
    display: flex;
    align-items: center;
    gap: 10px;
    width: 100%;
    padding: 10px 13px;
    background: transparent;
    border: none;
    border-radius: 8px;
    color: rgba(255,255,255,0.42);
    font-family: 'Source Sans 3', sans-serif;
    font-size: 0.875rem;
    cursor: pointer;
    transition: all 0.15s;
    text-decoration: none;
}

.sign-out-btn:hover {
    background: rgba(255,255,255,0.07);
    color: rgba(255,255,255,0.75);
}

/* ══════════════════════════════════════════════════════
   MAIN CONTENT
══════════════════════════════════════════════════════ */
.main {
    margin-left: var(--sidebar-w);
    flex: 1;
    display: flex;
    flex-direction: column;
    min-height: 100vh;
}

/* Topbar */
.topbar {
    background: var(--white);
    border-bottom: 1px solid var(--border);
    height: var(--topbar-h);
    padding: 0 28px;
    display: flex;
    align-items: center;
    justify-content: space-between;
    position: sticky;
    top: 0;
    z-index: 50;
}

.topbar-left { display: flex; align-items: center; gap: 14px; }

.hamburger {
    display: none;
    background: none;
    border: none;
    cursor: pointer;
    padding: 4px;
    color: var(--muted);
    border-radius: 6px;
}

.hamburger:hover { background: var(--cream); }

.page-title {
    font-family: 'Playfair Display', serif;
    font-size: 1.25rem;
    color: var(--navy);
    font-weight: 600;
}

.topbar-right { display: flex; align-items: center; gap: 10px; }

.role-pill {
    background: var(--accent-light);
    color: var(--accent);
    font-size: 0.75rem;
    font-weight: 600;
    padding: 5px 13px;
    border-radius: 20px;
    text-transform: uppercase;
    letter-spacing: 0.05em;
    border: 1px solid rgba(0,0,0,0.06);
}

/* Notification button */
.notif-wrap { position: relative; }

.notif-btn {
    width: 36px; height: 36px;
    background: var(--white);
    border: 1px solid var(--border);
    border-radius: 8px;
    display: flex; align-items: center; justify-content: center;
    cursor: pointer;
    color: var(--muted);
    position: relative;
    transition: border-color 0.15s, color 0.15s;
}

.notif-btn:hover { border-color: var(--accent); color: var(--accent); }

.notif-count {
    position: absolute;
    top: -5px; right: -5px;
    background: #e53e3e;
    color: white;
    font-size: 0.62rem;
    font-weight: 700;
    min-width: 17px; height: 17px;
    border-radius: 10px;
    display: flex; align-items: center; justify-content: center;
    padding: 0 3px;
    border: 2px solid white;
}

/* Notification dropdown */
.notif-dropdown {
    display: none;
    position: absolute;
    top: calc(100% + 10px);
    right: 0;
    width: 320px;
    background: var(--white);
    border: 1px solid var(--border);
    border-radius: 12px;
    box-shadow: 0 10px 40px rgba(0,0,0,0.13);
    z-index: 300;
    overflow: hidden;
}

.notif-dropdown.open { display: block; }

.notif-dd-head {
    padding: 13px 16px;
    border-bottom: 1px solid var(--border);
    display: flex; align-items: center; justify-content: space-between;
}

.notif-dd-head span { font-weight: 700; font-size: 0.875rem; color: var(--navy); }

.notif-mark-all {
    background: none; border: none;
    font-size: 0.75rem; color: var(--accent);
    cursor: pointer; font-family: 'Source Sans 3', sans-serif;
    font-weight: 600; padding: 2px 6px; border-radius: 4px;
}

.notif-mark-all:hover { background: var(--accent-light); }

.notif-list { max-height: 320px; overflow-y: auto; }

.notif-item {
    padding: 11px 16px;
    border-bottom: 1px solid var(--border);
    display: flex; gap: 10px; align-items: flex-start;
    cursor: pointer; transition: background 0.12s;
}

.notif-item:last-child { border-bottom: none; }
.notif-item:hover { background: #fafafa; }
.notif-item.unread { background: var(--accent-light); }

.notif-dot {
    width: 7px; height: 7px;
    border-radius: 50%;
    background: var(--accent);
    flex-shrink: 0;
    margin-top: 5px;
}

.notif-text-title { font-size: 0.82rem; font-weight: 600; color: var(--navy); margin-bottom: 2px; }
.notif-text-msg   { font-size: 0.76rem; color: var(--muted); line-height: 1.4; }
.notif-text-time  { font-size: 0.68rem; color: var(--muted); margin-top: 3px; }

.date-pill {
    font-size: 0.78rem;
    color: var(--muted);
    background: var(--cream);
    padding: 5px 12px;
    border-radius: 20px;
    border: 1px solid var(--border);
    white-space: nowrap;
}

/* ══════════════════════════════════════════════════════
   PAGE CONTENT
══════════════════════════════════════════════════════ */
.content { padding: 26px 28px; flex: 1; }

/* ── Cards ──────────────────────────────────────────── */
.card {
    background: var(--white);
    border-radius: 12px;
    border: 1px solid var(--border);
    overflow: hidden;
}

.card-header {
    padding: 15px 20px;
    border-bottom: 1px solid var(--border);
    display: flex; align-items: center; justify-content: space-between;
}

.card-header h3 {
    font-family: 'Playfair Display', serif;
    font-size: 1rem;
    color: var(--navy);
    font-weight: 600;
}

.card-body { padding: 20px; }

/* ── Stat cards — match screenshots exactly ─────────── */
.stats-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(190px, 1fr));
    gap: 16px;
    margin-bottom: 24px;
}

.stat-card {
    background: var(--white);
    border: 1px solid var(--border);
    border-radius: 12px;
    padding: 20px;
}

.stat-icon-wrap {
    width: 42px; height: 42px;
    border-radius: 10px;
    display: flex; align-items: center; justify-content: center;
    margin-bottom: 16px;
}

.stat-value {
    font-family: 'Playfair Display', serif;
    font-size: 2rem;
    color: var(--navy);
    line-height: 1;
    margin-bottom: 6px;
    font-weight: 600;
}

.stat-label {
    font-size: 0.7rem;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: 0.08em;
    color: var(--muted);
    margin-bottom: 3px;
}

.stat-sub { font-size: 0.78rem; color: var(--muted); }

/* ── Tables ─────────────────────────────────────────── */
.table-wrap { overflow-x: auto; }

table { width: 100%; border-collapse: collapse; }

th {
    font-size: 0.69rem;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: 0.07em;
    color: var(--muted);
    padding: 10px 16px;
    text-align: left;
    background: var(--cream);
    border-bottom: 1px solid var(--border);
    white-space: nowrap;
}

td {
    padding: 13px 16px;
    font-size: 0.875rem;
    border-bottom: 1px solid var(--border);
    color: var(--text);
    vertical-align: middle;
}

tr:last-child td { border-bottom: none; }
tbody tr:hover td { background: #fafafa; }

/* ── Status badges ──────────────────────────────────── */
.badge {
    display: inline-flex;
    align-items: center;
    gap: 5px;
    font-size: 0.69rem;
    font-weight: 700;
    padding: 3px 10px;
    border-radius: 20px;
    text-transform: uppercase;
    letter-spacing: 0.05em;
    white-space: nowrap;
}

.badge-dot {
    width: 6px; height: 6px;
    border-radius: 50%;
    background: currentColor;
    flex-shrink: 0;
}

.badge-pending      { background: #fef3c7; color: #92400e; }
.badge-approved     { background: #d1fae5; color: #065f46; }
.badge-rejected     { background: #fee2e2; color: #991b1b; }
.badge-completed    { background: #dbeafe; color: #1e40af; }
.badge-cancelled    { background: #f3f4f6; color: #4b5563; }
.badge-open         { background: #fee2e2; color: #991b1b; }
.badge-dispensed    { background: #d1fae5; color: #065f46; }
.badge-responded    { background: #dbeafe; color: #1e40af; }
.badge-in_consultation { background: #ede9fe; color: #5b21b6; }
.badge-student      { background: #dbeafe; color: #1e40af; }
.badge-nurse        { background: #d1fae5; color: #065f46; }
.badge-doctor       { background: #ede9fe; color: #5b21b6; }
.badge-pharmacist   { background: #fef3c7; color: #92400e; }
.badge-admin        { background: #fee2e2; color: #991b1b; }

/* ── Buttons ─────────────────────────────────────────── */
.btn {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    padding: 8px 16px;
    border-radius: 8px;
    font-family: 'Source Sans 3', sans-serif;
    font-size: 0.855rem;
    font-weight: 600;
    cursor: pointer;
    border: none;
    transition: all 0.15s;
    text-decoration: none;
    white-space: nowrap;
    line-height: 1;
}

.btn-primary { background: var(--accent); color: white; }
.btn-primary:hover { opacity: 0.88; }

.btn-outline {
    background: transparent;
    color: var(--accent);
    border: 1.5px solid var(--accent);
}
.btn-outline:hover { background: var(--accent-light); }

.btn-ghost {
    background: var(--cream);
    color: var(--text);
    border: 1px solid var(--border);
}
.btn-ghost:hover { background: #ede9e2; }

.btn-danger { background: #e53e3e; color: white; }
.btn-danger:hover { background: #c53030; }

.btn-sm { padding: 6px 12px; font-size: 0.8rem; }
.btn-xs { padding: 4px 10px; font-size: 0.75rem; }

/* ── Modal ───────────────────────────────────────────── */
.modal-overlay {
    display: none;
    position: fixed;
    inset: 0;
    background: rgba(0,0,0,0.45);
    z-index: 200;
    align-items: center;
    justify-content: center;
    padding: 20px;
    backdrop-filter: blur(2px);
}

.modal-overlay.open { display: flex; }

.modal {
    background: var(--white);
    border-radius: 14px;
    width: 100%;
    max-width: 540px;
    max-height: 90vh;
    overflow-y: auto;
    box-shadow: 0 20px 60px rgba(0,0,0,0.2);
}

.modal-header {
    padding: 18px 22px;
    border-bottom: 1px solid var(--border);
    display: flex; align-items: center; justify-content: space-between;
    position: sticky; top: 0; background: white; z-index: 1;
}

.modal-header h3 {
    font-family: 'Playfair Display', serif;
    font-size: 1.1rem;
    color: var(--navy);
}

.modal-close {
    width: 30px; height: 30px;
    background: var(--cream);
    border: none;
    border-radius: 6px;
    cursor: pointer;
    color: var(--muted);
    display: flex; align-items: center; justify-content: center;
    transition: background 0.15s;
}

.modal-close:hover { background: #ede9e2; color: var(--text); }

.modal-body    { padding: 22px; }

.modal-footer {
    padding: 14px 22px;
    border-top: 1px solid var(--border);
    display: flex; justify-content: flex-end; gap: 8px;
}

/* ── Forms inside modals/cards ───────────────────────── */
.form-group { margin-bottom: 15px; }

.form-group label {
    display: block;
    font-size: 0.75rem;
    font-weight: 700;
    color: var(--muted);
    text-transform: uppercase;
    letter-spacing: 0.06em;
    margin-bottom: 6px;
}

.form-group input,
.form-group select,
.form-group textarea {
    width: 100%;
    padding: 10px 13px;
    border: 1.5px solid var(--border);
    border-radius: 8px;
    font-family: 'Source Sans 3', sans-serif;
    font-size: 0.9rem;
    color: var(--text);
    outline: none;
    transition: border-color 0.15s, box-shadow 0.15s;
    background: white;
    appearance: none;
}

.form-group textarea { resize: vertical; min-height: 90px; }

.form-group input:focus,
.form-group select:focus,
.form-group textarea:focus {
    border-color: var(--accent);
    box-shadow: 0 0 0 3px rgba(139,26,43,0.08);
}

.form-row { display: grid; grid-template-columns: 1fr 1fr; gap: 12px; }

/* ── Alert banner (dark navy hero card) ───────────────── */
.alert-banner {
    padding: 18px 22px;
    border-radius: 12px;
    margin-bottom: 20px;
    display: flex;
    align-items: center;
    gap: 16px;
}

.alert-banner.navy { background: var(--navy); color: white; }
.alert-banner.danger { background: #fff5f5; border: 1px solid #fed7d7; color: var(--danger); }

/* ── Empty state ──────────────────────────────────────── */
.empty-state {
    text-align: center;
    padding: 52px 20px;
    color: var(--muted);
}

.empty-icon {
    width: 52px; height: 52px;
    background: var(--cream);
    border-radius: 50%;
    display: flex; align-items: center; justify-content: center;
    margin: 0 auto 14px;
    color: var(--muted);
}

.empty-state p { font-size: 0.9rem; margin-bottom: 4px; }
.empty-state small { font-size: 0.8rem; }

/* ── Flash message ────────────────────────────────────── */
.flash {
    padding: 10px 14px;
    border-radius: 8px;
    font-size: 0.875rem;
    margin-bottom: 14px;
    display: flex; align-items: flex-start; gap: 8px;
}

.flash svg { flex-shrink: 0; margin-top: 1px; }
.flash-ok  { background: #f0fff4; color: #276749; border: 1px solid #c6f6d5; }
.flash-err { background: #fff5f5; color: #c53030; border: 1px solid #fed7d7; }

/* ── Mobile overlay ───────────────────────────────────── */
.sidebar-overlay {
    display: none;
    position: fixed; inset: 0;
    background: rgba(0,0,0,0.5);
    z-index: 99;
}

/* ── Sidebar nav scrollbar styling ──────────────────── */
.sidebar-nav::-webkit-scrollbar {
    width: 5px;
}

.sidebar-nav::-webkit-scrollbar-track {
    background: rgba(255,255,255,0.03);
    border-radius: 3px;
}

.sidebar-nav::-webkit-scrollbar-thumb {
    background: rgba(255,255,255,0.15);
    border-radius: 3px;
}

.sidebar-nav::-webkit-scrollbar-thumb:hover {
    background: rgba(255,255,255,0.25);
}

/* ════════════════════════════════════════════════════════
   RESPONSIVE — Tablet (≤900px)
════════════════════════════════════════════════════════ */
@media (max-width: 900px) {
    /* Sidebar slides in from left with proper mobile handling */
    .sidebar {
        width: 100%;
        max-width: 280px;
        transform: translateX(-100%);
        box-shadow: none;
        overflow-y: auto;
        -webkit-overflow-scrolling: touch;
    }
    .sidebar.open {
        transform: translateX(0);
        box-shadow: 4px 0 24px rgba(0,0,0,0.25);
    }
    
    /* Overlay style */
    .sidebar-overlay { 
        position: fixed;
        inset: 0;
        display: none;
        background: rgba(0,0,0,0.5);
        z-index: 99;
        backdrop-filter: blur(2px);
    }
    .sidebar-overlay.open { 
        display: block;
    }

    /* Main takes full width */
    .main { margin-left: 0; }
    .hamburger { display: flex; }

    /* Topbar */
    .topbar { padding: 0 16px; height: 58px; }
    .page-title { font-size: 1.1rem; }

    /* Content padding */
    .content { padding: 16px; }

    /* Stats grid — 2 columns on tablet */
    .stats-grid { grid-template-columns: repeat(2, 1fr); gap: 12px; }

    /* Form rows collapse */
    .form-row { grid-template-columns: 1fr; gap: 0; }

    /* Tables — horizontal scroll */
    .table-wrap { overflow-x: auto; -webkit-overflow-scrolling: touch; }
    table { min-width: 500px; }

    /* Modals full width */
    .modal { max-width: 100% !important; border-radius: 14px 14px 0 0; }
    .modal-overlay { align-items: flex-end; padding: 0; }

    /* Notification dropdown */
    .notif-dropdown { width: 300px; right: -10px; }

    /* Hide date pill */
    .date-pill { display: none; }

    /* Two-column grids collapse */
    .two-col,
    .overview-grid,
    .chart-grid,
    .staff-grid,
    .consult-grid,
    .profile-grid { grid-template-columns: 1fr !important; }

    /* Info grid inside profile */
    .info-grid { grid-template-columns: 1fr 1fr !important; }
}

/* ════════════════════════════════════════════════════════
   RESPONSIVE — Mobile (≤600px)
════════════════════════════════════════════════════════ */
@media (max-width: 600px) {
    /* Sidebar mobile optimization */
    .sidebar {
        max-width: 85vw;
    }
    .sidebar-nav {
        padding: 8px 6px;
    }
    .nav-item {
        padding: 12px 12px;
        min-height: 44px;
        font-size: 0.9rem;
        gap: 12px;
    }
    .sidebar-user {
        margin: 10px 8px;
        padding: 11px 12px;
    }
    .user-info strong {
        font-size: 0.8rem;
    }
    .sidebar-brand {
        padding: 16px 14px;
    }
    
    /* Role pill hidden */
    .role-pill { display: none; }

    /* Stats — 2 cols still fine but tighter */
    .stats-grid { grid-template-columns: 1fr 1fr; gap: 10px; }
    .stat-card { padding: 14px; }
    .stat-value { font-size: 1.6rem; }
    .stat-icon-wrap { width: 36px; height: 36px; margin-bottom: 12px; }

    /* Cards */
    .card-header { padding: 12px 14px; flex-wrap: wrap; gap: 8px; }
    .card-body { padding: 14px; }
    .modal-body { padding: 16px; }
    .modal-footer { padding: 12px 16px; }
    .modal-header { padding: 14px 16px; }

    /* Table min-width smaller so less scroll needed */
    table { min-width: 420px; }
    th, td { padding: 10px 12px; }

    /* Buttons */
    .btn { padding: 8px 13px; font-size: 0.82rem; }
    .btn-sm { padding: 5px 10px; font-size: 0.77rem; }

    /* Alert banner stacks */
    .alert-banner { flex-direction: column; gap: 10px; }

    /* Info grid in profile — 1 col */
    .info-grid { grid-template-columns: 1fr !important; }

    /* Notification dropdown full width */
    .notif-dropdown { width: calc(100vw - 32px); right: -50px; }

    /* Topbar adjustments */
    .topbar { height: 54px; }
    .page-title { font-size: 1rem; }

    /* Filter buttons wrap nicely */
    .filter-btn { padding: 5px 12px; font-size: 0.77rem; }
}

/* ════════════════════════════════════════════════════════
   RESPONSIVE — Small mobile (≤380px)
════════════════════════════════════════════════════════ */
@media (max-width: 380px) {
    /* Sidebar adjustments for very small screens */
    .sidebar {
        max-width: 90vw;
    }
    .sidebar-brand {
        padding: 14px 12px;
    }
    .sidebar-brand h2 {
        font-size: 0.9rem;
    }
    .sidebar-nav {
        padding: 6px 4px;
    }
    .nav-item {
        padding: 10px 10px;
        min-height: 40px;
        font-size: 0.85rem;
        gap: 10px;
        margin-bottom: 4px;
    }
    .nav-item svg {
        width: 18px;
        height: 18px;
    }
    .sidebar-user {
        margin: 8px 6px;
        padding: 10px 10px;
    }
    .user-avatar {
        width: 32px;
        height: 32px;
        font-size: 0.7rem;
    }
    .user-info strong {
        font-size: 0.75rem;
    }
    .role-badge {
        font-size: 0.55rem;
    }
    
    .stats-grid { grid-template-columns: 1fr 1fr; gap: 8px; }
    .stat-value { font-size: 1.4rem; }
    .stat-label { font-size: 0.62rem; }
    .stat-sub { font-size: 0.7rem; }
    .content { padding: 12px; }
    .card-header h3 { font-size: 0.92rem; }
    table { min-width: 380px; }
    .hamburger { padding: 2px; }
    .topbar { padding: 0 12px; }
}

/* ── Table scroll hint on mobile ── */
.table-wrap {
    overflow-x: auto;
    -webkit-overflow-scrolling: touch;
    border-radius: 0 0 12px 12px;
}

/* Scrollbar styling */
.table-wrap::-webkit-scrollbar { height: 4px; }
.table-wrap::-webkit-scrollbar-track { background: var(--cream); }
.table-wrap::-webkit-scrollbar-thumb { background: var(--border); border-radius: 2px; }

/* ── Touch-friendly nav items ── */
@media (hover: none) and (max-width: 900px) {
    .nav-item { 
        min-height: 44px;
        padding: 12px 13px;
    }
    .btn { min-height: 38px; }
    .notif-btn { min-height: 44px; min-width: 44px; }
    .hamburger { min-height: 44px; min-width: 44px; padding: 6px; }
}

/* ── Mobile-specific overlay and sidebar fix ── */
@media (max-width: 900px) {
    body {
        overflow-x: hidden;
    }
    
    .sidebar-overlay {
        position: fixed;
        top: 0;
        left: 0;
        right: 0;
        bottom: 0;
        width: 100%;
        height: 100%;
        height: 100dvh;
    }
    
    /* Prevent body scroll when sidebar is open */
    body.sidebar-open {
        overflow: hidden;
    }
}

/* ── Print styles ── */
@media print {
    .sidebar, .topbar, .notif-wrap, .date-pill,
    .btn, .filter-btn, .modal-overlay { display: none !important; }
    .main { margin-left: 0 !important; }
    .content { padding: 0 !important; }
    .card { box-shadow: none !important; border: 1px solid #ddd !important; }
}

</style>
</head>
<body>

<!-- Mobile overlay -->
<div class="sidebar-overlay" id="sidebarOverlay" onclick="closeSidebar()"></div>

<!-- ══ SIDEBAR ══════════════════════════════════════════ -->
<aside class="sidebar" id="sidebar">

    <!-- Brand -->
    <div class="sidebar-brand">
        <div class="brand-icon">
            <?php echo icon('activity', 18, 'white'); ?>
        </div>
        <div class="brand-text">
            <h2>AUC Clinic</h2>
            <span><?= strtoupper($userRole) ?> PORTAL</span>
        </div>
    </div>

    <!-- User card -->
    <div class="sidebar-user">
        <div class="user-avatar"><?= $initials ?></div>
        <div class="user-info">
            <strong><?= htmlspecialchars($userName) ?></strong>
            <small><?= htmlspecialchars($userMatric ?: $userEmail) ?><?= $userMatric ? ' · F-0001' : '' ?></small>
        </div>
        <span class="role-badge"><?= ucfirst($userRole) ?></span>
    </div>

    <!-- Nav links (injected per-page) -->
    <nav class="sidebar-nav" id="sidebarNav">
        <?= $sidebarNav ?? '' ?>
    </nav>

    <!-- Sign out -->
    <div class="sidebar-footer">
        <a href="logout.php" class="sign-out-btn">
            <?php echo icon('logout', 16, 'currentColor'); ?>
            <span>Sign out</span>
        </a>
    </div>

</aside>

<!-- ══ MAIN ═════════════════════════════════════════════ -->
<main class="main">

    <!-- Topbar -->
    <div class="topbar">
        <div class="topbar-left">
            <button class="hamburger" onclick="openSidebar()" aria-label="Menu">
                <?php echo icon('menu', 22, 'currentColor'); ?>
            </button>
            <span class="page-title" id="pageTitle"><?= htmlspecialchars($activeNav ?? 'Overview') ?></span>
        </div>
        <div class="topbar-right">
            <span class="role-pill"><?= htmlspecialchars($roleLabel) ?></span>

            <!-- Notifications -->
            <div class="notif-wrap">
                <button class="notif-btn" id="notifBtn" onclick="toggleNotif(event)" aria-label="Notifications">
                    <?php echo icon('bell', 16, 'currentColor'); ?>
                    <?php if ($notifCount > 0): ?>
                    <span class="notif-count" id="notifCount"><?= $notifCount ?></span>
                    <?php endif; ?>
                </button>
                <div class="notif-dropdown" id="notifDropdown">
                    <div class="notif-dd-head">
                        <span>Notifications</span>
                        <button class="notif-mark-all" onclick="markAllRead()">Mark all read</button>
                    </div>
                    <div class="notif-list" id="notifList">
                        <div style="padding:20px;text-align:center;color:var(--muted);font-size:0.85rem">Loading…</div>
                    </div>
                </div>
            </div>

            <span class="date-pill"><?= $currentDate ?></span>
        </div>
    </div>

    <!-- Page content starts here -->
    <div class="content">
