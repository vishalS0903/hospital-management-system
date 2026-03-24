<?php
require_once '../config/db.php';
require_once '../includes/functions.php';

check_login();
check_role(['doctor']);

require_once '../includes/header.php';
$conn = getDB();
$doctor_id = $_SESSION['user_id'];

// Get upcoming appointments
$stmt = $conn->prepare("
    SELECT a.id, a.appointment_date, a.status, a.reason, p.name as patient_name, pt.phone 
    FROM appointments a
    JOIN users p ON a.patient_id = p.id
    LEFT JOIN patients pt ON p.id = pt.user_id
    WHERE a.doctor_id = ? AND a.appointment_date >= CURDATE()
    ORDER BY a.appointment_date ASC LIMIT 10
");
$stmt->bind_param("i", $doctor_id);
$stmt->execute();
$appointments = $stmt->get_result();
?>

<div class="d-flex justify-content-between align-items-center mb-4 border-bottom pb-3">
    <h2 class="fw-bold text-success"><i class="fas fa-stethoscope me-2"></i>Doctor Dashboard</h2>
    <a href="appointments.php" class="btn btn-outline-success"><i class="fas fa-calendar-alt me-2"></i>My Schedule</a>
</div>

<div class="card shadow-sm border-0 mb-4">
    <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
        <h5 class="mb-0 fw-bold"><i class="fas fa-calendar-check me-2 text-primary"></i>Upcoming Appointments</h5>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover table-custom mb-0 align-middle">
                <thead>
                    <tr>
                        <th class="border-top-0 border-0 ps-4">Patient</th>
                        <th class="border-top-0 border-0">Contact</th>
                        <th class="border-top-0 border-0">Date & Time</th>
                        <th class="border-top-0 border-0">Reason</th>
                        <th class="border-top-0 border-0">Status</th>
                        <th class="border-top-0 border-0 text-end pe-4">Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($appointments->num_rows > 0): ?>
                        <?php while ($row = $appointments->fetch_assoc()): ?>
                            <tr>
                                <td class="ps-4 fw-medium"><?php echo htmlspecialchars($row['patient_name']); ?></td>
                                <td><?php echo htmlspecialchars($row['phone'] ?? 'N/A'); ?></td>
                                <td>
                                    <div class="d-flex align-items-center">
                                        <div class="bg-light rounded p-2 text-center me-2 border">
                                            <div class="small fw-bold text-primary"><?php echo date('M', strtotime($row['appointment_date'])); ?></div>
                                            <div class="fs-5 fw-bold lh-1"><?php echo date('d', strtotime($row['appointment_date'])); ?></div>
                                        </div>
                                        <div>
                                            <div class="fw-medium"><?php echo date('h:i A', strtotime($row['appointment_date'])); ?></div>
                                            <div class="small text-muted"><?php echo date('l', strtotime($row['appointment_date'])); ?></div>
                                        </div>
                                    </div>
                                </td>
                                <td><?php echo htmlspecialchars($row['reason']); ?></td>
                                <td>
                                    <?php 
                                        $badgeClass = 'bg-warning text-dark';
                                        if ($row['status'] == 'confirmed') $badgeClass = 'bg-success';
                                        elseif ($row['status'] == 'completed') $badgeClass = 'bg-info text-dark';
                                        elseif ($row['status'] == 'cancelled') $badgeClass = 'bg-danger';
                                    ?>
                                    <span class="badge rounded-pill <?php echo $badgeClass; ?>"><?php echo ucfirst($row['status']); ?></span>
                                </td>
                                <td class="text-end pe-4">
                                    <a href="appointments.php" class="btn btn-sm btn-outline-success"><i class="fas fa-list"></i> Manage Details</a>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr><td colspan="6" class="text-center py-4 text-muted"><i class="fas fa-calendar-times fs-4 d-block mb-2"></i>No upcoming appointments</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php require_once '../includes/footer.php'; ?>
