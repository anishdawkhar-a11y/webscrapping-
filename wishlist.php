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

// ── Fetch ONLY this user's wishlist (prepared statement) ──
$items = [];
$stmt = $conn->prepare("SELECT * FROM wishlist WHERE user_id = ? ORDER BY created_at DESC");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();
while ($row = $result->fetch_assoc()) {
    $items[] = $row;
}
$stmt->close();
$conn->close();

$total = count($items);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Wishlist — PriceCompare</title>
    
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
            --amazon-color: #ff9900;
            --flipkart-color: #2874f0;
            --red:        #ef4444;
            --red-dim:    rgba(239,68,68,0.12);
            --green:      #22c55e;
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
            text-decoration: none;
            transition: background 0.15s, color 0.15s;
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
            max-width: 1100px; margin: 0 auto; padding: 44px 28px 80px;
        }

        /* ─── PAGE HEADER ─── */
        .page-header {
            display: flex; align-items: flex-end; justify-content: space-between;
            margin-bottom: 32px; gap: 16px; flex-wrap: wrap;
        }
        .page-eyebrow {
            font-size: 11.5px; font-weight: 500; letter-spacing: 0.1em;
            text-transform: uppercase; color: var(--red); margin-bottom: 6px;
            display: flex; align-items: center; gap: 6px;
        }
        .page-eyebrow svg { flex-shrink: 0; }
        .page-title {
            font-family: 'Syne', sans-serif; font-size: clamp(24px, 3vw, 34px);
            font-weight: 700; letter-spacing: -0.025em; color: var(--text-1);
        }
        .page-title span { color: #c4b5fd; }
        .page-sub { font-size: 14px; color: var(--text-3); margin-top: 4px; }

        .header-actions { display: flex; gap: 10px; align-items: center; }

        .btn-clear-all {
            display: flex; align-items: center; gap: 7px;
            padding: 9px 18px; border-radius: var(--radius-md);
            background: var(--red-dim); color: var(--red);
            border: 1px solid rgba(239,68,68,0.25);
            font-family: 'DM Sans', sans-serif; font-size: 13.5px; font-weight: 500;
            cursor: pointer; text-decoration: none;
            transition: background 0.18s, border-color 0.18s;
        }
        .btn-clear-all:hover { background: rgba(239,68,68,0.22); border-color: rgba(239,68,68,0.4); }

        .btn-search-more {
            display: flex; align-items: center; gap: 7px;
            padding: 9px 18px; border-radius: var(--radius-md);
            background: var(--purple); color: #fff;
            border: 1px solid transparent;
            font-family: 'DM Sans', sans-serif; font-size: 13.5px; font-weight: 500;
            cursor: pointer; text-decoration: none;
            transition: background 0.18s;
        }
        .btn-search-more:hover { background: #6d28d9; }

        /* ─── FILTER TABS ─── */
        .filter-bar {
            display: flex; align-items: center; gap: 8px;
            margin-bottom: 28px; flex-wrap: wrap;
        }
        .filter-tab {
            padding: 6px 16px; border-radius: 99px;
            font-size: 13px; font-weight: 500; cursor: pointer;
            border: 1px solid var(--border-md);
            background: transparent; color: var(--text-2);
            transition: all 0.15s; font-family: 'DM Sans', sans-serif;
        }
        .filter-tab:hover { background: rgba(255,255,255,0.05); color: var(--text-1); }
        .filter-tab.active { background: var(--purple-dim); color: var(--purple-lt); border-color: rgba(124,58,237,0.3); }
        .filter-tab.ebay.active { background: rgba(59,126,255,0.1); color: var(--ebay-blue); border-color: rgba(59,126,255,0.3); }
        .filter-tab.snap.active { background: rgba(249,115,22,0.1); color: var(--snap-orng); border-color: rgba(249,115,22,0.3); }

        /* ─── WISHLIST GRID ─── */
        .wishlist-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(280px, 1fr));
            gap: 18px;
        }

        /* ─── WISHLIST CARD ─── */
        .wish-card {
            background: var(--bg-card); border: 1px solid var(--border);
            border-radius: var(--radius-lg); overflow: hidden;
            display: flex; flex-direction: column;
            transition: border-color 0.2s, transform 0.18s, box-shadow 0.2s;
            position: relative;
        }
        .wish-card:hover {
            border-color: var(--border-md);
            transform: translateY(-3px);
            box-shadow: 0 12px 40px rgba(0,0,0,0.3);
        }
        .wish-card::before {
            content: attr(data-platform);
            position: absolute; top: 12px; left: 12px;
            font-size: 10px; font-weight: 600; letter-spacing: 0.06em;
            text-transform: uppercase; padding: 3px 9px; border-radius: 99px;
            z-index: 2;
        }
        .wish-card[data-platform="amazon"]::before {
            background: rgba(255,153,0,0.15); color: var(--amazon-color);
            border: 1px solid rgba(255,153,0,0.25);
        }
        .wish-card[data-platform="flipkart"]::before {
            background: rgba(40,116,240,0.12); color: var(--flipkart-color);
            border: 1px solid rgba(40,116,240,0.22);
        }

        .wish-img-wrap {
            width: 100%; height: 180px;
            background: rgba(255,255,255,0.03);
            border-bottom: 1px solid var(--border);
            display: flex; align-items: center; justify-content: center;
            overflow: hidden; position: relative;
        }
        .wish-img-wrap img { width: 100%; height: 100%; object-fit: contain; mix-blend-mode: lighten; padding: 12px; }
        .wish-img-wrap .no-img { font-size: 48px; opacity: 0.2; }

        .wish-body { padding: 16px; flex: 1; display: flex; flex-direction: column; gap: 10px; }
        .wish-title {
            font-size: 13.5px; color: var(--text-1); line-height: 1.5;
            display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical; overflow: hidden;
        }
        .wish-price { font-family: 'Syne', sans-serif; font-size: 20px; font-weight: 700; color: var(--text-1); letter-spacing: -0.02em; }
        .wish-meta { font-size: 11.5px; color: var(--text-3); display: flex; align-items: center; gap: 6px; }
        .wish-meta svg { flex-shrink: 0; }

        .wish-footer { padding: 12px 16px; border-top: 1px solid var(--border); display: flex; gap: 8px; align-items: center; }

        .btn-card-view {
            flex: 1; padding: 9px 12px; border-radius: var(--radius-sm);
            font-family: 'DM Sans', sans-serif; font-size: 13px; font-weight: 500;
            cursor: pointer; text-decoration: none; border: none;
            display: flex; align-items: center; justify-content: center; gap: 6px;
            transition: background 0.15s, transform 0.1s;
        }
        .btn-card-view:active { transform: scale(0.97); }
        .btn-card-view.amazon { background: rgba(255,153,0,0.12); color: var(--amazon-color); border: 1px solid rgba(255,153,0,0.2); }
        .btn-card-view.amazon:hover { background: rgba(255,153,0,0.22); }
        .btn-card-view.flipkart { background: rgba(40,116,240,0.1); color: var(--flipkart-color); border: 1px solid rgba(40,116,240,0.2); }
        .btn-card-view.flipkart:hover { background: rgba(40,116,240,0.2); }

        .btn-remove {
            width: 38px; height: 38px; border-radius: var(--radius-sm);
            border: 1px solid rgba(239,68,68,0.2);
            background: var(--red-dim); color: var(--red);
            cursor: pointer; display: flex; align-items: center; justify-content: center;
            flex-shrink: 0; font-size: 14px;
            transition: background 0.15s, transform 0.1s; font-family: inherit;
        }
        .btn-remove:hover { background: rgba(239,68,68,0.25); transform: scale(1.08); }

        @keyframes cardRemove {
            0%   { opacity: 1; transform: scale(1) translateY(0); }
            100% { opacity: 0; transform: scale(0.85) translateY(10px); }
        }
        .wish-card.removing { animation: cardRemove 0.28s ease forwards; pointer-events: none; }

        /* ─── SUMMARY STRIP ─── */
        .summary-strip {
            display: flex; gap: 20px; align-items: center; flex-wrap: wrap;
            padding: 14px 20px;
            background: var(--bg-card); border: 1px solid var(--border);
            border-radius: var(--radius-md); margin-bottom: 24px;
            font-size: 13.5px; color: var(--text-2);
        }
        .summary-strip strong { color: var(--text-1); font-weight: 600; }
        .summary-dot { width: 4px; height: 4px; border-radius: 50%; background: var(--border-md); flex-shrink: 0; }

        /* ─── EMPTY STATE ─── */
        .empty-wishlist {
            text-align: center; padding: 80px 24px;
            border: 1px dashed var(--border-md);
            border-radius: 20px; margin-top: 8px;
        }
        .empty-heart { font-size: 52px; margin-bottom: 20px; display: block; opacity: 0.35; }
        .empty-wishlist h3 { font-family: 'Syne', sans-serif; font-size: 20px; font-weight: 700; color: var(--text-1); margin-bottom: 8px; }
        .empty-wishlist p { font-size: 14px; color: var(--text-3); margin-bottom: 24px; }
        .btn-go-search {
            display: inline-flex; align-items: center; gap: 8px;
            padding: 11px 22px; border-radius: var(--radius-md);
            background: var(--purple); color: #fff;
            font-family: 'DM Sans', sans-serif; font-size: 14px; font-weight: 500;
            text-decoration: none; transition: background 0.18s;
        }
        .btn-go-search:hover { background: #6d28d9; }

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

        /* ─── CONFIRM MODAL ─── */
        .modal-backdrop {
            position: fixed; inset: 0; background: rgba(0,0,0,0.6);
            backdrop-filter: blur(6px); z-index: 500;
            display: flex; align-items: center; justify-content: center;
            opacity: 0; pointer-events: none; transition: opacity 0.2s;
        }
        .modal-backdrop.open { opacity: 1; pointer-events: all; }
        .modal {
            background: var(--bg-panel); border: 1px solid var(--border-md);
            border-radius: 18px; padding: 32px 28px;
            max-width: 360px; width: 90%; text-align: center;
            transform: scale(0.92) translateY(16px);
            transition: transform 0.25s cubic-bezier(0.34,1.56,0.64,1);
        }
        .modal-backdrop.open .modal { transform: scale(1) translateY(0); }
        .modal-icon { font-size: 38px; margin-bottom: 14px; }
        .modal h3 { font-family: 'Syne', sans-serif; font-size: 18px; font-weight: 700; margin-bottom: 8px; }
        .modal p { font-size: 14px; color: var(--text-2); margin-bottom: 24px; }
        .modal-btns { display: flex; gap: 10px; }
        .modal-btn {
            flex: 1; padding: 10px; border-radius: var(--radius-md);
            font-family: 'DM Sans', sans-serif; font-size: 14px; font-weight: 500;
            cursor: pointer; border: none; transition: background 0.15s;
        }
        .modal-btn.cancel { background: rgba(255,255,255,0.07); color: var(--text-1); }
        .modal-btn.cancel:hover { background: rgba(255,255,255,0.12); }
        .modal-btn.confirm { background: var(--red); color: #fff; }
        .modal-btn.confirm:hover { background: #dc2626; }

        /* ─── RESPONSIVE ─── */
        @media (max-width: 700px) {
            .page { padding: 24px 16px 60px; }
            .navbar { padding: 0 16px; }
            .nav-link span { display: none; }
            .page-header { align-items: flex-start; }
            .wishlist-grid { grid-template-columns: 1fr; }
        }

        @keyframes fadeUp { from { opacity: 0; transform: translateY(14px); } to { opacity: 1; transform: translateY(0); } }
        .page-header   { animation: fadeUp 0.4s ease both; }
        .summary-strip { animation: fadeUp 0.4s 0.08s ease both; }
        .filter-bar    { animation: fadeUp 0.4s 0.12s ease both; }
        .wishlist-grid { animation: fadeUp 0.4s 0.18s ease both; }
        .empty-wishlist { animation: fadeUp 0.4s 0.1s ease both; }
        .wish-card { animation: fadeUp 0.35s ease both; }
        <?php for ($i = 0; $i < min($total, 20); $i++): ?>
        .wish-card:nth-child(<?= $i+1 ?>) { animation-delay: <?= 0.05 + $i * 0.04 ?>s; }
        <?php endfor; ?>

        .btn-share-all {
    display: flex; align-items: center; gap: 7px;
    padding: 9px 18px; border-radius: var(--radius-md);
    background: rgba(34,197,94,0.1); color: var(--green);
    border: 1px solid rgba(34,197,94,0.25);
    font-family: 'DM Sans', sans-serif; font-size: 13.5px; font-weight: 500;
    cursor: pointer;
    transition: background 0.18s, border-color 0.18s;
}
.btn-share-all:hover { background: rgba(34,197,94,0.2); border-color: rgba(34,197,94,0.4); }

.btn-share {
    width: 38px; height: 38px; border-radius: var(--radius-sm);
    border: 1px solid rgba(34,197,94,0.2);
    background: rgba(34,197,94,0.08); color: var(--green);
    cursor: pointer; display: flex; align-items: center; justify-content: center;
    flex-shrink: 0;
    transition: background 0.15s, transform 0.1s; font-family: inherit;
}
.btn-share:hover { background: rgba(34,197,94,0.2); transform: scale(1.08); }

/* Share Modal */
.share-modal-backdrop {
    position: fixed; inset: 0; background: rgba(0,0,0,0.6);
    backdrop-filter: blur(6px); z-index: 500;
    display: flex; align-items: center; justify-content: center;
    opacity: 0; pointer-events: none; transition: opacity 0.2s;
}
.share-modal-backdrop.open { opacity: 1; pointer-events: all; }
.share-modal {
    background: var(--bg-panel); border: 1px solid var(--border-md);
    border-radius: 18px; padding: 28px 24px;
    max-width: 380px; width: 90%;
    transform: scale(0.92) translateY(16px);
    transition: transform 0.25s cubic-bezier(0.34,1.56,0.64,1);
}
.share-modal-backdrop.open .share-modal { transform: scale(1) translateY(0); }
.share-modal h3 { font-family: 'Syne', sans-serif; font-size: 17px; font-weight: 700; margin-bottom: 16px; }

.share-options { display: flex; flex-direction: column; gap: 10px; }
.share-option {
    display: flex; align-items: center; gap: 12px;
    padding: 13px 16px; border-radius: var(--radius-md);
    border: 1px solid var(--border); background: var(--bg-card2);
    cursor: pointer; font-family: 'DM Sans', sans-serif; font-size: 14px; font-weight: 500;
    color: var(--text-1); transition: background 0.15s, border-color 0.15s;
    text-decoration: none;
}
.share-option:hover { background: rgba(255,255,255,0.06); border-color: var(--border-md); }
.share-option-icon { width: 36px; height: 36px; border-radius: 10px; display: flex; align-items: center; justify-content: center; font-size: 18px; flex-shrink: 0; }
.share-option-icon.wa  { background: rgba(37,211,102,0.12); }
.share-option-icon.cp  { background: rgba(167,139,250,0.12); }
.share-option-icon.nat { background: rgba(59,126,255,0.12); }
.share-option-text { display: flex; flex-direction: column; gap: 2px; }
.share-option-sub { font-size: 12px; color: var(--text-3); font-weight: 400; }
.share-modal-cancel {
    margin-top: 12px; width: 100%; padding: 10px; border-radius: var(--radius-md);
    background: rgba(255,255,255,0.06); border: 1px solid var(--border);
    color: var(--text-2); cursor: pointer; font-family: 'DM Sans', sans-serif;
    font-size: 14px; transition: background 0.15s;
}
.share-modal-cancel:hover { background: rgba(255,255,255,0.1); }
    </style>
</head>
<body>

<!-- TOAST -->
<div id="toast"><span id="toastIcon">🗑</span><span id="toastMsg">Removed from wishlist</span></div>

<!-- CONFIRM MODAL -->
<div class="modal-backdrop" id="modalBackdrop">
    <div class="modal">
        <div class="modal-icon">🗑️</div>
        <h3>Clear Wishlist?</h3>
        <p>This will permanently remove all <?= $total ?> saved items. This cannot be undone.</p>
        <div class="modal-btns">
            <button class="modal-btn cancel" onclick="closeModal()">Cancel</button>
            <button class="modal-btn confirm" onclick="confirmClearAll()">Yes, Clear All</button>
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
        <a href="wishlist.php" class="nav-link active">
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
        <div class="nav-avatar" title="<?= htmlspecialchars($user_name) ?>"><?= $user_initial ?></div>
    </div>
</nav>

<!-- PAGE -->
<div class="page">

    <div class="page-header">
        <div class="page-header-left">
            <p class="page-eyebrow">
                <svg width="12" height="12" viewBox="0 0 24 24" fill="currentColor"><path d="M20.84 4.61a5.5 5.5 0 0 0-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 0 0-7.78 7.78l1.06 1.06L12 21.23l7.78-7.78 1.06-1.06a5.5 5.5 0 0 0 0-7.78z"/></svg>
                Your Wishlist
            </p>
            <h1 class="page-title">Saved <span>Items</span></h1>
            <p class="page-sub"><?= $total ?> product<?= $total !== 1 ? 's' : '' ?> saved across your wishlist</p>
        </div>
        <?php if ($total > 0): ?>
        <div class="header-actions">
            <button class="btn-clear-all" onclick="openModal()">
                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="3 6 5 6 21 6"/><path d="M19 6l-1 14H6L5 6"/><path d="M10 11v6M14 11v6"/><path d="M9 6V4h6v2"/></svg>
                Clear All
            </button>
            <button class="btn-share-all" onclick="shareAll()">
                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><circle cx="18" cy="5" r="3"/><circle cx="6" cy="12" r="3"/><circle cx="18" cy="19" r="3"/><line x1="8.59" y1="13.51" x2="15.42" y2="17.49"/><line x1="15.41" y1="6.51" x2="8.59" y2="10.49"/></svg>
                Share All
            </button>
            
            <a href="dashboard.php" class="btn-search-more">
                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
                Search More
            </a>
        </div>
        <?php endif; ?>
    </div>

    <?php if ($total > 0): ?>

    <?php
        $amazonCount = count(array_filter($items, fn($i) => $i['platform'] === 'amazon'));
        $flipkartCount = count(array_filter($items, fn($i) => $i['platform'] === 'flipkart'));
    ?>
    <div class="summary-strip" id="summaryStrip">
        <span><strong id="totalCount"><?= $total ?></strong> total items</span>
        <span class="summary-dot"></span>
        <span style="color:var(--amazon-color)"><strong><?= $amazonCount ?></strong> Amazon</span>
        <span class="summary-dot"></span>
        <span style="color:var(--flipkart-color)"><strong><?= $flipkartCount ?></strong> Flipkart</span>
    </div>

    <div class="filter-bar" id="filterBar">
        <button class="filter-tab active" onclick="filterCards('all', this)">All</button>
        <button class="filter-tab amazon"   onclick="filterCards('amazon', this)">Amazon</button>
        <button class="filter-tab flipkart"   onclick="filterCards('flipkart', this)">Flipkart</button>
    </div>

    <div class="wishlist-grid" id="wishlistGrid">
        <?php foreach ($items as $item): ?>
        <?php
            $id       = intval($item['id']);
            $platform = htmlspecialchars($item['platform'] ?? 'amazon');
            $img      = htmlspecialchars($item['product_image'] ?? '');
            $title    = htmlspecialchars($item['product_title'] ?? 'Unknown Product');
            $price    = htmlspecialchars($item['product_price'] ?? '');
            $link     = htmlspecialchars($item['product_link'] ?? '#');
            $date     = date('d M Y', strtotime($item['created_at']));
            $btnClass = $platform === 'amazon' ? 'amazon' : 'flipkart';
            $btnLabel = $platform === 'amazon' ? 'View on Amazon' : 'View on Flipkart';
        ?>
        <div class="wish-card" data-platform="<?= $platform ?>" data-id="<?= $id ?>" id="card-<?= $id ?>">
            <div class="wish-img-wrap">
                <?php if ($img): ?>
                    <img src="<?= $img ?>" alt="product" loading="lazy">
                <?php else: ?>
                    <span class="no-img">📦</span>
                <?php endif; ?>
            </div>
            <div class="wish-body">
                <p class="wish-title"><?= $title ?></p>
                <p class="wish-price"><?= $price ?></p>
                <p class="wish-meta">
                    <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="4" width="18" height="18" rx="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/></svg>
                    Saved on <?= $date ?>
                </p>
            </div>
            <div class="wish-footer">
                <a href="<?= $link ?>" target="_blank" rel="noopener noreferrer" class="btn-card-view <?= $btnClass ?>">
                    <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M18 13v6a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h6"/><polyline points="15 3 21 3 21 9"/><line x1="10" y1="14" x2="21" y2="3"/></svg>
                    <?= $btnLabel ?>
                </a>
                <button class="btn-share" onclick="shareItem(<?= $id ?>, this)" title="Share this item">
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="18" cy="5" r="3"/><circle cx="6" cy="12" r="3"/><circle cx="18" cy="19" r="3"/><line x1="8.59" y1="13.51" x2="15.42" y2="17.49"/><line x1="15.41" y1="6.51" x2="8.59" y2="10.49"/></svg>
                </button>
                <button class="btn-remove" onclick="removeItem(<?= $id ?>, this)" title="Remove from wishlist">
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="3 6 5 6 21 6"/><path d="M19 6l-1 14H6L5 6"/><path d="M10 11v6M14 11v6"/><path d="M9 6V4h6v2"/></svg>
                </button>
                
            </div>
        </div>
        <?php endforeach; ?>
    </div>

    <?php else: ?>

    <div class="empty-wishlist">
        <span class="empty-heart">♡</span>
        <h3>Your wishlist is empty</h3>
        <p>Save products while searching to find them here later.</p>
        <a href="dashboard.php" class="btn-go-search">
            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
            Browse Products
        </a>
    </div>

    <?php endif; ?>

</div>

<script>
function showToast(msg, icon = '🗑') {
    const toast = document.getElementById('toast');
    document.getElementById('toastMsg').textContent = msg;
    document.getElementById('toastIcon').textContent = icon;
    toast.classList.add('show');
    clearTimeout(toast._t);
    toast._t = setTimeout(() => toast.classList.remove('show'), 2500);
}

async function removeItem(id, btn) {
    btn.disabled = true;
    const card = document.getElementById('card-' + id);
    try {
        const res  = await fetch('wishlist_remove.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ id })
        });
        const json = await res.json();
        if (json.success) {
            card.classList.add('removing');
            setTimeout(() => { card.remove(); updateSummary(); checkEmpty(); }, 300);
            showToast('Removed from wishlist', '🗑');
        } else {
            showToast('Failed to remove', '⚠️');
            btn.disabled = false;
        }
    } catch(e) {
        showToast('Network error', '⚠️');
        btn.disabled = false;
    }
}

function openModal()  { document.getElementById('modalBackdrop').classList.add('open'); }
function closeModal() { document.getElementById('modalBackdrop').classList.remove('open'); }

async function confirmClearAll() {
    closeModal();
    try {
        const res  = await fetch('wishlist_clear.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' }
        });
        const json = await res.json();
        if (json.success) {
            const cards = document.querySelectorAll('.wish-card');
            cards.forEach((c, i) => {
                setTimeout(() => { c.classList.add('removing'); setTimeout(() => c.remove(), 300); }, i * 50);
            });
            setTimeout(() => checkEmpty(), cards.length * 50 + 350);
            showToast('Wishlist cleared', '🗑');
        }
    } catch(e) { showToast('Network error', '⚠️'); }
}

function filterCards(platform, btn) {
    document.querySelectorAll('.filter-tab').forEach(t => t.classList.remove('active'));
    btn.classList.add('active');
    document.querySelectorAll('.wish-card').forEach(card => {
        card.style.display = (platform === 'all' || card.dataset.platform === platform) ? '' : 'none';
    });
}

function updateSummary() {
    const all  = document.querySelectorAll('.wish-card');
    const tc = document.getElementById('totalCount');
    if (tc) tc.textContent = all.length;
}

function checkEmpty() {
    const grid = document.getElementById('wishlistGrid');
    if (!grid) return;
    if (grid.querySelectorAll('.wish-card').length === 0) location.reload();
}
let _shareText = '';
let _shareLink = '';

function closeShareModal() {
    document.getElementById('shareModalBackdrop').classList.remove('open');
}

function openShareModal(text, link) {
    _shareText = text;
    _shareLink = link;

    const waUrl = 'https://wa.me/?text=' + encodeURIComponent(text);
    const hasNative = !!navigator.share;

    document.getElementById('shareOptions').innerHTML = `
        <a class="share-option" href="${waUrl}" target="_blank" rel="noopener" onclick="closeShareModal()">
            <span class="share-option-icon wa">📱</span>
            <span class="share-option-text">
                <span>WhatsApp</span>
                <span class="share-option-sub">Send via WhatsApp</span>
            </span>
        </a>
        ${hasNative ? `
        <button class="share-option" onclick="nativeShare()">
            <span class="share-option-icon nat">🔗</span>
            <span class="share-option-text">
                <span>Share via…</span>
                <span class="share-option-sub">Use your device's share sheet</span>
            </span>
        </button>` : ''}
        <button class="share-option" onclick="copyShareText()">
            <span class="share-option-icon cp">📋</span>
            <span class="share-option-text">
                <span>Copy to clipboard</span>
                <span class="share-option-sub">Paste anywhere</span>
            </span>
        </button>
    `;

    document.getElementById('shareModalBackdrop').classList.add('open');
}

async function nativeShare() {
    closeShareModal();
    try {
        await navigator.share({ text: _shareText, url: _shareLink || undefined });
    } catch(e) { /* user cancelled */ }
}

async function copyShareText() {
    closeShareModal();
    try {
        await navigator.clipboard.writeText(_shareText);
        showToast('Copied to clipboard!', '📋');
    } catch(e) {
        showToast('Could not copy', '⚠️');
    }
}

async function shareItem(id, btn) {
    btn.disabled = true;
    try {
        const res  = await fetch('wishlist_share.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ mode: 'single', id })
        });
        const json = await res.json();
        if (json.success) openShareModal(json.text, json.link);
        else showToast('Could not share', '⚠️');
    } catch(e) {
        showToast('Network error', '⚠️');
    }
    btn.disabled = false;
}

async function shareAll() {
    try {
        const res  = await fetch('wishlist_share.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ mode: 'all' })
        });
        const json = await res.json();
        if (json.success) openShareModal(json.text, '');
        else showToast('Could not share', '⚠️');
    } catch(e) {
        showToast('Network error', '⚠️');
    }
}

// Close share modal on backdrop click
document.getElementById('shareModalBackdrop').addEventListener('click', function(e) {
    if (e.target === this) closeShareModal();
});
</script>
<!-- SHARE MODAL -->
<div class="share-modal-backdrop" id="shareModalBackdrop">
    <div class="share-modal">
        <h3>📤 Share Item</h3>
        <div class="share-options" id="shareOptions">
            <!-- filled dynamically -->
        </div>
        <button class="share-modal-cancel" onclick="closeShareModal()">Cancel</button>
    </div>
</div>

</body>
</html>