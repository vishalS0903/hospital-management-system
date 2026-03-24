<?php
require_once '../config/db.php';
require_once '../includes/functions.php';
check_login();
check_role(['superadmin']);

$conn = getDB();

// Export CSV
if (isset($_GET['export'])) {
    $logs = $conn->query("SELECT * FROM audit_logs ORDER BY created_at DESC");
    header('Content-Type: text/csv');
    header('Content-Disposition: attachment; filename=audit_logs_'.date('Ymd').'.csv');
    $out = fopen('php://output', 'w');
    fputcsv($out, ['ID','User','Action','Details','IP Address','Timestamp']);
    while ($row = $logs->fetch_assoc()) {
        fputcsv($out, [$row['id'], $row['user_name'], $row['action'], $row['details'], $row['ip_address'], $row['created_at']]);
    }
    fclose($out);
    exit();
}

$search = isset($_GET['q']) ? sanitize_input($_GET['q']) : '';
$where = $search ? "WHERE action LIKE '%$search%' OR user_name LIKE '%$search%' OR details LIKE '%$search%'" : '';
$logs = $conn->query("SELECT * FROM audit_logs $where ORDER BY created_at DESC LIMIT 200");

require_once '../includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h2 class="fw-bold mb-0"><i class="fas fa-history text-secondary me-2"></i>Audit Logs</h2>
        <nav aria-label="breadcrumb"><ol class="breadcrumb mb-0 small"><li class="breadcrumb-item"><a href="dashboard.php" class="text-decoration-none">Dashboard</a></li><li class="breadcrumb-item active">Audit Logs</li></ol></nav>
    </div>
    <a href="audit_logs.php?export=1" class="btn btn-outline-success rounded-pill px-4"><i class="fas fa-file-csv me-2"></i>Export CSV</a>
</div>

<!-- Search -->
<form method="GET" class="mb-4">
    <div class="input-group shadow-sm rounded-pill overflow-hidden" style="max-width:450px;">
        <span class="input-group-text bg-white border-0 ps-4"><i class="fas fa-search text-muted"></i></span>
        <input type="text" name="q" value="<?php echo htmlspecialchars($search); ?>" class="form-control border-0 py-3" placeholder="Search by action, user, details...">
        <button type="submit" class="btn btn-primary px-4">Search</button>
    </div>
</form>

<div class="card border-0 shadow-sm rounded-4 overflow-hidden">
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light"><tr>
                    <th class="border-0 ps-4 py-3">Timestamp</th>
                    <th class="border-0 py-3">User</th>
                    <th class="border-0 py-3">Action</th>
                    <th class="border-0 py-3">Details</th>
                    <th class="border-0 py-3">IP Address</th>
                </tr></thead>
                <tbody>
                    <?php if ($logs && $logs->num_rows > 0): ?>
                    <?php while ($log = $logs->fetch_assoc()): ?>
                    <tr>
                        <td class="ps-4 text-muted small"><?php echo date('M d, Y h:i A', strtotime($log['created_at'])); ?></td>
                        <td>
                            <span class="badge bg-primary rounded-pill px-3"><?php echo htmlspecialchars($log['user_name'] ?? 'System'); ?></span>
                        </td>
                        <td class="fw-medium"><?php echo htmlspecialchars($log['action']); ?></td>
                        <td class="text-muted small text-wrap" style="max-width:300px;"><?php echo htmlspecialchars($log['details'] ?? '-'); ?></td>
                        <td class="text-muted small"><i class="fas fa-globe me-1 opacity-50"></i><?php echo htmlspecialchars($log['ip_address'] ?? '-'); ?></td>
                    </tr>
                    <?php endwhile; ?>
                    <?php else: ?>
                    <tr><td colspan="5" class="text-center py-5 text-muted"><i class="fas fa-clipboard-list fs-2 d-block mb-3 opacity-25"></i>No audit logs found.</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php require_once '../includes/footer.php'; ?>
