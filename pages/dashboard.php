<?php
session_start();
require_once '../config/db.php';
require_once '../includes/header.php';

$totalBenef = $pdo->query("SELECT COUNT(*) FROM beneficiaries")->fetchColumn();
$totalItems = $pdo->query("SELECT COUNT(*) FROM aid_items")->fetchColumn();
$totalDonations = $pdo->query("SELECT COUNT(*) FROM donations")->fetchColumn();
$totalDist = $pdo->query("SELECT COUNT(*) FROM distributions")->fetchColumn();
$totalVols = $pdo->query("SELECT COUNT(*) FROM volunteers")->fetchColumn();
$lowStockCount = $pdo->query("SELECT COUNT(*) FROM aid_items WHERE stock_quantity <= 50")->fetchColumn();
$totalDistQty = $pdo->query("SELECT COALESCE(SUM(quantity),0) FROM distributions")->fetchColumn();
$totalDonQty = $pdo->query("SELECT COALESCE(SUM(quantity),0) FROM donations")->fetchColumn();

$recentDist = $pdo->query("
    SELECT dt.distribution_date, dt.quantity, b.full_name as bname, a.item_name, a.unit, v.full_name as vname
    FROM distributions dt
    LEFT JOIN beneficiaries b ON dt.beneficiary_id = b.beneficiary_id
    LEFT JOIN aid_items a ON dt.item_id = a.item_id
    LEFT JOIN volunteers v ON dt.volunteer_id = v.volunteer_id
    ORDER BY dt.distribution_date DESC LIMIT 6
")->fetchAll(PDO::FETCH_ASSOC);

$recentDon = $pdo->query("
    SELECT d.donation_date, d.quantity, d.donor_name, a.item_name, a.unit
    FROM donations d LEFT JOIN aid_items a ON d.item_id = a.item_id
    ORDER BY d.donation_date DESC LIMIT 6
")->fetchAll(PDO::FETCH_ASSOC);

$lowStock = $pdo->query("
    SELECT item_name, unit, stock_quantity FROM aid_items WHERE stock_quantity <= 50 ORDER BY stock_quantity ASC LIMIT 5
")->fetchAll(PDO::FETCH_ASSOC);

$catData = $pdo->query("
    SELECT category, SUM(stock_quantity) as total FROM aid_items GROUP BY category
")->fetchAll(PDO::FETCH_ASSOC);
?>

<div class="page-header" style="display:flex;justify-content:space-between;align-items:flex-start;flex-wrap:wrap;gap:8px;">
    <div>
        <h1>Dashboard</h1>
        <p>Welcome back, <strong><?= htmlspecialchars($_SESSION['username'] ?? 'User') ?></strong>! Here's your community aid overview.</p>
    </div>
    <div style="display:flex;align-items:center;gap:6px;color:var(--text-muted);font-size:13px;background:var(--card-bg);border:1px solid var(--border);padding:7px 14px;border-radius:8px;">
        <svg width="14" height="14" aria-hidden="true"><use href="#icon-calendar"/></svg>
        <?= date('l, F j, Y') ?>
    </div>
</div>

<!-- Stats Grid: 6 columns on wide screens -->
<div class="stats-grid">
    <a href="beneficiaries.php" style="text-decoration:none;">
        <div class="stat-card stat-hover">
            <div class="stat-icon blue">
                <svg width="22" height="22" aria-hidden="true"><use href="#icon-beneficiaries"/></svg>
            </div>
            <div class="stat-info">
                <div class="stat-label">Beneficiaries</div>
                <div class="stat-value"><?= number_format($totalBenef) ?></div>
                <div class="stat-sub">&nbsp;</div>
            </div>
        </div>
    </a>
    <a href="aid-items.php" style="text-decoration:none;">
        <div class="stat-card stat-hover">
            <div class="stat-icon green">
                <svg width="22" height="22" aria-hidden="true"><use href="#icon-aid-items"/></svg>
            </div>
            <div class="stat-info">
                <div class="stat-label">Aid Items</div>
                <div class="stat-value"><?= number_format($totalItems) ?></div>
                <div class="stat-sub">&nbsp;</div>
            </div>
        </div>
    </a>
    <a href="donations.php" style="text-decoration:none;">
        <div class="stat-card stat-hover">
            <div class="stat-icon purple">
                <svg width="22" height="22" aria-hidden="true"><use href="#icon-donations"/></svg>
            </div>
            <div class="stat-info">
                <div class="stat-label">Donations</div>
                <div class="stat-value"><?= number_format($totalDonations) ?></div>
                <div class="stat-sub"><?= number_format($totalDonQty) ?> units</div>
            </div>
        </div>
    </a>
    <a href="distributions.php" style="text-decoration:none;">
        <div class="stat-card stat-hover">
            <div class="stat-icon amber">
                <svg width="22" height="22" aria-hidden="true"><use href="#icon-distributions"/></svg>
            </div>
            <div class="stat-info">
                <div class="stat-label">Distributions</div>
                <div class="stat-value"><?= number_format($totalDist) ?></div>
                <div class="stat-sub"><?= number_format($totalDistQty) ?> units</div>
            </div>
        </div>
    </a>
    <a href="volunteers.php" style="text-decoration:none;">
        <div class="stat-card stat-hover">
            <div class="stat-icon teal">
                <svg width="22" height="22" aria-hidden="true"><use href="#icon-volunteers"/></svg>
            </div>
            <div class="stat-info">
                <div class="stat-label">Volunteers</div>
                <div class="stat-value"><?= number_format($totalVols) ?></div>
                <div class="stat-sub">&nbsp;</div>
            </div>
        </div>
    </a>
    <a href="aid-items.php" style="text-decoration:none;">
        <div class="stat-card stat-hover" style="<?= $lowStockCount > 0 ? 'border-color:#fca5a5;' : '' ?>">
            <div class="stat-icon red">
                <svg width="22" height="22" aria-hidden="true"><use href="#icon-warning"/></svg>
            </div>
            <div class="stat-info">
                <div class="stat-label">Low Stock</div>
                <div class="stat-value" style="<?= $lowStockCount > 0 ? 'color:var(--danger)' : '' ?>"><?= number_format($lowStockCount) ?></div>
                <div class="stat-sub">items</div>
            </div>
        </div>
    </a>
</div>

<!-- Middle Row: Chart + Low Stock — full width, side by side -->
<div style="display:grid;grid-template-columns:1fr 300px;gap:20px;margin-bottom:20px;width:100%;box-sizing:border-box;">
    <!-- Stock by Category Chart -->
    <div class="form-card" style="margin-bottom:0;">
        <h2 style="margin-bottom:16px;">
            <svg width="16" height="16" aria-hidden="true"><use href="#icon-reports"/></svg>
            Stock by Category
        </h2>
        <div id="barChart" style="display:flex;flex-direction:column;gap:12px;"></div>
    </div>

    <!-- Low Stock Alert -->
    <div class="table-card" style="border-left:4px solid var(--danger);margin-bottom:0;">
        <div class="table-toolbar" style="padding:14px 16px;">
            <h2>
                <svg width="15" height="15" aria-hidden="true"><use href="#icon-warning"/></svg>
                Low Stock
            </h2>
        </div>
        <?php if(empty($lowStock)): ?>
        <div style="padding:28px 16px;text-align:center;color:var(--text-muted);font-size:13px;display:flex;flex-direction:column;align-items:center;gap:8px;">
            <svg width="28" height="28" style="color:#22c55e;opacity:.6;" aria-hidden="true"><use href="#icon-check"/></svg>
            All items well-stocked
        </div>
        <?php else: ?>
        <div style="padding:8px 0;">
        <?php foreach($lowStock as $item): ?>
        <div style="padding:10px 16px;border-bottom:1px solid #f1f5f9;display:flex;justify-content:space-between;align-items:center;">
            <div>
                <div style="font-size:13px;font-weight:600;"><?= htmlspecialchars($item['item_name']) ?></div>
                <div style="font-size:11px;color:var(--text-muted);"><?= htmlspecialchars($item['unit']) ?></div>
            </div>
            <span class="badge <?= $item['stock_quantity'] <= 0 ? 'badge-danger' : 'badge-warning' ?>">
                <?= $item['stock_quantity'] <= 0 ? 'Out' : $item['stock_quantity'] ?>
            </span>
        </div>
        <?php endforeach; ?>
        </div>
        <?php endif; ?>
    </div>
</div>

<!-- Recent Activity: 2 equal columns -->
<div style="display:grid;grid-template-columns:1fr 1fr;gap:20px;width:100%;box-sizing:border-box;">
    <!-- Recent Distributions -->
    <div class="table-card" style="margin-bottom:0;">
        <div class="table-toolbar">
            <h2>
                <svg width="15" height="15" aria-hidden="true"><use href="#icon-distributions"/></svg>
                Recent Distributions
            </h2>
            <a href="distributions.php" class="btn btn-sm btn-ghost">View All</a>
        </div>
        <table class="data-table">
            <thead><tr><th>Beneficiary</th><th>Item</th><th>Qty</th><th>Date</th></tr></thead>
            <tbody>
            <?php if(empty($recentDist)): ?>
            <tr class="empty-row"><td colspan="4">No distributions yet</td></tr>
            <?php else: foreach($recentDist as $r): ?>
            <tr>
                <td><strong><?= htmlspecialchars($r['bname'] ?? '—') ?></strong></td>
                <td><?= htmlspecialchars($r['item_name'] ?? '—') ?></td>
                <td><?= number_format($r['quantity']) ?></td>
                <td style="color:var(--text-muted);font-size:12px;"><?= $r['distribution_date'] ?></td>
            </tr>
            <?php endforeach; endif; ?>
            </tbody>
        </table>
    </div>

    <!-- Recent Donations -->
    <div class="table-card" style="margin-bottom:0;">
        <div class="table-toolbar">
            <h2>
                <svg width="15" height="15" aria-hidden="true"><use href="#icon-donations"/></svg>
                Recent Donations
            </h2>
            <a href="donations.php" class="btn btn-sm btn-ghost">View All</a>
        </div>
        <table class="data-table">
            <thead><tr><th>Donor</th><th>Item</th><th>Qty</th><th>Date</th></tr></thead>
            <tbody>
            <?php if(empty($recentDon)): ?>
            <tr class="empty-row"><td colspan="4">No donations yet</td></tr>
            <?php else: foreach($recentDon as $r): ?>
            <tr>
                <td><strong><?= htmlspecialchars($r['donor_name'] ?? '—') ?></strong></td>
                <td><?= htmlspecialchars($r['item_name'] ?? '—') ?></td>
                <td><?= number_format($r['quantity']) ?></td>
                <td style="color:var(--text-muted);font-size:12px;"><?= $r['donation_date'] ?></td>
            </tr>
            <?php endforeach; endif; ?>
            </tbody>
        </table>
    </div>
</div>

<script>
const catData = <?= json_encode($catData) ?>;
const container = document.getElementById('barChart');
if (catData.length === 0) {
    container.innerHTML = '<div style="color:var(--text-muted);text-align:center;padding:24px;">No inventory data</div>';
} else {
    const maxVal = Math.max(...catData.map(c => parseInt(c.total)));
    const colors = ['#2563eb','#16a34a','#d97706','#7c3aed','#dc2626','#0891b2'];
    catData.forEach((c, i) => {
        const pct = Math.round((parseInt(c.total) / maxVal) * 100);
        const div = document.createElement('div');
        div.style.cssText = 'display:flex;align-items:center;gap:12px;';
        div.innerHTML = `
            <div style="width:90px;font-size:13px;color:var(--text);font-weight:500;text-align:right;flex-shrink:0;">${c.category}</div>
            <div style="flex:1;background:#f1f5f9;border-radius:6px;height:26px;overflow:hidden;">
                <div style="width:${pct}%;background:${colors[i%colors.length]};height:100%;border-radius:6px;display:flex;align-items:center;padding-left:10px;transition:width 0.6s ease;min-width:fit-content;">
                    <span style="font-size:11.5px;color:white;font-weight:600;white-space:nowrap;">${parseInt(c.total).toLocaleString()}</span>
                </div>
            </div>
        `;
        container.appendChild(div);
    });
}
</script>

<?php require_once '../includes/footer.php'; ?>
