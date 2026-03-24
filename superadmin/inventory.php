<?php
require_once '../config/db.php';
require_once '../includes/functions.php';
check_login();
check_role(['superadmin']);

$conn = getDB();
$message = '';

// Add item
if ($_SERVER['REQUEST_METHOD'] == 'POST' && $_POST['action'] == 'add') {
    $name     = sanitize_input($_POST['name']);
    $cat      = sanitize_input($_POST['category']);
    $qty      = (int)$_POST['quantity'];
    $unit     = sanitize_input($_POST['unit']);
    $min_stk  = (int)$_POST['min_stock'];
    $price    = (float)$_POST['price_per_unit'];
    $supplier = sanitize_input($_POST['supplier']);
    $expiry   = $_POST['expiry_date'] ?: null;

    $stmt = $conn->prepare("INSERT INTO inventory (name, category, quantity, unit, min_stock, price_per_unit, supplier, expiry_date) VALUES (?,?,?,?,?,?,?,?)");
    $stmt->bind_param("ssissdss", $name, $cat, $qty, $unit, $min_stk, $price, $supplier, $expiry);
    $stmt->execute();
    log_audit($conn, 'Added Inventory Item', "Item: $name, Qty: $qty");
    redirect('/superadmin/inventory.php');
}

// Update quantity
if ($_SERVER['REQUEST_METHOD'] == 'POST' && $_POST['action'] == 'restock') {
    $id  = (int)$_POST['id'];
    $qty = (int)$_POST['add_qty'];
    $conn->query("UPDATE inventory SET quantity = quantity + $qty WHERE id = $id");
    log_audit($conn, 'Restocked Inventory', "Item ID: $id, Added: $qty");
    redirect('/superadmin/inventory.php');
}

// Delete
if (isset($_GET['delete'])) {
    $id = (int)$_GET['delete'];
    $conn->query("DELETE FROM inventory WHERE id=$id");
    log_audit($conn, 'Deleted Inventory Item', "ID: $id");
    redirect('/superadmin/inventory.php');
}

// Export CSV
if (isset($_GET['export'])) {
    $items = $conn->query("SELECT * FROM inventory ORDER BY name");
    header('Content-Type: text/csv');
    header('Content-Disposition: attachment; filename=inventory_export_'.date('Ymd').'.csv');
    $out = fopen('php://output', 'w');
    fputcsv($out, ['ID','Name','Category','Quantity','Unit','Min Stock','Price/Unit','Supplier','Expiry Date']);
    while ($row = $items->fetch_assoc()) {
        fputcsv($out, [$row['id'], $row['name'], $row['category'], $row['quantity'], $row['unit'], $row['min_stock'], $row['price_per_unit'], $row['supplier'], $row['expiry_date']]);
    }
    fclose($out);
    exit();
}

$filter = isset($_GET['filter']) ? sanitize_input($_GET['filter']) : '';
$where = $filter ? "WHERE category='$filter'" : '';
$items = $conn->query("SELECT * FROM inventory $where ORDER BY name");
$low_stock_items = $conn->query("SELECT COUNT(*) as c FROM inventory WHERE quantity <= min_stock")->fetch_assoc()['c'];

require_once '../includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h2 class="fw-bold mb-0"><i class="fas fa-pills text-danger me-2"></i>Inventory & Pharmacy</h2>
        <nav aria-label="breadcrumb"><ol class="breadcrumb mb-0 small"><li class="breadcrumb-item"><a href="dashboard.php" class="text-decoration-none">Dashboard</a></li><li class="breadcrumb-item active">Inventory</li></ol></nav>
    </div>
    <div class="d-flex gap-2">
        <a href="inventory.php?export=1" class="btn btn-outline-success rounded-pill px-4"><i class="fas fa-file-csv me-2"></i>Export CSV</a>
        <button class="btn btn-primary rounded-pill px-4" data-bs-toggle="modal" data-bs-target="#addItemModal"><i class="fas fa-plus me-2"></i>Add Item</button>
    </div>
</div>

<?php if ($low_stock_items > 0): ?>
<div class="alert alert-warning alert-dismissible fade show rounded-4 border-0 shadow-sm mb-4" role="alert">
    <i class="fas fa-exclamation-triangle me-2"></i><strong><?php echo $low_stock_items; ?> item(s)</strong> are at or below minimum stock levels and need restocking.
    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
</div>
<?php endif; ?>

<!-- Filter Tabs -->
<ul class="nav nav-pills mb-4 bg-white shadow-sm rounded-pill p-1 d-inline-flex">
    <li class="nav-item"><a class="nav-link rounded-pill <?php echo !$filter ? 'active' : ''; ?>" href="inventory.php">All</a></li>
    <li class="nav-item"><a class="nav-link rounded-pill <?php echo $filter=='medicine' ? 'active' : ''; ?>" href="?filter=medicine"><i class="fas fa-pills me-1"></i>Medicines</a></li>
    <li class="nav-item"><a class="nav-link rounded-pill <?php echo $filter=='equipment' ? 'active' : ''; ?>" href="?filter=equipment"><i class="fas fa-stethoscope me-1"></i>Equipment</a></li>
    <li class="nav-item"><a class="nav-link rounded-pill <?php echo $filter=='supply' ? 'active' : ''; ?>" href="?filter=supply"><i class="fas fa-box me-1"></i>Supplies</a></li>
</ul>

<div class="card border-0 shadow-sm rounded-4 overflow-hidden mb-4">
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light"><tr>
                    <th class="border-0 ps-4 py-3">Item Name</th>
                    <th class="border-0 py-3">Category</th>
                    <th class="border-0 py-3">Stock</th>
                    <th class="border-0 py-3">Price/Unit</th>
                    <th class="border-0 py-3">Supplier</th>
                    <th class="border-0 py-3">Expiry</th>
                    <th class="border-0 py-3 text-end pe-4">Actions</th>
                </tr></thead>
                <tbody>
                    <?php if ($items && $items->num_rows > 0): ?>
                    <?php 
                    $modals_html = '';
                    while ($it = $items->fetch_assoc()):
                        $is_low = $it['quantity'] <= $it['min_stock'];
                    ?>
                    <tr class="<?php echo $is_low ? 'table-warning' : ''; ?>">
                        <td class="ps-4 fw-medium">
                            <?php if ($is_low): ?><i class="fas fa-exclamation-circle text-danger me-1" title="Low Stock!"></i><?php endif; ?>
                            <?php echo htmlspecialchars($it['name']); ?>
                        </td>
                        <td><span class="badge rounded-pill bg-info text-dark px-3"><?php echo ucfirst($it['category']); ?></span></td>
                        <td>
                            <strong class="<?php echo $is_low ? 'text-danger' : 'text-success'; ?>"><?php echo $it['quantity']; ?></strong>
                            <small class="text-muted">/ <?php echo $it['min_stock']; ?> min (<?php echo $it['unit']; ?>)</small>
                        </td>
                        <td>₹<?php echo number_format($it['price_per_unit'], 2); ?></td>
                        <td class="text-muted"><?php echo htmlspecialchars($it['supplier'] ?? '-'); ?></td>
                        <td class="text-muted"><?php echo $it['expiry_date'] ? date('M Y', strtotime($it['expiry_date'])) : '-'; ?></td>
                        <td class="text-end pe-4">
                            <div class="d-flex gap-1 justify-content-end">
                                <button class="btn btn-sm btn-outline-success rounded-pill px-3" data-bs-toggle="modal" data-bs-target="#restockModal<?php echo $it['id']; ?>">
                                    <i class="fas fa-plus me-1"></i>Restock
                                </button>
                                <a href="inventory.php?delete=<?php echo $it['id']; ?>" class="btn btn-sm btn-outline-danger rounded-pill px-3" onclick="return confirm('Delete this item?')"><i class="fas fa-trash"></i></a>
                            </div>
                        </td>
                    </tr>
                    <?php ob_start(); ?>
                    <!-- Restock Modal -->
                    <div class="modal fade" id="restockModal<?php echo $it['id']; ?>" tabindex="-1" aria-hidden="true">
                        <div class="modal-dialog modal-dialog-centered modal-sm"><div class="modal-content border-0 shadow-lg rounded-4">
                          <div class="modal-header border-0 bg-light"><h6 class="modal-title fw-bold">Restock: <?php echo htmlspecialchars($it['name']); ?></h6><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
                          <form method="POST"><div class="modal-body p-4">
                              <input type="hidden" name="action" value="restock"><input type="hidden" name="id" value="<?php echo $it['id']; ?>">
                              <div class="form-floating shadow-sm"><input type="number" class="form-control rounded-3" name="add_qty" placeholder="Qty" min="1" required><label>Quantity to Add</label></div>
                          </div>
                          <div class="modal-footer border-0 bg-light"><button type="button" class="btn btn-secondary rounded-pill px-3 btn-sm" data-bs-dismiss="modal">Cancel</button><button type="submit" class="btn btn-success rounded-pill px-3 btn-sm">Add Stock</button></div>
                          </form>
                        </div></div>
                    </div>
                    <?php $modals_html .= ob_get_clean(); ?>
                    <?php endwhile; ?>
                    <?php else: ?><tr><td colspan="7" class="text-center py-5 text-muted">No items found.</td></tr><?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php echo $modals_html ?? ''; ?>

<!-- Add Item Modal -->
<div class="modal fade" id="addItemModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered modal-lg"><div class="modal-content border-0 shadow-lg rounded-4">
    <div class="modal-header border-0 bg-light"><h5 class="modal-title fw-bold"><i class="fas fa-plus-circle text-primary me-2"></i>Add Inventory Item</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
    <form method="POST"><div class="modal-body p-4">
        <input type="hidden" name="action" value="add">
        <div class="row g-3">
            <div class="col-md-6"><div class="form-floating shadow-sm"><input type="text" class="form-control rounded-3" name="name" placeholder="Name" required><label>Item Name</label></div></div>
            <div class="col-md-6"><div class="form-floating shadow-sm"><select class="form-select rounded-3" name="category" required><option value="medicine">Medicine</option><option value="equipment">Equipment</option><option value="supply">Supply</option></select><label>Category</label></div></div>
            <div class="col-md-4"><div class="form-floating shadow-sm"><input type="number" class="form-control rounded-3" name="quantity" placeholder="Qty" value="0" min="0" required><label>Quantity</label></div></div>
            <div class="col-md-4"><div class="form-floating shadow-sm"><input type="text" class="form-control rounded-3" name="unit" placeholder="Unit" value="units"><label>Unit (tablets/boxes/...)</label></div></div>
            <div class="col-md-4"><div class="form-floating shadow-sm"><input type="number" class="form-control rounded-3" name="min_stock" placeholder="Min" value="10" min="0"><label>Min Stock Alert</label></div></div>
            <div class="col-md-4"><div class="form-floating shadow-sm"><input type="number" step="0.01" class="form-control rounded-3" name="price_per_unit" placeholder="Price" value="0.00"><label>Price Per Unit (₹)</label></div></div>
            <div class="col-md-4"><div class="form-floating shadow-sm"><input type="text" class="form-control rounded-3" name="supplier" placeholder="Supplier"><label>Supplier</label></div></div>
            <div class="col-md-4"><div class="form-floating shadow-sm"><input type="date" class="form-control rounded-3" name="expiry_date"><label>Expiry Date</label></div></div>
        </div>
    </div>
    <div class="modal-footer border-0 bg-light"><button type="button" class="btn btn-secondary rounded-pill px-4" data-bs-dismiss="modal">Cancel</button><button type="submit" class="btn btn-primary rounded-pill px-4">Add Item <i class="fas fa-check ms-2"></i></button></div>
    </form>
  </div></div>
</div>

<?php require_once '../includes/footer.php'; ?>
