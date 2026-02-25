<?php
$page_title = 'Loan Detail';
$current_page = 'loans';
require_once 'db_connect.php';
require_once 'includes/helpers.php';

$loan_id = isset($_GET['id']) ? (int) $_GET['id'] : 0;
$client_id = isset($_GET['client_id']) ? (int) $_GET['client_id'] : 0;
$message = '';
$by_client = $client_id > 0;

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['mark_defaulted']) && isset($_POST['loan_id'])) {
    $pid = (int) $_POST['loan_id'];
    $st = mysqli_prepare($conn, "UPDATE loans SET status = 'defaulted' WHERE id = ? AND status = 'active'");
    mysqli_stmt_bind_param($st, 'i', $pid);
    if (mysqli_stmt_execute($st) && mysqli_affected_rows($conn) > 0) {
        $r = mysqli_query($conn, "SELECT l.client_id, c.name FROM loans l LEFT JOIN clients c ON c.id = l.client_id WHERE l.id = $pid");
        $row = $r && mysqli_num_rows($r) > 0 ? mysqli_fetch_assoc($r) : null;
        $client_id_redirect = $row ? (int) $row['client_id'] : 0;
        $cname = $row && !empty($row['name']) ? $row['name'] : 'Loan #' . $pid;
        log_activity($conn, 'loan_defaulted', 'Loan marked defaulted: ' . $cname);
        header('Location: loan_detail.php?' . ($client_id_redirect ? "client_id=$client_id_redirect" : "id=$pid"));
        exit;
    }
    mysqli_stmt_close($st);
}

if ($loan_id <= 0 && $client_id <= 0) {
    header('Location: loans.php');
    exit;
}

if ($by_client) {
    $c = mysqli_query($conn, "SELECT id, name FROM clients WHERE id = $client_id");
    $client = $c && mysqli_num_rows($c) > 0 ? mysqli_fetch_assoc($c) : null;
    if (!$client) {
        header('Location: loans.php');
        exit;
    }
    $loans_for_client = mysqli_query($conn, "SELECT id, principal, balance, interest_rate, term, status, due_date FROM loans WHERE client_id = $client_id ORDER BY id");
    $total_principal = 0;
    $total_balance = 0;
    $loan_ids = [];
    $status = 'paid';
    $earliest_due = null;
    while ($l = $loans_for_client ? mysqli_fetch_assoc($loans_for_client) : null) {
        if (!$l) break;
        $loan_ids[] = (int) $l['id'];
        $total_principal += (float) $l['principal'];
        $total_balance += (float) $l['balance'];
        if ($l['status'] === 'active') $status = 'active';
        elseif ($l['status'] === 'defaulted') $status = 'defaulted';
        if (!empty($l['due_date']) && ($earliest_due === null || $l['due_date'] < $earliest_due)) $earliest_due = $l['due_date'];
    }
    $loan_ids_str = implode(',', array_map('intval', $loan_ids));
    $payments_result = $loan_ids_str ? mysqli_query($conn, "SELECT p.* FROM payments p WHERE p.loan_id IN ($loan_ids_str) ORDER BY p.payment_date DESC, p.id DESC") : null;
    $loan = [
        'id' => $loan_ids[0] ?? 0,
        'client_id' => $client_id,
        'client_name' => $client['name'],
        'principal' => $total_principal,
        'balance' => $total_balance,
        'interest_rate' => 0,
        'term' => 0,
        'status' => $status,
        'due_date' => $earliest_due,
        'created_at' => null
    ];
    $principal = $total_principal;
    $rate = 0;
    $term_months = 0;
    $total_due = $total_principal;
    $per_month = 0;
} else {
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['mark_defaulted'])) {
        $st = mysqli_prepare($conn, "UPDATE loans SET status = 'defaulted' WHERE id = ? AND status = 'active'");
        mysqli_stmt_bind_param($st, 'i', $loan_id);
        if (mysqli_stmt_execute($st) && mysqli_affected_rows($conn) > 0) {
            $message = '<div class="alert alert-success alert-dismissible fade show"><i class="bi bi-check-circle me-2"></i>Loan marked as defaulted. <button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>';
        }
        mysqli_stmt_close($st);
    }

    $st = mysqli_prepare($conn, "
        SELECT l.*, c.name AS client_name, c.address AS client_address, c.contact AS client_contact
        FROM loans l
        LEFT JOIN clients c ON l.client_id = c.id
        WHERE l.id = ?
    ");
    mysqli_stmt_bind_param($st, 'i', $loan_id);
    mysqli_stmt_execute($st);
    $loan = mysqli_stmt_get_result($st)->fetch_assoc();
    mysqli_stmt_close($st);

    if (!$loan) {
        header('Location: loans.php');
        exit;
    }

    $principal = (float) $loan['principal'];
    $rate = (float) $loan['interest_rate'];
    $term_months = (int) $loan['term'];
    $interest = $principal * ($rate / 100);
    $total_due = $principal + $interest;
    $per_month = $term_months > 0 ? $total_due / $term_months : 0;
    $payments_result = null;
    $ps = mysqli_prepare($conn, "SELECT p.* FROM payments p WHERE p.loan_id = ? ORDER BY p.payment_date DESC, p.id DESC");
    mysqli_stmt_bind_param($ps, 'i', $loan_id);
    mysqli_stmt_execute($ps);
    $payments_result = mysqli_stmt_get_result($ps);
    mysqli_stmt_close($ps);
}

include 'includes/header.php';
?>

<div class="page-head d-flex flex-wrap justify-content-between align-items-center gap-2">
    <div>
        <h1><?php echo $by_client ? htmlspecialchars($loan['client_name']) : 'Loan #' . (int) $loan['id']; ?></h1>
        <p class="breadcrumb-text"><?php echo htmlspecialchars($loan['client_name']); ?> — <?php echo ucfirst($loan['status']); ?></p>
    </div>
    <a href="loans.php" class="btn btn-outline-primary"><i class="bi bi-arrow-left me-1"></i> Back to Loans</a>
</div>

<?php echo $message; ?>

<div class="row">
    <div class="col-lg-5 mb-4">
        <div class="card">
            <div class="card-header"><i class="bi bi-info-circle me-2"></i><?php echo $by_client ? 'Balance (one per client)' : 'Loan Info'; ?></div>
            <div class="card-body">
                <table class="table table-borderless mb-0">
                    <tr><td class="text-muted">Client</td><td><strong class="client-list-name"><?php echo htmlspecialchars($loan['client_name']); ?></strong></td></tr>
                    <tr><td class="text-muted">Principal (total)</td><td>&#8369;<?php echo number_format($principal, 2); ?></td></tr>
                    <?php if (!$by_client && $term_months > 0) { ?>
                    <tr><td class="text-muted">Interest Rate</td><td><?php echo number_format($rate, 1); ?>%</td></tr>
                    <tr><td class="text-muted">Term</td><td><?php echo $term_months; ?> months</td></tr>
                    <tr><td class="text-muted">Total to pay</td><td><strong>&#8369;<?php echo number_format($total_due, 2); ?></strong></td></tr>
                    <tr><td class="text-muted">Per month</td><td>&#8369;<?php echo number_format($per_month, 2); ?></td></tr>
                    <?php } ?>
<tr><td class="text-muted">Balance</td><td><strong class="text-primary">&#8369;<?php echo number_format((float) $loan['balance'], 2); ?></strong></td></tr>
                                    <?php if (!empty($loan['due_date'])) {
                                        $is_overdue = ($loan['status'] === 'active' && $loan['due_date'] < date('Y-m-d'));
                                    ?><tr><td class="text-muted">Due date</td><td class="<?php echo $is_overdue ? 'text-danger fw-semibold' : ''; ?>"><?php echo format_date($loan['due_date']); ?></td></tr><?php } ?>
                                    <tr><td class="text-muted">Status</td>
                        <td><span class="badge bg-<?php echo $loan['status'] === 'active' ? 'success' : ($loan['status'] === 'paid' ? 'secondary' : 'danger'); ?>"><?php echo ucfirst($loan['status']); ?></span></td>
                    </tr>
                    <?php if (!empty($loan['created_at'])) { ?>
                    <tr><td class="text-muted">Created</td><td><?php echo format_date($loan['created_at']); ?></td></tr>
                    <?php } ?>
                </table>
                <?php if (!$by_client && $loan['status'] === 'active') { ?>
                    <form method="post" class="mt-3" onsubmit="return confirm('Mark this loan as defaulted?');">
                        <button type="submit" name="mark_defaulted" class="btn btn-outline-danger btn-sm"><i class="bi bi-exclamation-triangle me-1"></i> Mark as Defaulted</button>
                    </form>
                <?php } ?>
                <?php if ($by_client && $loan['status'] === 'active') {
                    $loan_ids_arr = mysqli_query($conn, "SELECT id FROM loans WHERE client_id = $client_id AND status = 'active'");
                    $first_id = null;
                    if ($loan_ids_arr && $r = mysqli_fetch_assoc($loan_ids_arr)) $first_id = (int) $r['id'];
                    if ($first_id) {
                ?>
                    <form method="post" class="mt-3" onsubmit="return confirm('Mark as defaulted?');">
                        <input type="hidden" name="loan_id" value="<?php echo $first_id; ?>">
                        <button type="submit" name="mark_defaulted" class="btn btn-outline-danger btn-sm"><i class="bi bi-exclamation-triangle me-1"></i> Mark as Defaulted</button>
                    </form>
                <?php }
                } ?>
            </div>
        </div>
    </div>
    <div class="col-lg-7">
        <div class="card">
            <div class="card-header"><i class="bi bi-wallet2 me-2"></i>Payment History</div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-modern table-hover mb-0">
                        <thead>
                            <tr>
                                <th>#</th>
                                <th>Amount</th>
                                <th>Date</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            if ($payments_result && mysqli_num_rows($payments_result) > 0) {
                                while ($p = mysqli_fetch_assoc($payments_result)) {
                                    echo '<tr>';
                                    echo '<td><span class="text-muted">' . (int) $p['id'] . '</span></td>';
                                    echo '<td><strong class="text-success">&#8369;' . number_format($p['amount_paid'], 2) . '</strong></td>';
                                    echo '<td>' . format_date($p['payment_date']) . '</td>';
                                    echo '</tr>';
                                }
                            } else {
                                echo '<tr><td colspan="3"><div class="empty-state py-3"><i class="bi bi-wallet2"></i><div>No payments yet</div></div></td></tr>';
                            }
                            ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>
