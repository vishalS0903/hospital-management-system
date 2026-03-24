<?php
require_once '../config/db.php';
require_once '../includes/functions.php';
check_login();
check_role(['superadmin']);

$conn = getDB();
$message = '';
$departments_list = $conn->query("SELECT id, name FROM departments ORDER BY name");

// Handle add user
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['action']) && $_POST['action'] == 'add') {
    $name  = sanitize_input($_POST['name']);
    $email = sanitize_input($_POST['email']);
    $password = password_hash($_POST['password'], PASSWORD_DEFAULT);
    $role  = sanitize_input($_POST['role']);

    $check = $conn->query("SELECT id FROM users WHERE email = '$email'");
    if ($check->num_rows > 0) {
        $message = "<div class='alert alert-danger rounded-4 border-0 shadow-sm'>Email already exists!</div>";
    } else {
        $stmt = $conn->prepare("INSERT INTO users (name, email, password, role) VALUES (?, ?, ?, ?)");
        $stmt->bind_param("ssss", $name, $email, $password, $role);
        if ($stmt->execute()) {
            $new_id = $stmt->insert_id;
            if ($role === 'doctor') {
                $spec   = sanitize_input($_POST['specialization'] ?? 'General');
                $dept   = sanitize_input($_POST['department'] ?? 'General');
                $dept_id = (int)($_POST['department_id'] ?? 0);
                $fee    = (float)($_POST['fee'] ?? 500);
                $stmt2 = $conn->prepare("INSERT INTO doctors (user_id, department_id, specialization, department, consultation_fee) VALUES (?,?,?,?,?)");
                $stmt2->bind_param("iissd", $new_id, $dept_id, $spec, $dept, $fee);
                $stmt2->execute();
            } elseif ($role === 'patient') {
                $conn->query("INSERT INTO patients (user_id) VALUES ($new_id)");
            }
            log_audit($conn, 'User Created', "Name: $name, Role: $role");
            add_notification($conn, $_SESSION['user_id'], 'New User Added', "User '$name' ($role) has been added.");
            redirect('/superadmin/users.php' . (isset($_GET['role']) ? '?role='.$_GET['role'] : ''));
        }
    }
}

// Handle delete
if (isset($_GET['delete'])) {
    $del_id = (int)$_GET['delete'];
    $del_user = $conn->query("SELECT name, role FROM users WHERE id=$del_id")->fetch_assoc();
    $conn->query("DELETE FROM users WHERE id = $del_id AND role != 'superadmin'");
    if ($del_user) { log_audit($conn, 'User Deleted', "Name: {$del_user['name']}, Role: {$del_user['role']}"); }
    redirect('/superadmin/users.php' . (isset($_GET['role']) ? '?role='.$_GET['role'] : ''));
}

// Handle leave approval
if (isset($_GET['leave_action']) && isset($_GET['lid'])) {
    $lid     = (int)$_GET['lid'];
    $lstatus = sanitize_input($_GET['leave_action']);
    $dr_id   = (int)$_GET['dr_id'];
    if (in_array($lstatus, ['approved','rejected'])) {
        $conn->query("UPDATE leave_requests SET status='$lstatus' WHERE id=$lid");
        add_notification($conn, $dr_id, 'Leave ' . ucfirst($lstatus), "Your leave request has been $lstatus.");
        log_audit($conn, 'Leave Request ' . ucfirst($lstatus), "Leave ID: $lid");
    }
    redirect('/superadmin/users.php');
}

$role_filter = isset($_GET['role']) ? sanitize_input($_GET['role']) : '';

$query = "SELECT u.id, u.name, u.email, u.role, u.created_at, d.specialization, d.consultation_fee, dept.name as dept_name, p.phone 
          FROM users u 
          LEFT JOIN doctors d ON u.id = d.user_id 
          LEFT JOIN departments dept ON d.department_id = dept.id
          LEFT JOIN patients p ON u.id = p.user_id 
          WHERE u.role != 'superadmin'";
if ($role_filter) {
    $query .= " AND u.role = '$role_filter'";
}
$query .= " ORDER BY u.created_at DESC";
$users = $conn->query($query);

// Pending leave requests
$leaves = $conn->query("SELECT lr.id, lr.leave_date, lr.reason, lr.status, u.name as doctor_name, u.id as doctor_id FROM leave_requests lr JOIN users u ON lr.doctor_id=u.id WHERE lr.status='pending' ORDER BY lr.created_at DESC LIMIT 10");

require_once '../includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h2 class="fw-bold mb-0"><i class="fas fa-users-cog text-primary me-2"></i>Manage Users</h2>
        <nav aria-label="breadcrumb"><ol class="breadcrumb mb-0 small"><li class="breadcrumb-item"><a href="dashboard.php" class="text-decoration-none">Dashboard</a></li><li class="breadcrumb-item active"><?php echo $role_filter ? ucfirst($role_filter).'s' : 'All Users'; ?></li></ol></nav>
    </div>
    <button class="btn btn-primary shadow-sm rounded-pill px-4" data-bs-toggle="modal" data-bs-target="#addUserModal">
        <i class="fas fa-plus me-2"></i>Add New User
    </button>
</div>

<?php echo $message; ?>

<?php if ($leaves && $leaves->num_rows > 0): ?>
<div class="alert alert-warning border-0 shadow-sm rounded-4 mb-4">
    <div class="fw-bold mb-2"><i class="fas fa-calendar-times me-2"></i>Pending Leave Requests</div>
    <div class="table-responsive">
        <table class="table table-sm align-middle mb-0">
            <thead><tr><th>Doctor</th><th>Date</th><th>Reason</th><th>Action</th></tr></thead>
            <tbody>
                <?php while ($lv = $leaves->fetch_assoc()): ?>
                <tr>
                    <td><?php echo htmlspecialchars($lv['doctor_name']); ?></td>
                    <td><?php echo date('M d, Y', strtotime($lv['leave_date'])); ?></td>
                    <td class="text-muted small"><?php echo htmlspecialchars($lv['reason']); ?></td>
                    <td>
                        <a href="users.php?leave_action=approved&lid=<?php echo $lv['id']; ?>&dr_id=<?php echo $lv['doctor_id']; ?>" class="btn btn-sm btn-outline-success rounded-pill px-2"><i class="fas fa-check me-1"></i>Approve</a>
                        <a href="users.php?leave_action=rejected&lid=<?php echo $lv['id']; ?>&dr_id=<?php echo $lv['doctor_id']; ?>" class="btn btn-sm btn-outline-danger rounded-pill px-2 ms-1"><i class="fas fa-times me-1"></i>Reject</a>
                    </td>
                </tr>
                <?php endwhile; ?>
            </tbody>
        </table>
    </div>
</div>
<?php endif; ?>

<!-- Role Tabs -->
<ul class="nav nav-pills mb-4 nav-fill bg-white shadow-sm rounded-pill p-1">
    <li class="nav-item"><a class="nav-link rounded-pill fw-bold <?php echo !$role_filter ? 'active bg-primary' : 'text-dark'; ?>" href="users.php">All Users</a></li>
    <li class="nav-item"><a class="nav-link rounded-pill fw-bold <?php echo $role_filter == 'doctor' ? 'active bg-primary' : 'text-dark'; ?>" href="users.php?role=doctor">Doctors</a></li>
    <li class="nav-item"><a class="nav-link rounded-pill fw-bold <?php echo $role_filter == 'patient' ? 'active bg-primary' : 'text-dark'; ?>" href="users.php?role=patient">Patients</a></li>
    <li class="nav-item"><a class="nav-link rounded-pill fw-bold <?php echo $role_filter == 'receptionist' ? 'active bg-primary' : 'text-dark'; ?>" href="users.php?role=receptionist">Receptionists</a></li>
</ul>

<div class="card shadow-sm border-0 rounded-4 overflow-hidden">
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0 text-nowrap">
                <thead class="table-light">
                    <tr>
                        <th class="border-0 ps-4 py-3">Name</th>
                        <th class="border-0 py-3">Role</th>
                        <th class="border-0 py-3">Email</th>
                        <th class="border-0 py-3">Details</th>
                        <th class="border-0 py-3">Joined</th>
                        <th class="border-0 py-3 text-end pe-4">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($users && $users->num_rows > 0): ?>
                    <?php while ($u = $users->fetch_assoc()): ?>
                    <tr>
                        <td class="ps-4 py-3">
                            <div class="d-flex align-items-center">
                                <div class="rounded-circle text-white d-flex align-items-center justify-content-center me-3 shadow-sm bg-<?php echo $u['role']=='doctor' ? 'primary' : ($u['role']=='patient' ? 'success' : 'warning text-dark'); ?>" style="width:40px;height:40px;font-weight:700;">
                                    <?php echo strtoupper(substr($u['name'],0,1)); ?>
                                </div>
                                <div class="fw-bold"><?php echo htmlspecialchars($u['name']); ?></div>
                            </div>
                        </td>
                        <td><?php
                            $badge = 'bg-secondary';
                            if ($u['role']=='doctor') $badge='bg-primary';
                            if ($u['role']=='patient') $badge='bg-success';
                            if ($u['role']=='receptionist') $badge='bg-warning text-dark';
                        ?><span class="badge rounded-pill <?php echo $badge; ?> px-3 py-2"><?php echo ucfirst($u['role']); ?></span></td>
                        <td class="text-muted"><i class="fas fa-envelope me-2 opacity-50"></i><?php echo htmlspecialchars($u['email']); ?></td>
                        <td class="text-muted small"><?php
                            if ($u['role']=='doctor') echo "<i class='fas fa-stethoscope me-1'></i>" . htmlspecialchars($u['specialization']??'-') . " &bull; " . htmlspecialchars($u['dept_name']??'-') . " &bull; ₹" . number_format($u['consultation_fee']??0,0);
                            elseif ($u['role']=='patient') echo "<i class='fas fa-phone me-1'></i>" . htmlspecialchars($u['phone']??'-');
                            else echo '-';
                        ?></td>
                        <td class="text-muted"><?php echo date('M d, Y', strtotime($u['created_at'])); ?></td>
                        <td class="text-end pe-4">
                            <a href="users.php?delete=<?php echo $u['id']; ?><?php echo $role_filter ? '&role='.$role_filter : ''; ?>" class="btn btn-sm btn-outline-danger rounded-pill px-3" onclick="return confirm('Delete this user?')">
                                <i class="fas fa-trash-alt me-1"></i>Delete
                            </a>
                        </td>
                    </tr>
                    <?php endwhile; else: ?>
                    <tr><td colspan="6" class="text-center py-5 text-muted"><i class="fas fa-users fs-2 d-block mb-2 opacity-25"></i>No users found.</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Add User Modal -->
<div class="modal fade" id="addUserModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered modal-lg">
    <div class="modal-content border-0 shadow-lg rounded-4">
      <div class="modal-header bg-light border-0">
        <h5 class="modal-title fw-bold"><i class="fas fa-user-plus text-primary me-2"></i>Add New User</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <form action="users.php<?php echo $role_filter ? '?role='.$role_filter : ''; ?>" method="POST">
        <div class="modal-body p-4">
            <input type="hidden" name="action" value="add">
            <div class="row g-3">
                <div class="col-md-6"><div class="form-floating shadow-sm"><input type="text" class="form-control rounded-3" name="name" placeholder="Full Name" required><label>Full Name</label></div></div>
                <div class="col-md-6"><div class="form-floating shadow-sm"><input type="email" class="form-control rounded-3" name="email" placeholder="Email" required><label>Email address</label></div></div>
                <div class="col-md-6"><div class="form-floating shadow-sm"><input type="password" class="form-control rounded-3" name="password" placeholder="Password" required><label>Password</label></div></div>
                <div class="col-md-6"><div class="form-floating shadow-sm">
                    <select class="form-select rounded-3" name="role" required onchange="toggleRoleFields(this)">
                        <option value="" disabled selected>Select Role...</option>
                        <option value="doctor" <?php echo $role_filter=='doctor'?'selected':''; ?>>Doctor</option>
                        <option value="patient" <?php echo $role_filter=='patient'?'selected':''; ?>>Patient</option>
                        <option value="receptionist" <?php echo $role_filter=='receptionist'?'selected':''; ?>>Receptionist</option>
                    </select><label>User Role</label>
                </div></div>
            </div>

            <!-- Doctor Fields -->
            <div id="doctorFields" style="display:<?php echo $role_filter=='doctor'?'block':'none'; ?>;" class="mt-3 p-3 bg-light rounded-3 border border-primary border-opacity-10">
                <h6 class="fw-bold text-primary mb-3"><i class="fas fa-user-md me-2"></i>Doctor Details</h6>
                <div class="row g-3">
                    <div class="col-md-6"><div class="form-floating shadow-sm"><input type="text" class="form-control rounded-3" name="specialization" placeholder="Specialization"><label>Specialization</label></div></div>
                    <div class="col-md-6"><div class="form-floating shadow-sm">
                        <select class="form-select rounded-3" name="department_id" onchange="setDeptName(this)">
                            <option value="">Select Department</option>
                            <?php $departments_list->data_seek(0); while ($dl = $departments_list->fetch_assoc()): ?>
                            <option value="<?php echo $dl['id']; ?>" data-name="<?php echo htmlspecialchars($dl['name']); ?>"><?php echo htmlspecialchars($dl['name']); ?></option>
                            <?php endwhile; ?>
                        </select><label>Department</label>
                        <input type="hidden" name="department" id="deptNameInput">
                    </div></div>
                    <div class="col-md-6"><div class="form-floating shadow-sm"><input type="number" step="0.01" class="form-control rounded-3" name="fee" placeholder="Fee" value="500"><label>Consultation Fee (₹)</label></div></div>
                </div>
            </div>
        </div>
        <div class="modal-footer border-0 bg-light p-3">
            <button type="button" class="btn btn-secondary rounded-pill px-4" data-bs-dismiss="modal">Cancel</button>
            <button type="submit" class="btn btn-primary rounded-pill px-4">Create User <i class="fas fa-check ms-2"></i></button>
        </div>
      </form>
    </div>
  </div>
</div>

<script>
function toggleRoleFields(sel) {
    document.getElementById('doctorFields').style.display = sel.value === 'doctor' ? 'block' : 'none';
}
function setDeptName(sel) {
    const opt = sel.options[sel.selectedIndex];
    document.getElementById('deptNameInput').value = opt.getAttribute('data-name') || '';
}
</script>

<?php require_once '../includes/footer.php'; ?>
