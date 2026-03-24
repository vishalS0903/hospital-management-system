<?php
require_once '../config/db.php';
require_once '../includes/functions.php';

check_login();
check_role(['receptionist']);

$conn = getDB();
$message = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['action']) && $_POST['action'] == 'add') {
    $name = sanitize_input($_POST['name']);
    $email = sanitize_input($_POST['email']);
    $password = password_hash($_POST['password'], PASSWORD_DEFAULT);
    $phone = sanitize_input($_POST['phone']);
    $address = sanitize_input($_POST['address']);

    $check = $conn->query("SELECT id FROM users WHERE email = '$email'");
    if ($check->num_rows > 0) {
        $message = "<div class='alert alert-danger'>Email already exists!</div>";
    } else {
        $stmt = $conn->prepare("INSERT INTO users (name, email, password, role) VALUES (?, ?, ?, 'patient')");
        $stmt->bind_param("sss", $name, $email, $password);
        if ($stmt->execute()) {
            $new_id = $stmt->insert_id;
            $stmt2 = $conn->prepare("INSERT INTO patients (user_id, phone, address) VALUES (?, ?, ?)");
            $stmt2->bind_param("iss", $new_id, $phone, $address);
            $stmt2->execute();
            redirect('/receptionist/patients.php');
        }
    }
}

$query = "SELECT u.id, u.name, u.email, u.created_at, p.phone, p.address FROM users u JOIN patients p ON u.id = p.user_id WHERE u.role = 'patient' ORDER BY u.created_at DESC";
$patients = $conn->query($query);

require_once '../includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4 border-bottom pb-3">
    <div>
        <h2 class="fw-bold text-info"><i class="fas fa-users me-2"></i>Manage Patients</h2>
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb mb-0">
                <li class="breadcrumb-item"><a href="dashboard.php" class="text-decoration-none">Dashboard</a></li>
                <li class="breadcrumb-item active" aria-current="page">Patients</li>
            </ol>
        </nav>
    </div>
    <button class="btn btn-info text-white shadow-sm rounded-pill px-4" data-bs-toggle="modal" data-bs-target="#addPatientModal">
        <i class="fas fa-plus me-2"></i>Add New Patient
    </button>
</div>

<?php echo $message; ?>

<div class="card shadow-sm border-0 rounded-4 overflow-hidden">
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0 text-nowrap">
                <thead class="bg-light">
                    <tr>
                        <th class="border-0 ps-4 py-3">Patient Name</th>
                        <th class="border-0 py-3">Email Address</th>
                        <th class="border-0 py-3">Phone</th>
                        <th class="border-0 py-3">Address</th>
                        <th class="border-0 py-3 text-end pe-4">Registered On</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($patients && $patients->num_rows > 0): ?>
                        <?php while ($p = $patients->fetch_assoc()): ?>
                            <tr>
                                <td class="ps-4 py-3">
                                    <div class="d-flex align-items-center">
                                        <div class="rounded-circle text-white d-flex align-items-center justify-content-center me-3 shadow-sm bg-success" style="width: 45px; height: 45px; font-weight: bold; font-size: 1.2rem;">
                                            <?php echo strtoupper(substr($p['name'], 0, 1)); ?>
                                        </div>
                                        <div class="fw-bold text-dark"><?php echo htmlspecialchars($p['name']); ?></div>
                                    </div>
                                </td>
                                <td class="text-muted"><?php echo htmlspecialchars($p['email']); ?></td>
                                <td class="text-muted"><i class="fas fa-phone-alt me-2 opacity-50"></i><?php echo htmlspecialchars($p['phone'] ?? '-'); ?></td>
                                <td class="text-muted text-truncate" style="max-width:200px;"><?php echo htmlspecialchars($p['address'] ?? '-'); ?></td>
                                <td class="text-muted text-end pe-4"><?php echo date('M d, Y', strtotime($p['created_at'])); ?></td>
                            </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr><td colspan="5" class="text-center py-5 text-muted">No patients found.</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<div class="modal fade" id="addPatientModal" tabindex="-1">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content border-0 shadow-lg rounded-4">
      <div class="modal-header bg-light border-0">
        <h5 class="modal-title fw-bold"><i class="fas fa-user-plus text-info me-2"></i>Register Patient</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <form action="patients.php" method="POST">
        <div class="modal-body p-4">
            <input type="hidden" name="action" value="add">
            <div class="form-floating mb-3 shadow-sm">
                <input type="text" class="form-control rounded-3" name="name" placeholder="Full Name" required>
                <label>Full Name</label>
            </div>
            <div class="form-floating mb-3 shadow-sm">
                <input type="email" class="form-control rounded-3" name="email" placeholder="Email" required>
                <label>Email address</label>
            </div>
            <div class="form-floating mb-3 shadow-sm">
                <input type="password" class="form-control rounded-3" name="password" placeholder="Password" required>
                <label>Temporary Password</label>
            </div>
            <div class="form-floating mb-3 shadow-sm">
                <input type="text" class="form-control rounded-3" name="phone" placeholder="Phone">
                <label>Phone Number</label>
            </div>
            <div class="form-floating shadow-sm">
                <textarea class="form-control rounded-3" name="address" placeholder="Address" style="height: 80px;"></textarea>
                <label>Residential Address</label>
            </div>
        </div>
        <div class="modal-footer border-0 bg-light p-3">
            <button type="button" class="btn btn-secondary rounded-pill px-4 fw-bold" data-bs-dismiss="modal">Cancel</button>
            <button type="submit" class="btn btn-info text-white rounded-pill px-4 fw-bold shadow-sm">Register <i class="fas fa-check ms-2"></i></button>
        </div>
      </form>
    </div>
  </div>
</div>

<?php require_once '../includes/footer.php'; ?>
