# TakaStrategist

> A full-stack personal finance web application — track income and expenses, set monthly budgets, and visualize spending trends through a clean, responsive dashboard.

![version](https://img.shields.io/badge/version-1.0.0-blue)
![license](https://img.shields.io/badge/license-MIT-green)
![build](https://img.shields.io/badge/build-manual-lightgrey)
[![php](https://img.shields.io/badge/PHP-8.1+-777BB4?logo=php&logoColor=white)](https://www.php.net/)
[![javascript](https://img.shields.io/badge/JavaScript-ES6+-F7DF1E?logo=javascript&logoColor=black)](https://developer.mozilla.org/en-US/docs/Web/JavaScript)
![ajax](https://img.shields.io/badge/AJAX-Fetch%20API-brightgreen)
[![mysql](https://img.shields.io/badge/MySQL-5.7+-4479A1?logo=mysql&logoColor=white)](https://www.mysql.com/)

---

## Why & What

- **Purpose:** Give individuals a simple, private tool to track daily transactions, monitor budgets, and understand spending habits through clear visual analytics.
- **Philosophy:** Clean layered PHP architecture (Controller → Service → Repository) with no heavy frameworks — structured, secure, and straightforward to deploy on XAMPP or any Apache host.
- **Modern UX:** Real-time transaction search, toast notifications, and a fully AJAX-driven API for a seamless experience without a frontend framework.

---

## Tech Stack

| Layer      | Technology                                        |
|------------|---------------------------------------------------|
| Backend    | PHP 8.1+, PDO (MySQL)                             |
| Frontend   | HTML5, CSS3, Vanilla JavaScript (ES6+, Fetch API) |
| Charts     | Chart.js 3.9.1                                    |
| Email      | PHPMailer 7 (Gmail SMTP)                          |
| Server     | Apache with mod_rewrite                           |
| Dev Env    | XAMPP (local)                                     |

---

## Features

**Authentication**
- User registration with email verification (token-based, 24-hour expiry)
- Secure login with optional 30-day remember me (cookie token)
- Two-step password reset via email link (token expires in 1 hour)
- Admin accounts blocked from the regular user login form

**Dashboard**
- Income, expense, and balance summary cards
- Category-based breakdown with animated progress bars
- Monthly records with click-to-filter month cards
- Real-time transaction search (no page reload)

**Analytics**
- Income vs Expenses bar chart
- Expense breakdown doughnut chart
- Income sources doughnut chart
- Top 5 expense categories horizontal bar chart
- Monthly trend line chart (income and expenses over time)

**Budget Goals**
- Set a monthly spending budget
- Visual progress bar comparing actual expenses against budget
- Over-budget and under-budget alerts
- Full budget history with per-month income and expense breakdown

**Profile**
- Update display name
- Change password with live strength indicator
- Password rules enforced consistently on both frontend and backend

**Admin Panel**
- View and delete all registered users
- View and delete all contact form messages
- Separate admin-only login route

**UX & Quality**
- Toast notification system (success, error, warning, info)
- Password strength bar with live feedback
- Responsive layout — mobile, tablet, desktop
- XSS protection on all user-facing output via `htmlspecialchars()`
- All SQL via PDO prepared statements

---

## Project Structure

```
TakaStrategist/
│
├── index.php                    # Single entry point and URL router
├── .htaccess                    # Apache rewrite rules
├── .env                         # Environment variables (never commit)
├── .env.example                 # Safe template for environment setup
├── takastrategist.sql           # Full schema + seed data — import this
├── LICENSE                      # MIT License
│
├── config/
│   ├── db.php                   # PDO database connection
│   ├── env.php                  # .env loader and env() helper
│   ├── mailer.php               # PHPMailer factory function
│   └── session.php              # Session config and SessionManager class
│
├── controller/                  # HTTP handlers — read input, call service, return response
│   ├── check_auth.php
│   ├── handle_login.php
│   ├── handle_logout.php
│   ├── handle_register.php
│   ├── handle_forgot.php
│   ├── handle_verify_email.php
│   ├── handle_transaction.php
│   ├── handle_budget.php
│   ├── handle_profile.php
│   ├── handle_contact.php
│   ├── get_dashboard_data.php
│   ├── get_analytics.php
│   ├── get_budget_overview.php
│   ├── get_categories.php
│   ├── get_all_users.php
│   ├── get_all_messages.php
│   ├── admin_login.php
│   ├── admin_logout.php
│   ├── delete_user.php
│   └── delete_message.php
│
├── service/                     # Business logic — validation, rules, orchestration
│   ├── UserService.php
│   ├── AdminService.php
│   ├── TransactionService.php
│   ├── BudgetService.php
│   ├── ContactService.php
│   ├── AnalyticsService.php
│   └── MailService.php
│
├── repo/                        # All SQL queries — return arrays or false, nothing else
│   ├── UserRepository.php
│   ├── TransactionRepository.php
│   ├── BudgetRepository.php
│   ├── CategoryRepository.php
│   └── ContactRepository.php
│
├── model/                       # Data shape definitions and validation rules
│   ├── UserModel.php
│   ├── TransactionModel.php
│   ├── BudgetModel.php
│   └── ContactModel.php
│
├── helpers/
│   └── sanitize_helper.php      # h(), sanitizeArray(), hJson() for XSS protection
│
├── lib/
│   └── phpmailer/               # PHPMailer manual install (no Composer required)
│       ├── PHPMailer.php
│       ├── SMTP.php
│       └── Exception.php
│
├── html/                        # HTML page templates served by the router
│   ├── index.html               # Dashboard
│   ├── login.html
│   ├── register.html
│   ├── forgot.html
│   ├── analytics.html
│   ├── profile.html
│   ├── budget-goals.html
│   ├── contact.html
│   ├── about.html
│   ├── privacy.html
│   ├── terms.html
│   ├── get-started.html
│   ├── admin-dashboard.html
│   └── admin-login.html
│
├── css/
│   ├── base.css                 # CSS variables, reset, shared utilities
│   ├── sidebar.css              # Sidebar and main content layout
│   ├── dashboard.css            # Dashboard-specific styles
│   ├── analytics.css            # Analytics page styles
│   ├── auth.css                 # Login, register, forgot styles
│   ├── admin-dashboard.css      # Admin panel styles
│   ├── contact.css              # Contact page styles
│   ├── get-started.css          # Landing page styles
│   └── info-pages.css           # About, privacy, terms styles
│
├── screenshots/                 # README screenshots (not part of the app)
│
└── js/
    ├── utils.js                 # API helpers, formatCurrency(), shared utilities
    ├── toast.js                 # Toast notification system
    ├── sidebar.js               # Sidebar toggle and active link highlighting
    ├── search.js                # Real-time transaction search
    ├── password-strength.js     # Password strength bar (shared validator)
    ├── dashboard.js             # Dashboard page logic
    ├── analytics.js             # Chart.js chart rendering
    ├── budget-goals.js          # Budget goals page logic
    ├── profile.js               # Profile update and password change
    ├── contact.js               # Contact form submission
    └── admin-dashboard.js       # Admin panel logic
```

---

## Request Flow

```
Traditional Page Request
  Browser → .htaccess → index.php
    → Parses URL segments (/dashboard, /analytics, etc.)
    → Checks session auth via SessionManager
    → Serves HTML file from html/ folder

AJAX / API Request
  JavaScript Fetch API → index.php
    → Routes to controller file
    → Controller reads input → calls Service
    → Service applies business rules → calls Repository
    → Repository executes PDO prepared query → returns array
    → Controller echoes JSON response
    → JavaScript updates DOM without page reload
```

---

## AJAX Implementation Details

### Real-time Transaction Search — `search.js`
- **Type:** Client-side DOM filter (no server round-trip)
- **Trigger:** Debounced input (300ms) on the search bar in the transactions card
- **Behaviour:** Hides non-matching rows instantly, shows a live result count, and displays a "no results" message when nothing matches
- **Reset:** Clears automatically whenever the transaction table re-renders after an add or delete

### API Calls — `utils.js`
All data operations go through shared Fetch API helpers:

```javascript
// GET with optional query params
const data = await apiGet('dashboard', { month: '2025-01' });

// POST with JSON body
const result = await apiPost('transaction', { type: 'expense', amount: 500, category_id: 3, ... });

// DELETE with JSON body
const result = await apiDelete('transaction', { id: 12 });
```

Every endpoint returns a consistent JSON shape:
```json
{ "success": true,  "message": "Transaction added successfully" }
{ "success": false, "message": "Amount must be greater than 0" }
```

### Detecting AJAX on the Server
```php
function isAjax(): bool {
    return (
        isset($_SERVER['HTTP_X_REQUESTED_WITH']) &&
        strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest'
    ) || (
        isset($_SERVER['HTTP_ACCEPT']) &&
        str_contains($_SERVER['HTTP_ACCEPT'], 'application/json')
    );
}
```

---

## AJAX Overview

Every data operation after the initial page load uses the Fetch API — no full page reloads.

| Operation | File | Method | Endpoint |
|-----------|------|--------|----------|
| Session auth check (user) | `utils.js` | GET | `/api/check-auth` |
| Session auth check (admin) | `admin-dashboard.js` | GET | `/api/check-auth?type=admin` |
| Load dashboard summary | `dashboard.js` | GET | `/api/dashboard` |
| Load transactions | `dashboard.js` | GET | `/api/transaction` |
| Load categories (form dropdown) | `dashboard.js` | GET | `/api/categories` |
| Add transaction | `dashboard.js` | POST | `/api/transaction` |
| Delete transaction | `dashboard.js` | DELETE | `/api/transaction` |
| Real-time search | `search.js` | — | Client-side DOM filter only |
| Load analytics + all chart data | `analytics.js` | GET | `/api/analytics` |
| Load budget history | `budget-goals.js` | GET | `/api/budget` |
| Load budget overview | `budget-goals.js` | GET | `/api/budget-overview` |
| Set / update budget | `budget-goals.js` | POST | `/api/budget` |
| Delete budget | `budget-goals.js` | DELETE | `/api/budget` |
| Get user profile | `profile.js` | GET | `/api/profile` |
| Update display name | `profile.js` | POST | `/api/profile` |
| Change password | `profile.js` | POST | `/api/profile` |
| Submit contact form | `contact.js` | POST | `/api/contact` |
| Load admin stats (parallel) | `admin-dashboard.js` | GET | `/api/admin/users` + `/api/admin/messages` |
| Load users tab | `admin-dashboard.js` | GET | `/api/admin/users` |
| Load messages tab | `admin-dashboard.js` | GET | `/api/admin/messages` |
| Delete user | `admin-dashboard.js` | DELETE | `/api/admin/delete-user` |
| Delete message | `admin-dashboard.js` | DELETE | `/api/admin/delete-message` |

> All requests include `X-Requested-With: XMLHttpRequest` and `Accept: application/json` headers.
> Every endpoint returns `{ "success": true/false, "message": "..." }`.

---

## Prerequisites

- PHP 8.1 or higher
- MySQL 5.7+ or MariaDB 10.4+
- Apache with `mod_rewrite` enabled
- XAMPP (recommended for local development)
- A Gmail account with a generated App Password (for email features)

---

## Installation

**1. Clone the repository**

```bash
git clone https://github.com/SahadatIslamAsif/TakaStrategist.git
```

Place the folder inside your XAMPP `htdocs` directory so the path looks like:

```
C:/xampp/htdocs/TakaStrategist/
```

**2. Install PHPMailer**

Option A — Composer (recommended):
```bash
composer require phpmailer/phpmailer
```

Option B — Manual (no Composer needed):
Download PHPMailer from [github.com/PHPMailer/PHPMailer](https://github.com/PHPMailer/PHPMailer) and place these three files inside `lib/phpmailer/`:
```
lib/phpmailer/PHPMailer.php
lib/phpmailer/SMTP.php
lib/phpmailer/Exception.php
```

**3. Set up your environment file**

```bash
cp .env.example .env
```

Open `.env` and fill in your values:

```env
# Database
DB_HOST=localhost
DB_NAME=TakaStrategist
DB_USER=root
DB_PASS=

# App — use /TakaStrategist for XAMPP subfolder, or leave empty for root domain
APP_BASE=/TakaStrategist
APP_ENV=local

# Gmail SMTP — use an App Password, not your real Gmail password
# Steps: Google Account > Security > 2-Step Verification > App Passwords
MAIL_HOST=smtp.gmail.com
MAIL_PORT=587
MAIL_USER=your-email@gmail.com
MAIL_PASS=your-16-char-app-password
MAIL_FROM=your-email@gmail.com
MAIL_FROM_NAME=TakaStrategist
```

**4. Import the database**

Option A — phpMyAdmin (easiest):
- Open `http://localhost/phpmyadmin`
- Click **Import** in the top menu
- Choose `takastrategist.sql` from the project root
- Click **Go**

Option B — MySQL command line:
```bash
mysql -u root -p < takastrategist.sql
```

This single file creates the database, all 8 tables, seeds the default categories, and creates a default admin account — no extra steps needed.

**5. Start the server**

- Open XAMPP Control Panel
- Start **Apache** and **MySQL**
- Visit `http://localhost/TakaStrategist`

---

## Default Accounts

| Role  | Email                    | Password    | Login URL                             |
|-------|--------------------------|-------------|---------------------------------------|
| Admin | admin@takastrategist.com | Admin@1234  | `/TakaStrategist/admin/login`         |
| User  | Register via the app     | Your choice | `/TakaStrategist/login`               |

> ⚠️ Change the admin password immediately after your first login.

---

## Routes & Pages

| Route                           | Description                            | Auth  |
|---------------------------------|----------------------------------------|-------|
| `/TakaStrategist`               | Landing / get started page             | No    |
| `/TakaStrategist/login`         | User login                             | No    |
| `/TakaStrategist/register`      | User registration                      | No    |
| `/TakaStrategist/forgot`        | Password reset request                 | No    |
| `/TakaStrategist/dashboard`     | Main dashboard (transactions, summary) | Yes   |
| `/TakaStrategist/analytics`     | Charts and spending trends             | Yes   |
| `/TakaStrategist/budget-goals`  | Monthly budget management              | Yes   |
| `/TakaStrategist/profile`       | Profile and password update            | Yes   |
| `/TakaStrategist/contact`       | Contact form                           | No    |
| `/TakaStrategist/about`         | About page                             | No    |
| `/TakaStrategist/admin/login`   | Admin login                            | No    |
| `/TakaStrategist/admin`         | Admin dashboard (users, messages)      | Admin |

---

## Security

- Passwords hashed with `password_hash()` using bcrypt (`PASSWORD_DEFAULT`)
- All SQL via PDO prepared statements — no string interpolation anywhere
- Session cookies are `HttpOnly` and `SameSite=Lax`; `Secure` flag enabled in production
- All user-facing output escaped with `htmlspecialchars()` via the `h()` helper
- Email verification is required before login is permitted
- Password reset tokens are single-use and expire after 1 hour
- Remember-me tokens are stored securely and tied to the user
- Admin login is a completely separate route — admin accounts cannot access the user login
- Direct access to `config/`, `controller/`, `service/`, `repo/`, `model/` blocked via `.htaccess`
- `.env` is blocked from being served by Apache

---

## Known Limitations

- No Composer autoloading — all `require_once` calls are written manually
- No unit or integration test suite
- Currency symbol is set to BDT (Bangladeshi Taka) — change `CURRENCY_SYMBOL` in `js/utils.js` to switch
- Designed for individual accounts — no shared access or multi-user collaboration

---

## Author

**Md Sahadat Islam**<br>
Student — American International University-Bangladesh (AIUB)<br>
Student ID: 22-49395-3<br>
GitHub: [@SahadatIslamAsif](https://github.com/SahadatIslamAsif)

---

## License

MIT © 2025 Md Sahadat Islam — see [LICENSE](LICENSE) for full text.

---

## Screenshots

### Landing Page
![App Starting Page](screenshots/App_starting_page.png)

---

### Authentication

**Login**
![User Login](screenshots/User_login.png)

**Create Account**
![Create Account](screenshots/Create_account.png)

---

### Password Reset Flow

**Step 1 — Forgot Password**
![Forgot Password](screenshots/Forget_password.png)

**Step 2 — Reset Link Sent**
![Reset Link Sent](screenshots/Reset_link.png)

**Step 3 — Set New Password**
![Set New Password](screenshots/Set_new_pass.png)

---

### Dashboard

**Overview & Monthly Records**
![Dashboard 1](screenshots/Dashboard_1.png)

**Recent Transactions**
![Dashboard 2](screenshots/Dashboard_2.png)

---

### Analytics

**Charts — Overview, Income vs Expenses & Expense Breakdown**
![Analytics 1](screenshots/Analytics_1.png)

**Charts — Monthly Trends**
![Analytics 2](screenshots/analytics_2.png)

---

### Budget Goals

**Monthly Summary & Income vs Budget**
![Budget Goals 1](screenshots/Budget_goal_1.png)

**Set Budget & Budget History**
![Budget Goals 2](screenshots/Budget_goal_2.png)

---

### Profile

**Account Details & Update Name**
![User Profile 1](screenshots/User_profile_1.png)

**Change Password**
![User Profile 2](screenshots/User_profile_2.png)

---

### Admin

**Admin Login**
![Admin Login](screenshots/Admin_login.png)

**Admin Dashboard**
![Admin Dashboard](screenshots/Admin_dashboard.png)

---

### Info Pages

**About**
![About](screenshots/About.png)

**Contact**
![Contact](screenshots/Contact.png)

**Terms & Conditions**
![Terms and Conditions](screenshots/Terms___Con.png)
