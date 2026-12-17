/**
 * app.js
 * Vanilla JS client interacting with Assignment 04 PHP REST APIs via fetch().
 */

const TOKEN_STORAGE_KEY = 'assignment04_bearer_token';
const USER_STORAGE_KEY = 'assignment04_user';

const authStatusBadge = document.getElementById('authStatusBadge');
const authUserEmail = document.getElementById('authUserEmail');
const authTokenPreview = document.getElementById('authTokenPreview');
const btnTestMe = document.getElementById('btnTestMe');
const btnLogoutApi = document.getElementById('btnLogoutApi');

const loginForm = document.getElementById('loginForm');
const registerForm = document.getElementById('registerForm');
const paymentForm = document.getElementById('paymentForm');
const convertForm = document.getElementById('convertForm');

const btnCheckHealth = document.getElementById('btnCheckHealth');
const btnRefreshPayments = document.getElementById('btnRefreshPayments');

const httpStatusBadge = document.getElementById('httpStatusBadge');
const requestMeta = document.getElementById('requestMeta');
const jsonOutput = document.getElementById('jsonOutput');
const convertResult = document.getElementById('convertResult');
const paymentsSummary = document.getElementById('paymentsSummary');
const paymentsTableBody = document.getElementById('paymentsTableBody');

function getStoredToken() {
    return localStorage.getItem(TOKEN_STORAGE_KEY) || '';
}

function getStoredUser() {
    const raw = localStorage.getItem(USER_STORAGE_KEY);
    if (!raw) return null;
    try {
        return JSON.parse(raw);
    } catch {
        return null;
    }
}

function setAuthState(token, user) {
    if (token && user) {
        localStorage.setItem(TOKEN_STORAGE_KEY, token);
        localStorage.setItem(USER_STORAGE_KEY, JSON.stringify(user));
    } else {
        localStorage.removeItem(TOKEN_STORAGE_KEY);
        localStorage.removeItem(USER_STORAGE_KEY);
    }
    renderAuthBar();
}

function renderAuthBar() {
    const token = getStoredToken();
    const user = getStoredUser();

    if (token && user) {
        authStatusBadge.textContent = 'Authenticated';
        authStatusBadge.className = 'badge badge-success';
        authUserEmail.textContent = `${user.full_name} (${user.email})`;
        authTokenPreview.textContent = `Bearer ${token.slice(0, 12)}...${token.slice(-6)}`;
        btnLogoutApi.disabled = false;
    } else {
        authStatusBadge.textContent = 'Not Logged In';
        authStatusBadge.className = 'badge badge-muted';
        authUserEmail.textContent = '';
        authTokenPreview.textContent = 'No active Bearer token';
        btnLogoutApi.disabled = true;
    }
}

function renderInspector(method, endpoint, httpStatus, data) {
    requestMeta.textContent = `${method} ${endpoint}`;
    jsonOutput.textContent = JSON.stringify(data, null, 2);

    httpStatusBadge.textContent = `HTTP ${httpStatus}`;
    if (httpStatus >= 200 && httpStatus < 300) {
        httpStatusBadge.className = 'badge badge-success';
    } else {
        httpStatusBadge.className = 'badge badge-error';
    }
}

async function apiRequest(method, endpoint, body = null, includeAuth = false) {
    const headers = { Accept: 'application/json' };
    if (body !== null) {
        headers['Content-Type'] = 'application/json';
    }
    if (includeAuth) {
        const token = getStoredToken();
        if (token) {
            headers['Authorization'] = `Bearer ${token}`;
        }
    }

    const response = await fetch(endpoint, {
        method,
        headers,
        body: body !== null ? JSON.stringify(body) : undefined,
    });

    let data;
    try {
        data = await response.json();
    } catch {
        data = { status: 'error', message: 'Invalid JSON returned from server.' };
    }

    renderInspector(method, endpoint, response.status, data);
    return { status: response.status, ok: response.ok, data };
}

function escapeText(value) {
    const div = document.createElement('div');
    div.textContent = String(value ?? '');
    return div.innerHTML;
}

function statusBadgeHtml(status) {
    if (status === 'succeeded') {
        return '<span class="badge badge-success">succeeded</span>';
    }
    if (status === 'refunded') {
        return '<span class="badge badge-warn">refunded</span>';
    }
    return '<span class="badge badge-error">failed</span>';
}

async function loadPayments(silent = false) {
    const token = getStoredToken();
    if (!token) {
        paymentsSummary.textContent = 'Log in to view and refund your payment transactions.';
        paymentsTableBody.innerHTML = '<tr><td colspan="5" class="empty-cell">No active session.</td></tr>';
        return;
    }

    const endpoint = 'api/payments.php';
    const headers = {
        Accept: 'application/json',
        Authorization: `Bearer ${token}`,
    };

    const response = await fetch(endpoint, { method: 'GET', headers });
    const data = await response.json();

    if (!silent) {
        renderInspector('GET', endpoint, response.status, data);
    }

    if (!response.ok) {
        if (response.status === 401) {
            setAuthState('', null);
        }
        paymentsSummary.textContent = data.message || 'Unable to load transactions.';
        paymentsTableBody.innerHTML = '<tr><td colspan="5" class="empty-cell">Failed to load transactions.</td></tr>';
        return;
    }

    const summary = data.summary || { total_count: 0, succeeded_amount: '0.00', refunded_amount: '0.00' };
    paymentsSummary.textContent = `Total: ${summary.total_count} | Succeeded: ${summary.succeeded_amount} | Refunded: ${summary.refunded_amount}`;

    const rows = data.transactions || [];
    if (rows.length === 0) {
        paymentsTableBody.innerHTML = '<tr><td colspan="5" class="empty-cell">No transactions yet. Submit a payment on the left!</td></tr>';
        return;
    }

    paymentsTableBody.innerHTML = rows.map((txn) => {
        const methodText = txn.card_last4 ? `${txn.payment_method} (*${txn.card_last4})` : txn.payment_method;
        const actionHtml = txn.status === 'succeeded'
            ? `<button type="button" class="btn btn-secondary btn-sm btn-refund" data-txn-id="${escapeText(txn.transaction_id)}">Refund</button>`
            : '—';

        return `
            <tr>
                <td><code>${escapeText(txn.transaction_id)}</code></td>
                <td>${escapeText(txn.amount)} ${escapeText(txn.currency)}</td>
                <td>${escapeText(methodText)}</td>
                <td>${statusBadgeHtml(txn.status)}</td>
                <td>${actionHtml}</td>
            </tr>
        `;
    }).join('');
}

// Switch Login / Register tabs
document.querySelectorAll('[data-auth-tab]').forEach((btn) => {
    btn.addEventListener('click', () => {
        document.querySelectorAll('[data-auth-tab]').forEach((b) => b.classList.remove('active'));
        btn.classList.add('active');
        const target = btn.getAttribute('data-auth-tab');
        if (target === 'login') {
            loginForm.classList.remove('hidden');
            registerForm.classList.add('hidden');
        } else {
            registerForm.classList.remove('hidden');
            loginForm.classList.add('hidden');
        }
    });
});

// Register API
registerForm.addEventListener('submit', async (e) => {
    e.preventDefault();
    const payload = {
        full_name: document.getElementById('regName').value.trim(),
        email: document.getElementById('regEmail').value.trim(),
        password: document.getElementById('regPassword').value,
    };

    const res = await apiRequest('POST', 'api/auth.php?action=register', payload, false);
    if (res.ok && res.data.token) {
        setAuthState(res.data.token, res.data.user);
        registerForm.reset();
        await loadPayments(true);
    }
});

// Login API
loginForm.addEventListener('submit', async (e) => {
    e.preventDefault();
    const payload = {
        email: document.getElementById('loginEmail').value.trim(),
        password: document.getElementById('loginPassword').value,
    };

    const res = await apiRequest('POST', 'api/auth.php?action=login', payload, false);
    if (res.ok && res.data.token) {
        setAuthState(res.data.token, res.data.user);
        document.getElementById('loginPassword').value = '';
        await loadPayments(true);
    }
});

// Test Protected /me Profile API
btnTestMe.addEventListener('click', async () => {
    await apiRequest('GET', 'api/auth.php?action=me', null, true);
});

// Logout API
btnLogoutApi.addEventListener('click', async () => {
    const res = await apiRequest('POST', 'api/auth.php?action=logout', {}, true);
    if (res.ok || res.status === 401) {
        setAuthState('', null);
        await loadPayments(true);
    }
});

// Toggle Card Last 4 field when payment method changes
document.getElementById('payMethod').addEventListener('change', (e) => {
    const cardInput = document.getElementById('payCardLast4');
    cardInput.disabled = e.target.value !== 'card';
});

// Process Payment API
paymentForm.addEventListener('submit', async (e) => {
    e.preventDefault();
    const payload = {
        amount: parseFloat(document.getElementById('payAmount').value),
        currency: document.getElementById('payCurrency').value,
        payment_method: document.getElementById('payMethod').value,
        card_last4: document.getElementById('payCardLast4').value.trim(),
        description: document.getElementById('payDescription').value.trim(),
        simulate_status: document.getElementById('paySimulate').value,
    };

    const res = await apiRequest('POST', 'api/payments.php', payload, true);
    if (res.status === 201 || res.status === 402) {
        await loadPayments(true);
    }
});

// Refund Payment API (delegated click)
paymentsTableBody.addEventListener('click', async (e) => {
    const btn = e.target.closest('.btn-refund');
    if (!btn) return;

    const txnId = btn.getAttribute('data-txn-id');
    const res = await apiRequest('POST', 'api/payments.php?action=refund', { transaction_id: txnId }, true);
    if (res.ok) {
        await loadPayments(true);
    }
});

// Refresh Transactions List
btnRefreshPayments.addEventListener('click', async () => {
    await loadPayments(false);
});

// Health Check API
btnCheckHealth.addEventListener('click', async () => {
    await apiRequest('GET', 'api/tools.php?action=health', null, false);
});

// Currency Converter API
convertForm.addEventListener('submit', async (e) => {
    e.preventDefault();
    const amount = encodeURIComponent(document.getElementById('convAmount').value);
    const from = encodeURIComponent(document.getElementById('convFrom').value);
    const to = encodeURIComponent(document.getElementById('convTo').value);

    const res = await apiRequest('GET', `api/tools.php?action=convert&amount=${amount}&from=${from}&to=${to}`, null, false);
    if (res.ok && res.data) {
        convertResult.textContent = `${res.data.amount} ${res.data.from} = ${res.data.converted_amount} ${res.data.to} (Rate: ${res.data.rate})`;
        convertResult.classList.remove('hidden');
    } else {
        convertResult.classList.add('hidden');
    }
});

// Initialize on page load
renderAuthBar();
loadPayments(true);
