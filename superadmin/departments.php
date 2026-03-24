<?php
require_once '../config/db.php';
require_once '../includes/functions.php';
check_login();
check_role(['superadmin']);

$conn = getDB();
$message = '';

// Add department
if ($_SERVER['REQUEST_METHOD'] == 'POST' && $_POST['action'] == 'add') {
    $name = sanitize_input($_POST['name']);
    $description = sanitize_input($_POST['description']);
    $check = $conn->query("SELECT id FROM departments WHERE name='$name'");
    if ($check->num_rows > 0) {
        $message = "<div class='alert alert-danger'>Department already exists!</div>";
    } else {
        $stmt = $conn->prepare("INSERT INTO departments (name, description) VALUES (?, ?)");
        $stmt->bind_param("ss", $name, $description);
        $stmt->execute();
        log_audit($conn, 'Added Department', "Department: $name");
        add_notification($conn, $_SESSION['user_id'], 'Department Added', "New department '$name' has been created.");
        redirect('/superadmin/departments.php');
    }
}

// Edit department
if ($_SERVER['REQUEST_METHOD'] == 'POST' && $_POST['action'] == 'edit') {
    $id = (int)$_POST['id'];
    $name = sanitize_input($_POST['name']);
    $description = sanitize_input($_POST['description']);
    $stmt = $conn->prepare("UPDATE departments SET name=?, description=? WHERE id=?");
    $stmt->bind_param("ssi", $name, $description, $id);
    $stmt->execute();
    log_audit($conn, 'Edited Department', "ID: $id, Name: $name");
    redirect('/superadmin/departments.php');
}

// Delete
if (isset($_GET['delete'])) {
    $id = (int)$_GET['delete'];
    $dept_name = $conn->query("SELECT name FROM departments WHERE id=$id")->fetch_assoc()['name'] ?? '';
    $conn->query("DELETE FROM departments WHERE id=$id");
    log_audit($conn, 'Deleted Department', "Department: $dept_name");
    redirect('/superadmin/departments.php');
}

// Add ward
if ($_SERVER['REQUEST_METHOD'] == 'POST' && $_POST['action'] == 'add_ward') {
    $ward_name = sanitize_input($_POST['ward_name']);
    $dept_id   = (int)$_POST['dept_id'];
    $capacity  = (int)$_POST['capacity'];
    $stmt = $conn->prepare("INSERT INTO wards (name, department_id, capacity) VALUES (?, ?, ?)");
    $stmt->bind_param("sii", $ward_name, $dept_id, $capacity);
    $stmt->execute();
    $ward_id = $conn->insert_id;
    // Auto-create beds
    for ($i = 1; $i <= $capacity; $i++) {
        $bed_num = 'B' . str_pad($ward_id, 2, '0', STR_PAD_LEFT) . '-' . str_pad($i, 2, '0', STR_PAD_LEFT);
        $conn->query("INSERT INTO beds (ward_id, bed_number) VALUES ($ward_id, '$bed_num')");
    }
    log_audit($conn, 'Added Ward', "Ward: $ward_name with $capacity beds");
    redirect('/superadmin/departments.php');
}

$departments = $conn->query("SELECT d.*, COUNT(doc.id) as doctor_count FROM departments d LEFT JOIN doctors doc ON d.id = doc.department_id GROUP BY d.id ORDER BY d.name");
$wards = $conn->query("SELECT w.*, d.name as dept_name, COUNT(b.id) as total_beds, SUM(b.status='available') as avail_beds FROM wards w LEFT JOIN departments d ON w.department_id=d.id LEFT JOIN beds b ON w.id=b.ward_id GROUP BY w.id ORDER BY w.name");
$all_depts = $conn->query("SELECT * FROM departments ORDER BY name");

require_once '../includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h2 class="fw-bold mb-0"><i class="fas fa-building text-primary me-2"></i>Departments & Wards</h2>
        <nav aria-label="breadcrumb"><ol class="breadcrumb mb-0 small"><li class="breadcrumb-item"><a href="dashboard.php" class="text-decoration-none">Dashboard</a></li><li class="breadcrumb-item active">Departments</li></ol></nav>
    </div>
    <div class="d-flex gap-2">
        <button class="btn btn-outline-success rounded-pill px-4" data-bs-toggle="modal" data-bs-target="#addWardModal"><i class="fas fa-plus me-2"></i>Add Ward</button>
        <button class="btn btn-primary rounded-pill px-4" data-bs-toggle="modal" data-bs-target="#addDeptModal"><i class="fas fa-plus me-2"></i>Add Department</button>
    </div>
</div>

<?php echo $message; ?>

<!-- Departments Table -->
<div class="card border-0 shadow-sm rounded-4 mb-4">
    <div class="card-header bg-transparent border-0 py-3"><h6 class="fw-bold mb-0"><i class="fas fa-hospital me-2 text-primary"></i>Departments</h6></div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light"><tr>
                    <th class="border-0 ps-4 py-3">Department Name</th>
                    <th class="border-0 py-3">Description</th>
                    <th class="border-0 py-3">Doctors</th>
                    <th class="border-0 py-3 text-end pe-4">Actions</th>
                </tr></thead>
                <tbody>
                    <?php if ($departments && $departments->num_rows > 0): ?>
                    <?php 
                    $modals_html = '';
                    while ($d = $departments->fetch_assoc()): 
                    ?>
                    <tr>
                        <td class="ps-4 fw-bold"><?php echo htmlspecialchars($d['name']); ?></td>
                        <td class="text-muted"><?php echo htmlspecialchars($d['description'] ?? '-'); ?></td>
                        <td><span class="badge bg-primary rounded-pill px-3"><?php echo $d['doctor_count']; ?> Doctors</span></td>
                        <td class="text-end pe-4 d-flex gap-2 justify-content-end">
                            <button class="btn btn-sm btn-outline-primary rounded-pill px-3" data-bs-toggle="modal" data-bs-target="#editModal<?php echo $d['id']; ?>"><i class="fas fa-edit me-1"></i>Edit</button>
                            <a href="departments.php?delete=<?php echo $d['id']; ?>" class="btn btn-sm btn-outline-danger rounded-pill px-3" onclick="return confirm('Delete this department?')"><i class="fas fa-trash me-1"></i>Delete</a>
                        </td>
                    </tr>
                    <?php ob_start(); ?>
                    <!-- Edit Modal -->
                    <div class="modal fade" id="editModal<?php echo $d['id']; ?>" tabindex="-1" aria-hidden="true">
                        <div class="modal-dialog modal-dialog-centered"><div class="modal-content border-0 shadow-lg rounded-4">
                          <div class="modal-header border-0 bg-light"><h5 class="modal-title fw-bold"><i class="fas fa-edit text-primary me-2"></i>Edit Department</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
                          <form method="POST"><div class="modal-body p-4">
                            <input type="hidden" name="action" value="edit"><input type="hidden" name="id" value="<?php echo $d['id']; ?>">
                            <div class="form-floating mb-3"><input type="text" class="form-control rounded-3" name="name" value="<?php echo htmlspecialchars($d['name']); ?>" placeholder="Name" required><label>Name</label></div>
                            <div class="form-floating"><textarea class="form-control rounded-3" name="description" placeholder="Description" style="height:80px"><?php echo htmlspecialchars($d['description']); ?></textarea><label>Description</label></div>
                          </div>
                          <div class="modal-footer border-0 bg-light"><button type="button" class="btn btn-secondary rounded-pill px-4" data-bs-dismiss="modal">Cancel</button><button type="submit" class="btn btn-primary rounded-pill px-4">Save Changes</button></div>
                          </form>
                        </div></div>
                    </div>
                    <?php $modals_html .= ob_get_clean(); ?>
                    <?php endwhile; ?>
                    <?php else: ?><tr><td colspan="4" class="text-center py-5 text-muted">No departments found.</td></tr><?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php echo $modals_html ?? ''; ?>

<!-- Wards -->
<div class="card border-0 shadow-sm rounded-4 mb-4">
    <div class="card-header bg-transparent border-0 py-3"><h6 class="fw-bold mb-0"><i class="fas fa-bed me-2 text-success"></i>Wards & Bed Availability</h6></div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light"><tr>
                    <th class="border-0 ps-4 py-3">Ward Name</th>
                    <th class="border-0 py-3">Department</th>
                    <th class="border-0 py-3">Total Beds</th>
                    <th class="border-0 py-3">Available</th>
                    <th class="border-0 py-3">Occupancy</th>
                </tr></thead>
                <tbody>
                    <?php if ($wards && $wards->num_rows > 0): ?>
                    <?php while ($w = $wards->fetch_assoc()):
                        $occupied = $w['total_beds'] - $w['avail_beds'];
                        $pct = $w['total_beds'] > 0 ? round(($occupied / $w['total_beds']) * 100) : 0;
                    ?>
                    <tr>
                        <td class="ps-4 fw-medium"><?php echo htmlspecialchars($w['name']); ?></td>
                        <td class="text-muted"><?php echo htmlspecialchars($w['dept_name'] ?? '-'); ?></td>
                        <td><?php echo $w['total_beds']; ?></td>
                        <td><span class="badge bg-success rounded-pill px-3"><?php echo $w['avail_beds']; ?> free</span></td>
                        <td style="min-width:180px;">
                            <div class="d-flex align-items-center gap-2">
                                <div class="progress flex-grow-1 rounded-pill" style="height:8px;">
                                    <div class="progress-bar <?php echo $pct > 80 ? 'bg-danger' : 'bg-primary'; ?>" style="width:<?php echo $pct; ?>%"></div>
                                </div>
                                <small class="text-muted"><?php echo $pct; ?>%</small>
                            </div>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                    <?php else: ?><tr><td colspan="5" class="text-center py-5 text-muted">No wards found.</td></tr><?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Add Department Modal -->
<div class="modal fade" id="addDeptModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered"><div class="modal-content border-0 shadow-lg rounded-4">
    <div class="modal-header border-0 bg-light"><h5 class="modal-title fw-bold"><i class="fas fa-building text-primary me-2"></i>Add Department</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
    <form method="POST"><div class="modal-body p-4">
        <input type="hidden" name="action" value="add">
        <div class="form-floating mb-3 shadow-sm"><input type="text" class="form-control rounded-3" name="name" placeholder="Name" required><label>Department Name</label></div>
        <div class="form-floating shadow-sm"><textarea class="form-control rounded-3" name="description" placeholder="Description" style="height:80px"></textarea><label>Description</label></div>
    </div>
    <div class="modal-footer border-0 bg-light"><button type="button" class="btn btn-secondary rounded-pill px-4" data-bs-dismiss="modal">Cancel</button><button type="submit" class="btn btn-primary rounded-pill px-4">Add <i class="fas fa-check ms-2"></i></button></div>
    </form>
  </div></div>
</div>

<!-- Add Ward Modal -->
<div class="modal fade" id="addWardModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered"><div class="modal-content border-0 shadow-lg rounded-4">
    <div class="modal-header border-0 bg-light"><h5 class="modal-title fw-bold"><i class="fas fa-bed text-success me-2"></i>Add Ward</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
    <form method="POST"><div class="modal-body p-4">
        <input type="hidden" name="action" value="add_ward">
        <div class="form-floating mb-3 shadow-sm"><input type="text" class="form-control rounded-3" name="ward_name" placeholder="Ward Name" required><label>Ward Name</label></div>
        <div class="form-floating mb-3 shadow-sm">
            <select class="form-select rounded-3" name="dept_id" required>
                <option value="" disabled selected>Select Department</option>
                <?php $all_depts->data_seek(0); while ($d = $all_depts->fetch_assoc()): ?>
                <option value="<?php echo $d['id']; ?>"><?php echo htmlspecialchars($d['name']); ?></option>
                <?php endwhile; ?>
            </select>
            <label>Department</label>
        </div>
        <div class="form-floating shadow-sm"><input type="number" class="form-control rounded-3" name="capacity" placeholder="Capacity" value="10" min="1" required><label>Bed Capacity (Auto-creates beds)</label></div>
    </div>
    <div class="modal-footer border-0 bg-light"><button type="button" class="btn btn-secondary rounded-pill px-4" data-bs-dismiss="modal">Cancel</button><button type="submit" class="btn btn-success rounded-pill px-4">Add Ward <i class="fas fa-check ms-2"></i></button></div>
    </form>
  </div></div>
</div>

<?php require_once '../includes/footer.php'; ?>
