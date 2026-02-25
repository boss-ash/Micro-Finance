<?php
$page_title = 'Payments (OLRT)';
$current_page = 'payments';
require_once 'db_connect.php';
require_once 'includes/helpers.php';

$message = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['post_payment'])) {
    $loan_id = (int) ($_POST['loan_id'] ?? 0);
    $amount_paid = (float) ($_POST['amount_paid'] ?? 0);
    $payment_date = $_POST['payment_date'] ?? date('Y-m-d');

    if ($loan_id > 0 && $amount_paid > 0) {
        mysqli_begin_transaction($conn);
        $ok = true;

        $row = null;
        $st = mysqli_prepare($conn, "SELECT id, balance, status FROM loans WHERE id = ? FOR UPDATE");
        mysqli_stmt_bind_param($st, 'i', $loan_id);
        mysqli_stmt_execute($st);
        $r = mysqli_stmt_get_result($st);
        if ($r && mysqli_num_rows($r) > 0) {
            $row = mysqli_fetch_assoc($r);
        } else {
            $ok = false;
        }
        if (isset($st)) mysqli_stmt_close($st);

        if ($ok && $row) {
            $balance = (float) $row['balance'];
            if ($row['status'] !== 'active') {
                $ok = false;
                $message = '<div class="alert alert-warning"><i class="bi bi-info-circle me-2"></i>This loan is not active. Cannot accept payment.</div>';
            } elseif ($amount_paid > $balance) {
                $ok = false;
                $message = '<div class="alert alert-warning"><i class="bi bi-info-circle me-2"></i>Amount exceeds balance (' . number_format($balance, 2) . ').</div>';
            } else {
                $new_balance = $balance - $amount_paid;
                $status = $new_balance <= 0 ? 'paid' : 'active';
                $upd = mysqli_prepare($conn, "UPDATE loans SET balance = ?, status = ? WHERE id = ?");
                mysqli_stmt_bind_param($upd, 'dsi', $new_balance, $status, $loan_id);
                if (!mysqli_stmt_execute($upd)) $ok = false;
                mysqli_stmt_close($upd);
                if ($ok) {
                    $ins = mysqli_prepare($conn, "INSERT INTO payments (loan_id, amount_paid, payment_date) VALUES (?, ?, ?)");
                    mysqli_stmt_bind_param($ins, 'ids', $loan_id, $amount_paid, $payment_date);
                    if (!mysqli_stmt_execute($ins)) $ok = false;
                    mysqli_stmt_close($ins);
                }
                if ($ok) {
                    $cr = mysqli_query($conn, "SELECT c.name FROM loans l JOIN clients c ON c.id = l.client_id WHERE l.id = $loan_id");
                    $cname = ($cr && $crow = mysqli_fetch_assoc($cr)) ? $crow['name'] : 'Loan #' . $loan_id;
                    log_activity($conn, 'payment_posted', 'Payment posted: ' . $cname . ' — ' . number_format($amount_paid, 2));
                }
            }
        } else {
            $ok = false;
            if ($message === '') $message = '<div class="alert alert-danger"><i class="bi bi-exclamation-triangle me-2"></i>Loan not found.</div>';
        }

        if ($ok) {
            mysqli_commit($conn);
            $message = '<div class="alert alert-success alert-dismissible fade show"><i class="bi bi-check-circle me-2"></i>Payment posted. Balance updated in real time. <button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>';
        } else {
            mysqli_rollback($conn);
            if ($message === '') $message = '<div class="alert alert-danger">Transaction failed.</div>';
        }
    } else {
        $message = '<div class="alert alert-warning"><i class="bi bi-info-circle me-2"></i>Select a loan and enter amount.</div>';
    }
}

$active_loans = mysqli_query($conn, "
    SELECT l.id, l.balance, l.principal, c.name AS client_name 
    FROM loans l 
    LEFT JOIN clients c ON l.client_id = c.id 
    WHERE l.status = 'active' AND l.balance > 0 
    ORDER BY c.name
");
$recent_payments = mysqli_query($conn, "
    SELECT p.*, c.name AS client_name 
    FROM payments p 
    JOIN loans l ON p.loan_id = l.id 
    JOIN clients c ON l.client_id = c.id 
    ORDER BY p.id DESC 
    LIMIT 15
");
include 'includes/header.php';
?>

<div class="page-head">
    <h1>Payments</h1>
    <p class="breadcrumb-text">Post payments — balance updates in real time (OLRT)</p>
</div>

<?php echo $message; ?>

<div class="row">
    <div class="col-lg-4 mb-4">
        <div class="card border-primary border-2">
            <div class="card-header bg-primary bg-opacity-10 text-primary">
                <i class="bi bi-wallet2 me-2"></i>Post Payment (OLRT)
            </div>
            <div class="card-body">
                <p class="small text-muted mb-3">Payment is applied instantly. Loan balance is updated in real time using a database transaction.</p>
                <form method="post" action="" id="paymentForm">
                    <div class="mb-3">
                        <label class="form-label">Select Client (balance)</label>
                        <select name="loan_id" id="loanSelect" class="form-select" required>
                            <option value="">Choose client...</option>
                            <?php
                            if ($active_loans) {
                                while ($ln = mysqli_fetch_assoc($active_loans)) {
                                    $bal = number_format($ln['balance'], 2);
                                    echo '<option value="' . (int)$ln['id'] . '" data-balance="' . $ln['balance'] . '">' . htmlspecialchars($ln['client_name']) . ' — ' . $bal . '</option>';
                                }
                            }
                            ?>
                        </select>
                        <div class="small text-muted mt-1" id="balanceHint">Balance shown in dropdown</div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Amount</label>
                        <input type="number" name="amount_paid" id="amountPaid" class="form-control" step="0.01" min="0.01" placeholder="0.00" required>
                        <button type="button" class="btn btn-sm btn-outline-primary mt-2" id="payFullBtn" style="display: none;">Pay full balance</button>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Payment Date</label>
                        <input type="date" name="payment_date" class="form-control" value="<?php echo date('Y-m-d'); ?>">
                    </div>
                    <button type="submit" name="post_payment" class="btn btn-primary w-100"><i class="bi bi-check2-circle me-1"></i> Post Payment</button>
                </form>
            </div>
        </div>
    </div>
    <div class="col-lg-8">
        <div class="card">
            <div class="card-header"><i class="bi bi-clock-history me-2"></i>Recent Payments</div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-modern table-hover mb-0">
                        <thead>
                            <tr>
                                <th>#</th>
                                <th>Client</th>
                                <th>Amount</th>
                                <th>Date</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            if ($recent_payments && mysqli_num_rows($recent_payments) > 0) {
                                while ($row = mysqli_fetch_assoc($recent_payments)) {
                                    echo '<tr>';
                                    echo '<td><span class="text-muted">' . (int)$row['id'] . '</span></td>';
                                    echo '<td>' . htmlspecialchars($row['client_name']) . '</td>';
                                    echo '<td><strong class="text-success">' . number_format($row['amount_paid'], 2) . '</strong></td>';
                                    echo '<td>' . format_date($row['payment_date']) . '</td>';
                                    echo '</tr>';
                                }
                            } else {
                                echo '<tr><td colspan="4"><div class="empty-state"><i class="bi bi-wallet2"></i><div>No payments yet</div><div class="small">Post a payment using the form</div></div></td></tr>';
                            }
                            ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
(function() {
    var sel = document.getElementById('loanSelect');
    var amount = document.getElementById('amountPaid');
    var hint = document.getElementById('balanceHint');
    var payFull = document.getElementById('payFullBtn');
    function updatePaymentUI() {
        var opt = sel?.options[sel.selectedIndex];
        if (!opt || !opt.value) {
            hint.textContent = 'Balance shown in dropdown';
            payFull.style.display = 'none';
            return;
        }
        var bal = parseFloat(opt.getAttribute('data-balance')) || 0;
        hint.textContent = 'Current balance: ' + bal.toFixed(2);
        payFull.style.display = bal > 0 ? 'inline-block' : 'none';
    }
    sel?.addEventListener('change', updatePaymentUI);
    payFull?.addEventListener('click', function() {
        var opt = sel?.options[sel.selectedIndex];
        if (opt) {
            var bal = parseFloat(opt.getAttribute('data-balance')) || 0;
            amount.value = bal.toFixed(2);
        }
    });
    updatePaymentUI();
})();
</script>

<?php include 'includes/footer.php'; ?>
