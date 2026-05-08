<?php
require_once 'includes/auth.php';
require_once 'includes/db.php';
require_once 'includes/header.php';

// ── Fetch from Views ──
$productsResult = $conn->query("SELECT ProductID, Name, CurrentStock FROM view_inventory");
$products = $productsResult ? $productsResult->fetch_all(MYSQLI_ASSOC) : [];

$totalsResult = $conn->query("SELECT ProductID, TotalDelivered FROM view_total_delivery");
$totalsRaw = $totalsResult ? $totalsResult->fetch_all(MYSQLI_ASSOC) : [];
$totals = array_column($totalsRaw, 'TotalDelivered', 'ProductID');

// Helper
function getFuelClass(string $name): string {
    $name = strtolower($name);
    if (str_contains($name, 'premium')) return 'premium';
    if (str_contains($name, 'diesel'))  return 'diesel';
    return 'unleaded';
}

// Calculations
$maxStock          = $products ? max(array_column($products, 'CurrentStock')) : 0;
$totalCurrentStock = array_sum(array_column($products, 'CurrentStock'));
$totalDelivered    = array_sum($totals);
?>

<style>
:root {
    --bg: #fff8fa;
    --card: #ffffff;
    --text: #3b2730;
    --sub: #8b6f78;
    --border: #efd6df;
    --accent: #b76e85;
    --accent-dark: #96546a;
    --accent-soft: #f7e6ec;
    --soft: #fff1f5;
    --danger: #b85c6c;
    --warning: #9a6335;
    --success: #5d8b69;
    --shadow: 0 12px 30px rgba(183, 110, 133, 0.12);
}

body {
    background: var(--bg);
    color: var(--text);
}

.inventory-card {
    background: var(--card);
    border: 1px solid var(--border);
    border-radius: 20px;
    box-shadow: var(--shadow);
    overflow: hidden;
    margin-bottom: 30px;
}

.inventory-header {
    padding: 24px 28px;
    border-bottom: 1px solid var(--border);
    background: linear-gradient(135deg, #ffffff, #fff1f5);
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 16px;
}

.inventory-title {
    font-size: 1.35rem;
    font-weight: 800;
    margin: 0;
}

.inventory-subtitle {
    font-size: 0.875rem;
    color: var(--sub);
    margin-top: 4px;
}

.btn {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    padding: 12px 20px;
    border-radius: 12px;
    font-weight: 700;
    text-decoration: none;
    transition: all 0.2s ease;
    font-size: 0.95rem;
}

.btn-primary {
    background: var(--accent);
    color: #fff;
}

.btn-primary:hover {
    background: var(--accent-dark);
    transform: translateY(-1px);
}

.inventory-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
    gap: 24px;
    padding: 28px;
}

.fuel-card {
    background: #ffffff;
    border: 1px solid var(--border);
    border-radius: 18px;
    padding: 24px;
    transition: all 0.25s ease;
}

.fuel-card:hover {
    transform: translateY(-4px);
    box-shadow: 0 16px 32px rgba(183, 110, 133, 0.12);
}

.fuel-card.premium   { border-top: 5px solid #c48a9f; }
.fuel-card.diesel    { border-top: 5px solid #8f5f72; }
.fuel-card.unleaded  { border-top: 5px solid #d9a6b6; }

.fuel-top {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 20px;
}

.product-id {
    font-size: 0.8rem;
    color: var(--sub);
    font-weight: 700;
}

.stock-value {
    font-size: 2.6rem;
    font-weight: 800;
    line-height: 1;
    color: var(--text);
}

.stock-label {
    color: var(--sub);
    font-size: 0.9rem;
    margin-top: 6px;
}

.progress {
    height: 9px;
    background: var(--accent-soft);
    border-radius: 999px;
    overflow: hidden;
    margin: 20px 0 16px;
}

.progress-bar {
    height: 100%;
    background: var(--accent);
    border-radius: 999px;
    transition: width 0.6s ease;
}

.fuel-card.premium .progress-bar   { background: #c48a9f; }
.fuel-card.diesel .progress-bar    { background: #8f5f72; }
.fuel-card.unleaded .progress-bar  { background: #d9a6b6; }

.delivery-row {
    display: flex;
    justify-content: space-between;
    font-size: 0.9rem;
    color: var(--sub);
}

.delivery-row strong {
    color: var(--text);
    font-weight: 700;
}

/* Summary */
.summary-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(240px, 1fr));
    gap: 20px;
    padding: 0 28px 28px;
}

.summary-box {
    background: var(--soft);
    border: 1px solid var(--border);
    border-radius: 18px;
    padding: 22px;
}

.summary-label {
    font-size: 0.75rem;
    font-weight: 800;
    text-transform: uppercase;
    letter-spacing: 0.8px;
    color: var(--sub);
    margin-bottom: 8px;
}

.summary-value {
    font-size: 2rem;
    font-weight: 800;
    color: var(--text);
}

/* Table */
.table-wrap {
    width: 100%;
    overflow-x: auto;
    border-top: 1px solid var(--border);
}

table {
    width: 100%;
    border-collapse: collapse;
    min-width: 800px;
}

th {
    text-align: left;
    padding: 16px 20px;
    font-size: 0.8rem;
    font-weight: 700;
    color: var(--sub);
    text-transform: uppercase;
    letter-spacing: 0.6px;
    background: #fff6f8;
    white-space: nowrap;
}

td {
    padding: 18px 20px;
    border-top: 1px solid var(--border);
    font-size: 0.95rem;
}

tr:hover td {
    background: #fff8fa;
}

tfoot td {
    font-weight: 800;
    background: #fff6f8;
    padding: 18px 20px;
}

/* Badges & Status */
.badge {
    display: inline-flex;
    align-items: center;
    padding: 6px 14px;
    border-radius: 999px;
    font-size: 0.8rem;
    font-weight: 700;
}

.badge-premium  { background: #f5dce5; color: #8d4f64; }
.badge-diesel   { background: #ead4dc; color: #6f4051; }
.badge-unleaded { background: #fae9ee; color: #9d5e72; }

.status {
    display: inline-flex;
    align-items: center;
    padding: 6px 14px;
    border-radius: 999px;
    font-size: 0.8rem;
    font-weight: 700;
}

.status.low    { background: #fff0f2; color: var(--danger); }
.status.medium { background: #fff5e8; color: var(--warning); }
.status.good   { background: #eef8f1; color: var(--success); }

.stock-level {
    display: flex;
    align-items: center;
    gap: 16px;
}

.stock-level .progress {
    flex: 1;
    margin: 0;
    min-width: 100px;
}

.empty-state {
    padding: 60px 30px;
    text-align: center;
    color: var(--sub);
    font-size: 1.05rem;
}

@media (max-width: 768px) {
    .inventory-header {
        flex-direction: column;
        align-items: flex-start;
        gap: 16px;
    }
    
    .btn-primary {
        width: 100%;
    }
}
</style>

<div class="inventory-card">
    <div class="inventory-header">
        <div>
            <h1 class="inventory-title">Fuel Inventory</h1>
            <p class="inventory-subtitle">Real-time stock levels and delivery history</p>
        </div>
        <a href="stockin.php" class="btn btn-primary">+ New stockin</a>
    </div>

    <?php if (empty($products)): ?>
        <div class="empty-state">No fuel products found in the system.</div>
    <?php else: ?>
        
        <!-- Cards -->
        <div class="inventory-grid">
            <?php foreach ($products as $product): 
                $class = getFuelClass($product['Name']);
                $stock = (float) $product['CurrentStock'];
                $percentage = $maxStock > 0 ? min(($stock / $maxStock) * 100, 100) : 0;
                $delivered = (float) ($totals[$product['ProductID']] ?? 0);
            ?>
                <div class="fuel-card <?= $class ?>">
                    <div class="fuel-top">
                        <span class="badge badge-<?= $class ?>">
                            <?= htmlspecialchars($product['Name']) ?>
                        </span>
                        <span class="product-id">ID #<?= htmlspecialchars($product['ProductID']) ?></span>
                    </div>

                    <div class="stock-value"><?= number_format($stock, 2) ?></div>
                    <div class="stock-label">Liters in Stock</div>

                    <div class="progress">
                        <div class="progress-bar" style="width: <?= $percentage ?>%"></div>
                    </div>

                    <div class="delivery-row">
                        <span>Total Delivered</span>
                        <strong><?= number_format($delivered, 2) ?> L</strong>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>

        <!-- Summary -->
        <div class="summary-grid">
            <div class="summary-box">
                <div class="summary-label">Total Current Stock</div>
                <div class="summary-value"><?= number_format($totalCurrentStock, 2) ?> L</div>
            </div>
            <div class="summary-box">
                <div class="summary-label">Total Delivered (All Time)</div>
                <div class="summary-value"><?= number_format($totalDelivered, 2) ?> L</div>
            </div>
        </div>

        <!-- Table -->
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Product ID</th>
                        <th>Fuel Type</th>
                        <th>Current Stock</th>
                        <th>Total Delivered</th>
                        <th>Stock Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($products as $product): 
                        $class = getFuelClass($product['Name']);
                        $stock = (float) $product['CurrentStock'];
                        $percentage = $maxStock > 0 ? min(($stock / $maxStock) * 100, 100) : 0;
                        $delivered = (float) ($totals[$product['ProductID']] ?? 0);

                        if ($stock < 500) {
                            $statusClass = 'low';
                            $statusLabel = 'Low';
                        } elseif ($stock < 2000) {
                            $statusClass = 'medium';
                            $statusLabel = 'Medium';
                        } else {
                            $statusClass = 'good';
                            $statusLabel = 'Good';
                        }
                    ?>
                        <tr>
                            <td><strong><?= htmlspecialchars($product['ProductID']) ?></strong></td>
                            <td>
                                <span class="badge badge-<?= $class ?>">
                                    <?= htmlspecialchars($product['Name']) ?>
                                </span>
                            </td>
                            <td><strong><?= number_format($stock, 2) ?> L</strong></td>
                            <td><?= number_format($delivered, 2) ?> L</td>
                            <td>
                                <div class="stock-level">
                                    <div class="progress">
                                        <div class="progress-bar" style="width: <?= $percentage ?>%"></div>
                                    </div>
                                    <span class="status <?= $statusClass ?>"><?= $statusLabel ?></span>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
                <tfoot>
                    <tr>
                        <td colspan="2"><strong>Total</strong></td>
                        <td><strong><?= number_format($totalCurrentStock, 2) ?> L</strong></td>
                        <td><strong><?= number_format($totalDelivered, 2) ?> L</strong></td>
                        <td></td>
                    </tr>
                </tfoot>
            </table>
        </div>

    <?php endif; ?>
</div>

<?php require_once 'includes/footer.php'; ?>