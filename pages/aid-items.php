<?php 
session_start(); 
require_once '../includes/header.php'; 
?>
<div class="page-header">
    <h1>Aid Items</h1>
    <p>Manage inventory of aid items and supplies</p>
</div>

<div class="form-card">
    <h2 id="formTitle">
        <svg width="16" height="16" aria-hidden="true"><use href="#icon-add"/></svg>
        Add Aid Item
    </h2>
    <form id="aidForm">
        <input type="hidden" name="action" id="action" value="create">
        <input type="hidden" name="item_id" id="record_id">
        <div class="form-grid">
            <div class="form-group">
                <label>Item Name *</label>
                <input type="text" name="item_name" id="item_name" placeholder="e.g. Rice, Blankets" required>
            </div>
            <div class="form-group">
                <label>Category</label>
                <select name="category" id="category">
                    <option value="Food">Food</option>
                    <option value="Non-Food">Non-Food</option>
                    <option value="Health">Health</option>
                    <option value="Education">Education</option>
                    <option value="Other">Other</option>
                </select>
            </div>
            <div class="form-group">
                <label>Unit</label>
                <input type="text" name="unit" id="unit" placeholder="e.g. kg, pcs, boxes">
            </div>
            <div class="form-group">
                <label>Stock Quantity *</label>
                <input type="number" name="stock_quantity" id="stock_quantity" min="0" required>
            </div>
        </div>
        <div class="form-actions">
            <button type="submit" class="btn btn-success">
                <svg width="14" height="14" aria-hidden="true"><use href="#icon-save"/></svg>
                Save Item
            </button>
            <button type="button" onclick="resetAidForm()" class="btn btn-ghost">
                <svg width="14" height="14" aria-hidden="true"><use href="#icon-clear"/></svg>
                Clear
            </button>
        </div>
    </form>
</div>

<div class="table-card">
    <div class="table-toolbar">
        <h2>
            <svg width="15" height="15" aria-hidden="true"><use href="#icon-aid-items"/></svg>
            Inventory List
        </h2>
        <div class="search-wrap">
            <input type="text" class="search-input" id="searchInput" placeholder="Search items..." oninput="loadData(this.value)">
        </div>
    </div>
    <table class="data-table">
        <thead>
            <tr>
                <th>Item Name</th>
                <th>Category</th>
                <th>Unit</th>
                <th>Stock</th>
                <th>Status</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody id="tableBody"></tbody>
    </table>
</div>

<script>
function esc(s) { const d=document.createElement('div'); d.textContent=s||''; return d.innerHTML; }

function loadData(search = '') {
    apiCall('../api/aiditem.php?search=' + encodeURIComponent(search), 'GET', {}, res => {
        const tbody = document.getElementById('tableBody');
        if (!res.data || res.data.length === 0) {
            tbody.innerHTML = '<tr class="empty-row"><td colspan="6">No items found.</td></tr>';
            return;
        }
        tbody.innerHTML = res.data.map(r => {
            const threshold = 50;
            const pct = Math.min(100, Math.round((r.stock_quantity / Math.max(threshold * 2, 1)) * 100));
            const color = r.stock_quantity <= 0 ? '#ef4444' : r.stock_quantity <= threshold ? '#f59e0b' : '#22c55e';
            const badge = r.stock_quantity <= 0 ? 'badge-danger' : r.stock_quantity <= threshold ? 'badge-warning' : 'badge-success';
            const label = r.stock_quantity <= 0 ? 'Out of Stock' : r.stock_quantity <= threshold ? 'Low Stock' : 'In Stock';
            const catColors = {Food:'badge-success',Health:'badge-info','Non-Food':'badge-warning',Education:'badge-purple',Other:'badge-info'};
            const catBadge = catColors[r.category] || 'badge-info';

            return `<tr>
                <td><strong>${esc(r.item_name)}</strong></td>
                <td><span class="badge ${catBadge}">${esc(r.category || '—')}</span></td>
                <td>${esc(r.unit || '—')}</td>
                <td>
                    <span style="font-weight:600;">${Number(r.stock_quantity).toLocaleString()}</span>
                    <div class="stock-bar"><div class="stock-bar-fill" style="width:${pct}%;background:${color}"></div></div>
                </td>
                <td><span class="badge ${badge}">${label}</span></td>
                <td>
                    <button class="btn btn-sm btn-warning" onclick='editRecord(${JSON.stringify(r)})'>
                        <svg width="12" height="12" aria-hidden="true"><use href="#icon-edit"/></svg> Edit
                    </button>
                    <button class="btn btn-sm btn-danger" onclick="deleteRecord(${r.item_id})">
                        <svg width="12" height="12" aria-hidden="true"><use href="#icon-delete"/></svg> Delete
                    </button>
                </td>
            </tr>`;
        }).join('');
    });
}

function editRecord(r) {
    document.getElementById('formTitle').innerHTML = '<svg width="16" height="16" aria-hidden="true"><use href="#icon-edit"/></svg> Edit Aid Item';
    document.getElementById('action').value = 'update';
    document.getElementById('record_id').value = r.item_id;
    document.getElementById('item_name').value = r.item_name || '';
    document.getElementById('category').value = r.category || 'Food';
    document.getElementById('unit').value = r.unit || '';
    document.getElementById('stock_quantity').value = r.stock_quantity || 0;
    window.scrollTo({top:0, behavior:'smooth'});
}

function deleteRecord(id) {
    if (!confirm('Delete this item?')) return;
    apiCall('../api/aiditem.php', 'DELETE', {id}, () => {
        toast('Item deleted', 'warning');
        loadData(document.getElementById('searchInput').value);
    });
}

function resetAidForm() {
    resetForm('aidForm');
    document.getElementById('formTitle').innerHTML = '<svg width="16" height="16" aria-hidden="true"><use href="#icon-add"/></svg> Add Aid Item';
}

document.getElementById('aidForm').addEventListener('submit', e => {
    e.preventDefault();
    const data = Object.fromEntries(new FormData(e.target));
    apiCall('../api/aiditem.php', 'POST', data, () => {
        resetAidForm();
        loadData();
    });
});

window.onload = () => loadData();
</script>
<?php require_once '../includes/footer.php'; ?>
