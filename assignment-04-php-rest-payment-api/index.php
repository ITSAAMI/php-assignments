<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Assignment 04 - PHP REST & Payment API Playground</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <!-- Top Navigation Bar -->
    <nav class="navbar">
        <div class="nav-container">
            <a href="index.php" class="nav-brand">PHP REST &amp; Payment API Playground</a>
            <div class="nav-links">
                <a href="curl_client_example.php" target="_blank" class="nav-link">PHP cURL Demo</a>
                <a href="api/tools.php?action=health" target="_blank" class="nav-link">Health JSON</a>
            </div>
        </div>
    </nav>

    <main class="container">
        <header class="page-header">
            <div>
                <h1 class="page-title">API Playground &amp; Payment Gateway</h1>
                <p class="page-subtitle">Test Login/Bearer Token APIs, Payment Checkout &amp; Refunds, and Utility APIs live with JSON responses.</p>
            </div>
        </header>

        <!-- Auth Token Status Bar -->
        <section class="token-bar" aria-label="Authentication Status">
            <div class="token-info">
                <span class="token-label">Auth Status:</span>
                <span id="authStatusBadge" class="badge badge-muted">Not Logged In</span>
                <span id="authUserEmail" class="token-user"></span>
                <code id="authTokenPreview" class="token-code">No active Bearer token</code>
            </div>
            <div class="token-actions">
                <button type="button" id="btnTestMe" class="btn btn-secondary btn-sm">Test Profile API (/me)</button>
                <button type="button" id="btnLogoutApi" class="btn btn-danger btn-sm" disabled>Logout API</button>
            </div>
        </section>

        <!-- Two-Column Playground Grid -->
        <div class="playground-grid">
            <!-- Left Column: Interactive API Forms -->
            <div class="forms-column">
                <!-- Card 1: Authentication / Login API -->
                <section class="card">
                    <div class="card-header">
                        <h2>1. Login &amp; Register API (<code>api/auth.php</code>)</h2>
                        <div class="tab-group" role="tablist">
                            <button type="button" class="tab-btn active" data-auth-tab="login">Login</button>
                            <button type="button" class="tab-btn" data-auth-tab="register">Register</button>
                        </div>
                    </div>

                    <!-- Login Form -->
                    <form id="loginForm" class="api-form">
                        <div class="form-group">
                            <label for="loginEmail">Email Address</label>
                            <input type="email" id="loginEmail" placeholder="you@example.com" required>
                        </div>
                        <div class="form-group">
                            <label for="loginPassword">Password</label>
                            <input type="password" id="loginPassword" placeholder="Enter your password" required>
                        </div>
                        <button type="submit" class="btn btn-primary btn-block">POST /api/auth.php?action=login</button>
                    </form>

                    <!-- Register Form -->
                    <form id="registerForm" class="api-form hidden">
                        <div class="form-group">
                            <label for="regName">Full Name</label>
                            <input type="text" id="regName" maxlength="100" placeholder="e.g. Ayesha Khan" required>
                        </div>
                        <div class="form-group">
                            <label for="regEmail">Email Address</label>
                            <input type="email" id="regEmail" maxlength="150" placeholder="e.g. ayesha@example.com" required>
                        </div>
                        <div class="form-group">
                            <label for="regPassword">Password (min 6 chars)</label>
                            <input type="password" id="regPassword" minlength="6" placeholder="Minimum 6 characters" required>
                        </div>
                        <button type="submit" class="btn btn-primary btn-block">POST /api/auth.php?action=register</button>
                    </form>
                </section>

                <!-- Card 2: Payment Gateway API -->
                <section class="card">
                    <div class="card-header">
                        <h2>2. Payment Gateway API (<code>api/payments.php</code>)</h2>
                    </div>

                    <form id="paymentForm" class="api-form">
                        <div class="form-row">
                            <div class="form-group">
                                <label for="payAmount">Amount</label>
                                <input type="number" id="payAmount" step="0.01" min="0.01" max="100000" value="49.99" required>
                            </div>
                            <div class="form-group">
                                <label for="payCurrency">Currency</label>
                                <select id="payCurrency">
                                    <option value="USD">USD</option>
                                    <option value="PKR">PKR</option>
                                    <option value="EUR">EUR</option>
                                    <option value="GBP">GBP</option>
                                </select>
                            </div>
                        </div>

                        <div class="form-row">
                            <div class="form-group">
                                <label for="payMethod">Payment Method</label>
                                <select id="payMethod">
                                    <option value="card">Card (Visa / Mastercard)</option>
                                    <option value="jazzcash">JazzCash</option>
                                    <option value="easypaisa">EasyPaisa</option>
                                    <option value="bank_transfer">Bank Transfer</option>
                                </select>
                            </div>
                            <div class="form-group">
                                <label for="payCardLast4">Card Last 4 Digits</label>
                                <input type="text" id="payCardLast4" maxlength="4" value="4242" placeholder="4242">
                            </div>
                        </div>

                        <div class="form-group">
                            <label for="payDescription">Description</label>
                            <input type="text" id="payDescription" maxlength="255" value="Semester Course Fee" required>
                        </div>

                        <div class="form-group">
                            <label for="paySimulate">Simulate Gateway Outcome</label>
                            <select id="paySimulate">
                                <option value="succeeded">Succeeded (201 Created)</option>
                                <option value="failed">Failed / Declined (402 Payment Required)</option>
                            </select>
                        </div>

                        <button type="submit" class="btn btn-primary btn-block">POST /api/payments.php (Process Payment)</button>
                    </form>
                </section>

                <!-- Card 3: Utility APIs -->
                <section class="card">
                    <div class="card-header">
                        <h2>3. Useful Utility APIs (<code>api/tools.php</code>)</h2>
                        <button type="button" id="btnCheckHealth" class="btn btn-secondary btn-sm">Check Health</button>
                    </div>

                    <form id="convertForm" class="api-form">
                        <div class="form-row three-cols">
                            <div class="form-group">
                                <label for="convAmount">Amount</label>
                                <input type="number" id="convAmount" step="0.01" min="0.01" value="100" required>
                            </div>
                            <div class="form-group">
                                <label for="convFrom">From</label>
                                <select id="convFrom">
                                    <option value="USD">USD</option>
                                    <option value="PKR">PKR</option>
                                    <option value="EUR">EUR</option>
                                    <option value="GBP">GBP</option>
                                    <option value="AED">AED</option>
                                    <option value="SAR">SAR</option>
                                </select>
                            </div>
                            <div class="form-group">
                                <label for="convTo">To</label>
                                <select id="convTo">
                                    <option value="PKR">PKR</option>
                                    <option value="USD">USD</option>
                                    <option value="EUR">EUR</option>
                                    <option value="GBP">GBP</option>
                                    <option value="AED">AED</option>
                                    <option value="SAR">SAR</option>
                                </select>
                            </div>
                        </div>
                        <button type="submit" class="btn btn-secondary btn-block">GET /api/tools.php?action=convert</button>
                    </form>

                    <div id="convertResult" class="convert-result hidden"></div>
                </section>
            </div>

            <!-- Right Column: Live Response Inspector & Transactions -->
            <div class="inspector-column">
                <!-- Live JSON Inspector -->
                <section class="card inspector-card">
                    <div class="card-header">
                        <h2>Live API Request &amp; Response</h2>
                        <span id="httpStatusBadge" class="badge badge-muted">Waiting</span>
                    </div>
                    <div id="requestMeta" class="request-meta">
                        Click any API button to inspect the live HTTP status and JSON response.
                    </div>
                    <pre id="jsonOutput" class="json-output">{
  "hint": "Register or log in on the left, then process a simulated payment or test the currency converter API."
}</pre>
                </section>

                <!-- Payment History Table -->
                <section class="card">
                    <div class="card-header">
                        <h2>Payment Transactions</h2>
                        <button type="button" id="btnRefreshPayments" class="btn btn-secondary btn-sm">Refresh List</button>
                    </div>
                    <div id="paymentsSummary" class="payments-summary">
                        Log in to view and refund your payment transactions.
                    </div>
                    <div class="table-responsive">
                        <table class="txn-table">
                            <thead>
                                <tr>
                                    <th>Txn ID</th>
                                    <th>Amount</th>
                                    <th>Method</th>
                                    <th>Status</th>
                                    <th>Action</th>
                                </tr>
                            </thead>
                            <tbody id="paymentsTableBody">
                                <tr>
                                    <td colspan="5" class="empty-cell">No transactions loaded yet.</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </section>
            </div>
        </div>
    </main>

    <footer class="footer">
        Assignment 04 &bull; PHP REST, Login Token &amp; Payment Gateway API Playground
    </footer>

    <script src="app.js"></script>
</body>
</html>
