<?php
session_start();

// If user confirmed logout (form POST), destroy session and redirect
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['confirm_logout'])) {
    session_unset();
    session_destroy();
    header("Location: login.html");
    exit();
}

// If user cancelled, go back to previous page (or dashboard as fallback)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['cancel_logout'])) {
    header("Location: dashboard.php");
    exit();
}

// If not logged in at all, just redirect
if (!isset($_SESSION['user_id'])) {
    header("Location: login.html");
    exit();
}

$user_name    = $_SESSION['user_name'] ?? 'User';
$user_initial = strtoupper(substr($user_name, 0, 1));
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Logout — PriceCompare</title>
    <?php include 'includes/head.php'; ?> 
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Syne:wght@400;600;700&family=DM+Sans:wght@300;400;500&display=swap" rel="stylesheet">
    <style>
        *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }

        :root {
            --bg-deep:    #0a0f1e;
            --bg-panel:   #0f172a;
            --bg-card:    #111827;
            --border:     rgba(255,255,255,0.07);
            --border-md:  rgba(255,255,255,0.11);
            --purple:     #7c3aed;
            --purple-lt:  #a78bfa;
            --purple-dim: rgba(124,58,237,0.15);
            --blue:       #1a56db;
            --text-1:     #f1f5f9;
            --text-2:     rgba(255,255,255,0.55);
            --text-3:     rgba(255,255,255,0.3);
            --red:        #ef4444;
            --red-dim:    rgba(239,68,68,0.12);
            --radius-lg:  16px;
            --radius-md:  10px;
            --radius-sm:  8px;
        }

        body {
            font-family: 'DM Sans', sans-serif;
            background: var(--bg-deep);
            color: var(--text-1);
            min-height: 100vh;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            padding: 24px;
        }

        /* Subtle noise texture */
        body::before {
            content: '';
            position: fixed; inset: 0;
            background-image: url("data:image/svg+xml,%3Csvg viewBox='0 0 200 200' xmlns='http://www.w3.org/2000/svg'%3E%3Cfilter id='n'%3E%3CfeTurbulence type='fractalNoise' baseFrequency='0.9' numOctaves='4' stitchTiles='stitch'/%3E%3C/filter%3E%3Crect width='100%25' height='100%25' filter='url(%23n)' opacity='0.04'/%3E%3C/svg%3E");
            pointer-events: none; z-index: 0; opacity: 0.4;
        }

        /* Ambient glow blobs */
        body::after {
            content: '';
            position: fixed; inset: 0;
            background:
                radial-gradient(ellipse 55% 45% at 15% 85%, rgba(109,40,217,0.13) 0%, transparent 60%),
                radial-gradient(ellipse 45% 35% at 85% 15%, rgba(26,86,219,0.10) 0%, transparent 60%);
            pointer-events: none; z-index: 0;
        }

        /* ── CARD ── */
        .card {
            position: relative; z-index: 1;
            background: var(--bg-card);
            border: 1px solid var(--border-md);
            border-radius: 24px;
            padding: 48px 40px 40px;
            max-width: 420px;
            width: 100%;
            text-align: center;
            animation: popIn 0.35s cubic-bezier(0.34, 1.56, 0.64, 1) both;
        }

        @keyframes popIn {
            from { opacity: 0; transform: scale(0.88) translateY(20px); }
            to   { opacity: 1; transform: scale(1)    translateY(0); }
        }

        /* Brand */
        .brand {
            display: flex; align-items: center; justify-content: center;
            gap: 8px; margin-bottom: 36px; text-decoration: none;
        }
        .brand-icon { font-size: 20px; color: var(--purple-lt); line-height: 1; }
        .brand-name {
            font-family: 'Syne', sans-serif; font-size: 17px;
            font-weight: 700; color: var(--text-1); letter-spacing: -0.3px;
        }

        /* Avatar */
        .avatar {
            width: 72px; height: 72px; border-radius: 50%;
            background: linear-gradient(135deg, var(--purple), var(--blue));
            display: flex; align-items: center; justify-content: center;
            font-family: 'Syne', sans-serif; font-size: 26px;
            font-weight: 700; color: #fff;
            margin: 0 auto 20px;
            border: 3px solid rgba(167,139,250,0.3);
            box-shadow: 0 0 0 6px rgba(124,58,237,0.07);
        }

        /* Icon badge */
        .logout-icon {
            width: 56px; height: 56px; border-radius: 16px;
            background: var(--red-dim);
            border: 1px solid rgba(239,68,68,0.2);
            display: flex; align-items: center; justify-content: center;
            margin: 0 auto 24px; color: var(--red);
        }

        .greeting {
            font-size: 13px; color: var(--text-3);
            margin-bottom: 6px; letter-spacing: 0.01em;
        }

        h1 {
            font-family: 'Syne', sans-serif;
            font-size: 22px; font-weight: 700;
            color: var(--text-1); letter-spacing: -0.02em;
            margin-bottom: 10px;
        }

        .subtitle {
            font-size: 14px; color: var(--text-2);
            line-height: 1.65; margin-bottom: 36px;
        }

        /* Divider */
        .divider {
            height: 1px; background: var(--border);
            margin: 0 -40px 32px;
        }

        /* Buttons */
        .btn-group {
            display: flex; flex-direction: column; gap: 10px;
        }

        .btn {
            width: 100%; padding: 13px 20px;
            border-radius: var(--radius-md);
            font-family: 'DM Sans', sans-serif;
            font-size: 14.5px; font-weight: 500;
            cursor: pointer; border: none;
            display: flex; align-items: center;
            justify-content: center; gap: 8px;
            transition: background 0.15s, transform 0.1s, box-shadow 0.15s;
        }
        .btn:active { transform: scale(0.97); }

        .btn-logout {
            background: var(--red);
            color: #fff;
            box-shadow: 0 4px 14px rgba(239,68,68,0.25);
        }
        .btn-logout:hover {
            background: #dc2626;
            box-shadow: 0 6px 20px rgba(239,68,68,0.35);
        }

        .btn-cancel {
            background: rgba(255,255,255,0.06);
            color: var(--text-2);
            border: 1px solid var(--border-md);
        }
        .btn-cancel:hover {
            background: rgba(255,255,255,0.10);
            color: var(--text-1);
        }

        /* Footer note */
        .footer-note {
            margin-top: 24px; font-size: 12px;
            color: var(--text-3); line-height: 1.6;
        }

        @media (max-width: 480px) {
            .card { padding: 36px 24px 28px; }
            .divider { margin: 0 -24px 28px; }
        }
    </style>
</head>
<body>
<?php include 'includes/navbar.php'; ?>
<div class="card">

    <!-- Brand -->
    <a href="dashboard.php" class="brand">
        <span class="brand-icon">◈</span>
        <span class="brand-name">PriceCompare</span>
    </a>

    <!-- User avatar -->
    <div class="avatar"><?= htmlspecialchars($user_initial) ?></div>

    <!-- Logout icon -->
    <div class="logout-icon">
        <svg width="24" height="24" viewBox="0 0 24 24" fill="none"
             stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
            <path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/>
            <polyline points="16 17 21 12 16 7"/>
            <line x1="21" y1="12" x2="9" y2="12"/>
        </svg>
    </div>

    <p class="greeting">Signed in as <strong><?= htmlspecialchars($user_name) ?></strong></p>
    <h1>Logging out?</h1>
    <p class="subtitle">
        You'll be signed out of your PriceCompare account.<br>
        Your wishlist and search history will be saved.
    </p>

    <div class="divider"></div>

    <!-- Confirmation form -->
    <form method="POST" action="logout.php" class="btn-group">
        <button type="submit" name="confirm_logout" class="btn btn-logout">
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none"
                 stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                <path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/>
                <polyline points="16 17 21 12 16 7"/>
                <line x1="21" y1="12" x2="9" y2="12"/>
            </svg>
            Yes, Log Me Out
        </button>
        <button type="submit" name="cancel_logout" class="btn btn-cancel">
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none"
                 stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <line x1="19" y1="12" x2="5" y2="12"/>
                <polyline points="12 19 5 12 12 5"/>
            </svg>
            Go Back to Dashboard
        </button>
    </form>

    <p class="footer-note">
        Your data is always safe. You can sign back in anytime.
    </p>

</div>
<?php include 'includes/footer.php'; ?>
</body>
</html>