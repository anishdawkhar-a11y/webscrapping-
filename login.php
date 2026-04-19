<?php
session_start();

// Redirect if already logged in
if (isset($_SESSION['user_id'])) {
    header("Location: dashboard.php");
    exit();
}

$conn = new mysqli(getenv("DB_HOST") ?: "localhost", getenv("DB_USER") ?: "root", getenv("DB_PASS") ?: "", getenv("DB_NAME") ?: "price_comparison");

if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

$error = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {

    $email    = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if (empty($email) || empty($password)) {
        $error = "Please fill in all fields.";
    } else {

        // ✅ Prepared statement — prevents SQL injection
        $stmt = $conn->prepare("SELECT id, name, password FROM users WHERE email = ?");
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result->num_rows === 1) {
            $user = $result->fetch_assoc();

            // ✅ Verify hashed password
            if (password_verify($password, $user['password'])) {

                // Regenerate session ID to prevent session fixation
                session_regenerate_id(true);

                $_SESSION['user_id']   = $user['id'];
                $_SESSION['user_name'] = $user['name'];

                header("Location: dashboard.php");
                exit();

            } else {
                $error = "Invalid email or password.";
            }
        } else {
            // Same generic message — don't reveal whether email exists
            $error = "Invalid email or password.";
        }

        $stmt->close();
    }
}

$conn->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sign In — PriceCompare</title>
    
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
            position: relative;
            z-index: 1;
            display: flex;
            align-items: center;
            gap: 10px;
            text-decoration: none;
        }
        .auth-brand-icon { font-size: 22px; color: #a78bfa; line-height: 1; }
        .auth-brand-name {
            font-family: 'Syne', sans-serif;
            font-size: 18px;
            font-weight: 700;
            color: #ffffff;
            letter-spacing: -0.3px;
        }
        .auth-left-body { position: relative; z-index: 1; }
        .auth-left-eyebrow {
            font-size: 12px;
            font-weight: 500;
            letter-spacing: 0.1em;
            text-transform: uppercase;
            color: #a78bfa;
            margin-bottom: 16px;
        }
        .auth-left-title {
            font-family: 'Syne', sans-serif;
            font-size: clamp(28px, 3.5vw, 42px);
            font-weight: 700;
            color: #ffffff;
            line-height: 1.18;
            letter-spacing: -0.02em;
            margin-bottom: 20px;
        }
        .auth-left-title em { font-style: italic; color: #c4b5fd; }
        .auth-left-desc {
            font-size: 15px;
            color: rgba(255,255,255,0.5);
            line-height: 1.7;
            max-width: 340px;
        }
        .auth-trust {
            position: relative;
            z-index: 1;
            background: rgba(255,255,255,0.05);
            border: 1px solid rgba(255,255,255,0.08);
            border-radius: 14px;
            padding: 20px 22px;
        }
        .trust-stars { display: flex; gap: 3px; margin-bottom: 12px; }
        .star { width: 14px; height: 14px; color: #fbbf24; }
        .trust-quote {
            font-size: 14px;
            color: rgba(255,255,255,0.65);
            line-height: 1.65;
            font-style: italic;
            margin-bottom: 14px;
        }
        .trust-author { display: flex; align-items: center; gap: 10px; }
        .trust-avatar {
            width: 34px; height: 34px; border-radius: 50%;
            background: linear-gradient(135deg, #6d28d9, #1a56db);
            display: flex; align-items: center; justify-content: center;
            font-family: 'Syne', sans-serif; font-size: 13px;
            font-weight: 700; color: #ffffff; flex-shrink: 0;
        }
        .trust-name { font-size: 13px; font-weight: 500; color: rgba(255,255,255,0.8); }
        .trust-sub  { font-size: 12px; color: rgba(255,255,255,0.35); }
        .auth-right {
            background: #f8fafc;
            display: flex; align-items: center; justify-content: center;
            padding: 40px 32px;
        }
        .auth-card { width: 100%; max-width: 400px; }
        .auth-card-header { margin-bottom: 32px; }
        .auth-card-header h1 {
            font-family: 'Syne', sans-serif;
            font-size: 26px; font-weight: 700;
            color: #0f172a; letter-spacing: -0.3px; margin-bottom: 6px;
        }
        .auth-card-header p { font-size: 14px; color: #64748b; }
        .auth-form {
            background: none !important; border: none !important;
            box-shadow: none !important; padding: 0 !important;
            margin: 0 !important; width: 100% !important;
            border-radius: 0 !important; text-align: left !important;
        }
        .form-group { margin-bottom: 18px; }
        .form-label-row {
            display: flex; align-items: center;
            justify-content: space-between; margin-bottom: 7px;
        }
        .form-label {
            display: block; font-size: 13px; font-weight: 500;
            color: #334155; letter-spacing: 0.01em;
        }
        .forgot-link { font-size: 12.5px; color: #6d28d9; text-decoration: none; }
        .forgot-link:hover { text-decoration: underline; }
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
        .password-wrap { position: relative; }
        .password-wrap .form-input { padding-right: 44px !important; }
        .toggle-pw {
            position: absolute; right: 12px; top: 50%;
            transform: translateY(-50%); background: none; border: none;
            cursor: pointer; color: #94a3b8; padding: 4px;
            display: flex; align-items: center; justify-content: center;
            transition: color 0.15s ease; width: auto;
        }
        .toggle-pw:hover { color: #475569; }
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
        .auth-submit:hover { background: #334155; }
        .auth-submit:active { transform: scale(0.98); }
        .auth-divider {
            display: flex; align-items: center; gap: 12px; margin: 24px 0;
        }
        .auth-divider::before, .auth-divider::after {
            content: ''; flex: 1; height: 1px; background: #e2e8f0;
        }
        .auth-divider span { font-size: 12px; color: #94a3b8; white-space: nowrap; }
        .auth-footer-link {
            text-align: center; font-size: 13.5px; color: #64748b; margin-top: 4px;
        }
        .auth-footer-link a { color: #6d28d9; font-weight: 500; text-decoration: none; }
        .auth-footer-link a:hover { text-decoration: underline; }
        .mobile-brand {
            display: none; align-items: center;
            gap: 10px; margin-bottom: 40px;
        }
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
            <p class="auth-left-eyebrow">Welcome back</p>
            <h2 class="auth-left-title">Good to see you<br><em>again.</em></h2>
            <p class="auth-left-desc">Your wishlist, search history, and price alerts are all waiting. Sign in to pick up where you left off.</p>
        </div>
        <div class="auth-trust">
            <div class="trust-stars">
                <?php for ($i = 0; $i < 5; $i++): ?>
                <svg class="star" viewBox="0 0 24 24" fill="currentColor"><polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"/></svg>
                <?php endfor; ?>
            </div>
            <p class="trust-quote">"I saved ₹4,200 on a pair of headphones just by comparing prices in seconds. This is a game changer."</p>
            <div class="trust-author">
                <div class="trust-avatar">PK</div>
                <div>
                    <p class="trust-name">Priya K.</p>
                    <p class="trust-sub">Mumbai, India</p>
                </div>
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
                <h1>Sign in</h1>
                <p>Enter your credentials to access your account.</p>
            </div>

            <?php if ($error): ?>
            <div class="error-banner">
                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>
                <?= htmlspecialchars($error) ?>
            </div>
            <?php endif; ?>

            <form action="login.php" method="POST" class="auth-form">

                <div class="form-group">
                    <label class="form-label" for="email">Email Address</label>
                    <input class="form-input" type="email" id="email" name="email"
                        placeholder="you@example.com" required autocomplete="email"
                        value="<?= htmlspecialchars($_POST['email'] ?? '') ?>">
                </div>

                <div class="form-group">
                    <div class="form-label-row">
                        <label class="form-label" for="password">Password</label>
                        <a href="#" class="forgot-link">Forgot password?</a>
                    </div>
                    <div class="password-wrap">
                        <input class="form-input" type="password" id="password" name="password"
                            placeholder="Enter your password" required autocomplete="current-password">
                        <button type="button" class="toggle-pw" onclick="togglePassword()" title="Show / hide password">
                            <svg id="eyeIcon" width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/>
                                <circle cx="12" cy="12" r="3"/>
                            </svg>
                        </button>
                    </div>
                </div>

                <button type="submit" class="auth-submit">
                    Sign In
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><line x1="5" y1="12" x2="19" y2="12"/><polyline points="12 5 19 12 12 19"/></svg>
                </button>

            </form>

            <div class="auth-divider"><span>don't have an account?</span></div>
            <p class="auth-footer-link"><a href="register.html">Create a free account →</a></p>

        </div>
    </div>

</div>
<script>
function togglePassword() {
    const input = document.getElementById('password');
    const icon  = document.getElementById('eyeIcon');
    const show  = input.type === 'password';
    input.type  = show ? 'text' : 'password';
    icon.innerHTML = show
        ? '<path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19m-6.72-1.07a3 3 0 1 1-4.24-4.24"/><line x1="1" y1="1" x2="23" y2="23"/>'
        : '<path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/>';
}
</script>
</body>
</html>