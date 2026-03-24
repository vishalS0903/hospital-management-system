<?php
require_once '../config/db.php';
require_once '../includes/functions.php';
check_login();
check_role(['doctor']);

$conn = getDB();
$doctor_id = $_SESSION['user_id'];
$message = '';

$days = ['Monday','Tuesday','Wednesday','Thursday','Friday','Saturday','Sunday'];

// Save schedule
if ($_SERVER['REQUEST_METHOD'] == 'POST' && $_POST['action'] == 'save_schedule') {
    $conn->query("DELETE FROM doctor_schedules WHERE doctor_id=$doctor_id");
    $day_list  = $_POST['day'] ?? [];
    $start_arr = $_POST['start_time'] ?? [];
    $end_arr   = $_POST['end_time'] ?? [];
    foreach ($day_list as $i => $day) {
        if (!empty($start_arr[$i]) && !empty($end_arr[$i])) {
            $d = sanitize_input($day);
            $s = sanitize_input($start_arr[$i]);
            $e = sanitize_input($end_arr[$i]);
            $stmt = $conn->prepare("INSERT INTO doctor_schedules (doctor_id, day_of_week, start_time, end_time) VALUES (?,?,?,?)");
            $stmt->bind_param("isss", $doctor_id, $d, $s, $e);
            $stmt->execute();
        }
    }
    log_audit($conn, 'Updated Schedule', "Doctor ID: $doctor_id");
    $message = "<div class='alert alert-success rounded-4 border-0 shadow-sm'>Schedule updated successfully!</div>";
}

// Request leave
if ($_SERVER['REQUEST_METHOD'] == 'POST' && $_POST['action'] == 'request_leave') {
    $leave_date = sanitize_input($_POST['leave_date']);
    $reason     = sanitize_input($_POST['reason']);
    $stmt = $conn->prepare("INSERT INTO leave_requests (doctor_id, leave_date, reason) VALUES (?,?,?)");
    $stmt->bind_param("iss", $doctor_id, $leave_date, $reason);
    $stmt->execute();
    // Notify admin
    $admins = $conn->query("SELECT id FROM users WHERE role='superadmin'");
    while ($a = $admins->fetch_assoc()) {
        add_notification($conn, $a['id'], 'Leave Request', $_SESSION['name'] . " has requested leave on $leave_date.");
    }
    log_audit($conn, 'Requested Leave', "Date: $leave_date");
    $message = "<div class='alert alert-success rounded-4 border-0 shadow-sm'>Leave request submitted!</div>";
}

// Approve / Reject leave (for superadmin access via same page)
if (isset($_GET['leave_action']) && isset($_GET['id'])) {
    $lid    = (int)$_GET['id'];
    $lstatus = sanitize_input($_GET['leave_action']);
    if (in_array($lstatus, ['approved','rejected'])) {
        $conn->query("UPDATE leave_requests SET status='$lstatus' WHERE id=$lid AND doctor_id=$doctor_id");
    }
    redirect('/doctor/schedule.php');
}

$schedules = $conn->query("SELECT * FROM doctor_schedules WHERE doctor_id=$doctor_id ORDER BY FIELD(day_of_week,'Monday','Tuesday','Wednesday','Thursday','Friday','Saturday','Sunday')");
$sched_map = [];
while ($s = $schedules->fetch_assoc()) { $sched_map[$s['day_of_week']] = $s; }

$leaves = $conn->query("SELECT * FROM leave_requests WHERE doctor_id=$doctor_id ORDER BY leave_date DESC LIMIT 10");

require_once '../includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h2 class="fw-bold mb-0"><i class="fas fa-clock text-info me-2"></i>My Schedule & Leave</h2>
        <nav aria-label="breadcrumb"><ol class="breadcrumb mb-0 small"><li class="breadcrumb-item"><a href="dashboard.php" class="text-decoration-none">Dashboard</a></li><li class="breadcrumb-item active">Schedule</li></ol></nav>
    </div>
    <button class="btn btn-warning rounded-pill px-4" data-bs-toggle="modal" data-bs-target="#leaveModal"><i class="fas fa-calendar-times me-2"></i>Request Leave</button>
</div>
<?php echo $message; ?>

<div class="row g-4">
    <!-- Schedule Form -->
    <div class="col-lg-7">
        <div class="card border-0 shadow-sm rounded-4 mb-4">
            <div class="card-header bg-transparent border-0 py-3"><h6 class="fw-bold mb-0"><i class="fas fa-calendar-week text-info me-2"></i>Weekly Schedule</h6></div>
            <div class="card-body p-4">
                <form method="POST">
                    <input type="hidden" name="action" value="save_schedule">
                    <div class="table-responsive">
                        <table class="table align-middle mb-3">
                            <thead class="table-light"><tr>
                                <th class="border-0">Day</th>
                                <th class="border-0">Available</th>
                                <th class="border-0">Start Time</th>
                                <th class="border-0">End Time</th>
                            </tr></thead>
                            <tbody>
                                <?php foreach ($days as $day): $s = $sched_map[$day] ?? null; ?>
                                <tr>
                                    <td class="fw-medium"><?php echo $day; ?><input type="hidden" name="day[]" value="<?php echo $day; ?>"></td>
                                    <td><span class="badge rounded-pill <?php echo $s ? 'bg-success' : 'bg-secondary'; ?>"><?php echo $s ? 'Set' : 'Off'; ?></span></td>
                                    <td><input type="time" class="form-control rounded-3 shadow-sm" name="start_time[]" value="<?php echo $s ? $s['start_time'] : ''; ?>" style="max-width:130px;"></td>
                                    <td><input type="time" class="form-control rounded-3 shadow-sm" name="end_time[]" value="<?php echo $s ? $s['end_time'] : ''; ?>" style="max-width:130px;"></td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                    <p class="text-muted small mb-3"><i class="fas fa-info-circle me-1"></i>Leave Start/End times blank to mark a day as off.</p>
                    <button type="submit" class="btn btn-info text-white rounded-pill px-4 fw-bold"><i class="fas fa-save me-2"></i>Save Schedule</button>
                </form>
            </div>
        </div>
    </div>

    <!-- Leave Requests -->
    <div class="col-lg-5">
        <div class="card border-0 shadow-sm rounded-4">
            <div class="card-header bg-transparent border-0 py-3"><h6 class="fw-bold mb-0"><i class="fas fa-calendar-times text-warning me-2"></i>Leave Requests</h6></div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="table-light"><tr>
                            <th class="border-0 ps-3 py-3">Date</th>
                            <th class="border-0 py-3">Reason</th>
                            <th class="border-0 py-3">Status</th>
                        </tr></thead>
                        <tbody>
                            <?php if ($leaves && $leaves->num_rows > 0): while ($lv = $leaves->fetch_assoc()): ?>
                            <tr>
                                <td class="ps-3"><?php echo date('M d, Y', strtotime($lv['leave_date'])); ?></td>
                                <td class="text-muted small text-truncate" style="max-width:130px;"><?php echo htmlspecialchars($lv['reason']); ?></td>
                                <td><?php echo get_status_badge($lv['status']); ?></td>
                            </tr>
                            <?php endwhile; else: ?>
                            <tr><td colspan="3" class="text-center py-4 text-muted small">No leave requests yet.</td></tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Leave Modal -->
<div class="modal fade" id="leaveModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered"><div class="modal-content border-0 shadow-lg rounded-4">
    <div class="modal-header border-0 bg-light"><h5 class="modal-title fw-bold"><i class="fas fa-calendar-times text-warning me-2"></i>Request Leave</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
    <form method="POST"><div class="modal-body p-4">
        <input type="hidden" name="action" value="request_leave">
        <div class="form-floating mb-3 shadow-sm"><input type="date" class="form-control rounded-3" name="leave_date" min="<?php echo date('Y-m-d'); ?>" required><label>Leave Date</label></div>
        <div class="form-floating shadow-sm"><textarea class="form-control rounded-3" name="reason" placeholder="Reason" style="height:80px;" required></textarea><label>Reason</label></div>
    </div>
    <div class="modal-footer border-0 bg-light"><button type="button" class="btn btn-secondary rounded-pill px-4" data-bs-dismiss="modal">Cancel</button><button type="submit" class="btn btn-warning rounded-pill px-4">Submit Request</button></div>
    </form>
  </div></div>
</div>
<?php require_once '../includes/footer.php'; ?>
