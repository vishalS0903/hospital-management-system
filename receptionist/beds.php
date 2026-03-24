<?php
require_once '../config/db.php';
require_once '../includes/functions.php';
check_login();
check_role(['receptionist']);

$conn = getDB();
$message = '';

// Assign patient to bed
if ($_SERVER['REQUEST_METHOD'] == 'POST' && $_POST['action'] == 'assign') {
    $bed_id     = (int)$_POST['bed_id'];
    $patient_id = (int)$_POST['patient_id'];
    $conn->query("UPDATE beds SET status='occupied', patient_id=$patient_id, admitted_at=NOW() WHERE id=$bed_id AND status='available'");
    log_audit($conn, 'Bed Assigned', "Bed ID: $bed_id, Patient ID: $patient_id");
    redirect('/receptionist/beds.php');
}

// Discharge (free bed)
if (isset($_GET['discharge'])) {
    $bed_id = (int)$_GET['discharge'];
    $conn->query("UPDATE beds SET status='available', patient_id=NULL, admitted_at=NULL WHERE id=$bed_id");
    log_audit($conn, 'Patient Discharged', "Bed ID: $bed_id");
    redirect('/receptionist/beds.php');
}

// Toggle maintenance
if (isset($_GET['maintenance'])) {
    $bed_id = (int)$_GET['maintenance'];
    $conn->query("UPDATE beds SET status='maintenance' WHERE id=$bed_id AND status='available'");
    redirect('/receptionist/beds.php');
}

$beds = $conn->query("SELECT b.*, w.name as ward_name, u.name as patient_name FROM beds b JOIN wards w ON b.ward_id=w.id LEFT JOIN users u ON b.patient_id=u.id ORDER BY w.name, b.bed_number");
$available_patients = $conn->query("SELECT u.id, u.name FROM users u WHERE u.role='patient' AND u.id NOT IN (SELECT patient_id FROM beds WHERE status='occupied' AND patient_id IS NOT NULL) ORDER BY u.name");
$stats = $conn->query("SELECT status, COUNT(*) as cnt FROM beds GROUP BY status")->fetch_all(MYSQLI_ASSOC);
$stat_map = array_column($stats, 'cnt', 'status');

require_once '../includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h2 class="fw-bold mb-0"><i class="fas fa-bed text-success me-2"></i>Bed & Room Allocation</h2>
        <nav aria-label="breadcrumb"><ol class="breadcrumb mb-0 small"><li class="breadcrumb-item"><a href="dashboard.php" class="text-decoration-none">Dashboard</a></li><li class="breadcrumb-item active">Beds</li></ol></nav>
    </div>
</div>

<!-- Stats -->
<div class="row g-3 mb-4">
    <div class="col-md-4">
        <div class="card border-0 shadow-sm rounded-4 border-start border-4 border-success">
            <div class="card-body py-3"><div class="text-muted small">Available</div><div class="fw-bold fs-4 text-success"><?php echo $stat_map['available'] ?? 0; ?></div></div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card border-0 shadow-sm rounded-4 border-start border-4 border-danger">
            <div class="card-body py-3"><div class="text-muted small">Occupied</div><div class="fw-bold fs-4 text-danger"><?php echo $stat_map['occupied'] ?? 0; ?></div></div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card border-0 shadow-sm rounded-4 border-start border-4 border-warning">
            <div class="card-body py-3"><div class="text-muted small">Maintenance</div><div class="fw-bold fs-4 text-warning"><?php echo $stat_map['maintenance'] ?? 0; ?></div></div>
        </div>
    </div>
</div>

<div class="card border-0 shadow-sm rounded-4 overflow-hidden mb-4">
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light"><tr>
                    <th class="border-0 ps-4 py-3">Bed #</th>
                    <th class="border-0 py-3">Ward</th>
                    <th class="border-0 py-3">Patient</th>
                    <th class="border-0 py-3">Admitted</th>
                    <th class="border-0 py-3">Status</th>
                    <th class="border-0 py-3 text-end pe-4">Actions</th>
                </tr></thead>
                <tbody>
                    <?php 
                    $modals_html = '';
                    if ($beds && $beds->num_rows > 0): 
                        while ($bed = $beds->fetch_assoc()): 
                    ?>
                    <tr>
                        <td class="ps-4 fw-bold"><?php echo htmlspecialchars($bed['bed_number']); ?></td>
                        <td class="text-muted"><?php echo htmlspecialchars($bed['ward_name']); ?></td>
                        <td><?php echo $bed['patient_name'] ? htmlspecialchars($bed['patient_name']) : '<span class="text-muted">-</span>'; ?></td>
                        <td class="text-muted small"><?php echo $bed['admitted_at'] ? date('M d, Y h:i A', strtotime($bed['admitted_at'])) : '-'; ?></td>
                        <td><?php echo get_status_badge($bed['status']); ?></td>
                        <td class="text-end pe-4">
                            <?php if ($bed['status'] == 'available'): ?>
                            <button class="btn btn-sm btn-outline-success rounded-pill px-3" data-bs-toggle="modal" data-bs-target="#assignModal<?php echo $bed['id']; ?>"><i class="fas fa-user-plus me-1"></i>Assign</button>
                            <?php elseif ($bed['status'] == 'occupied'): ?>
                            <a href="beds.php?discharge=<?php echo $bed['id']; ?>" class="btn btn-sm btn-outline-warning rounded-pill px-3" onclick="return confirm('Discharge patient from this bed?')"><i class="fas fa-sign-out-alt me-1"></i>Discharge</a>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php ob_start(); ?>
                    <!-- Assign Modal -->
                    <?php if ($bed['status'] == 'available'): ?>
                    <div class="modal fade" id="assignModal<?php echo $bed['id']; ?>" tabindex="-1" aria-hidden="true">
                        <div class="modal-dialog modal-dialog-centered modal-sm"><div class="modal-content border-0 shadow-lg rounded-4">
                          <div class="modal-header border-0 bg-light"><h6 class="modal-title fw-bold">Assign Bed <?php echo htmlspecialchars($bed['bed_number']); ?></h6><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
                          <form method="POST"><div class="modal-body p-4">
                              <input type="hidden" name="action" value="assign"><input type="hidden" name="bed_id" value="<?php echo $bed['id']; ?>">
                              <div class="form-floating shadow-sm">
                                  <select class="form-select rounded-3" name="patient_id" required>
                                      <option value="" disabled selected>Select Patient</option>
                                      <?php $available_patients->data_seek(0); while ($p = $available_patients->fetch_assoc()): ?>
                                      <option value="<?php echo $p['id']; ?>"><?php echo htmlspecialchars($p['name']); ?></option>
                                      <?php endwhile; ?>
                                  </select>
                                  <label>Patient</label>
                              </div>
                          </div>
                          <div class="modal-footer border-0 bg-light"><button type="button" class="btn btn-secondary rounded-pill px-3 btn-sm" data-bs-dismiss="modal">Cancel</button><button type="submit" class="btn btn-success rounded-pill px-3 btn-sm">Assign</button></div>
                          </form>
                        </div></div>
                    </div>
                    <?php endif; ?>
                    <?php $modals_html .= ob_get_clean(); ?>
                    <?php endwhile; else: ?>
                    <tr><td colspan="6" class="text-center py-5 text-muted">No beds configured.</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php echo $modals_html ?? ''; ?>

<?php require_once '../includes/footer.php'; ?>
