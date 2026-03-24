<?php
require_once '../config/db.php';
require_once '../includes/functions.php';

check_login();
check_role(['patient']);

require_once '../includes/header.php';
$conn = getDB();
$patient_id = $_SESSION['user_id'];

// Get appointments for patient
$stmt = $conn->prepare("
    SELECT a.id, a.appointment_date, a.status, a.reason, d.name as doctor_name, dt.specialization 
    FROM appointments a
    JOIN users d ON a.doctor_id = d.id
    LEFT JOIN doctors dt ON d.id = dt.user_id
    WHERE a.patient_id = ?
    ORDER BY a.appointment_date DESC
");
$stmt->bind_param("i", $patient_id);
$stmt->execute();
$appointments = $stmt->get_result();

$upcoming = [];
$past = [];
$now = new DateTime();

while ($row = $appointments->fetch_assoc()) {
    $appt_date = new DateTime($row['appointment_date']);
    if ($appt_date >= $now && in_array($row['status'], ['pending', 'confirmed'])) {
        $upcoming[] = $row;
    } else {
        $past[] = $row;
    }
}
?>

<div class="d-flex justify-content-between align-items-center mb-4 border-bottom pb-3">
    <h2 class="fw-bold text-primary"><i class="fas fa-user-circle me-2"></i>Patient Dashboard</h2>
    <a href="book_appointment.php" class="btn btn-primary rounded-pill shadow-sm"><i class="fas fa-plus me-2"></i>Book Appointment</a>
</div>

<div class="row gx-4">
    <div class="col-lg-8">
        <div class="card shadow-sm border-0 mb-4 rounded-4 overflow-hidden">
            <div class="card-header bg-white py-3 border-bottom-0 d-flex justify-content-between align-items-center">
                <h5 class="mb-0 fw-bold"><i class="fas fa-calendar-check text-success me-2"></i>Upcoming Appointments</h5>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover mb-0 align-middle">
                        <thead class="bg-light text-muted">
                            <tr>
                                <th class="border-0 ps-4">Date & Time</th>
                                <th class="border-0">Doctor</th>
                                <th class="border-0">Reason</th>
                                <th class="border-0 text-center pe-4">Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (count($upcoming) > 0): ?>
                                <?php foreach ($upcoming as $row): ?>
                                    <tr>
                                        <td class="ps-4">
                                            <div class="d-flex align-items-center">
                                                <div class="bg-primary bg-opacity-10 text-primary rounded p-2 text-center me-3 border border-primary border-opacity-25" style="min-width:60px;">
                                                    <div class="small fw-bold text-uppercase"><?php echo date('M', strtotime($row['appointment_date'])); ?></div>
                                                    <div class="fs-4 fw-bold lh-1"><?php echo date('d', strtotime($row['appointment_date'])); ?></div>
                                                </div>
                                                <div>
                                                    <div class="fw-bold text-dark"><?php echo date('h:i A', strtotime($row['appointment_date'])); ?></div>
                                                    <div class="small text-muted"><i class="far fa-clock me-1"></i><?php echo date('l', strtotime($row['appointment_date'])); ?></div>
                                                </div>
                                            </div>
                                        </td>
                                        <td>
                                            <div class="fw-bold text-dark">Dr. <?php echo htmlspecialchars($row['doctor_name']); ?></div>
                                            <div class="small text-muted"><?php echo htmlspecialchars($row['specialization'] ?? 'General'); ?></div>
                                        </td>
                                        <td class="text-secondary"><?php echo htmlspecialchars($row['reason']); ?></td>
                                        <td class="text-center pe-4">
                                            <?php 
                                                $badgeClass = 'bg-warning text-dark';
                                                if ($row['status'] == 'confirmed') $badgeClass = 'bg-success';
                                            ?>
                                            <span class="badge rounded-pill <?php echo $badgeClass; ?> px-3 py-2 shadow-sm"><?php echo ucfirst($row['status']); ?></span>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr><td colspan="4" class="text-center py-5 text-muted"><i class="far fa-calendar-times fs-2 d-block mb-3 text-light"></i>No upcoming appointments</td></tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
        
        <div class="card shadow-sm border-0 mb-4 rounded-4">
            <div class="card-header bg-white py-3 border-bottom-0">
                <h5 class="mb-0 fw-bold text-secondary"><i class="fas fa-history me-2"></i>Past Appointments</h5>
            </div>
            <div class="card-body p-0">
                <ul class="list-group list-group-flush rounded-bottom-4">
                    <?php if (count($past) > 0): ?>
                        <?php foreach (array_slice($past, 0, 5) as $row): ?>
                            <li class="list-group-item px-4 py-3 d-flex justify-content-between align-items-center">
                                <div>
                                    <h6 class="mb-1 fw-bold text-dark">Dr. <?php echo htmlspecialchars($row['doctor_name']); ?> <small class="text-muted fw-normal ms-2">(<?php echo date('M d, Y', strtotime($row['appointment_date'])); ?>)</small></h6>
                                    <p class="mb-0 small text-muted text-truncate" style="max-width: 300px;"><i class="fas fa-notes-medical me-1"></i><?php echo htmlspecialchars($row['reason']); ?></p>
                                </div>
                                <div>
                                    <?php 
                                        $badgeClass = 'bg-secondary';
                                        if ($row['status'] == 'completed') $badgeClass = 'bg-info text-dark';
                                        elseif ($row['status'] == 'cancelled') $badgeClass = 'bg-danger';
                                    ?>
                                    <span class="badge <?php echo $badgeClass; ?>"><?php echo ucfirst($row['status']); ?></span>
                                </div>
                            </li>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <li class="list-group-item px-4 py-4 text-center text-muted">No history found</li>
                    <?php endif; ?>
                </ul>
            </div>
        </div>
    </div>
    
    <div class="col-lg-4">
        <div class="card shadow-sm border-0 rounded-4 bg-primary text-white mb-4" style="background: linear-gradient(135deg, #0d6efd 0%, #0a58ca 100%) !important;">
            <div class="card-body p-4 text-center">
                <div class="bg-white bg-opacity-25 rounded-circle d-inline-flex align-items-center justify-content-center mb-3" style="width: 80px; height: 80px;">
                    <i class="fas fa-heartbeat fa-3x text-white"></i>
                </div>
                <h4 class="fw-bold mb-2">Need a Doctor?</h4>
                <p class="mb-4 text-white-50">Book your appointment online easily. Choose your preferred doctor and time.</p>
                <a href="book_appointment.php" class="btn btn-light text-primary fw-bold rounded-pill px-4 shadow-sm w-100">Book Now <i class="fas fa-arrow-right ms-2"></i></a>
            </div>
        </div>
        
        <div class="card shadow-sm border-0 rounded-4">
            <div class="card-body p-4">
                <h5 class="fw-bold border-bottom pb-2 mb-3"><i class="fas fa-info-circle text-primary me-2"></i>Health Tips</h5>
                <ul class="list-unstyled mb-0 text-muted small lh-lg">
                    <li><i class="fas fa-check text-success me-2"></i> Drink at least 8 glasses of water daily.</li>
                    <li><i class="fas fa-check text-success me-2"></i> Exercise for 30 minutes.</li>
                    <li><i class="fas fa-check text-success me-2"></i> Eat a balanced diet.</li>
                    <li><i class="fas fa-check text-success me-2"></i> Get 7-8 hours of sleep.</li>
                </ul>
            </div>
        </div>
    </div>
</div>

<?php require_once '../includes/footer.php'; ?>
