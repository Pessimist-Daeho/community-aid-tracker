<?php 
session_start(); 
require_once '../includes/header.php'; 
?>
<div class="page-header">
    <h1>Volunteers</h1>
    <p>Manage community volunteers and their availability</p>
</div>

<div class="form-card">
    <h2 id="formTitle">
        <svg width="16" height="16" aria-hidden="true"><use href="#icon-add"/></svg>
        Add New Volunteer
    </h2>
    <form id="volunteerForm">
        <input type="hidden" name="action" id="action" value="create">
        <input type="hidden" name="volunteer_id" id="record_id">
        <div class="form-grid">
            <div class="form-group">
                <label>Full Name *</label>
                <input type="text" name="full_name" id="full_name" placeholder="Volunteer full name" required>
            </div>
            <div class="form-group">
                <label>Contact Number</label>
                <input type="text" name="contact" id="contact" placeholder="e.g. 09123456789">
            </div>
            <div class="form-group">
                <label>Availability</label>
                <select name="availability" id="availability">
                    <option value="Anytime">Anytime</option>
                    <option value="Weekdays">Weekdays</option>
                    <option value="Weekends">Weekends</option>
                    <option value="Mornings">Mornings</option>
                    <option value="Afternoons">Afternoons</option>
                    <option value="Evenings">Evenings</option>
                    <option value="Weekends & Evenings">Weekends & Evenings</option>
                </select>
            </div>
        </div>
        <div class="form-actions">
            <button type="submit" class="btn btn-success">
                <svg width="14" height="14" aria-hidden="true"><use href="#icon-save"/></svg>
                Save Volunteer
            </button>
            <button type="button" onclick="resetForm('volunteerForm'); document.getElementById('formTitle').innerHTML='<svg width=\'16\' height=\'16\' aria-hidden=\'true\'><use href=\'#icon-add\'/></svg> Add New Volunteer';" class="btn btn-ghost">
                <svg width="14" height="14" aria-hidden="true"><use href="#icon-clear"/></svg>
                Clear
            </button>
        </div>
    </form>
</div>

<div class="table-card">
    <div class="table-toolbar">
        <h2>
            <svg width="15" height="15" aria-hidden="true"><use href="#icon-volunteers"/></svg>
            Volunteer List
        </h2>
        <div class="search-wrap">
            <input type="text" class="search-input" id="searchInput" placeholder="Search volunteers..." oninput="loadData(this.value)">
        </div>
    </div>
    <table class="data-table">
        <thead>
            <tr>
                <th>Full Name</th>
                <th>Contact</th>
                <th>Availability</th>
                <th>Registered</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody id="tableBody"></tbody>
    </table>
</div>

<script>
function esc(s) { const d=document.createElement('div'); d.textContent=s||''; return d.innerHTML; }

const availabilityColors = {
    'Anytime': 'badge-success',
    'Weekdays': 'badge-info',
    'Weekends': 'badge-info',
    'Mornings': 'badge-warning',
    'Afternoons': 'badge-warning',
    'Evenings': 'badge-warning',
    'Weekends & Evenings': 'badge-info',
};

function loadData(search = '') {
    apiCall('../api/volunteer.php?search=' + encodeURIComponent(search), 'GET', {}, res => {
        const tbody = document.getElementById('tableBody');
        if (!res.data || res.data.length === 0) {
            tbody.innerHTML = '<tr class="empty-row"><td colspan="5">No volunteers found.</td></tr>';
            return;
        }
        tbody.innerHTML = res.data.map(r => {
            const cls = availabilityColors[r.availability] || 'badge-info';
            const date = r.created_at ? r.created_at.split(' ')[0] : '—';
            return `<tr>
                <td><strong>${esc(r.full_name)}</strong></td>
                <td>${esc(r.contact || '—')}</td>
                <td><span class="badge ${cls}">${esc(r.availability || '—')}</span></td>
                <td>${date}</td>
                <td>
                    <button class="btn btn-sm btn-warning" onclick='editRecord(${JSON.stringify(r)})'>
                        <svg width="12" height="12" aria-hidden="true"><use href="#icon-edit"/></svg> Edit
                    </button>
                    <button class="btn btn-sm btn-danger" onclick="deleteRecord(${r.volunteer_id})">
                        <svg width="12" height="12" aria-hidden="true"><use href="#icon-delete"/></svg> Delete
                    </button>
                </td>
            </tr>`;
        }).join('');
    });
}

function editRecord(r) {
    document.getElementById('formTitle').innerHTML = '<svg width="16" height="16" aria-hidden="true"><use href="#icon-edit"/></svg> Edit Volunteer';
    document.getElementById('action').value = 'update';
    document.getElementById('record_id').value = r.volunteer_id;
    document.getElementById('full_name').value = r.full_name || '';
    document.getElementById('contact').value = r.contact || '';
    document.getElementById('availability').value = r.availability || 'Anytime';
    window.scrollTo({top:0, behavior:'smooth'});
}

function deleteRecord(id) {
    if (!confirm('Delete this volunteer?')) return;
    apiCall('../api/volunteer.php', 'DELETE', {id}, () => {
        toast('Volunteer deleted', 'warning');
        loadData(document.getElementById('searchInput').value);
    });
}

document.getElementById('volunteerForm').addEventListener('submit', e => {
    e.preventDefault();
    const data = Object.fromEntries(new FormData(e.target));
    apiCall('../api/volunteer.php', 'POST', data, () => {
        resetForm('volunteerForm');
        document.getElementById('formTitle').innerHTML = '<svg width="16" height="16" aria-hidden="true"><use href="#icon-add"/></svg> Add New Volunteer';
        loadData();
    });
});

window.onload = () => loadData();
</script>
<?php require_once '../includes/footer.php'; ?>
