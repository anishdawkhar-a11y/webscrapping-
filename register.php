<?php
session_start();

// Redirect if already logged in
if (isset($_SESSION['user_id'])) {
    header("Location: dashboard.php");
    exit();
}

$conn = new mysqli(getenv("DB_HOST") or "localhost", getenv("DB_USER") or "root", getenv("DB_PASS") or "", getenv("DB_NAME") or "price_comparison");

if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

$error = "";
$name  = "";
$email = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {

    $name             = trim($_POST['name']             ?? '');
    $email            = trim($_POST['email']            ?? '');
    $password         = $_POST['password']              ?? '';
    $confirm_password = $_POST['confirm_password']      ?? '';

    // ── Validation ──────────────────────────────────────────
    if (empty($name) || empty($email) || empty($password) || empty($confirm_password)) {
        $error = "Please fill in all fields.";

    } elseif (strlen($name) < 2) {
        $error = "Please enter your full name.";

    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = "Please enter a valid email address.";

    } elseif (strlen($password) < 8) {
        $error = "Password must be at least 8 characters.";

    } elseif ($password !== $confirm_password) {
        $error = "Passwords do not match.";

    } else {

        // ── Check for duplicate email (prepared statement) ──
        $stmt = $conn->prepare("SELECT id FROM users WHERE email = ?");
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $stmt->store_result();

        if ($stmt->num_rows > 0) {
            $error = "An account with this email already exists.";
            $stmt->close();

        } else {
            $stmt->close();

            // ── Hash password before storing ────────────────
            $hashed = password_hash($password, PASSWORD_DEFAULT);

            // ── Insert new user ─────────────────────────────
            $ins = $conn->prepare("INSERT INTO users (name, email, password) VALUES (?, ?, ?)");
            $ins->bind_param("sss", $name, $email, $hashed);

            if ($ins->execute()) {
                $ins->close();

                // ── Auto-login: set session and go to dashboard ──
                session_regenerate_id(true);
                $_SESSION['user_id']   = $conn->insert_id;
                $_SESSION['user_name'] = $name;

                header("Location: dashboard.php");
                exit();

            } else {
                $error = "Something went wrong. Please try again.";
                $ins->close();
            }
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
    <title>Create Account — PriceCompare</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Syne:wght@400;500;600;700&family=DM+Sans:wght@300;400;500&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="style.css">
    <style>
        .auth-page {
            min-height: 100vh;
            display: grid;
            grid-template-columns: 1fr 1fr;
        }
        .auth-left {
            background: linear-gradient(160deg, #0f172a 0%, #1a1040 60%, #0f2a4a 100%);
            position: relative;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            padding: 40px 48px;
            overflow: hidden;
        }
        .auth-left::before {
            content: '';
            position: absolute;
            inset: 0;
            background:
                radial-gradient(ellipse 70% 50% at 10% 90%, rgba(109,40,217,0.18) 0%, transparent 65%),
                radial-gradient(ellipse 60% 40% at 90% 10%, rgba(26,86,219,0.12) 0%, transparent 65%);
            pointer-events: none;
        }
        .auth-brand {
            position: relative; z-index: 1;
            display: flex; align-items: center;
            gap: 10px; text-decoration: none;
        }
        .auth-brand-icon { font-size: 22px; color: #a78bfa; line-height: 1; }
        .auth-brand-name {
            font-family: 'Syne', sans-serif; font-size: 18px;
            font-weight: 700; color: #ffffff; letter-spacing: -0.3px;
        }
        .auth-left-body { position: relative; z-index: 1; }
        .auth-left-eyebrow {
            font-size: 12px; font-weight: 500; letter-spacing: 0.1em;
            text-transform: uppercase; color: #a78bfa; margin-bottom: 16px;
        }
        .auth-left-title {
            font-family: 'Syne', sans-serif;
            font-size: clamp(28px, 3.5vw, 42px);
            font-weight: 700; color: #ffffff;
            line-height: 1.18; letter-spacing: -0.02em; margin-bottom: 20px;
        }
        .auth-left-title em { font-style: italic; color: #c4b5fd; }
        .auth-left-desc {
            font-size: 15px; color: rgba(255,255,255,0.5);
            line-height: 1.7; max-width: 340px;
        }
        .auth-features { position: relative; z-index: 1; display: flex; flex-direction: column; gap: 14px; }
        .auth-feature  { display: flex; align-items: center; gap: 12px; }
        .feature-dot {
            width: 32px; height: 32px; border-radius: 8px;
            background: rgba(167,139,250,0.12);
            border: 1px solid rgba(167,139,250,0.2);
            display: flex; align-items: center; justify-content: center;
            flex-shrink: 0; color: #a78bfa;
        }
        .feature-text { font-size: 13.5px; color: rgba(255,255,255,0.55); }
        .auth-right {
            background: #f8fafc;
            display: flex; align-items: center;
            justify-content: center; padding: 40px 32px;
        }
        .auth-card { width: 100%; max-width: 420px; }
        .auth-card-header { margin-bottom: 32px; }
        .auth-card-header h1 {
            font-family: 'Syne', sans-serif; font-size: 26px;
            font-weight: 700; color: #0f172a;
            letter-spacing: -0.3px; margin-bottom: 6px;
        }
        .auth-card-header p { font-size: 14px; color: #64748b; }
        .auth-form {
            background: none !important; border: none !important;
            box-shadow: none !important; padding: 0 !important;
            margin: 0 !important; width: 100% !important;
            border-radius: 0 !important; text-align: left !important;
        }
        .form-group { margin-bottom: 18px; }
        .form-label {
            display: block; font-size: 13px; font-weight: 500;
            color: #334155; margin-bottom: 7px; letter-spacing: 0.01em;
        }
        /* Password wrapper for eye button */
        .password-wrapper {
            position: relative;
        }
        .password-wrapper .form-input {
            padding-right: 42px !important;
        }
        .eye-btn {
            position: absolute;
            right: 12px;
            top: 50%;
            transform: translateY(-50%);
            cursor: pointer;
            font-size: 16px;
            color: #64748b;
            user-select: none;
            line-height: 1;
        }
        .eye-btn:hover { color: #334155; }
        .form-input {
            width: 100% !important; padding: 11px 14px !important;
            margin: 0 !important; border: 1px solid #e2e8f0 !important;
            border-radius: 8px !important; font-family: 'DM Sans', sans-serif !important;
            font-size: 14.5px !important; color: #0f172a !important;
            background: #ffffff !important; outline: none !important;
            transition: border-color 0.18s ease, box-shadow 0.18s ease !important;
            box-shadow: 0 1px 2px rgba(0,0,0,0.04) !important;
            box-sizing: border-box !important;
        }
        .form-input:focus {
            border-color: #6d28d9 !important;
            box-shadow: 0 0 0 3px rgba(109,40,217,0.1) !important;
        }
        .form-input::placeholder { color: #94a3b8 !important; }
        .strength-bar  { display: flex; gap: 4px; margin-top: 8px; }
        .strength-seg  {
            height: 3px; flex: 1; border-radius: 99px;
            background: #e2e8f0; transition: background 0.2s ease;
        }
        .strength-seg.weak   { background: #ef4444; }
        .strength-seg.fair   { background: #f97316; }
        .strength-seg.good   { background: #eab308; }
        .strength-seg.strong { background: #22c55e; }
        .password-hint {
            font-size: 12px; color: #94a3b8; margin-top: 6px;
            display: flex; align-items: center; gap: 5px;
        }
        /* Match feedback */
        .match-hint {
            font-size: 12px; margin-top: 6px;
            display: flex; align-items: center; gap: 5px;
        }
        .match-hint.match-ok   { color: #22c55e; }
        .match-hint.match-fail { color: #ef4444; }
        .error-banner {
            display: flex; align-items: center; gap: 8px;
            padding: 11px 14px;
            background: #fef2f2; border: 1px solid #fecaca;
            border-radius: 8px; font-size: 13px; color: #dc2626;
            margin-bottom: 20px;
        }
        .auth-submit {
            width: 100%; padding: 13px 20px;
            background: #0f172a; color: #ffffff;
            border: none; border-radius: 10px;
            font-family: 'DM Sans', sans-serif;
            font-size: 15px; font-weight: 500;
            cursor: pointer;
            transition: background 0.18s ease, transform 0.1s ease;
            margin-top: 8px;
            display: flex; align-items: center;
            justify-content: center; gap: 8px;
        }
        .auth-submit:hover  { background: #334155; }
        .auth-submit:active { transform: scale(0.98); }
        .terms-note {
            font-size: 12px; color: #94a3b8;
            text-align: center; margin-top: 16px; line-height: 1.6;
        }
        .terms-note a { color: #6d28d9; }
        .auth-divider {
            display: flex; align-items: center; gap: 12px; margin: 24px 0;
        }
        .auth-divider::before, .auth-divider::after {
            content: ''; flex: 1; height: 1px; background: #e2e8f0;
        }
        .auth-divider span { font-size: 12px; color: #94a3b8; white-space: nowrap; }
        .auth-footer-link {
            text-align: center; font-size: 13.5px; color: #64748b;
        }
        .auth-footer-link a { color: #6d28d9; font-weight: 500; text-decoration: none; }
        .auth-footer-link a:hover { text-decoration: underline; }
        .mobile-brand { display: none; align-items: center; gap: 10px; margin-bottom: 40px; }
        .mobile-brand-icon { font-size: 20px; color: #a78bfa; }
        .mobile-brand-name {
            font-family: 'Syne', sans-serif; font-size: 17px;
            font-weight: 700; color: #ffffff; letter-spacing: -0.3px;
        }
        @media (max-width: 820px) {
            .auth-page { grid-template-columns: 1fr; }
            .auth-left { display: none; }
            .auth-right {
                min-height: 100vh; padding: 32px 20px; padding-top: 60px;
                background: linear-gradient(160deg, #0f172a 0%, #1a1040 60%, #0f2a4a 100%);
                align-items: flex-start;
            }
            .auth-card-header h1 { color: #ffffff !important; }
            .auth-card-header p  { color: rgba(255,255,255,0.55) !important; }
            .auth-footer-link    { color: rgba(255,255,255,0.5) !important; }
            .form-label          { color: rgba(255,255,255,0.7) !important; }
            .mobile-brand        { display: flex !important; }
        }
    </style>
</head>
<body>
<div class="auth-page">

    <!-- LEFT -->
    <div class="auth-left">
        <a href="#" class="auth-brand">
            <span class="auth-brand-icon">◈</span>
            <span class="auth-brand-name">PriceCompare</span>
        </a>
        <div class="auth-left-body">
            <p class="auth-left-eyebrow">Start saving today</p>
            <h2 class="auth-left-title">Compare prices,<br><em>save more.</em></h2>
            <p class="auth-left-desc">Join thousands of smart shoppers who find the best deals across eBay, Snapdeal, and more — all in one place.</p>
        </div>
        <div class="auth-features">
            <div class="auth-feature">
                <div class="feature-dot">
                    <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="22 12 18 12 15 21 9 3 6 12 2 12"/></svg>
                </div>
                <span class="feature-text">Real-time price comparison across platforms</span>
            </div>
            <div class="auth-feature">
                <div class="feature-dot">
                    <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9"/><path d="M13.73 21a2 2 0 0 1-3.46 0"/></svg>
                </div>
                <span class="feature-text">Price drop alerts for your wishlist items</span>
            </div>
            <div class="auth-feature">
                <div class="feature-dot">
                    <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg>
                </div>
                <span class="feature-text">Full search history &amp; wishlist management</span>
            </div>
        </div>
    </div>

    <!-- RIGHT -->
    <div class="auth-right">
        <div class="auth-card">

            <div class="mobile-brand">
                <span class="mobile-brand-icon">◈</span>
                <span class="mobile-brand-name">PriceCompare</span>
            </div>

            <div class="auth-card-header">
                <h1>Create your account</h1>
                <p>Fill in your details to get started for free.</p>
            </div>

            <?php if ($error): ?>
            <div class="error-banner">
                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>
                <?= htmlspecialchars($error) ?>
            </div>
            <?php endif; ?>

            <form action="register.php" method="POST" class="auth-form">

                <!-- Full Name -->
                <div class="form-group">
                    <label class="form-label" for="name">Full Name</label>
                    <input class="form-input" type="text" id="name" name="name"
                        placeholder="e.g. Rahul Sharma" required autocomplete="name"
                        value="<?= htmlspecialchars($name) ?>">
                </div>

                <!-- Email -->
                <div class="form-group">
                    <label class="form-label" for="email">Email Address</label>
                    <input class="form-input" type="email" id="email" name="email"
                        placeholder="you@example.com" required autocomplete="email"
                        value="<?= htmlspecialchars($email) ?>">
                </div>

                <!-- Password -->
                <div class="form-group">
                    <label class="form-label" for="password">Password</label>
                    <div class="password-wrapper">
                        <input class="form-input" type="password" id="password" name="password"
                            placeholder="Minimum 8 characters" minlength="8" required
                            autocomplete="new-password"
                            oninput="checkStrength(this.value); checkMatch();">
                        <span class="eye-btn" onclick="togglePassword('password')" title="Show/hide password">👁</span>
                    </div>
                    <div class="strength-bar">
                        <div class="strength-seg" id="seg1"></div>
                        <div class="strength-seg" id="seg2"></div>
                        <div class="strength-seg" id="seg3"></div>
                        <div class="strength-seg" id="seg4"></div>
                    </div>
                    <p class="password-hint" id="strengthLabel">
                        <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>
                        Use 8+ characters with letters and numbers
                    </p>
                </div>

                <!-- Confirm Password -->
                <div class="form-group">
                    <label class="form-label" for="confirm_password">Confirm Password</label>
                    <div class="password-wrapper">
                        <input class="form-input" type="password" id="confirm_password" name="confirm_password"
                            placeholder="Re-enter your password" required
                            autocomplete="new-password"
                            oninput="checkMatch();">
                        <span class="eye-btn" onclick="togglePassword('confirm_password')" title="Show/hide password">👁</span>
                    </div>
                    <p class="match-hint" id="matchLabel" style="display:none;"></p>
                </div>

                <button type="submit" class="auth-submit">
                    Create Account
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><line x1="5" y1="12" x2="19" y2="12"/><polyline points="12 5 19 12 12 19"/></svg>
                </button>

            </form>

            <p class="terms-note">
                By registering you agree to our <a href="#">Terms of Service</a> and <a href="#">Privacy Policy</a>.
            </p>

            <div class="auth-divider"><span>already have an account?</span></div>
            <p class="auth-footer-link"><a href="login.php">Sign in to your account →</a></p>

        </div>
    </div>

</div>
<script>
function togglePassword(id) {
    const input = document.getElementById(id);
    input.type = input.type === 'password' ? 'text' : 'password';
}

function checkStrength(val) {
    const segs  = ['seg1','seg2','seg3','seg4'].map(id => document.getElementById(id));
    const label = document.getElementById('strengthLabel');
    segs.forEach(s => { s.className = 'strength-seg'; });

    let score = 0;
    if (val.length >= 8)           score++;
    if (/[A-Z]/.test(val))         score++;
    if (/[0-9]/.test(val))         score++;
    if (/[^A-Za-z0-9]/.test(val))  score++;

    const levels = [
        { cls: 'weak',   text: 'Weak — add uppercase letters or numbers' },
        { cls: 'fair',   text: 'Fair — getting better' },
        { cls: 'good',   text: 'Good — add a symbol for extra security' },
        { cls: 'strong', text: 'Strong password!' }
    ];

    if (!val) {
        label.innerHTML = '<svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg> Use 8+ characters with letters and numbers';
        return;
    }

    const level = levels[Math.min(score - 1, 3)];
    for (let i = 0; i < score; i++) segs[i].classList.add(level.cls);
    label.textContent = level.text;
}

function checkMatch() {
    const pw      = document.getElementById('password').value;
    const confirm = document.getElementById('confirm_password').value;
    const label   = document.getElementById('matchLabel');

    if (!confirm) { label.style.display = 'none'; return; }

    label.style.display = 'flex';
    if (pw === confirm) {
        label.className   = 'match-hint match-ok';
        label.textContent = '✓ Passwords match';
    } else {
        label.className   = 'match-hint match-fail';
        label.textContent = '✗ Passwords do not match';
    }
}
</script>
</body>
</html>