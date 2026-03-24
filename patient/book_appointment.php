<?php
require_once '../config/db.php';
require_once '../includes/functions.php';

check_login();
check_role(['patient']);

$conn = getDB();
$patient_id = $_SESSION['user_id'];
$success = $error = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $doctor_id = sanitize_input($_POST['doctor_id']);
    $date = sanitize_input($_POST['appointment_date']);
    $time = sanitize_input($_POST['appointment_time']);
    $reason = sanitize_input($_POST['reason']);

    $datetime = $date . ' ' . $time;

    $stmt = $conn->prepare("INSERT INTO appointments (patient_id, doctor_id, appointment_date, reason) VALUES (?, ?, ?, ?)");
    $stmt->bind_param("iiss", $patient_id, $doctor_id, $datetime, $reason);
    
    if ($stmt->execute()) {
        $success = "Appointment booked successfully!";
    } else {
        $error = "Failed to book appointment.";
    }
}

// Get doctors list
$doctors = $conn->query("SELECT u.id, u.name, d.specialization FROM users u JOIN doctors d ON u.id = d.user_id WHERE u.role = 'doctor'");

require_once '../includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4 border-bottom pb-3">
    <h2 class="fw-bold text-primary"><i class="fas fa-calendar-plus me-2"></i>Book an Appointment</h2>
    <a href="dashboard.php" class="btn btn-outline-secondary"><i class="fas fa-arrow-left me-2"></i>Back to Dashboard</a>
</div>

<div class="row justify-content-center">
    <div class="col-md-8">
        <div class="card shadow-lg border-0 rounded-4">
            <div class="card-body p-5">
                <?php if ($success): ?>
                    <div class="alert alert-success"><i class="fas fa-check-circle me-2"></i><?php echo $success; ?></div>
                <?php endif; ?>
                <?php if ($error): ?>
                    <div class="alert alert-danger"><i class="fas fa-exclamation-circle me-2"></i><?php echo $error; ?></div>
                <?php endif; ?>

                <form method="POST">
                    <div class="mb-4">
                        <label class="form-label fw-bold text-secondary">Select Doctor</label>
                        <select name="doctor_id" class="form-select form-select-lg" required>
                            <option value="">Choose a specialist...</option>
                            <?php while ($doc = $doctors->fetch_assoc()): ?>
                                <option value="<?php echo $doc['id']; ?>">Dr. <?php echo htmlspecialchars($doc['name']); ?> (<?php echo htmlspecialchars($doc['specialization'] ?? ''); ?>)</option>
                            <?php endwhile; ?>
                        </select>
                    </div>
                    
                    <div class="row mb-4">
                        <div class="col-md-6 mb-3 mb-md-0">
                            <label class="form-label fw-bold text-secondary">Date</label>
                            <input type="date" name="appointment_date" class="form-control form-control-lg" required min="<?php echo date('Y-m-d'); ?>">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-bold text-secondary">Time</label>
                            <input type="time" name="appointment_time" class="form-control form-control-lg" required>
                        </div>
                    </div>

                    <div class="mb-4">
                        <label class="form-label fw-bold text-secondary">Reason for Visit</label>
                        <textarea name="reason" rows="3" class="form-control" placeholder="Briefly describe your symptoms or reason for visit..."></textarea>
                    </div>

                    <div class="d-grid gap-2">
                        <button type="submit" class="btn btn-primary btn-lg rounded-pill shadow-sm"><i class="fas fa-paper-plane me-2"></i>Confirm Booking</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<?php require_once '../includes/footer.php'; ?>
