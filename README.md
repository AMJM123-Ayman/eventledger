# EventLedger

An internal operations and finance app for an event decoration business: orders, team tasks, invoices with UAE VAT, payments, expenses and profit per event.

I built it as a working sample for a client brief from a decor company in Dubai and Sharjah. It covers the parts of that brief where mistakes cost money: invoicing, partial payments, VAT, and knowing what each event really earned. Inventory, suppliers, weddings over several days and Telegram alerts are not in this sample (see "Not included" below).

## What it does

- **Orders and tasks.** A coordinator books an event and picks services from the catalog. Each service that needs work creates a task for the right team: fresh flowers go to the florist, a custom cake to procurement, furniture to installation. Progress shows as "3/4 ready" on the order and on the dashboard.
- **Roles, checked on the server.** The owner sees everything. A coordinator plans events but never sees prices, costs or invoices. A team member only sees the events their team works on and can only move their own team's tasks. Finance routes return 403 for everyone except the owner; it is not just hidden buttons.
- **Invoices.** Drafts are free to edit, with lines from the catalog or typed by hand. Issuing gives the next number in the year's series (`INV-2026-0001`) under a row lock, then locks the invoice. VAT is per line: standard 5%, zero-rated or exempt. The print view saves to PDF from the browser.
- **Payments.** Deposits and part payments, never more than the balance. Each payment form carries a one-time key, so a double click or a resent form books the money once. Payments are never edited or deleted; a mistake is reversed with a new entry that points at the original.
- **Expenses.** Entered once, in one place. Linking an expense to an order is what makes it an event cost, so nothing is counted twice. Categories are managed from the app.
- **Event profit.** For each order: price billed (net of VAT), direct costs by category, profit and margin. The seeded order for Mariam Al Suwaidi reproduces the example in the brief: 5,000 billed, 1,700 costs, 3,300 profit.
- **Dashboard.** Revenue, expenses, gross and net profit, money owed and overdue, VAT collected and paid, cash collected. Charts for revenue against expenses (daily, weekly or monthly depending on the range), revenue by service and expenses by category, the most profitable events, the next 14 days with task progress, and recent activity. Filters: month, quarter, year, last 12 months or any date range. Every figure is read from the tables on each load.
- **Catalog.** The owner adds services, prices, VAT treatment and the task each one creates, without a code change. Orders keep the price they were agreed at.
- Light and dark theme, and a layout that works on a phone.

## How money is handled

- Columns are `DECIMAL(12,2)`. Models cast them to strings, never floats.
- All arithmetic goes through `App\Support\Money`, which uses bcmath and rounds half away from zero.
- VAT is rounded per line, and the invoice total is the sum of the rounded lines, so the printed lines always add up.
- Writes that touch more than one row run in a transaction. Issuing, paying, reversing and voiding lock the invoice row first.

## Stack

- PHP 8.3+ (tested on 8.4.28), Laravel 13
- MySQL 8 or MariaDB in production; SQLite for local use and tests (the suite also passes on MySQL 8.4)
- Blade, plain CSS and a little vanilla JavaScript. No Node and no build step, so it runs on ordinary cPanel hosting.
- Chart.js 4 from jsDelivr for the dashboard charts

## Run it locally

```bash
composer install
cp .env.example .env
php artisan key:generate
touch database/database.sqlite
php artisan migrate --seed
php artisan serve
```

Open http://localhost:8000. The demo accounts all use the password `password`:

| Email | Sees |
|---|---|
| owner@example.test | Everything |
| coordinator@example.test | Orders and tasks, no prices or finance |
| florist@example.test | Florist tasks only |
| installer@example.test | Installation tasks only |

The seeder writes twelve months of invented orders, invoices, payments and expenses around today's date. Names, phone numbers, suppliers and the company TRN are made up.

To use MySQL instead, set `DB_CONNECTION=mysql` and the `DB_*` values in `.env`, then run the same migrate command.

## Settings

Besides the standard Laravel keys, `.env` takes:

| Key | Meaning |
|---|---|
| `LEDGER_COMPANY_NAME`, `LEDGER_COMPANY_ADDRESS`, `LEDGER_COMPANY_TRN` | Printed on invoices |
| `LEDGER_VAT_RATE` | Standard VAT rate in percent, `5.00` in the UAE |
| `LEDGER_INVOICE_PREFIX` | Invoice number prefix, `INV` by default |
| `LEDGER_PAYMENT_TERMS_DAYS` | Default days between issue and due date |

## Tests

```bash
php artisan test
```

41 tests. They cover the money helper, VAT and discount maths, invoice numbering, partial payments, overpayment, duplicate submissions, reversals, voiding, task creation from services, every role boundary (by requesting the URL directly), the event profit example from the brief, the dashboard figures, and a run of the full demo seeder followed by a request to every page.

## Deploying to cPanel

1. Upload the project above `public_html` and point the domain's document root at `public/`.
2. Create a MySQL database and user in cPanel, put them in `.env`, and set `APP_ENV=production` and `APP_DEBUG=false`.
3. Run `php artisan migrate --force` and `php artisan optimize` from cPanel's Terminal.
4. Create the first owner account with `php artisan ledger:owner you@company.ae "Your Name"`. Do not run the demo seeder in production.

## Not included in this sample

These were in the brief and would come next: reusable and consumable inventory with double-booking checks, suppliers and payables, credit notes, receipt uploads, multi-day wedding schedules, Telegram notifications, one-click SQL backup and restore, an Arabic interface.

## Layout

```
app/Actions        one class per business operation (CreateOrder, IssueInvoice, RecordPayment, ...)
app/Reports        dashboard figures and event profit
app/Support        Money
app/Policies       who can see and change orders and tasks
config/ledger.php  VAT rate, invoice prefix, company details
```
