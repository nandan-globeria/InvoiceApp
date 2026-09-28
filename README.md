# Invoice Management System — Admin Dashboard

PHP + MySQL invoice/GST management system. No framework, no Composer
dependencies (see the PDF note below for the one exception).

## Status: all modules built and tested

Every module was actually run end-to-end against a live MySQL-compatible
database during development — not just written and assumed correct — using
curl scripts that log in, submit real forms, and check both the HTTP
responses and the resulting database rows. Real bugs were caught and fixed
this way (see "Bugs found during testing" below); this isn't a description
of intended behavior, it's what was verified.

- **Auth & security**: session auth, bcrypt hashing, brute-force lockout
  (5 attempts / 15 min), CSRF on every mutating request, 3-tier role
  permission matrix (`super_admin` / `admin` / `accountant`).
- **Items**: CRUD, unique item-code enforcement, active/inactive filter,
  FULLTEXT-backed `/api/items/search` autocomplete with a LIKE fallback for
  short queries.
- **Customers**: CRUD, state/state-code capture via a proper Indian-states
  dropdown (this is what drives GST calculation), search/autocomplete.
- **GST Rates**: add new rates, activate/deactivate; a rate's percentage is
  locked after creation since items reference it by id.
- **Company Settings**: full company/bank/UPI details, invoice number
  prefix, default terms, and a validated logo upload (MIME-checked,
  size-capped, random filename, stored under `public/assets/uploads/logos`).
- **Invoices**: dynamic line-item rows with live autocomplete, a live
  totals preview (AJAX, same calculation engine the server uses
  authoritatively), Save as Draft / Issue, draft-only editing, race-safe
  invoice numbering per financial year, cancel (restricted to `admin`/
  `super_admin` — accountants can create and manage day-to-day but can't
  unilaterally cancel an issued invoice), duplicate.
- **Payments**: record against an invoice inside a transaction, automatic
  status transition issued → partially_paid → paid based on amount vs
  grand total, overpayment rejected, automatic Overdue detection by
  due date.
- **A4 print/PDF view**: dedicated print-ready template, correctly shows
  CGST+SGST columns for intra-state invoices and IGST for inter-state
  ones, multi-page safe (`page-break-inside: avoid` on rows).
- **Users**: Super Admin only — create admin users, change role/active
  status, reset password, self-demote/self-disable blocked.
- **Dashboard**: real stats queries (total/today's invoices, monthly
  sales, monthly GST, paid/outstanding, overdue count, recent invoices).

### PDF generation — one honest limitation

The plan was Dompdf for a true server-generated PDF. **This sandbox has no
access to Packagist/Composer's package repository** (only a fixed allowlist
of domains, which doesn't include it), so I could not actually install and
verify Dompdf here — and I did not want to hand you an untested dependency
wire-up and call it done. Instead, "Download PDF" and "Print" both open a
dedicated print-ready A4 template (`app/views/invoices/print.php`, the
`/invoices/{id}/pdf` route) styled specifically for print, with
`window.print()` auto-triggered by the "Print" button. Using the browser's
own "Save as PDF" print destination produces the actual PDF today.

To get a true server-generated PDF: `composer require dompdf/dompdf` in
your real dev environment (where Packagist is reachable), then in
`InvoiceController::pdf()` swap the `require __DIR__ . '/../views/invoices/print.php'`
call for rendering that same template's HTML through Dompdf and streaming
the PDF bytes instead. The print template was written to need no changes
for this — it's already what that PDF would be built from.

## Bugs found during testing (fixed, but worth knowing about)

1. **`config.php` fatal on second load** — it declared top-level functions
   but multiple classes did `require` on it independently; second load in
   the same request hit "cannot redeclare function". Fixed by centralizing
   config loading in `App\Config::get()`, which caches the array.
2. **`require_once` return-value trap** — that fix exposed a subtler bug:
   `require_once` only returns a file's actual return value on the *first*
   include per request; every later call gets `true`. Several classes were
   silently getting `true` instead of the config array. Same fix covers it.
3. **PHP/MySQL timezone mismatch** — PHP was set to `Asia/Kolkata`, MySQL's
   session defaulted to the system's `UTC`. Comparing a PHP timestamp
   against a MySQL `DATETIME` string (account lockout expiry) silently gave
   the wrong answer — a correct password worked *during* an active lockout.
   Fixed by forcing the MySQL session to UTC (`Database.php`) and PHP's
   default timezone to UTC (`public/index.php`), with `App\Support\Dates`
   for local-time display only. This would otherwise have broken invoice
   Overdue detection too.
4. **`is_active` ambiguous column** — both `items` and `gst_rates` have
   that column; unqualified in a JOIN, MySQL rejected the query.
5. **Systemic: reused named PDO parameters** — with
   `PDO::ATTR_EMULATE_PREPARES => false` (kept deliberately, for real
   server-side prepared statements), MySQL's native driver rejects reusing
   the same named parameter twice in one query. This silently broke every
   multi-field `LIKE :q OR ... LIKE :q` search query and both `create()`
   methods that used `:uid` for both `created_by` and `updated_by`. Audited
   every SQL statement in the codebase for this pattern and fixed each one.

## Local setup

1. Create a database and user:
   ```sql
   CREATE DATABASE invoice_app CHARACTER SET utf8mb4;
   CREATE USER 'invoice_app'@'localhost' IDENTIFIED BY 'your_password_here';
   GRANT ALL ON invoice_app.* TO 'invoice_app'@'localhost';
   ```
2. Run the migration: `mysql -u root invoice_app < migrations/001_initial_schema.sql`
3. Copy `config/.env.example` to `config/.env` and fill in your real DB
   credentials. **`config/.env` must never be committed or web-accessible**
   — in production, only `public/` should be inside your web server's
   document root; `config/`, `app/`, `migrations/`, `storage/` should not be.
4. Create the first Super Admin: `php bin/create_admin.php "Your Name" you@example.com`
   (prompts for a password interactively; input is not echoed).
5. Point your web server's document root at `public/`, or for local testing:
   `php -S localhost:8000 -t public`
6. Visit `/login`. Then go to **Settings** first and set your company's
   state — this is what every invoice's CGST/SGST-vs-IGST split is computed
   against.

## Folder structure

```
public/            Web root — index.php front controller + assets only
app/
  Controllers/     Auth, Dashboard, Item, Customer, GstRate, Invoice,
                   Payment, Settings, User
  Services/        InvoiceCalculator, InvoiceNumberGenerator, AuditLogger
  Models/          Item, Customer, Invoice, Payment, User, CompanySettings
  Middleware/      Session, Auth, Csrf, Permission
  Support/         Dates (UTC storage -> display timezone), IndianStates
  views/           Plain PHP templates, one folder per module
  Database.php     PDO singleton, forces UTC session
  Router.php       Minimal front-controller router
  Config.php       Loads + caches config.php (see bug #1/#2 above)
  autoload.php     No-Composer PSR-4-style autoloader
config/            config.php + .env.example (copy to .env)
migrations/        001_initial_schema.sql
bin/               create_admin.php
storage/           Reserved for future use (PDF temp files etc.)
```

## Notable implementation decisions

- **All money math happens server-side, once**, in `InvoiceCalculator`.
  The browser's live preview is never trusted — every save/issue
  recomputes totals from raw line inputs inside a DB transaction.
- **GST rate, item code, name, HSN, and unit are never trusted from the
  client** on invoice save — they're re-derived server-side from the
  `items` table by `item_id`. Only `rate` (legitimate per-invoice price
  override), `quantity`, and `discount_amount` come from the submitted
  form. This stops a tampered request from e.g. submitting `gst_rate=0`
  to evade tax on a line item.
- **`invoice_items` snapshots item data** at add time rather than live-
  joining `items` — editing a master item later never changes historical
  invoices.
- **Invoice numbering is race-safe**: `invoice_sequences` rows are locked
  with `SELECT ... FOR UPDATE` inside the same transaction as invoice
  creation/issuance.
- **All DATETIME storage/comparison is UTC** — see bug #3 above.

## What's left / possible next steps

- Wire in real Dompdf once you have Packagist access (see the PDF note
  above) for a true server-generated PDF instead of browser print-to-PDF.
- Reports module beyond the dashboard stats (the spec's "Reports"
  permission exists in the role matrix but has no dedicated screen yet).
- Pagination controls in the UI (the models support `page`/`perPage`
  already; the list views don't render page-number links yet).
- The invoice item autocomplete only searches active items by design —
  worth confirming that's the behavior you want.
