<?php
/**
 * Automated Collection Monitoring
 * Collection efficiency, overdue for collection, and collection summary (today, week, month).
 */
$page_title = 'Collection Monitoring';
$current_page = 'collection_monitoring';
require_once 'db_connect.php';
require_once 'includes/helpers.php';

$today = date('Y-m-d');
$week_start = date('Y-m-d', strtotime('monday this week'));
$month_start = date('Y-m-01');

// Overdue for collection (same as debt: active, balance > 0, due_date < today)
$overdue_for_collection = mysqli_query($conn, "
    SELECT l.id, l.client_id, l.balance, l.due_date, c.name AS client_name, c.contact
    FROM loans l
    LEFT JOIN clients c ON c.id = l.client_id
    WHERE l.status = 'active' AND l.balance > 0 AND l.due_date IS NOT NULL AND l.due_date < '$today'
    ORDER BY l.due_date ASC
");
$overdue_collection_total = 0;
$overdue_collection_count = 0;
if ($overdue_for_collection) {
    while ($r = mysqli_fetch_assoc($overdue_for_collection)) {
        $overdue_collection_total += (float) $r['balance'];
        $overdue_collection_count++;
    }
    mysqli_data_seek($overdue_for_collection, 0);
}

// Collections received: today, this week, this month
$col_today = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COALESCE(SUM(amount_paid), 0) AS total FROM payments WHERE payment_date = '$today'"));
$col_week  = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COALESCE(SUM(amount_paid), 0) AS total FROM payments WHERE payment_date >= '$week_start' AND payment_date <= '$today'"));
$col_month = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COALESCE(SUM(amount_paid), 0) AS total FROM payments WHERE payment_date >= '$month_start' AND payment_date <= '$today'"));

$collected_today  = (float) ($col_today['total'] ?? 0);
$collected_week   = (float) ($col_week['total'] ?? 0);
$collected_month  = (float) ($col_month['total'] ?? 0);

// Total expected (all-time disbursements) vs total collected
$total_disbursed = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COALESCE(SUM(principal + principal * interest_rate / 100), 0) AS total FROM loans"));
$total_collected = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COALESCE(SUM(amount_paid), 0) AS total FROM payments"));
$expected_total = (float) ($total_disbursed['total'] ?? 0);
$collected_all  = (float) ($total_collected['total'] ?? 0);
$collection_rate = $expected_total > 0 ? round(($collected_all / $expected_total) * 100, 1) : 0;

// Recent collections (last 15)
$recent_collections = mysqli_query($conn, "
    SELECT p.amount_paid, p.payment_date, c.name AS client_name
    FROM payments p
    JOIN loans l ON p.loan_id = l.id
    JOIN clients c ON l.client_id = c.id
    ORDER BY p.payment_date DESC, p.id DESC
    LIMIT 15
");

include 'includes/header.php';
?>

<div class="page-head">
    <h1>Collection Monitoring</h1>
    <p class="breadcrumb-text">Collection efficiency and overdue-for-collection tracking</p>
</div>

<div class="row g-4 mb-4">
    <div class="col-md-3">
        <div class="card stat-card bg-white">
            <div class="card-body">
                <div class="stat-label">Collected today</div>
                <div class="stat-value text-success">&#8369;<?php echo number_format($collected_today, 2); ?></div>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card stat-card bg-white">
            <div class="card-body">
                <div class="stat-label">This week</div>
                <div class="stat-value text-success">&#8369;<?php echo number_format($collected_week, 2); ?></div>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card stat-card bg-white">
            <div class="card-body">
                <div class="stat-label">This month</div>
                <div class="stat-value text-success">&#8369;<?php echo number_format($collected_month, 2); ?></div>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card stat-card bg-white">
            <div class="card-body">
                <div class="stat-label">Collection rate (all time)</div>
                <div class="stat-value text-primary"><?php echo $collection_rate; ?>%</div>
                <div class="small text-muted">Collected / Expected</div>
            </div>
        </div>
    </div>
</div>

<div class="row g-4">
    <div class="col-lg-6">
        <div class="card">
            <div class="card-header d-flex align-items-center gap-2">
                <span class="rounded-2 p-2 bg-danger bg-opacity-10 text-danger"><i class="bi bi-wallet2"></i></span>
                <span>Overdue for collection</span>
                <span class="ms-auto badge bg-danger"><?php echo $overdue_collection_count; ?></span>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive" style="max-height: 300px;">
                    <table class="table table-modern table-hover mb-0">
                        <thead>
                            <tr>
                                <th>Client</th>
                                <th class="text-end">Amount due</th>
                                <th>Due date</th>
                                <th class="text-end">Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            if ($overdue_for_collection && mysqli_num_rows($overdue_for_collection) > 0) {
                                while ($r = mysqli_fetch_assoc($overdue_for_collection)) {
                                    $due = $r['due_date'] ? format_date($r['due_date']) : '—';
                                    echo '<tr>';
                                    echo '<td class="client-list-name">' . htmlspecialchars($r['client_name'] ?? '') . '</td>';
                                    echo '<td class="text-end">&#8369;' . number_format((float)$r['balance'], 2) . '</td>';
                                    echo '<td class="text-danger">' . $due . '</td>';
                                    echo '<td class="text-end"><a href="payments.php" class="btn btn-sm btn-success"><i class="bi bi-cash"></i> Collect</a></td>';
                                    echo '</tr>';
                                }
                            } else {
                                echo '<tr><td colspan="4"><div class="empty-state py-3"><i class="bi bi-check-circle text-success"></i><div>No overdue for collection</div></div></td></tr>';
                            }
                            ?>
                        </tbody>
                    </table>
                </div>
                <?php if ($overdue_collection_count > 0) { ?>
                <div class="card-footer small text-muted">
                    Total overdue for collection: &#8369;<?php echo number_format($overdue_collection_total, 2); ?>
                </div>
                <?php } ?>
            </div>
        </div>
    </div>
    <div class="col-lg-6">
        <div class="card">
            <div class="card-header d-flex align-items-center gap-2">
                <span class="rounded-2 p-2 bg-success bg-opacity-10 text-success"><i class="bi bi-clock-history"></i></span>
                <span>Recent collections</span>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive" style="max-height: 300px;">
                    <table class="table table-modern table-hover mb-0">
                        <thead>
                            <tr>
                                <th>Client</th>
                                <th class="text-end">Amount</th>
                                <th>Date</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            if ($recent_collections && mysqli_num_rows($recent_collections) > 0) {
                                while ($r = mysqli_fetch_assoc($recent_collections)) {
                                    echo '<tr>';
                                    echo '<td>' . htmlspecialchars($r['client_name']) . '</td>';
                                    echo '<td class="text-end text-success">&#8369;' . number_format($r['amount_paid'], 2) . '</td>';
                                    echo '<td>' . format_date($r['payment_date']) . '</td>';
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
    </div>
</div>

<?php include 'includes/footer.php'; ?>
