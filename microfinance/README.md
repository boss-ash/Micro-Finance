# Unified Micro-Finance Ledger with Automated Debt and Collection Monitoring

PHP + MySQL (mysqli) app: single ledger view, automated debt monitoring, and collection monitoring.

## Setup

1. **Database**: Run `database.sql` in phpMyAdmin (creates `microfinance_db`, tables: clients, loans, payments, users).

2. **Default admin user**: Open once in browser:
   ```
   http://localhost/microfinance/setup_admin.php
   ```
   This creates user **admin** with password **admin123**. Then delete or restrict access to `setup_admin.php`.

3. **Login**: Go to `login.php` (or any page — you'll be redirected). Use admin / admin123.

## Features

- **Unified Ledger** – Single chronological view of all disbursements and collections (debit/credit).
- **Automated Debt Monitoring** – Overdue loans (past due date), due soon (next 7 days), total active debt.
- **Automated Collection Monitoring** – Collection efficiency (rate), collected today/week/month, overdue-for-collection list, recent collections.
- **Dashboard** – Totals (clients, active loans, total collections), overdue/due-soon alerts, quick links to Ledger and Monitoring.
- **Clients** – Add, edit, archive/restore; structured address; ID images; search.
- **Loans** – Create loan (client, principal, interest %, term); due date set automatically; list with status and due date; **View** opens loan detail.
- **Loan detail** – Loan info, due date, payment history, **Mark as defaulted**.
- **Payments** – Post payment (OLRT); balance updates in real time; recent payments list.
- **Reports** – Income, outstanding, interest; loans by status; recent collections.
- **Auth** – Login, 2FA (TOTP), session, logout.

## Security

- Prepared statements used for all user input (clients, payments, login).
- Passwords stored with `password_hash()` (PHP).

## Tech

- PHP (plain), MySQL/MariaDB (mysqli), Bootstrap 5.3, Bootstrap Icons.
