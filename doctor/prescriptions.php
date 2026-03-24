<?php
require_once '../config/db.php';
require_once '../includes/functions.php';
check_login();
check_role(['doctor']);

$conn = getDB();
$doctor_id = $_SESSION['user_id'];
$message = '';

// Save prescription
if ($_SERVER['REQUEST_METHOD'] == 'POST' && $_POST['action'] == 'save') {
    $appt_id   = (int)$_POST['appointment_id'];
    $patient_id = (int)$_POST['patient_id'];
    $notes     = sanitize_input($_POST['notes']);

    // Verify appointment belongs to this doctor
    $check = $conn->query("SELECT id FROM appointments WHERE id=$appt_id AND doctor_id=$doctor_id");
    if ($check->num_rows > 0) {
        $stmt = $conn->prepare("INSERT INTO prescriptions (appointment_id, doctor_id, patient_id, notes) VALUES (?,?,?,?)");
        $stmt->bind_param("iiis", $appt_id, $doctor_id, $patient_id, $notes);
        $stmt->execute();
        $presc_id = $conn->insert_id;

        // Save items
        $meds   = $_POST['medicine_name'] ?? [];
        $dosage = $_POST['dosage'] ?? [];
        $freq   = $_POST['frequency'] ?? [];
        $dur    = $_POST['duration'] ?? [];

        for ($i = 0; $i < count($meds); $i++) {
            if (!empty($meds[$i])) {
                $mn = sanitize_input($meds[$i]);
                $d  = sanitize_input($dosage[$i] ?? '');
                $f  = sanitize_input($freq[$i] ?? '');
                $dr = sanitize_input($dur[$i] ?? '');
                $stmt2 = $conn->prepare("INSERT INTO prescription_items (prescription_id, medicine_name, dosage, frequency, duration) VALUES (?,?,?,?,?)");
                $stmt2->bind_param("issss", $presc_id, $mn, $d, $f, $dr);
                $stmt2->execute();
            }
        }

        // Update appointment status
        $conn->query("UPDATE appointments SET status='completed' WHERE id=$appt_id");
        log_audit($conn, 'Prescription Created', "Appointment ID: $appt_id");
        add_notification($conn, $patient_id, 'Prescription Ready', 'Your doctor has issued a prescription. Check your Documents section.');
        $message = "<div class='alert alert-success rounded-4 border-0 shadow-sm'>Prescription saved successfully!</div>";
    }
}

// Get confirmed appointments (for the form)
$confirmed_appts = $conn->query("SELECT a.id, a.appointment_date, u.id as patient_id, u.name as patient_name FROM appointments a JOIN users u ON a.patient_id=u.id WHERE a.doctor_id=$doctor_id AND a.status IN ('confirmed','pending') ORDER BY a.appointment_date DESC");

// Get all prescriptions by this doctor
$prescriptions = $conn->query("SELECT p.id, p.created_at, p.notes, u.name as patient_name, a.appointment_date FROM prescriptions p JOIN users u ON p.patient_id=u.id JOIN appointments a ON p.appointment_id=a.id WHERE p.doctor_id=$doctor_id ORDER BY p.created_at DESC");

require_once '../includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h2 class="fw-bold mb-0"><i class="fas fa-prescription text-success me-2"></i>Prescriptions</h2>
        <nav aria-label="breadcrumb"><ol class="breadcrumb mb-0 small"><li class="breadcrumb-item"><a href="dashboard.php" class="text-decoration-none">Dashboard</a></li><li class="breadcrumb-item active">Prescriptions</li></ol></nav>
    </div>
    <button class="btn btn-success rounded-pill px-4" data-bs-toggle="modal" data-bs-target="#newPrescModal"><i class="fas fa-plus me-2"></i>New Prescription</button>
</div>

<?php echo $message; ?>

<!-- Prescriptions List -->
<div class="card border-0 shadow-sm rounded-4 overflow-hidden mb-4">
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light"><tr>
                    <th class="border-0 ps-4 py-3">Prescription #</th>
                    <th class="border-0 py-3">Patient</th>
                    <th class="border-0 py-3">Appointment Date</th>
                    <th class="border-0 py-3">Issued On</th>
                    <th class="border-0 py-3 text-end pe-4">Actions</th>
                </tr></thead>
                <tbody>
                    <?php if ($prescriptions && $prescriptions->num_rows > 0): ?>
                    <?php while ($p = $prescriptions->fetch_assoc()): ?>
                    <tr>
                        <td class="ps-4 fw-bold">#<?php echo str_pad($p['id'], 5, '0', STR_PAD_LEFT); ?></td>
                        <td><?php echo htmlspecialchars($p['patient_name']); ?></td>
                        <td class="text-muted"><?php echo date('M d, Y', strtotime($p['appointment_date'])); ?></td>
                        <td class="text-muted"><?php echo date('M d, Y', strtotime($p['created_at'])); ?></td>
                        <td class="text-end pe-4">
                            <a href="prescription_print.php?id=<?php echo $p['id']; ?>" target="_blank" class="btn btn-sm btn-outline-primary rounded-pill px-3"><i class="fas fa-print me-1"></i>Print/View</a>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                    <?php else: ?><tr><td colspan="5" class="text-center py-5 text-muted">No prescriptions issued yet.</td></tr><?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- New Prescription Modal -->
<div class="modal fade" id="newPrescModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-xl modal-dialog-centered"><div class="modal-content border-0 shadow-lg rounded-4">
    <div class="modal-header border-0 bg-light"><h5 class="modal-title fw-bold"><i class="fas fa-prescription text-success me-2"></i>Create Prescription</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
    <form method="POST"><div class="modal-body p-4">
        <input type="hidden" name="action" value="save">
        <div class="row g-3 mb-4">
            <div class="col-md-6">
                <div class="form-floating shadow-sm">
                    <select class="form-select rounded-3" name="appointment_id" id="apptSelect" required onchange="fillPatient(this)">
                        <option value="" disabled selected>Select Appointment...</option>
                        <?php if ($confirmed_appts): while ($a = $confirmed_appts->fetch_assoc()): ?>
                        <option value="<?php echo $a['id']; ?>" data-pid="<?php echo $a['patient_id']; ?>">
                            <?php echo htmlspecialchars($a['patient_name']); ?> &mdash; <?php echo date('M d, Y h:i A', strtotime($a['appointment_date'])); ?>
                        </option>
                        <?php endwhile; endif; ?>
                    </select>
                    <label>Select Appointment</label>
                </div>
            </div>
            <div class="col-md-6">
                <div class="form-floating shadow-sm">
                    <textarea class="form-control rounded-3" name="notes" placeholder="Clinical notes" style="height:60px;"></textarea>
                    <label>Clinical Notes</label>
                </div>
            </div>
        </div>
        <input type="hidden" name="patient_id" id="patientIdInput" value="">

        <h6 class="fw-bold mb-3 text-secondary"><i class="fas fa-pills me-2"></i>Medicines</h6>
        <div id="medicinesContainer">
            <div class="row g-2 mb-2 medicine-row align-items-center">
                <div class="col-md-3"><input type="text" class="form-control rounded-3 shadow-sm" name="medicine_name[]" placeholder="Medicine Name" required></div>
                <div class="col-md-3"><input type="text" class="form-control rounded-3 shadow-sm" name="dosage[]" placeholder="Dosage (e.g. 500mg)"></div>
                <div class="col-md-3"><input type="text" class="form-control rounded-3 shadow-sm" name="frequency[]" placeholder="Frequency (e.g. 3x/day)"></div>
                <div class="col-md-2"><input type="text" class="form-control rounded-3 shadow-sm" name="duration[]" placeholder="Duration (e.g. 5 days)"></div>
                <div class="col-md-1"><button type="button" class="btn btn-outline-danger btn-sm rounded-circle" onclick="removeRow(this)"><i class="fas fa-times"></i></button></div>
            </div>
        </div>
        <button type="button" class="btn btn-outline-success btn-sm rounded-pill mt-2" onclick="addMedicineRow()"><i class="fas fa-plus me-1"></i>Add Medicine</button>
    </div>
    <div class="modal-footer border-0 bg-light"><button type="button" class="btn btn-secondary rounded-pill px-4" data-bs-dismiss="modal">Cancel</button><button type="submit" class="btn btn-success rounded-pill px-4">Save Prescription <i class="fas fa-check ms-2"></i></button></div>
    </form>
  </div></div>
</div>

<script>
function fillPatient(sel) {
    document.getElementById('patientIdInput').value = sel.options[sel.selectedIndex].getAttribute('data-pid');
}
function addMedicineRow() {
    const c = document.getElementById('medicinesContainer');
    const row = `<div class="row g-2 mb-2 medicine-row align-items-center">
        <div class="col-md-3"><input type="text" class="form-control rounded-3 shadow-sm" name="medicine_name[]" placeholder="Medicine Name"></div>
        <div class="col-md-3"><input type="text" class="form-control rounded-3 shadow-sm" name="dosage[]" placeholder="Dosage"></div>
        <div class="col-md-3"><input type="text" class="form-control rounded-3 shadow-sm" name="frequency[]" placeholder="Frequency"></div>
        <div class="col-md-2"><input type="text" class="form-control rounded-3 shadow-sm" name="duration[]" placeholder="Duration"></div>
        <div class="col-md-1"><button type="button" class="btn btn-outline-danger btn-sm rounded-circle" onclick="removeRow(this)"><i class="fas fa-times"></i></button></div>
    </div>`;
    c.insertAdjacentHTML('beforeend', row);
}
function removeRow(btn) {
    const rows = document.querySelectorAll('.medicine-row');
    if (rows.length > 1) btn.closest('.medicine-row').remove();
}
</script>

<?php require_once '../includes/footer.php'; ?>
