<?php
require_once 'includes/auth.php';
require_once 'includes/db.php';

$success = $error = '';
$edit_mode = false;
$edit_product = null;

// ====================== HANDLE ADD PRODUCT ======================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'add') {
    $name        = trim($_POST['name'] ?? '');
    $price       = (float)($_POST['price_per_liter'] ?? 0);
    $octane      = trim($_POST['octane'] ?? '');
    $description = trim($_POST['description'] ?? '');

    if ($name === '') {
        $error = 'Product name is required.';
    } else {
        $stmt = $conn->prepare("INSERT INTO product (Name, CurrentStock, PricePerLiter, OctaneRating, Description) 
                                VALUES (?, 0.00, ?, ?, ?)");
        $stmt->bind_param('sdss', $name, $price, $octane, $description);
        if ($stmt->execute()) {
            $success = 'Product added successfully.';
        } else {
            $error = 'Unable to add product.';
        }
        $stmt->close();
    }
}

// ====================== HANDLE UPDATE PRODUCT ======================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'update_product') {
    $id          = (int)($_POST['product_id'] ?? 0);
    $name        = trim($_POST['name'] ?? '');
    $price       = (float)($_POST['price_per_liter'] ?? 0);
    $octane      = trim($_POST['octane'] ?? '');
    $description = trim($_POST['description'] ?? '');

    if ($id <= 0 || $name === '') {
        $error = 'Invalid product or missing name.';
    } else {
        $stmt = $conn->prepare("UPDATE product SET Name=?, PricePerLiter=?, OctaneRating=?, Description=? 
                                WHERE ProductID = ?");
        $stmt->bind_param('sdssi', $name, $price, $octane, $description, $id);
        if ($stmt->execute()) {
            $success = 'Product updated successfully.';
        } else {
            $error = 'Unable to update product.';
        }
        $stmt->close();
    }
}

// ====================== HANDLE QUICK STOCK UPDATE ======================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'update_stock') {
    $id    = (int)($_POST['product_id'] ?? 0);
    $stock = (float)($_POST['new_stock'] ?? 0);

    if ($id > 0) {
        $stmt = $conn->prepare("UPDATE product SET CurrentStock = ? WHERE ProductID = ?");
        $stmt->bind_param('di', $stock, $id);
        if ($stmt->execute()) {
            $success = 'Stock updated successfully.';
        }
        $stmt->close();
    }
}

// ====================== LOAD PRODUCT FOR EDIT ======================
if (isset($_GET['edit']) && is_numeric($_GET['edit'])) {
    $stmt = $conn->prepare("SELECT * FROM view_products WHERE ProductID = ?");
    $stmt->bind_param('i', $_GET['edit']);
    $stmt->execute();
    $edit_product = $stmt->get_result()->fetch_assoc();
    $edit_mode = $edit_product !== null;
    $stmt->close();
}

// ── Fetch all products from view ──
$result   = $conn->query("SELECT * FROM view_products");
$products = $result ? $result->fetch_all(MYSQLI_ASSOC) : [];

require_once 'includes/header.php';

function fuelClass($name) {
    $name = strtolower($name);
    if (str_contains($name, 'premium')) return 'premium';
    if (str_contains($name, 'diesel'))  return 'diesel';
    return 'unleaded';
}
?>

<style>
:root {
    --bg: #fff8fa; --card: #ffffff; --text: #3b2730; --sub: #8b6f78;
    --border: #efd6df; --accent: #b76e85; --accent-dark: #96546a;
    --accent-soft: #f7e6ec;
    --shadow: 0 12px 30px rgba(183, 110, 133, 0.12);
}
body { background: var(--bg); color: var(--text); font-family: 'DM Sans', sans-serif; }

.page-header { margin-bottom: 24px; }
.page-title  { font-size: 30px; font-weight: 800; margin-bottom: 6px; color: var(--text); }
.page-subtitle { font-size: 14px; color: var(--sub); }

.products-layout {
    display: grid;
    grid-template-columns: 1fr 400px;
    gap: 24px;
    align-items: start;
}

@media (max-width: 1050px) {
    .products-layout { grid-template-columns: 1fr; }
}

.card {
    background: var(--card);
    border: 1px solid var(--border);
    border-radius: 20px;
    box-shadow: var(--shadow);
    overflow: hidden;
}

.card-header {
    padding: 20px 24px;
    border-bottom: 1px solid var(--border);
    background: linear-gradient(135deg, #ffffff, #fff1f5);
    display: flex;
    align-items: flex-start;
    justify-content: space-between;
    gap: 12px;
}

.card-header-left .card-title { font-size: 18px; font-weight: 800; color: var(--text); }
.card-header-left .card-sub   { font-size: 13px; color: var(--sub); margin-top: 4px; }

.cancel-link {
    font-size: 13px;
    font-weight: 700;
    color: var(--accent);
    text-decoration: none;
    white-space: nowrap;
    margin-top: 4px;
    padding: 6px 12px;
    border-radius: 10px;
    background: var(--accent-soft);
    border: 1px solid #e7bcc9;
    transition: background 0.18s;
}
.cancel-link:hover { background: #f2d5e0; }

/* ─── Alerts ─── */
.alert {
    display: flex;
    align-items: center;
    gap: 10px;
    padding: 14px 18px;
    border-radius: 12px;
    font-size: 14px;
    font-weight: 500;
    margin-bottom: 20px;
    border: 1px solid transparent;
}
.alert-success { background: #fff4f7; color: #7c4054; border-color: #efd6df; }
.alert-error   { background: #fff0f2; color: #9b3f50; border-color: #f5c0cc; }
.alert svg { flex-shrink: 0; }

/* ─── Table ─── */
.table-wrap { overflow-x: auto; }

table { width: 100%; border-collapse: collapse; }

thead th {
    text-align: left;
    padding: 13px 18px;
    font-size: 11px;
    font-weight: 700;
    color: var(--sub);
    text-transform: uppercase;
    letter-spacing: 0.7px;
    background: #fff6f8;
    white-space: nowrap;
}

tbody td {
    padding: 15px 18px;
    border-top: 1px solid var(--border);
    vertical-align: middle;
    font-size: 14px;
    color: var(--text);
}

tbody tr:hover td { background: #fff8fa; }

.product-id   { color: var(--sub); font-weight: 700; font-size: 12px; font-family: monospace; }
.price-value  { font-weight: 800; color: var(--accent); }
.stock-value  { font-size: 15px; font-weight: 800; color: var(--text); }

/* Notes column */
.notes-cell {
    max-width: 180px;
}
.notes-text {
    font-size: 13px;
    color: var(--sub);
    line-height: 1.4;
    display: -webkit-box;
    -webkit-line-clamp: 2;
    -webkit-box-orient: vertical;
    overflow: hidden;
}
.notes-empty {
    font-size: 12px;
    color: #d4b8c2;
    font-style: italic;
}

.badge { padding: 6px 12px; border-radius: 999px; font-size: 12px; font-weight: 800; display: inline-block; }
.badge-premium  { background: #f5dce5; color: #8d4f64; }
.badge-diesel   { background: #ead4dc; color: #6f4051; }
.badge-unleaded { background: #fae9ee; color: #9d5e72; }

/* Stock adjust form */
.stock-form { display: flex; align-items: center; gap: 6px; }
.stock-form input[type="number"] {
    width: 90px;
    padding: 8px 10px;
    border: 1.5px solid var(--border);
    border-radius: 10px;
    font-size: 13px;
    color: var(--text);
    background: #fffbfc;
    outline: none;
    transition: border-color 0.18s;
}
.stock-form input[type="number"]:focus {
    border-color: var(--accent);
    box-shadow: 0 0 0 3px rgba(183,110,133,0.12);
}

.btn-set {
    padding: 8px 12px;
    border-radius: 10px;
    font-size: 12px;
    font-weight: 700;
    background: #fff;
    border: 1.5px solid var(--border);
    color: var(--accent-dark);
    cursor: pointer;
    transition: background 0.18s, border-color 0.18s;
    white-space: nowrap;
}
.btn-set:hover { background: var(--accent-soft); border-color: #e7bcc9; }

.btn-edit {
    display: inline-flex;
    align-items: center;
    gap: 5px;
    padding: 7px 13px;
    border-radius: 10px;
    font-size: 12px;
    font-weight: 700;
    text-decoration: none;
    background: var(--accent-soft);
    color: var(--accent-dark);
    border: 1px solid #e7bcc9;
    transition: background 0.18s;
    white-space: nowrap;
}
.btn-edit:hover { background: #f2d5e0; }

/* ─── Form ─── */
.form-body  { padding: 24px; }
.form-group { margin-bottom: 18px; }

label {
    display: block;
    font-size: 12px;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: 0.6px;
    color: var(--sub);
    margin-bottom: 8px;
}

.required-star { color: #b85c6c; }

.form-input {
    width: 100%;
    padding: 12px 14px;
    border: 1.5px solid var(--border);
    border-radius: 13px;
    font-size: 14px;
    color: var(--text);
    background: #fffbfc;
    outline: none;
    transition: border-color 0.18s, box-shadow 0.18s;
    font-family: inherit;
}
.form-input:focus {
    border-color: var(--accent);
    box-shadow: 0 0 0 3px rgba(183,110,133,0.12);
    background: #fff;
}
.form-input::placeholder { color: #d4b8c2; }

textarea.form-input {
    resize: vertical;
    min-height: 82px;
    line-height: 1.5;
}

.btn-submit {
    width: 100%;
    padding: 13px;
    border-radius: 13px;
    border: none;
    background: var(--accent);
    color: #fff;
    font-size: 14px;
    font-weight: 800;
    cursor: pointer;
    transition: background 0.18s, transform 0.1s;
    font-family: inherit;
    letter-spacing: 0.3px;
}
.btn-submit:hover  { background: var(--accent-dark); }
.btn-submit:active { transform: scale(0.98); }

.form-divider {
    height: 1px;
    background: var(--border);
    margin: 6px 0 20px;
}

.form-section-label {
    font-size: 11px;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: 0.8px;
    color: #b08090;
    margin-bottom: 14px;
}

.empty-state {
    padding: 56px 24px;
    text-align: center;
    color: var(--sub);
}
.empty-title { font-weight: 800; font-size: 16px; color: var(--text); margin-bottom: 6px; }
.empty-sub   { font-size: 13.5px; }
</style>

<!-- Page Header -->
<div class="page-header">
    <div class="page-title">Products</div>
    <div class="page-subtitle">Manage fuel products, pricing, stock levels, and notes.</div>
</div>

<!-- Alerts -->
<?php if ($success): ?>
    <div class="alert alert-success">
        <svg width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M20 6L9 17l-5-5"/></svg>
        <?= htmlspecialchars($success) ?>
    </div>
<?php endif; ?>
<?php if ($error): ?>
    <div class="alert alert-error">
        <svg width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><circle cx="12" cy="12" r="10"/><path d="M12 8v4m0 4h.01"/></svg>
        <?= htmlspecialchars($error) ?>
    </div>
<?php endif; ?>

<div class="products-layout">

    <!-- ── Products Table ── -->
    <div class="card">
        <div class="card-header">
            <div class="card-header-left">
                <div class="card-title">Fuel Products</div>
                <div class="card-sub"><?= count($products) ?> product<?= count($products) === 1 ? '' : 's' ?> registered</div>
            </div>
        </div>

        <div class="table-wrap">
            <?php if (empty($products)): ?>
                <div class="empty-state">
                    <div class="empty-title">No fuel products yet</div>
                    <div class="empty-sub">Add your first product using the form.</div>
                </div>
            <?php else: ?>
                <table>
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Fuel Type</th>
                            <th>Octane</th>
                            <th>Price / Liter</th>
                            <th>Stock</th>
                            <th>Notes</th>
                            <th>Adjust Stock</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($products as $p): ?>
                            <tr>
                                <td class="product-id">#<?= (int)$p['ProductID'] ?></td>

                                <td>
                                    <span class="badge badge-<?= fuelClass($p['Name']) ?>">
                                        <?= htmlspecialchars($p['Name']) ?>
                                    </span>
                                </td>

                                <td><?= htmlspecialchars($p['OctaneRating'] ?? '—') ?></td>

                                <td class="price-value">₱<?= number_format((float)($p['PricePerLiter'] ?? 0), 2) ?></td>

                                <td class="stock-value"><?= number_format((float)($p['CurrentStock'] ?? 0), 2) ?> L</td>

                                <td class="notes-cell">
                                    <?php $desc = trim($p['Description'] ?? ''); ?>
                                    <?php if ($desc !== ''): ?>
                                        <span class="notes-text" title="<?= htmlspecialchars($desc) ?>">
                                            <?= htmlspecialchars($desc) ?>
                                        </span>
                                    <?php else: ?>
                                        <span class="notes-empty">No notes</span>
                                    <?php endif; ?>
                                </td>

                                <td>
                                    <form method="POST" class="stock-form">
                                        <input type="hidden" name="action"     value="update_stock">
                                        <input type="hidden" name="product_id" value="<?= (int)$p['ProductID'] ?>">
                                        <input type="number" name="new_stock"  step="0.01" min="0"
                                               value="<?= htmlspecialchars($p['CurrentStock'] ?? 0) ?>" required>
                                        <button type="submit" class="btn-set">Set</button>
                                    </form>
                                </td>

                                <td>
                                    <a href="?edit=<?= (int)$p['ProductID'] ?>" class="btn-edit">
                                        <svg width="12" height="12" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24"><path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"/><path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"/></svg>
                                        Edit
                                    </a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php endif; ?>
        </div>
    </div>

    <!-- ── Add / Edit Form ── -->
    <div class="card">
        <div class="card-header">
            <div class="card-header-left">
                <div class="card-title"><?= $edit_mode ? 'Edit Product' : 'Add New Fuel Product' ?></div>
                <div class="card-sub"><?= $edit_mode ? 'Update product details below.' : 'Register a new gasoline or diesel product.' ?></div>
            </div>
            <?php if ($edit_mode): ?>
                <a href="products.php" class="cancel-link">✕ Cancel</a>
            <?php endif; ?>
        </div>

        <form method="POST" class="form-body" autocomplete="off">
            <input type="hidden" name="action" value="<?= $edit_mode ? 'update_product' : 'add' ?>">
            <?php if ($edit_mode): ?>
                <input type="hidden" name="product_id" value="<?= (int)$edit_product['ProductID'] ?>">
            <?php endif; ?>

            <div class="form-section-label">Product Info</div>

            <div class="form-group">
                <label for="name">Fuel Name <span class="required-star">*</span></label>
                <input class="form-input" type="text" id="name" name="name" required
                       placeholder="e.g. Premium Gasoline"
                       value="<?= htmlspecialchars($edit_product['Name'] ?? '') ?>">
            </div>

            <div class="form-group">
                <label for="price">Price per Liter (₱) <span class="required-star">*</span></label>
                <input class="form-input" type="number" id="price" name="price_per_liter"
                       step="0.01" min="0" required
                       placeholder="0.00"
                       value="<?= htmlspecialchars($edit_product['PricePerLiter'] ?? '0.00') ?>">
            </div>

            <div class="form-group">
                <label for="octane">Octane Rating</label>
                <input class="form-input" type="text" id="octane" name="octane"
                       placeholder="e.g. 91, 95, 97, Diesel"
                       value="<?= htmlspecialchars($edit_product['OctaneRating'] ?? '') ?>">
            </div>

            <div class="form-divider"></div>
            <div class="form-section-label">Notes <span style="font-weight:400;text-transform:none;letter-spacing:0;color:#c8a8b4;">(optional)</span></div>

            <div class="form-group">
                <label for="description">Description / Notes</label>
                <textarea class="form-input" id="description" name="description"
                          placeholder="e.g. High-performance fuel for modern engines..."><?= htmlspecialchars($edit_product['Description'] ?? '') ?></textarea>
            </div>

            <button type="submit" class="btn-submit">
                <?= $edit_mode ? '✓ Update Product' : '+ Add Fuel Product' ?>
            </button>
        </form>
    </div>

</div>

<?php require_once 'includes/footer.php'; ?>