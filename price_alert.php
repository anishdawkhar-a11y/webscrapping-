<?php
session_start();

if (!isset($_SESSION['user_id'])) {
    header("Location: login.html");
    exit();
}

$conn        = new mysqli(getenv("DB_HOST") or "localhost", getenv("DB_USER") or "root", getenv("DB_PASS") or "", getenv("DB_NAME") or "price_comparison");
$user_id     = intval($_SESSION['user_id']);
$user_name   = $_SESSION['user_name'] ?? 'User';
$user_initial = strtoupper(substr($user_name, 0, 1));

$success_msg = '';
$error_msg   = '';

// ── Handle delete ──────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_id'])) {
    $del_id = intval($_POST['delete_id']);
    $del = $conn->prepare("DELETE FROM price_alerts WHERE id = ? AND user_id = ?");
    $del->bind_param("ii", $del_id, $user_id);
    $del->execute();
    $del->close();
    $success_msg = "Alert removed successfully.";
}

// ── Handle save ───────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_alert'])) {
    $p_title    = trim($_POST['product_title']    ?? '');
    $p_price    = trim($_POST['current_price']    ?? '');
    $p_target   = trim($_POST['target_price']     ?? '');
    $p_platform = trim($_POST['platform']         ?? '');
    $p_image    = trim($_POST['product_image']    ?? '');
    $p_link     = trim($_POST['product_link']     ?? '');

    if (empty($p_title) || empty($p_target) || !is_numeric(preg_replace('/[^0-9.]/', '', $p_target))) {
        $error_msg = "Please fill in all required fields with a valid target price.";
    } else {
        // Check for duplicate
        $chk = $conn->prepare("SELECT id FROM price_alerts WHERE user_id=? AND product_title=? AND platform=?");
        $chk->bind_param("iss", $user_id, $p_title, $p_platform);
        $chk->execute();
        $chk->store_result();

        if ($chk->num_rows > 0) {
            $error_msg = "You already have an alert set for this product.";
        } else {
            $ins = $conn->prepare("INSERT INTO price_alerts (user_id, product_title, current_price, target_price, platform, product_image, product_link) VALUES (?,?,?,?,?,?,?)");
            $ins->bind_param("issssss", $user_id, $p_title, $p_price, $p_target, $p_platform, $p_image, $p_link);
            if ($ins->execute()) {
                $success_msg = "Price alert set! We'll notify you when the price drops.";
            } else {
                $error_msg = "Failed to save alert. Please try again.";
            }
            $ins->close();
        }
        $chk->close();
    }
}

// ── Fetch all alerts for this user ───────────────────────────
$alerts = [];
$res = $conn->query("SELECT * FROM price_alerts WHERE user_id='$user_id' ORDER BY created_at DESC");
if ($res) {
    while ($row = $res->fetch_assoc()) {
        $alerts[] = $row;
    }
}

// ── Pre-fill from URL params (coming from dashboard bell click) ──
$pre_title    = htmlspecialchars($_GET['title']    ?? '');
$pre_price    = htmlspecialchars($_GET['price']    ?? '');
$pre_image    = htmlspecialchars($_GET['image']    ?? '');
$pre_link     = htmlspecialchars($_GET['link']     ?? '');
$pre_platform = htmlspecialchars($_GET['platform'] ?? '');
$has_prefill  = !empty($pre_title);

$conn->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Price Alerts — PriceCompare</title>
    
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
            --yellow:     #eab308;
            --yellow-dim: rgba(234,179,8,0.12);
            --ebay-blue:  #3b7eff;
            --snap-orng:  #f97316;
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
        .nav-link.active { background: var(--yellow-dim); color: var(--yellow); border-color: rgba(234,179,8,0.25); }
        .nav-link svg { flex-shrink: 0; }
        .nav-avatar {
            width: 34px; height: 34px; border-radius: 50%;
            background: linear-gradient(135deg, var(--purple), var(--blue));
            display: flex; align-items: center; justify-content: center;
            font-family: 'Syne', sans-serif; font-size: 13px; font-weight: 700; color: #fff;
            margin-left: 8px; border: 2px solid rgba(167,139,250,0.3);
            flex-shrink: 0;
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
            text-transform: uppercase; color: var(--yellow);
            margin-bottom: 6px; display: flex; align-items: center; gap: 6px;
        }
        .page-title {
            font-family: 'Syne', sans-serif;
            font-size: clamp(24px, 3vw, 32px);
            font-weight: 700; letter-spacing: -0.025em; color: var(--text-1);
        }
        .page-sub { font-size: 14px; color: var(--text-3); margin-top: 4px; }

        /* ─── ALERTS ─── */
        .alert-banner {
            display: flex; align-items: center; gap: 10px;
            padding: 12px 16px; border-radius: var(--radius-sm);
            font-size: 13.5px; font-weight: 500; margin-bottom: 24px;
        }
        .alert-banner.success { background: var(--green-dim); border: 1px solid rgba(34,197,94,0.25); color: var(--green); }
        .alert-banner.error   { background: var(--red-dim);   border: 1px solid rgba(239,68,68,0.25);  color: var(--red); }

        /* ─── SET ALERT CARD ─── */
        .set-alert-card {
            background: var(--bg-card);
            border: 1px solid <?= $has_prefill ? 'rgba(234,179,8,0.35)' : 'var(--border)' ?>;
            border-radius: var(--radius-lg);
            overflow: hidden; margin-bottom: 32px;
            <?= $has_prefill ? 'box-shadow: 0 0 0 3px rgba(234,179,8,0.07);' : '' ?>
        }
        .set-alert-header {
            padding: 20px 24px; border-bottom: 1px solid var(--border);
            display: flex; align-items: center; gap: 12px;
            background: <?= $has_prefill ? 'rgba(234,179,8,0.05)' : 'transparent' ?>;
        }
        .set-alert-icon {
            width: 36px; height: 36px; border-radius: 9px;
            background: var(--yellow-dim); color: var(--yellow);
            display: flex; align-items: center; justify-content: center; flex-shrink: 0;
        }
        .set-alert-title { font-family: 'Syne', sans-serif; font-size: 15px; font-weight: 700; color: var(--text-1); }
        .set-alert-sub   { font-size: 12.5px; color: var(--text-3); }

        /* Pre-filled product preview */
        .product-preview {
            display: flex; align-items: center; gap: 14px;
            margin: 0 24px 0; padding: 16px;
            background: var(--bg-card2); border: 1px solid var(--border);
            border-radius: var(--radius-md); margin: 20px 24px 0;
        }
        .preview-img {
            width: 56px; height: 56px; border-radius: var(--radius-sm);
            background: rgba(255,255,255,0.04); border: 1px solid var(--border);
            overflow: hidden; flex-shrink: 0;
            display: flex; align-items: center; justify-content: center;
        }
        .preview-img img { width: 100%; height: 100%; object-fit: contain; mix-blend-mode: lighten; }
        .preview-info { flex: 1; min-width: 0; }
        .preview-title { font-size: 13px; color: var(--text-1); font-weight: 500; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
        .preview-platform {
            display: inline-flex; align-items: center; gap: 5px;
            font-size: 11px; font-weight: 600; letter-spacing: 0.05em;
            text-transform: uppercase; margin-top: 4px;
            padding: 2px 8px; border-radius: 99px;
        }
        .preview-platform.ebay { background: rgba(59,126,255,0.12); color: var(--ebay-blue); }
        .preview-platform.snapdeal { background: rgba(249,115,22,0.1); color: var(--snap-orng); }
        .preview-price { font-family: 'Syne', sans-serif; font-size: 18px; font-weight: 700; color: var(--text-1); margin-left: auto; }

        /* Form body */
        .set-alert-body { padding: 24px; }
        .form-row { display: grid; grid-template-columns: 1fr 1fr; gap: 16px; margin-bottom: 18px; }
        .form-row.single { grid-template-columns: 1fr; }
        .form-group { display: flex; flex-direction: column; gap: 7px; }
        .form-label { font-size: 13px; font-weight: 500; color: var(--text-2); }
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
        .form-input:focus { border-color: var(--yellow); background: rgba(255,255,255,0.08); box-shadow: 0 0 0 3px rgba(234,179,8,0.1); }
        .form-input:disabled { opacity: 0.5; cursor: not-allowed; background: rgba(255,255,255,0.02); }
        .form-hint { font-size: 12px; color: var(--text-3); }
        .target-input-wrap { position: relative; }
        .target-input-wrap .form-input { padding-left: 28px; }
        .target-prefix {
            position: absolute; left: 11px; top: 50%; transform: translateY(-50%);
            font-size: 14px; color: var(--text-3); pointer-events: none;
        }
        .form-footer { display: flex; justify-content: flex-end; gap: 10px; margin-top: 6px; }
        .btn {
            display: inline-flex; align-items: center; gap: 7px;
            padding: 10px 20px; border-radius: var(--radius-md);
            font-family: 'DM Sans', sans-serif; font-size: 13.5px; font-weight: 500;
            cursor: pointer; border: none; text-decoration: none;
            transition: background 0.15s, transform 0.1s;
        }
        .btn:active { transform: scale(0.97); }
        .btn-primary { background: var(--yellow); color: #0f172a; font-weight: 600; }
        .btn-primary:hover { background: #ca9f06; }
        .btn-ghost { background: rgba(255,255,255,0.05); color: var(--text-2); border: 1px solid var(--border-md); }
        .btn-ghost:hover { background: rgba(255,255,255,0.09); color: var(--text-1); }

        /* ─── ALERTS LIST ─── */
        .alerts-section-header {
            display: flex; align-items: center; justify-content: space-between;
            margin-bottom: 16px;
        }
        .alerts-section-title {
            font-family: 'Syne', sans-serif; font-size: 18px; font-weight: 700;
            color: var(--text-1); letter-spacing: -0.02em;
            display: flex; align-items: center; gap: 10px;
        }
        .alerts-count {
            font-size: 12px; padding: 3px 10px;
            background: var(--yellow-dim); border: 1px solid rgba(234,179,8,0.25);
            border-radius: 99px; color: var(--yellow); font-weight: 600;
        }

        .alert-card {
            background: var(--bg-card); border: 1px solid var(--border);
            border-radius: var(--radius-lg); padding: 18px 20px;
            display: flex; align-items: center; gap: 16px;
            margin-bottom: 12px;
            transition: border-color 0.18s, transform 0.15s;
            animation: fadeUp 0.35s ease both;
        }
        .alert-card:hover { border-color: var(--border-md); transform: translateY(-1px); }

        .alert-img {
            width: 60px; height: 60px; border-radius: var(--radius-sm);
            background: rgba(255,255,255,0.04); border: 1px solid var(--border);
            overflow: hidden; flex-shrink: 0;
            display: flex; align-items: center; justify-content: center;
        }
        .alert-img img { width: 100%; height: 100%; object-fit: contain; mix-blend-mode: lighten; }
        .alert-img .no-img { font-size: 20px; color: var(--text-3); }

        .alert-info { flex: 1; min-width: 0; }
        .alert-title {
            font-size: 13.5px; font-weight: 500; color: var(--text-1);
            white-space: nowrap; overflow: hidden; text-overflow: ellipsis;
            margin-bottom: 5px;
        }
        .alert-meta { display: flex; align-items: center; gap: 10px; flex-wrap: wrap; }
        .alert-platform {
            font-size: 11px; font-weight: 600; letter-spacing: 0.05em;
            text-transform: uppercase; padding: 2px 8px; border-radius: 99px;
        }
        .alert-platform.ebay { background: rgba(59,126,255,0.12); color: var(--ebay-blue); }
        .alert-platform.snapdeal { background: rgba(249,115,22,0.1); color: var(--snap-orng); }
        .alert-prices { display: flex; align-items: center; gap: 8px; }
        .price-chip {
            font-size: 12px; padding: 3px 9px; border-radius: 99px;
            display: flex; align-items: center; gap: 4px;
        }
        .price-chip.current { background: rgba(255,255,255,0.06); color: var(--text-2); }
        .price-chip.target  { background: var(--green-dim); color: var(--green); border: 1px solid rgba(34,197,94,0.2); font-weight: 600; }
        .price-chip svg { flex-shrink: 0; }

        .alert-date { font-size: 11.5px; color: var(--text-3); }

        .alert-actions { display: flex; gap: 8px; align-items: center; flex-shrink: 0; }
        .btn-view-link {
            padding: 7px 12px; border-radius: 7px; font-size: 12.5px; font-weight: 500;
            color: var(--text-2); background: rgba(255,255,255,0.05);
            border: 1px solid var(--border-md); text-decoration: none;
            display: flex; align-items: center; gap: 5px;
            transition: background 0.15s, color 0.15s;
        }
        .btn-view-link:hover { background: rgba(255,255,255,0.09); color: var(--text-1); }
        .btn-delete {
            width: 34px; height: 34px; border-radius: 7px;
            border: 1px solid rgba(239,68,68,0.2);
            background: var(--red-dim); color: var(--red);
            cursor: pointer; display: flex; align-items: center; justify-content: center;
            transition: background 0.15s, transform 0.1s;
        }
        .btn-delete:hover { background: rgba(239,68,68,0.22); transform: scale(1.05); }

        /* Empty state */
        .empty-state {
            text-align: center; padding: 50px 20px;
            border: 1px dashed var(--border-md); border-radius: var(--radius-lg);
        }
        .empty-icon { font-size: 36px; margin-bottom: 14px; display: block; opacity: 0.5; }
        .empty-state h3 { font-family: 'Syne', sans-serif; font-size: 17px; font-weight: 600; color: var(--text-1); margin-bottom: 6px; }
        .empty-state p  { font-size: 13.5px; color: var(--text-3); }

        /* ─── RESPONSIVE ─── */
        @media (max-width: 700px) {
            .page { padding: 24px 16px 60px; }
            .navbar { padding: 0 16px; }
            .nav-link span { display: none; }
            .form-row { grid-template-columns: 1fr; }
            .alert-card { flex-wrap: wrap; }
            .alert-actions { width: 100%; justify-content: flex-end; }
        }

        @keyframes fadeUp { from { opacity: 0; transform: translateY(12px); } to { opacity: 1; transform: translateY(0); } }
        .page-header    { animation: fadeUp 0.4s ease both; }
        .set-alert-card { animation: fadeUp 0.4s 0.06s ease both; }
    </style>
</head>
<body>

<!-- NAVBAR -->
<nav class="navbar">
    <a href="dashboard.php" class="nav-brand">
        <span class="nav-brand-icon">◈</span>
        <span class="nav-brand-name">PriceCompare</span>
    </a>
    <div class="nav-right">
        <a href="price_alert.php" class="nav-link active">
            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9"/>
                <path d="M13.73 21a2 2 0 0 1-3.46 0"/>
            </svg>
            <span>Price Alerts</span>
        </a>
        <a href="wishlist.php" class="nav-link">
            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M20.84 4.61a5.5 5.5 0 0 0-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 0 0-7.78 7.78l1.06 1.06L12 21.23l7.78-7.78 1.06-1.06a5.5 5.5 0 0 0 0-7.78z"/></svg>
            <span>Wishlist</span>
        </a>
        <a href="profile.php" class="nav-link">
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
            <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9"/>
                <path d="M13.73 21a2 2 0 0 1-3.46 0"/>
            </svg>
            Notifications
        </p>
        <h1 class="page-title">Price Alerts</h1>
        <p class="page-sub">Set a target price — we'll notify you when the product drops below it.</p>
    </div>

    <!-- STATUS BANNERS -->
    <?php if ($success_msg): ?>
    <div class="alert-banner success">
        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polyline points="20 6 9 17 4 12"/></svg>
        <?= htmlspecialchars($success_msg) ?>
    </div>
    <?php endif; ?>
    <?php if ($error_msg): ?>
    <div class="alert-banner error">
        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>
        <?= htmlspecialchars($error_msg) ?>
    </div>
    <?php endif; ?>

    <!-- ── SET ALERT CARD ── -->
    <div class="set-alert-card">
        <div class="set-alert-header">
            <div class="set-alert-icon">
                <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9"/>
                    <path d="M13.73 21a2 2 0 0 1-3.46 0"/>
                </svg>
            </div>
            <div>
                <p class="set-alert-title"><?= $has_prefill ? 'Set Alert for This Product' : 'Set a New Price Alert' ?></p>
                <p class="set-alert-sub"><?= $has_prefill ? 'Enter your target price below — fields are pre-filled from your search.' : 'Enter the product details and your desired target price.' ?></p>
            </div>
        </div>

        <?php if ($has_prefill && $pre_image): ?>
        <!-- Product preview strip (shown only when coming from dashboard) -->
        <div class="product-preview">
            <div class="preview-img">
                <img src="<?= $pre_image ?>" alt="product" loading="lazy">
            </div>
            <div class="preview-info">
                <p class="preview-title"><?= $pre_title ?></p>
                <span class="preview-platform <?= htmlspecialchars($pre_platform) ?>">
                    <?= ucfirst(htmlspecialchars($pre_platform)) ?>
                </span>
            </div>
            <?php if ($pre_price): ?>
            <div class="preview-price"><?= $pre_price ?></div>
            <?php endif; ?>
        </div>
        <?php endif; ?>

        <div class="set-alert-body">
            <form method="POST" action="price_alert.php">
                <input type="hidden" name="save_alert" value="1">
                <input type="hidden" name="product_image" value="<?= $pre_image ?>">
                <input type="hidden" name="product_link"  value="<?= $pre_link ?>">

                <div class="form-row">
                    <div class="form-group">
                        <label class="form-label" for="product_title">Product Name</label>
                        <input class="form-input" type="text" id="product_title" name="product_title"
                            value="<?= $pre_title ?>"
                            placeholder="e.g. Samsung Galaxy S24"
                            <?= $has_prefill ? 'readonly' : 'required' ?>>
                        <?php if ($has_prefill): ?>
                        <p class="form-hint">Auto-filled from your search result.</p>
                        <?php endif; ?>
                    </div>
                    <div class="form-group">
                        <label class="form-label" for="platform">Platform</label>
                        <select class="form-input" id="platform" name="platform" <?= $has_prefill ? 'disabled' : '' ?>>
                            <option value="ebay"     <?= $pre_platform === 'ebay'     ? 'selected' : '' ?>>eBay</option>
                            <option value="snapdeal" <?= $pre_platform === 'snapdeal' ? 'selected' : '' ?>>Snapdeal</option>
                        </select>
                        <?php if ($has_prefill): ?>
                        <!-- disabled select not submitted — use hidden field -->
                        <input type="hidden" name="platform" value="<?= $pre_platform ?>">
                        <?php endif; ?>
                    </div>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label class="form-label" for="current_price">Current Price</label>
                        <input class="form-input" type="text" id="current_price" name="current_price"
                            value="<?= $pre_price ?>"
                            placeholder="e.g. ₹32,000"
                            <?= $has_prefill ? 'readonly' : '' ?>>
                        <p class="form-hint">For reference only.</p>
                    </div>
                    <div class="form-group">
                        <label class="form-label" for="target_price">Your Target Price <span style="color:var(--yellow)">*</span></label>
                        <div class="target-input-wrap">
                            <span class="target-prefix">₹</span>
                            <input class="form-input" type="number" id="target_price" name="target_price"
                                placeholder="25000" min="1" step="1" required
                                style="padding-left:28px;"
                                autofocus>
                        </div>
                        <p class="form-hint">Alert fires when price drops to or below this.</p>
                    </div>
                </div>

                <div class="form-footer">
                    <a href="dashboard.php" class="btn btn-ghost">
                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="19" y1="12" x2="5" y2="12"/><polyline points="12 19 5 12 12 5"/></svg>
                        Back
                    </a>
                    <button type="submit" class="btn btn-primary">
                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9"/>
                            <path d="M13.73 21a2 2 0 0 1-3.46 0"/>
                        </svg>
                        Set Price Alert
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- ── ACTIVE ALERTS LIST ── -->
    <div class="alerts-section-header">
        <h2 class="alerts-section-title">
            Active Alerts
            <span class="alerts-count"><?= count($alerts) ?></span>
        </h2>
    </div>

    <?php if (empty($alerts)): ?>
    <div class="empty-state">
        <span class="empty-icon">🔔</span>
        <h3>No alerts yet</h3>
        <p>Click the 🔔 bell on any product card to set a price alert without typing anything.</p>
    </div>
    <?php else: ?>

    <?php foreach ($alerts as $i => $alert): ?>
    <?php
        $a_title    = htmlspecialchars($alert['product_title']);
        $a_current  = htmlspecialchars($alert['current_price']);
        $a_target   = htmlspecialchars($alert['target_price']);
        $a_platform = htmlspecialchars($alert['platform']);
        $a_image    = htmlspecialchars($alert['product_image'] ?? '');
        $a_link     = htmlspecialchars($alert['product_link']  ?? '#');
        $a_id       = intval($alert['id']);
        $a_date     = date('d M Y', strtotime($alert['created_at']));
    ?>
    <div class="alert-card" style="animation-delay: <?= $i * 0.05 ?>s">
        <div class="alert-img">
            <?php if ($a_image): ?>
                <img src="<?= $a_image ?>" alt="product" loading="lazy">
            <?php else: ?>
                <span class="no-img">📦</span>
            <?php endif; ?>
        </div>

        <div class="alert-info">
            <p class="alert-title" title="<?= $a_title ?>"><?= $a_title ?></p>
            <div class="alert-meta">
                <span class="alert-platform <?= $a_platform ?>"><?= ucfirst($a_platform) ?></span>
                <div class="alert-prices">
                    <?php if ($a_current): ?>
                    <span class="price-chip current">
                        <svg width="10" height="10" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="12" y1="1" x2="12" y2="23"/><path d="M17 5H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6"/></svg>
                        <?= $a_current ?>
                    </span>
                    <?php endif; ?>
                    <span class="price-chip target">
                        <svg width="10" height="10" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="23 6 13.5 15.5 8.5 10.5 1 18"/><polyline points="17 6 23 6 23 12"/></svg>
                        Target ₹<?= number_format($a_target) ?>
                    </span>
                </div>
                <span class="alert-date">Set <?= $a_date ?></span>
            </div>
        </div>

        <div class="alert-actions">
            <?php if ($a_link && $a_link !== '#'): ?>
            <a href="<?= $a_link ?>" target="_blank" rel="noopener" class="btn-view-link">
                <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M18 13v6a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h6"/><polyline points="15 3 21 3 21 9"/><line x1="10" y1="14" x2="21" y2="3"/></svg>
                View
            </a>
            <?php endif; ?>
            <form method="POST" action="price_alert.php" style="display:inline;">
                <input type="hidden" name="delete_id" value="<?= $a_id ?>">
                <button type="submit" class="btn-delete" title="Remove alert"
                    onclick="return confirm('Remove this price alert?')">
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="3 6 5 6 21 6"/><path d="M19 6l-1 14H6L5 6"/><path d="M10 11v6M14 11v6"/><path d="M9 6V4h6v2"/></svg>
                </button>
            </form>
        </div>
    </div>
    <?php endforeach; ?>

    <?php endif; ?>

</div><!-- /page -->

</body>
</html>