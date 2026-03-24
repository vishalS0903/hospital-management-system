<?php
require_once '../config/db.php';
require_once '../includes/functions.php';
check_login();
check_role(['patient']);

$conn = getDB();
$patient_id = $_SESSION['user_id'];

$bills = $conn->query("
    SELECT b.*, u.name as created_by_name, a.appointment_date
    FROM bills b
    LEFT JOIN users u ON b.created_by = u.id
    LEFT JOIN appointments a ON b.appointment_id = a.id
    WHERE b.patient_id = $patient_id
    ORDER BY b.created_at DESC
");

require_once '../includes/header.php';
?>

<div class="mb-4">
    <h2 class="fw-bold mb-0"><i class="fas fa-file-invoice-dollar text-warning me-2"></i>My Bills</h2>
    <nav aria-label="breadcrumb"><ol class="breadcrumb mb-0 small"><li class="breadcrumb-item"><a href="dashboard.php" class="text-decoration-none">Dashboard</a></li><li class="breadcrumb-item active">Bills</li></ol></nav>
</div>

<div class="card border-0 shadow-sm rounded-4 overflow-hidden mb-4">
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light"><tr>
                    <th class="border-0 ps-4 py-3">Bill #</th>
                    <th class="border-0 py-3">Amount</th>
                    <th class="border-0 py-3">Discount</th>
                    <th class="border-0 py-3">Final Amount</th>
                    <th class="border-0 py-3">Payment</th>
                    <th class="border-0 py-3">Status</th>
                    <th class="border-0 py-3">Date</th>
                </tr></thead>
                <tbody>
                    <?php if ($bills && $bills->num_rows > 0): ?>
                    <?php while ($b = $bills->fetch_assoc()): ?>
                    <tr>
                        <td class="ps-4 fw-bold text-primary">#<?php echo str_pad($b['id'], 5, '0', STR_PAD_LEFT); ?></td>
                        <td>₹<?php echo number_format($b['total_amount'], 2); ?></td>
                        <td class="text-success">- ₹<?php echo number_format($b['discount'], 2); ?></td>
                        <td class="fw-bold">₹<?php echo number_format($b['final_amount'], 2); ?></td>
                        <td class="text-muted"><?php echo ucfirst($b['payment_method']); ?></td>
                        <td><?php echo get_status_badge($b['status']); ?></td>
                        <td class="text-muted small"><?php echo date('M d, Y', strtotime($b['created_at'])); ?></td>
                    </tr>
                    <?php endwhile; ?>
                    <?php else: ?>
                    <tr><td colspan="7" class="text-center py-5 text-muted"><i class="fas fa-receipt fs-2 d-block mb-2 opacity-25"></i>No bills found.</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
<?php require_once '../includes/footer.php'; ?>
