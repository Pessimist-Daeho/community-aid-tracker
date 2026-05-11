<?php 
session_start(); 
require_once '../config/db.php';
require_once '../includes/header.php'; 
$items = $pdo->query("SELECT item_id, item_name, unit FROM aid_items ORDER BY item_name")->fetchAll(PDO::FETCH_ASSOC);
?>
<div class="page-header">
    <h1>Donations</h1>
    <p>Record and manage incoming donations from donors</p>
</div>

<div class="form-card">
    <h2 id="formTitle">
        <svg width="16" height="16" aria-hidden="true"><use href="#icon-add"/></svg>
        Record New Donation
    </h2>
    <form id="donationForm">
        <input type="hidden" name="action" id="action" value="create">
        <input type="hidden" name="donation_id" id="record_id">
        <div class="form-grid">
            <div class="form-group">
                <label>Donor Name *</label>
                <input type="text" name="donor_name" id="donor_name" placeholder="Individual or organization name" required>
            </div>
            <div class="form-group">
                <label>Aid Item *</label>
                <select name="item_id" id="item_id" required>
                    <option value="">Select Item</option>
                    <?php foreach($items as $item): ?>
                    <option value="<?= $item['item_id'] ?>" data-unit="<?= htmlspecialchars($item['unit']) ?>">
                        <?= htmlspecialchars($item['item_name']) ?> (<?= htmlspecialchars($item['unit']) ?>)
                    </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group">
                <label>Quantity *</label>
                <div style="display:flex;gap:6px;align-items:center;">
                    <input type="number" name="quantity" id="quantity" min="1" required style="flex:1;">
                    <span id="unitLabel" class="badge badge-info" style="white-space:nowrap;padding:6px 10px;"></span>
                </div>
            </div>
            <div class="form-group">
                <label>Donation Date</label>
                <input type="date" name="donation_date" id="donation_date" value="<?= date('Y-m-d') ?>">
            </div>
        </div>
        <div class="form-actions">
            <button type="submit" class="btn btn-success">
                <svg width="14" height="14" aria-hidden="true"><use href="#icon-save"/></svg>
                Save Donation
            </button>
            <button type="button" onclick="resetDonationForm()" class="btn btn-ghost">
                <svg width="14" height="14" aria-hidden="true"><use href="#icon-clear"/></svg>
                Clear
            </button>
        </div>
    </form>
</div>

<div class="table-card">
    <div class="table-toolbar">
        <h2>
            <svg width="15" height="15" aria-hidden="true"><use href="#icon-donations"/></svg>
            Donation Records
        </h2>
        <div class="search-wrap">
            <input type="text" class="search-input" id="searchInput" placeholder="Search donations..." oninput="loadData(this.value)">
        </div>
    </div>
    <table class="data-table">
        <thead>
            <tr>
                <th>Donor Name</th>
                <th>Aid Item</th>
                <th>Quantity</th>
                <th>Date</th>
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
    const unit = opt.dataset.unit || '';
    document.getElementById('unitLabel').textContent = unit;
});

function loadData(search = '') {
    apiCall('../api/donation.php?search=' + encodeURIComponent(search), 'GET', {}, res => {
        const tbody = document.getElementById('tableBody');
        if (!res.data || res.data.length === 0) {
            tbody.innerHTML = '<tr class="empty-row"><td colspan="5">No donations found.</td></tr>';
            return;
        }
        tbody.innerHTML = res.data.map(r => `
            <tr>
                <td><strong>${esc(r.donor_name)}</strong></td>
                <td>${esc(r.item_name || '—')}</td>
                <td>${Number(r.quantity).toLocaleString()} <span class="badge badge-info">${esc(r.unit||'')}</span></td>
                <td>${r.donation_date || '—'}</td>
                <td>
                    <button class="btn btn-sm btn-warning" onclick='editRecord(${JSON.stringify(r)})'>
                        <svg width="12" height="12" aria-hidden="true"><use href="#icon-edit"/></svg> Edit
                    </button>
                    <button class="btn btn-sm btn-danger" onclick="deleteRecord(${r.donation_id})">
                        <svg width="12" height="12" aria-hidden="true"><use href="#icon-delete"/></svg> Delete
                    </button>
                </td>
            </tr>
        `).join('');
    });
}

function editRecord(r) {
    document.getElementById('formTitle').innerHTML = '<svg width="16" height="16" aria-hidden="true"><use href="#icon-edit"/></svg> Edit Donation';
    document.getElementById('action').value = 'update';
    document.getElementById('record_id').value = r.donation_id;
    document.getElementById('donor_name').value = r.donor_name || '';
    document.getElementById('item_id').value = r.item_id || '';
    document.getElementById('item_id').dispatchEvent(new Event('change'));
    document.getElementById('quantity').value = r.quantity || 0;
    document.getElementById('donation_date').value = r.donation_date || '';
    window.scrollTo({top:0, behavior:'smooth'});
}

function deleteRecord(id) {
    if (!confirm('Delete this donation record?')) return;
    apiCall('../api/donation.php', 'DELETE', {id}, () => {
        toast('Donation deleted', 'warning');
        loadData(document.getElementById('searchInput').value);
    });
}

function resetDonationForm() {
    resetForm('donationForm');
    document.getElementById('formTitle').innerHTML = '<svg width="16" height="16" aria-hidden="true"><use href="#icon-add"/></svg> Record New Donation';
    document.getElementById('donation_date').value = '<?= date('Y-m-d') ?>';
    document.getElementById('unitLabel').textContent = '';
}

document.getElementById('donationForm').addEventListener('submit', e => {
    e.preventDefault();
    const data = Object.fromEntries(new FormData(e.target));
    apiCall('../api/donation.php', 'POST', data, () => {
        resetDonationForm();
        loadData();
    });
});

window.onload = () => loadData();
</script>
<?php require_once '../includes/footer.php'; ?>
