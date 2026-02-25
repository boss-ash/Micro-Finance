<?php
function format_date($d) {
    if (empty($d)) return '—';
    $t = strtotime($d);
    if (!$t) return $d;
    if (strlen(trim($d)) <= 10) return date('F j, Y', $t);
    return date('F j, Y g:i A', $t);
}

function log_activity($conn, $action_type, $message) {
    $action_type = mysqli_real_escape_string($conn, substr($action_type, 0, 50));
    $message = mysqli_real_escape_string($conn, substr($message, 0, 500));
    @mysqli_query($conn, "INSERT INTO activity_logs (action_type, message) VALUES ('$action_type', '$message')");
}
