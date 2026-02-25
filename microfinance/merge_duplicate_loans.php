<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}
require_once 'db_connect.php';

$merged = 0;
$clients_with_multi = mysqli_query($conn, "
    SELECT client_id, COUNT(*) AS cnt, MIN(id) AS keep_id,
           SUM(principal) AS total_principal, SUM(balance) AS total_balance
    FROM loans
    WHERE status = 'active'
    GROUP BY client_id
    HAVING COUNT(*) > 1
");

if ($clients_with_multi) {
    while ($row = mysqli_fetch_assoc($clients_with_multi)) {
        $keep_id = (int) $row['keep_id'];
        $client_id = (int) $row['client_id'];
        $total_principal = (float) $row['total_principal'];
        $total_balance = (float) $row['total_balance'];

        $other_ids = [];
        $r2 = mysqli_query($conn, "SELECT id FROM loans WHERE client_id = $client_id AND status = 'active' AND id != $keep_id");
        while ($o = mysqli_fetch_assoc($r2)) $other_ids[] = (int) $o['id'];
        if (empty($other_ids)) continue;

        mysqli_begin_transaction($conn);
        $ok = true;

        if (!mysqli_query($conn, "UPDATE loans SET principal = $total_principal, balance = $total_balance WHERE id = $keep_id")) $ok = false;
        foreach ($other_ids as $oid) {
            if (!mysqli_query($conn, "UPDATE payments SET loan_id = $keep_id WHERE loan_id = $oid")) $ok = false;
            if (!mysqli_query($conn, "DELETE FROM loans WHERE id = $oid")) $ok = false;
        }

        if ($ok) {
            mysqli_commit($conn);
            $merged++;
        } else {
            mysqli_rollback($conn);
        }
    }
}

header('Location: loans.php?merged=' . $merged);
exit;
