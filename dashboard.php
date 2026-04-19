<?php
session_start();

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$conn = new mysqli(getenv("DB_HOST") ?: "localhost", getenv("DB_USER") ?: "root", getenv("DB_PASS") ?: "", getenv("DB_NAME") ?: "price_comparison");
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

$user_name    = $_SESSION['user_name'] ?? 'User';
$user_initial = strtoupper(substr($user_name, 0, 1));
$user_id      = intval($_SESSION['user_id']);

// ── Fetch wishlisted items for this user (prepared) ───────────
$wishlisted_titles = [];
$stmt = $conn->prepare("SELECT product_title, platform FROM wishlist WHERE user_id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$wl_res = $stmt->get_result();
while ($wl_row = $wl_res->fetch_assoc()) {
    $wishlisted_titles[$wl_row['platform'] . '::' . $wl_row['product_title']] = true;
}
$stmt->close();

// ── Fetch alerted items for this user (prepared) ─────────────
$alerted_titles = [];
$stmt = $conn->prepare("SELECT product_title, platform FROM price_alerts WHERE user_id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$al_res = $stmt->get_result();
while ($al_row = $al_res->fetch_assoc()) {
    $alerted_titles[$al_row['platform'] . '::' . $al_row['product_title']] = true;
}
$stmt->close();

// ── Wishlist count for stat card (prepared) ───────────────────
$wcount = 0;
$stmt = $conn->prepare("SELECT COUNT(*) AS cnt FROM wishlist WHERE user_id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$wcount_row = $stmt->get_result()->fetch_assoc();
$wcount = intval($wcount_row['cnt']);
$stmt->close();

// ── Log search history if query present (prepared) ────────────
$query = trim($_GET['query'] ?? '');
if ($query !== '') {
    $stmt = $conn->prepare("INSERT INTO search_history (user_id, search_query) VALUES (?, ?)");
    $stmt->bind_param("is", $user_id, $query);
    $stmt->execute();
    $stmt->close();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard — PriceCompare</title>
    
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
            --amazon-gold: #ff9900;
            --flip-blue:  #2874f0;
            --flip-yellow:#ffc200;
            --green:      #22c55e;
            --yellow:     #eab308;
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
            background: rgba(10,15,30,0.85);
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
            text-decoration: none;
            transition: background 0.15s ease, color 0.15s ease;
            border: 1px solid transparent;
        }
        .nav-link:hover { background: rgba(255,255,255,0.06); color: var(--text-1); border-color: var(--border); }
        .nav-link.alert-link { color: var(--yellow); }
        .nav-link.alert-link:hover { background: rgba(234,179,8,0.08); border-color: rgba(234,179,8,0.2); color: var(--yellow); }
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
            max-width: 1200px; margin: 0 auto; padding: 40px 28px 80px;
        }

        /* ─── SEARCH HERO ─── */
        .search-hero {
            background: linear-gradient(160deg, #0f172a 0%, #1a1040 55%, #0f2a4a 100%);
            border: 1px solid var(--border-md);
            border-radius: 20px; padding: 44px 48px;
            margin-bottom: 36px; position: relative; overflow: hidden;
        }
        .search-hero::before {
            content: ''; position: absolute; inset: 0;
            background:
                radial-gradient(ellipse 60% 60% at 5% 110%, rgba(109,40,217,0.2) 0%, transparent 65%),
                radial-gradient(ellipse 50% 40% at 95% 0%,  rgba(26,86,219,0.13)  0%, transparent 65%);
            pointer-events: none;
        }
        .search-hero-inner { position: relative; z-index: 1; }
        .search-eyebrow { font-size: 11.5px; font-weight: 500; letter-spacing: 0.1em; text-transform: uppercase; color: var(--purple-lt); margin-bottom: 10px; }
        .search-title { font-family: 'Syne', sans-serif; font-size: clamp(22px, 3vw, 32px); font-weight: 700; color: #fff; letter-spacing: -0.02em; margin-bottom: 6px; }
        .search-title em { font-style: italic; color: #c4b5fd; }
        .search-sub { font-size: 14px; color: var(--text-2); margin-bottom: 28px; }
        .search-bar { display: flex; gap: 10px; max-width: 600px; }
        .search-input {
            flex: 1; padding: 13px 18px;
            background: rgba(255,255,255,0.07);
            border: 1px solid rgba(255,255,255,0.12);
            border-radius: var(--radius-md);
            font-family: 'DM Sans', sans-serif; font-size: 14.5px; color: #fff;
            outline: none; transition: border-color 0.18s, box-shadow 0.18s, background 0.18s;
        }
        .search-input::placeholder { color: rgba(255,255,255,0.3); }
        .search-input:focus { border-color: var(--purple-lt); background: rgba(255,255,255,0.1); box-shadow: 0 0 0 3px rgba(124,58,237,0.15); }
        .search-btn {
            padding: 13px 24px; background: var(--purple); color: #fff;
            border: none; border-radius: var(--radius-md);
            font-family: 'DM Sans', sans-serif; font-size: 14.5px; font-weight: 500;
            cursor: pointer; display: flex; align-items: center; gap: 8px;
            transition: background 0.18s, transform 0.1s; white-space: nowrap;
        }
        .search-btn:hover  { background: #6d28d9; }
        .search-btn:active { transform: scale(0.97); }

        /* ─── STATS ─── */
        .stats-row { display: grid; grid-template-columns: repeat(3, 1fr); gap: 14px; margin-bottom: 36px; }
        .stat-card {
            background: var(--bg-card); border: 1px solid var(--border);
            border-radius: var(--radius-lg); padding: 20px 22px;
            display: flex; align-items: center; gap: 14px;
            transition: border-color 0.2s;
        }
        .stat-card:hover { border-color: var(--border-md); }
        .stat-icon { width: 40px; height: 40px; border-radius: 10px; display: flex; align-items: center; justify-content: center; flex-shrink: 0; }
        .stat-icon.purple { background: rgba(124,58,237,0.15); color: var(--purple-lt); }
        .stat-icon.amazon { background: rgba(255,153,0,0.12);  color: var(--amazon-gold); }
        .stat-icon.orange { background: rgba(40,116,240,0.12);  color: var(--flip-blue); }
        .stat-label { font-size: 12px; color: var(--text-3); font-weight: 500; letter-spacing: 0.02em; text-transform: uppercase; margin-bottom: 2px; }
        .stat-value { font-family: 'Syne', sans-serif; font-size: 20px; font-weight: 700; color: var(--text-1); letter-spacing: -0.02em; }

        /* ─── RESULTS ─── */
        .results-header { display: flex; align-items: center; justify-content: space-between; margin-bottom: 20px; }
        .results-title { font-family: 'Syne', sans-serif; font-size: 18px; font-weight: 700; color: var(--text-1); letter-spacing: -0.02em; }
        .results-title em { color: var(--purple-lt); font-style: italic; }
        .results-badge { font-size: 12px; padding: 4px 10px; background: var(--purple-dim); border: 1px solid rgba(124,58,237,0.25); border-radius: 99px; color: var(--purple-lt); font-weight: 500; }

        .results-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 24px; }
        .platform-col { display: flex; flex-direction: column; }
        .platform-header {
            display: flex; align-items: center; gap: 10px;
            padding: 16px 20px; background: var(--bg-card);
            border: 1px solid var(--border); border-bottom: none;
            border-radius: var(--radius-lg) var(--radius-lg) 0 0;
        }
        .platform-dot { width: 8px; height: 8px; border-radius: 50%; }
        .platform-dot.amazon { background: var(--amazon-gold); box-shadow: 0 0 8px rgba(255,153,0,0.5); }
        .platform-dot.flipkart { background: var(--flip-blue); box-shadow: 0 0 8px rgba(40,116,240,0.5); }
        .platform-name { font-family: 'Syne', sans-serif; font-size: 14px; font-weight: 700; letter-spacing: -0.01em; }
        .platform-name.amazon { color: var(--amazon-gold); }
        .platform-name.flipkart { color: var(--flip-blue); }
        .platform-count { margin-left: auto; font-size: 12px; color: var(--text-3); }
        .cards-list {
            background: var(--bg-card2); border: 1px solid var(--border); border-top: none;
            border-radius: 0 0 var(--radius-lg) var(--radius-lg);
            display: flex; flex-direction: column;
            overflow: hidden; padding: 8px; gap: 8px;
        }

        /* ─── PRODUCT CARD ─── */
        .product-card {
            background: var(--bg-card); border: 1px solid var(--border);
            border-radius: var(--radius-md); padding: 14px;
            display: flex; gap: 14px; align-items: flex-start;
            transition: border-color 0.18s, transform 0.15s;
        }
        .product-card:hover { border-color: var(--border-md); transform: translateY(-1px); }
        .product-img-wrap {
            width: 68px; height: 68px; border-radius: var(--radius-sm);
            background: rgba(255,255,255,0.04); border: 1px solid var(--border);
            overflow: hidden; flex-shrink: 0;
            display: flex; align-items: center; justify-content: center;
        }
        .product-img-wrap img { width: 100%; height: 100%; object-fit: contain; mix-blend-mode: lighten; }
        .product-img-wrap .img-placeholder { font-size: 22px; color: var(--text-3); }
        .product-body { flex: 1; min-width: 0; }
        .product-title { font-size: 13px; color: var(--text-1); line-height: 1.5; margin-bottom: 6px; display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical; overflow: hidden; }
        .product-price { font-family: 'Syne', sans-serif; font-size: 17px; font-weight: 700; color: var(--text-1); letter-spacing: -0.02em; margin-bottom: 10px; }
        .product-price .currency { font-size: 12px; font-weight: 500; color: var(--text-3); margin-right: 1px; }
        .product-actions { display: flex; gap: 7px; }

        .btn-view {
            flex: 1; padding: 7px 10px; border-radius: 7px; border: none;
            font-family: 'DM Sans', sans-serif; font-size: 12.5px; font-weight: 500;
            cursor: pointer; text-decoration: none;
            display: flex; align-items: center; justify-content: center; gap: 5px;
            transition: background 0.15s, transform 0.1s;
        }
        .btn-view:active { transform: scale(0.96); }
        .btn-view.amazon { background: rgba(255,153,0,0.12); color: var(--amazon-gold); border: 1px solid rgba(255,153,0,0.2); }
        .btn-view.amazon:hover { background: rgba(255,153,0,0.2); }
        .btn-view.flipkart { background: rgba(40,116,240,0.1); color: var(--flip-blue); border: 1px solid rgba(40,116,240,0.2); }
        .btn-view.flipkart:hover { background: rgba(40,116,240,0.18); }

        /* ─── HEART BUTTON ─── */
        .btn-wish {
            width: 34px; height: 34px; border-radius: 7px;
            border: 1px solid var(--border-md);
            background: rgba(255,255,255,0.04);
            color: var(--text-3); cursor: pointer;
            display: flex; align-items: center; justify-content: center;
            flex-shrink: 0; font-size: 16px;
            transition: background 0.2s, color 0.2s, border-color 0.2s, transform 0.15s;
            font-family: inherit;
        }
        .btn-wish:hover { background: rgba(239,68,68,0.1); border-color: rgba(239,68,68,0.3); color: #f87171; transform: scale(1.1); }
        .btn-wish.wishlisted { background: rgba(239,68,68,0.15); border-color: rgba(239,68,68,0.4); color: #ef4444; }
        .btn-wish.wishlisted:hover { background: rgba(239,68,68,0.25); color: #ef4444; }

        /* ─── BELL BUTTON ─── */
        .btn-bell {
            width: 34px; height: 34px; border-radius: 7px;
            border: 1px solid var(--border-md);
            background: rgba(255,255,255,0.04);
            color: var(--text-3); cursor: pointer;
            display: flex; align-items: center; justify-content: center;
            flex-shrink: 0;
            transition: background 0.2s, color 0.2s, border-color 0.2s, transform 0.15s;
            text-decoration: none;
        }
        .btn-bell:hover { background: rgba(234,179,8,0.12); border-color: rgba(234,179,8,0.3); color: var(--yellow); transform: scale(1.1); }
        .btn-bell.alerted { background: rgba(234,179,8,0.15); border-color: rgba(234,179,8,0.4); color: var(--yellow); }
        .btn-bell.alerted:hover { background: rgba(234,179,8,0.25); }
        .btn-bell svg { pointer-events: none; }

        /* Animations */
        @keyframes heartPop {
            0%   { transform: scale(1); }
            40%  { transform: scale(1.4); }
            70%  { transform: scale(0.9); }
            100% { transform: scale(1); }
        }
        .btn-wish.pop { animation: heartPop 0.35s ease forwards; }

        @keyframes bellRing {
            0%,100% { transform: rotate(0deg); }
            20%     { transform: rotate(-18deg); }
            40%     { transform: rotate(18deg); }
            60%     { transform: rotate(-10deg); }
            80%     { transform: rotate(10deg); }
        }
        .btn-bell.ring { animation: bellRing 0.45s ease forwards; }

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
        #toast .toast-icon { font-size: 15px; }

        /* ─── EMPTY STATE ─── */
        .empty-state {
            text-align: center; padding: 60px 20px;
            border: 1px dashed var(--border-md); border-radius: var(--radius-lg); margin-top: 12px;
        }
        .empty-icon { font-size: 40px; margin-bottom: 16px; display: block; opacity: 0.5; }
        .empty-state h3 { font-family: 'Syne', sans-serif; font-size: 18px; font-weight: 600; color: var(--text-1); margin-bottom: 8px; }
        .empty-state p { font-size: 14px; color: var(--text-3); }
        .no-results { text-align: center; padding: 30px 16px; color: var(--text-3); font-size: 13.5px; }

        /* ─── RESPONSIVE ─── */
        @media (max-width: 900px) {
            .results-grid { grid-template-columns: 1fr; }
            .stats-row    { grid-template-columns: 1fr 1fr; }
        }
        @media (max-width: 600px) {
            .page       { padding: 24px 16px 60px; }
            .search-hero { padding: 28px 22px; }
            .search-bar { flex-direction: column; }
            .navbar     { padding: 0 16px; }
            .stats-row  { grid-template-columns: 1fr; }
            .nav-link span { display: none; }
        }

        @keyframes fadeUp { from { opacity: 0; transform: translateY(16px); } to { opacity: 1; transform: translateY(0); } }
        .search-hero    { animation: fadeUp 0.45s ease both; }
        .stats-row      { animation: fadeUp 0.45s 0.10s ease both; }
        .results-header { animation: fadeUp 0.45s 0.18s ease both; }
        .results-grid   { animation: fadeUp 0.45s 0.25s ease both; }
    </style>
</head>
<body>

<!-- TOAST -->
<div id="toast"><span class="toast-icon">♥</span><span id="toastMsg">Added to wishlist</span></div>

<!-- NAVBAR -->
<nav class="navbar">
    <a href="dashboard.php" class="nav-brand">
        <span class="nav-brand-icon">◈</span>
        <span class="nav-brand-name">PriceCompare</span>
    </a>
    <div class="nav-right">
        <!-- Price Alert -->
        <a href="price_alert.php" class="nav-link alert-link">
            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9"/>
                <path d="M13.73 21a2 2 0 0 1-3.46 0"/>
            </svg>
            <span>Price Alert</span>
        </a>
        <!-- Wishlist -->
        <a href="wishlist.php" class="nav-link">
            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M20.84 4.61a5.5 5.5 0 0 0-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 0 0-7.78 7.78l1.06 1.06L12 21.23l7.78-7.78 1.06-1.06a5.5 5.5 0 0 0 0-7.78z"/></svg>
            <span>Wishlist</span>
        </a>
        <!-- Feedback -->
        <a href="feedback.php" class="nav-link">
            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/></svg>
            <span>Feedback</span>
        </a>
        <!-- Profile -->
        <a href="profile.php" class="nav-link">
            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
            <span>Profile</span>
        </a>
        <!-- Logout -->
        <a href="logout.php" class="nav-link">
            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" y1="12" x2="9" y2="12"/></svg>
            <span>Logout</span>
        </a>
        <div class="nav-avatar" title="<?= htmlspecialchars($user_name) ?>"><?= htmlspecialchars($user_initial) ?></div>
    </div>
</nav>

<!-- PAGE -->
<div class="page">

    <!-- SEARCH HERO -->
    <section class="search-hero">
        <div class="search-hero-inner">
            <p class="search-eyebrow">Smart Shopping</p>
            <h1 class="search-title">Find the best price,<br><em>instantly.</em></h1>
            <p class="search-sub">Compare across Amazon, Flipkart and more — all in one search.</p>
            <form method="GET" action="dashboard.php" class="search-bar" id="searchForm">
                <input class="search-input" type="text" name="query"
                    placeholder="Search for phones, laptops, headphones…"
                    value="<?= htmlspecialchars($query) ?>"
                    required autocomplete="off">
                <!-- Hidden inputs to preserve filters when searching -->
                <input type="hidden" name="filterBrand" id="hfBrand" value="<?= htmlspecialchars($_GET['filterBrand'] ?? 'all') ?>">
                <input type="hidden" name="filterRating" id="hfRating" value="<?= htmlspecialchars($_GET['filterRating'] ?? 'all') ?>">
                
                <button type="submit" class="search-btn">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
                    Search
                </button>
            </form>
        </div>
    </section>

    <!-- STATS ROW -->
    <div class="stats-row">
        <div class="stat-card">
            <div class="stat-icon purple">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
            </div>
            <div><p class="stat-label">Platforms</p><p class="stat-value">2 Active</p></div>
        </div>
        <div class="stat-card">
            <div class="stat-icon amazon">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="22 12 18 12 15 21 9 3 6 12 2 12"/></svg>
            </div>
            <div><p class="stat-label">Amazon Results</p><p class="stat-value" id="amazonCount">—</p></div>
        </div>
        <div class="stat-card">
            <div class="stat-icon orange">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M20.84 4.61a5.5 5.5 0 0 0-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 0 0-7.78 7.78l1.06 1.06L12 21.23l7.78-7.78 1.06-1.06a5.5 5.5 0 0 0 0-7.78z"/></svg>
            </div>
            <div>
                <p class="stat-label">Wishlisted</p>
                <p class="stat-value" id="wishlistCount"><?= $wcount ?> Items</p>
            </div>
        </div>
    </div>

    <?php if ($query !== ''): ?>

    <!-- RESULTS HEADER -->
    <div class="results-header">
        <h2 class="results-title">Results for "<em><?= htmlspecialchars($query) ?></em>"</h2>
        <span class="results-badge" id="resultsBadge">Loading…</span>
    </div>

    <!-- RESULTS GRID -->
    <div class="results-grid">

        <?php
            $filterBrand  = $_GET['filterBrand'] ?? 'all';
            $filterRating = $_GET['filterRating'] ?? 'all';

            // Execute unified scraper once for both platforms
            $pythonPath = "python";
            $searchCmd  = "$pythonPath scrapper.py " . escapeshellarg($query) . " " . escapeshellarg($filterBrand) . " " . escapeshellarg($filterRating) . " 2>&1";
            $output     = shell_exec($searchCmd);
            
            $resultsData = json_decode($output, true);
            
            // Check for JSON errors or scraper failures
            if (json_last_error() !== JSON_ERROR_NONE) {
                // If JSON fails, maybe the scraper had an error.
                error_log("Scraper Error: " . $output);
                $amazonData   = [];
                $flipkartData = [];
            } else {
                $amazonData   = $resultsData['amazon']   ?? [];
                $flipkartData = $resultsData['flipkart'] ?? [];
            }

            // Extract unique brands for filters
            $allProducts = array_merge($amazonData, $flipkartData);
            $brandsDict = [];
            foreach ($allProducts as $p) {
                $b = $p['brand'] ?? '';
                if ($b !== '' && $b !== 'Unknown') {
                    $brandsDict[$b] = true;
                }
            }
            $uniqueBrands = array_keys($brandsDict);
            sort($uniqueBrands);
        ?>

    <!-- FILTERS BAR (INLINE) -->
    <style>
        .filters-inline-container {
            background: #111827; border: 1px solid var(--border-md); border-radius: 16px;
            padding: 24px; margin-bottom: 24px; box-shadow: 0 4px 12px rgba(0,0,0,0.2);
            grid-column: 1 / -1; width: 100%;
        }
        .filter-section { margin-bottom: 24px; }
        .filter-section:last-child { margin-bottom: 0; }
        .filter-section-title {
            font-size: 13px; font-weight: 600; text-transform: uppercase; color: var(--text-2); letter-spacing: 0.05em; margin-bottom: 12px;
        }

        /* Modern Radio Box */
        .radio-box-container { display: flex; flex-wrap: wrap; gap: 10px; }
        .radio-box {
            display: flex; align-items: center; gap: 8px; padding: 12px 16px;
            background: #151d30; border: 1px solid var(--border); border-radius: 12px;
            cursor: pointer; transition: all 0.2s;
        }
        .radio-box input[type="radio"] { display: none; }
        .radio-indicator {
            width: 16px; height: 16px; border-radius: 50%; border: 2px solid white;
            display: flex; align-items: center; justify-content: center; flex-shrink: 0;
            transition: all 0.2s; background: transparent;
        }
        .radio-box input[type="radio"]:checked + .radio-indicator {
            border-color: var(--purple); background: var(--purple);
            box-shadow: inset 0 0 0 3px #151d30;
        }
        .radio-box:has(input[type="radio"]:checked) {
            border-color: var(--purple-lt); background: rgba(124, 58, 237, 0.1);
        }
        .radio-label-text { font-size: 14px; color: var(--text-1); font-weight: 500; }
    </style>

    <div class="filters-inline-container">
        <form id="inlineFiltersForm" onchange="submitFilterForm(event)">
            <!-- Sort By Price -->
            <div class="filter-section">
                <div class="filter-section-title">Sort By Price</div>
                <div class="radio-box-container">
                    <label class="radio-box">
                        <input type="radio" name="sortPrice" value="default" checked onchange="applyFilters()">
                        <div class="radio-indicator"></div><span class="radio-label-text">Popularity (Default)</span>
                    </label>
                    <label class="radio-box">
                        <input type="radio" name="sortPrice" value="lowHigh" onchange="applyFilters()">
                        <div class="radio-indicator"></div><span class="radio-label-text">Lowest to Highest Pricing</span>
                    </label>
                    <label class="radio-box">
                        <input type="radio" name="sortPrice" value="highLow" onchange="applyFilters()">
                        <div class="radio-indicator"></div><span class="radio-label-text">Highest to Lowest Pricing</span>
                    </label>
                </div>
            </div>

            <!-- Filter By Rating -->
            <div class="filter-section">
                <div class="filter-section-title">Filter By Rating (via API)</div>
                <div class="radio-box-container">
                    <label class="radio-box">
                        <input type="radio" name="modalFilterRating" value="all" <?= $filterRating=='all'?'checked':'' ?>>
                        <div class="radio-indicator"></div><span class="radio-label-text">All Ratings</span>
                    </label>
                    <label class="radio-box">
                        <input type="radio" name="modalFilterRating" value="4" <?= $filterRating=='4'?'checked':'' ?>>
                        <div class="radio-indicator"></div><span class="radio-label-text">4★ & Up</span>
                    </label>
                    <label class="radio-box">
                        <input type="radio" name="modalFilterRating" value="3" <?= $filterRating=='3'?'checked':'' ?>>
                        <div class="radio-indicator"></div><span class="radio-label-text">3★ & Up</span>
                    </label>
                </div>
            </div>

            <!-- Filter By Brand -->
            <?php if(!empty($uniqueBrands) || $filterBrand !== 'all'): ?>
            <div class="filter-section">
                <div class="filter-section-title">Filter By Brand (via API)</div>
                <div class="radio-box-container">
                    <label class="radio-box">
                        <input type="radio" name="modalFilterBrand" value="all" <?= $filterBrand=='all'?'checked':'' ?>>
                        <div class="radio-indicator"></div><span class="radio-label-text">All Brands</span>
                    </label>
                    <?php 
                    // If we already filtered by a brand not in the unique list, ensure it's still an option
                    if ($filterBrand !== 'all' && !in_array($filterBrand, $uniqueBrands)) {
                        $uniqueBrands[] = $filterBrand;
                    }
                    foreach($uniqueBrands as $b): 
                        $safeB = htmlspecialchars($b);
                    ?>
                        <label class="radio-box">
                            <input type="radio" name="modalFilterBrand" value="<?= $safeB ?>" <?= $filterBrand==$b?'checked':'' ?>>
                            <div class="radio-indicator"></div><span class="radio-label-text"><?= $safeB ?></span>
                        </label>
                    <?php endforeach; ?>
                </div>
            </div>
            <?php endif; ?>
        </form>
    </div>


        <!-- ── AMAZON COLUMN ─────────────────────────────────── -->
        <div class="platform-col">
            <div class="platform-header">
                <span class="platform-dot amazon"></span>
                <span class="platform-name amazon">Amazon</span>
                <span class="platform-count" id="amazonCount">—</span>
            </div>
            <div class="cards-list" id="amazonList">
            <?php
                $amazonCount = 0;
                if (!empty($amazonData)) {
                    foreach ($amazonData as $item) {
                        $img   = htmlspecialchars($item['image'] ?? '');
                        $title = htmlspecialchars($item['title'] ?? 'No title');
                        $price = htmlspecialchars($item['price'] ?? '');
                        $link  = htmlspecialchars($item['link']  ?? '#');
                        $amazonCount++;

                        $rawTitle  = htmlspecialchars_decode($title);
                        $wlKey     = 'amazon::' . $rawTitle;
                        $isWished  = isset($wishlisted_titles[$wlKey]) ? 'wishlisted' : '';
                        $isAlerted = isset($alerted_titles[$wlKey])    ? 'alerted'    : '';

                        $alertUrl = 'price_alert.php?title='  . urlencode($rawTitle)
                                  . '&price='  . urlencode(htmlspecialchars_decode($price))
                                  . '&image='  . urlencode(htmlspecialchars_decode($img))
                                  . '&link='   . urlencode(htmlspecialchars_decode($link))
                                  . '&platform=amazon';

                        $heartIcon = $isWished ? '♥' : '♡';

                        $brand = htmlspecialchars($item['brand'] ?? 'Unknown');
                        $rating= htmlspecialchars($item['rating']?? '0');
                        $cleanPrice = floatval(preg_replace('/[^\d.]/', '', $price));

                        echo "
                        <div class='product-card filterable-product' data-brand='$brand' data-rating='$rating' data-priceval='$cleanPrice'>
                            <div class='product-img-wrap'>
                                " . ($img ? "<img src='$img' alt='product' loading='lazy'>" : "<span class='img-placeholder'>📦</span>") . "
                            </div>
                            <div class='product-body'>
                                <p class='product-title'>$title</p>
                                <p class='product-price'>$price <span style='font-size: 12px; color: var(--text-3); font-weight: normal; margin-left: 6px;'>★ $rating</span></p>
                                <div class='product-actions'>
                                    <a href='$link' target='_blank' rel='noopener noreferrer' class='btn-view amazon'>
                                        <svg width='12' height='12' viewBox='0 0 24 24' fill='none' stroke='currentColor' stroke-width='2.5'><path d='M18 13v6a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h6'/><polyline points='15 3 21 3 21 9'/><line x1='10' y1='14' x2='21' y2='3'/></svg>
                                        View on Amazon
                                    </a>
                                    <a href='$alertUrl' class='btn-bell $isAlerted' title='Set Price Alert'>
                                        <svg width='15' height='15' viewBox='0 0 24 24' fill='none' stroke='currentColor' stroke-width='2'>
                                            <path d='M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9'/>
                                            <path d='M13.73 21a2 2 0 0 1-3.46 0'/>
                                        </svg>
                                    </a>
                                    <button class='btn-wish $isWished'
                                        title='Add to Wishlist'
                                        onclick='toggleWishlist(this)'
                                        data-title='$title'
                                        data-price='$price'
                                        data-image='$img'
                                        data-link='$link'
                                        data-platform='amazon'>$heartIcon</button>
                                </div>
                            </div>
                        </div>";
                    }
                } else {
                    echo "<div class='no-results'>No Amazon results found.</div>";
                }
            ?>
            </div>
        </div>

        <!-- ── FLIPKART COLUMN ────────────────────────────── -->
        <div class="platform-col">
            <div class="platform-header">
                <span class="platform-dot flipkart"></span>
                <span class="platform-name flipkart">Flipkart</span>
                <span class="platform-count" id="flipkartCount">—</span>
            </div>
            <div class="cards-list" id="flipkartList">
            <?php
                $flipkartCount = 0;
                if (!empty($flipkartData)) {
                    foreach ($flipkartData as $item) {
                        $img   = htmlspecialchars($item['image'] ?? '');
                        $title = htmlspecialchars($item['title'] ?? 'No title');
                        $price = htmlspecialchars($item['price'] ?? '');
                        $link  = htmlspecialchars($item['link']  ?? '#');
                        $flipkartCount++;

                        $rawTitle  = htmlspecialchars_decode($title);
                        $wlKey     = 'flipkart::' . $rawTitle;
                        $isWished  = isset($wishlisted_titles[$wlKey]) ? 'wishlisted' : '';
                        $isAlerted = isset($alerted_titles[$wlKey])    ? 'alerted'    : '';

                        $alertUrl = 'price_alert.php?title='  . urlencode($rawTitle)
                                  . '&price='  . urlencode(htmlspecialchars_decode($price))
                                  . '&image='  . urlencode(htmlspecialchars_decode($img))
                                  . '&link='   . urlencode(htmlspecialchars_decode($link))
                                  . '&platform=flipkart';

                        $heartIcon = $isWished ? '♥' : '♡';

                        $brand = htmlspecialchars($item['brand'] ?? 'Unknown');
                        $rating= htmlspecialchars($item['rating']?? '0');
                        $cleanPrice = floatval(preg_replace('/[^\d.]/', '', $price));

                        echo "
                        <div class='product-card filterable-product' data-brand='$brand' data-rating='$rating' data-priceval='$cleanPrice'>
                            <div class='product-img-wrap'>
                                " . ($img ? "<img src='$img' alt='product' loading='lazy'>" : "<span class='img-placeholder'>📦</span>") . "
                            </div>
                            <div class='product-body'>
                                <p class='product-title'>$title</p>
                                <p class='product-price'>$price <span style='font-size: 12px; color: var(--text-3); font-weight: normal; margin-left: 6px;'>★ $rating</span></p>
                                <div class='product-actions'>
                                    <a href='$link' target='_blank' rel='noopener noreferrer' class='btn-view flipkart'>
                                        <svg width='12' height='12' viewBox='0 0 24 24' fill='none' stroke='currentColor' stroke-width='2.5'><path d='M18 13v6a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h6'/><polyline points='15 3 21 3 21 9'/><line x1='10' y1='14' x2='21' y2='3'/></svg>
                                        View on Flipkart
                                    </a>
                                    <a href='$alertUrl' class='btn-bell $isAlerted' title='Set Price Alert'>
                                        <svg width='15' height='15' viewBox='0 0 24 24' fill='none' stroke='currentColor' stroke-width='2'>
                                            <path d='M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9'/>
                                            <path d='M13.73 21a2 2 0 0 1-3.46 0'/>
                                        </svg>
                                    </a>
                                    <button class='btn-wish $isWished'
                                        title='Add to Wishlist'
                                        onclick='toggleWishlist(this)'
                                        data-title='$title'
                                        data-price='$price'
                                        data-image='$img'
                                        data-link='$link'
                                        data-platform='flipkart'>$heartIcon</button>
                                </div>
                            </div>
                        </div>";
                    }
                } else {
                    echo "<div class='no-results'>No Flipkart results found.</div>";
                }
            ?>
            </div>
        </div>

    </div><!-- /results-grid -->

    <script>
        const amazonCount = <?= intval($amazonCount) ?>;
        const flipkartCount = <?= intval($flipkartCount) ?>;
        const total = amazonCount + flipkartCount;
        document.getElementById('amazonCount').textContent  = amazonCount + ' results';
        document.getElementById('flipkartCount').textContent    = flipkartCount + ' results';
        document.getElementById('totalCount').textContent   = total;
        document.getElementById('resultsBadge').textContent = total + ' results found';

        // Filter and Sort Logic
        function submitFilterForm(e) {
            // Price sort is handled purely via JS
            if(e.target.name === 'sortPrice') return;
            
            // For brand and rating we submit back to the server
            const b = document.querySelector('input[name="modalFilterBrand"]:checked');
            const r = document.querySelector('input[name="modalFilterRating"]:checked');
            
            if(b) document.getElementById('hfBrand').value = b.value;
            if(r) document.getElementById('hfRating').value = r.value;
            
            document.getElementById('searchForm').submit();
        }

        function applyFilters() {
            const sortPrice = document.querySelector('input[name="sortPrice"]:checked').value;
            const lists = [document.getElementById('amazonList'), document.getElementById('flipkartList')];

            lists.forEach(list => {
                if (!list) return;
                let cards = Array.from(list.querySelectorAll('.filterable-product'));

                // Apply Sorting for visible cards in DOM
                if (sortPrice !== 'default') {
                    cards.sort((a, b) => {
                        const priceA = parseFloat(a.getAttribute('data-priceval')) || 0;
                        const priceB = parseFloat(b.getAttribute('data-priceval')) || 0;
                        return sortPrice === 'lowHigh' ? priceA - priceB : priceB - priceA;
                    });
                    
                    // Detach and re-append in sorted order
                    cards.forEach(card => list.appendChild(card));
                }
            });
        }
    </script>

    <?php else: ?>

    <div class="empty-state">
        <span class="empty-icon">🔍</span>
        <h3>Start your search</h3>
        <p>Type a product name above to compare prices across eBay and Snapdeal instantly.</p>
    </div>
    <script>document.getElementById('totalCount').textContent = '0';</script>

    <?php endif; ?>

</div><!-- /page -->

<script>
let wishlistCount = <?= intval($wcount) ?>;

function showToast(msg, icon) {
    const toast = document.getElementById('toast');
    document.getElementById('toastMsg').textContent = msg;
    toast.querySelector('.toast-icon').textContent  = icon || '♥';
    toast.classList.add('show');
    clearTimeout(toast._timer);
    toast._timer = setTimeout(() => toast.classList.remove('show'), 2500);
}

function updateWishlistStat(delta) {
    wishlistCount = Math.max(0, wishlistCount + delta);
    const el = document.getElementById('wishlistCount');
    if (el) el.textContent = wishlistCount + ' Items';
}

async function toggleWishlist(btn) {
    if (btn.disabled) return;
    btn.disabled = true;

    const payload = {
        title:    btn.dataset.title,
        price:    btn.dataset.price,
        image:    btn.dataset.image,
        link:     btn.dataset.link,
        platform: btn.dataset.platform
    };

    try {
        const res  = await fetch('wishlist_toggle.php', {
            method:  'POST',
            headers: { 'Content-Type': 'application/json' },
            body:    JSON.stringify(payload)
        });
        const json = await res.json();

        if (json.success) {
            btn.classList.remove('pop');
            void btn.offsetWidth;
            btn.classList.add('pop');

            if (json.wishlisted) {
                btn.classList.add('wishlisted');
                btn.textContent = '♥';
                updateWishlistStat(+1);
                showToast('Added to wishlist', '♥');
            } else {
                btn.classList.remove('wishlisted');
                btn.textContent = '♡';
                updateWishlistStat(-1);
                showToast('Removed from wishlist', '🗑');
            }
        } else {
            showToast(json.message || 'Something went wrong', '⚠️');
        }
    } catch (e) {
        showToast('Network error', '⚠️');
    } finally {
        btn.disabled = false;
    }
}
</script>

</body>
</html>