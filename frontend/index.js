const API = '../api/';
const form = document.getElementById('loginForm');
const message = document.getElementById('message');
const PAGES = {
    Admin: 'admin_dashboard.html',
    Staff: 'staff_dashboard.html',
    Customer: 'shop.html'
};

form.addEventListener('submit', async (e) => {
    e.preventDefault();
    message.textContent = '';

    try {
        const res = await fetch(API + 'login.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({
                email: document.getElementById('email').value,
                password: document.getElementById('password').value
            })
        });
        const data = await res.json();

        if (res.ok) {
            const page = PAGES[data.role];
            if (page) {
                window.location.href = page;
            } else {
                message.textContent = 'This account type has no page yet.'
            }
        } else {
            message.textContent = data.error;
        }
    } catch (err) {
        console.error(err);
        message.textContent = 'Cannot reach the server';
    }
});

const registerForm = document.getElementById('registerForm');
const regMessage = document.getElementById('regMessage');
const resendBox = document.getElementById('resendBox');
let resendEmail = ''; // the email from the last Register click (the form is cleared after success)

registerForm.addEventListener('submit', async (e) => {
    e.preventDefault();
    regMessage.textContent = '';
    regMessage.classList.remove('success');
    const email = document.getElementById('regEmail').value;

    try {
        const res = await fetch(API + 'register.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({
                name: document.getElementById('full-name').value,
                phone_number: document.getElementById('phone-number').value,
                email: email,
                password: document.getElementById('regPassword').value
            })
        });
        const data = await res.json();

        // Show "Send it again" after a new account, or after 409 "already registered" (it may never have been activated)
        resendEmail = email;
        resendBox.hidden = !(res.ok || res.status === 409);

        if (!res.ok) {
            regMessage.textContent = data.error;
            return;
        }

        // The activation link is now only in the email
        registerForm.reset();
        regMessage.textContent = data.message;
        regMessage.classList.add('success');
    } catch (err) {
        console.error(err);
        regMessage.textContent = 'Cannot reach the server';
    }
});

document.getElementById('resendLink').addEventListener('click', async (e) => {
    e.preventDefault();
    regMessage.textContent = '';
    regMessage.classList.remove('success');

    try {
        const res = await fetch(API + 'resend_activation.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ email: resendEmail })
        });
        const data = await res.json();
        regMessage.textContent = res.ok ? data.message : data.error;
        regMessage.classList.toggle('success', res.ok);
    } catch (err) {
        console.error(err);
        regMessage.textContent = 'Cannot reach the server';
    }
});

function showForm(formId) {
    document.querySelectorAll('.form-box').forEach(box => box.classList.remove('active'));
    document.getElementById(formId).classList.add('active');
}

function togglePassword(inputId, btn) {
    const input = document.getElementById(inputId);
    const show = input.type === 'password';
    input.type = show ? 'text' : 'password';
    btn.classList.toggle('showing', show); // CSS swaps eye / crossed-out eye
    btn.setAttribute('aria-label', show ? 'Hide password' : 'Show password');
}

// Coming back from the email link: login.php?activation=success (or invalid)
const activation = new URLSearchParams(window.location.search).get('activation');
if (activation === 'success') {
    message.textContent = 'Account activated. You can now log in.';
    message.classList.add('success');
} else if (activation === 'invalid') {
    message.textContent = 'Activation link is invalid or already used.';
}

// Coming from the shop after "Delete my account": login.php?deleted=1
if (new URLSearchParams(window.location.search).get('deleted') === '1') {
    message.textContent = 'Your account has been deleted.';
    message.classList.add('success');
}