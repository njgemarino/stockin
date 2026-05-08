<?php
require_once 'includes/auth.php';
require_once 'includes/db.php';

$success      = '';
$error        = '';
$errorDetails = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $supplier_id      = (int)($_POST['supplier_id']     ?? 0);
    $employee_id      = (int)($_POST['employee_id']     ?? 0);
    $delivery_date    = trim($_POST['delivery_date']    ?? '');
    $invoice_no       = trim($_POST['invoice_no']       ?? '');
    $supplier_invoice = trim($_POST['supplier_invoice'] ?? '');
    $truck_plate      = trim($_POST['truck_plate']      ?? '');
    $driver_firstname = trim($_POST['driver_firstname'] ?? '');
    $driver_lastname  = trim($_POST['driver_lastname']  ?? '');
    $driver_name      = $driver_firstname . ' ' . $driver_lastname;
    $remarks          = trim($_POST['remarks']          ?? '');

    $item_product_ids = array_map('intval',   $_POST['item_product_id'] ?? []);
    $item_quantities  = array_map('floatval', $_POST['item_quantity']   ?? []);

    if ($supplier_id <= 0) {
        $error = 'Supplier is required.';
    } elseif ($employee_id <= 0) {
        $error = 'Receiving employee is required.';
    } elseif (empty($delivery_date)) {
        $error = 'Delivery date & time is required.';
    } elseif (empty($item_product_ids)) {
        $error = 'At least one fuel line item is required.';
    } else {
        $lines = [];
        foreach ($item_product_ids as $i => $pid) {
            $qty = $item_quantities[$i] ?? 0;
            if ($pid <= 0 || $qty <= 0) {
                $error = 'Each fuel line must have a valid product and quantity greater than zero.';
                break;
            }
            $lines[] = ['product_id' => $pid, 'quantity' => $qty];
        }

        if (!$error && !empty($lines)) {
            $conn->begin_transaction();
            try {
                // Insert delivery header
                $stmt = $conn->prepare("
                    INSERT INTO stock_in
                        (SupplierID, EmployeeID, Date,
                         InvoiceNo, SupplierInvoiceNo, TruckPlate, DriverName, Remarks)
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?)
                ");
                $stmt->bind_param('iissssss',
                    $supplier_id, $employee_id, $delivery_date,
                    $invoice_no, $supplier_invoice, $truck_plate, $driver_name, $remarks
                );
                $stmt->execute();
                $stock_in_id = $conn->insert_id;
                $stmt->close();

                // Insert line items
                // Trigger trg_stockin_items_after_insert handles CurrentStock update
                $stmt_item = $conn->prepare("
                    INSERT INTO stock_in_items (StockInID, ProductID, Quantity)
                    VALUES (?, ?, ?)
                ");
                foreach ($lines as $line) {
                    $stmt_item->bind_param('iid',
                        $stock_in_id, $line['product_id'], $line['quantity']);
                    $stmt_item->execute();
                }
                $stmt_item->close();

                $conn->commit();
                $success = 'Fuel delivery has been successfully recorded.';

            } catch (Exception $e) {
                $conn->rollback();
                error_log('Stock-in transaction failed: ' . $e->getMessage());
                $error        = 'Failed to record delivery.';
                $errorDetails = $e->getMessage(); // ← change this line to show the real error
            }
        }
    }
}

// ── Reference data — all from views ──────────────────────────────────────────
$sup_res   = $conn->query("SELECT SupplierID, Name FROM vw_suppliers");
$suppliers = $sup_res ? $sup_res->fetch_all(MYSQLI_ASSOC) : [];

$prod_res  = $conn->query("SELECT ProductID, Name, CurrentStock FROM vw_products_stock");
$products  = $prod_res ? $prod_res->fetch_all(MYSQLI_ASSOC) : [];

$emp_res   = $conn->query("SELECT EmployeeID, FirstName, LastName FROM vw_employees");
$employees = $emp_res ? $emp_res->fetch_all(MYSQLI_ASSOC) : [];

$total_stock = array_sum(array_column($products, 'CurrentStock'));

// ── Delivery history — from view, grouped by StockInID ───────────────────────
$hist_res = $conn->query("
    SELECT StockInID, Date, InvoiceNo, SupplierInvoiceNo,
           TruckPlate, DriverName, Remarks,
           SupplierName, EmployeeName,
           ProductName, OctaneRating, Quantity
    FROM view_stockin_history
    ORDER BY Date DESC, StockInID DESC
");
$history_raw = $hist_res ? $hist_res->fetch_all(MYSQLI_ASSOC) : [];

// Group rows by StockInID (one delivery = many fuel items)
$history = [];
foreach ($history_raw as $row) {
    $id = $row['StockInID'];
    if (!isset($history[$id])) {
        $history[$id] = [
            'StockInID'         => $id,
            'Date'              => $row['Date'],
            'InvoiceNo'         => $row['InvoiceNo'],
            'SupplierInvoiceNo' => $row['SupplierInvoiceNo'],
            'TruckPlate'        => $row['TruckPlate'],
            'DriverName'        => $row['DriverName'],
            'Remarks'           => $row['Remarks'],
            'SupplierName'      => $row['SupplierName'],
            'EmployeeName'      => $row['EmployeeName'],
            'items'             => [],
        ];
    }
    $history[$id]['items'][] = [
        'ProductName'  => $row['ProductName'],
        'OctaneRating' => $row['OctaneRating'],
        'Quantity'     => (float)$row['Quantity'],
    ];
}

require_once 'includes/header.php';

function getFuelClass(string $name): string {
    $n = strtolower($name);
    if (str_contains($n, 'premium')) return 'premium';
    if (str_contains($n, 'diesel'))  return 'diesel';
    return 'unleaded';
}
?>

<style>
:root {
    --bg:          #fff8fa;
    --card:        #ffffff;
    --text:        #3b2730;
    --sub:         #8b6f78;
    --border:      #efd6df;
    --accent:      #b76e85;
    --accent-dark: #96546a;
    --accent-soft: #f7e6ec;
    --danger:      #b85c6c;
    --danger-soft: #fff0f2;
    --success:     #5a7c5a;
    --success-soft:#f0f7f0;
    --shadow:      0 12px 30px rgba(183,110,133,0.12);
    --radius:      20px;
    --radius-sm:   12px;
}
*,*::before,*::after{box-sizing:border-box;margin:0;padding:0}
body{background:var(--bg);color:var(--text);font-family:'DM Sans',sans-serif}

/* Page header */
.page-header{display:flex;align-items:flex-end;justify-content:space-between;flex-wrap:wrap;gap:12px;margin-bottom:28px}
.page-title{font-size:30px;font-weight:800;color:var(--text);line-height:1.1}
.page-subtitle{font-size:14px;color:var(--sub);margin-top:5px}
.page-badge{background:var(--accent-soft);color:var(--accent-dark);font-size:12px;font-weight:700;padding:6px 14px;border-radius:999px;border:1px solid #e7bcc9;white-space:nowrap}

/* Layout */
.stockin-layout{display:grid;grid-template-columns:1fr 300px;gap:24px;align-items:start}
@media(max-width:1000px){.stockin-layout{grid-template-columns:1fr}}

/* Card */
.card{background:var(--card);border:1px solid var(--border);border-radius:var(--radius);box-shadow:var(--shadow);overflow:hidden}
.card-header{padding:20px 26px;border-bottom:1px solid var(--border);background:linear-gradient(135deg,#fff,#fff1f5);display:flex;align-items:center;justify-content:space-between;gap:16px;flex-wrap:wrap}
.card-title{font-size:17px;font-weight:800;color:var(--text)}
.card-sub{font-size:13px;color:var(--sub);margin-top:3px}

/* Alerts */
.alert{display:flex;align-items:flex-start;gap:12px;margin:20px 26px 0;padding:14px 16px;border-radius:var(--radius-sm);font-size:14px;border:1px solid transparent}
.alert svg{flex-shrink:0;margin-top:1px}
.alert-title{font-weight:700;margin-bottom:2px}
.alert-sub{font-size:13px;opacity:.85}
.alert-success{background:var(--success-soft);color:var(--success);border-color:#c4dfcf}
.alert-error{background:var(--danger-soft);color:var(--danger);border-color:#f0c8c8}

/* Form */
.form-body{padding:24px 26px}
.section-block{margin-bottom:28px}
.section-label{font-size:11px;font-weight:700;text-transform:uppercase;letter-spacing:.9px;color:#b08090;margin-bottom:14px;display:flex;align-items:center;gap:8px}
.section-label::after{content:'';flex:1;height:1px;background:var(--border)}
.form-grid{display:grid;grid-template-columns:1fr 1fr;gap:16px}
.full-col{grid-column:1/-1}
.form-group{display:flex;flex-direction:column}
label{font-size:12px;font-weight:700;text-transform:uppercase;letter-spacing:.6px;color:var(--sub);margin-bottom:7px}
.required-star{color:var(--danger);margin-left:2px}
.form-input,select.form-input,textarea.form-input{width:100%;padding:11px 14px;border:1.5px solid var(--border);border-radius:var(--radius-sm);font-size:14px;font-family:'DM Sans',sans-serif;color:var(--text);background:#fffbfc;outline:none;transition:border-color .18s,box-shadow .18s;appearance:none}
.form-input:focus,select.form-input:focus,textarea.form-input:focus{border-color:var(--accent);box-shadow:0 0 0 3px rgba(183,110,133,.12);background:#fff}
.form-input::placeholder,textarea.form-input::placeholder{color:#d4b8c2}
textarea.form-input{resize:vertical;min-height:88px;line-height:1.5}
select.form-input{background-image:url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='12' height='8' viewBox='0 0 12 8'%3E%3Cpath d='M1 1l5 5 5-5' stroke='%238b6f78' stroke-width='1.5' fill='none' stroke-linecap='round'/%3E%3C/svg%3E");background-repeat:no-repeat;background-position:right 14px center;padding-right:36px;cursor:pointer}
.invoice-highlight{background:#fff5f8;border:1.5px dashed #e7bcc9;border-radius:var(--radius-sm);padding:14px 16px;margin-bottom:20px;display:flex;align-items:center;gap:10px;font-size:13px;color:var(--accent-dark);font-weight:600}
.invoice-highlight svg{flex-shrink:0;opacity:.7}

/* Fuel lines */
.fuel-lines-table{width:100%;border-collapse:collapse;margin-bottom:12px}
.fuel-lines-table th{font-size:11px;font-weight:700;text-transform:uppercase;letter-spacing:.6px;color:var(--sub);padding:0 10px 10px;text-align:left}
.fuel-lines-table th:last-child{width:44px}
.fuel-line-row td{padding:5px 6px;vertical-align:middle}
.fuel-line-row td:first-child{padding-left:0}
.remove-line-btn{width:34px;height:34px;border-radius:8px;border:1.5px solid #f0c8c8;background:var(--danger-soft);color:var(--danger);cursor:pointer;display:flex;align-items:center;justify-content:center;transition:background .15s}
.remove-line-btn:hover{background:#ffe0e4;border-color:var(--danger)}
.btn-add-line{display:inline-flex;align-items:center;gap:8px;padding:10px 16px;border-radius:var(--radius-sm);border:1.5px dashed #e7bcc9;background:var(--accent-soft);color:var(--accent-dark);font-family:'DM Sans',sans-serif;font-size:13px;font-weight:700;cursor:pointer;transition:background .15s}
.btn-add-line:hover{background:#f0d4de;border-color:var(--accent)}
.fuel-total-row{display:flex;align-items:center;justify-content:flex-end;gap:10px;margin-top:10px;padding-top:10px;border-top:1px solid var(--border);font-size:13px;color:var(--sub);font-weight:700}
.fuel-total-val{font-size:16px;color:var(--accent-dark);font-weight:800}

/* Buttons */
.form-actions{display:flex;gap:12px;align-items:center;margin-top:6px}
.btn-submit{flex:1;padding:14px;border-radius:var(--radius-sm);border:none;background:var(--accent);color:#fff;font-family:'DM Sans',sans-serif;font-size:15px;font-weight:800;cursor:pointer;transition:background .18s,transform .1s}
.btn-submit:hover{background:var(--accent-dark)}
.btn-submit:active{transform:scale(.98)}
.btn-reset{padding:14px 20px;border-radius:var(--radius-sm);border:1.5px solid var(--border);background:#fff;color:var(--sub);font-family:'DM Sans',sans-serif;font-size:14px;font-weight:700;cursor:pointer;transition:background .18s;white-space:nowrap}
.btn-reset:hover{background:var(--accent-soft);border-color:#e7bcc9;color:var(--accent-dark)}

/* Inventory sidebar */
.inventory-body{padding:20px}
.inventory-item{margin-bottom:18px}
.inventory-item:last-of-type{margin-bottom:0}
.inventory-row{display:flex;justify-content:space-between;align-items:baseline;margin-bottom:7px}
.inventory-name{font-size:13.5px;font-weight:700;color:var(--text)}
.inventory-value{font-size:13px;font-weight:700;color:var(--accent)}
.progress-track{height:7px;background:var(--accent-soft);border-radius:999px;overflow:hidden}
.progress-bar{height:100%;border-radius:999px;transition:width .4s ease}
.progress-bar.premium{background:linear-gradient(90deg,#d48ca0,#b76e85)}
.progress-bar.diesel{background:linear-gradient(90deg,#c07890,#96546a)}
.progress-bar.unleaded{background:linear-gradient(90deg,#e0a0b8,#c888a0)}
.inventory-divider{height:1px;background:var(--border);margin:18px 0}
.total-box{background:var(--accent-soft);border:1px solid #e7bcc9;border-radius:var(--radius-sm);padding:14px 16px;display:flex;justify-content:space-between;align-items:center}
.total-label{font-size:12px;font-weight:700;text-transform:uppercase;letter-spacing:.6px;color:var(--sub)}
.total-value{font-size:17px;font-weight:800;color:var(--accent-dark)}
.empty-inventory{padding:32px 20px;text-align:center;color:var(--sub);font-size:13.5px}

/* ── History Table ─────────────────────────────────────────────────────────── */
.history-section{margin-top:32px}

.history-toolbar{display:flex;align-items:center;gap:10px}
.history-search{padding:8px 14px;border:1.5px solid var(--border);border-radius:var(--radius-sm);font-family:'DM Sans',sans-serif;font-size:13px;color:var(--text);background:#fffbfc;outline:none;width:240px;transition:border-color .18s}
.history-search:focus{border-color:var(--accent);box-shadow:0 0 0 3px rgba(183,110,133,.10)}
.history-count{font-size:12px;color:var(--sub);font-weight:600;white-space:nowrap}

.history-table-wrap{overflow-x:auto}

.history-table{width:100%;border-collapse:collapse;min-width:960px}
.history-table thead th{
    padding:12px 16px;
    font-size:11px;font-weight:700;text-transform:uppercase;letter-spacing:.7px;
    color:var(--sub);border-bottom:2px solid var(--border);
    background:linear-gradient(135deg,#fff,#fff1f5);
    white-space:nowrap;text-align:left
}

/* Each delivery = one <tr> spanning full row */
.delivery-row{border-top:2px solid var(--border)}
.delivery-row:first-child{border-top:none}
.delivery-row.hidden{display:none}

.delivery-row td{
    padding:16px 16px;
    vertical-align:top;
    font-size:13.5px;
    background:#fff;
}
.delivery-row:nth-child(even) td{background:#fffbfc}
.delivery-row td:not(:last-child){border-right:1px solid #faeaf0}

/* sub-labels inside cells */
.cell-id    {font-size:11px;font-weight:800;color:var(--accent-dark);text-transform:uppercase;letter-spacing:.5px}
.cell-main  {font-size:13.5px;font-weight:700;color:var(--text);margin-top:3px}
.cell-meta  {font-size:12px;color:var(--sub);margin-top:2px}
.null-val   {color:#d4b8c2;font-style:italic;font-size:12px}

/* fuel pill */
.fuel-pill{display:inline-flex;align-items:center;gap:5px;font-size:12.5px;font-weight:700;padding:3px 10px;border-radius:999px;margin-bottom:4px;white-space:nowrap}
.fuel-pill.premium {background:#fdf0f4;color:#96546a}
.fuel-pill.diesel  {background:#f0f4fd;color:#546496}
.fuel-pill.unleaded{background:#f0fdf4;color:#3a7c5a}
.fuel-dot{width:6px;height:6px;border-radius:50%;flex-shrink:0}
.fuel-pill.premium  .fuel-dot{background:#b76e85}
.fuel-pill.diesel   .fuel-dot{background:#6e85b7}
.fuel-pill.unleaded .fuel-dot{background:#5a9a7c}
.fuel-qty{font-weight:800;color:var(--accent-dark)}
.fuel-unit{font-size:11px;color:var(--sub)}

/* subtotal badge */
.subtotal-badge{display:inline-block;margin-top:8px;padding:4px 12px;border-radius:999px;background:var(--accent-soft);border:1px solid #e7bcc9;font-size:12px;font-weight:800;color:var(--accent-dark)}

.empty-history{padding:56px 24px;text-align:center;color:var(--sub)}
.empty-history svg{opacity:.2;margin-bottom:14px;display:block;margin-left:auto;margin-right:auto}
.empty-history p{font-size:14px}
</style>

<!-- Page Header -->
<div class="page-header">
    <div>
        <div class="page-title">Fuel Delivery Receipt</div>
        <div class="page-subtitle">Record incoming fuel stock-in transactions</div>
    </div>
    <div class="page-badge">Stock-In</div>
</div>

<div class="stockin-layout">

    <!-- ── Form Card ── -->
    <div class="card">
        <div class="card-header">
            <div>
                <div class="card-title">New Fuel Delivery</div>
                <div class="card-sub">Complete all required fields to log the delivery.</div>
            </div>
        </div>

        <?php if ($success): ?>
        <div class="alert alert-success">
            <svg width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M20 6L9 17l-5-5"/></svg>
            <div><div class="alert-title">Delivery Recorded</div><div class="alert-sub"><?= htmlspecialchars($success) ?></div></div>
        </div>
        <?php endif; ?>
        <?php if ($error): ?>
        <div class="alert alert-error">
            <svg width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><circle cx="12" cy="12" r="10"/><path d="M12 8v4m0 4h.01"/></svg>
            <div><div class="alert-title"><?= htmlspecialchars($error) ?></div><div class="alert-sub"><?= htmlspecialchars($errorDetails ?: 'Please check all required fields.') ?></div></div>
        </div>
        <?php endif; ?>

        <form method="POST" id="stockin-form" class="form-body" autocomplete="off">

            <!-- Delivery & Invoice -->
            <div class="section-block">
                <div class="section-label">Delivery &amp; Invoice Details</div>
                <div class="invoice-highlight">
                    <svg width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/></svg>
                    Ensure invoice numbers match the physical delivery documents.
                </div>
                <div class="form-grid">
                    <div class="form-group">
                        <label for="invoice_no">Internal Delivery No.</label>
                        <input class="form-input" type="text" id="invoice_no" name="invoice_no"
                               value="DEL-<?= date('Ymd') ?>-<?= rand(100,999) ?>"
                               placeholder="e.g. DEL-<?= date('Ymd') ?>-001">
                    </div>
                    <div class="form-group">
                        <label for="supplier_invoice">Supplier Invoice No. <span class="required-star">*</span></label>
                        <input class="form-input" type="text" id="supplier_invoice" name="supplier_invoice"
                               placeholder="e.g. INV-SUP-98765" required>
                    </div>
                    <div class="form-group">
                        <label for="delivery_date">Delivery Date &amp; Time <span class="required-star">*</span></label>
                        <input class="form-input" type="datetime-local" id="delivery_date" name="delivery_date"
                               value="<?= date('Y-m-d\TH:i') ?>" required>
                    </div>
                    <div class="form-group">
                        <label for="truck_plate">Tank Truck Plate No. <span class="required-star">*</span></label>
                        <input class="form-input" type="text" id="truck_plate" name="truck_plate"
                               placeholder="e.g. ABC 12-34" required>
                    </div>
                </div>
            </div>

            <!-- Driver -->
            <div class="section-block">
                <div class="section-label">Driver Information</div>
                <div class="form-grid">
                    <div class="form-group">
                        <label for="driver_firstname">Driver First Name <span class="required-star">*</span></label>
                        <input class="form-input" type="text" id="driver_firstname" name="driver_firstname" placeholder="e.g. Juan" required>
                    </div>
                    <div class="form-group">
                        <label for="driver_lastname">Driver Last Name <span class="required-star">*</span></label>
                        <input class="form-input" type="text" id="driver_lastname" name="driver_lastname" placeholder="e.g. Dela Cruz" required>
                    </div>
                </div>
            </div>

            <!-- Supplier & Receiver -->
            <div class="section-block">
                <div class="section-label">Supplier &amp; Receiver</div>
                <div class="form-grid">
                    <div class="form-group">
                        <label for="supplier_id">Supplier <span class="required-star">*</span></label>
                        <select class="form-input" id="supplier_id" name="supplier_id" required>
                            <option value="">Select supplier</option>
                            <?php foreach ($suppliers as $s): ?>
                                <option value="<?= $s['SupplierID'] ?>"><?= htmlspecialchars($s['Name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="employee_id">Received &amp; Verified By <span class="required-star">*</span></label>
                        <select class="form-input" id="employee_id" name="employee_id" required>
                            <option value="">Select employee</option>
                            <?php foreach ($employees as $e): ?>
                                <option value="<?= $e['EmployeeID'] ?>"><?= htmlspecialchars($e['FirstName'] . ' ' . $e['LastName']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
            </div>

            <!-- Fuel Lines -->
            <div class="section-block">
                <div class="section-label">Fuel Products Delivered <span class="required-star">*</span></div>
                <table class="fuel-lines-table">
                    <thead>
                        <tr>
                            <th>Fuel Type</th>
                            <th style="width:190px">Quantity (Liters)</th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody id="fuel-lines-body"></tbody>
                </table>
                <button type="button" class="btn-add-line" id="add-line-btn">
                    <svg width="14" height="14" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path d="M12 5v14M5 12h14"/></svg>
                    Add Fuel Type
                </button>
                <div class="fuel-total-row">
                    <span>Total Quantity:</span>
                    <span class="fuel-total-val" id="fuel-grand-total">0.00 L</span>
                </div>
            </div>

            <!-- Remarks -->
            <div class="section-block">
                <div class="section-label">Remarks / Notes</div>
                <textarea class="form-input" id="remarks" name="remarks"
                          placeholder="Tank temperature, seal number, any observations..."></textarea>
            </div>

            <div class="form-actions">
                <button type="submit" class="btn-submit">Confirm Fuel Delivery</button>
                <button type="reset" class="btn-reset" id="reset-btn">Clear</button>
            </div>
        </form>
    </div>

    <!-- ── Inventory Sidebar ── -->
    <div class="card">
        <div class="card-header">
            <div>
                <div class="card-title">Current Inventory</div>
                <div class="card-sub">Live stock levels</div>
            </div>
        </div>
        <div class="inventory-body">
            <?php if (empty($products)): ?>
                <div class="empty-inventory">No products registered.</div>
            <?php else: ?>
                <?php foreach ($products as $p):
                    $stock = (float)$p['CurrentStock'];
                    $pct   = min(100, ($stock / 12000) * 100);
                    $fc    = getFuelClass($p['Name']);
                ?>
                <div class="inventory-item">
                    <div class="inventory-row">
                        <div class="inventory-name"><?= htmlspecialchars($p['Name']) ?></div>
                        <div class="inventory-value"><?= number_format($stock, 2) ?> L</div>
                    </div>
                    <div class="progress-track">
                        <div class="progress-bar <?= $fc ?>" style="width:<?= $pct ?>%"></div>
                    </div>
                </div>
                <?php endforeach; ?>
                <div class="inventory-divider"></div>
                <div class="total-box">
                    <div class="total-label">Total Stock</div>
                    <div class="total-value"><?= number_format($total_stock, 2) ?> L</div>
                </div>
            <?php endif; ?>
        </div>
    </div>

</div>

<!-- ══════════════════════════════════════════════════════════════
     DELIVERY HISTORY
══════════════════════════════════════════════════════════════ -->
<div class="history-section">
    <div class="card">
        <div class="card-header">
            <div>
                <div class="card-title">Delivery History</div>
                <div class="card-sub">All recorded fuel stock-in transactions</div>
            </div>
            <div class="history-toolbar">
                <input type="text" id="history-search" class="history-search"
                       placeholder="Search by invoice, truck, driver, fuel…">
                <div class="history-count" id="history-count">
                    <?= count($history) ?> record<?= count($history) !== 1 ? 's' : '' ?>
                </div>
            </div>
        </div>

        <div class="history-table-wrap">
        <?php if (empty($history)): ?>
            <div class="empty-history">
                <svg width="52" height="52" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24">
                    <path d="M9 5H7a2 2 0 0 0-2 2v12a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2V7a2 2 0 0 0-2-2h-2"/>
                    <rect x="9" y="3" width="6" height="4" rx="1"/>
                </svg>
                <p>No deliveries recorded yet.</p>
            </div>
        <?php else: ?>
        <table class="history-table">
            <thead>
                <tr>
                    <th>#&nbsp;/ Date</th>
                    <th>Internal Delivery No.</th>
                    <th>Supplier Invoice No.</th>
                    <th>Truck Plate</th>
                    <th>Driver</th>
                    <th>Supplier</th>
                    <th>Fuel Types &amp; Quantities</th>
                    <th>Total (L)</th>
                    <th>Received By</th>
                    <th>Remarks</th>
                </tr>
            </thead>
            <tbody id="history-tbody">
            <?php foreach ($history as $del):
                $totalQty   = array_sum(array_column($del['items'], 'Quantity'));
                $searchText = strtolower(implode(' ', [
                    $del['StockInID'],
                    $del['InvoiceNo'],
                    $del['SupplierInvoiceNo'],
                    $del['TruckPlate'],
                    $del['DriverName'],
                    $del['SupplierName'],
                    $del['EmployeeName'],
                    $del['Remarks'],
                    implode(' ', array_column($del['items'], 'ProductName')),
                ]));
            ?>
                <tr class="delivery-row" data-search="<?= htmlspecialchars($searchText) ?>">

                    <!-- # / Date -->
                    <td>
                        <div class="cell-id">#<?= $del['StockInID'] ?></div>
                        <div class="cell-main"><?= date('M d, Y', strtotime($del['Date'])) ?></div>
                        <div class="cell-meta"><?= date('h:i A', strtotime($del['Date'])) ?></div>
                    </td>

                    <!-- Internal Invoice -->
                    <td>
                        <?php if ($del['InvoiceNo']): ?>
                            <span style="font-weight:700"><?= htmlspecialchars($del['InvoiceNo']) ?></span>
                        <?php else: ?>
                            <span class="null-val">—</span>
                        <?php endif; ?>
                    </td>

                    <!-- Supplier Invoice -->
                    <td>
                        <?php if ($del['SupplierInvoiceNo']): ?>
                            <span style="font-weight:700"><?= htmlspecialchars($del['SupplierInvoiceNo']) ?></span>
                        <?php else: ?>
                            <span class="null-val">—</span>
                        <?php endif; ?>
                    </td>

                    <!-- Truck Plate -->
                    <td style="font-weight:700">
                        <?= $del['TruckPlate'] ? htmlspecialchars($del['TruckPlate']) : '<span class="null-val">—</span>' ?>
                    </td>

                    <!-- Driver -->
                    <td>
                        <?= $del['DriverName'] ? htmlspecialchars($del['DriverName']) : '<span class="null-val">—</span>' ?>
                    </td>

                    <!-- Supplier -->
                    <td style="font-weight:600;color:var(--accent-dark)">
                        <?= htmlspecialchars($del['SupplierName']) ?>
                    </td>

                    <!-- Fuel Types & Quantities -->
                    <td>
                        <?php foreach ($del['items'] as $item):
                            $fc = getFuelClass($item['ProductName']);
                        ?>
                        <div style="display:flex;align-items:center;gap:8px;margin-bottom:5px">
                            <span class="fuel-pill <?= $fc ?>">
                                <span class="fuel-dot"></span>
                                <?= htmlspecialchars($item['ProductName']) ?>
                                <?php if ($item['OctaneRating']): ?>
                                    <span style="font-weight:400;opacity:.65;font-size:11px"><?= htmlspecialchars($item['OctaneRating']) ?></span>
                                <?php endif; ?>
                            </span>
                            <span class="fuel-qty"><?= number_format($item['Quantity'], 2) ?></span>
                            <span class="fuel-unit">L</span>
                        </div>
                        <?php endforeach; ?>
                    </td>

                    <!-- Total -->
                    <td style="font-size:15px;font-weight:800;color:var(--accent-dark);white-space:nowrap">
                        <?= number_format($totalQty, 2) ?> <span style="font-size:12px;font-weight:400;color:var(--sub)">L</span>
                    </td>

                    <!-- Received By -->
                    <td><?= htmlspecialchars($del['EmployeeName']) ?></td>

                    <!-- Remarks -->
                    <td style="font-size:12.5px;color:var(--sub);max-width:150px;word-break:break-word">
                        <?= $del['Remarks'] ? htmlspecialchars($del['Remarks']) : '<span class="null-val">—</span>' ?>
                    </td>

                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
        <?php endif; ?>
        </div>
    </div>
</div>

<script>
/* ── Fuel line builder ─────────────────────────────────────── */
const products = <?= json_encode(array_values($products)) ?>;
let lineCount  = 0;

function buildOptions(sel = '') {
    let h = '<option value="">Select fuel type</option>';
    products.forEach(p => {
        h += `<option value="${p.ProductID}"${String(p.ProductID)===String(sel)?' selected':''}>${p.Name}</option>`;
    });
    return h;
}

function addLine(pid = '', qty = '') {
    lineCount++;
    const tbody = document.getElementById('fuel-lines-body');
    const tr    = document.createElement('tr');
    tr.className = 'fuel-line-row';
    tr.innerHTML = `
        <td><select class="form-input" name="item_product_id[]" required>${buildOptions(pid)}</select></td>
        <td><input  class="form-input line-qty" type="number" name="item_quantity[]"
                    step="0.01" min="0.01" placeholder="0.00" value="${qty}" required></td>
        <td>
            <button type="button" class="remove-line-btn" title="Remove">
                <svg width="14" height="14" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                    <path d="M18 6L6 18M6 6l12 12"/>
                </svg>
            </button>
        </td>`;
    tr.querySelector('.remove-line-btn').addEventListener('click', () => {
        tr.remove(); updateTotal();
        if (!document.querySelector('.fuel-line-row')) addLine();
    });
    tr.querySelector('.line-qty').addEventListener('input', updateTotal);
    tbody.appendChild(tr);
    updateTotal();
}

function updateTotal() {
    let sum = 0;
    document.querySelectorAll('.line-qty').forEach(i => {
        const v = parseFloat(i.value); if (!isNaN(v) && v > 0) sum += v;
    });
    document.getElementById('fuel-grand-total').textContent =
        sum.toLocaleString('en-PH', {minimumFractionDigits:2, maximumFractionDigits:2}) + ' L';
}

document.getElementById('add-line-btn').addEventListener('click', () => addLine());
document.getElementById('reset-btn').addEventListener('click', () => {
    setTimeout(() => {
        document.getElementById('fuel-lines-body').innerHTML = '';
        lineCount = 0; addLine();
    }, 0);
});
addLine();   // start with one row

/* ── History search ────────────────────────────────────────── */
const searchEl = document.getElementById('history-search');
const countEl  = document.getElementById('history-count');

if (searchEl) {
    searchEl.addEventListener('input', () => {
        const q = searchEl.value.trim().toLowerCase();
        let n = 0;
        document.querySelectorAll('#history-tbody .delivery-row').forEach(row => {
            const show = !q || row.dataset.search.includes(q);
            row.classList.toggle('hidden', !show);
            if (show) n++;
        });
        if (countEl) countEl.textContent = n + ' record' + (n !== 1 ? 's' : '');
    });
}
</script>

<?php require_once 'includes/footer.php'; ?>