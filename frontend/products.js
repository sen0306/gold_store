const form = document.getElementById('productForm');
const formTitle = document.getElementById('formTitle');
const typeSelect = document.getElementById('type');
const nameInput = document.getElementById('productName');
const weightInput = document.getElementById('weight');
const puritySelect = document.getElementById('purity');
const skuEl = document.getElementById('sku');
const cancelBtn = document.getElementById('cancelBtn');
const statusEl = document.getElementById('status');
const rowsEl = document.getElementById('rows');

let editingCode = null;
let typeNames = {}; // { ring: 'Ring', ... } from product_list.php (PRODUCT_TYPES in config/products.php)

function setMessage(text, good) {
    statusEl.textContent = text;
    statusEl.className = good ? 'ok' : 'error';
}

function cell(text) {
    const td = document.createElement('td');
    td.textContent = text;
    return td;
}

// 0.5G, 1G, 1KG (same as shop.js)
function weightLabel(g) {
    return g >= 1000 ? (g / 1000) + 'KG' : g + 'G';
}

// Preview only: the server builds the real SKU the same way (config/products.php)
function showSku() {
    const w = Math.round(Number(weightInput.value) * 100) / 100;
    const purity = puritySelect.selectedOptions[0];
    skuEl.textContent = 'SKU: ' + (w > 0 && purity
        ? 'SKU-' + typeSelect.value.toUpperCase() + '-' + weightLabel(w) + '-' + purity.dataset.name
        : '-');
}
form.addEventListener('input', showSku);

function fillTypes() {
    const keep = typeSelect.value;
    typeSelect.textContent = '';
    Object.entries(typeNames).forEach(([type, label]) => {
        const option = document.createElement('option');
        option.value = type;
        option.textContent = label;
        typeSelect.appendChild(option);
    });
    if (keep) typeSelect.value = keep;
}

function fillPurities(purities) {
    const keep = puritySelect.value;
    puritySelect.textContent = '';
    purities.forEach((p) => {
        const option = document.createElement('option');
        option.value = p.purity_id;
        option.dataset.name = p.purity_name;
        option.textContent = p.purity_name + ' (' + p.karat + 'K)' + (Number(p.is_active) === 1 ? '' : ' - off');
        puritySelect.appendChild(option);
    });
    if (keep) puritySelect.value = keep;
}

function renderRows(products) {
    rowsEl.textContent = '';

    products.forEach((p) => {
        const tr = document.createElement('tr');
        const inShop = Number(p.in_shop) === 1;
        const purityOn = Number(p.purity_on) === 1;
        tr.append(
            cell(typeNames[p.product_type] || p.product_type),
            cell(p.product_name),
            cell(weightLabel(Number(p.weight))),
            cell(p.purity_name),
            cell(p.product_sku),
            // Hidden products exist, but published.php skips them while their purity is off or has no HQ rate
            cell(!purityOn ? 'No - ' + p.purity_name + ' is switched off'
                : inShop ? 'Yes' : 'No - publish a ' + p.purity_name + ' rate first')
        );

        const actions = document.createElement('td');

        const editBtn = document.createElement('button');
        editBtn.type = 'button';
        editBtn.textContent = 'Edit';
        editBtn.addEventListener('click', () => startEdit(p));

        const deleteBtn = document.createElement('button');
        deleteBtn.type = 'button';
        deleteBtn.className = 'danger';
        deleteBtn.textContent = 'Delete';
        deleteBtn.addEventListener('click', () => removeProduct(p));

        actions.append(editBtn, deleteBtn);
        tr.appendChild(actions);
        rowsEl.appendChild(tr);
    });
}

async function loadProducts() {
    try {
        const result = await post('product_list.php');
        if (!result) return;

        if (!result.ok) {
            setMessage(result.data.error, false);
            return;
        }

        typeNames = result.data.types;
        fillTypes();
        fillPurities(result.data.purities);
        renderRows(result.data.products);
        showSku();
    } catch (err) {
        console.error(err);
        setMessage('Cannot reach the server', false);
    }
}

function startEdit(p) {
    editingCode = p.product_code;
    formTitle.textContent = 'Edit product';
    typeSelect.value = p.product_type;
    nameInput.value = p.product_name;
    weightInput.value = Number(p.weight);
    puritySelect.value = p.purity_id;
    showSku();
    cancelBtn.hidden = false;
    setMessage('', true);
    window.scrollTo({ top: 0, behavior: 'smooth' });
}

function resetForm() {
    editingCode = null;
    formTitle.textContent = 'Add product';
    form.reset();
    showSku();
    cancelBtn.hidden = true;
}

async function removeProduct(p) {
    if (!confirm('Delete ' + p.product_name + ' (' + p.product_sku + ')? It will disappear from the shop.')) return;
    setMessage('', true);

    try {
        const result = await post('delete_product.php', { product_code: p.product_code });
        if (!result) return;

        if (!result.ok) {
            setMessage(result.data.error, false);
            return;
        }

        if (editingCode === p.product_code) {
            resetForm();
        }
        setMessage('Product deleted.', true);
        loadProducts();
    } catch (err) {
        console.error(err);
        setMessage('Cannot reach the server', false);
    }
}

form.addEventListener('submit', async (e) => {
    e.preventDefault();
    setMessage('', true);

    const isEdit = editingCode !== null;
    const body = {
        product_type: typeSelect.value,
        product_name: nameInput.value,
        weight: weightInput.value,
        purity_id: puritySelect.value
    };
    if (isEdit) {
        body.product_code = editingCode;
    }

    try {
        const result = await post(isEdit ? 'update_product.php' : 'create_product.php', body);
        if (!result) return;

        if (!result.ok) {
            setMessage(result.data.error, false);
            return;
        }

        setMessage((isEdit ? 'Product updated: ' : 'Product added: ') + result.data.sku, true);
        resetForm();
        loadProducts();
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

loadProducts();
