const branchSelect = document.getElementById('branch');
const rowsEl = document.getElementById('rows');
const statusEl = document.getElementById('status');

const money = (n) => Number(n).toLocaleString('en-MY', { minimumFractionDigits: 2, maximumFractionDigits: 2 });

function cell(text, cls) {
    const td = document.createElement('td');
    td.textContent = text;
    if (cls) td.className = cls;
    return td;
}

async function load() {
    statusEl.textContent = '';

    try {
        const selected = branchSelect.value;
        const result = await post('history_list.php', selected ? { branch: selected } : null);
        if (!result) return;

        if (!result.ok) {
            statusEl.textContent = result.data.error;
            return;
        }

        // Fill the branch filter once
        if (branchSelect.options.length === 1) {
            result.data.branches.forEach((b) => {
                const option = document.createElement('option');
                option.value = b.branch_id;
                option.textContent = b.branch_name;
                branchSelect.appendChild(option);
            });
        }

        rowsEl.textContent = '';

        if (result.data.history.length === 0) {
            statusEl.textContent = 'No history yet.';
            return;
        }

        result.data.history.forEach((h) => {
            const tr = document.createElement('tr');
            tr.append(
                cell(h.published_at),
                cell(h.branch_name),
                cell(h.purity_name),
                cell(Number(h.markup_percent).toFixed(2) + '%', 'num'),
                cell(money(h.buy_rate), 'num'),
                cell(money(h.sell_rate), 'num'),
                cell(h.published_by || '')
            );
            rowsEl.appendChild(tr);
        });
    } catch (err) {
        console.error(err);
        statusEl.textContent = 'Cannot reach the server';
    }
}

branchSelect.addEventListener('change', load);

document.getElementById('logoutBtn').addEventListener('click', logout);

load();