<?php
require_once '../config/db.php';
require_once '../includes/functions.php';
check_login();
check_role(['patient']);

$conn = getDB();
$patient_id = $_SESSION['user_id'];

// Get all appointments for this patient
$appointments = $conn->query("
    SELECT a.id, a.appointment_date, a.status, a.reason, a.video_link, a.token_number,
           u.name as doctor_name, d.specialization, d.department
    FROM appointments a
    JOIN users u ON a.doctor_id = u.id
    LEFT JOIN doctors d ON u.id = d.user_id
    WHERE a.patient_id = $patient_id
    ORDER BY a.appointment_date DESC
");

// Cancel appointment
if (isset($_GET['cancel']) && $_GET['cancel']) {
    $aid = (int)$_GET['cancel'];
    $conn->query("UPDATE appointments SET status='cancelled' WHERE id=$aid AND patient_id=$patient_id AND status='pending'");
    log_audit($conn, 'Appointment Cancelled by Patient', "Appointment ID: $aid");
    redirect('/patient/appointments.php');
}

require_once '../includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h2 class="fw-bold mb-0"><i class="fas fa-calendar-alt text-success me-2"></i>My Appointments</h2>
        <nav aria-label="breadcrumb"><ol class="breadcrumb mb-0 small"><li class="breadcrumb-item"><a href="dashboard.php" class="text-decoration-none">Dashboard</a></li><li class="breadcrumb-item active">Appointments</li></ol></nav>
    </div>
    <a href="book_appointment.php" class="btn btn-success rounded-pill px-4"><i class="fas fa-plus me-2"></i>Book New</a>
</div>

<div class="card border-0 shadow-sm rounded-4 overflow-hidden mb-4">
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light"><tr>
                    <th class="border-0 ps-4 py-3">Date & Time</th>
                    <th class="border-0 py-3">Doctor</th>
                    <th class="border-0 py-3">Department</th>
                    <th class="border-0 py-3">Token</th>
                    <th class="border-0 py-3">Status</th>
                    <th class="border-0 py-3 text-end pe-4">Actions</th>
                </tr></thead>
                <tbody>
                    <?php if ($appointments && $appointments->num_rows > 0): ?>
                    <?php while ($a = $appointments->fetch_assoc()): ?>
                    <tr>
                        <td class="ps-4 fw-medium"><?php echo date('M d, Y h:i A', strtotime($a['appointment_date'])); ?></td>
                        <td><?php echo htmlspecialchars($a['doctor_name']); ?><div class="text-muted small"><?php echo htmlspecialchars($a['specialization'] ?? ''); ?></div></td>
                        <td class="text-muted"><?php echo htmlspecialchars($a['department'] ?? '-'); ?></td>
                        <td><?php echo $a['token_number'] ? '<span class="badge bg-primary rounded-pill px-3">#'.$a['token_number'].'</span>' : '-'; ?></td>
                        <td><?php echo get_status_badge($a['status']); ?></td>
                        <td class="text-end pe-4">
                            <div class="d-flex gap-1 justify-content-end">
                                <?php if ($a['video_link'] && in_array($a['status'], ['confirmed'])): ?>
                                <a href="<?php echo htmlspecialchars($a['video_link']); ?>" target="_blank" class="btn btn-sm btn-outline-info rounded-pill px-3"><i class="fas fa-video me-1"></i>Join</a>
                                <?php endif; ?>
                                <?php if ($a['status'] == 'pending'): ?>
                                <a href="appointments.php?cancel=<?php echo $a['id']; ?>" class="btn btn-sm btn-outline-danger rounded-pill px-3" onclick="return confirm('Cancel this appointment?')"><i class="fas fa-times me-1"></i>Cancel</a>
                                <?php endif; ?>
                            </div>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                    <?php else: ?>
                    <tr><td colspan="6" class="text-center py-5 text-muted"><i class="fas fa-calendar-plus fs-2 d-block mb-2 opacity-25"></i>No appointments yet. <a href="book_appointment.php" class="text-decoration-none">Book one!</a></td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php require_once '../includes/footer.php'; ?>
