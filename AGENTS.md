# AGENTS.md — Mian Asad Bashir Foundation NGO Software

## Quick Start

1. Start XAMPP (Apache + MySQL)
2. Navigate to `http://localhost/ngo/` — database auto-initializes on first load (`config/database.php` imports `database/ngo_foundation.sql` if `users` table missing). Auto-migrates: creates `people` table and seeds from existing disbursements if missing.
3. Login: `admin` / `admin123`

## Tech Stack

- PHP 7.4+ procedural (no framework, no Composer)
- Bootstrap 5.3 + Font Awesome 6.4 (CDN)
- MySQL via XAMPP (`ngo_foundation` database, user `root`, no password)
- Server root: `C:\xampp\htdocs\ngo\`

## Key Architecture

### Balances are computed, not stored

No ledger table exists. `getCashBalance()` / `getBankBalance()` in `includes/functions.php` compute on every page load:
```
Balance = opening_balance + SUM(donations) - SUM(disbursements) - SUM(expenses)
```
Filter by `method` column (`'cash'` or `'bank'`) on each table. Functions take **zero parameters** — each is hardcoded to one method.

### Balance protection is enforced server-side

Disbursement and expense forms check available balance **before** saving. If `amount > available balance`, the form shows an error and does NOT insert.

### Opening balances are write-once

`opening_balances` table values can only be set once via Settings. After saving, the section locks permanently (shown as read-only with a Lock badge). Lock condition: `amount > 0` OR `notes != 'Opening balance'` (the seed default).

### Passwords are hybrid plaintext/bcrypt

`login.php` accepts both plaintext (`===`) and hashed (`password_verify()`) passwords. However, the seed password and `settings.php` change-password handler both store passwords as **plaintext**. Effectively all live passwords are plaintext unless manually hashed.

### No test suite, no CI, no build step

There are no tests, linters, formatters, typecheckers, or CI workflows. The `assets/js/` directory is empty. The only JavaScript is inline `<script>` blocks in page files.

## Include Order for New Pages

Every page in `pages/` follows this pattern (match the existing convention exactly):
```php
require_once '../includes/auth.php';          // session guard — fatal if missing
require_once '../includes/functions.php';     // DB + helpers — fatal if missing
$page_title = 'Page Name';                   // must be set BEFORE header.php
// ... page content (queries, form handling) ...
include '../includes/header.php';             // outputs <html>, <head>, sidebar, navbar
// ... HTML body content ...
include '../includes/footer.php';             // closes HTML
```

For root-level pages (like `index.php`), drop the `../` prefix on include paths.

**Key details:**
- `require_once` is used for `auth.php` and `functions.php` (halts on failure)
- `include` is used for `header.php` and `footer.php` (warns on failure)
- `auth.php` must come first — it calls `session_start()` and redirects unauthenticated users
- `header.php` has a fallback: `if (!isset($page_title)) $page_title = 'Dashboard'`

## Path Handling

- `includes/header.php` sets `$base_url = '../'` when inside `/pages/`, empty otherwise
- `includes/sidebar.php` sets `$base` the same way — use this for nav links
- Never hardcode paths; always use `$base_url` or `$base` depending on context
- `getOrgLogo()` returns a path prefixed with `../` when called from `pages/` — use it as-is

## Database Tables

| Table | Purpose |
|---|---|
| `users` | Login credentials. Columns: id, username, password, full_name, role, created_at |
| `settings` | Org name, address, phone, logo filename |
| `opening_balances` | One row for `cash`, one for `bank` — editable from Settings |
| `people` | Registered recipients — name, father name, CNIC, phone, clinic, address |
| `donations` | Incoming funds (income). `method` = cash/bank |
| `disbursements` | Outgoing payments to people. `method` = cash/bank |
| `expense_categories` | Category names (seeded with 7 defaults) |
| `expenses` | Category-wise expenses. `method` = cash/bank |

All transaction tables have `created_by` FK → `users.id` for audit trail.

## Adding a New Page

1. Create file in `pages/`
2. Follow the include order above
3. Add nav link in `includes/sidebar.php` (match the pattern of existing entries)

## Stale Duplicate Files

Several pages exist in `pages/` but are **not linked from the sidebar** and appear to be older copies:
- `donations.php` → use `view_donations.php` (sidebar links here)
- `disbursements.php` → use `view_disbursements.php` (sidebar links here)
- `donation_form.php` → use `add_donation.php` (sidebar links here)
- `disbursement_form.php` → use `add_disbursement.php` (sidebar links here)

Do not edit the stale files. When working on a feature, verify which file the sidebar actually references.

## Common Gotchas

- **Opening balances** (`opening_balances` table) represent pre-software cash/bank holdings — editable from Settings, not computed
- **Donations = income**, **Disbursements = spending to people** — the naming is domain-specific, don't assume "disbursement" means "loan"
- Month/year filters on list pages default to current month/year — if you see empty results, check the filter
- Form pages accept a `?from=` GET param (e.g., `?from=cash_book`) to control where the Cancel button navigates back to
- Logo uploads go to `assets/images/` — only JPG/PNG/GIF allowed. `getOrgLogo()` defaults to `assets/images/logo.svg` (seed setting); actual file on disk may be `logo.png`
- `get_person_history.php` is an AJAX endpoint returning JSON (called from `add_disbursement.php`), not a regular page
- `get_person_data.php` is an AJAX endpoint returning person details from `people` table for auto-fill (called from `add_disbursement.php`)
- `add_disbursement.php` accepts a `?person=NAME` GET param to pre-fill fields from a registered person (used from `person_ledger.php`)
- `expense_categories.php` is not in the sidebar — it's linked from `view_expenses.php` as a "Manage Categories" button
- `sanitize()` in `includes/functions.php` applies both `real_escape_string` and `htmlspecialchars` — use it for all user input
- `login.php` has its own **inline styles** (not using `style.css`) — if updating login page UI, edit the `<style>` block inside `login.php`, not `assets/css/style.css`
- The login page uses a **green gradient** (`#2d8f4e` → `#1a6b35`) — consistent with the rest of the app's green theme
- **Print layout**: pages with print support (cash_book, bank_book, person_ledger, expense_report, closing_report) have a hidden `.print-header` div with company logo/details that only shows in print. Filter cards use `.no-print` class to hide in print. `printPage()` in `footer.php` just calls `window.print()`

## Sidebar Navigation Labels

All labels are in English. Current nav structure:
- Dashboard
- **Registrations** → New Registration, View Registrations
- Cash Book
- Bank Book
- **Received Donations** → Add Received Donation, View Received Donations
- **Disbursed Donations** → Add Disbursed Donation, View Disbursed Donations
- **Expenses** → Add Expense, View Expenses, Expense Report
- Disbursed Donation Register
- Disbursement Report
- Settings

## Key Helper Functions (`includes/functions.php`)

| Function | Purpose |
|---|---|
| `getSetting($key)` | Generic key-value settings reader from `settings` table |
| `getOrgName()` / `getOrgAddress()` / `getOrgPhone()` / `getOrgLogo()` | Org info helpers — read from settings with fallback defaults |
| `getCashBalance()` / `getBankBalance()` | Computed balances (zero params, hardcoded method) |
| `getMonthDonations($m, $y)` / `getMonthDisbursements(...)` / `getMonthExpenses(...)` | Monthly totals for dashboard |
| `formatCurrency($amount)` | Returns `'Rs. ' . number_format(...)` |
| `sanitize($input)` | `real_escape_string` + `htmlspecialchars` — use for all user input |
| `getAllDonors()` | Returns array of distinct `donor_name` values from donations |
| `getAllRecipients()` | Returns array of distinct `recipient_name` values from disbursements |
