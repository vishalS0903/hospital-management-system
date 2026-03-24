<?php
require_once '../config/db.php';
require_once '../includes/functions.php';
check_login();
check_role(['doctor', 'patient']);

$conn = getDB();
$id = (int)($_GET['id'] ?? 0);
$user_id = (int)$_SESSION['user_id'];
$role = $_SESSION['role'];

$where_cond = ($role === 'patient') ? "p.patient_id = $user_id" : "p.doctor_id = $user_id";

$p = $conn->query("SELECT p.*, u_pat.name as patient_name, u_doc.name as doctor_name, a.appointment_date, pat.dob, pat.blood_group FROM prescriptions p JOIN users u_pat ON p.patient_id=u_pat.id JOIN users u_doc ON p.doctor_id=u_doc.id JOIN appointments a ON p.appointment_id=a.id LEFT JOIN patients pat ON p.patient_id=pat.user_id WHERE p.id=$id AND $where_cond")->fetch_assoc();

if (!$p) { echo "Prescription not found or access denied."; exit(); }

$items = $conn->query("SELECT * FROM prescription_items WHERE prescription_id=$id");
$presc_doc_id = (int)$p['doctor_id'];
$doc   = $conn->query("SELECT d.specialization, d.department FROM doctors d WHERE d.user_id=$presc_doc_id")->fetch_assoc();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Prescription #<?php echo str_pad($id, 5, '0', STR_PAD_LEFT); ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Inter:wght@300;400;600;700&display=swap');
        body { font-family: 'Inter', sans-serif; background: #f8f9fa; }
        .rx-page { max-width: 750px; margin: 30px auto; background: white; padding: 40px; border-radius: 16px; box-shadow: 0 4px 30px rgba(0,0,0,0.08); }
        .rx-header { border-bottom: 3px solid #1565c0; padding-bottom: 20px; margin-bottom: 24px; }
        .rx-title { font-size: 2.5rem; font-weight: 700; color: #1565c0; }
        .medicine-table th { background: #e3f2fd; color: #1565c0; font-size: 0.85rem; text-transform: uppercase; }
        .rx-footer { border-top: 2px solid #e9ecef; padding-top: 20px; margin-top: 30px; }
        @media print {
            body { background: white; }
            .rx-page { box-shadow: none; margin: 0; border-radius: 0; }
            .no-print { display: none !important; }
        }
    </style>
</head>
<body>
<div class="rx-page">
    <!-- Header -->
    <div class="rx-header d-flex justify-content-between align-items-start">
        <div>
            <div class="rx-title"><i class="fas fa-hospital-alt me-2" style="font-size:1.8rem;"></i>HMS Clinic</div>
            <div class="text-muted small">Hospital Management System</div>
            <div class="text-muted small">24/7 Emergency: +91 98765 43210</div>
        </div>
        <div class="text-end">
            <div class="fw-bold">Prescription #<?php echo str_pad($id, 5, '0', STR_PAD_LEFT); ?></div>
            <div class="text-muted small">Date: <?php echo date('F j, Y'); ?></div>
            <div class="text-muted small">Appt: <?php echo date('M d, Y', strtotime($p['appointment_date'])); ?></div>
        </div>
    </div>

    <!-- Doctor & Patient Info -->
    <div class="row mb-4">
        <div class="col-md-6">
            <div class="p-3 rounded-3 bg-light border-start border-3 border-primary">
                <div class="text-muted small fw-bold text-uppercase mb-1">Prescribing Doctor</div>
                <div class="fw-bold fs-6"><?php echo htmlspecialchars($p['doctor_name']); ?></div>
                <div class="text-muted small"><?php echo htmlspecialchars($doc['specialization'] ?? ''); ?></div>
                <div class="text-muted small"><?php echo htmlspecialchars($doc['department'] ?? ''); ?> Department</div>
            </div>
        </div>
        <div class="col-md-6">
            <div class="p-3 rounded-3 bg-light border-start border-3 border-success">
                <div class="text-muted small fw-bold text-uppercase mb-1">Patient</div>
                <div class="fw-bold fs-6"><?php echo htmlspecialchars($p['patient_name']); ?></div>
                <?php if ($p['dob']): ?><div class="text-muted small">DOB: <?php echo date('M d, Y', strtotime($p['dob'])); ?></div><?php endif; ?>
                <?php if ($p['blood_group']): ?><div class="text-muted small">Blood Group: <strong><?php echo $p['blood_group']; ?></strong></div><?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Medicines -->
    <div class="mb-4">
        <h5 class="fw-bold text-primary mb-3"><i class="fas fa-pills me-2"></i>Prescribed Medicines</h5>
        <div class="table-responsive">
            <table class="table medicine-table rounded-3 overflow-hidden border">
                <thead><tr>
                    <th class="py-2 ps-3">#</th>
                    <th class="py-2">Medicine</th>
                    <th class="py-2">Dosage</th>
                    <th class="py-2">Frequency</th>
                    <th class="py-2 pe-3">Duration</th>
                </tr></thead>
                <tbody>
                    <?php $i = 1; while ($item = $items->fetch_assoc()): ?>
                    <tr>
                        <td class="ps-3"><?php echo $i++; ?></td>
                        <td class="fw-medium"><?php echo htmlspecialchars($item['medicine_name']); ?></td>
                        <td><?php echo htmlspecialchars($item['dosage'] ?? '-'); ?></td>
                        <td><?php echo htmlspecialchars($item['frequency'] ?? '-'); ?></td>
                        <td class="pe-3"><?php echo htmlspecialchars($item['duration'] ?? '-'); ?></td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Notes -->
    <?php if ($p['notes']): ?>
    <div class="mb-4 p-3 rounded-3 bg-warning bg-opacity-10 border border-warning">
        <div class="fw-bold small text-uppercase text-warning-emphasis mb-1"><i class="fas fa-sticky-note me-1"></i>Clinical Notes</div>
        <div><?php echo nl2br(htmlspecialchars($p['notes'])); ?></div>
    </div>
    <?php endif; ?>

    <!-- Footer / Signature -->
    <div class="rx-footer d-flex justify-content-between align-items-end">
        <div class="text-muted small">
            <i class="fas fa-stamp me-1"></i>Issued digitally via HMS Portal<br>
            Valid for pharmacy dispensing.
        </div>
        <div class="text-center">
            <div style="border-top: 1px solid #333; padding-top:5px; min-width:150px;">
                <strong><?php echo htmlspecialchars($p['doctor_name']); ?></strong><br>
                <small class="text-muted"><?php echo htmlspecialchars($doc['specialization'] ?? 'Doctor'); ?></small>
            </div>
        </div>
    </div>

    <!-- Print Button -->
    <div class="text-center mt-4 no-print">
        <button onclick="window.print()" class="btn btn-primary rounded-pill px-5"><i class="fas fa-print me-2"></i>Print Prescription</button>
        <button onclick="window.close()" class="btn btn-outline-secondary rounded-pill px-4 ms-2">Close</button>
    </div>
</div>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</body>
</html>
