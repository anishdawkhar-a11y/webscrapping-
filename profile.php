<?php
session_start();

if (!isset($_SESSION['user_id'])) {
    header("Location: login.html");
    exit();
}

$conn = new mysqli(getenv("DB_HOST") or "localhost", getenv("DB_USER") or "root", getenv("DB_PASS") or "", getenv("DB_NAME") or "price_comparison");
$user_id      = intval($_SESSION['user_id']);
$user_name    = $_SESSION['user_name'] ?? 'User';
$user_initial = strtoupper(substr($user_name, 0, 1));

// Fetch latest user data from DB — execute() MUST come before bind_result()
$stmt = $conn->prepare("SELECT name, email, created_at FROM users WHERE id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();                                         // ← fixed: execute first
$stmt->bind_result($db_name, $db_email, $db_created);    // ← then bind
$stmt->fetch();
$stmt->close();

// Null-safe fallbacks in case no row was found
$db_name    = $db_name    ?? $user_name;
$db_email   = $db_email   ?? '';
$db_created = $db_created ?? null;

// Update session name/initial from DB
$user_name    = $db_name;
$user_initial = strtoupper(substr($db_name, 0, 1));

// Wishlist count
$wres  = $conn->query("SELECT COUNT(*) as cnt FROM wishlist WHERE user_id='$user_id'");
$wrow  = $wres ? $wres->fetch_assoc() : ['cnt' => 0];

// Search history count
$sres  = $conn->query("SELECT COUNT(*) as cnt FROM search_history WHERE user_id='$user_id'");
$srow  = $sres ? $sres->fetch_assoc() : ['cnt' => 0];

// Member since
$member_since = $db_created ? date('F Y', strtotime($db_created)) : 'N/A';

// ── Handle form submissions ──────────────────────────────────
$success_msg = '';
$error_msg   = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $action = $_POST['action'] ?? '';

    // ── Update Name ──
    if ($action === 'update_name') {
        $new_name = trim($_POST['name'] ?? '');
        if (strlen($new_name) < 2) {
            $error_msg = "Name must be at least 2 characters.";
        } else {
            $upd = $conn->prepare("UPDATE users SET name = ? WHERE id = ?");
            $upd->bind_param("si", $new_name, $user_id);
            if ($upd->execute()) {
                $_SESSION['user_name'] = $new_name;
                $db_name      = $new_name;
                $user_name    = $new_name;
                $user_initial = strtoupper(substr($new_name, 0, 1));
                $success_msg  = "Name updated successfully.";
            } else {
                $error_msg = "Failed to update name.";
            }
            $upd->close();
        }
    }

    // ── Update Password ──
    if ($action === 'update_password') {
        $current_pw = $_POST['current_password'] ?? '';
        $new_pw     = $_POST['new_password']      ?? '';
        $confirm_pw = $_POST['confirm_password']  ?? '';

        // Fetch stored hash — execute() before bind_result()
        $phash = $conn->prepare("SELECT password FROM users WHERE id = ?");
        $phash->bind_param("i", $user_id);
        $phash->execute();                      // ← fixed
        $phash->bind_result($stored_hash);      // ← fixed
        $phash->fetch();
        $phash->close();

        $stored_hash = $stored_hash ?? '';

        if (!password_verify($current_pw, $stored_hash)) {
            $error_msg = "Current password is incorrect.";
        } elseif (strlen($new_pw) < 8) {
            $error_msg = "New password must be at least 8 characters.";
        } elseif ($new_pw !== $confirm_pw) {
            $error_msg = "New passwords do not match.";
        } elseif (password_verify($new_pw, $stored_hash)) {
            $error_msg = "New password must be different from current password.";
        } else {
            $hashed = password_hash($new_pw, PASSWORD_DEFAULT);
            $upd = $conn->prepare("UPDATE users SET password = ? WHERE id = ?");
            $upd->bind_param("si", $hashed, $user_id);
            if ($upd->execute()) {
                $success_msg = "Password changed successfully.";
            } else {
                $error_msg = "Failed to update password.";
            }
            $upd->close();
        }
    }
}

$conn->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Profile — PriceCompare</title>
    
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Syne:wght@400;500;600;700&family=DM+Sans:ital,wght@0,300;0,400;0,500;1,300&display=swap" rel="stylesheet">
    <style>
        *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }

        :root {
            --bg-deep:    #0a0f1e;
            --bg-panel:   #0f172a;
            --bg-card:    #111827;
            --bg-card2:   #141d2e;
            --border:     rgba(255,255,255,0.07);
            --border-md:  rgba(255,255,255,0.11);
            --purple:     #7c3aed;
            --purple-lt:  #a78bfa;
            --purple-dim: rgba(124,58,237,0.15);
            --blue:       #1a56db;
            --text-1:     #f1f5f9;
            --text-2:     rgba(255,255,255,0.55);
            --text-3:     rgba(255,255,255,0.3);
            --green:      #22c55e;
            --green-dim:  rgba(34,197,94,0.12);
            --red:        #ef4444;
            --red-dim:    rgba(239,68,68,0.12);
            --radius-lg:  16px;
            --radius-md:  10px;
            --radius-sm:  8px;
        }

        html { scroll-behavior: smooth; }

        body {
            font-family: 'DM Sans', sans-serif;
            background: var(--bg-deep);
            color: var(--text-1);
            min-height: 100vh;
            line-height: 1.6;
        }

        body::before {
            content: '';
            position: fixed; inset: 0;
            background-image: url("data:image/svg+xml,%3Csvg viewBox='0 0 200 200' xmlns='http://www.w3.org/2000/svg'%3E%3Cfilter id='n'%3E%3CfeTurbulence type='fractalNoise' baseFrequency='0.9' numOctaves='4' stitchTiles='stitch'/%3E%3C/filter%3E%3Crect width='100%25' height='100%25' filter='url(%23n)' opacity='0.04'/%3E%3C/svg%3E");
            pointer-events: none; z-index: 0; opacity: 0.4;
        }

        /* ─── NAVBAR ─── */
        .navbar {
            position: sticky; top: 0; z-index: 100;
            display: flex; align-items: center; justify-content: space-between;
            padding: 0 32px; height: 60px;
            background: rgba(10,15,30,0.88);
            backdrop-filter: blur(20px);
            -webkit-backdrop-filter: blur(20px);
            border-bottom: 1px solid var(--border);
        }
        .nav-brand { display: flex; align-items: center; gap: 9px; text-decoration: none; }
        .nav-brand-icon { font-size: 20px; color: var(--purple-lt); line-height: 1; }
        .nav-brand-name { font-family: 'Syne', sans-serif; font-size: 17px; font-weight: 700; color: var(--text-1); letter-spacing: -0.3px; }
        .nav-right { display: flex; align-items: center; gap: 6px; }
        .nav-link {
            display: flex; align-items: center; gap: 7px;
            padding: 7px 14px; border-radius: var(--radius-sm);
            font-size: 13.5px; font-weight: 500; color: var(--text-2);
            text-decoration: none; transition: background 0.15s, color 0.15s;
            border: 1px solid transparent;
        }
        .nav-link:hover { background: rgba(255,255,255,0.06); color: var(--text-1); border-color: var(--border); }
        .nav-link.active { background: var(--purple-dim); color: var(--purple-lt); border-color: rgba(124,58,237,0.25); }
        .nav-link svg { flex-shrink: 0; }
        .nav-avatar {
            width: 34px; height: 34px; border-radius: 50%;
            background: linear-gradient(135deg, var(--purple), var(--blue));
            display: flex; align-items: center; justify-content: center;
            font-family: 'Syne', sans-serif; font-size: 13px; font-weight: 700; color: #fff;
            margin-left: 8px; border: 2px solid rgba(167,139,250,0.3);
            flex-shrink: 0; cursor: pointer;
        }

        /* ─── PAGE ─── */
        .page {
            position: relative; z-index: 1;
            max-width: 900px; margin: 0 auto; padding: 44px 28px 80px;
        }

        /* ─── PAGE HEADER ─── */
        .page-header { margin-bottom: 36px; }
        .page-eyebrow {
            font-size: 11.5px; font-weight: 500; letter-spacing: 0.1em;
            text-transform: uppercase; color: var(--purple-lt);
            margin-bottom: 6px; display: flex; align-items: center; gap: 6px;
        }
        .page-title {
            font-family: 'Syne', sans-serif;
            font-size: clamp(24px, 3vw, 32px);
            font-weight: 700; letter-spacing: -0.025em; color: var(--text-1);
        }
        .page-sub { font-size: 14px; color: var(--text-3); margin-top: 4px; }

        /* ─── PROFILE HERO CARD ─── */
        .profile-hero {
            background: linear-gradient(160deg, #0f172a 0%, #1a1040 55%, #0f2a4a 100%);
            border: 1px solid var(--border-md);
            border-radius: 20px; padding: 36px 40px;
            margin-bottom: 28px; position: relative; overflow: hidden;
            display: flex; align-items: center; gap: 28px;
        }
        .profile-hero::before {
            content: ''; position: absolute; inset: 0;
            background:
                radial-gradient(ellipse 60% 80% at 0% 100%, rgba(109,40,217,0.18) 0%, transparent 60%),
                radial-gradient(ellipse 40% 40% at 100% 0%, rgba(26,86,219,0.12) 0%, transparent 60%);
            pointer-events: none;
        }
        .profile-hero-content { position: relative; z-index: 1; display: flex; align-items: center; gap: 28px; width: 100%; }

        .profile-avatar-lg {
            width: 80px; height: 80px; border-radius: 50%;
            background: linear-gradient(135deg, var(--purple), var(--blue));
            display: flex; align-items: center; justify-content: center;
            font-family: 'Syne', sans-serif; font-size: 30px; font-weight: 700; color: #fff;
            border: 3px solid rgba(167,139,250,0.35);
            flex-shrink: 0; letter-spacing: -0.02em;
            box-shadow: 0 0 0 6px rgba(124,58,237,0.08);
        }

        .profile-hero-info { flex: 1; }
        .profile-hero-name {
            font-family: 'Syne', sans-serif; font-size: 22px; font-weight: 700;
            color: #fff; letter-spacing: -0.02em; margin-bottom: 4px;
        }
        .profile-hero-email { font-size: 14px; color: var(--text-2); margin-bottom: 12px; }
        .profile-hero-meta {
            display: flex; gap: 16px; flex-wrap: wrap;
        }
        .profile-meta-chip {
            display: flex; align-items: center; gap: 6px;
            font-size: 12.5px; color: var(--text-3);
            background: rgba(255,255,255,0.05); border: 1px solid var(--border);
            padding: 4px 12px; border-radius: 99px;
        }
        .profile-meta-chip svg { flex-shrink: 0; color: var(--purple-lt); }
        .profile-meta-chip strong { color: var(--text-2); font-weight: 500; }

        /* ─── STATS ROW ─── */
        .stats-row {
            display: grid; grid-template-columns: repeat(3, 1fr);
            gap: 14px; margin-bottom: 28px;
        }
        .stat-card {
            background: var(--bg-card); border: 1px solid var(--border);
            border-radius: var(--radius-lg); padding: 20px 22px;
            display: flex; align-items: center; gap: 14px;
            transition: border-color 0.2s;
        }
        .stat-card:hover { border-color: var(--border-md); }
        .stat-icon {
            width: 40px; height: 40px; border-radius: 10px;
            display: flex; align-items: center; justify-content: center; flex-shrink: 0;
        }
        .stat-icon.purple { background: rgba(124,58,237,0.15); color: var(--purple-lt); }
        .stat-icon.green  { background: var(--green-dim);       color: var(--green); }
        .stat-icon.blue   { background: rgba(59,126,255,0.12);  color: #3b7eff; }
        .stat-label { font-size: 12px; color: var(--text-3); font-weight: 500; letter-spacing: 0.02em; text-transform: uppercase; margin-bottom: 2px; }
        .stat-value { font-family: 'Syne', sans-serif; font-size: 20px; font-weight: 700; color: var(--text-1); letter-spacing: -0.02em; }

        /* ─── SECTION CARD ─── */
        .section-card {
            background: var(--bg-card); border: 1px solid var(--border);
            border-radius: var(--radius-lg); overflow: hidden; margin-bottom: 20px;
        }
        .section-header {
            padding: 20px 24px; border-bottom: 1px solid var(--border);
            display: flex; align-items: center; gap: 12px;
        }
        .section-header-icon {
            width: 36px; height: 36px; border-radius: 9px;
            display: flex; align-items: center; justify-content: center; flex-shrink: 0;
        }
        .section-header-icon.purple { background: var(--purple-dim); color: var(--purple-lt); }
        .section-header-icon.orange { background: rgba(249,115,22,0.1); color: #f97316; }
        .section-header-text {}
        .section-title { font-family: 'Syne', sans-serif; font-size: 15px; font-weight: 700; color: var(--text-1); letter-spacing: -0.01em; }
        .section-sub   { font-size: 12.5px; color: var(--text-3); }
        .section-body  { padding: 24px; }

        /* ─── FORM ELEMENTS ─── */
        .form-row { display: grid; grid-template-columns: 1fr 1fr; gap: 16px; margin-bottom: 18px; }
        .form-row.single { grid-template-columns: 1fr; }
        .form-group { display: flex; flex-direction: column; gap: 7px; }
        .form-label { font-size: 13px; font-weight: 500; color: var(--text-2); letter-spacing: 0.01em; }
        .form-input {
            padding: 11px 14px;
            background: rgba(255,255,255,0.05);
            border: 1px solid var(--border-md);
            border-radius: var(--radius-sm);
            font-family: 'DM Sans', sans-serif; font-size: 14px; color: var(--text-1);
            outline: none; transition: border-color 0.18s, box-shadow 0.18s, background 0.18s;
            width: 100%;
        }
        .form-input::placeholder { color: var(--text-3); }
        .form-input:focus {
            border-color: var(--purple-lt);
            background: rgba(255,255,255,0.08);
            box-shadow: 0 0 0 3px rgba(124,58,237,0.12);
        }
        .form-input:disabled {
            opacity: 0.5; cursor: not-allowed;
            background: rgba(255,255,255,0.02);
        }
        .form-hint { font-size: 12px; color: var(--text-3); }

        /* Password input wrapper */
        .pw-wrap { position: relative; }
        .pw-wrap .form-input { padding-right: 42px; }
        .pw-toggle {
            position: absolute; right: 12px; top: 50%; transform: translateY(-50%);
            background: none; border: none; cursor: pointer;
            color: var(--text-3); padding: 4px; display: flex; align-items: center;
            transition: color 0.15s;
        }
        .pw-toggle:hover { color: var(--text-2); }

        /* Strength bar */
        .strength-bar { display: flex; gap: 4px; margin-top: 6px; }
        .strength-seg { height: 3px; flex: 1; border-radius: 99px; background: var(--border-md); transition: background 0.2s; }
        .strength-seg.weak   { background: #ef4444; }
        .strength-seg.fair   { background: #f97316; }
        .strength-seg.good   { background: #eab308; }
        .strength-seg.strong { background: #22c55e; }
        .strength-label { font-size: 12px; color: var(--text-3); margin-top: 5px; }

        /* Form footer */
        .form-footer { display: flex; align-items: center; justify-content: flex-end; gap: 10px; margin-top: 6px; }

        /* Buttons */
        .btn {
            display: inline-flex; align-items: center; gap: 7px;
            padding: 10px 20px; border-radius: var(--radius-md);
            font-family: 'DM Sans', sans-serif; font-size: 13.5px; font-weight: 500;
            cursor: pointer; border: none; text-decoration: none;
            transition: background 0.15s, transform 0.1s;
        }
        .btn:active { transform: scale(0.97); }
        .btn-primary { background: var(--purple); color: #fff; }
        .btn-primary:hover { background: #6d28d9; }
        .btn-ghost {
            background: rgba(255,255,255,0.05); color: var(--text-2);
            border: 1px solid var(--border-md);
        }
        .btn-ghost:hover { background: rgba(255,255,255,0.09); color: var(--text-1); }
        .btn-danger { background: var(--red-dim); color: var(--red); border: 1px solid rgba(239,68,68,0.25); }
        .btn-danger:hover { background: rgba(239,68,68,0.22); }

        /* ─── ALERT BANNERS ─── */
        .alert {
            display: flex; align-items: center; gap: 10px;
            padding: 12px 16px; border-radius: var(--radius-sm);
            font-size: 13.5px; font-weight: 500; margin-bottom: 20px;
        }
        .alert-success { background: var(--green-dim); border: 1px solid rgba(34,197,94,0.25); color: var(--green); }
        .alert-error   { background: var(--red-dim);   border: 1px solid rgba(239,68,68,0.25);  color: var(--red); }

        /* ─── DANGER ZONE ─── */
        .danger-zone {
            background: var(--bg-card); border: 1px solid rgba(239,68,68,0.15);
            border-radius: var(--radius-lg); padding: 22px 24px;
            display: flex; align-items: center; justify-content: space-between; gap: 20px;
        }
        .danger-zone-text h4 { font-family: 'Syne', sans-serif; font-size: 14px; font-weight: 700; color: var(--red); margin-bottom: 4px; }
        .danger-zone-text p  { font-size: 13px; color: var(--text-3); }

        /* ─── MODAL ─── */
        .modal-backdrop {
            position: fixed; inset: 0; background: rgba(0,0,0,0.65);
            backdrop-filter: blur(6px); z-index: 500;
            display: flex; align-items: center; justify-content: center;
            opacity: 0; pointer-events: none; transition: opacity 0.2s;
        }
        .modal-backdrop.open { opacity: 1; pointer-events: all; }
        .modal {
            background: var(--bg-panel); border: 1px solid var(--border-md);
            border-radius: 18px; padding: 32px 28px;
            max-width: 380px; width: 90%; text-align: center;
            transform: scale(0.92) translateY(16px);
            transition: transform 0.25s cubic-bezier(0.34,1.56,0.64,1);
        }
        .modal-backdrop.open .modal { transform: scale(1) translateY(0); }
        .modal-icon { font-size: 36px; margin-bottom: 14px; }
        .modal h3 { font-family: 'Syne', sans-serif; font-size: 18px; font-weight: 700; margin-bottom: 8px; }
        .modal p  { font-size: 14px; color: var(--text-2); margin-bottom: 24px; }
        .modal-btns { display: flex; gap: 10px; }
        .modal-btn {
            flex: 1; padding: 10px; border-radius: var(--radius-md);
            font-family: 'DM Sans', sans-serif; font-size: 14px; font-weight: 500;
            cursor: pointer; border: none; transition: background 0.15s;
        }
        .modal-btn.cancel  { background: rgba(255,255,255,0.07); color: var(--text-1); }
        .modal-btn.cancel:hover  { background: rgba(255,255,255,0.12); }
        .modal-btn.confirm { background: var(--red); color: #fff; }
        .modal-btn.confirm:hover { background: #dc2626; }

        /* ─── TOAST ─── */
        #toast {
            position: fixed; bottom: 28px; left: 50%; transform: translateX(-50%) translateY(80px);
            background: #1e293b; border: 1px solid var(--border-md);
            color: var(--text-1); padding: 10px 20px; border-radius: 99px;
            font-size: 13.5px; font-weight: 500;
            display: flex; align-items: center; gap: 8px;
            box-shadow: 0 8px 32px rgba(0,0,0,0.4);
            transition: transform 0.3s cubic-bezier(0.34,1.56,0.64,1), opacity 0.3s;
            z-index: 9999; opacity: 0; pointer-events: none;
        }
        #toast.show { transform: translateX(-50%) translateY(0); opacity: 1; }

        /* ─── RESPONSIVE ─── */
        @media (max-width: 700px) {
            .page { padding: 24px 16px 60px; }
            .navbar { padding: 0 16px; }
            .nav-link span { display: none; }
            .profile-hero { padding: 24px 20px; }
            .profile-hero-content { flex-direction: column; align-items: flex-start; gap: 16px; }
            .stats-row { grid-template-columns: 1fr; }
            .form-row { grid-template-columns: 1fr; }
            .danger-zone { flex-direction: column; align-items: flex-start; }
        }

        @keyframes fadeUp { from { opacity: 0; transform: translateY(14px); } to { opacity: 1; transform: translateY(0); } }
        .page-header   { animation: fadeUp 0.4s ease both; }
        .profile-hero  { animation: fadeUp 0.4s 0.06s ease both; }
        .stats-row     { animation: fadeUp 0.4s 0.12s ease both; }
        .section-card  { animation: fadeUp 0.4s 0.18s ease both; }
        .section-card:nth-of-type(2) { animation-delay: 0.22s; }
        .section-card:nth-of-type(3) { animation-delay: 0.26s; }
    </style>
</head>
<body>

<!-- TOAST -->
<div id="toast"><span id="toastIcon">✓</span> <span id="toastMsg"></span></div>

<!-- DELETE ACCOUNT MODAL -->
<div class="modal-backdrop" id="deleteModal">
    <div class="modal">
        <div class="modal-icon">⚠️</div>
        <h3>Delete Account?</h3>
        <p>This will permanently delete your account, wishlist, and all search history. This cannot be undone.</p>
        <div class="modal-btns">
            <button class="modal-btn cancel" onclick="closeDeleteModal()">Cancel</button>
            <button class="modal-btn confirm" onclick="confirmDelete()">Yes, Delete</button>
        </div>
    </div>
</div>

<!-- NAVBAR -->
<nav class="navbar">
    <a href="dashboard.php" class="nav-brand">
        <span class="nav-brand-icon">◈</span>
        <span class="nav-brand-name">PriceCompare</span>
    </a>
    <div class="nav-right">
        <a href="wishlist.php" class="nav-link">
            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M20.84 4.61a5.5 5.5 0 0 0-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 0 0-7.78 7.78l1.06 1.06L12 21.23l7.78-7.78 1.06-1.06a5.5 5.5 0 0 0 0-7.78z"/></svg>
            <span>Wishlist</span>
        </a>
        <a href="profile.php" class="nav-link active">
            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
            <span>Profile</span>
        </a>
        <a href="logout.php" class="nav-link">
            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" y1="12" x2="9" y2="12"/></svg>
            <span>Logout</span>
        </a>
        <div class="nav-avatar" title="<?= htmlspecialchars($user_name) ?>"><?= htmlspecialchars($user_initial) ?></div>
    </div>
</nav>

<!-- PAGE -->
<div class="page">

    <!-- PAGE HEADER -->
    <div class="page-header">
        <p class="page-eyebrow">
            <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
            Account Settings
        </p>
        <h1 class="page-title">Your Profile</h1>
        <p class="page-sub">Manage your account details and security settings.</p>
    </div>

    <!-- ALERT BANNERS -->
    <?php if ($success_msg): ?>
    <div class="alert alert-success">
        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polyline points="20 6 9 17 4 12"/></svg>
        <?= htmlspecialchars($success_msg) ?>
    </div>
    <?php endif; ?>
    <?php if ($error_msg): ?>
    <div class="alert alert-error">
        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>
        <?= htmlspecialchars($error_msg) ?>
    </div>
    <?php endif; ?>

    <!-- PROFILE HERO -->
    <div class="profile-hero">
        <div class="profile-hero-content">
            <div class="profile-avatar-lg"><?= htmlspecialchars($user_initial) ?></div>
            <div class="profile-hero-info">
                <h2 class="profile-hero-name"><?= htmlspecialchars($db_name) ?></h2>
                <p class="profile-hero-email"><?= htmlspecialchars($db_email) ?></p>
                <div class="profile-hero-meta">
                    <span class="profile-meta-chip">
                        <svg width="11" height="11" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="4" width="18" height="18" rx="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/></svg>
                        Member since <strong>&nbsp;<?= htmlspecialchars($member_since) ?></strong>
                    </span>
                    <span class="profile-meta-chip">
                        <svg width="11" height="11" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M20.84 4.61a5.5 5.5 0 0 0-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 0 0-7.78 7.78l1.06 1.06L12 21.23l7.78-7.78 1.06-1.06a5.5 5.5 0 0 0 0-7.78z"/></svg>
                        <strong><?= intval($wrow['cnt']) ?></strong>&nbsp;wishlist items
                    </span>
                    <span class="profile-meta-chip">
                        <svg width="11" height="11" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
                        <strong><?= intval($srow['cnt']) ?></strong>&nbsp;searches
                    </span>
                </div>
            </div>
        </div>
    </div>

    <!-- STATS ROW -->
    <div class="stats-row">
        <div class="stat-card">
            <div class="stat-icon purple">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M20.84 4.61a5.5 5.5 0 0 0-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 0 0-7.78 7.78l1.06 1.06L12 21.23l7.78-7.78 1.06-1.06a5.5 5.5 0 0 0 0-7.78z"/></svg>
            </div>
            <div>
                <p class="stat-label">Wishlisted</p>
                <p class="stat-value"><?= intval($wrow['cnt']) ?> Items</p>
            </div>
        </div>
        <div class="stat-card">
            <div class="stat-icon blue">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
            </div>
            <div>
                <p class="stat-label">Total Searches</p>
                <p class="stat-value"><?= intval($srow['cnt']) ?></p>
            </div>
        </div>
        <div class="stat-card">
            <div class="stat-icon green">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/></svg>
            </div>
            <div>
                <p class="stat-label">Account Status</p>
                <p class="stat-value" style="font-size:15px; color: var(--green);">✓ Active</p>
            </div>
        </div>
    </div>

    <!-- SECTION 1: PERSONAL INFO -->
    <div class="section-card">
        <div class="section-header">
            <div class="section-header-icon purple">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
            </div>
            <div class="section-header-text">
                <p class="section-title">Personal Information</p>
                <p class="section-sub">Update your display name. Email cannot be changed.</p>
            </div>
        </div>
        <div class="section-body">
            <form method="POST" action="profile.php">
                <input type="hidden" name="action" value="update_name">
                <div class="form-row">
                    <div class="form-group">
                        <label class="form-label" for="name">Full Name</label>
                        <input class="form-input" type="text" id="name" name="name"
                            value="<?= htmlspecialchars($db_name) ?>"
                            placeholder="Your full name" required minlength="2">
                    </div>
                    <div class="form-group">
                        <label class="form-label" for="email_disp">Email Address</label>
                        <input class="form-input" type="email" id="email_disp"
                            value="<?= htmlspecialchars($db_email) ?>" disabled>
                        <p class="form-hint">Email address cannot be changed.</p>
                    </div>
                </div>
                <div class="form-footer">
                    <button type="submit" class="btn btn-primary">
                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polyline points="20 6 9 17 4 12"/></svg>
                        Save Name
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- SECTION 2: CHANGE PASSWORD -->
    <div class="section-card">
        <div class="section-header">
            <div class="section-header-icon orange">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="11" width="18" height="11" rx="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg>
            </div>
            <div class="section-header-text">
                <p class="section-title">Change Password</p>
                <p class="section-sub">Use a strong password with 8+ characters, numbers, and symbols.</p>
            </div>
        </div>
        <div class="section-body">
            <form method="POST" action="profile.php" id="pwForm">
                <input type="hidden" name="action" value="update_password">
                <div class="form-row single">
                    <div class="form-group">
                        <label class="form-label" for="current_password">Current Password</label>
                        <div class="pw-wrap">
                            <input class="form-input" type="password" id="current_password"
                                name="current_password" placeholder="Enter current password" required>
                            <button type="button" class="pw-toggle" onclick="togglePw('current_password', this)">
                                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
                            </button>
                        </div>
                    </div>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label class="form-label" for="new_password">New Password</label>
                        <div class="pw-wrap">
                            <input class="form-input" type="password" id="new_password"
                                name="new_password" placeholder="Minimum 8 characters"
                                required minlength="8"
                                oninput="checkStrength(this.value)">
                            <button type="button" class="pw-toggle" onclick="togglePw('new_password', this)">
                                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
                            </button>
                        </div>
                        <div class="strength-bar">
                            <div class="strength-seg" id="seg1"></div>
                            <div class="strength-seg" id="seg2"></div>
                            <div class="strength-seg" id="seg3"></div>
                            <div class="strength-seg" id="seg4"></div>
                        </div>
                        <p class="strength-label" id="strengthLabel">Enter a new password</p>
                    </div>
                    <div class="form-group">
                        <label class="form-label" for="confirm_password">Confirm New Password</label>
                        <div class="pw-wrap">
                            <input class="form-input" type="password" id="confirm_password"
                                name="confirm_password" placeholder="Re-enter new password"
                                required oninput="checkMatch()">
                            <button type="button" class="pw-toggle" onclick="togglePw('confirm_password', this)">
                                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
                            </button>
                        </div>
                        <p class="form-hint" id="matchHint"></p>
                    </div>
                </div>
                <div class="form-footer">
                    <button type="button" class="btn btn-ghost" onclick="document.getElementById('pwForm').reset(); resetStrength();">
                        Cancel
                    </button>
                    <button type="submit" class="btn btn-primary">
                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="11" width="18" height="11" rx="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg>
                        Update Password
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- DANGER ZONE -->
    <div class="danger-zone">
        <div class="danger-zone-text">
            <h4>Delete Account</h4>
            <p>Permanently remove your account and all associated data. This action is irreversible.</p>
        </div>
        <button class="btn btn-danger" onclick="document.getElementById('deleteModal').classList.add('open')">
            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="3 6 5 6 21 6"/><path d="M19 6l-1 14H6L5 6"/><path d="M10 11v6M14 11v6"/><path d="M9 6V4h6v2"/></svg>
            Delete Account
        </button>
    </div>

</div><!-- /page -->

<script>
/* ── Password visibility toggle ── */
function togglePw(inputId, btn) {
    const input = document.getElementById(inputId);
    const isHidden = input.type === 'password';
    input.type = isHidden ? 'text' : 'password';
    btn.querySelector('svg').style.opacity = isHidden ? '0.4' : '1';
}

/* ── Password strength meter ── */
function checkStrength(val) {
    const segs  = ['seg1','seg2','seg3','seg4'].map(id => document.getElementById(id));
    const label = document.getElementById('strengthLabel');
    segs.forEach(s => s.className = 'strength-seg');

    if (!val) { label.textContent = 'Enter a new password'; return; }

    let score = 0;
    if (val.length >= 8)           score++;
    if (/[A-Z]/.test(val))         score++;
    if (/[0-9]/.test(val))         score++;
    if (/[^A-Za-z0-9]/.test(val))  score++;

    const levels = [
        { cls: 'weak',   text: 'Weak — add uppercase or numbers' },
        { cls: 'fair',   text: 'Fair — getting better' },
        { cls: 'good',   text: 'Good — add a symbol for more security' },
        { cls: 'strong', text: '✓ Strong password' }
    ];
    const level = levels[Math.min(score - 1, 3)];
    for (let i = 0; i < score; i++) segs[i].classList.add(level.cls);
    label.textContent = level.text;
    label.style.color = score >= 3 ? 'var(--green)' : 'var(--text-3)';
}

function resetStrength() {
    ['seg1','seg2','seg3','seg4'].forEach(id => { document.getElementById(id).className = 'strength-seg'; });
    const l = document.getElementById('strengthLabel');
    l.textContent = 'Enter a new password';
    l.style.color = '';
    document.getElementById('matchHint').textContent = '';
}

/* ── Confirm password match ── */
function checkMatch() {
    const np = document.getElementById('new_password').value;
    const cp = document.getElementById('confirm_password').value;
    const hint = document.getElementById('matchHint');
    if (!cp) { hint.textContent = ''; return; }
    if (np === cp) {
        hint.textContent = '✓ Passwords match';
        hint.style.color = 'var(--green)';
    } else {
        hint.textContent = '✗ Passwords do not match';
        hint.style.color = 'var(--red)';
    }
}

/* ── Delete account modal ── */
function closeDeleteModal() {
    document.getElementById('deleteModal').classList.remove('open');
}

async function confirmDelete() {
    closeDeleteModal();
    try {
        const res  = await fetch('delete_account.php', { method: 'POST' });
        const json = await res.json();
        if (json.success) {
            showToast('Account deleted. Goodbye!', '👋');
            setTimeout(() => { window.location.href = 'login.html'; }, 1800);
        } else {
            showToast('Could not delete account.', '⚠️');
        }
    } catch(e) { showToast('Network error', '⚠️'); }
}

/* ── Toast ── */
function showToast(msg, icon = '✓') {
    const toast = document.getElementById('toast');
    document.getElementById('toastMsg').textContent = msg;
    document.getElementById('toastIcon').textContent = icon;
    toast.classList.add('show');
    clearTimeout(toast._t);
    toast._t = setTimeout(() => toast.classList.remove('show'), 2800);
}

<?php if ($success_msg): ?>
showToast(<?= json_encode($success_msg) ?>, '✓');
<?php elseif ($error_msg): ?>
showToast(<?= json_encode($error_msg) ?>, '⚠️');
<?php endif; ?>
</script>

</body>
</html>