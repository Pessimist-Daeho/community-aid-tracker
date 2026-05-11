function apiCall(url, method, data, onSuccess) {
    const formData = new FormData();
    for (let key in data) {
        if (data[key] !== null && data[key] !== undefined) {
            formData.append(key, data[key]);
        }
    }

    fetch(url, {
        method: method,
        body: method === 'GET' ? null : formData
    })
    .then(response => response.json())
    .then(result => {
        if (result.status === 'success') {
            if (onSuccess) onSuccess(result);
            toast(result.message || 'Operation successful!', 'success');
        } else {
            toast(result.message || 'Operation failed!', 'error');
        }
    })
    .catch(err => {
        console.error(err);
        toast('Network error. Check console.', 'error');
    });
}

function toast(message, type = 'success') {
    const container = document.getElementById('toastContainer') || createToastContainer();
    const toastEl = document.createElement('div');
    toastEl.style.cssText = `padding:12px 20px; margin:5px; border-radius:8px; color:white; font-weight:500; box-shadow:0 4px 12px rgba(0,0,0,0.2); background:${type==='success'?'#16a34a':'#dc2626'};`;
    toastEl.textContent = message;
    container.appendChild(toastEl);
    setTimeout(() => toastEl.remove(), 4000);
}

function createToastContainer() {
    const container = document.createElement('div');
    container.id = 'toastContainer';
    container.style.cssText = 'position:fixed;top:20px;right:20px;z-index:9999;';
    document.body.appendChild(container);
    return container;
}

function resetForm(formId) {
    const form = document.getElementById(formId);
    if (form) form.reset();
    const action = document.getElementById('action');
    const recordId = document.getElementById('record_id');
    if (action) action.value = 'create';
    if (recordId) recordId.value = '';
}

function esc(s) {
    if (!s) return '';
    const div = document.createElement('div');
    div.textContent = s;
    return div.innerHTML;
}