const statusEl = document.getElementById('status');
const rowsEl = document.getElementById('rows');

function setMessage(text, good) {
    statusEl.textContent = text;
    statusEl.className = good ? 'ok' : 'error';
}

function cell(text) {
    const td = document.createElement('td');
    td.textContent = text;
    return td;
}

function button(text, className, onClick) {
    const b = document.createElement('button');
    b.type = 'button';
    b.textContent = text;
    if (className) b.className = className;
    b.addEventListener('click', onClick);
    return b;
}

function statusOf(c) {
    if (c.is_delete) return 'Deleted ' + c.is_delete;
    return c.is_active ? 'Active' : 'Not activated';
}

function renderRows(customers) {
    rowsEl.textContent = '';

    customers.forEach((c) => {
        const tr = document.createElement('tr');
        tr.append(cell(c.name), cell(c.email), cell(c.phone_number || ''), cell(c.tier_name || ''), cell(statusOf(c)));

        const actions = document.createElement('td');
        // Permanent delete only after a normal delete (delete_customer.php checks this too)
        if (c.is_delete) {
            actions.append(button('Delete permanently', 'danger', () => removeCustomer(c, true)));
        } else {
            actions.append(button('Delete', 'secondary', () => removeCustomer(c, false)));
        }

        tr.appendChild(actions);
        rowsEl.appendChild(tr);
    });
}

async function loadCustomers() {
    try {
        const result = await post('customer_list.php');
        if (!result) return;

        if (!result.ok) {
            setMessage(result.data.error, false);
            return;
        }
        renderRows(result.data.customers);
    } catch (err) {
        console.error(err);
        setMessage('Cannot reach the server', false);
    }
}

async function removeCustomer(c, permanent) {
    const question = permanent
        ? 'PERMANENTLY delete ' + c.name + '? This removes the account for good and cannot be undone.'
        : 'Delete ' + c.name + '? They will no longer be able to log in.';
    if (!confirm(question)) return;
    setMessage('', true);

    try {
        const result = await post('delete_customer.php', { uid: c.uid, permanent: permanent });
        if (!result) return;

        if (!result.ok) {
            setMessage(result.data.error, false);
            return;
        }
        setMessage(result.data.message + '.', true);
        loadCustomers();
    } catch (err) {
        console.error(err);
        setMessage('Cannot reach the server', false);
    }
}

document.getElementById('logoutBtn').addEventListener('click', logout);

loadCustomers();
