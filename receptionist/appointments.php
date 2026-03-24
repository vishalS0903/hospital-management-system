<?php
require_once '../config/db.php';
require_once '../includes/functions.php';

check_login();
check_role(['receptionist']);

$conn = getDB();

if (isset($_GET['action']) && $_GET['action'] == 'update' && isset($_GET['id']) && isset($_GET['status'])) {
    $id = (int)$_GET['id'];
    $status = sanitize_input($_GET['status']);
    if (in_array($status, ['pending', 'confirmed', 'completed', 'cancelled'])) {
        $conn->query("UPDATE appointments SET status = '$status' WHERE id = $id");
    }
    redirect('/receptionist/appointments.php');
}

$query = "SELECT a.id, a.appointment_date, a.status, a.reason, p.name as patient_name, d.name as doctor_name 
          FROM appointments a
          JOIN users p ON a.patient_id = p.id
          JOIN users d ON a.doctor_id = d.id
          ORDER BY a.appointment_date DESC LIMIT 50";
$appointments = $conn->query($query);

require_once '../includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4 border-bottom pb-3">
    <div>
        <h2 class="fw-bold text-warning border-dark"><i class="fas fa-calendar-alt me-2"></i>All Appointments</h2>
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb mb-0">
                <li class="breadcrumb-item"><a href="dashboard.php" class="text-decoration-none">Dashboard</a></li>
                <li class="breadcrumb-item active" aria-current="page">Appointments</li>
            </ol>
        </nav>
    </div>
</div>

<div class="card shadow-sm border-0 rounded-4 mb-5">
    <div class="card-body p-0">
        <div class="table-responsive" style="overflow: visible;">
            <table class="table table-hover align-middle mb-0 text-nowrap">
                <thead class="bg-light">
                    <tr>
                        <th class="border-0 ps-4 py-3">Date & Time</th>
                        <th class="border-0 py-3">Patient Name</th>
                        <th class="border-0 py-3">Doctor Assigned</th>
                        <th class="border-0 py-3">Status</th>
                        <th class="border-0 py-3 text-end pe-4">Manage Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($appointments && $appointments->num_rows > 0): ?>
                        <?php while ($row = $appointments->fetch_assoc()): ?>
                            <tr>
                                <td class="ps-4 py-3 text-dark fw-bold">
                                    <i class="far fa-clock text-muted me-1"></i><?php echo date('M d, Y h:i A', strtotime($row['appointment_date'])); ?>
                                </td>
                                <td><?php echo htmlspecialchars($row['patient_name']); ?></td>
                                <td><i class="fas fa-user-md text-primary me-1"></i>Dr. <?php echo htmlspecialchars($row['doctor_name']); ?></td>
                                <td>
                                    <?php 
                                        $bc = 'bg-warning text-dark';
                                        if ($row['status'] == 'confirmed') $bc = 'bg-success';
                                        elseif ($row['status'] == 'completed') $bc = 'bg-info text-dark';
                                        elseif ($row['status'] == 'cancelled') $bc = 'bg-danger';
                                    ?>
                                    <span class="badge rounded-pill <?php echo $bc; ?> px-3 py-2"><?php echo ucfirst($row['status']); ?></span>
                                </td>
                                <td class="text-end pe-4">
                                    <div class="btn-group">
                                        <button type="button" class="btn btn-sm btn-outline-secondary dropdown-toggle rounded-pill px-3" data-bs-toggle="dropdown" aria-expanded="false">
                                          Action
                                        </button>
                                        <ul class="dropdown-menu dropdown-menu-end shadow border-0">
                                            <li><a class="dropdown-item fw-medium text-success" href="appointments.php?action=update&id=<?php echo $row['id']; ?>&status=confirmed"><i class="fas fa-check-circle me-2"></i>Confirm</a></li>
                                            <li><a class="dropdown-item fw-medium text-danger" href="appointments.php?action=update&id=<?php echo $row['id']; ?>&status=cancelled"><i class="fas fa-times-circle me-2"></i>Cancel</a></li>
                                            <li><hr class="dropdown-divider"></li>
                                            <li><a class="dropdown-item fw-medium text-info" href="appointments.php?action=update&id=<?php echo $row['id']; ?>&status=completed"><i class="fas fa-flag-checkered me-2"></i>Mark Completed</a></li>
                                        </ul>
                                    </div>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr><td colspan="5" class="text-center py-5 text-muted">No appointments found.</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php require_once '../includes/footer.php'; ?>
