# Accounting software — Laravel 13 + MariaDB in Docker

A small double-entry accounting application for SMEs, built with Laravel 13, Blade, Tailwind CSS and Alpine.js. nginx serves the app at **http://localhost:8020**; phpMyAdmin is available at **http://localhost:8021**. Containers use `restart: "no"`.

The app is intentionally single-company. Money is stored as `decimal(15,2)` and all arithmetic uses bcmath where balances are aggregated.

## Features

### Core accounting

- **Double-entry journal engine** — every posted journal has at least two lines, exactly one debit or credit per line, and total debits equal total credits.
- **Immutable posted journals** — posted entries are never edited or deleted. Corrections are made with compensating reversal journals that keep the original source and link back through `reverses_id`.
- **Monthly accounting periods** — periods are created automatically for a posting date. Closed or locked periods reject postings. A period cannot close while it contains draft journals and its trial balance must balance. Closed periods can be reopened by an authorised user.
- **Audit trail** — creates, posts, reversals, invoice/expense activity, bank reconciliation and period changes are recorded in `audit_events` with actor, action, entity and JSON before/after data.
- **Chart of Accounts** — UK-style seeded chart with account types, normal balances, report groups and cash-flow classifications. Accounts with posted activity are archived instead of deleted. New accounts can set their report group and normal balance, including credit-normal contra-assets such as accumulated depreciation.

### Sales invoices

- Draft or immediately-posted invoices with multiple lines, quantity, unit price and VAT rate.
- Posting creates: **Debit Accounts Receivable (gross)**, **Credit income account(s) (net)** and **Credit Output VAT**.
- Foreign-currency invoices store native totals plus an `fx_rate`; ledger lines are posted in functional currency.
- `external_id` is unique per sales channel for marketplace idempotency.
- Voiding a posted invoice creates a reversing journal and marks the invoice void. Paid and posted invoices are tracked separately.

### Expenses

- Record vendor expenses against an expense category and a payment account.
- Recoverable VAT posts **Debit expense (net)**, **Debit Input VAT** and **Credit payment account (gross)**.
- Non-recoverable VAT is included in the expense cost: **Debit expense (gross)** and **Credit payment account (gross)**.

### Cash book

- Record physical cash received or paid against a selected cash account.
- **Receipt:** Debit cash, credit the source account.
- **Payment:** Debit the destination account, credit cash.
- The source record and its balanced journal are saved in one database transaction.
- Voiding posts a reversing journal rather than deleting history.
- Shows a running balance, the cash-book total, the general-ledger total and a match indicator.

### Bank book and reconciliation

- Multiple bank/cash/clearing accounts seeded against ledger accounts.
- Record receipts and payments with a contra account; each posts a balanced journal.
- Import CSV statements with flexible date formats and signed or debit/credit amount columns.
- Statement rows are hashed per bank account for duplicate detection on re-import.
- Manual matching validates bank account and amount. Auto-matching selects unreconciled transactions by direction, amount and nearest date.
- Reconciliation updates statement and transaction flags without creating duplicate journals.

### Reports

- **Trial Balance** — debit/credit split by account normal balance.
- **Income Statement** — revenue, cost of sales, operating expenses and net profit.
- **Balance Sheet** — assets, liabilities and equity, with current-year earnings derived from the income statement rather than written into history.
- **Cash Flow** — opening/closing cash, movement and operating/investing/financing classification.
- **General Ledger** — opening balance, running balance and debit/credit totals per account.
- **VAT summary** — output VAT, input VAT, net VAT, sales and purchases for a date range.

### Access control and settings

- Laravel Breeze authentication: login, registration, password reset, email verification and profile.
- `spatie/laravel-permission` roles and direct permissions, managed at `/users`.
- Settings for company profile, country, base currency, date/time format, tax label and registration, default tax rate, tax filing frequency, invoice number prefix and default payment terms; helpers include `Setting::formatMoney()`, `Setting::formatDate()`, `Setting::formatDateTime()`, `Setting::taxLabel()` and `Setting::defaultTaxRate()`.
- The configured base currency, tax rate, tax label and payment terms prefill new invoices; the tax filing frequency sets the default period on the tax return report.
- Role-aware, collapsible sidebar and a live month-to-date dashboard using posted ledger figures.

### AI assistant (local Ollama)

- Chat-style **AI Assistant** page (`/ai/assistant`, sidebar link) for asking questions about your books.
- Uses a **local Ollama** model (default: `smollm:135m`, ~92 MB) for privacy and low resource usage.
- Answers are grounded on a live accounting snapshot (MTD revenue/expenses/net profit, cash/bank balance, outstanding invoices, invoice/journal counts, recent invoices).
- Common accounting questions (profit, revenue, expenses, cash/bank, invoices/outstanding, summary) are answered deterministically from real data; the local model is used as a fallback for open-ended questions.
- Configurable via env: `OLLAMA_BASE_URL`, `OLLAMA_MODEL`, `OLLAMA_TIMEOUT` (see `src/config/ai.php`).

## Documentation

- [LedgerFlow functional, accounting & testing guide](accounting-guide.md) — product/accounting spec (workflows, posting rules, invariants, test checklist).

## Run

```sh
docker compose up -d --build
docker compose exec app php artisan migrate:fresh --seed
```

The seed creates roles, the chart of accounts, bank/cash accounts and a development user:

- **Login:** `test@example.com` / `password` (role `viewer`) — development only.

Promote the user to admin with:

```sh
docker compose exec app php artisan tinker
>>> App\Models\User::where('email', 'test@example.com')->first()->assignRole('admin');
```

After changing Blade or Tailwind classes, rebuild front-end assets:

```sh
cd src
npm run build
```

### AI assistant (Ollama)

The AI assistant uses a local Ollama model. Start Ollama and pull the default small model (92 MB):

```sh
docker compose up -d ollama ollama-pull
docker compose exec ollama ollama list   # confirm smollm:135m is available
```

Defaults (can be set in `src/.env`):

```env
OLLAMA_BASE_URL=http://ollama:11434
OLLAMA_MODEL=smollm:135m
OLLAMA_TIMEOUT=60
```

If you run Ollama on the host instead of Docker, set `OLLAMA_BASE_URL=http://host.docker.internal:11434` (or your host URL) and run `ollama pull smollm:135m`.

## Seed data

`DatabaseSeeder` calls `RolePermissionSeeder`, `ChartOfAccountsSeeder` and `BankAccountSeeder`.

The chart includes the control accounts used by the posting engine:

| Code | Account | Type |
|------|---------|------|
| `1000` | Cash | Asset |
| `1010` | Business Bank | Asset |
| `1020` | Marketplace Clearing | Asset |
| `1100` | Accounts Receivable | Asset |
| `1200` | Inventory | Asset |
| `1300` | Input VAT | Asset |
| `2000` | Accounts Payable | Liability |
| `2100` | Output VAT | Liability |
| `2200` | VAT Control | Liability |
| `3000` | Owner's Capital | Equity |
| `3100` | Retained Earnings | Equity |
| `3200` | Opening Balance Equity | Equity |
| `4000` | Sales Revenue | Income |
| `4100` | Sales Returns | Income |
| `5000` | Cost of Sales | Expense |
| `6000` | Operating Expenses | Expense |
| `7000` | Depreciation Expense | Expense |
| `8000` | FX Gain or Loss | Income |

Other operating-expense accounts include rent, wages, software subscriptions and bank fees.

## Roles

Permission names live in `src/app/Support/Permissions.php`; grants are defined in `src/database/seeders/RolePermissionSeeder.php`.

| Role | Access |
|------|--------|
| `admin` | All permissions |
| `accountant` | Reports, cash book (view/create/void), invoices (view/create/edit), expenses (view/create), journals (view/create/post/reverse), bank (view/manage/reconcile), periods and audit |
| `manager` | Reports, cash book, invoices, expenses, journals, bank and audit; can approve/post journals and reconcile bank |
| `viewer` | Reports only |

Protect routes with the registered middleware alias:

```php
Route::middleware(['auth', 'permission:'.Permissions::VIEW_CASHBOOK])->group(function () {
    // ...
});
```

## Accounting rules

1. **Balanced journals only.** The journal service rejects fewer than two lines, negative amounts, lines with both a debit and a credit, zero-value journals and unbalanced totals.
2. **Posted journals are immutable.** Use `ReversalService` to mirror a journal. Reversals copy the original source reference, swap debits and credits, and cannot be repeated.
3. **Period locking.** `Period::forDate()` resolves or creates the monthly period. Closed/locked periods reject postings. Closing is blocked by draft journals or an unbalanced trial balance.
4. **Control accounts are fixed.** Invoice, expense, cash and bank posting uses `LedgerAccounts` codes such as `1100`, `1300`, `2100`, `4000`, `6000`, `1000` and `1010`.
5. **One transaction per business event.** Source records and their journals are written inside database transactions so both roll back together.
6. **No deletion of financial history.** Accounts with posted activity are archived. Cash-book and invoice voids post reversals. Bank reconciliation changes matching flags only.
7. **Derived reporting.** The balance sheet adds current-year earnings from the income statement instead of posting a closing journal over historical data.

## Data model

| Area | Tables |
|------|--------|
| Ledger | `accounts`, `journal_entries`, `journal_lines` |
| Periods and audit | `periods`, `audit_events` |
| Cash book | `cashbook_transactions` |
| Sales | `invoices`, `invoice_lines` |
| Purchases | `expenses` |
| Banking | `bank_accounts`, `bank_transactions`, `bank_statement_lines` |
| Access and settings | `users`, `roles`, `permissions`, `settings` |

Key services:

- `src/app/Services/JournalPostingService.php` — validation, balancing, period checks and posting.
- `src/app/Services/ReversalService.php` — mirror reversals and repeat protection.
- `src/app/Services/PeriodService.php` — period close/reopen rules.
- `src/app/Services/InvoiceService.php` — invoice draft/post/void/paid lifecycle.
- `src/app/Services/ExpenseService.php` — expense and VAT posting.
- `src/app/Services/BankService.php` — bank transactions, CSV import, matching and summaries.
- `src/app/Services/ReportService.php` — trial balance, profit, balance sheet, cash flow, ledger and VAT.
- `src/app/Services/AiAssistantService.php` — local Ollama chat assistant grounded on a live accounting snapshot (with deterministic answers for common questions).

## Testing

Tests use an in-memory SQLite database. Run them with:

```sh
docker compose exec app php artisan test
```

Coverage includes authentication, settings, roles/permissions, chart of accounts, cash book posting/voiding, journal balancing, immutable reversals, period close/reopen, invoice posting and FX conversion, duplicate marketplace IDs, expense VAT treatment, report invariants, bank CSV de-duplication, reconciliation, and the AI assistant (authorization, chat response, and session history).

Current status: **97 passing tests, 460 assertions**.

## Useful commands

```sh
docker compose ps                          # container status
docker compose logs -f app nginx           # follow app/web logs
docker compose exec app php artisan tinker # Laravel REPL
docker compose exec app composer require vendor/package
docker compose down                        # stop containers (data is kept)
docker compose down -v                     # stop containers and delete the DB volume
```

## Layout

- `src/app/Services/` — accounting domain services
- `src/app/Actions/` — transactional cash-book posting and voiding
- `src/app/Support/` — permissions, roles and balance helpers
- `src/database/migrations/` — ledger, period, audit, invoice, expense and bank schema
- `src/database/seeders/` — roles, chart of accounts and bank accounts
- `src/resources/views/` — dashboard, invoices, expenses, cash book, journals, bank, reports, periods and audit UI
- `src/tests/Feature/` — feature tests
- `docker/nginx/default.conf` — nginx site configuration
- `Dockerfile` — PHP 8.4-FPM with `pdo_mysql` and `bcmath`
- `docker-compose.yml` — app, nginx, MariaDB and phpMyAdmin
