<?php
session_start();
require_once 'db_connect.php';
require_once 'includes/helpers.php';
require_once 'includes/totp.php';

$error = '';
$user_id = isset($_SESSION['pending_2fa_user_id']) ? (int)$_SESSION['pending_2fa_user_id'] : 0;
$username = $_SESSION['pending_2fa_username'] ?? '';

if ($user_id <= 0 || $username === '') {
    header('Location: login.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $code = trim($_POST['code'] ?? '');
    if ($code === '') {
        $error = 'Enter the 6-digit code from your authenticator app.';
    } else {
        $stmt = mysqli_prepare($conn, "SELECT totp_secret FROM users WHERE id = ?");
        mysqli_stmt_bind_param($stmt, 'i', $user_id);
        mysqli_stmt_execute($stmt);
        $res = mysqli_stmt_get_result($stmt);
        $user = $res ? mysqli_fetch_assoc($res) : null;
        mysqli_stmt_close($stmt);
        if ($user && !empty($user['totp_secret']) && totp_verify($user['totp_secret'], $code)) {
            $_SESSION['user_id'] = $user_id;
            $_SESSION['username'] = $username;
            unset($_SESSION['pending_2fa_user_id'], $_SESSION['pending_2fa_username']);
            log_activity($conn, 'login', 'User logged in: ' . $username);
            header('Location: index.php');
            exit;
        }
        $error = 'Invalid or expired code. Try again.';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Verify Code - Micro Finance</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        * { font-family: 'Plus Jakarta Sans', sans-serif; }
        body { background: linear-gradient(135deg, #0f172a 0%, #1e293b 100%); min-height: 100vh; display: flex; align-items: center; justify-content: center; }
        .verify-card { max-width: 380px; border-radius: 16px; box-shadow: 0 25px 50px -12px rgba(0,0,0,.25); }
        .verify-brand { font-weight: 700; color: #0ea5e9; }
    </style>
</head>
<body>
    <div class="card verify-card">
        <div class="card-body p-4 p-md-5">
            <div class="text-center mb-4">
                <div class="rounded-3 bg-info bg-opacity-10 d-inline-flex p-3 mb-2">
                    <i class="bi bi-shield-lock text-info fs-2"></i>
                </div>
                <h4 class="verify-brand">Two-Factor Authentication</h4>
                <p class="text-muted small">Enter the 6-digit code from your authenticator app</p>
            </div>
            <?php if ($error) { ?>
                <div class="alert alert-danger py-2"><?php echo htmlspecialchars($error); ?></div>
            <?php } ?>
            <form method="post" action="">
                <div class="mb-4">
                    <label class="form-label">Authentication code</label>
                    <input type="text" name="code" class="form-control form-control-lg text-center" placeholder="000000" maxlength="8" pattern="[0-9\s]*" inputmode="numeric" autocomplete="one-time-code" required autofocus>
                </div>
                <button type="submit" class="btn btn-primary w-100">Verify & sign in</button>
            </form>
            <p class="text-center small text-muted mt-3 mb-0">
                <a href="login.php" class="text-muted">Back to login</a>
            </p>
        </div>
    </div>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
