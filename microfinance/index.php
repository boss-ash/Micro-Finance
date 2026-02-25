<?php
$page_title = 'Dashboard';
$current_page = 'index';
require_once 'db_connect.php';
require_once 'includes/helpers.php';

$total_clients = 0;
$total_active_loans = 0;
$total_collections = 0;
$overdue_count = 0;
$due_soon_count = 0;
$today = date('Y-m-d');
$due_soon_end = date('Y-m-d', strtotime('+7 days'));

$r1 = mysqli_query($conn, "SELECT COUNT(*) AS c FROM clients WHERE COALESCE(archived, 0) = 0");
if ($r1) { $row = mysqli_fetch_assoc($r1); $total_clients = $row['c']; }

$r2 = mysqli_query($conn, "SELECT COUNT(*) AS c FROM loans WHERE status = 'active'");
if ($r2) { $row = mysqli_fetch_assoc($r2); $total_active_loans = $row['c']; }

$r3 = mysqli_query($conn, "SELECT COALESCE(SUM(amount_paid), 0) AS total FROM payments");
if ($r3) { $row = mysqli_fetch_assoc($r3); $total_collections = $row['total']; }

$r4 = mysqli_query($conn, "SELECT COUNT(*) AS c FROM loans WHERE status = 'active' AND balance > 0 AND due_date IS NOT NULL AND due_date < '$today'");
if ($r4 && $row = mysqli_fetch_assoc($r4)) { $overdue_count = (int) $row['c']; }

$r5 = mysqli_query($conn, "SELECT COUNT(*) AS c FROM loans WHERE status = 'active' AND balance > 0 AND due_date IS NOT NULL AND due_date >= '$today' AND due_date <= '$due_soon_end'");
if ($r5 && $row = mysqli_fetch_assoc($r5)) { $due_soon_count = (int) $row['c']; }

$activity_logs = mysqli_query($conn, "SELECT action_type, message, created_at FROM activity_logs ORDER BY created_at DESC LIMIT 50");
include 'includes/header.php';
?>

<div class="page-head">
    <h1>Dashboard</h1>
    <p class="breadcrumb-text">Unified Micro-Finance Ledger — automated debt &amp; collection monitoring</p>
</div>

<div class="row g-4 mb-4">
    <div class="col-md-4">
        <div class="card stat-card bg-white">
            <div class="card-body d-flex align-items-center">
                <div class="stat-icon bg-primary bg-opacity-10 text-primary me-3">
                    <i class="bi bi-people"></i>
                </div>
                <div>
                    <div class="stat-label">Total Clients</div>
                    <div class="stat-value"><?php echo number_format($total_clients); ?></div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card stat-card bg-white">
            <div class="card-body d-flex align-items-center">
                <div class="stat-icon bg-success bg-opacity-10 text-success me-3">
                    <i class="bi bi-cash-stack"></i>
                </div>
                <div>
                    <div class="stat-label">Active Loans</div>
                    <div class="stat-value"><?php echo number_format($total_active_loans); ?></div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card stat-card bg-white">
            <div class="card-body d-flex align-items-center">
                <div class="stat-icon bg-info bg-opacity-10 text-info me-3">
                    <i class="bi bi-wallet2"></i>
                </div>
                <div>
                    <div class="stat-label">Total Collections</div>
                    <div class="stat-value">&#8369;<?php echo number_format($total_collections, 2); ?></div>
                </div>
            </div>
        </div>
    </div>
</div>
<?php if ($overdue_count > 0 || $due_soon_count > 0) { ?>
<div class="row g-4 mb-4">
    <div class="col-md-6">
        <div class="card stat-card bg-white border-danger border-opacity-25">
            <div class="card-body d-flex align-items-center">
                <div class="stat-icon bg-danger bg-opacity-10 text-danger me-3"><i class="bi bi-exclamation-triangle-fill"></i></div>
                <div class="flex-grow-1">
                    <div class="stat-label">Overdue loans</div>
                    <div class="stat-value text-danger"><?php echo $overdue_count; ?></div>
                </div>
                <a href="debt_monitoring.php" class="btn btn-sm btn-outline-danger">View</a>
            </div>
        </div>
    </div>
    <div class="col-md-6">
        <div class="card stat-card bg-white border-warning border-opacity-25">
            <div class="card-body d-flex align-items-center">
                <div class="stat-icon bg-warning bg-opacity-10 text-warning me-3"><i class="bi bi-calendar-event"></i></div>
                <div class="flex-grow-1">
                    <div class="stat-label">Due in 7 days</div>
                    <div class="stat-value text-warning"><?php echo $due_soon_count; ?></div>
                </div>
                <a href="debt_monitoring.php" class="btn btn-sm btn-outline-warning">View</a>
            </div>
        </div>
    </div>
</div>
<?php } ?>

<div class="card">
    <div class="card-header">Quick Actions</div>
    <div class="card-body">
        <div class="row g-3">
            <div class="col-md-4">
                <a href="clients.php" class="quick-action-card d-flex align-items-center">
                    <div class="rounded-3 bg-primary bg-opacity-10 p-3 me-3">
                        <i class="bi bi-person-plus text-primary fs-4"></i>
                    </div>
                    <div>
                        <strong>Add Client</strong>
                        <div class="small text-muted">Register new borrower</div>
                    </div>
                </a>
            </div>
            <div class="col-md-4">
                <a href="loans.php" class="quick-action-card d-flex align-items-center">
                    <div class="rounded-3 bg-success bg-opacity-10 p-3 me-3">
                        <i class="bi bi-cash-stack text-success fs-4"></i>
                    </div>
                    <div>
                        <strong>Create Loan</strong>
                        <div class="small text-muted">Issue new loan</div>
                    </div>
                </a>
            </div>
            <div class="col-md-4">
                <a href="payments.php" class="quick-action-card d-flex align-items-center">
                    <div class="rounded-3 bg-info bg-opacity-10 p-3 me-3">
                        <i class="bi bi-wallet2 text-info fs-4"></i>
                    </div>
                    <div>
                        <strong>Post Payment</strong>
                        <div class="small text-muted">Record payment (OLRT)</div>
                    </div>
                </a>
            </div>
            <div class="col-md-4">
                <a href="reports.php" class="quick-action-card d-flex align-items-center">
                    <div class="rounded-3 bg-secondary bg-opacity-10 p-3 me-3">
                        <i class="bi bi-graph-up text-secondary fs-4"></i>
                    </div>
                    <div>
                        <strong>Reports</strong>
                        <div class="small text-muted">Collections & summary</div>
                    </div>
                </a>
            </div>
            <div class="col-md-4">
                <a href="ledger.php" class="quick-action-card d-flex align-items-center">
                    <div class="rounded-3 bg-primary bg-opacity-10 p-3 me-3">
                        <i class="bi bi-journal-bookmark-fill text-primary fs-4"></i>
                    </div>
                    <div>
                        <strong>Unified Ledger</strong>
                        <div class="small text-muted">All transactions in one view</div>
                    </div>
                </a>
            </div>
            <div class="col-md-4">
                <a href="debt_monitoring.php" class="quick-action-card d-flex align-items-center">
                    <div class="rounded-3 bg-danger bg-opacity-10 p-3 me-3">
                        <i class="bi bi-exclamation-triangle text-danger fs-4"></i>
                    </div>
                    <div>
                        <strong>Debt Monitoring</strong>
                        <div class="small text-muted">Overdue & due soon</div>
                    </div>
                </a>
            </div>
            <div class="col-md-4">
                <a href="collection_monitoring.php" class="quick-action-card d-flex align-items-center">
                    <div class="rounded-3 bg-success bg-opacity-10 p-3 me-3">
                        <i class="bi bi-wallet2 text-success fs-4"></i>
                    </div>
                    <div>
                        <strong>Collection Monitoring</strong>
                        <div class="small text-muted">Efficiency & overdue for collection</div>
                    </div>
                </a>
            </div>
        </div>
    </div>
</div>

<div class="card">
    <div class="card-header d-flex align-items-center gap-2">
        <span class="rounded-2 p-2 bg-secondary bg-opacity-10 text-secondary"><i class="bi bi-journal-text"></i></span>
        <span>Activity Logs</span>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive" style="max-height: 360px; overflow-y: auto;">
            <table class="table table-modern table-hover mb-0">
                <thead>
                    <tr>
                        <th style="width: 140px;">Date & time</th>
                        <th style="width: 100px;">Action</th>
                        <th>Details</th>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    if ($activity_logs && mysqli_num_rows($activity_logs) > 0) {
                        while ($log = mysqli_fetch_assoc($activity_logs)) {
                            $type = $log['action_type'];
                            $badge = ($type === 'login') ? 'info' : (($type === 'logout') ? 'dark' : (($type === 'client_added' || $type === 'client_restored') ? 'success' : (($type === 'payment_posted' || $type === 'loan_created' || $type === 'loan_added') ? 'primary' : (($type === 'client_archived' || $type === 'loan_defaulted') ? 'warning' : 'secondary'))));
                            echo '<tr>';
                            echo '<td class="text-muted small">' . format_date($log['created_at']) . '</td>';
                            echo '<td><span class="badge bg-' . $badge . '">' . str_replace('_', ' ', ucfirst($type)) . '</span></td>';
                            echo '<td class="small">' . htmlspecialchars($log['message']) . '</td>';
                            echo '</tr>';
                        }
                    } else {
                        echo '<tr><td colspan="3"><div class="empty-state py-3"><i class="bi bi-journal-text"></i><div>No activity yet</div><div class="small">Actions will appear here</div></div></td></tr>';
                    }
                    ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>
