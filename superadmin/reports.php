<?php
require_once '../config/db.php';
require_once '../includes/functions.php';
check_login();
check_role(['superadmin']);

$conn = getDB();

// Revenue by month (last 6 months)
$monthly = $conn->query("SELECT DATE_FORMAT(MIN(created_at),'%b %Y') as month, YEAR(created_at) as yr, MONTH(created_at) as mo, SUM(final_amount) as rev FROM bills WHERE status='paid' AND created_at >= DATE_SUB(NOW(), INTERVAL 6 MONTH) GROUP BY YEAR(created_at), MONTH(created_at) ORDER BY yr ASC, mo ASC");
$m_labels = $m_data = [];
while ($r = $monthly->fetch_assoc()) { $m_labels[] = $r['month']; $m_data[] = (float)$r['rev']; }

$total_revenue  = $conn->query("SELECT COALESCE(SUM(final_amount),0) as r FROM bills WHERE status='paid'")->fetch_assoc()['r'];
$pending_amount = $conn->query("SELECT COALESCE(SUM(final_amount),0) as r FROM bills WHERE status='pending'")->fetch_assoc()['r'];
$total_bills    = $conn->query("SELECT COUNT(*) as c FROM bills")->fetch_assoc()['c'];
$paid_bills     = $conn->query("SELECT COUNT(*) as c FROM bills WHERE status='paid'")->fetch_assoc()['c'];

// Bill listing
$bills = $conn->query("SELECT b.*, u.name as patient_name FROM bills b JOIN users u ON b.patient_id=u.id ORDER BY b.created_at DESC LIMIT 100");

// Export CSV
if (isset($_GET['export'])) {
    $all_bills = $conn->query("SELECT b.id, u.name as patient, b.total_amount, b.discount, b.tax, b.final_amount, b.status, b.payment_method, b.created_at FROM bills b JOIN users u ON b.patient_id=u.id ORDER BY b.created_at DESC");
    header('Content-Type: text/csv');
    header('Content-Disposition: attachment; filename=financial_report_'.date('Ymd').'.csv');
    $out = fopen('php://output', 'w');
    fputcsv($out, ['Bill ID','Patient','Subtotal','Discount','Tax','Total','Status','Payment Method','Date']);
    while ($row = $all_bills->fetch_assoc()) {
        fputcsv($out, [$row['id'], $row['patient'], $row['total_amount'], $row['discount'], $row['tax'], $row['final_amount'], $row['status'], $row['payment_method'], $row['created_at']]);
    }
    fclose($out);
    exit();
}

require_once '../includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h2 class="fw-bold mb-0"><i class="fas fa-chart-bar text-success me-2"></i>Financial Reports</h2>
        <nav aria-label="breadcrumb"><ol class="breadcrumb mb-0 small"><li class="breadcrumb-item"><a href="dashboard.php" class="text-decoration-none">Dashboard</a></li><li class="breadcrumb-item active">Reports</li></ol></nav>
    </div>
    <a href="reports.php?export=1" class="btn btn-outline-success rounded-pill px-4"><i class="fas fa-file-csv me-2"></i>Export CSV Report</a>
</div>

<!-- Summary Cards -->
<div class="row g-3 mb-4">
    <?php $summary = [
        ['Total Revenue','₹'.number_format($total_revenue,2),'fa-indian-rupee-sign','success'],
        ['Pending Collections','₹'.number_format($pending_amount,2),'fa-clock','warning'],
        ['Total Bills','$total_bills','fa-file-invoice','primary'],
        ['Bills Paid',$paid_bills.' / '.$total_bills,'fa-check-circle','info'],
    ];
    foreach ($summary as $s): ?>
    <div class="col-md-3">
        <div class="card border-0 shadow-sm rounded-4">
            <div class="card-body d-flex align-items-center gap-3 p-3">
                <div class="rounded-3 p-3 bg-<?php echo $s[3]; ?> bg-opacity-10 text-<?php echo $s[3]; ?>">
                    <i class="fas <?php echo $s[2]; ?> fa-xl"></i>
                </div>
                <div>
                    <div class="text-muted small"><?php echo $s[0]; ?></div>
                    <div class="fw-bold fs-5"><?php echo is_string($s[1]) ? $s[1] : $s[1]; ?></div>
                </div>
            </div>
        </div>
    </div>
    <?php endforeach; ?>
</div>

<!-- Monthly Revenue Chart -->
<div class="card border-0 shadow-sm rounded-4 mb-4">
    <div class="card-header bg-transparent border-0 py-3"><h6 class="fw-bold mb-0"><i class="fas fa-chart-line text-primary me-2"></i>Monthly Revenue (Last 6 Months)</h6></div>
    <div class="card-body">
        <canvas id="monthlyChart" height="80"></canvas>
    </div>
</div>

<!-- Bills Table -->
<div class="card border-0 shadow-sm rounded-4 overflow-hidden mb-4">
    <div class="card-header bg-transparent border-0 py-3"><h6 class="fw-bold mb-0"><i class="fas fa-list me-2 text-secondary"></i>All Bills</h6></div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light"><tr>
                    <th class="border-0 ps-4 py-3">Bill #</th>
                    <th class="border-0 py-3">Patient</th>
                    <th class="border-0 py-3">Amount</th>
                    <th class="border-0 py-3">Method</th>
                    <th class="border-0 py-3">Status</th>
                    <th class="border-0 py-3">Date</th>
                </tr></thead>
                <tbody>
                    <?php if ($bills && $bills->num_rows > 0): while ($b = $bills->fetch_assoc()): ?>
                    <tr>
                        <td class="ps-4 fw-bold">#<?php echo str_pad($b['id'], 5, '0', STR_PAD_LEFT); ?></td>
                        <td><?php echo htmlspecialchars($b['patient_name']); ?></td>
                        <td class="fw-medium">₹<?php echo number_format($b['final_amount'], 2); ?></td>
                        <td class="text-muted"><?php echo ucfirst($b['payment_method']); ?></td>
                        <td><?php echo get_status_badge($b['status']); ?></td>
                        <td class="text-muted small"><?php echo date('M d, Y', strtotime($b['created_at'])); ?></td>
                    </tr>
                    <?php endwhile; else: ?>
                    <tr><td colspan="6" class="text-center py-5 text-muted">No billing records found.</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
<script>
new Chart(document.getElementById('monthlyChart'), {
    type: 'line',
    data: {
        labels: <?php echo json_encode($m_labels ?: ['No data']); ?>,
        datasets: [{
            label: 'Revenue (₹)',
            data: <?php echo json_encode($m_data ?: [0]); ?>,
            borderColor: '#2e7d32',
            backgroundColor: 'rgba(46,125,50,0.1)',
            fill: true,
            tension: 0.4,
            borderWidth: 3,
            pointRadius: 5,
            pointBackgroundColor: '#2e7d32'
        }]
    },
    options: { responsive: true, plugins: { legend: { display: false } }, scales: { y: { beginAtZero: true } } }
});
</script>

<?php require_once '../includes/footer.php'; ?>
