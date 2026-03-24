<?php
require_once '../config/db.php';
require_once '../includes/functions.php';
check_login();
check_role(['superadmin']);

$conn = getDB();

// Fetch stats
$counts = [];
foreach (['doctor','patient','receptionist'] as $r) {
    $res = $conn->query("SELECT COUNT(*) as count FROM users WHERE role = '$r'");
    $counts[$r] = $res->fetch_assoc()['count'];
}

$total_appts = $conn->query("SELECT COUNT(*) as c FROM appointments")->fetch_assoc()['c'];
$today_appts = $conn->query("SELECT COUNT(*) as c FROM appointments WHERE DATE(appointment_date) = CURDATE()")->fetch_assoc()['c'];
$total_revenue = $conn->query("SELECT COALESCE(SUM(final_amount),0) as rev FROM bills WHERE status='paid'")->fetch_assoc()['rev'];
$total_bills_pending = $conn->query("SELECT COUNT(*) as c FROM bills WHERE status='pending'")->fetch_assoc()['c'];
$low_stock = $conn->query("SELECT COUNT(*) as c FROM inventory WHERE quantity <= min_stock")->fetch_assoc()['c'];

// Revenue chart data - last 7 days
$chart_labels = [];
$chart_data = [];
for ($i = 6; $i >= 0; $i--) {
    $date = date('Y-m-d', strtotime("-$i days"));
    $label = date('M d', strtotime("-$i days"));
    $rev = $conn->query("SELECT COALESCE(SUM(final_amount),0) as r FROM bills WHERE status='paid' AND DATE(created_at)='$date'")->fetch_assoc()['r'];
    $chart_labels[] = $label;
    $chart_data[] = (float)$rev;
}

// Dept-wise appointment count
$dept_result = $conn->query("SELECT d.name, COUNT(a.id) as cnt FROM departments d LEFT JOIN doctors doc ON d.id = doc.department_id LEFT JOIN appointments a ON doc.user_id = a.doctor_id GROUP BY d.id ORDER BY cnt DESC LIMIT 5");
$dept_labels = $dept_data = [];
while ($row = $dept_result->fetch_assoc()) {
    $dept_labels[] = $row['name'];
    $dept_data[] = (int)$row['cnt'];
}

// Recent 5 appointments
$recent_appts = $conn->query("SELECT a.appointment_date, a.status, u_p.name as patient, u_d.name as doctor FROM appointments a JOIN users u_p ON a.patient_id=u_p.id JOIN users u_d ON a.doctor_id=u_d.id ORDER BY a.created_at DESC LIMIT 5");

require_once '../includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h2 class="fw-bold mb-0"><i class="fas fa-crown text-warning me-2"></i>Superadmin Dashboard</h2>
        <p class="text-muted mb-0 small">Welcome back, <?php echo htmlspecialchars($_SESSION['name']); ?> &mdash; <?php echo date('l, F j, Y'); ?></p>
    </div>
    <a href="users.php" class="btn btn-primary rounded-pill px-4"><i class="fas fa-users-cog me-2"></i>Manage Users</a>
</div>

<!-- Stat Cards -->
<div class="row g-3 mb-4">
    <?php
    $stats = [
        ['icon'=>'fa-user-md','label'=>'Doctors','value'=>$counts['doctor'],'color'=>'primary','link'=>'users.php?role=doctor'],
        ['icon'=>'fa-user-injured','label'=>'Patients','value'=>$counts['patient'],'color'=>'success','link'=>'users.php?role=patient'],
        ['icon'=>'fa-user-nurse','label'=>'Receptionists','value'=>$counts['receptionist'],'color'=>'info','link'=>'users.php?role=receptionist'],
        ['icon'=>'fa-calendar-check','label'=>'Today\'s Appointments','value'=>$today_appts,'color'=>'warning','link'=>'#'],
        ['icon'=>'fa-indian-rupee-sign','label'=>'Total Revenue','value'=>'₹'.number_format($total_revenue,2),'color'=>'dark','link'=>'reports.php'],
        ['icon'=>'fa-file-invoice','label'=>'Pending Bills','value'=>$total_bills_pending,'color'=>'danger','link'=>'reports.php'],
        ['icon'=>'fa-exclamation-triangle','label'=>'Low Stock Alerts','value'=>$low_stock,'color'=>'danger','link'=>'inventory.php'],
        ['icon'=>'fa-calendar-alt','label'=>'Total Appointments','value'=>$total_appts,'color'=>'secondary','link'=>'#'],
    ];
    foreach ($stats as $s):
    ?>
    <div class="col-xl-3 col-md-6">
        <a href="<?php echo $s['link']; ?>" class="text-decoration-none">
        <div class="card border-0 shadow-sm h-100 rounded-4 hover-lift">
            <div class="card-body d-flex align-items-center gap-3 p-3">
                <div class="rounded-3 p-3 bg-<?php echo $s['color']; ?> bg-opacity-10 text-<?php echo $s['color']; ?>">
                    <i class="fas <?php echo $s['icon']; ?> fa-xl"></i>
                </div>
                <div>
                    <div class="text-muted small"><?php echo $s['label']; ?></div>
                    <div class="fw-bold fs-5"><?php echo $s['value']; ?></div>
                </div>
            </div>
        </div>
        </a>
    </div>
    <?php endforeach; ?>
</div>

<!-- Charts Row -->
<div class="row g-4 mb-4">
    <div class="col-xl-8">
        <div class="card border-0 shadow-sm rounded-4">
            <div class="card-header bg-transparent border-0 py-3">
                <h6 class="fw-bold mb-0"><i class="fas fa-chart-line text-primary me-2"></i>Revenue - Last 7 Days</h6>
            </div>
            <div class="card-body">
                <canvas id="revenueChart" height="100"></canvas>
            </div>
        </div>
    </div>
    <div class="col-xl-4">
        <div class="card border-0 shadow-sm rounded-4">
            <div class="card-header bg-transparent border-0 py-3">
                <h6 class="fw-bold mb-0"><i class="fas fa-chart-pie text-success me-2"></i>Appointments by Department</h6>
            </div>
            <div class="card-body">
                <canvas id="deptChart" height="200"></canvas>
            </div>
        </div>
    </div>
</div>

<!-- Recent Appointments -->
<div class="card border-0 shadow-sm rounded-4 mb-4">
    <div class="card-header bg-transparent border-0 py-3 d-flex justify-content-between align-items-center">
        <h6 class="fw-bold mb-0"><i class="fas fa-clock text-info me-2"></i>Recent Appointments</h6>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th class="border-0 ps-4 py-3">Patient</th>
                        <th class="border-0 py-3">Doctor</th>
                        <th class="border-0 py-3">Date</th>
                        <th class="border-0 py-3">Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($recent_appts && $recent_appts->num_rows > 0): ?>
                    <?php while ($row = $recent_appts->fetch_assoc()): ?>
                    <tr>
                        <td class="ps-4 fw-medium"><?php echo htmlspecialchars($row['patient']); ?></td>
                        <td class="text-muted"><?php echo htmlspecialchars($row['doctor']); ?></td>
                        <td class="text-muted"><?php echo date('M d, Y h:i A', strtotime($row['appointment_date'])); ?></td>
                        <td><?php echo get_status_badge($row['status']); ?></td>
                    </tr>
                    <?php endwhile; ?>
                    <?php else: ?>
                    <tr><td colspan="4" class="text-center py-4 text-muted">No appointments yet.</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
<script>
const isDark = document.getElementById('htmlRoot').getAttribute('data-bs-theme') === 'dark';
const gridColor = isDark ? 'rgba(255,255,255,0.1)' : 'rgba(0,0,0,0.05)';
const labelColor = isDark ? '#adb5bd' : '#6c757d';

new Chart(document.getElementById('revenueChart'), {
    type: 'bar',
    data: {
        labels: <?php echo json_encode($chart_labels); ?>,
        datasets: [{
            label: 'Revenue (₹)',
            data: <?php echo json_encode($chart_data); ?>,
            backgroundColor: 'rgba(21,101,192,0.7)',
            borderColor: '#1565c0',
            borderWidth: 2,
            borderRadius: 8,
        }]
    },
    options: { responsive: true, plugins: { legend: { display: false } }, scales: { y: { beginAtZero: true, grid: { color: gridColor }, ticks: { color: labelColor } }, x: { grid: { display: false }, ticks: { color: labelColor } } } }
});

new Chart(document.getElementById('deptChart'), {
    type: 'doughnut',
    data: {
        labels: <?php echo json_encode($dept_labels); ?>,
        datasets: [{
            data: <?php echo json_encode($dept_data); ?>,
            backgroundColor: ['#1565c0','#2e7d32','#f9a825','#c62828','#6a1b9a'],
            borderWidth: 0,
        }]
    },
    options: { responsive: true, plugins: { legend: { position: 'bottom', labels: { color: labelColor, padding: 12 } } }, cutout: '65%' }
});
</script>

<?php require_once '../includes/footer.php'; ?>
