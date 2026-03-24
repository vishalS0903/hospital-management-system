<?php
require_once '../config/db.php';
require_once '../includes/functions.php';
check_login();
check_role(['receptionist']);

$conn = getDB();
$message = '';

// Create bill
if ($_SERVER['REQUEST_METHOD'] == 'POST' && $_POST['action'] == 'create') {
    $patient_id  = (int)$_POST['patient_id'];
    $appt_id     = $_POST['appointment_id'] ? (int)$_POST['appointment_id'] : null;
    $discount    = (float)($_POST['discount'] ?? 0);
    $tax_pct     = (float)($_POST['tax_pct'] ?? 5);
    $method      = sanitize_input($_POST['payment_method']);
    $descriptions = $_POST['description'] ?? [];
    $amounts      = $_POST['amount'] ?? [];
    $categories   = $_POST['category'] ?? [];

    $total = 0;
    foreach ($amounts as $amt) { $total += (float)$amt; }
    $tax_amt   = $total * ($tax_pct / 100);
    $final     = $total - $discount + $tax_amt;
    $created_by = $_SESSION['user_id'];

    $status_str = 'pending';
    if ($appt_id) {
        $stmt = $conn->prepare("INSERT INTO bills (patient_id, appointment_id, total_amount, discount, tax, final_amount, status, payment_method, created_by) VALUES (?,?,?,?,?,?,?,?,?)");
        $stmt->bind_param("iiddddssi", $patient_id, $appt_id, $total, $discount, $tax_amt, $final, $status_str, $method, $created_by);
    } else {
        $stmt = $conn->prepare("INSERT INTO bills (patient_id, total_amount, discount, tax, final_amount, status, payment_method, created_by) VALUES (?,?,?,?,?,?,?,?)");
        $stmt->bind_param("iddddssi", $patient_id, $total, $discount, $tax_amt, $final, $status_str, $method, $created_by);
    }
    $stmt->execute();
    $bill_id = $conn->insert_id;

    foreach ($descriptions as $i => $desc) {
        if (!empty($desc)) {
            $d   = sanitize_input($desc);
            $amt = (float)$amounts[$i];
            $cat = sanitize_input($categories[$i]);
            $stmt2 = $conn->prepare("INSERT INTO bill_items (bill_id, description, category, amount) VALUES (?,?,?,?)");
            $stmt2->bind_param("issd", $bill_id, $d, $cat, $amt);
            $stmt2->execute();
        }
    }
    log_audit($conn, 'Bill Created', "Bill #$bill_id for Patient ID: $patient_id, Total: ₹$final");
    add_notification($conn, $patient_id, 'New Bill Generated', "A new bill of ₹" . number_format($final, 2) . " has been generated.");
    redirect('/receptionist/billing.php');
}

// Mark as paid
if (isset($_GET['pay'])) {
    $bid = (int)$_GET['pay'];
    $conn->query("UPDATE bills SET status='paid' WHERE id=$bid");
    log_audit($conn, 'Bill Marked Paid', "Bill #$bid");
    redirect('/receptionist/billing.php');
}

$patients = $conn->query("SELECT u.id, u.name FROM users u WHERE u.role='patient' ORDER BY u.name");
$bills    = $conn->query("SELECT b.*, u.name as patient_name FROM bills b JOIN users u ON b.patient_id=u.id ORDER BY b.created_at DESC LIMIT 50");

require_once '../includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h2 class="fw-bold mb-0"><i class="fas fa-receipt text-warning me-2"></i>Billing</h2>
        <nav aria-label="breadcrumb"><ol class="breadcrumb mb-0 small"><li class="breadcrumb-item"><a href="dashboard.php" class="text-decoration-none">Dashboard</a></li><li class="breadcrumb-item active">Billing</li></ol></nav>
    </div>
    <button class="btn btn-warning rounded-pill px-4" data-bs-toggle="modal" data-bs-target="#createBillModal"><i class="fas fa-plus me-2"></i>Create Bill</button>
</div>

<div class="card border-0 shadow-sm rounded-4 overflow-hidden mb-4">
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light"><tr>
                    <th class="border-0 ps-4 py-3">Bill #</th>
                    <th class="border-0 py-3">Patient</th>
                    <th class="border-0 py-3">Amount</th>
                    <th class="border-0 py-3">Discount</th>
                    <th class="border-0 py-3">Final</th>
                    <th class="border-0 py-3">Method</th>
                    <th class="border-0 py-3">Status</th>
                    <th class="border-0 py-3">Date</th>
                    <th class="border-0 py-3 text-end pe-4">Actions</th>
                </tr></thead>
                <tbody>
                    <?php if ($bills && $bills->num_rows > 0): while ($b = $bills->fetch_assoc()): ?>
                    <tr>
                        <td class="ps-4 fw-bold">#<?php echo str_pad($b['id'], 5, '0', STR_PAD_LEFT); ?></td>
                        <td><?php echo htmlspecialchars($b['patient_name']); ?></td>
                        <td>₹<?php echo number_format($b['total_amount'], 2); ?></td>
                        <td class="text-success">-₹<?php echo number_format($b['discount'], 2); ?></td>
                        <td class="fw-bold">₹<?php echo number_format($b['final_amount'], 2); ?></td>
                        <td class="text-muted"><?php echo ucfirst($b['payment_method']); ?></td>
                        <td><?php echo get_status_badge($b['status']); ?></td>
                        <td class="text-muted small"><?php echo date('M d, Y', strtotime($b['created_at'])); ?></td>
                        <td class="text-end pe-4">
                            <?php if ($b['status'] == 'pending'): ?>
                            <a href="billing.php?pay=<?php echo $b['id']; ?>" class="btn btn-sm btn-outline-success rounded-pill px-3" onclick="return confirm('Mark as paid?')">
                                <i class="fas fa-check me-1"></i>Mark Paid
                            </a>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php endwhile; else: ?>
                    <tr><td colspan="9" class="text-center py-5 text-muted">No bills yet.</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Create Bill Modal -->
<div class="modal fade" id="createBillModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-xl modal-dialog-centered"><div class="modal-content border-0 shadow-lg rounded-4">
    <div class="modal-header border-0 bg-light"><h5 class="modal-title fw-bold"><i class="fas fa-file-invoice text-warning me-2"></i>Create Bill</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
    <form method="POST"><div class="modal-body p-4">
        <input type="hidden" name="action" value="create">
        <div class="row g-3 mb-4">
            <div class="col-md-4"><div class="form-floating shadow-sm">
                <select class="form-select rounded-3" name="patient_id" required>
                    <option value="" disabled selected>Select Patient</option>
                    <?php while ($p = $patients->fetch_assoc()): ?><option value="<?php echo $p['id']; ?>"><?php echo htmlspecialchars($p['name']); ?></option><?php endwhile; ?>
                </select><label>Patient</label>
            </div></div>
            <div class="col-md-4"><div class="form-floating shadow-sm"><input type="number" step="0.01" class="form-control rounded-3" name="discount" placeholder="Discount" value="0"><label>Discount (₹)</label></div></div>
            <div class="col-md-2"><div class="form-floating shadow-sm"><input type="number" step="0.1" class="form-control rounded-3" name="tax_pct" placeholder="Tax" value="5"><label>Tax (%)</label></div></div>
            <div class="col-md-2"><div class="form-floating shadow-sm"><select class="form-select rounded-3" name="payment_method"><option value="cash">Cash</option><option value="card">Card</option><option value="online">Online</option><option value="insurance">Insurance</option></select><label>Payment</label></div></div>
        </div>

        <h6 class="fw-bold mb-3 text-secondary">Bill Items</h6>
        <div id="billItemsContainer">
            <div class="row g-2 mb-2 bill-item-row align-items-center">
                <div class="col-md-5"><input type="text" class="form-control rounded-3 shadow-sm" name="description[]" placeholder="Description (e.g. Consultation Fee)" required></div>
                <div class="col-md-3"><select class="form-select rounded-3 shadow-sm" name="category[]"><option value="consultation">Consultation</option><option value="medicine">Medicine</option><option value="lab">Lab Test</option><option value="room">Room Charge</option><option value="other">Other</option></select></div>
                <div class="col-md-3"><input type="number" step="0.01" class="form-control rounded-3 shadow-sm" name="amount[]" placeholder="Amount (₹)" required oninput="calcTotal()"></div>
                <div class="col-md-1"><button type="button" class="btn btn-outline-danger btn-sm rounded-circle" onclick="removeBillRow(this)"><i class="fas fa-times"></i></button></div>
            </div>
        </div>
        <button type="button" class="btn btn-outline-primary btn-sm rounded-pill mt-2 mb-3" onclick="addBillRow()"><i class="fas fa-plus me-1"></i>Add Item</button>
        <div class="alert alert-light border rounded-3 d-flex justify-content-end"><span class="fw-bold">Estimated Total: <span id="grandTotal" class="text-success">₹0.00</span></span></div>
    </div>
    <div class="modal-footer border-0 bg-light"><button type="button" class="btn btn-secondary rounded-pill px-4" data-bs-dismiss="modal">Cancel</button><button type="submit" class="btn btn-warning rounded-pill px-4">Generate Bill <i class="fas fa-check ms-2"></i></button></div>
    </form>
  </div></div>
</div>

<script>
function addBillRow() {
    const c = document.getElementById('billItemsContainer');
    c.insertAdjacentHTML('beforeend',`<div class="row g-2 mb-2 bill-item-row align-items-center">
        <div class="col-md-5"><input type="text" class="form-control rounded-3 shadow-sm" name="description[]" placeholder="Description"></div>
        <div class="col-md-3"><select class="form-select rounded-3 shadow-sm" name="category[]"><option value="consultation">Consultation</option><option value="medicine">Medicine</option><option value="lab">Lab Test</option><option value="room">Room Charge</option><option value="other">Other</option></select></div>
        <div class="col-md-3"><input type="number" step="0.01" class="form-control rounded-3 shadow-sm" name="amount[]" placeholder="Amount (₹)" oninput="calcTotal()"></div>
        <div class="col-md-1"><button type="button" class="btn btn-outline-danger btn-sm rounded-circle" onclick="removeBillRow(this)"><i class="fas fa-times"></i></button></div>
    </div>`);
}
function removeBillRow(btn) { if (document.querySelectorAll('.bill-item-row').length > 1) { btn.closest('.bill-item-row').remove(); calcTotal(); } }
function calcTotal() {
    let total = 0;
    document.querySelectorAll('input[name="amount[]"]').forEach(i => { total += parseFloat(i.value)||0; });
    document.getElementById('grandTotal').textContent = '₹' + total.toFixed(2);
}
</script>

<?php require_once '../includes/footer.php'; ?>
