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

$success = '';
$error   = '';

// ── Handle form submission ────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $message = trim($_POST['message'] ?? '');
    $rating  = intval($_POST['rating'] ?? 0);

    if (empty($message)) {
        $error = "Please enter your feedback message.";
    } elseif ($rating < 1 || $rating > 5) {
        $error = "Please select a rating between 1 and 5.";
    } elseif (strlen($message) > 2000) {
        $error = "Message too long (max 2000 characters).";
    } else {
        $stmt = $conn->prepare("INSERT INTO feedback (user_id, message, rating) VALUES (?, ?, ?)");
        $stmt->bind_param("isi", $user_id, $message, $rating);
        if ($stmt->execute()) {
            $success = "Thank you for your feedback! We really appreciate it. 🎉";
        } else {
            $error = "Something went wrong. Please try again.";
        }
        $stmt->close();
    }
}

// ── Fetch this user's past feedback ──────────────────────────
$past = [];
$stmt = $conn->prepare("SELECT message, rating, created_at FROM feedback WHERE user_id = ? ORDER BY created_at DESC LIMIT 5");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$res = $stmt->get_result();
while ($row = $res->fetch_assoc()) {
    $past[] = $row;
}
$stmt->close();
$conn->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Feedback — PriceCompare</title>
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
            --snap-orng:  #f97316;
            --ebay-blue:  #3b7eff;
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
            max-width: 860px; margin: 0 auto; padding: 44px 28px 80px;
        }

        /* ─── PAGE HEADER ─── */
        .page-header { margin-bottom: 36px; }
        .page-eyebrow {
            font-size: 11.5px; font-weight: 500; letter-spacing: 0.1em;
            text-transform: uppercase; color: var(--purple-lt); margin-bottom: 8px;
            display: flex; align-items: center; gap: 6px;
        }
        .page-title {
            font-family: 'Syne', sans-serif; font-size: clamp(24px, 3vw, 34px);
            font-weight: 700; letter-spacing: -0.025em; color: var(--text-1); margin-bottom: 6px;
        }
        .page-title span { color: #c4b5fd; }
        .page-sub { font-size: 14px; color: var(--text-3); }

        /* ─── LAYOUT ─── */
        .feedback-layout { display: grid; grid-template-columns: 1fr 340px; gap: 24px; align-items: start; }

        /* ─── FORM CARD ─── */
        .form-card {
            background: var(--bg-card); border: 1px solid var(--border);
            border-radius: var(--radius-lg); padding: 32px;
        }
        .form-card-title {
            font-family: 'Syne', sans-serif; font-size: 17px; font-weight: 700;
            color: var(--text-1); margin-bottom: 24px;
            display: flex; align-items: center; gap: 10px;
        }
        .form-card-title svg { color: var(--purple-lt); }

        /* Alert banners */
        .alert-banner {
            display: flex; align-items: flex-start; gap: 10px;
            padding: 12px 16px; border-radius: var(--radius-md);
            font-size: 13.5px; margin-bottom: 22px; line-height: 1.5;
        }
        .alert-banner.success { background: var(--green-dim); border: 1px solid rgba(34,197,94,0.25); color: var(--green); }
        .alert-banner.error   { background: var(--red-dim);   border: 1px solid rgba(239,68,68,0.25);  color: var(--red); }
        .alert-banner svg { flex-shrink: 0; margin-top: 1px; }

        /* Form elements */
        .form-group { margin-bottom: 22px; }
        .form-label {
            display: block; font-size: 13px; font-weight: 500;
            color: var(--text-2); margin-bottom: 8px; letter-spacing: 0.01em;
        }
        .form-label span { color: var(--red); margin-left: 3px; }

        /* Star Rating */
        .star-rating { display: flex; gap: 6px; flex-direction: row-reverse; justify-content: flex-end; }
        .star-rating input { display: none; }
        .star-rating label {
            font-size: 28px; cursor: pointer; color: var(--border-md);
            transition: color 0.15s, transform 0.12s;
            line-height: 1;
        }
        .star-rating label:hover,
        .star-rating label:hover ~ label,
        .star-rating input:checked ~ label {
            color: var(--yellow);
        }
        .star-rating label:hover { transform: scale(1.2); }
        .rating-hint { font-size: 12px; color: var(--text-3); margin-top: 8px; }

        /* Textarea */
        .form-textarea {
            width: 100%; padding: 13px 16px;
            background: rgba(255,255,255,0.04);
            border: 1px solid var(--border-md);
            border-radius: var(--radius-md);
            font-family: 'DM Sans', sans-serif; font-size: 14px;
            color: var(--text-1); outline: none; resize: vertical;
            min-height: 140px;
            transition: border-color 0.18s, box-shadow 0.18s, background 0.18s;
            line-height: 1.6;
        }
        .form-textarea::placeholder { color: var(--text-3); }
        .form-textarea:focus {
            border-color: var(--purple-lt);
            background: rgba(255,255,255,0.06);
            box-shadow: 0 0 0 3px rgba(124,58,237,0.12);
        }
        .char-count { font-size: 12px; color: var(--text-3); text-align: right; margin-top: 6px; }
        .char-count.warn { color: var(--yellow); }
        .char-count.over { color: var(--red); }

        /* Submit */
        .btn-submit {
            width: 100%; padding: 13px 20px;
            background: var(--purple); color: #fff;
            border: none; border-radius: var(--radius-md);
            font-family: 'DM Sans', sans-serif; font-size: 15px; font-weight: 500;
            cursor: pointer; display: flex; align-items: center; justify-content: center; gap: 8px;
            transition: background 0.18s, transform 0.1s;
        }
        .btn-submit:hover  { background: #6d28d9; }
        .btn-submit:active { transform: scale(0.98); }
        .btn-submit:disabled { opacity: 0.5; cursor: not-allowed; }

        /* ─── SIDEBAR ─── */
        .sidebar { display: flex; flex-direction: column; gap: 18px; }

        /* Info card */
        .info-card {
            background: var(--bg-card); border: 1px solid var(--border);
            border-radius: var(--radius-lg); padding: 24px;
        }
        .info-card-title {
            font-family: 'Syne', sans-serif; font-size: 14px; font-weight: 700;
            color: var(--text-1); margin-bottom: 16px;
            display: flex; align-items: center; gap: 8px;
        }
        .info-item {
            display: flex; align-items: flex-start; gap: 12px;
            padding: 10px 0; border-bottom: 1px solid var(--border);
        }
        .info-item:last-child { border-bottom: none; padding-bottom: 0; }
        .info-dot {
            width: 28px; height: 28px; border-radius: 8px; flex-shrink: 0;
            display: flex; align-items: center; justify-content: center;
            background: var(--purple-dim); color: var(--purple-lt);
            margin-top: 1px;
        }
        .info-text { font-size: 13px; color: var(--text-2); line-height: 1.55; }
        .info-text strong { color: var(--text-1); display: block; margin-bottom: 2px; }

        /* Rating scale card */
        .scale-card {
            background: var(--bg-card); border: 1px solid var(--border);
            border-radius: var(--radius-lg); padding: 24px;
        }
        .scale-card-title {
            font-family: 'Syne', sans-serif; font-size: 14px; font-weight: 700;
            color: var(--text-1); margin-bottom: 14px;
        }
        .scale-row {
            display: flex; align-items: center; gap: 10px;
            padding: 7px 0; border-bottom: 1px solid var(--border);
            font-size: 13px;
        }
        .scale-row:last-child { border-bottom: none; }
        .scale-stars { color: var(--yellow); letter-spacing: 1px; font-size: 14px; min-width: 76px; }
        .scale-desc { color: var(--text-2); }

        /* ─── PAST FEEDBACK ─── */
        .past-section { margin-top: 32px; }
        .past-title {
            font-family: 'Syne', sans-serif; font-size: 16px; font-weight: 700;
            color: var(--text-1); margin-bottom: 16px;
            display: flex; align-items: center; gap: 8px;
        }
        .past-card {
            background: var(--bg-card); border: 1px solid var(--border);
            border-radius: var(--radius-md); padding: 18px 20px;
            margin-bottom: 12px;
            transition: border-color 0.18s;
        }
        .past-card:hover { border-color: var(--border-md); }
        .past-card-top { display: flex; align-items: center; justify-content: space-between; margin-bottom: 10px; }
        .past-stars { color: var(--yellow); font-size: 15px; letter-spacing: 1px; }
        .past-date { font-size: 12px; color: var(--text-3); }
        .past-msg { font-size: 13.5px; color: var(--text-2); line-height: 1.6; }

        /* ─── RESPONSIVE ─── */
        @media (max-width: 820px) {
            .feedback-layout { grid-template-columns: 1fr; }
            .sidebar { order: -1; }
        }
        @media (max-width: 600px) {
            .page { padding: 24px 16px 60px; }
            .navbar { padding: 0 16px; }
            .nav-link span { display: none; }
            .form-card { padding: 22px 18px; }
        }

        @keyframes fadeUp { from { opacity: 0; transform: translateY(14px); } to { opacity: 1; transform: translateY(0); } }
        .page-header      { animation: fadeUp 0.4s ease both; }
        .feedback-layout  { animation: fadeUp 0.4s 0.1s ease both; }
        .past-section     { animation: fadeUp 0.4s 0.18s ease both; }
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
        <a href="price_alert.php" class="nav-link alert-link">
            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9"/>
                <path d="M13.73 21a2 2 0 0 1-3.46 0"/>
            </svg>
            <span>Price Alert</span>
        </a>
        <a href="wishlist.php" class="nav-link">
            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M20.84 4.61a5.5 5.5 0 0 0-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 0 0-7.78 7.78l1.06 1.06L12 21.23l7.78-7.78 1.06-1.06a5.5 5.5 0 0 0 0-7.78z"/></svg>
            <span>Wishlist</span>
        </a>
        <a href="feedback.php" class="nav-link active">
            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/></svg>
            <span>Feedback</span>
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

    <!-- HEADER -->
    <div class="page-header">
        <p class="page-eyebrow">
            <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/></svg>
            Share Your Thoughts
        </p>
        <h1 class="page-title">Send Us <span>Feedback</span></h1>
        <p class="page-sub">Your opinion helps us improve PriceCompare for everyone.</p>
    </div>

    <!-- MAIN LAYOUT -->
    <div class="feedback-layout">

        <!-- FORM CARD -->
        <div class="form-card">
            <h2 class="form-card-title">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/></svg>
                Leave Your Feedback
            </h2>

            <?php if ($success): ?>
            <div class="alert-banner success">
                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="20 6 9 17 4 12"/></svg>
                <?= htmlspecialchars($success) ?>
            </div>
            <?php endif; ?>

            <?php if ($error): ?>
            <div class="alert-banner error">
                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>
                <?= htmlspecialchars($error) ?>
            </div>
            <?php endif; ?>

            <form method="POST" action="feedback.php" id="feedbackForm">

                <!-- Star Rating -->
                <div class="form-group">
                    <label class="form-label">Your Rating <span>*</span></label>
                    <div class="star-rating" id="starRating">
                        <input type="radio" name="rating" id="star5" value="5" <?= (($_POST['rating'] ?? 0) == 5) ? 'checked' : '' ?>>
                        <label for="star5" title="Excellent">★</label>
                        <input type="radio" name="rating" id="star4" value="4" <?= (($_POST['rating'] ?? 0) == 4) ? 'checked' : '' ?>>
                        <label for="star4" title="Good">★</label>
                        <input type="radio" name="rating" id="star3" value="3" <?= (($_POST['rating'] ?? 0) == 3) ? 'checked' : '' ?>>
                        <label for="star3" title="Average">★</label>
                        <input type="radio" name="rating" id="star2" value="2" <?= (($_POST['rating'] ?? 0) == 2) ? 'checked' : '' ?>>
                        <label for="star2" title="Poor">★</label>
                        <input type="radio" name="rating" id="star1" value="1" <?= (($_POST['rating'] ?? 0) == 1) ? 'checked' : '' ?>>
                        <label for="star1" title="Terrible">★</label>
                    </div>
                    <p class="rating-hint" id="ratingHint">Click a star to rate your experience</p>
                </div>

                <!-- Message -->
                <div class="form-group">
                    <label class="form-label" for="message">Your Message <span>*</span></label>
                    <textarea
                        class="form-textarea"
                        id="message"
                        name="message"
                        placeholder="Tell us what you love, what could be better, or any features you'd like to see…"
                        maxlength="2000"
                        oninput="updateCharCount(this)"
                        required
                    ><?= htmlspecialchars($_POST['message'] ?? '') ?></textarea>
                    <p class="char-count" id="charCount">0 / 2000</p>
                </div>

                <button type="submit" class="btn-submit" id="submitBtn">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><line x1="22" y1="2" x2="11" y2="13"/><polygon points="22 2 15 22 11 13 2 9 22 2"/></svg>
                    Submit Feedback
                </button>

            </form>
        </div>

        <!-- SIDEBAR -->
        <div class="sidebar">

            <!-- Info card -->
            <div class="info-card">
                <p class="info-card-title">
                    <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>
                    Why Your Feedback Matters
                </p>
                <div class="info-item">
                    <div class="info-dot">
                        <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="22 12 18 12 15 21 9 3 6 12 2 12"/></svg>
                    </div>
                    <p class="info-text"><strong>Improve Results</strong>Help us show better price comparisons and more accurate data.</p>
                </div>
                <div class="info-item">
                    <div class="info-dot">
                        <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9"/><path d="M13.73 21a2 2 0 0 1-3.46 0"/></svg>
                    </div>
                    <p class="info-text"><strong>New Features</strong>Your suggestions directly influence what we build next.</p>
                </div>
                <div class="info-item">
                    <div class="info-dot">
                        <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M20.84 4.61a5.5 5.5 0 0 0-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 0 0-7.78 7.78l1.06 1.06L12 21.23l7.78-7.78 1.06-1.06a5.5 5.5 0 0 0 0-7.78z"/></svg>
                    </div>
                    <p class="info-text"><strong>Better Experience</strong>Every piece of feedback helps us serve you and other shoppers better.</p>
                </div>
            </div>

            <!-- Rating scale card -->
            <div class="scale-card">
                <p class="scale-card-title">Rating Guide</p>
                <div class="scale-row"><span class="scale-stars">★★★★★</span><span class="scale-desc">Excellent — love it!</span></div>
                <div class="scale-row"><span class="scale-stars">★★★★</span><span class="scale-desc">Good — works well</span></div>
                <div class="scale-row"><span class="scale-stars">★★★</span><span class="scale-desc">Average — it's okay</span></div>
                <div class="scale-row"><span class="scale-stars">★★</span><span class="scale-desc">Poor — needs work</span></div>
                <div class="scale-row"><span class="scale-stars">★</span><span class="scale-desc">Terrible — major issues</span></div>
            </div>

        </div>
    </div>

    <!-- PAST FEEDBACK -->
    <?php if (!empty($past)): ?>
    <div class="past-section">
        <h3 class="past-title">
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg>
            Your Recent Feedback
        </h3>
        <?php foreach ($past as $fb): ?>
        <?php
            $stars   = str_repeat('★', intval($fb['rating'])) . str_repeat('☆', 5 - intval($fb['rating']));
            $fdate   = date('d M Y, h:i A', strtotime($fb['created_at']));
            $fmsg    = htmlspecialchars($fb['message']);
        ?>
        <div class="past-card">
            <div class="past-card-top">
                <span class="past-stars"><?= $stars ?></span>
                <span class="past-date"><?= $fdate ?></span>
            </div>
            <p class="past-msg"><?= $fmsg ?></p>
        </div>
        <?php endforeach; ?>
    </div>
    <?php endif; ?>

</div>

<script>
const ratingLabels = {
    1: 'Terrible — major issues 😞',
    2: 'Poor — needs improvement 😕',
    3: 'Average — it\'s okay 😐',
    4: 'Good — works well 😊',
    5: 'Excellent — love it! 🎉'
};

// Update hint text on star click
document.querySelectorAll('.star-rating input').forEach(input => {
    input.addEventListener('change', () => {
        const hint = document.getElementById('ratingHint');
        hint.textContent = ratingLabels[input.value] || '';
    });
});

// Character counter
function updateCharCount(el) {
    const len   = el.value.length;
    const max   = 2000;
    const count = document.getElementById('charCount');
    count.textContent = len + ' / ' + max;
    count.className   = 'char-count' + (len > 1800 ? (len >= max ? ' over' : ' warn') : '');
}

// Init char count on page load if value pre-filled (after validation error)
window.addEventListener('DOMContentLoaded', () => {
    const ta = document.getElementById('message');
    if (ta && ta.value.length > 0) updateCharCount(ta);
});

// Prevent double-submit
document.getElementById('feedbackForm').addEventListener('submit', function() {
    const btn = document.getElementById('submitBtn');
    btn.disabled = true;
    btn.innerHTML = '<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 2v4M12 18v4M4.93 4.93l2.83 2.83M16.24 16.24l2.83 2.83M2 12h4M18 12h4M4.93 19.07l2.83-2.83M16.24 7.76l2.83-2.83"/></svg> Sending…';
});
</script>

</body>
</html>