<?php 
session_start(); 
require_once '../includes/header.php'; 
?>
<div class="page-header">
    <h1>Beneficiaries</h1>
    <p>Manage community beneficiaries</p>
</div>

<div class="form-card">
    <h2 id="formTitle">
        <svg width="16" height="16" aria-hidden="true"><use href="#icon-add"/></svg>
        Add New Beneficiary
    </h2>
    <form id="beneficiaryForm">
        <input type="hidden" name="action" id="action" value="create">
        <input type="hidden" name="beneficiary_id" id="record_id">
        
        <div class="form-grid">
            <div class="form-group">
                <label>Full Name *</label>
                <input type="text" name="full_name" id="full_name" required>
            </div>
            <div class="form-group">
                <label>Address</label>
                <input type="text" name="address" id="address">
            </div>
            <div class="form-group">
                <label>Contact Number</label>
                <input type="text" name="contact" id="contact">
            </div>
            <div class="form-group">
                <label>Family Size</label>
                <input type="number" name="family_size" id="family_size" min="1" value="1">
            </div>
        </div>

        <div class="form-actions">
            <button type="submit" class="btn btn-success">
                <svg width="14" height="14" aria-hidden="true"><use href="#icon-save"/></svg>
                Save Beneficiary
            </button>
            <button type="button" onclick="resetForm('beneficiaryForm'); document.getElementById('formTitle').innerHTML='<svg width=\'16\' height=\'16\' aria-hidden=\'true\'><use href=\'#icon-add\'/></svg> Add New Beneficiary';" class="btn btn-ghost">
                <svg width="14" height="14" aria-hidden="true"><use href="#icon-clear"/></svg>
                Clear Form
            </button>
        </div>
    </form>
</div>

<div class="table-card">
    <div class="table-toolbar">
        <h2>
            <svg width="15" height="15" aria-hidden="true"><use href="#icon-beneficiaries"/></svg>
            Beneficiary List
        </h2>
        <div class="search-wrap">
            <input type="text" class="search-input" id="searchInput" placeholder="Search beneficiaries..." oninput="loadData(this.value)">
        </div>
    </div>
    <table class="data-table">
        <thead>
            <tr>
                <th>Full Name</th>
                <th>Address</th>
                <th>Contact</th>
                <th>Family Size</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody id="tableBody"></tbody>
    </table>
</div>

<script>
function loadData(search = '') {
    apiCall('../api/beneficiary.php?search=' + encodeURIComponent(search), 'GET', {}, function(res) {
        const tbody = document.getElementById('tableBody');
        if (!res.data || res.data.length === 0) {
            tbody.innerHTML = '<tr class="empty-row"><td colspan="5">No beneficiaries found.</td></tr>';
            return;
        }
        tbody.innerHTML = res.data.map(r => `
            <tr>
                <td><strong>${esc(r.full_name)}</strong></td>
                <td>${esc(r.address || '—')}</td>
                <td>${esc(r.contact || '—')}</td>
                <td>${r.family_size || 0}</td>
                <td>
                    <button class="btn btn-sm btn-warning" onclick='editRecord(${JSON.stringify(r)})'>
                        <svg width="12" height="12" aria-hidden="true"><use href="#icon-edit"/></svg> Edit
                    </button>
                    <button class="btn btn-sm btn-danger" onclick="deleteRecord(${r.beneficiary_id})">
                        <svg width="12" height="12" aria-hidden="true"><use href="#icon-delete"/></svg> Delete
                    </button>
                </td>
            </tr>
        `).join('');
    });
}

function editRecord(r) {
    document.getElementById('formTitle').innerHTML = '<svg width="16" height="16" aria-hidden="true"><use href="#icon-edit"/></svg> Edit Beneficiary';
    document.getElementById('action').value = 'update';
    document.getElementById('record_id').value = r.beneficiary_id;
    document.getElementById('full_name').value = r.full_name || '';
    document.getElementById('address').value = r.address || '';
    document.getElementById('contact').value = r.contact || '';
    document.getElementById('family_size').value = r.family_size || 1;
    window.scrollTo({top: 0, behavior: 'smooth'});
}

function deleteRecord(id) {
    if (!confirm('Are you sure you want to delete this beneficiary?')) return;
    apiCall('../api/beneficiary.php', 'DELETE', {id: id}, function() {
        loadData(document.getElementById('searchInput').value);
    });
}

document.getElementById('beneficiaryForm').addEventListener('submit', function(e) {
    e.preventDefault();
    const data = Object.fromEntries(new FormData(this));
    apiCall('../api/beneficiary.php', 'POST', data, function() {
        resetForm('beneficiaryForm');
        document.getElementById('formTitle').innerHTML = '<svg width="16" height="16" aria-hidden="true"><use href="#icon-add"/></svg> Add New Beneficiary';
        loadData();
    });
});

window.onload = function() {
    loadData();
};
</script>

<?php require_once '../includes/footer.php'; ?>
