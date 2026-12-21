const REFRESH_MS = 30000;

const money = (n) => Number(n).toLocaleString('en-MY', { minimumFractionDigits: 2, maximumFractionDigits: 2 });

async function loadRates() {
    const status = document.getElementById('status');

    try {
        const result = await post('subscribe.php');
        if (!result) return;
        const data = result.data;

        if (!result.ok) {
            status.textContent = data.error;
            return;
        }

        document.getElementById('branchName').textContent = data.branch;

        const body = document.getElementById('rates');
        body.textContent = '';

        // No valid prices from HQ (none published, or older than 24 hours)
        if (data.status === 'pending') {
            const tr = document.createElement('tr');
            const td = document.createElement('td');
            td.colSpan = 3;
            td.className = 'pending';
            td.textContent = data.message;
            tr.appendChild(td);
            body.appendChild(tr);
            document.getElementById('updated').textContent = '';
            status.textContent = '';
            return;
        }

        document.getElementById('updated').textContent = 'Updated: ' + data.published_at;
        data.rates.forEach((r) => {
            const tr = document.createElement('tr');
            [r.purity, money(r.buy_rate), money(r.sell_rate)].forEach((text) => {
                const td = document.createElement('td');
                td.textContent = text;
                tr.appendChild(td);
            });
            body.appendChild(tr);
        });

        status.textContent = '';
    } catch (err) {
        console.error(err);
        status.textContent = 'Connection lost. Retrying...';
    }
}

loadRates();
setInterval(loadRates, REFRESH_MS);