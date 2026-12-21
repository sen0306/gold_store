const form = document.getElementById('staffForm');
const formTitle = document.getElementById('formTitle');
const nameInput = document.getElementById('name');
const emailInput = document.getElementById('email');
const phoneInput = document.getElementById('phone');
const branchSelect = document.getElementById('branch');
const codeInput = document.getElementById('code');
const passwordInput = document.getElementById('password');
const cancelBtn = document.getElementById('cancelBtn');
const statusEl = document.getElementById('status');
const rowsEl = document.getElementById('rows');

let editingUid = null;
let staffList = [];

function setMessage(text, good) {
    statusEl.textContent = text;
    statusEl.className = good ? 'ok' : 'error';
}

function cell(text) {
    const td = document.createElement('td');
    td.textContent = text;
    return td;
}

function fillBranches(branches) {
    branchSelect.textContent = '';
    branches.forEach((b) => {
        const option = document.createElement('option');
        option.value = b.branch_id;
        option.textContent = b.branch_name;
        branchSelect.appendChild(option);
    });
}

function renderRows() {
    rowsEl.textContent = '';

    staffList.forEach((s) => {
        const tr = document.createElement('tr');
        tr.append(cell(s.name), cell(s.email), cell(s.phone_number || ''), cell(s.branch_name || ''), cell(s.staff_code || ''));

        const actions = document.createElement('td');

        const editBtn = document.createElement('button');
        editBtn.type = 'button';
        editBtn.textContent = 'Edit';
        editBtn.addEventListener('click', () => startEdit(s));

        const deleteBtn = document.createElement('button');
        deleteBtn.type = 'button';
        deleteBtn.className = 'danger';
        deleteBtn.textContent = 'Delete';
        deleteBtn.addEventListener('click', () => removeStaff(s));

        actions.append(editBtn, deleteBtn);
        tr.appendChild(actions);
        rowsEl.appendChild(tr);
    });
}

async function loadStaff() {
    try {
        const result = await post('staff_list.php');
        if (!result) return;

        if (!result.ok) {
            setMessage(result.data.error, false);
            return;
        }

        staffList = result.data.staff;
        fillBranches(result.data.branches);
        renderRows();
    } catch (err) {
        console.error(err);
        setMessage('Cannot reach the server', false);
    }
}

function startEdit(s) {
    editingUid = s.uid;
    formTitle.textContent = 'Edit staff';
    nameInput.value = s.name;
    emailInput.value = s.email;
    emailInput.disabled = true;
    phoneInput.value = s.phone_number || '';
    branchSelect.value = s.branch_id;
    codeInput.value = s.staff_code || '';
    passwordInput.value = '';
    passwordInput.placeholder = 'Leave blank to keep the password';
    passwordInput.required = false;
    cancelBtn.hidden = false;
    setMessage('', true);
    window.scrollTo({ top: 0, behavior: 'smooth' });
}

function resetForm() {
    editingUid = null;
    formTitle.textContent = 'Add staff';
    form.reset();
    emailInput.disabled = false;
    passwordInput.placeholder = 'Password (min 8 characters)';
    passwordInput.required = true;
    cancelBtn.hidden = true;
}

async function removeStaff(s) {
    if (!confirm('Delete ' + s.name + '?')) return;
    setMessage('', true);

    try {
        const result = await post('delete_staff.php', { uid: s.uid });
        if (!result) return;

        if (!result.ok) {
            setMessage(result.data.error, false);
            return;
        }

        if (editingUid === s.uid) {
            resetForm();
        }
        setMessage('Staff deleted.', true);
        loadStaff();
    } catch (err) {
        console.error(err);
        setMessage('Cannot reach the server', false);
    }
}

form.addEventListener('submit', async (e) => {
    e.preventDefault();
    setMessage('', true);

    const body = {
        name: nameInput.value,
        phone_number: phoneInput.value,
        branch_id: branchSelect.value,
        staff_code: codeInput.value
    };

    const isEdit = editingUid !== null;
    let path;

    if (isEdit) {
        path = 'update_staff.php';
        body.uid = editingUid;
        if (passwordInput.value !== '') {
            body.password = passwordInput.value;
        }
    } else {
        path = 'create_staff.php';
        body.email = emailInput.value;
        body.password = passwordInput.value;
    }

    try {
        const result = await post(path, body);
        if (!result) return;

        if (!result.ok) {
            setMessage(result.data.error, false);
            return;
        }

        setMessage(isEdit ? 'Staff updated.' : 'Staff added.', true);
        resetForm();
        loadStaff();
    } catch (err) {
        console.error(err);
        setMessage('Cannot reach the server', false);
    }
});

cancelBtn.addEventListener('click', () => {
    resetForm();
    setMessage('', true);
});

document.getElementById('logoutBtn').addEventListener('click', logout);

loadStaff();