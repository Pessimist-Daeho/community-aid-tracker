<?php 
session_start(); 
require_once '../config/db.php';
require_once '../includes/header.php'; 
$beneficiaries = $pdo->query("SELECT beneficiary_id, full_name FROM beneficiaries ORDER BY full_name")->fetchAll(PDO::FETCH_ASSOC);
$items = $pdo->query("SELECT item_id, item_name, unit, stock_quantity FROM aid_items ORDER BY item_name")->fetchAll(PDO::FETCH_ASSOC);
$volunteers = $pdo->query("SELECT volunteer_id, full_name FROM volunteers ORDER BY full_name")->fetchAll(PDO::FETCH_ASSOC);
?>
<div class="page-header">
    <h1>Distributions</h1>
    <p>Record aid distributions to beneficiaries</p>
</div>

<div class="form-card">
    <h2 id="formTitle">
        <svg width="16" height="16" aria-hidden="true"><use href="#icon-add"/></svg>
        Record Distribution
    </h2>
    <form id="distributionForm">
        <input type="hidden" name="action" id="action" value="create">
        <input type="hidden" name="distribution_id" id="record_id">
        <div class="form-grid">
            <div class="form-group">
                <label>Beneficiary *</label>
                <select name="beneficiary_id" id="beneficiary_id" required>
                    <option value="">Select Beneficiary</option>
                    <?php foreach($beneficiaries as $b): ?>
                    <option value="<?= $b['beneficiary_id'] ?>"><?= htmlspecialchars($b['full_name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group">
                <label>Aid Item *</label>
                <select name="item_id" id="item_id" required>
                    <option value="">Select Item</option>
                    <?php foreach($items as $item): ?>
                    <option value="<?= $item['item_id'] ?>" data-unit="<?= htmlspecialchars($item['unit']) ?>" data-stock="<?= $item['stock_quantity'] ?>">
                        <?= htmlspecialchars($item['item_name']) ?> — Stock: <?= $item['stock_quantity'] ?> <?= htmlspecialchars($item['unit']) ?>
                    </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group">
                <label>Volunteer</label>
                <select name="volunteer_id" id="volunteer_id">
                    <option value="">Select Volunteer</option>
                    <?php foreach($volunteers as $v): ?>
                    <option value="<?= $v['volunteer_id'] ?>"><?= htmlspecialchars($v['full_name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group">
                <label>Quantity *</label>
                <div style="display:flex;gap:6px;align-items:center;">
                    <input type="number" name="quantity" id="quantity" min="1" required style="flex:1;">
                    <span id="unitLabel" class="badge badge-info" style="white-space:nowrap;padding:6px 10px;"></span>
                </div>
                <small id="stockHint" style="color:var(--text-muted);font-size:12px;"></small>
            </div>
            <div class="form-group">
                <label>Distribution Date</label>
                <input type="date" name="distribution_date" id="distribution_date" value="<?= date('Y-m-d') ?>">
            </div>
            <div class="form-group full">
                <label>Notes</label>
                <textarea name="notes" id="notes" placeholder="Any remarks about this distribution..."></textarea>
            </div>
        </div>
        <div class="form-actions">
            <button type="submit" class="btn btn-success">
                <svg width="14" height="14" aria-hidden="true"><use href="#icon-save"/></svg>
                Record Distribution
            </button>
            <button type="button" onclick="resetDistForm()" class="btn btn-ghost">
                <svg width="14" height="14" aria-hidden="true"><use href="#icon-clear"/></svg>
                Clear
            </button>
        </div>
    </form>
</div>

<div class="table-card">
    <div class="table-toolbar">
        <h2>
            <svg width="15" height="15" aria-hidden="true"><use href="#icon-distributions"/></svg>
            Distribution Records
        </h2>
        <div class="search-wrap">
            <input type="text" class="search-input" id="searchInput" placeholder="Search distributions..." oninput="loadData(this.value)">
        </div>
    </div>
    <table class="data-table">
        <thead>
            <tr>
                <th>Beneficiary</th>
                <th>Aid Item</th>
                <th>Quantity</th>
                <th>Volunteer</th>
                <th>Date</th>
                <th>Notes</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody id="tableBody"></tbody>
    </table>
</div>

<script>
function esc(s) { const d=document.createElement('div'); d.textContent=s||''; return d.innerHTML; }

document.getElementById('item_id').addEventListener('change', function() {
    const opt = this.options[this.selectedIndex];
    document.getElementById('unitLabel').textContent = opt.dataset.unit || '';
    const stock = opt.dataset.stock;
    document.getElementById('stockHint').textContent = stock !== undefined ? `Available stock: ${stock}` : '';
    document.getElementById('quantity').max = stock || '';
});

function loadData(search = '') {
    apiCall('../api/distribution.php?search=' + encodeURIComponent(search), 'GET', {}, res => {
        const tbody = document.getElementById('tableBody');
        if (!res.data || res.data.length === 0) {
            tbody.innerHTML = '<tr class="empty-row"><td colspan="7">No distributions found.</td></tr>';
            return;
        }
        tbody.innerHTML = res.data.map(r => `
            <tr>
                <td><strong>${esc(r.beneficiary_name || '—')}</strong></td>
                <td>${esc(r.item_name || '—')}</td>
                <td>${Number(r.quantity).toLocaleString()} <span class="badge badge-info">${esc(r.unit||'')}</span></td>
                <td>${esc(r.volunteer_name || '—')}</td>
                <td>${r.distribution_date || '—'}</td>
                <td style="max-width:160px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;" title="${esc(r.notes)}">${esc(r.notes || '—')}</td>
                <td>
                    <button class="btn btn-sm btn-warning" onclick='editRecord(${JSON.stringify(r)})'>
                        <svg width="12" height="12" aria-hidden="true"><use href="#icon-edit"/></svg> Edit
                    </button>
                    <button class="btn btn-sm btn-danger" onclick="deleteRecord(${r.distribution_id})">
                        <svg width="12" height="12" aria-hidden="true"><use href="#icon-delete"/></svg> Delete
                    </button>
                </td>
            </tr>
        `).join('');
    });
}

function editRecord(r) {
    document.getElementById('formTitle').innerHTML = '<svg width="16" height="16" aria-hidden="true"><use href="#icon-edit"/></svg> Edit Distribution';
    document.getElementById('action').value = 'update';
    document.getElementById('record_id').value = r.distribution_id;
    document.getElementById('beneficiary_id').value = r.beneficiary_id || '';
    document.getElementById('item_id').value = r.item_id || '';
    document.getElementById('item_id').dispatchEvent(new Event('change'));
    document.getElementById('volunteer_id').value = r.volunteer_id || '';
    document.getElementById('quantity').value = r.quantity || 0;
    document.getElementById('distribution_date').value = r.distribution_date || '';
    document.getElementById('notes').value = r.notes || '';
    window.scrollTo({top:0, behavior:'smooth'});
}

function deleteRecord(id) {
    if (!confirm('Delete this distribution record?')) return;
    apiCall('../api/distribution.php', 'DELETE', {id}, () => {
        toast('Distribution deleted', 'warning');
        loadData(document.getElementById('searchInput').value);
    });
}

function resetDistForm() {
    resetForm('distributionForm');
    document.getElementById('formTitle').innerHTML = '<svg width="16" height="16" aria-hidden="true"><use href="#icon-add"/></svg> Record Distribution';
    document.getElementById('distribution_date').value = '<?= date('Y-m-d') ?>';
    document.getElementById('unitLabel').textContent = '';
    document.getElementById('stockHint').textContent = '';
}

document.getElementById('distributionForm').addEventListener('submit', e => {
    e.preventDefault();
    const data = Object.fromEntries(new FormData(e.target));
    apiCall('../api/distribution.php', 'POST', data, () => {
        resetDistForm();
        loadData();
    });
});

window.onload = () => loadData();
</script>
<?php require_once '../includes/footer.php'; ?>
