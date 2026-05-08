<?php
require_once 'includes/auth.php';
require_once 'includes/db.php';
require_once 'includes/header.php';

// ── Inventory — from view ─────────────────────────────────────────────────────
$inv      = $conn->query("SELECT ProductID, Name, CurrentStock, PricePerLiter FROM vw_products_stock");
$products = $inv ? $inv->fetch_all(MYSQLI_ASSOC) : [];

$total_stock = array_sum(array_column($products, 'CurrentStock'));

// ── Dashboard stats — from view ───────────────────────────────────────────────
$stats_row        = $conn->query("SELECT * FROM vw_dashboard_stats")->fetch_assoc();
$total_deliveries = $stats_row['total_deliveries'] ?? 0;
$today_del        = $stats_row['today_deliveries']  ?? 0;
$total_liters     = $stats_row['total_liters']      ?? 0;

// ── Recent deliveries — from view (limit 5) ───────────────────────────────────
$recent      = $conn->query("SELECT * FROM vw_recent_deliveries LIMIT 5");
$recent_rows = $recent ? $recent->fetch_all(MYSQLI_ASSOC) : [];

function fuelClass($name) {
    $n = strtolower($name);
    if (str_contains($n, 'premium')) return 'premium';
    if (str_contains($n, 'diesel'))  return 'diesel';
    return 'unleaded';
}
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
    --shadow: 0 12px 30px rgba(183, 110, 133, 0.12);
    --radius: 20px;
}

body { background: var(--bg); color: var(--text); }

.dashboard-header { margin-bottom: 28px; }
.dashboard-title {
    font-size: 32px;
    font-weight: 800;
    color: var(--text);
}
.dashboard-subtitle {
    font-size: 14.5px;
    color: var(--sub);
    margin-top: 6px;
}

.stat-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(240px, 1fr));
    gap: 20px;
    margin-bottom: 28px;
}

.stat-card {
    background: var(--card);
    border: 1px solid var(--border);
    border-radius: var(--radius);
    padding: 24px;
    box-shadow: var(--shadow);
    position: relative;
    overflow: hidden;
    transition: transform 0.2s;
}

.stat-card:hover { transform: translateY(-4px); }

.stat-card::before {
    content: "";
    position: absolute;
    top: 0; left: 0; right: 0;
    height: 6px;
    background: var(--accent);
}

.stat-label {
    font-size: 12.5px;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: 0.7px;
    color: var(--sub);
    margin-bottom: 10px;
}

.stat-value {
    font-size: 36px;
    font-weight: 800;
    line-height: 1;
    color: var(--text);
}

.stat-unit { font-size: 13.5px; color: var(--sub); margin-top: 6px; }

.info-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
    gap: 20px;
    margin-bottom: 32px;
}

.info-card {
    background: var(--card);
    border: 1px solid var(--border);
    border-radius: var(--radius);
    padding: 24px;
    box-shadow: var(--shadow);
}

.card {
    background: var(--card);
    border: 1px solid var(--border);
    border-radius: var(--radius);
    box-shadow: var(--shadow);
    overflow: hidden;
}

.card-header {
    padding: 22px 24px;
    border-bottom: 1px solid var(--border);
    background: linear-gradient(135deg, #ffffff, #fff1f5);
    display: flex;
    align-items: center;
    justify-content: space-between;
}

.card-title { font-size: 18px; font-weight: 800; }

.btn {
    padding: 11px 20px;
    border-radius: 12px;
    font-weight: 700;
    text-decoration: none;
    font-size: 14px;
    transition: 0.2s;
}

.btn-primary {
    background: var(--accent);
    color: white;
}

.btn-primary:hover { background: var(--accent-dark); }

.table-wrap { overflow-x: auto; }

table { width: 100%; border-collapse: collapse; }

th {
    padding: 15px 18px;
    background: #fff6f8;
    text-align: left;
    font-size: 12px;
    font-weight: 700;
    color: var(--sub);
    text-transform: uppercase;
    letter-spacing: 0.6px;
}

td {
    padding: 16px 18px;
    border-top: 1px solid var(--border);
    font-size: 14px;
}

tr:hover td { background: #fff8fa; }

.badge {
    padding: 6px 12px;
    border-radius: 999px;
    font-size: 12.5px;
    font-weight: 700;
}

.empty-state {
    padding: 60px 20px;
    text-align: center;
    color: var(--sub);
    font-size: 15px;
}

@media (max-width: 768px) {
    .stat-grid, .info-grid { grid-template-columns: 1fr; }
}
</style>

<div class="dashboard-header">
    <div class="dashboard-title">Dashboard</div>
    <div class="dashboard-subtitle">
        Real-time overview of your fuel station inventory and operations.
    </div>
</div>

<!-- Statistics -->
<div class="stat-grid">
    <?php foreach ($products as $p): ?>
        <div class="stat-card <?= fuelClass($p['Name']) ?>">
            <div class="stat-label"><?= htmlspecialchars($p['Name']) ?></div>
            <div class="stat-value"><?= number_format((float)$p['CurrentStock'], 0) ?></div>
            <div class="stat-unit">Liters in stock</div>
        </div>
    <?php endforeach; ?>

    <div class="stat-card" style="border-color: #b76e85;">
        <div class="stat-label">Total Fuel Stock</div>
        <div class="stat-value"><?= number_format((float)$total_stock, 0) ?></div>
        <div class="stat-unit">Liters across all products</div>
    </div>
</div>

<!-- Operational Info -->
<div class="info-grid">
    <div class="info-card">
        <div class="stat-label">Total Deliveries</div>
        <div class="stat-value"><?= number_format($total_deliveries) ?></div>
        <div class="stat-unit">All time stock-in records</div>
    </div>

    <div class="info-card">
        <div class="stat-label">Today's Deliveries</div>
        <div class="stat-value"><?= number_format($today_del) ?></div>
        <div class="stat-unit"><?= date('F j, Y') ?></div>
    </div>

    <div class="info-card">
        <div class="stat-label">Total Liters Received</div>
        <div class="stat-value"><?= number_format((float)$total_liters, 0) ?></div>
        <div class="stat-unit">Cumulative delivered volume</div>
    </div>
</div>

<!-- Recent Deliveries -->
<div class="card">
    <div class="card-header">
        <div>
            <div class="card-title">Recent Deliveries</div>
            <div style="color:var(--sub); font-size:13.5px;">Latest stock-in transactions</div>
        </div>
        <a href="stockin.php" class="btn btn-primary">+ New Stock-In</a>
    </div>

    <div class="table-wrap">
        <?php if (empty($recent_rows)): ?>
            <div class="empty-state">
                No delivery records found.<br>
                Start by adding your first stock-in.
            </div>
        <?php else: ?>
            <table>
                <thead>
                    <tr>
                        <th>Transaction ID</th>
                        <th>Date & Time</th>
                        <th>Fuel Type</th>
                        <th>Quantity</th>
                        <th>Supplier</th>
                        <th>Received By</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($recent_rows as $r): ?>
                        <tr>
                            <td><strong>#<?= str_pad($r['StockInID'], 5, '0', STR_PAD_LEFT) ?></strong></td>
                            <td><?= date('M j, Y • g:i A', strtotime($r['Date'])) ?></td>
                            <td>
                                <span class="badge badge-<?= fuelClass($r['FuelType']) ?>">
                                    <?= htmlspecialchars($r['FuelType']) ?>
                                </span>
                            </td>
                            <td><strong><?= number_format((float)$r['Quantity'], 2) ?> L</strong></td>
                            <td><?= htmlspecialchars($r['Supplier']) ?></td>
                            <td><?= htmlspecialchars($r['Employee']) ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
    </div>
</div>

<?php require_once 'includes/footer.php'; ?>