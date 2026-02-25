<?php
/**
 * One-time setup: Create default admin user (username: admin, password: admin123)
 * Run this once after creating the database, then delete or restrict access to this file.
 */
require_once 'db_connect.php';

$created = false;
$err = '';

$r = mysqli_query($conn, "SHOW TABLES LIKE 'users'");
if (!$r || mysqli_num_rows($r) === 0) {
    mysqli_query($conn, "CREATE TABLE IF NOT EXISTS users (
        id INT AUTO_INCREMENT PRIMARY KEY,
        username VARCHAR(50) NOT NULL UNIQUE,
        password_hash VARCHAR(255) NOT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )");
}

$check = mysqli_query($conn, "SELECT id FROM users WHERE username = 'admin'");
if ($check && mysqli_num_rows($check) > 0) {
    $err = 'Admin user already exists.';
} else {
    $hash = password_hash('admin123', PASSWORD_DEFAULT);
    $stmt = mysqli_prepare($conn, "INSERT INTO users (username, password_hash) VALUES ('admin', ?)");
    mysqli_stmt_bind_param($stmt, 's', $hash);
    if (mysqli_stmt_execute($stmt)) {
        $created = true;
    } else {
        $err = mysqli_error($conn);
    }
    mysqli_stmt_close($stmt);
}

header('Content-Type: text/html; charset=utf-8');
echo '<!DOCTYPE html><html><head><title>Setup Admin</title></head><body style="font-family:sans-serif;padding:2rem;">';
if ($created) {
    echo '<p><strong>Default admin user created.</strong></p><p>Username: <code>admin</code><br>Password: <code>admin123</code></p>';
    echo '<p>Please change the password after first login and delete or protect <code>setup_admin.php</code>.</p>';
} else {
    echo '<p>' . htmlspecialchars($err ?: 'Setup failed.') . '</p>';
}
echo '<p><a href="login.php">Go to Login</a></p></body></html>';
