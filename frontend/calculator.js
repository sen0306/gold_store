// API, post() and logout() come from api.js.
// Admin: every branch, editable, can publish. Staff: their own branch only, read-only
// (calculator.php sends only that branch and ignores anything staff send; publish.php is Admin only).

const spotInput = document.getElementById('spot');
const statusEl = document.getElementById('status');
const resultEl = document.getElementById('result');
let isAdmin = false; // set by init() from me.php, before the table is drawn

// The spot, markups and buy discounts used for the rates now on screen
let lastSpot = null;
let lastSource = '';
let lastMarkups = {};
let lastDiscounts = {};

function esc(text) {
    const div = document.createElement('div');
    div.textContent = text;
    return div.innerHTML.replace(/"/g, '&quot;');
}

function numInput(cls, value, purity) {
    const extra = purity === undefined ? '' : ' data-purity="' + esc(purity) + '"';
    const max = cls === 'markup' || cls === 'discount' ? ' max="100"' : '';
    return '<input type="number" step="0.01" min="0"' + max + ' class="' + cls + '"' + extra +
        (isAdmin ? '' : ' readonly') + ' value="' + Number(value).toFixed(2) + '">';
}

// Draws the whole table: one row per location, a Buy and a Sell box per purity.
// Every location lists the purities in the same order (calculator.php uses one list for all).
function render(locations) {
    lastMarkups = {};
    lastDiscounts = {};
    const purities = locations[0].rates.map((r) => r.purity);

    // Two header rows: the purity on top, Buy / Sell under it
    let top = '<tr><th rowspan="2" class="col-loc">Location</th><th rowspan="2" class="col-markup">Markup %</th>' +
        '<th rowspan="2" class="col-markup">Buy discount %</th>';
    let sub = '<tr>';
    purities.forEach((purity) => {
        top += '<th colspan="2" class="col-purity">' + esc(purity) + '</th>';
        sub += '<th class="col-buy">Buy</th><th class="col-sell">Sell</th>';
    });
    if (isAdmin) top += '<th rowspan="2" class="col-pick">Publish</th>';
    top += '</tr>';
    sub += '</tr>';

    let rows = '';
    locations.forEach((loc) => {
        lastMarkups[loc.branch_id] = loc.markup_percent;
        lastDiscounts[loc.branch_id] = loc.buy_discount_percent;

        rows += '<tr data-branch-id="' + esc(loc.branch_id) + '">' +
            '<td class="col-loc">' + esc(loc.branch) + '</td>' +
            '<td class="col-markup">' + numInput('markup', loc.markup_percent) + '</td>' +
            '<td class="col-markup">' + numInput('discount', loc.buy_discount_percent) + '</td>';
        loc.rates.forEach((r) => {
            rows += '<td class="col-buy">' + numInput('buy', r.buy_rate, r.purity) + '</td>' +
                '<td class="col-sell">' + numInput('sell', r.sell_rate) + '</td>';
        });
        rows += (isAdmin ? '<td class="col-pick"><input type="checkbox" class="pick" checked></td>' : '') + '</tr>';
    });

    document.getElementById('rates').innerHTML = '<thead>' + top + sub + '</thead><tbody>' + rows + '</tbody>';
}

async function calculate(spot, markups, discounts) {
    statusEl.textContent = '';
    resultEl.textContent = '';

    const body = {};
    if (spot !== null) body.spot_price = spot;
    if (markups) body.markups = markups;
    if (discounts) body.discounts = discounts;

    try {
        const result = await post('calculator.php', Object.keys(body).length ? body : null);
        if (!result) return;

        if (!result.ok) {
            statusEl.textContent = result.data.error;
            return;
        }

        if (result.data.locations.length === 0) {
            statusEl.textContent = 'No active branch found';
            return;
        }

        lastSpot = result.data.spot_price;
        lastSource = result.data.spot_source === 'request' ? 'request' : 'latest saved';
        spotInput.value = lastSpot;
        render(result.data.locations);
    } catch (err) {
        console.error(err);
        statusEl.textContent = 'Cannot reach the server';
    }
}

async function publish() {
    statusEl.textContent = '';
    resultEl.textContent = '';

    if (lastSpot === null) {
        statusEl.textContent = 'Nothing to publish yet';
        return;
    }

    if (parseFloat(spotInput.value) !== lastSpot) {
        statusEl.textContent = 'The spot price changed. Click Recalculate first.';
        return;
    }

    const locations = [];
    for (const tr of document.querySelectorAll('#rates tbody tr')) {
        const branchId = tr.dataset.branchId;
        const markup = parseFloat(tr.querySelector('.markup').value);

        const discount = parseFloat(tr.querySelector('.discount').value);

        if (markup !== lastMarkups[branchId] || discount !== lastDiscounts[branchId]) {
            statusEl.textContent = 'A markup or buy discount changed. Click Recalculate first.';
            return;
        }

        if (!tr.querySelector('.pick').checked) continue;

        // The Sell box at the same position belongs to the same purity as the Buy box
        const rates = [];
        const sellInputs = tr.querySelectorAll('.sell');
        tr.querySelectorAll('.buy').forEach((buyInput, i) => {
            rates.push({
                purity: buyInput.dataset.purity,
                buy_rate: parseFloat(buyInput.value),
                sell_rate: parseFloat(sellInputs[i].value)
            });
        });
        locations.push({ branch_id: branchId, markup_percent: markup, buy_discount_percent: discount, rates: rates });
    }

    if (locations.length === 0) {
        statusEl.textContent = 'Tick at least one location to publish';
        return;
    }

    if (!confirm('Publish the ticked locations to the TV screens?')) return;

    const body = { locations: locations };
    if (lastSource === 'request') {
        body.spot_price = lastSpot;
    }

    try {
        const result = await post('publish.php', body);
        if (!result) return;

        if (!result.ok) {
            statusEl.textContent = result.data.error;
            return;
        }

        lastSource = 'latest saved';
        resultEl.textContent = 'Published. ' + result.data.rows_changed + ' of ' + result.data.rows_sent + ' rates changed.';
    } catch (err) {
        console.error(err);
        statusEl.textContent = 'Cannot reach the server';
    }
}

async function recalc() {
    const spot = parseFloat(spotInput.value);
    if (!(spot > 0)) {
        statusEl.textContent = 'Enter a spot price above 0';
        return;
    }

    const markups = {};
    const discounts = {};
    for (const tr of document.querySelectorAll('#rates tbody tr')) {
        const m = parseFloat(tr.querySelector('.markup').value);
        const d = parseFloat(tr.querySelector('.discount').value);
        if (!(m >= 0 && m <= 100) || !(d >= 0 && d <= 100)) {
            statusEl.textContent = 'Markup and buy discount must be between 0 and 100';
            return;
        }
        markups[tr.dataset.branchId] = m;
        discounts[tr.dataset.branchId] = d;
    }

    // Send the spot only if it changed, so no duplicate spot row is saved
    const sendSpot = spot !== lastSpot || lastSource === 'request';

    // Redrawing the table re-ticks every box, so remember which ones were unticked
    const unticked = [];
    document.querySelectorAll('#rates tbody tr').forEach((tr) => {
        if (!tr.querySelector('.pick').checked) unticked.push(tr.dataset.branchId);
    });

    await calculate(sendSpot ? spot : null, markups, discounts);

    document.querySelectorAll('#rates tbody tr').forEach((tr) => {
        if (unticked.includes(tr.dataset.branchId)) tr.querySelector('.pick').checked = false;
    });
}

document.getElementById('recalc').addEventListener('click', recalc);

// Recalculate as soon as a markup or buy discount is edited (on Enter, leaving the box, or the arrows)
document.getElementById('rates').addEventListener('change', (e) => {
    if (e.target.classList.contains('markup') || e.target.classList.contains('discount')) recalc();
});

document.getElementById('publishBtn').addEventListener('click', publish);

document.getElementById('logoutBtn').addEventListener('click', logout);

// The role comes first, so the page is right even when calculator.php answers with an error
// (e.g. no spot price yet: the admin needs Recalculate to type the first one, staff must not see it)
async function init() {
    try {
        const me = await post('me.php');
        if (!me) return;
        isAdmin = me.data.role === 'Admin';
    } catch (err) {
        console.error(err);
        statusEl.textContent = 'Cannot reach the server';
        return;
    }

    if (!isAdmin) {
        spotInput.readOnly = true;
        document.getElementById('recalc').hidden = true;
        document.getElementById('publishBtn').hidden = true;
        document.getElementById('back').href = 'staff_dashboard.html';
        document.getElementById('note').textContent =
            'Suggested rates for your branch, from the latest spot price. Customers pay the published rates on the TV page.';
    }
    calculate(null, null);
}

init();
