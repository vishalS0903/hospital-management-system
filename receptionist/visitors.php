<?php
require_once '../config/db.php';
require_once '../includes/functions.php';
check_login();
check_role(['receptionist']);

$conn = getDB();
$message = '';

// Log visitor
if ($_SERVER['REQUEST_METHOD'] == 'POST' && $_POST['action'] == 'checkin') {
    $visitor_name  = sanitize_input($_POST['visitor_name']);
    $visitor_phone = sanitize_input($_POST['visitor_phone']);
    $patient_id    = (int)$_POST['patient_id'];
    $relationship  = sanitize_input($_POST['relationship']);
    $purpose       = sanitize_input($_POST['purpose']);

    $stmt = $conn->prepare("INSERT INTO visitors (visitor_name, visitor_phone, patient_id, relationship, purpose) VALUES (?,?,?,?,?)");
    $stmt->bind_param("ssiss", $visitor_name, $visitor_phone, $patient_id, $relationship, $purpose);
    $stmt->execute();
    log_audit($conn, 'Visitor Checked In', "$visitor_name visiting Patient ID: $patient_id");
    redirect('/receptionist/visitors.php');
}

// Checkout
if (isset($_GET['checkout'])) {
    $vid = (int)$_GET['checkout'];
    $conn->query("UPDATE visitors SET check_out=NOW() WHERE id=$vid AND check_out IS NULL");
    redirect('/receptionist/visitors.php');
}

$patients  = $conn->query("SELECT u.id, u.name FROM users u WHERE u.role='patient' ORDER BY u.name");
$visitors  = $conn->query("SELECT v.*, u.name as patient_name FROM visitors v JOIN users u ON v.patient_id=u.id ORDER BY v.check_in DESC LIMIT 50");
$active_ct = $conn->query("SELECT COUNT(*) as c FROM visitors WHERE check_out IS NULL")->fetch_assoc()['c'];

require_once '../includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h2 class="fw-bold mb-0"><i class="fas fa-user-friends text-info me-2"></i>Visitor Management</h2>
        <nav aria-label="breadcrumb"><ol class="breadcrumb mb-0 small"><li class="breadcrumb-item"><a href="dashboard.php" class="text-decoration-none">Dashboard</a></li><li class="breadcrumb-item active">Visitors</li></ol></nav>
    </div>
    <div class="d-flex align-items-center gap-3">
        <span class="badge bg-success rounded-pill px-3 py-2"><i class="fas fa-circle-dot me-1"></i><?php echo $active_ct; ?> Active Visitors</span>
        <button class="btn btn-info text-white rounded-pill px-4" data-bs-toggle="modal" data-bs-target="#checkinModal"><i class="fas fa-sign-in-alt me-2"></i>Check In</button>
    </div>
</div>

<div class="card border-0 shadow-sm rounded-4 overflow-hidden mb-4">
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light"><tr>
                    <th class="border-0 ps-4 py-3">Visitor Name</th>
                    <th class="border-0 py-3">Phone</th>
                    <th class="border-0 py-3">Patient Visiting</th>
                    <th class="border-0 py-3">Relation</th>
                    <th class="border-0 py-3">Check In</th>
                    <th class="border-0 py-3">Check Out</th>
                    <th class="border-0 py-3 text-end pe-4">Actions</th>
                </tr></thead>
                <tbody>
                    <?php if ($visitors && $visitors->num_rows > 0): while ($v = $visitors->fetch_assoc()): ?>
                    <tr class="<?php echo !$v['check_out'] ? 'table-success' : ''; ?>">
                        <td class="ps-4 fw-medium"><?php echo htmlspecialchars($v['visitor_name']); ?></td>
                        <td class="text-muted"><?php echo htmlspecialchars($v['visitor_phone'] ?? '-'); ?></td>
                        <td><?php echo htmlspecialchars($v['patient_name']); ?></td>
                        <td class="text-muted"><?php echo htmlspecialchars($v['relationship'] ?? '-'); ?></td>
                        <td class="text-muted small"><?php echo date('M d, h:i A', strtotime($v['check_in'])); ?></td>
                        <td class="text-muted small">
                            <?php if ($v['check_out']): echo date('M d, h:i A', strtotime($v['check_out']));
                            else: ?><span class="badge bg-success rounded-pill px-3">Active</span><?php endif; ?>
                        </td>
                        <td class="text-end pe-4">
                            <?php if (!$v['check_out']): ?>
                            <a href="visitors.php?checkout=<?php echo $v['id']; ?>" class="btn btn-sm btn-outline-danger rounded-pill px-3">
                                <i class="fas fa-sign-out-alt me-1"></i>Check Out
                            </a>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php endwhile; else: ?>
                    <tr><td colspan="7" class="text-center py-5 text-muted">No visitor records found.</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Check In Modal -->
<div class="modal fade" id="checkinModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered"><div class="modal-content border-0 shadow-lg rounded-4">
    <div class="modal-header border-0 bg-light"><h5 class="modal-title fw-bold"><i class="fas fa-sign-in-alt text-info me-2"></i>Visitor Check In</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
    <form method="POST"><div class="modal-body p-4">
        <input type="hidden" name="action" value="checkin">
        <div class="row g-3">
            <div class="col-md-6"><div class="form-floating shadow-sm"><input type="text" class="form-control rounded-3" name="visitor_name" placeholder="Name" required><label>Visitor Name</label></div></div>
            <div class="col-md-6"><div class="form-floating shadow-sm"><input type="text" class="form-control rounded-3" name="visitor_phone" placeholder="Phone"><label>Phone Number</label></div></div>
            <div class="col-md-6"><div class="form-floating shadow-sm">
                <select class="form-select rounded-3" name="patient_id" required>
                    <option value="" disabled selected>Select Patient</option>
                    <?php while ($p = $patients->fetch_assoc()): ?><option value="<?php echo $p['id']; ?>"><?php echo htmlspecialchars($p['name']); ?></option><?php endwhile; ?>
                </select><label>Visiting Patient</label>
            </div></div>
            <div class="col-md-6"><div class="form-floating shadow-sm"><input type="text" class="form-control rounded-3" name="relationship" placeholder="Relation"><label>Relationship</label></div></div>
            <div class="col-12"><div class="form-floating shadow-sm"><textarea class="form-control rounded-3" name="purpose" placeholder="Purpose" style="height:70px;"></textarea><label>Purpose of Visit</label></div></div>
        </div>
    </div>
    <div class="modal-footer border-0 bg-light"><button type="button" class="btn btn-secondary rounded-pill px-4" data-bs-dismiss="modal">Cancel</button><button type="submit" class="btn btn-info text-white rounded-pill px-4">Check In <i class="fas fa-check ms-2"></i></button></div>
    </form>
  </div></div>
</div>
<?php require_once '../includes/footer.php'; ?>
