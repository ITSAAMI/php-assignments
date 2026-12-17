# Student Guide: Understanding PHP APIs (Login, Payment & Useful APIs)

Welcome to **Assignment 04**! In Assignments 01–03, PHP returned **HTML pages** directly to the browser. In modern web & mobile apps, PHP often acts as a **JSON REST API backend** that returns **JSON data** so web apps (JavaScript `fetch()`), mobile apps (Flutter / React Native), or other servers can talk to it.

---

## 1. What is a REST API?

An **API (Application Programming Interface)** is a structured way for two programs to communicate over HTTP.

- **Request:** A client sends an HTTP **Method** (`GET`, `POST`, `PUT`, `DELETE`) + **URL** + **Headers** (like `Content-Type: application/json` and `Authorization: Bearer <token>`) + optional **JSON Body**.
- **Response:** The server returns an **HTTP Status Code** + **JSON Body**.

### Common HTTP Status Codes Used in This Assignment

| Code | Meaning | When We Return It |
| :--- | :--- | :--- |
| `200` | **OK** | Successful login, profile fetch, transaction list, refund, or currency conversion |
| `201` | **Created** | New user registered or new payment transaction created |
| `400` | **Bad Request** | Malformed JSON body or non-refundable transaction |
| `401` | **Unauthorized** | Missing, invalid, or expired Bearer token, or wrong login credentials |
| `402` | **Payment Required** | Simulated gateway declined the payment |
| `404` | **Not Found** | Transaction ID does not exist for the logged-in user |
| `405` | **Method Not Allowed** | Calling a `POST` endpoint with `GET` (or vice versa) |
| `409` | **Conflict** | Email address already exists during registration |
| `422` | **Unprocessable Entity** | Form/JSON field validation failed |

---

## 2. Login / Authentication API (`api/auth.php`)

In Assignment 01, login used **PHP Sessions (`$_SESSION`)** with browser cookies. REST APIs instead commonly use **Token-Based Authentication (Bearer Tokens)** so mobile apps, SPAs, and external servers can authenticate without cookies.

### How Token Authentication Works Here:
1. **Register (`POST api/auth.php?action=register`):**
   - Validates `full_name`, `email`, and `password`.
   - Hashes the password with `password_hash($password, PASSWORD_DEFAULT)`.
   - Generates a random 64-character secret token using `bin2hex(random_bytes(32))` and saves it in `api_tokens` with a 24-hour expiration.
   - Returns `201 Created` with `{ "token": "...", "user": { ... } }`.
2. **Login (`POST api/auth.php?action=login`):**
   - Looks up the user by email and verifies the password via `password_verify()`.
   - Issues a new Bearer token in `api_tokens` and returns it in JSON.
3. **Protected Route (`GET api/auth.php?action=me`):**
   - Client sends header: `Authorization: Bearer <token>`.
   - `require_auth_user($pdo)` in `db.php` checks `api_tokens` where `token = :token AND expires_at > NOW()`.
   - If valid, returns the user profile; if missing or expired, returns `401 Unauthorized`.
4. **Logout (`POST api/auth.php?action=logout`):**
   - Deletes the active token row from `api_tokens` so it can never be reused.

> **Sessions vs Bearer Tokens vs JWT:**
> - **PHP Sessions (`$_SESSION`):** Best for traditional server-rendered PHP websites (Assignment 01).
> - **Opaque Database Bearer Tokens (This Assignment):** Easy to revoke immediately on logout (`DELETE FROM api_tokens`), great for learning API security.
> - **JWT (JSON Web Tokens):** Signed stateless tokens carrying claims inside the token itself, popular in microservices.

---

## 3. Payment Gateway API (`api/payments.php`)

Real payment gateways—such as **Stripe**, **PayPal**, **JazzCash**, **EasyPaisa**, or **PayFast**—follow the exact same architecture simulated in `api/payments.php`:

1. **Never Trust Prices From the Frontend Alone:** In production, your PHP backend looks up the product price in MySQL and sends the amount to the payment gateway using a **Secret API Key** stored safely on the server (never in JavaScript!).
2. **Checkout / Charge (`POST api/payments.php`):**
   - Requires a valid Bearer token (`require_auth_user($pdo)`).
   - Validates `amount`, `currency` (`USD`, `PKR`, `EUR`, `GBP`), `payment_method` (`card`, `jazzcash`, `easypaisa`, `bank_transfer`), `card_last4`, and `description`.
   - Generates a unique reference ID (`TXN-YYYYMMDD-XXXXXX`) and saves the transaction with status `succeeded` (`201 Created`) or simulated `failed` (`402 Payment Required`).
3. **Transaction History (`GET api/payments.php`):**
   - Lists only the authenticated user's transactions (`WHERE user_id = :user_id`) and calculates totals.
4. **Refund (`POST api/payments.php?action=refund`):**
   - Verifies ownership (`user_id`) and ensures only `succeeded` payments can become `refunded`.
5. **Production Payment Best Practices:**
   - **Webhooks:** Real gateways send a signed `POST` webhook to your server when asynchronous payments clear or fail.
   - **Idempotency Keys:** Prevent double-charging a customer if they click "Pay" twice on a slow network.
   - **PCI Compliance:** Never store full 16-digit card numbers or CVV codes in your database—only store the `transaction_id`, `status`, and at most `card_last4`.

---

## 4. Other Useful APIs Every PHP Developer Should Know

Once you understand `curl_client_example.php`, you can integrate any third-party REST API into your PHP projects:

| Category | Popular Real-World APIs | Common Use Cases |
| :--- | :--- | :--- |
| **Email & Notifications** | SendGrid, Mailgun, Resend, Postmark | Welcome emails, password resets, payment receipts |
| **SMS & WhatsApp** | Twilio, WhatsApp Cloud API, Vonage | OTP login verification, order status alerts |
| **Maps & Geolocation** | Google Maps Platform, OpenStreetMap Nominatim | Address autocomplete, delivery distance, store locator |
| **Currency & Finance** | ExchangeRate-API, Fixer.io, Open Exchange Rates | Live USD/PKR/EUR conversion at checkout |
| **AI & Content** | Google Gemini API, OpenAI API | Chatbots, summarizing student notes, smart search |
| **File & Media Storage** | Cloudinary, AWS S3 | Profile photo uploads, automatic image resizing & CDN |
| **Social Login (OAuth 2.0)** | Google Sign-In, GitHub OAuth | "Continue with Google/GitHub" login buttons |
| **Shipping & Logistics** | TCS / Leopards / PostEx / Shippo | Tracking numbers, shipping label generation |

### Calling Any External API in PHP (`cURL`)
See **[curl_client_example.php](curl_client_example.php)** for a complete working example using `curl_init()`, `CURLOPT_HTTPHEADER`, `CURLOPT_POSTFIELDS`, and `json_decode()`.

---

## 5. Testing with `curl` (Terminal) or Postman

### 1. Health Check (Public)
```bash
curl http://localhost/assignment-04-php-rest-payment-api/api/tools.php?action=health
```

### 2. Currency Converter (Public)
```bash
curl "http://localhost/assignment-04-php-rest-payment-api/api/tools.php?action=convert&amount=100&from=USD&to=PKR"
```

### 3. Register & Get Bearer Token
```bash
curl -X POST http://localhost/assignment-04-php-rest-payment-api/api/auth.php?action=register \
  -H "Content-Type: application/json" \
  -d "{\"full_name\":\"Ayesha Khan\",\"email\":\"ayesha@example.com\",\"password\":\"secret123\"}"
```

### 4. Charge a Payment (Protected — replace `YOUR_TOKEN`)
```bash
curl -X POST http://localhost/assignment-04-php-rest-payment-api/api/payments.php \
  -H "Content-Type: application/json" \
  -H "Authorization: Bearer YOUR_TOKEN" \
  -d "{\"amount\":49.99,\"currency\":\"USD\",\"payment_method\":\"card\",\"card_last4\":\"4242\",\"description\":\"Semester Fee\"}"
```

### 5. Refund a Payment (Protected)
```bash
curl -X POST http://localhost/assignment-04-php-rest-payment-api/api/payments.php?action=refund \
  -H "Content-Type: application/json" \
  -H "Authorization: Bearer YOUR_TOKEN" \
  -d "{\"transaction_id\":\"TXN-20261217-ABC123\"}"
```
