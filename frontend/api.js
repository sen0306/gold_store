// Shared by every page except the login page: the API folder, post() and logout().
// Load it before the page's own script:  <script src="api.js" defer></script>
const API = '../api/';

// POST JSON to an API file and return { ok, data }.
// 401 (not logged in) goes to the login page; 403 (wrong role) goes to the staff dashboard,
// which sends each role on to its own page. Both return null, so the caller just stops.
async function post(path, body) {
    const res = await fetch(API + path, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: body ? JSON.stringify(body) : undefined
    });

    if (res.status === 401) {
        window.location.href = 'login.php';
        return null;
    }
    if (res.status === 403) {
        window.location.href = 'staff_dashboard.html';
        return null;
    }
    return { ok: res.ok, data: await res.json() };
}

// The Log out button on the admin and staff pages (the shop has its own: it stays in the shop).
// Asks twice. If the user clicks Cancel on either one, they stay logged in.
async function logout() {
    if (!confirm('Do you want to log out?')) return;
    if (!confirm('Are you sure? Any unsaved changes on this page will be lost.')) return;

    await fetch(API + 'logout.php', { method: 'POST' });
    window.location.href = 'login.php';
}
