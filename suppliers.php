<?php
require_once 'includes/auth.php';
require_once 'includes/db.php';

$success       = $error = '';
$edit_mode     = false;
$edit_supplier = null;

// ====================== HANDLE ADD / UPDATE ======================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && in_array($_POST['action'] ?? '', ['add', 'update'])) {
    $name           = trim($_POST['name']           ?? '');
    $contact_person = trim($_POST['contact_person'] ?? '');
    $contact_number = trim($_POST['contact_number'] ?? '');
    $email          = trim($_POST['email']          ?? '');
    $address        = trim($_POST['address']        ?? '');
    $status         = $_POST['status']              ?? 'Active';

    if ($name === '') {
        $error = 'Supplier name is required.';
    } else {
        if ($_POST['action'] === 'add') {
            $stmt = $conn->prepare("
                INSERT INTO supplier
                    (Name, ContactPerson, ContactNumber, Email, Address, Status)
                VALUES (?, ?, ?, ?, ?, ?)
            ");
            $stmt->bind_param('ssssss',
                $name, $contact_person, $contact_number, $email, $address, $status);
            $success = 'Supplier added successfully.';
        } else {
            $id = (int)($_POST['supplier_id'] ?? 0);
            $stmt = $conn->prepare("
                UPDATE supplier
                SET Name=?, ContactPerson=?, ContactNumber=?, Email=?, Address=?, Status=?
                WHERE SupplierID = ?
            ");
            $stmt->bind_param('ssssssi',
                $name, $contact_person, $contact_number, $email, $address, $status, $id);
            $success = 'Supplier updated successfully.';
        }

        if (!$stmt->execute()) {
            $error = 'Operation failed. Please try again.';
        }
        $stmt->close();
    }
}

// ====================== HANDLE DELETE ======================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'delete') {
    $id = (int)($_POST['supplier_id'] ?? 0);
    if ($id > 0) {
        $stmt = $conn->prepare("DELETE FROM supplier WHERE SupplierID = ?");
        $stmt->bind_param('i', $id);
        if ($stmt->execute()) {
            $success = 'Supplier deleted successfully.';
        } else {
            $error = 'Unable to delete supplier.';
        }
        $stmt->close();
    }
}

// ====================== LOAD FOR EDIT — from view ======================
if (isset($_GET['edit']) && is_numeric($_GET['edit'])) {
    $stmt = $conn->prepare("SELECT * FROM vw_suppliers_directory WHERE SupplierID = ?");
    $stmt->bind_param('i', $_GET['edit']);
    $stmt->execute();
    $edit_supplier = $stmt->get_result()->fetch_assoc();
    $edit_mode     = $edit_supplier !== null;
    $stmt->close();
}

// ====================== FETCH ALL SUPPLIERS — from view ======================
$result    = $conn->query("SELECT * FROM vw_suppliers_directory");
$suppliers = $result ? $result->fetch_all(MYSQLI_ASSOC) : [];

require_once 'includes/header.php';
?>

<style>
:root {
    --bg: #fff8fa; --card: #ffffff; --text: #3b2730; --sub: #8b6f78;
    --border: #efd6df; --accent: #b76e85; --accent-dark: #96546a;
    --danger: #b85c6c; --radius: 20px;
}

body { background: var(--bg); color: var(--text); }

.page-header {
    display: flex; align-items: flex-end; justify-content: space-between;
    margin-bottom: 28px; flex-wrap: wrap; gap: 12px;
}
.page-header h1 {
    font-family: 'Lora', serif; font-size: 32px; font-weight: 700;
}

.card {
    background: var(--card);
    border: 1px solid var(--border);
    border-radius: var(--radius);
    box-shadow: 0 12px 30px rgba(183,110,133,0.12);
    overflow: hidden;
    margin-bottom: 24px;
}

.card-header {
    padding: 20px 24px;
    border-bottom: 1px solid var(--border);
    background: linear-gradient(135deg, #ffffff, #fff1f5);
}

.form-body { padding: 24px; }

.form-input {
    width: 100%; padding: 12px 14px; border: 1.5px solid var(--border);
    border-radius: 12px; font-size: 14px; background: #fffbfc;
}
.form-input:focus {
    border-color: var(--accent);
    box-shadow: 0 0 0 3px rgba(183,110,133,0.12);
}

.btn { padding: 13px; font-weight: 700; border-radius: 12px; cursor: pointer; }
.btn-primary { background: var(--accent); color: white; width: 100%; }
.btn-primary:hover { background: var(--accent-dark); }
.btn-danger { background: var(--danger); color: white; }

.status-active { color: #2e7d32; font-weight: 600; }
.status-inactive { color: #d32f2f; font-weight: 600; }
</style>

<div class="page-header">
    <div>
        <h1>Suppliers</h1>
        <p>Manage fuel suppliers and delivery partners</p>
    </div>
    <div style="background:#f7e6ec; color:#96546a; padding:8px 18px; border-radius:999px; font-weight:700;">
        <?= count($suppliers) ?> Suppliers
    </div>
</div>

<?php if ($success): ?>
    <div class="alert alert-success"><?= htmlspecialchars($success) ?></div>
<?php endif; ?>
<?php if ($error): ?>
    <div class="alert alert-error"><?= htmlspecialchars($error) ?></div>
<?php endif; ?>

<!-- Suppliers Table -->
<div class="card">
    <div class="card-header">
        <strong>Supplier Directory</strong>
    </div>

    <div style="overflow-x:auto;">
        <?php if (empty($suppliers)): ?>
            <div style="padding:80px 20px; text-align:center; color:var(--sub);">
                No suppliers registered yet.
            </div>
        <?php else: ?>
            <table style="width:100%; border-collapse:collapse;">
                <thead>
                    <tr style="background:#fff6f8;">
                        <th style="padding:14px 20px; text-align:left;">Supplier</th>
                        <th style="padding:14px 20px;">Contact Person</th>
                        <th style="padding:14px 20px;">Contact</th>
                        <th style="padding:14px 20px;">Status</th>
                        <th style="text-align:center;">Deliveries</th>
                        <th style="text-align:center;">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($suppliers as $s): ?>
                    <tr style="border-top:1px solid var(--border);">
                        <td style="padding:16px 20px;">
                            <strong><?= htmlspecialchars($s['Name']) ?></strong>
                        </td>
                        <td style="padding:16px 20px;"><?= htmlspecialchars($s['ContactPerson'] ?: '—') ?></td>
                        <td style="padding:16px 20px; color:var(--sub);">
                            <?= htmlspecialchars($s['ContactNumber'] ?: '—') ?>
                        </td>
                        <td style="padding:16px 20px;">
                            <span class="status-<?= strtolower($s['Status']) ?>">
                                <?= htmlspecialchars($s['Status']) ?>
                            </span>
                        </td>
                        <td style="text-align:center; font-weight:600;">
                            <?= number_format($s['total_deliveries']) ?>
                        </td>
                        <td style="text-align:center;">
                            <a href="?edit=<?= (int)$s['SupplierID'] ?>" style="color:var(--accent); margin-right:12px;">Edit</a>
                            <form method="POST" style="display:inline;" 
                                  onsubmit="return confirm('Delete <?= addslashes($s['Name']) ?>?')">
                                <input type="hidden" name="action" value="delete">
                                <input type="hidden" name="supplier_id" value="<?= (int)$s['SupplierID'] ?>">
                                <button type="submit" style="color:#b85c6c; background:none; border:none; cursor:pointer;">Delete</button>
                            </form>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
    </div>
</div>

<!-- Add / Edit Form -->
<div class="card">
    <div class="card-header">
        <strong><?= $edit_mode ? 'Edit Supplier' : 'Add New Supplier' ?></strong>
        <?php if ($edit_mode): ?>
            <a href="suppliers.php" style="color:var(--accent); text-decoration:none;">Cancel</a>
        <?php endif; ?>
    </div>

    <form method="POST" class="form-body">
        <input type="hidden" name="action" value="<?= $edit_mode ? 'update' : 'add' ?>">
        <?php if ($edit_mode): ?>
            <input type="hidden" name="supplier_id" value="<?= (int)$edit_supplier['SupplierID'] ?>">
        <?php endif; ?>

        <div class="form-group">
            <label style="font-weight:700; font-size:13px;">Supplier Name <span style="color:#b85c6c;">*</span></label>
            <input type="text" name="name" class="form-input" required
                   value="<?= htmlspecialchars($edit_supplier['Name'] ?? '') ?>">
        </div>

        <div class="form-group">
            <label style="font-weight:700; font-size:13px;">Contact Person</label>
            <input type="text" name="contact_person" class="form-input"
                   value="<?= htmlspecialchars($edit_supplier['ContactPerson'] ?? '') ?>">
        </div>

        <div style="display:grid; grid-template-columns:1fr 1fr; gap:14px;">
            <div>
                <label style="font-weight:700; font-size:13px;">Contact Number</label>
                <input type="text" name="contact_number" class="form-input"
                       value="<?= htmlspecialchars($edit_supplier['ContactNumber'] ?? '') ?>">
            </div>
            <div>
                <label style="font-weight:700; font-size:13px;">Email Address</label>
                <input type="email" name="email" class="form-input"
                       value="<?= htmlspecialchars($edit_supplier['Email'] ?? '') ?>">
            </div>
        </div>

        <div class="form-group" style="margin-top:16px;">
            <label style="font-weight:700; font-size:13px;">Address</label>
            <input type="text" name="address" class="form-input"
                   value="<?= htmlspecialchars($edit_supplier['Address'] ?? '') ?>">
        </div>

        <div class="form-group">
            <label style="font-weight:700; font-size:13px;">Status</label>
            <select name="status" class="form-input">
                <option value="Active" <?= ($edit_supplier['Status'] ?? 'Active') === 'Active' ? 'selected' : '' ?>>Active</option>
                <option value="Inactive" <?= ($edit_supplier['Status'] ?? '') === 'Inactive' ? 'selected' : '' ?>>Inactive</option>
            </select>
        </div>

        <button type="submit" class="btn btn-primary" style="margin-top:24px;">
            <?= $edit_mode ? 'Update Supplier' : 'Add Supplier' ?>
        </button>
    </form>
</div>

<?php require_once 'includes/footer.php'; ?>