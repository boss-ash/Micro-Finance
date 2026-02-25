<?php
$page_title = 'Reports';
$current_page = 'reports';
require_once 'db_connect.php';
require_once 'includes/helpers.php';

$loans_by_status = mysqli_query($conn, "
    SELECT status, COUNT(*) AS cnt, COALESCE(SUM(balance), 0) AS total_balance
    FROM loans
    GROUP BY status
");

$recent_collections = mysqli_query($conn, "
    SELECT p.amount_paid, p.payment_date, c.name AS client_name
    FROM payments p
    JOIN loans l ON p.loan_id = l.id
    JOIN clients c ON l.client_id = c.id
    ORDER BY p.payment_date DESC, p.id DESC
    LIMIT 20
");

$income_all = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COALESCE(SUM(amount_paid), 0) AS total FROM payments"));
$total_income = (float) ($income_all['total'] ?? 0);
$outstanding_row = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COALESCE(SUM(balance), 0) AS total FROM loans WHERE status = 'active'"));
$total_outstanding = (float) ($outstanding_row['total'] ?? 0);
$interest_row = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COALESCE(SUM(principal * interest_rate / 100), 0) AS total FROM loans"));
$total_interest = (float) ($interest_row['total'] ?? 0);
include 'includes/header.php';
?>

<div class="page-head d-flex flex-wrap justify-content-between align-items-center gap-2">
    <div>
        <h1>Reports</h1>
        <p class="breadcrumb-text">Income, outstanding balance, and collections</p>
    </div>
    <button type="button" class="btn btn-outline-primary no-print" onclick="window.print();"><i class="bi bi-printer me-1"></i>Print</button>
</div>
<style>@media print { .no-print { display: none !important; } }</style>

<div class="row g-4 mb-4">
    <div class="col-md-4">
        <div class="card stat-card bg-white">
            <div class="card-body d-flex align-items-center">
                <div class="stat-icon bg-success bg-opacity-10 text-success me-3">
                    <i class="bi bi-cash-coin"></i>
                </div>
                <div>
                    <div class="stat-label">Income (collections received)</div>
                    <div class="stat-value text-success">&#8369;<?php echo number_format($total_income, 2); ?></div>
                    <div class="small text-muted">Total payments received (all time)</div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card stat-card bg-white">
            <div class="card-body d-flex align-items-center">
                <div class="stat-icon bg-warning bg-opacity-10 text-warning me-3">
                    <i class="bi bi-bank"></i>
                </div>
                <div>
                    <div class="stat-label">Outstanding (unpaid)</div>
                    <div class="stat-value text-warning">&#8369;<?php echo number_format($total_outstanding, 2); ?></div>
                    <div class="small text-muted">Balance not yet paid by clients</div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card stat-card bg-white">
            <div class="card-body d-flex align-items-center">
                <div class="stat-icon bg-primary bg-opacity-10 text-primary me-3">
                    <i class="bi bi-percent"></i>
                </div>
                <div>
                    <div class="stat-label">Total interest (from your rates)</div>
                    <div class="stat-value text-primary">&#8369;<?php echo number_format($total_interest, 2); ?></div>
                    <div class="small text-muted">Interest added on all loans (your earnings from rates)</div>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="card mb-4">
    <div class="card-header"><i class="bi bi-pie-chart me-2"></i>Loans by Status</div>
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-modern mb-0">
                <thead>
                    <tr>
                        <th>Status</th>
                        <th>Count</th>
                        <th>Total Balance</th>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    if ($loans_by_status && mysqli_num_rows($loans_by_status) > 0) {
                        while ($r = mysqli_fetch_assoc($loans_by_status)) {
                            $sc = $r['status'] === 'active' ? 'success' : ($r['status'] === 'paid' ? 'secondary' : 'danger');
                            echo '<tr>';
                            echo '<td><span class="badge bg-' . $sc . '">' . ucfirst($r['status']) . '</span></td>';
                            echo '<td>' . (int) $r['cnt'] . '</td>';
                            echo '<td>&#8369;' . number_format($r['total_balance'], 2) . '</td>';
                            echo '</tr>';
                        }
                    } else {
                        echo '<tr><td colspan="3" class="text-muted">No loan data</td></tr>';
                    }
                    ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<style>.recent-collections-scroll { max-height: 320px; overflow-y: auto; }</style>
<div class="card">
    <div class="card-header"><i class="bi bi-clock-history me-2"></i>Recent Collections</div>
    <div class="card-body p-0">
        <div class="table-responsive recent-collections-scroll">
            <table class="table table-modern table-hover mb-0">
                <thead>
                    <tr>
                        <th>Client</th>
                        <th>Amount</th>
                        <th>Date</th>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    if ($recent_collections && mysqli_num_rows($recent_collections) > 0) {
                        while ($row = mysqli_fetch_assoc($recent_collections)) {
                            echo '<tr>';
                            echo '<td>' . htmlspecialchars($row['client_name']) . '</td>';
                            echo '<td><strong class="text-success">&#8369;' . number_format($row['amount_paid'], 2) . '</strong></td>';
                            echo '<td>' . format_date($row['payment_date']) . '</td>';
                            echo '</tr>';
                        }
                    } else {
                        echo '<tr><td colspan="3"><div class="empty-state py-3"><i class="bi bi-wallet2"></i><div>No collections yet</div></div></td></tr>';
                    }
                    ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>
