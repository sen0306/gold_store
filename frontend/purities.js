const form = document.getElementById('purityForm');
const formTitle = document.getElementById('formTitle');
const nameInput = document.getElementById('name');
const karatInput = document.getElementById('karat');
const percentInput = document.getElementById('percent');
const cancelBtn = document.getElementById('cancelBtn');
const statusEl = document.getElementById('status');
const countEl = document.getElementById('count');
const rowsEl = document.getElementById('rows');

let editingId = null;

// Preview only: the server calculates and saves the real value (karat / 24 x 100)
function showPercent() {
    const k = Number(karatInput.value);
    percentInput.textContent = 'Purity %: ' + (k >= 1 && k <= 24 ? (k / 24 * 100).toFixed(2) : '-');
}
karatInput.addEventListener('input', showPercent);

function setMessage(text, good) {
    statusEl.textContent = text;
    statusEl.className = good ? 'ok' : 'error';
}

function cell(text) {
    const td = document.createElement('td');
    td.textContent = text;
    return td;
}

function renderRows(purities) {
    rowsEl.textContent = '';

    purities.forEach((p) => {
        const on = Number(p.is_active) === 1;
        const tr = document.createElement('tr');
        const statusCell = cell(on ? 'On' : 'Off');
        statusCell.className = on ? 'on' : 'off';
        tr.append(cell(p.purity_name), cell(p.karat + 'K'), cell(p.purity_percent + '%'), statusCell);

        const actions = document.createElement('td');

        const editBtn = document.createElement('button');
        editBtn.type = 'button';
        editBtn.textContent = 'Edit';
        editBtn.addEventListener('click', () => startEdit(p));

        // No delete: products, prices and history point at the purity
        const toggleBtn = document.createElement('button');
        toggleBtn.type = 'button';
        toggleBtn.className = on ? 'danger' : 'success';
        toggleBtn.textContent = on ? 'Switch off' : 'Switch on';
        toggleBtn.addEventListener('click', () => switchPurity(p, !on));

        actions.append(editBtn, toggleBtn);
        tr.appendChild(actions);
        rowsEl.appendChild(tr);
    });
}

async function loadPurities() {
    try {
        const result = await post('purity_list.php');
        if (!result) return;

        if (!result.ok) {
            setMessage(result.data.error, false);
            return;
        }

        const onCount = result.data.purities.filter((p) => Number(p.is_active) === 1).length;
        countEl.textContent = onCount + ' of ' + result.data.max + ' purities switched on';
        renderRows(result.data.purities);
    } catch (err) {
        console.error(err);
        setMessage('Cannot reach the server', false);
    }
}

function startEdit(p) {
    editingId = p.purity_id;
    formTitle.textContent = 'Edit purity';
    nameInput.value = p.purity_name;
    karatInput.value = p.karat;
    showPercent();
    cancelBtn.hidden = false;
    setMessage('', true);
    window.scrollTo({ top: 0, behavior: 'smooth' });
}

function resetForm() {
    editingId = null;
    formTitle.textContent = 'Add purity';
    form.reset();
    showPercent();
    cancelBtn.hidden = true;
}

async function switchPurity(p, on) {
    if (!on && !confirm('Switch off ' + p.purity_name + '? Its products leave the shop, and it leaves the calculator and TV, until you switch it back on.')) return;
    setMessage('', true);

    try {
        const result = await post('toggle_purity.php', { purity_id: p.purity_id, is_active: on });
        if (!result) return;

        if (!result.ok) {
            setMessage(result.data.error, false);
            return;
        }

        setMessage(result.data.message + ': ' + p.purity_name, true);
        loadPurities();
    } catch (err) {
        console.error(err);
        setMessage('Cannot reach the server', false);
    }
}

form.addEventListener('submit', async (e) => {
    e.preventDefault();
    setMessage('', true);

    const isEdit = editingId !== null;
    const body = {
        purity_name: nameInput.value,
        karat: karatInput.value
    };
    if (isEdit) {
        body.purity_id = editingId;
    }

    try {
        const result = await post(isEdit ? 'update_purity.php' : 'create_purity.php', body);
        if (!result) return;

        if (!result.ok) {
            setMessage(result.data.error, false);
            return;
        }

        setMessage(isEdit ? 'Purity updated.' : 'Purity added.', true);
        resetForm();
        loadPurities();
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

loadPurities();
