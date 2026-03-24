<?php
require_once '../config/db.php';
require_once '../includes/functions.php';
check_login();
check_role(['doctor']);

$conn = getDB();
$doctor_id = $_SESSION['user_id'];
$message = '';

// Request lab test
if ($_SERVER['REQUEST_METHOD'] == 'POST' && $_POST['action'] == 'request') {
    $appt_id    = (int)$_POST['appointment_id'];
    $patient_id = (int)$_POST['patient_id'];
    $test_name  = sanitize_input($_POST['test_name']);
    $notes      = sanitize_input($_POST['notes']);

    $check = $conn->query("SELECT id FROM appointments WHERE id=$appt_id AND doctor_id=$doctor_id");
    if ($check->num_rows > 0) {
        $stmt = $conn->prepare("INSERT INTO lab_requests (appointment_id, doctor_id, patient_id, test_name, notes) VALUES (?,?,?,?,?)");
        $stmt->bind_param("iiiss", $appt_id, $doctor_id, $patient_id, $test_name, $notes);
        $stmt->execute();
        log_audit($conn, 'Lab Test Requested', "Test: $test_name for Patient ID: $patient_id");
        add_notification($conn, $patient_id, 'Lab Test Ordered', "Your doctor has ordered a lab test: $test_name");
        $message = "<div class='alert alert-success rounded-4 border-0 shadow-sm'>Lab test request submitted!</div>";
    }
}

// Upload result (by admin/receptionist — accessible here for doctor view)
$confirmed_appts = $conn->query("SELECT a.id, a.appointment_date, u.id as patient_id, u.name as patient_name FROM appointments a JOIN users u ON a.patient_id=u.id WHERE a.doctor_id=$doctor_id ORDER BY a.appointment_date DESC LIMIT 30");
$requests = $conn->query("SELECT lr.*, u.name as patient_name FROM lab_requests lr JOIN users u ON lr.patient_id=u.id WHERE lr.doctor_id=$doctor_id ORDER BY lr.created_at DESC");

require_once '../includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h2 class="fw-bold mb-0"><i class="fas fa-flask text-warning me-2"></i>Lab Requests</h2>
        <nav aria-label="breadcrumb"><ol class="breadcrumb mb-0 small"><li class="breadcrumb-item"><a href="dashboard.php" class="text-decoration-none">Dashboard</a></li><li class="breadcrumb-item active">Lab Requests</li></ol></nav>
    </div>
    <button class="btn btn-warning rounded-pill px-4" data-bs-toggle="modal" data-bs-target="#reqModal"><i class="fas fa-plus me-2"></i>New Lab Request</button>
</div>
<?php echo $message; ?>

<div class="card border-0 shadow-sm rounded-4 overflow-hidden mb-4">
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light"><tr>
                    <th class="border-0 ps-4 py-3">Test Name</th>
                    <th class="border-0 py-3">Patient</th>
                    <th class="border-0 py-3">Status</th>
                    <th class="border-0 py-3">Notes</th>
                    <th class="border-0 py-3">Report</th>
                    <th class="border-0 py-3">Date</th>
                </tr></thead>
                <tbody>
                    <?php if ($requests && $requests->num_rows > 0): while ($r = $requests->fetch_assoc()): ?>
                    <tr>
                        <td class="ps-4 fw-medium"><?php echo htmlspecialchars($r['test_name']); ?></td>
                        <td><?php echo htmlspecialchars($r['patient_name']); ?></td>
                        <td><?php echo get_status_badge($r['status']); ?></td>
                        <td class="text-muted small"><?php echo htmlspecialchars($r['notes'] ?? '-'); ?></td>
                        <td>
                            <?php if ($r['report_file']): ?>
                            <a href="<?php echo BASE_URL . '/uploads/lab_reports/' . htmlspecialchars($r['report_file']); ?>" target="_blank" class="btn btn-sm btn-outline-primary rounded-pill px-3"><i class="fas fa-download me-1"></i>Download</a>
                            <?php else: ?><span class="text-muted small">Pending</span><?php endif; ?>
                        </td>
                        <td class="text-muted small"><?php echo date('M d, Y', strtotime($r['created_at'])); ?></td>
                    </tr>
                    <?php endwhile; else: ?>
                    <tr><td colspan="6" class="text-center py-5 text-muted">No lab requests found.</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Request Modal -->
<div class="modal fade" id="reqModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered"><div class="modal-content border-0 shadow-lg rounded-4">
    <div class="modal-header border-0 bg-light"><h5 class="modal-title fw-bold"><i class="fas fa-flask text-warning me-2"></i>New Lab Request</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
    <form method="POST"><div class="modal-body p-4">
        <input type="hidden" name="action" value="request">
        <div class="form-floating mb-3 shadow-sm">
            <select class="form-select rounded-3" name="appointment_id" id="labApptSel" required onchange="fillLabPatient(this)">
                <option value="" disabled selected>Select Appointment...</option>
                <?php if ($confirmed_appts): while ($a = $confirmed_appts->fetch_assoc()): ?>
                <option value="<?php echo $a['id']; ?>" data-pid="<?php echo $a['patient_id']; ?>">
                    <?php echo htmlspecialchars($a['patient_name']); ?> &mdash; <?php echo date('M d, Y', strtotime($a['appointment_date'])); ?>
                </option>
                <?php endwhile; endif; ?>
            </select>
            <label>Select Appointment</label>
        </div>
        <input type="hidden" name="patient_id" id="labPatientId">
        <div class="form-floating mb-3 shadow-sm"><input type="text" class="form-control rounded-3" name="test_name" placeholder="Test Name" required><label>Test Name (e.g. CBC, X-Ray)</label></div>
        <div class="form-floating shadow-sm"><textarea class="form-control rounded-3" name="notes" placeholder="Notes" style="height:80px;"></textarea><label>Additional Notes</label></div>
    </div>
    <div class="modal-footer border-0 bg-light"><button type="button" class="btn btn-secondary rounded-pill px-4" data-bs-dismiss="modal">Cancel</button><button type="submit" class="btn btn-warning rounded-pill px-4">Submit Request <i class="fas fa-check ms-2"></i></button></div>
    </form>
  </div></div>
</div>

<script>
function fillLabPatient(sel) {
    document.getElementById('labPatientId').value = sel.options[sel.selectedIndex].getAttribute('data-pid');
}
</script>
<?php require_once '../includes/footer.php'; ?>
