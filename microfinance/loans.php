<?php
$page_title = 'Loans';
$current_page = 'loans';
require_once 'db_connect.php';
require_once 'includes/helpers.php';

function calculate_loan_interest_balance($principal, $interest_rate, $term_months) {
    $interest = $principal * ($interest_rate / 100);
    $total = $principal + $interest;
    return [
        'interest' => $interest,
        'total'    => $total,
        'balance'  => $total
    ];
}

$message = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['create_loan'])) {
    $client_id = (int) ($_POST['client_id'] ?? 0);
    $principal = (float) ($_POST['principal'] ?? 0);
    $interest_rate = (float) ($_POST['interest_rate'] ?? 0);
    $term = (int) ($_POST['term'] ?? 0);

    if ($client_id > 0 && $principal > 0 && $term > 0) {
        $calc = calculate_loan_interest_balance($principal, $interest_rate, $term);
        $add_to_balance = $calc['total']; // principal + interest for this tranche

        $existing = mysqli_query($conn, "SELECT id, principal, balance FROM loans WHERE client_id = $client_id AND status = 'active' LIMIT 1");
        if ($existing && mysqli_num_rows($existing) > 0) {
            $row = mysqli_fetch_assoc($existing);
            $loan_id = (int) $row['id'];
            $new_principal = (float) $row['principal'] + $principal;
            $new_balance = (float) $row['balance'] + $add_to_balance;
            $upd = "UPDATE loans SET principal = $new_principal, balance = $new_balance, interest_rate = $interest_rate, term = $term WHERE id = $loan_id";
            if (mysqli_query($conn, $upd)) {
                $cr = mysqli_query($conn, "SELECT name FROM clients WHERE id = $client_id");
                $cname = ($cr && $crow = mysqli_fetch_assoc($cr)) ? $crow['name'] : 'Client #' . $client_id;
                log_activity($conn, 'loan_added', 'Loan amount added: ' . $cname . ' — ' . number_format($add_to_balance, 2));
                $message = '<div class="alert alert-success alert-dismissible fade show"><i class="bi bi-check-circle me-2"></i>Amount added to balance. New balance: &#8369;' . number_format($new_balance, 2) . ' <button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>';
            } else {
                $message = '<div class="alert alert-danger"><i class="bi bi-exclamation-triangle me-2"></i>' . mysqli_error($conn) . '</div>';
            }
        } else {
            $balance = $calc['balance'];
            $status = 'active';
            $due_val = $term > 0 ? "DATE_ADD(CURDATE(), INTERVAL $term MONTH)" : "NULL";
            $sql = "INSERT INTO loans (client_id, principal, interest_rate, term, balance, status, due_date) 
                    VALUES ($client_id, $principal, $interest_rate, $term, $balance, '$status', $due_val)";
            if (mysqli_query($conn, $sql)) {
                $cr = mysqli_query($conn, "SELECT name FROM clients WHERE id = $client_id");
                $cname = ($cr && $crow = mysqli_fetch_assoc($cr)) ? $crow['name'] : 'Client #' . $client_id;
                log_activity($conn, 'loan_created', 'Loan created: ' . $cname . ' — ' . number_format($balance, 2));
                $message = '<div class="alert alert-success alert-dismissible fade show"><i class="bi bi-check-circle me-2"></i>Loan created. Total balance: &#8369;' . number_format($balance, 2) . ' <button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>';
            } else {
                $message = '<div class="alert alert-danger"><i class="bi bi-exclamation-triangle me-2"></i>' . mysqli_error($conn) . '</div>';
            }
        }
    } else {
        $message = '<div class="alert alert-warning"><i class="bi bi-info-circle me-2"></i>Please fill client, principal, and term.</div>';
    }
}

$clients_result = mysqli_query($conn, "SELECT id, name FROM clients WHERE COALESCE(archived, 0) = 0 ORDER BY name");
$loans_result = mysqli_query($conn, "
    SELECT l.client_id, c.name AS client_name,
           SUM(l.principal) AS principal, SUM(l.balance) AS balance,
           MAX(l.interest_rate) AS interest_rate, MAX(l.term) AS term,
           MIN(l.id) AS loan_id,
           MIN(l.due_date) AS due_date,
           CASE WHEN MAX(l.status = 'active') THEN 'active'
                WHEN MAX(l.status = 'defaulted') THEN 'defaulted'
                ELSE 'paid' END AS status
    FROM loans l
    LEFT JOIN clients c ON c.id = l.client_id
    GROUP BY l.client_id, c.name
    ORDER BY c.name
");
include 'includes/header.php';
?>

<style>
    .loan-form-card .card-header { font-size: 1rem; }
    .loan-form-card .form-label { font-size: 0.875rem; margin-bottom: 0.35rem; }
    .loan-form-card .form-control, .loan-form-card .form-select { font-size: 0.9375rem; }
    .loan-preview-box {
        background: var(--mf-accent-soft);
        border: 1px solid transparent;
        border-radius: 12px;
        padding: 1rem 1.25rem;
        margin-bottom: 1.25rem;
    }
    [data-theme="dark"] .loan-preview-box {
        background: rgba(14, 165, 233, 0.12);
        border-color: rgba(14, 165, 233, 0.25);
    }
    .loan-preview-box .preview-title { font-size: 0.75rem; font-weight: 600; text-transform: uppercase; letter-spacing: 0.04em; color: var(--mf-muted); margin-bottom: 0.75rem; }
    .loan-preview-box .preview-row { display: flex; justify-content: space-between; align-items: center; padding: 0.35rem 0; font-size: 0.9rem; }
    .loan-preview-box .preview-row.total { font-size: 1.05rem; font-weight: 700; color: var(--mf-accent); margin-top: 0.5rem; padding-top: 0.75rem; border-top: 1px solid var(--mf-border); }
    .loan-preview-box .preview-per-month { margin-top: 0.5rem; padding-top: 0.5rem; font-size: 0.9rem; display: flex; justify-content: space-between; align-items: center; }
    .loan-preview-box .preview-by-month { margin-top: 0.5rem; font-size: 0.8rem; color: var(--mf-muted); max-height: 8rem; overflow-y: auto; }
    .loan-preview-box .preview-by-month .month-row { display: flex; justify-content: space-between; padding: 0.2rem 0; }
    .loan-preview-box .preview-note { font-size: 0.75rem; color: var(--mf-muted); margin-top: 0.5rem; }
    .loan-list-card .card-header { font-size: 1rem; }
    [data-theme="dark"] .loan-form-card .input-group-text { background: var(--mf-border); color: var(--mf-text); border-color: var(--mf-border); }
</style>

<div class="page-head">
    <h1>Loans</h1>
    <p class="breadcrumb-text">One balance per client — add loan (+), payment (-)</p>
</div>

<?php
$has_dupes = mysqli_fetch_assoc(mysqli_query($conn, "SELECT 1 FROM (SELECT client_id FROM loans WHERE status = 'active' GROUP BY client_id HAVING COUNT(*) > 1) t LIMIT 1"));
if ($has_dupes) {
    echo '<div class="alert alert-info alert-dismissible fade show"><i class="bi bi-info-circle me-2"></i>Some clients have multiple loan records. <a href="merge_duplicate_loans.php" class="alert-link">Merge into one balance per client</a>. <button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>';
}
if (isset($_GET['merged']) && (int)$_GET['merged'] > 0) {
    echo '<div class="alert alert-success alert-dismissible fade show"><i class="bi bi-check-circle me-2"></i>Merged ' . (int)$_GET['merged'] . ' client(s) — one balance each. <button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>';
}
echo $message;
?>

<div class="row g-4">
    <div class="col-lg-4">
        <div class="card loan-form-card">
            <div class="card-header d-flex align-items-center gap-2">
                <span class="rounded-2 p-2 bg-success bg-opacity-10 text-success"><i class="bi bi-plus-lg"></i></span>
                <span>New Loan</span>
            </div>
            <div class="card-body">
                <form method="post" action="" id="loanForm">
                    <label class="form-label">Borrower</label>
                    <select name="client_id" class="form-select mb-3" required>
                        <option value="">Select client...</option>
                        <?php
                        if ($clients_result) {
                            while ($c = mysqli_fetch_assoc($clients_result)) {
                                echo '<option value="' . (int)$c['id'] . '">' . htmlspecialchars($c['name']) . '</option>';
                            }
                        }
                        ?>
                    </select>

                    <div class="row g-2 mb-3">
                        <div class="col-7">
                            <label class="form-label">Principal</label>
                            <div class="input-group">
                                <span class="input-group-text">₱</span>
                                <input type="number" name="principal" id="principal" class="form-control" step="0.01" min="0.01" placeholder="0.00" required>
                            </div>
                        </div>
                        <div class="col-5">
                            <label class="form-label">Rate %</label>
                            <input type="number" name="interest_rate" id="interest_rate" class="form-control" step="0.01" min="0" value="0" placeholder="0">
                        </div>
                    </div>

                    <label class="form-label">Term (months)</label>
                    <input type="number" name="term" id="term" class="form-control mb-3" min="1" placeholder="12" required>

                    <div class="loan-preview-box" id="loanPreview">
                        <div class="preview-title">Summary</div>
                        <div class="preview-row">
                            <span>Principal</span>
                            <span id="previewPrincipal">₱0.00</span>
                        </div>
                        <div class="preview-row">
                            <span>Interest (flat)</span>
                            <span id="previewInterest">₱0.00</span>
                        </div>
                        <div class="preview-row total">
                            <span>Total to pay</span>
                            <span id="previewTotal">₱0.00</span>
                        </div>
                        <div class="preview-per-month" id="previewPerMonth" style="display: none;">
                            <span>Per month (<span id="previewTermNum">0</span> months)</span>
                            <strong id="previewPerMonthAmount">₱0.00</strong>
                        </div>
                        <div class="preview-by-month" id="previewByMonth"></div>
                        <div class="preview-note">Term is for record only.</div>
                    </div>

                    <button type="submit" name="create_loan" class="btn btn-success w-100 py-2 fw-semibold">
                        <i class="bi bi-check2-circle me-2"></i>Create Loan
                    </button>
                </form>
            </div>
        </div>
    </div>
    <div class="col-lg-8">
        <div class="card loan-list-card">
            <div class="card-header d-flex align-items-center gap-2">
                <span class="rounded-2 p-2 bg-primary bg-opacity-10 text-primary"><i class="bi bi-list-ul"></i></span>
                <span>All Loans</span>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-modern table-hover mb-0">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Client</th>
                                <th>Principal</th>
                                <th>Rate</th>
                                <th>Term</th>
                                <th>Due date</th>
                                <th>Balance</th>
                                <th>Status</th>
                                <th class="text-end">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            if ($loans_result && mysqli_num_rows($loans_result) > 0) {
                                while ($row = mysqli_fetch_assoc($loans_result)) {
                                    $client_id = (int) $row['client_id'];
                                    $loan_id = (int) $row['loan_id'];
                                    echo '<tr>';
                                    echo '<td><span class="text-muted">' . $loan_id . '</span></td>';
                                    echo '<td><strong class="client-list-name">' . htmlspecialchars($row['client_name'] ?? '') . '</strong></td>';
                                    echo '<td>&#8369;' . number_format((float)$row['principal'], 2) . '</td>';
                                    echo '<td>' . number_format((float)($row['interest_rate'] ?? 0), 1) . '%</td>';
                                    echo '<td>' . (int)($row['term'] ?? 0) . ' mo</td>';
                                    $due = !empty($row['due_date']) ? format_date($row['due_date']) : '—';
                                    $is_overdue = (!empty($row['due_date']) && $row['status'] === 'active' && $row['due_date'] < date('Y-m-d'));
                                    echo '<td class="' . ($is_overdue ? 'text-danger fw-semibold' : '') . '">' . $due . '</td>';
                                    echo '<td>&#8369;' . number_format((float)$row['balance'], 2) . '</td>';
                                    $st = $row['status'] ?? 'paid';
                                    $st_class = $st === 'active' ? 'success' : ($st === 'paid' ? 'secondary' : 'danger');
                                    echo '<td><span class="badge bg-' . $st_class . '">' . ucfirst($st) . '</span></td>';
                                    echo '<td class="text-end"><a href="loan_detail.php?client_id=' . $client_id . '" class="btn btn-sm btn-outline-primary"><i class="bi bi-eye me-1"></i>View</a></td>';
                                    echo '</tr>';
                                }
                            } else {
                                echo '<tr><td colspan="9"><div class="empty-state"><i class="bi bi-cash-stack"></i><div>No loans yet</div><div class="small">Create a loan using the form on the left</div></div></td></tr>';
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
    var principal = document.getElementById('principal');
    var rate = document.getElementById('interest_rate');
    var term = document.getElementById('term');
    var peso = '\u20B1';
    function updatePreview() {
        var p = parseFloat(principal?.value) || 0;
        var r = parseFloat(rate?.value) || 0;
        var t = parseInt(term?.value, 10) || 0;
        var interest = p * (r / 100);
        var total = p + interest;
        document.getElementById('previewPrincipal').textContent = peso + p.toFixed(2);
        document.getElementById('previewInterest').textContent = peso + interest.toFixed(2);
        document.getElementById('previewTotal').textContent = peso + total.toFixed(2);
        var perMonthEl = document.getElementById('previewPerMonth');
        var termNumEl = document.getElementById('previewTermNum');
        var perMonthAmountEl = document.getElementById('previewPerMonthAmount');
        var byMonthEl = document.getElementById('previewByMonth');
        if (t > 0 && total > 0) {
            var perMonth = total / t;
            perMonthEl.style.display = 'flex';
            termNumEl.textContent = t;
            perMonthAmountEl.textContent = peso + perMonth.toFixed(2);
            byMonthEl.innerHTML = '';
            var monthNames = ['Month 1', 'Month 2', 'Month 3', 'Month 4', 'Month 5', 'Month 6', 'Month 7', 'Month 8', 'Month 9', 'Month 10', 'Month 11', 'Month 12'];
            for (var i = 0; i < t; i++) {
                var amt = (i === t - 1) ? (total - perMonth * (t - 1)) : perMonth;
                var row = document.createElement('div');
                row.className = 'month-row';
                row.innerHTML = '<span>' + (monthNames[i] || 'Month ' + (i + 1)) + '</span><span>' + peso + amt.toFixed(2) + '</span>';
                byMonthEl.appendChild(row);
            }
        } else {
            perMonthEl.style.display = 'none';
            byMonthEl.innerHTML = '';
        }
    }
    [principal, rate, term].forEach(function(el) {
        if (el) el.addEventListener('input', updatePreview);
    });
    updatePreview();
})();
</script>

<?php include 'includes/footer.php'; ?>
