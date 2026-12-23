// API and post() come from api.js
const money = (n) => 'RM' + Number(n).toLocaleString('en-MY', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
const statusEl = document.getElementById('status');

let products = [];   // from published.php, priced at HQ's latest sell rate
let cart = [];       // [{ code, qty }]; prices are looked up live, never stored
let cartKey = 'cart';
let profile = null;  // from me.php: name, email, phone, tier...

// Small helper: make an element with a class and text
function el(tag, cls, text) {
    const e = document.createElement(tag);
    if (cls) e.className = cls;
    if (text !== undefined) e.textContent = text;
    return e;
}

// 0.5G, 1G, 1KG
function weightLabel(g) {
    return g >= 1000 ? (g / 1000) + 'KG' : g + 'G';
}

// "Rope Chain (8.65G)": the design name from Manage Products, then the weight
function productName(p) {
    return p.name + ' (' + weightLabel(p.weight_g) + ')';
}

// "999/24K": the karat comes from the purity table, through published.php
function purityName(purity, karat) {
    return purity + '/' + karat + 'K';
}

// ===== Profile =====

async function loadProfile() {
    // Not post(): a guest gets 401 here, which is fine, not a reason to redirect
    const res = await fetch(API + 'me.php', { method: 'POST' });
    if (!res.ok) {
        // Guest: keep a guest cart; the menu shows "Guest" and a login button only
        cart = readCart();
        document.getElementById('pmName').textContent = 'Guest';
        document.querySelector('.profile-menu dl').hidden = true;
        document.getElementById('editProfileBtn').hidden = true;
        document.getElementById('logoutBtn').hidden = true;
        document.getElementById('loginBtn').hidden = false;
        return;
    }
    const me = await res.json();
    profile = me;

    // One cart per customer on this browser
    cartKey = 'cart:' + me.email;
    cart = readCart();

    document.getElementById('pmName').textContent = me.name;
    document.getElementById('pmEmail').textContent = me.email;
    document.getElementById('pmPhone').textContent = me.phone || '-';

    if (me.tier) {
        document.getElementById('pmTier').textContent = me.tier + ' member';
        if (me.discount_percent) {
            const perk = document.getElementById('perk');
            perk.textContent = me.tier + ' member price: ' + me.discount_percent + '% off already included';
            perk.hidden = false;
        }
    }
}

const profileMenu = document.getElementById('profileMenu');
document.getElementById('profileBtn').addEventListener('click', (e) => {
    e.stopPropagation();
    profileMenu.hidden = !profileMenu.hidden;
});

document.getElementById('loginBtn').addEventListener('click', () => {
    window.location.href = 'login.php';
});
// Close the profile menu when clicking anywhere else
document.addEventListener('click', (e) => {
    if (!profileMenu.hidden && !profileMenu.contains(e.target)) profileMenu.hidden = true;
});

document.getElementById('logoutBtn').addEventListener('click', async () => {
    if (!confirm('Do you want to log out?')) return;
    await fetch(API + 'logout.php', { method: 'POST' });
    window.location.reload(); // stay in the shop, now as a guest
});

// ===== Edit profile / delete account =====

const profileDialog = document.getElementById('profileDialog');
const profileForm = document.getElementById('profileForm');
const pfMsg = document.getElementById('pfMsg');
const delMsg = document.getElementById('delMsg');

function showMsg(target, text, good) {
    target.textContent = text;
    target.classList.toggle('ok', good);
}

document.getElementById('editProfileBtn').addEventListener('click', () => {
    profileMenu.hidden = true;
    profileForm.reset();
    document.getElementById('delPw').value = '';
    showMsg(pfMsg, '', false);
    showMsg(delMsg, '', false);

    // Fill the form with the current details
    document.getElementById('pfEmail').value = profile.email;
    document.getElementById('pfName').value = profile.name;
    document.getElementById('pfPhone').value = profile.phone || '';

    profileDialog.showModal();   // opens on top, with the page dimmed behind it
});

document.getElementById('closeProfile').addEventListener('click', () => profileDialog.close());

profileForm.addEventListener('submit', async (e) => {
    e.preventDefault();
    const newPw = document.getElementById('pfNewPw').value;
    const curPw = document.getElementById('pfCurPw').value;

    if (newPw !== '' && curPw === '') {
        showMsg(pfMsg, 'Enter your current password to change it.', false);
        return;
    }

    try {
        // No email here on purpose: the server never changes it
        const result = await post('update_profile.php', {
            name: document.getElementById('pfName').value,
            phone_number: document.getElementById('pfPhone').value,
            new_password: newPw,
            current_password: curPw
        });
        if (!result) return;

        if (!result.ok) {
            showMsg(pfMsg, result.data.error, false);
            return;
        }

        showMsg(pfMsg, result.data.message, true);
        document.getElementById('pfNewPw').value = '';
        document.getElementById('pfCurPw').value = '';
        await loadProfile();   // refresh the profile menu with the new details
    } catch (err) {
        console.error(err);
        showMsg(pfMsg, 'Cannot reach the server', false);
    }
});

document.getElementById('deleteBtn').addEventListener('click', async () => {
    const password = document.getElementById('delPw').value;
    if (password === '') {
        showMsg(delMsg, 'Enter your password to delete your account.', false);
        return;
    }
    if (!confirm('Delete your account? You will not be able to log in again.')) return;

    try {
        const result = await post('delete_account.php', { password: password });
        if (!result) return;

        if (!result.ok) {
            showMsg(delMsg, result.data.error, false);
            return;
        }

        localStorage.removeItem(cartKey);   // the saved cart is no longer needed
        window.location.href = 'login.php?deleted=1';
    } catch (err) {
        console.error(err);
        showMsg(delMsg, 'Cannot reach the server', false);
    }
});

// ===== Prices =====

async function loadPrices() {
    const result = await post('published.php');
    if (!result) return;

    if (!result.ok) {
        statusEl.textContent = result.data.error === 'No current prices for this branch'
            ? 'Prices are being updated by HQ. Please check back soon.'
            : result.data.error;
        renderProducts();
        return;
    }

    // e.g.  999/24K  RM477.71/g  Buyback RM466.93/g
    const strip = document.getElementById('rates');
    strip.textContent = '';
    // 4 copies: the CSS loop moves the row by half (2 copies), so the halves must match
    for (let copy = 0; copy < 4; copy++) {
        result.data.rates.forEach((r) => {
            const item = el('span');
            item.append(
                el('b', '', purityName(r.purity, r.karat)),
                money(r.sell_rate) + '/g ',
                el('small', '', 'Buyback ' + money(r.buy_rate) + '/g')
            );
            if (copy > 0) item.setAttribute('aria-hidden', 'true'); // screen readers read it once
            strip.appendChild(item);
        });
    }
    document.getElementById('updated').textContent = 'Updated ' + result.data.published_at;

    // Gold rate section: one box per purity, e.g. "999 Gold  RM477.71/g"
    const cards = document.getElementById('grCards');
    cards.textContent = '';
    result.data.rates.forEach((r) => {
        const price = el('p', 'gr-price', money(r.sell_rate));
        price.appendChild(el('span', '', '/g'));
        const card = el('div', 'gr-card');
        card.append(el('h3', '', r.purity + ' Gold'), price);
        cards.appendChild(card);
    });
    // "2026-12-02 09:33:40" -> "2 December 2026"
    const date = new Date(result.data.published_at.replace(' ', 'T'));
    document.getElementById('grUpdated').textContent =
        'Updated: ' + date.toLocaleDateString('en-GB', { day: 'numeric', month: 'long', year: 'numeric' });

    products = result.data.products;
    buildFilters();
    renderProducts();
}

// ===== Filters and sorting =====

// One checkbox per entry of labels (a Map: value -> text), e.g. 'ring' -> 'Ring'
function fillFilter(boxId, name, labels) {
    const box = document.getElementById(boxId);
    box.textContent = '';
    labels.forEach((text, value) => {
        const label = el('label');
        const input = el('input');
        input.type = 'checkbox';
        input.name = name;
        input.value = value;
        label.append(input, ' ' + text);
        box.appendChild(label);
    });
}

// Only types and purities that have products on sale. A Map keeps one entry per value, in the
// order first seen: types come in the server's order (PRODUCT_TYPES), purities are sorted highest first.
function buildFilters() {
    fillFilter('typeFilters', 'type', new Map(products.map((p) => [p.type, p.type_name])));
    const byKarat = [...products].sort((a, b) => b.karat - a.karat);
    fillFilter('purityFilters', 'purity', new Map(byKarat.map((p) => [p.purity, purityName(p.purity, p.karat)])));
}

function checked(name) {
    return [...document.querySelectorAll('input[name="' + name + '"]:checked')].map((i) => i.value);
}

// Products after the ticked filters, price range and sort order
function visibleProducts() {
    const types = checked('type');
    const purities = checked('purity');
    const min = parseFloat(document.getElementById('minPrice').value);
    const max = parseFloat(document.getElementById('maxPrice').value);

    const list = products.filter((p) =>
        (types.length === 0 || types.includes(p.type)) &&
        (purities.length === 0 || purities.includes(p.purity)) &&
        (isNaN(min) || p.price >= min) &&
        (isNaN(max) || p.price <= max)
    );

    const sort = document.getElementById('sort').value;
    if (sort === 'price-asc') list.sort((a, b) => a.price - b.price);
    if (sort === 'price-desc') list.sort((a, b) => b.price - a.price);
    return list;
}

document.getElementById('filters').addEventListener('input', renderProducts);
document.getElementById('sort').addEventListener('change', renderProducts);

document.getElementById('toggleFilters').addEventListener('click', () => {
    const filters = document.getElementById('filters');
    filters.hidden = !filters.hidden;
    document.getElementById('toggleText').textContent = filters.hidden ? 'Show filters' : 'Hide filters';
});

// ===== Product cards =====

// Jewellery pictures: SVG shapes in a 100 x 100 box, painted with the #goldFill gradient in shop.html.
// Plain shapes use the gold outline (shop.css .jewel), "solid" ones are filled, "shine" ones are white highlights.
const JEWELLERY_ART = {
    necklace: '<path d="M14 26 C14 88 86 88 86 26" stroke-width="4"/>' +
        '<path class="shine" d="M14 26 C14 88 86 88 86 26" stroke-width="1.4" stroke-dasharray="2.5 3.5"/>',
    pendant: '<path d="M18 6 C20 30 38 44 50 50 C62 44 80 30 82 6" stroke-width="2"/>' +
        '<circle cx="50" cy="54" r="3.5" stroke-width="2"/>' +
        '<path class="solid" d="M50 58 C40 70 38 82 50 92 C62 82 60 70 50 58 Z"/>' +
        '<path class="shine" d="M46 68 C43 73 43 79 46 84" stroke-width="2"/>',
    bracelet: '<ellipse cx="50" cy="54" rx="38" ry="24" stroke-width="6"/>' +
        '<ellipse class="shine" cx="50" cy="54" rx="38" ry="24" stroke-width="2" stroke-dasharray="3 5"/>' +
        '<rect class="solid" x="83" y="48" width="9" height="12" rx="2"/>',
    bangle: '<ellipse cx="50" cy="56" rx="38" ry="22" stroke-width="10"/>' +
        '<ellipse class="shine" cx="50" cy="56" rx="38" ry="22" stroke-width="2.5" stroke-dasharray="45 150"/>',
    ring: '<circle cx="50" cy="58" r="27" stroke-width="8"/>' +
        '<path class="shine" d="M24.6 48.8 A27 27 0 0 1 34.5 35.9" stroke-width="2"/>' +
        '<ellipse class="solid" cx="50" cy="27" rx="11" ry="8"/>',
    earrings: '<circle cx="31" cy="60" r="16" stroke-width="5"/><circle cx="69" cy="60" r="16" stroke-width="5"/>' +
        '<circle class="solid" cx="31" cy="38" r="5"/><circle class="solid" cx="69" cy="38" r="5"/>',
    anklet: '<ellipse cx="50" cy="44" rx="38" ry="20" stroke-width="3"/>' +
        '<ellipse class="shine" cx="50" cy="44" rx="38" ry="20" stroke-width="1" stroke-dasharray="2 3"/>' +
        '<path d="M32 61.6 V70 M50 64 V74 M68 61.6 V70" stroke-width="1.5"/>' +
        '<circle class="solid" cx="32" cy="73" r="3.5"/><circle class="solid" cx="50" cy="77" r="3.5"/>' +
        '<circle class="solid" cx="68" cy="73" r="3.5"/>'
};

// White square with the product drawn in gold. size: 'art' (product card) or 'thumb' (cart)
function productPicture(p, size) {
    const box = el('div', size);
    if (JEWELLERY_ART[p.type]) {
        // innerHTML is safe here: only the fixed strings above, never product data
        box.innerHTML = '<svg class="jewel" viewBox="0 0 100 100" aria-hidden="true">' + JEWELLERY_ART[p.type] + '</svg>';
        return box;
    }
    // Coins and bars (and any type without a drawing): a CSS shape with the weight on it.
    // "FINE GOLD" is only true of 999; a 916 dinar just says GOLD.
    const gold = el('div', 'gold ' + (p.type === 'bar' ? 'bar' : 'coin'));
    gold.append(el('span', 'w', weightLabel(p.weight_g).toLowerCase()), el('span', 'f', p.purity === '999' ? 'FINE GOLD' : 'GOLD'), el('span', 'f', p.purity));
    box.appendChild(gold);
    return box;
}

function renderProducts() {
    const grid = document.getElementById('products');
    grid.textContent = '';
    const list = visibleProducts();
    document.getElementById('resultCount').textContent = list.length + ' products';

    if (list.length === 0) {
        grid.appendChild(el('p', 'empty', products.length ? 'No products match these filters.' : 'No products available right now.'));
        return;
    }

    list.forEach((p) => {
        const card = el('article', 'product');

        const art = productPicture(p, 'art');

        const add = el('button', 'add', 'Add to cart');
        add.type = 'button';
        add.addEventListener('click', () => {
            addToCart(p.code);
            saveCart();
            renderCart();
        });

        card.append(
            art,
            el('span', 'badge', 'In stock online'),
            el('h3', '', productName(p)),
            el('p', 'purity', purityName(p.purity, p.karat) + ' Gold'),
            el('p', 'price', money(p.price)),
            add
        );
        grid.appendChild(card);
    });
}

// ===== Cart =====

function addToCart(code) {
    // Is this product already in the cart?
    const item = cart.find((i) => i.code === code);

    if (item) {
        item.qty += 1;                       // yes: one more of it
    } else {
        cart.push({ code: code, qty: 1 });   // no: add it with quantity 1
    }
}

function saveCart() {
    localStorage.setItem(cartKey, JSON.stringify(cart));
}

// The saved cart, or [] if it is not a list of { code, qty }. localStorage can hold anything
// (an older version of the page, a hand edit), and one bad item would stop the whole shop loading.
function readCart() {
    try {
        const saved = JSON.parse(localStorage.getItem(cartKey) || '[]');
        if (Array.isArray(saved)) {
            return saved.filter((i) => i && Number.isInteger(i.code) && Number.isInteger(i.qty) && i.qty > 0);
        }
    } catch (err) {
        // not JSON at all: start with an empty cart
    }
    return [];
}

function changeQty(code, delta) {
    const item = cart.find((i) => i.code === code);
    if (!item) return;
    item.qty += delta;
    if (item.qty <= 0) cart = cart.filter((i) => i.code !== code);
    saveCart();
    renderCart();
}

function renderCart() {
    const list = document.getElementById('cartItems');
    list.textContent = '';
    let total = 0;
    let count = 0;

    cart.forEach((item) => {
        const p = products.find((x) => x.code === item.code);
        if (!p) return; // product no longer priced, skip it
        total += p.price * item.qty;
        count += item.qty;

        const info = el('div', 'ci-info');
        info.append(el('p', 'ci-name', productName(p)), el('p', 'ci-price', money(p.price) + ' each'));

        const minus = el('button', '', '−');
        minus.type = 'button';
        minus.setAttribute('aria-label', 'Remove one');
        minus.addEventListener('click', () => changeQty(item.code, -1));

        const plus = el('button', '', '+');
        plus.type = 'button';
        plus.setAttribute('aria-label', 'Add one');
        plus.addEventListener('click', () => { addToCart(item.code); saveCart(); renderCart(); });

        const qty = el('div', 'qty');
        qty.append(minus, el('span', '', item.qty), plus);

        const li = el('li');
        li.append(productPicture(p, 'thumb'), info, qty);
        list.appendChild(li);
    });

    document.getElementById('cartCount').textContent = count;
    document.getElementById('cartTotal').textContent = money(total);
    document.getElementById('cartEmpty').hidden = count > 0;
    document.getElementById('checkoutBtn').disabled = count === 0;
}

const cartEl = document.getElementById('cart');
const overlay = document.getElementById('overlay');

function openCart(open) {
    cartEl.classList.toggle('open', open);
    overlay.hidden = !open;
}

document.getElementById('cartBtn').addEventListener('click', () => openCart(true));
document.getElementById('closeCart').addEventListener('click', () => openCart(false));
overlay.addEventListener('click', () => openCart(false));

document.getElementById('checkoutBtn').addEventListener('click', () => {
    // Anyone can browse; only members can buy
    if (!profile) {
        if (confirm('Please log in or register to check out. Go to the login page?')) {
            window.location.href = 'login.php';
        }
        return;
    }
    alert('This is a demo shop. Checkout is not available yet.');
});

// ===== Start =====

(async () => {
    try {
        await loadProfile();
        await loadPrices();
        renderCart();
    } catch (err) {
        console.error(err);
        statusEl.textContent = 'Cannot reach the server';
    }
})();
