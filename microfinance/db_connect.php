<?php
$db_host = 'localhost';
$db_user = 'root';
$db_pass = '';
$db_name = 'microfinance_db';

$conn = mysqli_connect($db_host, $db_user, $db_pass, $db_name);

if (!$conn) {
    die('Database connection failed: ' . mysqli_connect_error());
}

mysqli_set_charset($conn, 'utf8mb4');

// Ensure clients.archived column exists (for archive feature)
$check = @mysqli_query($conn, "SHOW COLUMNS FROM clients LIKE 'archived'");
if ($check && mysqli_num_rows($check) === 0) {
    @mysqli_query($conn, "ALTER TABLE clients ADD COLUMN archived TINYINT(1) NOT NULL DEFAULT 0");
}
@mysqli_query($conn, "CREATE TABLE IF NOT EXISTS activity_logs (
    id INT AUTO_INCREMENT PRIMARY KEY,
    action_type VARCHAR(50) NOT NULL,
    message VARCHAR(500) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
)");
$totp_col = @mysqli_query($conn, "SHOW COLUMNS FROM users LIKE 'totp_secret'");
if ($totp_col && mysqli_num_rows($totp_col) === 0) {
    @mysqli_query($conn, "ALTER TABLE users ADD COLUMN totp_secret VARCHAR(64) DEFAULT NULL AFTER password_hash");
}
// Due date for automated debt monitoring
$due_date_col = @mysqli_query($conn, "SHOW COLUMNS FROM loans LIKE 'due_date'");
if ($due_date_col && mysqli_num_rows($due_date_col) === 0) {
    @mysqli_query($conn, "ALTER TABLE loans ADD COLUMN due_date DATE DEFAULT NULL COMMENT 'Expected maturity' AFTER status");
    @mysqli_query($conn, "UPDATE loans SET due_date = DATE_ADD(DATE(created_at), INTERVAL term MONTH) WHERE due_date IS NULL AND term > 0");
}
