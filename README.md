# Inventory Lite SaaS — PHP & MySQL Rebuild

A complete **PHP 8 + MySQL (InnoDB)** rebuild of [Inventory Lite](https://github.com/mohit282-cpu/Inventory-Lite-SaaS-0000.git) — simple stock, POS billing, customer Udhaar khata, VAT 13% invoicing, and business accounting built for Nepal.

## Tech Stack
- **Backend:** Pure PHP 8.2+ (MVC + Service Layer, strict types, PDO prepared statements)
- **Database:** MySQL / MariaDB (InnoDB, 22 normalized tables, foreign keys, `SELECT ... FOR UPDATE` row-level locking, atomic transactions)
- **Frontend:** Responsive Tailwind CSS, Lucide Icons, Chart.js, Devanagari (`Noto Sans Devanagari`) support
- **Security:** `password_hash()` / `password_verify()`, CSRF protection on every mutation, multi-tenant `business_id` isolation, RBAC (`owner`, `admin`, `staff`, `auditor`), XSS escaping (`e()`), idempotency keys on POS checkout

## Key Features
- **Public Landing Page & Live Demo** (`/` and `/demo`)
- **Multi-Tenant Auth & Onboarding** (`/auth/signup`, `/auth/login`, `/onboarding`) with Business Switcher
- **Dashboard** with KPI cards, 7-day sales chart, low-stock alerts, recent sales, and top Udhaar debtors
- **Fast POS Terminal** (`/app/sales/new`) with barcode/SKU search, discounts, 13% VAT toggle, `Cash`, `eSewa`, `Khalti`, `Bank Transfer`, `Card`, `Partial Udhaar`, and `Full Udhaar`
- **Tax Invoices & 80mm Thermal Receipts** (`/app/invoices/{id}`) with sequential Nepal Fiscal Year numbering (`INV-83/84-0001`)
- **Udhaar Khata & FIFO Payment Collection** (`/app/credit`, `/app/customers/{id}`)
- **Inventory & Immutable Stock Movement Audit Log** (`/app/products`, `/app/categories`, `/app/stock`)
- **Suppliers & Purchases** (`/app/suppliers`, `/app/purchases`) with automatic stock-in & payable tracking
- **Expenses & Store Assets** (`/app/expenses`, `/app/assets`)
- **Audit & Compliance Center** (`/app/audit`) with Output vs Input VAT, P&L profit estimate, IRD readiness, immutable audit logs, and CSV Sales Register export
- **Bikram Sambat (B.S.) Dates & Nepal Fiscal Year** (`Shrawan 1` – `Ashadh end`) + English / Nepali (`EN` / `नेपाली`) language toggle
- **Platform Admin Console** (`/admin`) — cross-tenant oversight: plan/subscription management, tenant suspension/activation, user administration, platform audit trail, and temporary workspace impersonation with an exit banner

## Quick Start (XAMPP)
1. Start **Apache** and **MySQL** in XAMPP Control Panel.
2. Install the schema & seed the Nepal demo store:
   ```bash
   php database/install.php --fresh
   ```
3. Open in your browser:
   - **XAMPP Apache:** `http://localhost/Inventory-Lite-SaaS/`
   - **Built-in PHP server:** `php -S 127.0.0.1:8000 router.php` → `http://127.0.0.1:8000/`

## Demo Login
- **Email:** `demo@inventorylite.app`
- **Password:** `demo1234`
- (Or click **One-Click Demo Login** on `/auth/login` or `/demo`.)

## Platform Admin Login
- **Email:** `admin@inventorylite.app`
- **Password:** `admin1234`
- Open `http://localhost/Inventory-Lite-SaaS/admin/dashboard`.
- Platform admins can switch into any tenant with **Open Workspace**; an amber banner lets you exit back to the console. Platform actions are written to the platform audit trail.
- Sample tenants included for testing: `sagar@inventorylite.app`, `tara@inventorylite.app`, `bibek@inventorylite.app` (password `demo1234`).

## Existing Install Migration
If you already have a database from the previous version, run:

```bash
php database/migrate_platform_admin.php
```

This adds `users.platform_role`, creates the `subscriptions` and `platform_actions` tables, seeds the platform admin, and backfills missing subscriptions as trials. Fresh installs (`php database/install.php --fresh`) run this automatically and also seed sample tenants for platform-admin testing.
