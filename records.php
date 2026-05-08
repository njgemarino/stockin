<?php
require_once 'includes/auth.php';
require_once 'includes/db.php';

// ── Delete ──
if (isset($_GET['delete']) && is_numeric($_GET['delete'])) {
    $id = (int)$_GET['delete'];
    $stmt = $conn->prepare("DELETE FROM stock_in WHERE StockInID = ?");
    $stmt->bind_param('i', $id);
    $stmt->execute();
    $stmt->close();
    header('Location: records.php?deleted=1');
    exit();
}

$search      = trim($_GET['search']    ?? '');
$fuel_filter = trim($_GET['fuel']      ?? '');
$date_from   = trim($_GET['date_from'] ?? '');
$date_to     = trim($_GET['date_to']   ?? '');

// ── Build WHERE on top of the view ──
$where  = ['1=1'];
$params = [];
$types  = '';

if ($search !== '') {
    $where[] = "(Supplier LIKE ? OR Employee LIKE ? OR FuelType LIKE ?)";
    $like = "%{$search}%";
    array_push($params, $like, $like, $like);
    $types .= 'sss';
}

if ($fuel_filter !== '') {
    $where[] = "FuelType = ?";
    $params[] = $fuel_filter;
    $types .= 's';
}

if ($date_from !== '') {
    $where[] = "DATE(Date) >= ?";
    $params[] = $date_from;
    $types .= 's';
}

if ($date_to !== '') {
    $where[] = "DATE(Date) <= ?";
    $params[] = $date_to;
    $types .= 's';
}

// ── Query the view ──
$sql = "
    SELECT StockInID, Date, Supplier, Employee,
           InvoiceNo, SupplierInvoiceNo, TruckPlate, DriverName, Remarks,
           FuelType, Quantity
    FROM view_stockin_history
    WHERE " . implode(' AND ', $where) . "
    ORDER BY Date DESC, StockInID DESC
";

$stmt = $conn->prepare($sql);
if (!empty($params)) {
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$result   = $stmt->get_result();
$rows_raw = $result ? $result->fetch_all(MYSQLI_ASSOC) : [];
$stmt->close();

// Group by StockInID — one delivery card per transaction
$deliveries = [];
foreach ($rows_raw as $row) {
    $id = $row['StockInID'];
    if (!isset($deliveries[$id])) {
        $deliveries[$id] = [
            'StockInID'         => $id,
            'Date'              => $row['Date'],
            'Supplier'          => $row['Supplier'],
            'Employee'          => $row['Employee'],
            'InvoiceNo'         => $row['InvoiceNo'],
            'SupplierInvoiceNo' => $row['SupplierInvoiceNo'],
            'TruckPlate'        => $row['TruckPlate'],
            'DriverName'        => $row['DriverName'],
            'Remarks'           => $row['Remarks'],
            'items'             => [],
            'totalQty'          => 0,
        ];
    }
    $deliveries[$id]['items'][] = [
        'FuelType' => $row['FuelType'],
        'Quantity' => (float)$row['Quantity'],
    ];
    $deliveries[$id]['totalQty'] += (float)$row['Quantity'];
}

$totalQuantity = array_sum(array_column($deliveries, 'totalQty'));

// ── Fuel filter dropdown ──
$productsResult = $conn->query("SELECT Name FROM view_product_names");
$productsList   = $productsResult ? $productsResult->fetch_all(MYSQLI_ASSOC) : [];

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
    --accent-soft: #f7e6ec; --danger: #b85c6c;
    --shadow: 0 12px 30px rgba(183,110,133,0.12);
}
body { background:var(--bg); color:var(--text); }

.page-header   { margin-bottom:24px; }
.page-title    { font-size:30px; font-weight:800; color:var(--text); margin-bottom:6px; }
.page-subtitle { font-size:14px; color:var(--sub); }

.alert         { margin-bottom:18px; padding:14px 16px; border-radius:14px; font-size:14px; border:1px solid var(--border); }
.alert-success { background:#fff4f7; color:#7c4054; }

.card { background:var(--card); border:1px solid var(--border); border-radius:20px; overflow:hidden; box-shadow:var(--shadow); }
.card-header { padding:22px 24px; border-bottom:1px solid var(--border); background:linear-gradient(135deg,#fff,#fff1f5); display:flex; justify-content:space-between; align-items:center; gap:16px; }
.card-title  { font-size:18px; font-weight:800; color:var(--text); }
.card-sub    { font-size:13px; color:var(--sub); margin-top:5px; }

.btn { display:inline-flex; align-items:center; justify-content:center; padding:11px 15px; border-radius:12px; text-decoration:none; font-size:13px; font-weight:800; border:none; cursor:pointer; transition:0.2s; white-space:nowrap; font-family:inherit; }
.btn-primary { background:var(--accent); color:#fff; }
.btn-primary:hover { background:var(--accent-dark); }
.btn-outline { background:#fff; color:var(--accent-dark); border:1px solid var(--border); }
.btn-outline:hover { background:#fff2f5; border-color:#e7bcc9; }
.btn-danger  { color:var(--danger); border:1px solid #e7bcc9; background:#fff6f8; padding:8px 12px; font-size:12px; }
.btn-danger:hover { background:#fff0f2; }

.filter-bar { padding:18px 22px; border-bottom:1px solid var(--border); display:grid; grid-template-columns:1.5fr 1fr 1fr 1fr auto auto; gap:12px; align-items:center; background:#fff; }

input, select { width:100%; border:1px solid var(--border); background:#fff; color:var(--text); border-radius:14px; padding:12px 14px; font-size:14px; outline:none; transition:0.2s; font-family:inherit; }
input:focus, select:focus { border-color:var(--accent); box-shadow:0 0 0 4px rgba(183,110,133,0.12); }

.table-wrap { width:100%; overflow-x:auto; }
table { width:100%; border-collapse:collapse; }
th { text-align:left; padding:15px 18px; font-size:12px; color:var(--sub); text-transform:uppercase; letter-spacing:0.6px; background:#fff6f8; }
td { padding:16px 18px; font-size:14px; color:var(--text); border-top:1px solid var(--border); vertical-align:middle; }

tbody tr.clickable-row { cursor:pointer; transition:background 0.15s; }
tbody tr.clickable-row:hover td { background:#ffeef4; }

.record-id { color:var(--sub); font-size:12px; font-weight:800; }
.date-main { font-weight:800; color:var(--text); }
.date-sub  { display:block; color:var(--sub); font-size:12px; margin-top:3px; }
.quantity  { font-weight:800; color:var(--text); }

.badge { display:inline-flex; align-items:center; padding:5px 10px; border-radius:999px; font-size:12px; font-weight:800; margin:2px 2px 2px 0; }
.badge-premium  { background:#f5dce5; color:#8d4f64; }
.badge-diesel   { background:#ead4dc; color:#6f4051; }
.badge-unleaded { background:#fae9ee; color:#9d5e72; }

.empty-state { padding:48px 20px; text-align:center; }
.empty-title { font-size:16px; font-weight:800; color:var(--text); margin-bottom:6px; }
.empty-sub   { font-size:14px; color:var(--sub); }

tfoot td { background:#fff6f8; font-weight:800; }
.total-label { color:var(--sub); font-size:12px; letter-spacing:0.7px; text-transform:uppercase; font-weight:800; }

@media(max-width:1100px){ .filter-bar{grid-template-columns:1fr 1fr;} }
@media(max-width:640px) { .card-header{flex-direction:column;align-items:flex-start;} .filter-bar{grid-template-columns:1fr;} .btn{width:100%;} }

/* ── Receipt Modal ── */
.modal-overlay {
    display:none; position:fixed; inset:0; z-index:9999;
    background:rgba(59,39,48,0.5); backdrop-filter:blur(5px);
    align-items:center; justify-content:center; padding:20px;
}
.modal-overlay.open { display:flex; }

.modal {
    background:#fff; border-radius:24px;
    box-shadow:0 28px 70px rgba(183,110,133,0.25);
    width:100%; max-width:640px; max-height:90vh; overflow-y:auto;
    animation:modalIn 0.22s cubic-bezier(0.34,1.56,0.64,1);
}
@keyframes modalIn {
    from { opacity:0; transform:translateY(24px) scale(0.95); }
    to   { opacity:1; transform:none; }
}

.modal-header {
    padding:24px 28px 18px; border-bottom:1px solid var(--border);
    background:linear-gradient(135deg,#fff,#fff1f5);
    display:flex; align-items:flex-start; justify-content:space-between; gap:12px;
    border-radius:24px 24px 0 0; position:sticky; top:0; z-index:1;
}
.modal-title { font-size:21px; font-weight:800; color:var(--text); }
.modal-sub   { font-size:13px; color:var(--sub); margin-top:4px; }
.modal-close {
    width:34px; height:34px; border-radius:50%; border:1.5px solid var(--border);
    background:#fff; color:var(--sub); font-size:20px; cursor:pointer; line-height:1;
    display:flex; align-items:center; justify-content:center; flex-shrink:0; transition:background 0.15s;
}
.modal-close:hover { background:var(--accent-soft); color:var(--accent-dark); }

.modal-body { padding:24px 28px; }

.receipt-section { margin-bottom:22px; }
.receipt-section:last-child { margin-bottom:0; }

.receipt-section-label {
    font-size:10.5px; font-weight:800; text-transform:uppercase;
    letter-spacing:1px; color:#c8a0b0; margin-bottom:12px;
    display:flex; align-items:center; gap:8px;
}
.receipt-section-label::after { content:''; flex:1; height:1px; background:var(--border); }

.receipt-grid { display:grid; grid-template-columns:1fr 1fr; gap:14px; }
.receipt-field { display:flex; flex-direction:column; gap:4px; }
.receipt-label { font-size:11px; font-weight:700; text-transform:uppercase; letter-spacing:0.5px; color:var(--sub); }
.receipt-value { font-size:14px; font-weight:600; color:var(--text); word-break:break-word; }
.null-val { color:#d4b8c2; font-style:italic; font-weight:400; }

.fuel-lines { display:flex; flex-direction:column; gap:8px; }
.fuel-line-item {
    display:flex; align-items:center; justify-content:space-between;
    background:var(--accent-soft); border:1px solid #e7bcc9;
    border-radius:12px; padding:12px 16px;
}
.fuel-line-name { font-size:14px; font-weight:700; color:var(--accent-dark); }
.fuel-line-qty  { font-size:16px; font-weight:800; color:var(--accent-dark); }
.fuel-line-unit { font-size:12px; color:var(--sub); margin-left:3px; }

.receipt-total {
    display:flex; justify-content:space-between; align-items:center;
    background:var(--accent); border-radius:12px; padding:14px 18px;
    margin-top:12px; color:#fff;
}
.receipt-total-label { font-size:12px; font-weight:700; text-transform:uppercase; letter-spacing:0.6px; opacity:0.85; }
.receipt-total-val   { font-size:22px; font-weight:800; }

.modal-footer { padding:16px 28px 24px; display:flex; gap:10px; justify-content:flex-end; border-top:1px solid var(--border); }
</style>

<div class="page-header">
    <div class="page-title">Stock-In Records</div>
    <div class="page-subtitle">Click any row to view the full delivery receipt.</div>
</div>

<?php if (isset($_GET['deleted'])): ?>
    <div class="alert alert-success">Transaction deleted successfully.</div>
<?php endif; ?>

<div class="card">
    <div class="card-header">
        <div>
            <div class="card-title">Transaction History</div>
            <div class="card-sub"><?= number_format(count($deliveries)) ?> record<?= count($deliveries) === 1 ? '' : 's' ?> found</div>
        </div>
        <a href="stockin.php" class="btn btn-primary">+ New Stock-In</a>
    </div>

    <form method="GET" class="filter-bar">
        <input type="text" name="search" placeholder="Search supplier, employee, or fuel type"
               value="<?= htmlspecialchars($search) ?>">

        <select name="fuel">
            <option value="">All fuel types</option>
            <?php foreach ($productsList as $product): ?>
                <option value="<?= htmlspecialchars($product['Name']) ?>"
                    <?= $fuel_filter === $product['Name'] ? 'selected' : '' ?>>
                    <?= htmlspecialchars($product['Name']) ?>
                </option>
            <?php endforeach; ?>
        </select>

        <input type="date" name="date_from" value="<?= htmlspecialchars($date_from) ?>" aria-label="Date from">
        <input type="date" name="date_to"   value="<?= htmlspecialchars($date_to) ?>"   aria-label="Date to">

        <button type="submit" class="btn btn-primary">Apply Filter</button>
        <a href="records.php" class="btn btn-outline">Clear</a>
    </form>

    <div class="table-wrap">
        <?php if (empty($deliveries)): ?>
            <div class="empty-state">
                <div class="empty-title">No records found</div>
                <div class="empty-sub">Try adjusting your search terms or date range.</div>
            </div>
        <?php else: ?>
            <table>
                <thead>
                    <tr>
                        <th>Transaction No.</th>
                        <th>Date and Time</th>
                        <th>Fuel Type(s)</th>
                        <th>Total Qty</th>
                        <th>Supplier</th>
                        <th>Employee</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($deliveries as $del): ?>
                        <tr class="clickable-row"
                            onclick="openReceipt(<?= htmlspecialchars(json_encode($del), ENT_QUOTES) ?>)">

                            <td><span class="record-id">#<?= htmlspecialchars($del['StockInID']) ?></span></td>

                            <td>
                                <span class="date-main"><?= date('M j, Y', strtotime($del['Date'])) ?></span>
                                <span class="date-sub"><?= date('g:i A', strtotime($del['Date'])) ?></span>
                            </td>

                            <td>
                                <?php foreach ($del['items'] as $item): ?>
                                    <span class="badge badge-<?= fuelClass($item['FuelType']) ?>">
                                        <?= htmlspecialchars($item['FuelType']) ?>
                                    </span>
                                <?php endforeach; ?>
                            </td>

                            <td><span class="quantity"><?= number_format($del['totalQty'], 2) ?> L</span></td>
                            <td><?= htmlspecialchars($del['Supplier']) ?></td>
                            <td><?= htmlspecialchars($del['Employee']) ?></td>

                            <td onclick="event.stopPropagation()">
                                <a href="records.php?delete=<?= (int)$del['StockInID'] ?>"
                                   class="btn btn-danger"
                                   onclick="return confirm('Delete this transaction? Inventory will not be automatically adjusted.')">
                                    Delete
                                </a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
                <tfoot>
                    <tr>
                        <td colspan="3"><span class="total-label">Total delivered quantity</span></td>
                        <td><span class="quantity"><?= number_format((float)$totalQuantity, 2) ?> L</span></td>
                        <td colspan="3"></td>
                    </tr>
                </tfoot>
            </table>
        <?php endif; ?>
    </div>
</div>

<!-- ── Receipt Modal ── -->
<div class="modal-overlay" id="receipt-modal" onclick="closeOnOverlay(event)">
    <div class="modal" id="modal-box">

        <div class="modal-header">
            <div>
                <div class="modal-title" id="modal-title">Delivery Receipt</div>
                <div class="modal-sub"  id="modal-sub"></div>
            </div>
            <button class="modal-close" onclick="closeReceipt()">×</button>
        </div>

        <div class="modal-body">

            <div class="receipt-section">
                <div class="receipt-section-label">Delivery Info</div>
                <div class="receipt-grid">
                    <div class="receipt-field">
                        <span class="receipt-label">Internal Delivery No.</span>
                        <span class="receipt-value" id="r-invoice"></span>
                    </div>
                    <div class="receipt-field">
                        <span class="receipt-label">Supplier Invoice No.</span>
                        <span class="receipt-value" id="r-sup-invoice"></span>
                    </div>
                    <div class="receipt-field">
                        <span class="receipt-label">Date &amp; Time</span>
                        <span class="receipt-value" id="r-date"></span>
                    </div>
                    <div class="receipt-field">
                        <span class="receipt-label">Supplier</span>
                        <span class="receipt-value" id="r-supplier"></span>
                    </div>
                </div>
            </div>

            <div class="receipt-section">
                <div class="receipt-section-label">Vehicle &amp; Driver</div>
                <div class="receipt-grid">
                    <div class="receipt-field">
                        <span class="receipt-label">Truck Plate No.</span>
                        <span class="receipt-value" id="r-truck"></span>
                    </div>
                    <div class="receipt-field">
                        <span class="receipt-label">Driver Name</span>
                        <span class="receipt-value" id="r-driver"></span>
                    </div>
                </div>
            </div>

            <div class="receipt-section">
                <div class="receipt-section-label">Fuel Delivered</div>
                <div class="fuel-lines" id="r-fuel-lines"></div>
                <div class="receipt-total">
                    <span class="receipt-total-label">Total Quantity</span>
                    <span class="receipt-total-val" id="r-total"></span>
                </div>
            </div>

            <div class="receipt-section">
                <div class="receipt-section-label">Other Details</div>
                <div class="receipt-grid">
                    <div class="receipt-field">
                        <span class="receipt-label">Received By</span>
                        <span class="receipt-value" id="r-employee"></span>
                    </div>
                    <div class="receipt-field">
                        <span class="receipt-label">Remarks</span>
                        <span class="receipt-value" id="r-remarks"></span>
                    </div>
                </div>
            </div>

        </div>

        <div class="modal-footer">
            <button class="btn btn-outline" onclick="closeReceipt()">Close</button>
        </div>
    </div>
</div>

<script>
const nullVal = '<span class="null-val">—</span>';

function fmt(v) { return (v && v.trim() !== '') ? v : nullVal; }

function openReceipt(del) {
    const d       = new Date(del.Date);
    const dateStr = d.toLocaleDateString('en-PH', {year:'numeric', month:'long', day:'numeric'})
                  + ' • ' + d.toLocaleTimeString('en-PH', {hour:'numeric', minute:'2-digit'});

    document.getElementById('modal-title').textContent     = 'Delivery #' + del.StockInID;
    document.getElementById('modal-sub').textContent       = dateStr;
    document.getElementById('r-invoice').innerHTML         = fmt(del.InvoiceNo);
    document.getElementById('r-sup-invoice').innerHTML     = fmt(del.SupplierInvoiceNo);
    document.getElementById('r-date').textContent          = dateStr;
    document.getElementById('r-supplier').textContent      = del.Supplier;
    document.getElementById('r-truck').innerHTML           = fmt(del.TruckPlate);
    document.getElementById('r-driver').innerHTML          = fmt(del.DriverName);
    document.getElementById('r-employee').textContent      = del.Employee;
    document.getElementById('r-remarks').innerHTML         = fmt(del.Remarks);

    // Fuel line items
    const linesEl = document.getElementById('r-fuel-lines');
    linesEl.innerHTML = '';
    let total = 0;
    del.items.forEach(item => {
        const qty = parseFloat(item.Quantity);
        total += qty;
        linesEl.innerHTML += `
            <div class="fuel-line-item">
                <span class="fuel-line-name">${item.FuelType}</span>
                <span>
                    <span class="fuel-line-qty">${qty.toLocaleString('en-PH',{minimumFractionDigits:2,maximumFractionDigits:2})}</span>
                    <span class="fuel-line-unit">L</span>
                </span>
            </div>`;
    });

    document.getElementById('r-total').textContent =
        total.toLocaleString('en-PH',{minimumFractionDigits:2,maximumFractionDigits:2}) + ' L';

    document.getElementById('receipt-modal').classList.add('open');
    document.body.style.overflow = 'hidden';
}

function closeReceipt() {
    document.getElementById('receipt-modal').classList.remove('open');
    document.body.style.overflow = '';
}

function closeOnOverlay(e) {
    if (e.target === document.getElementById('receipt-modal')) closeReceipt();
}

document.addEventListener('keydown', e => { if (e.key === 'Escape') closeReceipt(); });
</script>

<?php require_once 'includes/footer.php'; ?>