<?php
session_start();
require_once '../config/db.php';
require_once '../includes/header.php';

$totalBenef = $pdo->query("SELECT COUNT(*) FROM beneficiaries")->fetchColumn();
$totalFamilyMembers = $pdo->query("SELECT SUM(family_size) FROM beneficiaries")->fetchColumn();
$totalItems = $pdo->query("SELECT COUNT(*) FROM aid_items")->fetchColumn();
$totalDonations = $pdo->query("SELECT COUNT(*) FROM donations")->fetchColumn();
$totalDonationQty = $pdo->query("SELECT SUM(quantity) FROM donations")->fetchColumn();
$totalDistributions = $pdo->query("SELECT COUNT(*) FROM distributions")->fetchColumn();
$totalDistributedQty = $pdo->query("SELECT SUM(quantity) FROM distributions")->fetchColumn();
$totalVolunteers = $pdo->query("SELECT COUNT(*) FROM volunteers")->fetchColumn();

$topDonated = $pdo->query("
    SELECT a.item_name, a.unit, SUM(d.quantity) as total_donated
    FROM donations d JOIN aid_items a ON d.item_id = a.item_id
    GROUP BY a.item_id ORDER BY total_donated DESC LIMIT 5
")->fetchAll(PDO::FETCH_ASSOC);

$topDistributed = $pdo->query("
    SELECT a.item_name, a.unit, SUM(dt.quantity) as total_distributed
    FROM distributions dt JOIN aid_items a ON dt.item_id = a.item_id
    GROUP BY a.item_id ORDER BY total_distributed DESC LIMIT 5
")->fetchAll(PDO::FETCH_ASSOC);

$topBenef = $pdo->query("
    SELECT b.full_name, COUNT(dt.distribution_id) as times, SUM(dt.quantity) as total_qty
    FROM distributions dt JOIN beneficiaries b ON dt.beneficiary_id = b.beneficiary_id
    GROUP BY b.beneficiary_id ORDER BY times DESC LIMIT 5
")->fetchAll(PDO::FETCH_ASSOC);

$topVols = $pdo->query("
    SELECT v.full_name, COUNT(dt.distribution_id) as deliveries
    FROM distributions dt JOIN volunteers v ON dt.volunteer_id = v.volunteer_id
    GROUP BY v.volunteer_id ORDER BY deliveries DESC LIMIT 5
")->fetchAll(PDO::FETCH_ASSOC);

$lowStock = $pdo->query("
    SELECT item_name, category, unit, stock_quantity 
    FROM aid_items WHERE stock_quantity <= 50 ORDER BY stock_quantity ASC LIMIT 10
")->fetchAll(PDO::FETCH_ASSOC);

$monthlyDonations = $pdo->query("
    SELECT DATE_FORMAT(donation_date, '%b %Y') as month, SUM(quantity) as total
    FROM donations GROUP BY DATE_FORMAT(donation_date, '%Y-%m') ORDER BY donation_date DESC LIMIT 6
")->fetchAll(PDO::FETCH_ASSOC);

$monthlyDist = $pdo->query("
    SELECT DATE_FORMAT(distribution_date, '%b %Y') as month, SUM(quantity) as total
    FROM distributions GROUP BY DATE_FORMAT(distribution_date, '%Y-%m') ORDER BY distribution_date DESC LIMIT 6
")->fetchAll(PDO::FETCH_ASSOC);

$catStock = $pdo->query("
    SELECT category, COUNT(*) as items, SUM(stock_quantity) as total_stock
    FROM aid_items GROUP BY category ORDER BY total_stock DESC
")->fetchAll(PDO::FETCH_ASSOC);
?>

<div class="page-header" style="display:flex;justify-content:space-between;align-items:flex-start;flex-wrap:wrap;gap:12px;">
    <div>
        <h1>Reports</h1>
        <p>Overview and analytics of community aid operations</p>
    </div>
    <button class="btn btn-primary" onclick="window.print()">
        <svg width="14" height="14" aria-hidden="true"><use href="#icon-print"/></svg>
        Print Report
    </button>
</div>

<!-- Summary Stats -->
<div class="stats-grid" style="margin-bottom:24px;">
    <div class="stat-card">
        <div class="stat-icon blue"><svg width="22" height="22" aria-hidden="true"><use href="#icon-beneficiaries"/></svg></div>
        <div>
            <div class="stat-label">Beneficiaries</div>
            <div class="stat-value"><?= number_format($totalBenef) ?></div>
            <div class="stat-sub"><?= number_format($totalFamilyMembers) ?> family members</div>
        </div>
    </div>
    <div class="stat-card">
        <div class="stat-icon green"><svg width="22" height="22" aria-hidden="true"><use href="#icon-aid-items"/></svg></div>
        <div>
            <div class="stat-label">Aid Items</div>
            <div class="stat-value"><?= number_format($totalItems) ?></div>
            <div class="stat-sub">types tracked</div>
        </div>
    </div>
    <div class="stat-card">
        <div class="stat-icon purple"><svg width="22" height="22" aria-hidden="true"><use href="#icon-donations"/></svg></div>
        <div>
            <div class="stat-label">Donations</div>
            <div class="stat-value"><?= number_format($totalDonations) ?></div>
            <div class="stat-sub"><?= number_format($totalDonationQty) ?> units total</div>
        </div>
    </div>
    <div class="stat-card">
        <div class="stat-icon amber"><svg width="22" height="22" aria-hidden="true"><use href="#icon-distributions"/></svg></div>
        <div>
            <div class="stat-label">Distributions</div>
            <div class="stat-value"><?= number_format($totalDistributions) ?></div>
            <div class="stat-sub"><?= number_format($totalDistributedQty) ?> units given</div>
        </div>
    </div>
    <div class="stat-card">
        <div class="stat-icon teal"><svg width="22" height="22" aria-hidden="true"><use href="#icon-volunteers"/></svg></div>
        <div>
            <div class="stat-label">Volunteers</div>
            <div class="stat-value"><?= number_format($totalVolunteers) ?></div>
            <div class="stat-sub">active members</div>
        </div>
    </div>
    <div class="stat-card">
        <div class="stat-icon red"><svg width="22" height="22" aria-hidden="true"><use href="#icon-warning"/></svg></div>
        <div>
            <div class="stat-label">Low Stock</div>
            <div class="stat-value" style="<?= count($lowStock) > 0 ? 'color:var(--danger)' : '' ?>"><?= count($lowStock) ?></div>
            <div class="stat-sub">items need restocking</div>
        </div>
    </div>
</div>

<!-- Four column analytics grid -->
<div style="display:grid;grid-template-columns:repeat(2,1fr);gap:20px;margin-bottom:20px;width:100%;box-sizing:border-box;">
    <!-- Top Donated Items -->
    <div class="table-card" style="margin-bottom:0;">
        <div class="table-toolbar">
            <h2>
                <svg width="15" height="15" aria-hidden="true"><use href="#icon-donations"/></svg>
                Top Donated Items
            </h2>
        </div>
        <table class="data-table">
            <thead><tr><th>#</th><th>Item</th><th>Unit</th><th>Total Donated</th></tr></thead>
            <tbody>
            <?php if(empty($topDonated)): ?>
            <tr class="empty-row"><td colspan="4">No data</td></tr>
            <?php else: foreach($topDonated as $i => $row): ?>
            <tr>
                <td><span class="badge badge-info"><?= $i+1 ?></span></td>
                <td><?= htmlspecialchars($row['item_name']) ?></td>
                <td><?= htmlspecialchars($row['unit']) ?></td>
                <td><strong><?= number_format($row['total_donated']) ?></strong></td>
            </tr>
            <?php endforeach; endif; ?>
            </tbody>
        </table>
    </div>

    <!-- Top Distributed Items -->
    <div class="table-card" style="margin-bottom:0;">
        <div class="table-toolbar">
            <h2>
                <svg width="15" height="15" aria-hidden="true"><use href="#icon-distributions"/></svg>
                Top Distributed Items
            </h2>
        </div>
        <table class="data-table">
            <thead><tr><th>#</th><th>Item</th><th>Unit</th><th>Total Distributed</th></tr></thead>
            <tbody>
            <?php if(empty($topDistributed)): ?>
            <tr class="empty-row"><td colspan="4">No data</td></tr>
            <?php else: foreach($topDistributed as $i => $row): ?>
            <tr>
                <td><span class="badge badge-info"><?= $i+1 ?></span></td>
                <td><?= htmlspecialchars($row['item_name']) ?></td>
                <td><?= htmlspecialchars($row['unit']) ?></td>
                <td><strong><?= number_format($row['total_distributed']) ?></strong></td>
            </tr>
            <?php endforeach; endif; ?>
            </tbody>
        </table>
    </div>

    <!-- Top Beneficiaries -->
    <div class="table-card" style="margin-bottom:0;">
        <div class="table-toolbar">
            <h2>
                <svg width="15" height="15" aria-hidden="true"><use href="#icon-beneficiaries"/></svg>
                Most Assisted Beneficiaries
            </h2>
        </div>
        <table class="data-table">
            <thead><tr><th>Name</th><th>Times</th><th>Total Qty</th></tr></thead>
            <tbody>
            <?php if(empty($topBenef)): ?>
            <tr class="empty-row"><td colspan="3">No data</td></tr>
            <?php else: foreach($topBenef as $row): ?>
            <tr>
                <td><?= htmlspecialchars($row['full_name']) ?></td>
                <td><span class="badge badge-info"><?= $row['times'] ?>x</span></td>
                <td><?= number_format($row['total_qty']) ?></td>
            </tr>
            <?php endforeach; endif; ?>
            </tbody>
        </table>
    </div>

    <!-- Top Volunteers -->
    <div class="table-card" style="margin-bottom:0;">
        <div class="table-toolbar">
            <h2>
                <svg width="15" height="15" aria-hidden="true"><use href="#icon-volunteers"/></svg>
                Top Volunteers
            </h2>
        </div>
        <table class="data-table">
            <thead><tr><th>#</th><th>Name</th><th>Deliveries</th></tr></thead>
            <tbody>
            <?php if(empty($topVols)): ?>
            <tr class="empty-row"><td colspan="3">No data</td></tr>
            <?php else: foreach($topVols as $i => $row): ?>
            <tr>
                <td><span class="badge badge-success"><?= $i+1 ?></span></td>
                <td><?= htmlspecialchars($row['full_name']) ?></td>
                <td><strong><?= $row['deliveries'] ?></strong></td>
            </tr>
            <?php endforeach; endif; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Category Stock -->
<div class="table-card" style="margin-bottom:20px;">
    <div class="table-toolbar">
        <h2>
            <svg width="15" height="15" aria-hidden="true"><use href="#icon-reports"/></svg>
            Stock by Category
        </h2>
    </div>
    <table class="data-table">
        <thead><tr><th>Category</th><th>Items</th><th>Total Stock</th><th style="width:220px;">Distribution</th></tr></thead>
        <tbody>
        <?php if(empty($catStock)): ?>
        <tr class="empty-row"><td colspan="4">No data</td></tr>
        <?php else:
            $maxStock = max(array_column($catStock, 'total_stock')) ?: 1;
            foreach($catStock as $row):
                $pct = min(100, round($row['total_stock'] / $maxStock * 100));
        ?>
        <tr>
            <td><?= htmlspecialchars($row['category']) ?></td>
            <td><?= $row['items'] ?> items</td>
            <td><strong><?= number_format($row['total_stock']) ?></strong></td>
            <td>
                <div style="background:#e2e8f0;border-radius:4px;height:8px;overflow:hidden;margin-bottom:3px;">
                    <div style="width:<?= $pct ?>%;background:var(--primary);height:100%;border-radius:4px;"></div>
                </div>
                <span style="font-size:11px;color:var(--text-muted);"><?= $pct ?>%</span>
            </td>
        </tr>
        <?php endforeach; endif; ?>
        </tbody>
    </table>
</div>

<!-- Low Stock Alert -->
<?php if(!empty($lowStock)): ?>
<div class="table-card" style="margin-bottom:20px;border-left:4px solid var(--danger);">
    <div class="table-toolbar">
        <h2>
            <svg width="15" height="15" aria-hidden="true"><use href="#icon-warning"/></svg>
            Low Stock Alert
        </h2>
    </div>
    <table class="data-table">
        <thead><tr><th>Item</th><th>Category</th><th>Unit</th><th>Remaining</th><th>Status</th></tr></thead>
        <tbody>
        <?php foreach($lowStock as $row): ?>
        <tr>
            <td><strong><?= htmlspecialchars($row['item_name']) ?></strong></td>
            <td><?= htmlspecialchars($row['category']) ?></td>
            <td><?= htmlspecialchars($row['unit']) ?></td>
            <td><?= number_format($row['stock_quantity']) ?></td>
            <td><span class="badge <?= $row['stock_quantity'] <= 0 ? 'badge-danger' : 'badge-warning' ?>">
                <?= $row['stock_quantity'] <= 0 ? 'Out of Stock' : 'Low Stock' ?>
            </span></td>
        </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</div>
<?php endif; ?>

<!-- Monthly Summary -->
<div style="display:grid;grid-template-columns:1fr 1fr;gap:20px;margin-bottom:20px;width:100%;box-sizing:border-box;">
    <div class="table-card" style="margin-bottom:0;">
        <div class="table-toolbar">
            <h2>
                <svg width="15" height="15" aria-hidden="true"><use href="#icon-calendar"/></svg>
                Monthly Donations
            </h2>
        </div>
        <table class="data-table">
            <thead><tr><th>Month</th><th>Total Units</th></tr></thead>
            <tbody>
            <?php if(empty($monthlyDonations)): ?>
            <tr class="empty-row"><td colspan="2">No data</td></tr>
            <?php else: foreach($monthlyDonations as $row): ?>
            <tr>
                <td><?= htmlspecialchars($row['month']) ?></td>
                <td><strong><?= number_format($row['total']) ?></strong></td>
            </tr>
            <?php endforeach; endif; ?>
            </tbody>
        </table>
    </div>
    <div class="table-card" style="margin-bottom:0;">
        <div class="table-toolbar">
            <h2>
                <svg width="15" height="15" aria-hidden="true"><use href="#icon-calendar"/></svg>
                Monthly Distributions
            </h2>
        </div>
        <table class="data-table">
            <thead><tr><th>Month</th><th>Total Units</th></tr></thead>
            <tbody>
            <?php if(empty($monthlyDist)): ?>
            <tr class="empty-row"><td colspan="2">No data</td></tr>
            <?php else: foreach($monthlyDist as $row): ?>
            <tr>
                <td><?= htmlspecialchars($row['month']) ?></td>
                <td><strong><?= number_format($row['total']) ?></strong></td>
            </tr>
            <?php endforeach; endif; ?>
            </tbody>
        </table>
    </div>
</div>


<!-- ============================================================
     ADVANCED SQL ANALYTICS SECTION
     Demonstrates: Aggregation (COUNT/SUM/AVG/MAX/MIN), JOINs (4 tables),
     Subqueries (3), and CTE (monthly ledger)
     ============================================================ -->

<div class="page-header" style="margin-top:32px;">
    <div>
        <h1>Advanced Analytics</h1>
        <p>In-depth reports using aggregation functions, multi-table JOINs, subqueries, and CTEs</p>
    </div>
</div>

<!-- 1. AGGREGATION: COUNT, SUM, AVG, MAX, MIN per category -->
<div class="table-card" style="margin-bottom:20px;">
    <div class="table-toolbar">
        <h2>
            <svg width="15" height="15" aria-hidden="true"><use href="#icon-aid-items"/></svg>
            Stock Summary by Category
            <span class="badge badge-info" style="margin-left:8px;font-size:10px;">COUNT · SUM · AVG · MAX · MIN</span>
        </h2>
    </div>
    <table class="data-table">
        <thead>
            <tr>
                <th>Category</th>
                <th>Item Count</th>
                <th>Total Stock</th>
                <th>Avg Stock</th>
                <th>Highest Stock</th>
                <th>Lowest Stock</th>
            </tr>
        </thead>
        <tbody id="categoryStockBody">
            <tr class="empty-row"><td colspan="6">Loading…</td></tr>
        </tbody>
    </table>
</div>

<!-- 2. SUBQUERY 1: Beneficiaries above average received qty -->
<div class="table-card" style="margin-bottom:20px;">
    <div class="table-toolbar">
        <h2>
            <svg width="15" height="15" aria-hidden="true"><use href="#icon-beneficiaries"/></svg>
            Beneficiaries Above Average Aid Received
            <span class="badge badge-warning" style="margin-left:8px;font-size:10px;">SUBQUERY</span>
        </h2>
    </div>
    <p style="padding:0 16px 8px;font-size:12px;color:var(--text-muted);margin:0;">
        Only beneficiaries whose total received quantity exceeds the average across all beneficiaries.
    </p>
    <table class="data-table">
        <thead>
            <tr>
                <th>Beneficiary</th>
                <th>Address</th>
                <th>Family Size</th>
                <th>Total Received</th>
            </tr>
        </thead>
        <tbody id="aboveAvgBody">
            <tr class="empty-row"><td colspan="4">Loading…</td></tr>
        </tbody>
    </table>
</div>

<!-- 3. SUBQUERY 2: Items below average stock -->
<div class="table-card" style="margin-bottom:20px;">
    <div class="table-toolbar">
        <h2>
            <svg width="15" height="15" aria-hidden="true"><use href="#icon-warning"/></svg>
            Aid Items Below Average Stock Level
            <span class="badge badge-warning" style="margin-left:8px;font-size:10px;">SUBQUERY</span>
        </h2>
    </div>
    <table class="data-table">
        <thead>
            <tr>
                <th>Item</th>
                <th>Category</th>
                <th>Unit</th>
                <th>Current Stock</th>
                <th>Avg Stock</th>
                <th>Shortfall</th>
            </tr>
        </thead>
        <tbody id="belowAvgBody">
            <tr class="empty-row"><td colspan="6">Loading…</td></tr>
        </tbody>
    </table>
</div>

<!-- 4. SUBQUERY 3: Top donors > 100 units -->
<div class="table-card" style="margin-bottom:20px;">
    <div class="table-toolbar">
        <h2>
            <svg width="15" height="15" aria-hidden="true"><use href="#icon-donations"/></svg>
            Top Donors (Total &gt; 100 Units)
            <span class="badge badge-warning" style="margin-left:8px;font-size:10px;">SUBQUERY</span>
        </h2>
    </div>
    <table class="data-table">
        <thead>
            <tr>
                <th>Donor</th>
                <th>No. of Donations</th>
                <th>Total Donated</th>
            </tr>
        </thead>
        <tbody id="topDonorsBody">
            <tr class="empty-row"><td colspan="3">Loading…</td></tr>
        </tbody>
    </table>
</div>

<!-- 5. CTE: Monthly Donation vs Distribution Ledger -->
<div class="table-card" style="margin-bottom:20px;">
    <div class="table-toolbar">
        <h2>
            <svg width="15" height="15" aria-hidden="true"><use href="#icon-calendar"/></svg>
            Monthly Aid Ledger
            <span class="badge badge-success" style="margin-left:8px;font-size:10px;">CTE · MAX · MIN · AVG</span>
        </h2>
    </div>
    <p style="padding:0 16px 8px;font-size:12px;color:var(--text-muted);margin:0;">
        Monthly summary computed using Common Table Expressions (CTEs) for distributions and donations, including net balance per month.
    </p>
    <div style="overflow-x:auto;">
    <table class="data-table" style="min-width:900px;">
        <thead>
            <tr>
                <th>Month</th>
                <th>Donations</th>
                <th>Total Donated</th>
                <th>Max Donation</th>
                <th>Min Donation</th>
                <th>Distributions</th>
                <th>Beneficiaries</th>
                <th>Volunteers</th>
                <th>Total Distributed</th>
                <th>Avg/Dist</th>
                <th>Net Balance</th>
            </tr>
        </thead>
        <tbody id="monthlyLedgerBody">
            <tr class="empty-row"><td colspan="11">Loading…</td></tr>
        </tbody>
    </table>
    </div>
</div>

<!-- 6. JOIN (4 tables): Full Distribution Detail -->
<div class="table-card" style="margin-bottom:20px;">
    <div class="table-toolbar">
        <h2>
            <svg width="15" height="15" aria-hidden="true"><use href="#icon-distributions"/></svg>
            Full Distribution Detail Report
            <span class="badge badge-info" style="margin-left:8px;font-size:10px;">JOIN × 4 TABLES</span>
        </h2>
    </div>
    <p style="padding:0 16px 8px;font-size:12px;color:var(--text-muted);margin:0;">
        Joins <strong>distributions</strong>, <strong>beneficiaries</strong>, <strong>aid_items</strong>, and <strong>volunteers</strong> in a single query.
    </p>
    <div style="overflow-x:auto;">
    <table class="data-table" style="min-width:860px;">
        <thead>
            <tr>
                <th>Date</th>
                <th>Beneficiary</th>
                <th>Family Size</th>
                <th>Item</th>
                <th>Category</th>
                <th>Qty</th>
                <th>Unit</th>
                <th>Volunteer</th>
                <th>Schedule</th>
                <th>Notes</th>
            </tr>
        </thead>
        <tbody id="fullDistBody">
            <tr class="empty-row"><td colspan="10">Loading…</td></tr>
        </tbody>
    </table>
    </div>
</div>

<script>
(function () {
    function esc(s) {
        const d = document.createElement('div');
        d.textContent = s || '';
        return d.innerHTML;
    }
    function fmt(n) { return Number(n || 0).toLocaleString(); }
    function fmtDec(n) { return parseFloat(n || 0).toFixed(2); }

    /* ---- 1. Category Stock Summary (COUNT/SUM/AVG/MAX/MIN) ---- */
    fetch('../api/analytics.php?type=category_stock_summary')
        .then(r => r.json()).then(res => {
            const tb = document.getElementById('categoryStockBody');
            if (!res.data || !res.data.length) {
                tb.innerHTML = '<tr class="empty-row"><td colspan="6">No data</td></tr>'; return;
            }
            tb.innerHTML = res.data.map(r => `
                <tr>
                    <td><strong>${esc(r.category)}</strong></td>
                    <td>${fmt(r.total_items)}</td>
                    <td>${fmt(r.total_stock)}</td>
                    <td>${fmtDec(r.avg_stock)}</td>
                    <td><span class="badge badge-success">${fmt(r.max_stock)}</span></td>
                    <td><span class="badge badge-danger">${fmt(r.min_stock)}</span></td>
                </tr>
            `).join('');
        }).catch(() => {
            document.getElementById('categoryStockBody').innerHTML =
                '<tr class="empty-row"><td colspan="6">Failed to load</td></tr>';
        });

    /* ---- 2. Above-average beneficiaries (Subquery 1) ---- */
    fetch('../api/analytics.php?type=above_avg_beneficiaries')
        .then(r => r.json()).then(res => {
            const tb = document.getElementById('aboveAvgBody');
            if (!res.data || !res.data.length) {
                tb.innerHTML = '<tr class="empty-row"><td colspan="4">No data</td></tr>'; return;
            }
            tb.innerHTML = res.data.map(r => `
                <tr>
                    <td><strong>${esc(r.full_name)}</strong></td>
                    <td>${esc(r.address)}</td>
                    <td>${fmt(r.family_size)}</td>
                    <td><strong>${fmt(r.total_received)}</strong></td>
                </tr>
            `).join('');
        }).catch(() => {
            document.getElementById('aboveAvgBody').innerHTML =
                '<tr class="empty-row"><td colspan="4">Failed to load</td></tr>';
        });

    /* ---- 3. Below-average stock items (Subquery 2) ---- */
    fetch('../api/analytics.php?type=below_avg_stock')
        .then(r => r.json()).then(res => {
            const tb = document.getElementById('belowAvgBody');
            if (!res.data || !res.data.length) {
                tb.innerHTML = '<tr class="empty-row"><td colspan="6">No data</td></tr>'; return;
            }
            tb.innerHTML = res.data.map(r => `
                <tr>
                    <td><strong>${esc(r.item_name)}</strong></td>
                    <td>${esc(r.category)}</td>
                    <td>${esc(r.unit)}</td>
                    <td><span class="badge badge-warning">${fmt(r.stock_quantity)}</span></td>
                    <td>${fmtDec(r.avg_stock)}</td>
                    <td style="color:var(--danger);font-weight:600;">${fmt(r.shortfall)}</td>
                </tr>
            `).join('');
        }).catch(() => {
            document.getElementById('belowAvgBody').innerHTML =
                '<tr class="empty-row"><td colspan="6">Failed to load</td></tr>';
        });

    /* ---- 4. Top donors > 100 units (Subquery 3) ---- */
    fetch('../api/analytics.php?type=top_donors')
        .then(r => r.json()).then(res => {
            const tb = document.getElementById('topDonorsBody');
            if (!res.data || !res.data.length) {
                tb.innerHTML = '<tr class="empty-row"><td colspan="3">No data</td></tr>'; return;
            }
            tb.innerHTML = res.data.map(r => `
                <tr>
                    <td><strong>${esc(r.donor_name)}</strong></td>
                    <td>${fmt(r.num_donations)}</td>
                    <td><strong>${fmt(r.total_donated)}</strong></td>
                </tr>
            `).join('');
        }).catch(() => {
            document.getElementById('topDonorsBody').innerHTML =
                '<tr class="empty-row"><td colspan="3">Failed to load</td></tr>';
        });

    /* ---- 5. Monthly Ledger (CTE + MAX/MIN/AVG) ---- */
    fetch('../api/analytics.php?type=monthly_ledger')
        .then(r => r.json()).then(res => {
            const tb = document.getElementById('monthlyLedgerBody');
            if (!res.data || !res.data.length) {
                tb.innerHTML = '<tr class="empty-row"><td colspan="11">No data</td></tr>'; return;
            }
            tb.innerHTML = res.data.map(r => {
                const net = parseFloat(r.monthly_net || 0);
                const netClass = net >= 0 ? 'badge-success' : 'badge-danger';
                return `
                <tr>
                    <td><strong>${esc(r.month_label)}</strong></td>
                    <td>${fmt(r.donations_received)}</td>
                    <td>${fmt(r.total_donated)}</td>
                    <td>${fmt(r.max_donation)}</td>
                    <td>${fmt(r.min_donation)}</td>
                    <td>${fmt(r.distributions_made)}</td>
                    <td>${fmt(r.beneficiaries_served)}</td>
                    <td>${fmt(r.volunteers_deployed)}</td>
                    <td>${fmt(r.total_distributed)}</td>
                    <td>${fmtDec(r.avg_per_distribution)}</td>
                    <td><span class="badge ${netClass}">${net >= 0 ? '+' : ''}${fmt(net)}</span></td>
                </tr>
                `;
            }).join('');
        }).catch(() => {
            document.getElementById('monthlyLedgerBody').innerHTML =
                '<tr class="empty-row"><td colspan="11">Failed to load</td></tr>';
        });

    /* ---- 6. Full Distribution Report (JOIN × 4 tables) ---- */
    fetch('../api/analytics.php?type=full_distribution_report')
        .then(r => r.json()).then(res => {
            const tb = document.getElementById('fullDistBody');
            if (!res.data || !res.data.length) {
                tb.innerHTML = '<tr class="empty-row"><td colspan="10">No data</td></tr>'; return;
            }
            tb.innerHTML = res.data.map(r => `
                <tr>
                    <td>${esc(r.distribution_date)}</td>
                    <td><strong>${esc(r.beneficiary_name)}</strong></td>
                    <td>${fmt(r.family_size)}</td>
                    <td>${esc(r.item_name)}</td>
                    <td><span class="badge badge-info">${esc(r.category)}</span></td>
                    <td>${fmt(r.quantity)}</td>
                    <td>${esc(r.unit)}</td>
                    <td>${esc(r.volunteer_name)}</td>
                    <td>${esc(r.volunteer_schedule)}</td>
                    <td style="max-width:140px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;"
                        title="${esc(r.notes)}">${esc(r.notes || '—')}</td>
                </tr>
            `).join('');
        }).catch(() => {
            document.getElementById('fullDistBody').innerHTML =
                '<tr class="empty-row"><td colspan="10">Failed to load</td></tr>';
        });
})();
</script>

<?php require_once '../includes/footer.php'; ?>
