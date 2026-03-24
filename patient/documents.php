<?php
require_once '../config/db.php';
require_once '../includes/functions.php';
check_login();
check_role(['patient']);

$conn = getDB();
$patient_id = $_SESSION['user_id'];

// Prescriptions
$prescriptions = $conn->query("SELECT p.id, p.created_at, u.name as doctor_name FROM prescriptions p JOIN users u ON p.doctor_id=u.id WHERE p.patient_id=$patient_id ORDER BY p.created_at DESC");

// Lab reports
$lab_reports = $conn->query("SELECT lr.id, lr.test_name, lr.status, lr.report_file, lr.created_at, u.name as doctor_name FROM lab_requests lr JOIN users u ON lr.doctor_id=u.id WHERE lr.patient_id=$patient_id ORDER BY lr.created_at DESC");

require_once '../includes/header.php';
?>

<div class="mb-4">
    <h2 class="fw-bold mb-0"><i class="fas fa-folder-open text-info me-2"></i>My Documents</h2>
    <nav aria-label="breadcrumb"><ol class="breadcrumb mb-0 small"><li class="breadcrumb-item"><a href="dashboard.php" class="text-decoration-none">Dashboard</a></li><li class="breadcrumb-item active">Documents</li></ol></nav>
</div>

<div class="row g-4">
    <!-- Prescriptions -->
    <div class="col-lg-6">
        <div class="card border-0 shadow-sm rounded-4 h-100">
            <div class="card-header bg-transparent border-0 py-3">
                <h6 class="fw-bold mb-0"><i class="fas fa-prescription text-success me-2"></i>My Prescriptions</h6>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="table-light"><tr>
                            <th class="border-0 ps-3 py-3">Prescription #</th>
                            <th class="border-0 py-3">Doctor</th>
                            <th class="border-0 py-3">Date</th>
                            <th class="border-0 py-3">Download</th>
                        </tr></thead>
                        <tbody>
                            <?php if ($prescriptions && $prescriptions->num_rows > 0): while ($p = $prescriptions->fetch_assoc()): ?>
                            <tr>
                                <td class="ps-3 fw-bold">#<?php echo str_pad($p['id'], 5, '0', STR_PAD_LEFT); ?></td>
                                <td class="text-muted small"><?php echo htmlspecialchars($p['doctor_name']); ?></td>
                                <td class="text-muted small"><?php echo date('M d, Y', strtotime($p['created_at'])); ?></td>
                                <td>
                                    <a href="<?php echo BASE_URL; ?>/doctor/prescription_print.php?id=<?php echo $p['id']; ?>&patient_view=1" target="_blank" class="btn btn-sm btn-outline-success rounded-pill px-3">
                                        <i class="fas fa-eye me-1"></i>View
                                    </a>
                                </td>
                            </tr>
                            <?php endwhile; else: ?>
                            <tr><td colspan="4" class="text-center py-4 text-muted small">No prescriptions yet.</td></tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <!-- Lab Reports -->
    <div class="col-lg-6">
        <div class="card border-0 shadow-sm rounded-4 h-100">
            <div class="card-header bg-transparent border-0 py-3">
                <h6 class="fw-bold mb-0"><i class="fas fa-flask text-warning me-2"></i>Lab Reports</h6>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="table-light"><tr>
                            <th class="border-0 ps-3 py-3">Test Name</th>
                            <th class="border-0 py-3">Status</th>
                            <th class="border-0 py-3">Date</th>
                            <th class="border-0 py-3">Report</th>
                        </tr></thead>
                        <tbody>
                            <?php if ($lab_reports && $lab_reports->num_rows > 0): while ($lr = $lab_reports->fetch_assoc()): ?>
                            <tr>
                                <td class="ps-3 fw-medium"><?php echo htmlspecialchars($lr['test_name']); ?></td>
                                <td><?php echo get_status_badge($lr['status']); ?></td>
                                <td class="text-muted small"><?php echo date('M d, Y', strtotime($lr['created_at'])); ?></td>
                                <td>
                                    <?php if ($lr['report_file']): ?>
                                    <a href="<?php echo BASE_URL; ?>/uploads/lab_reports/<?php echo htmlspecialchars($lr['report_file']); ?>" target="_blank" class="btn btn-sm btn-outline-warning rounded-pill px-3">
                                        <i class="fas fa-download me-1"></i>Download
                                    </a>
                                    <?php else: ?>
                                    <span class="text-muted small">Pending</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                            <?php endwhile; else: ?>
                            <tr><td colspan="4" class="text-center py-4 text-muted small">No lab reports yet.</td></tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require_once '../includes/footer.php'; ?>
