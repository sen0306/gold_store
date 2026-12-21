const requiredRole = document.body.dataset.role;

// Each role's own page. api.js sends a "wrong role" (403) to the staff dashboard,
// and init() below passes everyone else on from there.
const HOME = {
    Admin: 'admin_dashboard.html',
    Staff: 'staff_dashboard.html',
    Customer: 'shop.html'
};

async function init() {
    const welcome = document.getElementById('welcome');

    try {
        const result = await post('me.php');
        if (!result) return;
        const data = result.data;

        // Wrong dashboard for this role: send them to their own
        if (data.role !== requiredRole) {
            window.location.href = HOME[data.role] || 'login.php';
            return;
        }

        welcome.textContent = 'Welcome, ' + data.name + (data.branch ? ' (' + data.branch + ')' : '');
    } catch (err) {
        console.error(err);
        welcome.textContent = 'Cannot reach the server';
    }
}

document.getElementById('logoutBtn').addEventListener('click', logout);

init();
