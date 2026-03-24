<?php
require_once '../config/db.php';
require_once '../includes/functions.php';

check_login();
check_role(['receptionist']);

require_once '../includes/header.php';
$conn = getDB();

// Fetch today's appointments
$today = date('Y-m-d');
$stmt = $conn->prepare("
    SELECT a.id, a.appointment_date, a.status, a.reason, p.name as patient_name, d.name as doctor_name 
    FROM appointments a
    JOIN users p ON a.patient_id = p.id
    JOIN users d ON a.doctor_id = d.id
    WHERE DATE(a.appointment_date) = ?
    ORDER BY a.appointment_date ASC
");
$stmt->bind_param("s", $today);
$stmt->execute();
$today_appts = $stmt->get_result();

// Count upcoming
$res = $conn->query("SELECT COUNT(*) as cnt FROM appointments WHERE appointment_date >= NOW()");
$upcoming_count = $res->fetch_assoc()['cnt'];
?>

<div class="d-flex justify-content-between align-items-center mb-4 border-bottom pb-3">
    <h2 class="fw-bold text-warning border-dark"><i class="fas fa-desktop me-2"></i>Reception Dashboard</h2>
    <div>
        <a href="patients.php" class="btn btn-primary me-2"><i class="fas fa-user-plus me-2"></i>Add Patient</a>
        <a href="appointments.php" class="btn btn-outline-warning text-dark"><i class="fas fa-calendar-plus me-2"></i>All Appointments</a>
    </div>
</div>

<div class="row mb-4">
    <div class="col-md-6 mb-4 mb-md-0">
        <div class="card bg-info text-white h-100 shadow-sm border-0 rounded-4" style="background: linear-gradient(135deg, #17a2b8 0%, #117a8b 100%) !important;">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h5 class="card-title fw-bold mb-0">Today's Appointments</h5>
                    <div class="bg-white rounded-circle text-info d-flex align-items-center justify-content-center" style="width: 45px; height: 45px;">
                        <i class="fas fa-calendar-day fs-5"></i>
                    </div>
                </div>
                <h1 class="display-3 fw-bold mb-0"><?php echo $today_appts->num_rows; ?></h1>
            </div>
        </div>
    </div>
    <div class="col-md-6">
        <div class="card bg-light text-dark h-100 shadow-sm border-0 rounded-4 border-start border-5 border-primary">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h5 class="card-title fw-bold text-muted mb-0">Total Upcoming</h5>
                    <div class="bg-primary bg-opacity-10 rounded-circle text-primary d-flex align-items-center justify-content-center" style="width: 45px; height: 45px;">
                        <i class="fas fa-chart-line fs-5"></i>
                    </div>
                </div>
                <h1 class="display-3 fw-bold text-primary mb-0"><?php echo $upcoming_count; ?></h1>
            </div>
        </div>
    </div>
</div>

<div class="card shadow-sm border-0">
    <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
        <h5 class="mb-0 fw-bold"><i class="fas fa-clock text-warning me-2"></i>Today's Schedule (<?php echo date('M d, Y'); ?>)</h5>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover table-custom mb-0 align-middle">
                <thead>
                    <tr>
                        <th class="border-0 ps-4">Time</th>
                        <th class="border-0">Patient Name</th>
                        <th class="border-0">Doctor Assigned</th>
                        <th class="border-0">Reason</th>
                        <th class="border-0">Status</th>
                        <th class="border-0 text-end pe-4">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($today_appts->num_rows > 0): ?>
                        <?php while ($row = $today_appts->fetch_assoc()): ?>
                            <tr>
                                <td class="ps-4 fw-bold text-primary"><?php echo date('h:i A', strtotime($row['appointment_date'])); ?></td>
                                <td class="fw-medium text-dark"><?php echo htmlspecialchars($row['patient_name']); ?></td>
                                <td>Dr. <?php echo htmlspecialchars($row['doctor_name']); ?></td>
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
                                    <a href="appointments.php" class="btn btn-sm btn-outline-secondary"><i class="fas fa-tasks"></i> Manage</a>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr><td colspan="6" class="text-center py-5 text-muted"><i class="fas fa-bed fs-1 d-block mb-3 text-light"></i>No appointments scheduled for today.</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php require_once '../includes/footer.php'; ?>
