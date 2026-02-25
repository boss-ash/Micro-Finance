<?php
/**
 * Unified Micro-Finance Ledger
 * Single view of all transactions: disbursements (loans) and collections (payments) in chronological order.
 */
$page_title = 'Unified Ledger';
$current_page = 'ledger';
require_once 'db_connect.php';
require_once 'includes/helpers.php';

$filter_date_from = isset($_GET['from']) ? preg_replace('/[^0-9\-]/', '', $_GET['from']) : '';
$filter_date_to   = isset($_GET['to'])   ? preg_replace('/[^0-9\-]/', '', $_GET['to'])   : '';

// Build unified ledger entries: disbursements + payments, sorted by date
$entries = [];
$disbursements = mysqli_query($conn, "
    SELECT l.id, l.client_id, l.principal, l.interest_rate, l.term, l.balance, l.status,
           DATE(l.created_at) AS trans_date, l.created_at,
           c.name AS client_name
    FROM loans l
    LEFT JOIN clients c ON c.id = l.client_id
    ORDER BY l.created_at ASC
");
if ($disbursements) {
    while ($r = mysqli_fetch_assoc($disbursements)) {
        $interest = (float) $r['principal'] * ((float) $r['interest_rate'] / 100);
        $total = (float) $r['principal'] + $interest;
        $entries[] = [
            'date'       => $r['trans_date'],
            'datetime'   => $r['created_at'],
            'type'       => 'disbursement',
            'client_id'  => (int) $r['client_id'],
            'client_name'=> $r['client_name'] ?? '—',
            'description'=> 'Loan #' . (int) $r['id'] . ' — Principal ₱' . number_format($r['principal'], 2) . ' + interest',
            'debit'      => $total,
            'credit'     => 0,
            'loan_id'    => (int) $r['id'],
        ];
    }
}

$payments_q = mysqli_query($conn, "
    SELECT p.id, p.loan_id, p.amount_paid, p.payment_date AS trans_date, p.payment_date, p.created_at,
           c.name AS client_name, l.client_id
    FROM payments p
    JOIN loans l ON l.id = p.loan_id
    LEFT JOIN clients c ON c.id = l.client_id
    ORDER BY p.payment_date ASC, p.id ASC
");
if ($payments_q) {
    while ($r = mysqli_fetch_assoc($payments_q)) {
        $entries[] = [
            'date'       => $r['trans_date'],
            'datetime'   => $r['created_at'],
            'type'       => 'collection',
            'client_id'  => (int) $r['client_id'],
            'client_name'=> $r['client_name'] ?? '—',
            'description'=> 'Payment #' . (int) $r['id'] . ' — Collection',
            'debit'      => 0,
            'credit'     => (float) $r['amount_paid'],
            'loan_id'    => (int) $r['loan_id'],
        ];
    }
}

// Sort by date then time
usort($entries, function ($a, $b) {
    $t = strcmp($a['date'], $b['date']);
    if ($t !== 0) return $t;
    return strcmp($a['datetime'] ?? '', $b['datetime'] ?? '');
});

// Apply date filter
if ($filter_date_from !== '') {
    $entries = array_filter($entries, function ($e) use ($filter_date_from) {
        return $e['date'] >= $filter_date_from;
    });
}
if ($filter_date_to !== '') {
    $entries = array_filter($entries, function ($e) use ($filter_date_to) {
        return $e['date'] <= $filter_date_to;
    });
}
$entries = array_values($entries);

include 'includes/header.php';
?>

<div class="page-head d-flex flex-wrap justify-content-between align-items-center gap-2">
    <div>
        <h1>Unified Ledger</h1>
        <p class="breadcrumb-text">All disbursements and collections in one chronological view</p>
    </div>
    <div class="d-flex gap-2 flex-wrap no-print">
        <form method="get" action="" class="d-flex gap-2 align-items-end flex-wrap">
            <div>
                <label class="form-label small mb-0">From</label>
                <input type="date" name="from" class="form-control form-control-sm" value="<?php echo htmlspecialchars($filter_date_from); ?>">
            </div>
            <div>
                <label class="form-label small mb-0">To</label>
                <input type="date" name="to" class="form-control form-control-sm" value="<?php echo htmlspecialchars($filter_date_to); ?>">
            </div>
            <button type="submit" class="btn btn-sm btn-outline-primary"><i class="bi bi-funnel"></i> Filter</button>
        </form>
        <button type="button" class="btn btn-sm btn-outline-secondary" onclick="window.print();"><i class="bi bi-printer"></i> Print</button>
    </div>
</div>
<style>@media print { .no-print { display: none !important; } }</style>

<div class="card">
    <div class="card-header d-flex align-items-center gap-2">
        <span class="rounded-2 p-2 bg-primary bg-opacity-10 text-primary"><i class="bi bi-journal-bookmark-fill"></i></span>
        <span>Ledger entries</span>
        <span class="ms-auto badge bg-secondary"><?php echo count($entries); ?> entries</span>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive ledger-table-wrap">
            <table class="table table-modern table-hover mb-0">
                <thead>
                    <tr>
                        <th style="width: 110px;">Date</th>
                        <th style="width: 120px;">Type</th>
                        <th>Client</th>
                        <th>Description</th>
                        <th class="text-end" style="width: 120px;">Debit (Disbursement)</th>
                        <th class="text-end" style="width: 120px;">Credit (Collection)</th>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    if (count($entries) > 0) {
                        foreach ($entries as $e) {
                            $type_badge = $e['type'] === 'disbursement' ? 'primary' : 'success';
                            $type_label = $e['type'] === 'disbursement' ? 'Disbursement' : 'Collection';
                            echo '<tr>';
                            echo '<td class="text-nowrap">' . format_date($e['date']) . '</td>';
                            echo '<td><span class="badge bg-' . $type_badge . '">' . $type_label . '</span></td>';
                            echo '<td class="client-list-name">' . htmlspecialchars($e['client_name']) . '</td>';
                            echo '<td class="small text-muted">' . htmlspecialchars($e['description']) . '</td>';
                            echo '<td class="text-end">' . ($e['debit'] > 0 ? '&#8369;' . number_format($e['debit'], 2) : '—') . '</td>';
                            echo '<td class="text-end text-success">' . ($e['credit'] > 0 ? '&#8369;' . number_format($e['credit'], 2) : '—') . '</td>';
                            echo '</tr>';
                        }
                    } else {
                        echo '<tr><td colspan="6"><div class="empty-state py-4"><i class="bi bi-journal-text"></i><div>No ledger entries</div><div class="small">Create loans and post payments to see the unified ledger</div></div></td></tr>';
                    }
                    ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>
