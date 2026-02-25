<?php
session_start();
require_once 'db_connect.php';
require_once 'includes/helpers.php';

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($username !== '' && $password !== '') {
        $stmt = mysqli_prepare($conn, "SELECT id, username, password_hash, totp_secret FROM users WHERE username = ?");
        mysqli_stmt_bind_param($stmt, 's', $username);
        mysqli_stmt_execute($stmt);
        $res = mysqli_stmt_get_result($stmt);
        if ($res && $user = mysqli_fetch_assoc($res)) {
            if (password_verify($password, $user['password_hash'])) {
                $_SESSION['pending_2fa_user_id'] = (int) $user['id'];
                $_SESSION['pending_2fa_username'] = $user['username'];
                $has_secret = !empty($user['totp_secret']);
                if ($has_secret) {
                    header('Location: verify_2fa.php');
                } else {
                    header('Location: setup_2fa.php');
                }
                exit;
            }
        }
        mysqli_stmt_close($stmt);
        $error = 'Invalid username or password.';
    } else {
        $error = 'Please enter username and password.';
    }
}

if (isset($_SESSION['user_id'])) {
    header('Location: index.php');
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sign In — Unified Micro-Finance Ledger</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css" rel="stylesheet">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        :root {
            --login-bg-start: #0c1222;
            --login-bg-mid: #1a2744;
            --login-bg-end: #0f172a;
            --login-accent: #0ea5e9;
            --login-accent-glow: rgba(14, 165, 233, 0.4);
            --login-card-bg: rgba(30, 41, 59, 0.85);
            --login-card-border: rgba(148, 163, 184, 0.12);
            --login-input-bg: rgba(15, 23, 42, 0.6);
            --login-input-border: rgba(148, 163, 184, 0.2);
            --login-text: #f1f5f9;
            --login-muted: #94a3b8;
        }

        * { box-sizing: border-box; font-family: 'Plus Jakarta Sans', sans-serif; }
        html { height: 100%; }
        body {
            min-height: 100%;
            margin: 0;
            background: var(--login-bg-start);
            background-image:
                radial-gradient(ellipse 80% 50% at 50% -20%, var(--login-accent-glow), transparent),
                radial-gradient(ellipse 60% 40% at 100% 50%, rgba(14, 165, 233, 0.15), transparent),
                radial-gradient(ellipse 50% 30% at 0% 80%, rgba(99, 102, 241, 0.12), transparent),
                linear-gradient(180deg, var(--login-bg-start) 0%, var(--login-bg-mid) 40%, var(--login-bg-end) 100%);
            color: var(--login-text);
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 1.5rem;
            position: relative;
            overflow-x: hidden;
        }

        /* Floating orbs */
        .login-bg-orb {
            position: fixed;
            border-radius: 50%;
            filter: blur(80px);
            opacity: 0.5;
            pointer-events: none;
        }
        .login-bg-orb-1 {
            width: 320px;
            height: 320px;
            background: var(--login-accent);
            top: -100px;
            right: -80px;
            animation: login-float 18s ease-in-out infinite;
        }
        .login-bg-orb-2 {
            width: 240px;
            height: 240px;
            background: #6366f1;
            bottom: 10%;
            left: -60px;
            animation: login-float 22s ease-in-out infinite reverse;
        }
        .login-bg-orb-3 {
            width: 180px;
            height: 180px;
            background: #06b6d4;
            top: 50%;
            left: 30%;
            animation: login-float 15s ease-in-out infinite 2s;
        }
        @keyframes login-float {
            0%, 100% { transform: translate(0, 0) scale(1); }
            33% { transform: translate(20px, -30px) scale(1.05); }
            66% { transform: translate(-15px, 20px) scale(0.98); }
        }

        /* Grid overlay */
        .login-grid {
            position: fixed;
            inset: 0;
            background-image:
                linear-gradient(rgba(148, 163, 184, 0.03) 1px, transparent 1px),
                linear-gradient(90deg, rgba(148, 163, 184, 0.03) 1px, transparent 1px);
            background-size: 48px 48px;
            pointer-events: none;
        }

        .login-wrap {
            position: relative;
            z-index: 1;
            width: 100%;
            max-width: 420px;
            animation: login-card-in 0.6s cubic-bezier(0.22, 1, 0.36, 1) forwards;
        }
        @keyframes login-card-in {
            from {
                opacity: 0;
                transform: translateY(20px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .login-card {
            background: var(--login-card-bg);
            backdrop-filter: blur(20px);
            -webkit-backdrop-filter: blur(20px);
            border: 1px solid var(--login-card-border);
            border-radius: 24px;
            box-shadow:
                0 0 0 1px rgba(255, 255, 255, 0.03),
                0 2px 4px rgba(0, 0, 0, 0.2),
                0 12px 24px rgba(0, 0, 0, 0.3),
                0 24px 48px rgba(0, 0, 0, 0.25);
            padding: 2.5rem 2rem;
        }

        .login-brand {
            text-align: center;
            margin-bottom: 2rem;
        }
        .login-brand-icon {
            width: 64px;
            height: 64px;
            margin: 0 auto 1rem;
            background: linear-gradient(135deg, var(--login-accent), #0284c7);
            border-radius: 18px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.75rem;
            color: #fff;
            box-shadow: 0 8px 24px rgba(14, 165, 233, 0.35);
        }
        .login-brand h1 {
            font-size: 1.35rem;
            font-weight: 800;
            letter-spacing: -0.02em;
            color: #fff;
            margin: 0 0 0.25rem 0;
        }
        .login-brand p {
            font-size: 0.875rem;
            color: var(--login-muted);
            margin: 0;
        }

        .login-input-wrap {
            position: relative;
            margin-bottom: 1.25rem;
        }
        .login-input-wrap .form-control {
            width: 100%;
            height: 52px;
            padding: 0 1rem 0 3rem;
            background: var(--login-input-bg);
            border: 1px solid var(--login-input-border);
            border-radius: 14px;
            color: var(--login-text);
            font-size: 0.9375rem;
            font-weight: 500;
            transition: border-color 0.2s ease, box-shadow 0.2s ease, background 0.2s ease;
        }
        .login-input-wrap .form-control::placeholder {
            color: var(--login-muted);
        }
        .login-input-wrap .form-control:hover {
            border-color: rgba(148, 163, 184, 0.3);
        }
        .login-input-wrap .form-control:focus {
            outline: none;
            border-color: var(--login-accent);
            box-shadow: 0 0 0 3px rgba(14, 165, 233, 0.2);
            background: rgba(15, 23, 42, 0.8);
        }
        .login-input-wrap .input-icon {
            position: absolute;
            left: 1rem;
            top: 50%;
            transform: translateY(-50%);
            color: var(--login-muted);
            font-size: 1.1rem;
            pointer-events: none;
            transition: color 0.2s ease;
        }
        .login-input-wrap .form-control:focus ~ .input-icon {
            color: var(--login-accent);
        }
        .login-input-wrap label {
            display: block;
            font-size: 0.8125rem;
            font-weight: 600;
            color: var(--login-muted);
            margin-bottom: 0.5rem;
            letter-spacing: 0.02em;
        }

        .login-btn {
            width: 100%;
            height: 52px;
            margin-top: 0.5rem;
            font-size: 1rem;
            font-weight: 700;
            letter-spacing: 0.02em;
            color: #fff;
            background: linear-gradient(135deg, var(--login-accent), #0284c7);
            border: none;
            border-radius: 14px;
            box-shadow: 0 4px 14px rgba(14, 165, 233, 0.4);
            transition: transform 0.2s ease, box-shadow 0.2s ease, opacity 0.2s ease;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 0.5rem;
        }
        .login-btn:hover {
            color: #fff;
            transform: translateY(-2px);
            box-shadow: 0 8px 24px rgba(14, 165, 233, 0.45);
        }
        .login-btn:active {
            transform: translateY(0);
        }
        .login-btn:focus {
            outline: none;
            box-shadow: 0 0 0 3px rgba(14, 165, 233, 0.3);
        }

        .login-alert {
            padding: 0.875rem 1rem;
            margin-bottom: 1.25rem;
            background: rgba(239, 68, 68, 0.12);
            border: 1px solid rgba(239, 68, 68, 0.25);
            border-radius: 12px;
            color: #fca5a5;
            font-size: 0.875rem;
            font-weight: 500;
            display: flex;
            align-items: center;
            gap: 0.5rem;
            animation: login-shake 0.5s ease;
        }
        @keyframes login-shake {
            0%, 100% { transform: translateX(0); }
            20% { transform: translateX(-6px); }
            40% { transform: translateX(6px); }
            60% { transform: translateX(-4px); }
            80% { transform: translateX(4px); }
        }

        .login-footer {
            text-align: center;
            margin-top: 2rem;
            font-size: 0.75rem;
            color: var(--login-muted);
            opacity: 0.8;
        }
    </style>
</head>
<body>
    <div class="login-grid"></div>
    <div class="login-bg-orb login-bg-orb-1"></div>
    <div class="login-bg-orb login-bg-orb-2"></div>
    <div class="login-bg-orb login-bg-orb-3"></div>

    <div class="login-wrap">
        <div class="login-card">
            <div class="login-brand">
                <div class="login-brand-icon">
                    <i class="bi bi-bank2"></i>
                </div>
                <h1>Unified Micro-Finance Ledger</h1>
                <p>Sign in to your account</p>
            </div>

            <?php if ($error) { ?>
                <div class="login-alert" role="alert">
                    <i class="bi bi-exclamation-circle-fill"></i>
                    <?php echo htmlspecialchars($error); ?>
                </div>
            <?php } ?>

            <form method="post" action="">
                <div class="login-input-wrap">
                    <label for="username">Username</label>
                    <input type="text" id="username" name="username" class="form-control" placeholder="Enter your username" value="<?php echo htmlspecialchars($_POST['username'] ?? ''); ?>" required autofocus autocomplete="username">
                    <i class="bi bi-person input-icon"></i>
                </div>
                <div class="login-input-wrap">
                    <label for="password">Password</label>
                    <input type="password" id="password" name="password" class="form-control" placeholder="Enter your password" required autocomplete="current-password">
                    <i class="bi bi-lock input-icon"></i>
                </div>
                <button type="submit" class="btn login-btn">
                    <i class="bi bi-box-arrow-in-right"></i>
                    Sign In
                </button>
            </form>

            <p class="login-footer">Automated debt &amp; collection monitoring</p>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
