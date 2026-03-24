<?php
require_once '../config/db.php';
require_once '../includes/functions.php';
check_login();
check_role(['receptionist']);

$conn = getDB();
$today = date('Y-m-d');
$message = '';

// Generate/assign token
if (isset($_GET['tokenize'])) {
    $aid = (int)$_GET['tokenize'];
    // Get next token for today
    $res = $conn->query("SELECT COALESCE(MAX(token_number), 0)+1 as next FROM queue_tokens WHERE queue_date='$today'");
    $next_token = $res->fetch_assoc()['next'];
    // Check if already has a token
    $exists = $conn->query("SELECT id FROM queue_tokens WHERE appointment_id=$aid AND queue_date='$today'")->num_rows;
    if (!$exists) {
        $conn->query("INSERT INTO queue_tokens (appointment_id, token_number, queue_date) VALUES ($aid, $next_token, '$today')");
        $conn->query("UPDATE appointments SET token_number=$next_token WHERE id=$aid");
    }
    redirect('/receptionist/queue.php');
}

// Update token status
if (isset($_GET['status']) && isset($_GET['id'])) {
    $tid    = (int)$_GET['id'];
    $status = sanitize_input($_GET['status']);
    if (in_array($status, ['waiting','serving','done','skipped'])) {
        $conn->query("UPDATE queue_tokens SET status='$status' WHERE id=$tid");
    }
    redirect('/receptionist/queue.php');
}

// Today's appointments without a token
$unqueued = $conn->query("SELECT a.id, u_p.name as patient_name, u_d.name as doctor_name, a.appointment_date, a.status FROM appointments a JOIN users u_p ON a.patient_id=u_p.id JOIN users u_d ON a.doctor_id=u_d.id WHERE DATE(a.appointment_date)='$today' AND a.status IN ('confirmed','pending') AND a.token_number IS NULL ORDER BY a.appointment_date");

// Today's queue
$queue = $conn->query("SELECT qt.*, a.appointment_date, u_p.name as patient_name, u_d.name as doctor_name FROM queue_tokens qt JOIN appointments a ON qt.appointment_id=a.id JOIN users u_p ON a.patient_id=u_p.id JOIN users u_d ON a.doctor_id=u_d.id WHERE qt.queue_date='$today' ORDER BY qt.token_number");

// Currently serving
$serving = $conn->query("SELECT qt.token_number, u_p.name as patient_name, u_d.name as doctor_name FROM queue_tokens qt JOIN appointments a ON qt.appointment_id=a.id JOIN users u_p ON a.patient_id=u_p.id JOIN users u_d ON a.doctor_id=u_d.id WHERE qt.queue_date='$today' AND qt.status='serving' LIMIT 1")->fetch_assoc();
$waiting_count = $conn->query("SELECT COUNT(*) as c FROM queue_tokens WHERE queue_date='$today' AND status='waiting'")->fetch_assoc()['c'];

require_once '../includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h2 class="fw-bold mb-0"><i class="fas fa-stream text-info me-2"></i>Queue Management — <?php echo date('M d, Y'); ?></h2>
        <nav aria-label="breadcrumb"><ol class="breadcrumb mb-0 small"><li class="breadcrumb-item"><a href="dashboard.php" class="text-decoration-none">Dashboard</a></li><li class="breadcrumb-item active">Queue</li></ol></nav>
    </div>
</div>

<!-- Live Now Serving -->
<div class="row g-3 mb-4">
    <div class="col-md-4">
        <div class="card border-0 shadow-sm rounded-4 h-100" style="background: linear-gradient(135deg,#1565c0,#0d47a1); color:white;">
            <div class="card-body text-center py-4">
                <small class="text-white-50 fw-bold text-uppercase">Now Serving</small>
                <div class="display-3 fw-bold my-2 text-white"><?php echo $serving ? '#'.$serving['token_number'] : '-'; ?></div>
                <div class="fw-medium"><?php echo $serving ? htmlspecialchars($serving['patient_name']) : 'No one yet'; ?></div>
                <small class="text-white-50"><?php echo $serving ? 'With Dr. '.htmlspecialchars($serving['doctor_name']) : ''; ?></small>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card border-0 shadow-sm rounded-4 h-100">
            <div class="card-body text-center py-4">
                <small class="text-muted fw-bold text-uppercase">Waiting</small>
                <div class="display-3 fw-bold my-2 text-warning"><?php echo $waiting_count; ?></div>
                <div class="text-muted">Patients in Queue</div>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card border-0 shadow-sm rounded-4 h-100">
            <div class="card-header bg-transparent border-0 py-3"><h6 class="fw-bold mb-0">Unqueued Today</h6></div>
            <div class="card-body p-0" style="max-height:130px; overflow-y:auto;">
                <?php if ($unqueued && $unqueued->num_rows > 0): while ($u = $unqueued->fetch_assoc()): ?>
                <div class="d-flex justify-content-between align-items-center px-3 py-2 border-bottom">
                    <div>
                        <div class="fw-medium small"><?php echo htmlspecialchars($u['patient_name']); ?></div>
                        <div class="text-muted" style="font-size:0.75rem;">Dr. <?php echo htmlspecialchars($u['doctor_name']); ?></div>
                    </div>
                    <a href="queue.php?tokenize=<?php echo $u['id']; ?>" class="btn btn-sm btn-outline-primary rounded-pill px-3">Issue Token</a>
                </div>
                <?php endwhile; else: ?><p class="text-muted text-center py-3 small">All issued.</p><?php endif; ?>
            </div>
        </div>
    </div>
</div>

<!-- Queue Table -->
<div class="card border-0 shadow-sm rounded-4 overflow-hidden mb-4">
    <div class="card-header bg-transparent border-0 py-3"><h6 class="fw-bold mb-0"><i class="fas fa-list-ol me-2 text-secondary"></i>Today's Full Queue</h6></div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light"><tr>
                    <th class="border-0 ps-4 py-3">Token #</th>
                    <th class="border-0 py-3">Patient</th>
                    <th class="border-0 py-3">Doctor</th>
                    <th class="border-0 py-3">Status</th>
                    <th class="border-0 py-3 text-end pe-4">Actions</th>
                </tr></thead>
                <tbody>
                    <?php if ($queue && $queue->num_rows > 0): while ($q = $queue->fetch_assoc()): ?>
                    <tr class="<?php if ($q['status']=='serving') echo 'table-primary'; elseif ($q['status']=='done') echo 'opacity-50'; ?>">
                        <td class="ps-4 fw-bold fs-5">#<?php echo str_pad($q['token_number'], 3, '0', STR_PAD_LEFT); ?></td>
                        <td><?php echo htmlspecialchars($q['patient_name']); ?></td>
                        <td class="text-muted">Dr. <?php echo htmlspecialchars($q['doctor_name']); ?></td>
                        <td><?php echo get_status_badge($q['status']); ?></td>
                        <td class="text-end pe-4">
                            <div class="btn-group btn-group-sm">
                                <?php if ($q['status']=='waiting'): ?><a href="queue.php?status=serving&id=<?php echo $q['id']; ?>" class="btn btn-outline-primary rounded-pill px-3"><i class="fas fa-play me-1"></i>Call</a><?php endif; ?>
                                <?php if ($q['status']=='serving'): ?><a href="queue.php?status=done&id=<?php echo $q['id']; ?>" class="btn btn-outline-success rounded-pill px-3"><i class="fas fa-check me-1"></i>Done</a><?php endif; ?>
                                <?php if (in_array($q['status'],['waiting'])): ?><a href="queue.php?status=skipped&id=<?php echo $q['id']; ?>" class="btn btn-outline-secondary rounded-pill px-3 ms-1">Skip</a><?php endif; ?>
                            </div>
                        </td>
                    </tr>
                    <?php endwhile; else: ?>
                    <tr><td colspan="5" class="text-center py-5 text-muted">No queue for today yet.</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
<?php require_once '../includes/footer.php'; ?>
