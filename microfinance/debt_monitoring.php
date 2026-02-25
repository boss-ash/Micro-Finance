<?php
/**
 * Automated Debt Monitoring
 * Overdue loans, due soon, and debt status at a glance.
 */
$page_title = 'Debt Monitoring';
$current_page = 'debt_monitoring';
require_once 'db_connect.php';
require_once 'includes/helpers.php';

$today = date('Y-m-d');
$due_soon_end = date('Y-m-d', strtotime('+7 days'));

// Overdue: active loans with due_date < today
$overdue_loans = mysqli_query($conn, "
    SELECT l.id, l.client_id, l.principal, l.balance, l.interest_rate, l.term, l.due_date, l.status, l.created_at,
           c.name AS client_name, c.contact
    FROM loans l
    LEFT JOIN clients c ON c.id = l.client_id
    WHERE l.status = 'active' AND l.balance > 0 AND l.due_date IS NOT NULL AND l.due_date < '$today'
    ORDER BY l.due_date ASC
");

// Due soon: due_date between today and +7 days
$due_soon_loans = mysqli_query($conn, "
    SELECT l.id, l.client_id, l.principal, l.balance, l.interest_rate, l.term, l.due_date, l.status,
           c.name AS client_name, c.contact
    FROM loans l
    LEFT JOIN clients c ON c.id = l.client_id
    WHERE l.status = 'active' AND l.balance > 0 AND l.due_date IS NOT NULL 
      AND l.due_date >= '$today' AND l.due_date <= '$due_soon_end'
    ORDER BY l.due_date ASC
");

// Totals
$overdue_row = mysqli_fetch_assoc(mysqli_query($conn, "
    SELECT COUNT(*) AS cnt, COALESCE(SUM(balance), 0) AS total 
    FROM loans 
    WHERE status = 'active' AND balance > 0 AND due_date IS NOT NULL AND due_date < '$today'
"));
$overdue_count = (int) ($overdue_row['cnt'] ?? 0);
$overdue_total = (float) ($overdue_row['total'] ?? 0);

$due_soon_row = mysqli_fetch_assoc(mysqli_query($conn, "
    SELECT COUNT(*) AS cnt, COALESCE(SUM(balance), 0) AS total 
    FROM loans 
    WHERE status = 'active' AND balance > 0 AND due_date IS NOT NULL 
      AND due_date >= '$today' AND due_date <= '$due_soon_end'
"));
$due_soon_count = (int) ($due_soon_row['cnt'] ?? 0);
$due_soon_amount = (float) ($due_soon_row['total'] ?? 0);

$active_total_row = mysqli_fetch_assoc(mysqli_query($conn, "
    SELECT COALESCE(SUM(balance), 0) AS total FROM loans WHERE status = 'active'
"));
$active_debt_total = (float) ($active_total_row['total'] ?? 0);

include 'includes/header.php';
?>

<div class="page-head">
    <h1>Debt Monitoring</h1>
    <p class="breadcrumb-text">Automated view of overdue and upcoming dues</p>
</div>

<div class="row g-4 mb-4">
    <div class="col-md-4">
        <div class="card stat-card bg-white border-danger border-opacity-25">
            <div class="card-body d-flex align-items-center">
                <div class="stat-icon bg-danger bg-opacity-10 text-danger me-3">
                    <i class="bi bi-exclamation-triangle-fill"></i>
                </div>
                <div>
                    <div class="stat-label">Overdue</div>
                    <div class="stat-value text-danger"><?php echo $overdue_count; ?> loan(s)</div>
                    <div class="small text-muted">&#8369;<?php echo number_format($overdue_total, 2); ?> total</div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card stat-card bg-white border-warning border-opacity-25">
            <div class="card-body d-flex align-items-center">
                <div class="stat-icon bg-warning bg-opacity-10 text-warning me-3">
                    <i class="bi bi-calendar-event"></i>
                </div>
                <div>
                    <div class="stat-label">Due in 7 days</div>
                    <div class="stat-value text-warning"><?php echo $due_soon_count; ?> loan(s)</div>
                    <div class="small text-muted">&#8369;<?php echo number_format($due_soon_amount, 2); ?></div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card stat-card bg-white">
            <div class="card-body d-flex align-items-center">
                <div class="stat-icon bg-primary bg-opacity-10 text-primary me-3">
                    <i class="bi bi-bank"></i>
                </div>
                <div>
                    <div class="stat-label">Total active debt</div>
                    <div class="stat-value">&#8369;<?php echo number_format($active_debt_total, 2); ?></div>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="row g-4">
    <div class="col-lg-6">
        <div class="card">
            <div class="card-header d-flex align-items-center gap-2">
                <span class="rounded-2 p-2 bg-danger bg-opacity-10 text-danger"><i class="bi bi-exclamation-triangle"></i></span>
                <span>Overdue (past due date)</span>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive" style="max-height: 320px;">
                    <table class="table table-modern table-hover mb-0">
                        <thead>
                            <tr>
                                <th>Client</th>
                                <th class="text-end">Balance</th>
                                <th>Due date</th>
                                <th class="text-end">Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            if ($overdue_loans && mysqli_num_rows($overdue_loans) > 0) {
                                while ($r = mysqli_fetch_assoc($overdue_loans)) {
                                    $due = $r['due_date'] ? format_date($r['due_date']) : '—';
                                    echo '<tr>';
                                    echo '<td class="client-list-name">' . htmlspecialchars($r['client_name'] ?? '') . '</td>';
                                    echo '<td class="text-end">&#8369;' . number_format((float)$r['balance'], 2) . '</td>';
                                    echo '<td class="text-danger">' . $due . '</td>';
                                    echo '<td class="text-end"><a href="loan_detail.php?client_id=' . (int)$r['client_id'] . '" class="btn btn-sm btn-outline-primary">View</a></td>';
                                    echo '</tr>';
                                }
                            } else {
                                echo '<tr><td colspan="4"><div class="empty-state py-3"><i class="bi bi-check-circle text-success"></i><div>No overdue loans</div></div></td></tr>';
                            }
                            ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
    <div class="col-lg-6">
        <div class="card">
            <div class="card-header d-flex align-items-center gap-2">
                <span class="rounded-2 p-2 bg-warning bg-opacity-10 text-warning"><i class="bi bi-calendar-event"></i></span>
                <span>Due soon (next 7 days)</span>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive" style="max-height: 320px;">
                    <table class="table table-modern table-hover mb-0">
                        <thead>
                            <tr>
                                <th>Client</th>
                                <th class="text-end">Balance</th>
                                <th>Due date</th>
                                <th class="text-end">Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            if ($due_soon_loans && mysqli_num_rows($due_soon_loans) > 0) {
                                while ($r = mysqli_fetch_assoc($due_soon_loans)) {
                                    $due = $r['due_date'] ? format_date($r['due_date']) : '—';
                                    echo '<tr>';
                                    echo '<td class="client-list-name">' . htmlspecialchars($r['client_name'] ?? '') . '</td>';
                                    echo '<td class="text-end">&#8369;' . number_format((float)$r['balance'], 2) . '</td>';
                                    echo '<td>' . $due . '</td>';
                                    echo '<td class="text-end"><a href="payments.php" class="btn btn-sm btn-success">Collect</a></td>';
                                    echo '</tr>';
                                }
                            } else {
                                echo '<tr><td colspan="4"><div class="empty-state py-3"><i class="bi bi-calendar-x"></i><div>No loans due in the next 7 days</div></div></td></tr>';
                            }
                            ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="card mt-4">
    <div class="card-header d-flex align-items-center gap-2">
        <span class="rounded-2 p-2 bg-secondary bg-opacity-10 text-secondary"><i class="bi bi-info-circle"></i></span>
        <span>About debt monitoring</span>
    </div>
    <div class="card-body small text-muted">
        Overdue and due-soon lists are computed automatically from each loan’s due date. Set the loan term when creating a loan so the system can track maturity. 
        For loans without a due date, run the database migration or edit the loan to set a term.
    </div>
</div>

<?php include 'includes/footer.php'; ?>
