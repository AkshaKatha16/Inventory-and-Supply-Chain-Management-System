# Inventory and Supply Chain Management System

Laravel MVC application for CSE470, section 09. Sprint 1 covers environment setup, shared conventions, role-based layouts, login and logout, and the core database schema. Feature work starts in Sprint 2.

## Requirements

- PHP 8.3 or newer, with `curl`, `mbstring`, `openssl`, `pdo_mysql`, `tokenizer`, `xml`, `ctype`, `fileinfo`, `bcmath`, and `zip`
- Composer 2
- MySQL 8
- A modern browser

## Setup

```bash
composer install
cp .env.example .env
php artisan key:generate
```

Create a MySQL database named `inventory_scm`, then set `DB_*` in `.env`. This project expects MySQL on `127.0.0.1:3306`. The checked-in example uses user `root` and an empty password, which matches a local development server. Change those values if your MySQL account is different.

Mail stays on the `log` driver, so messages are written to `storage/logs/laravel.log`. To send real mail, set `MAIL_MAILER=smtp` and fill `MAIL_HOST`, `MAIL_PORT`, `MAIL_USERNAME`, and `MAIL_PASSWORD`.

```bash
php artisan migrate --seed
php artisan serve
```

Open `http://127.0.0.1:8000/login`. Every seeded account uses the password `password`.

| Role | Email |
| --- | --- |
| Warehouse Staff | staff@inventory.test |
| Logistics Coordinator | logistics@inventory.test |
| Supplier | supplier@inventory.test |
| Warehouse Manager | manager@inventory.test |
| Administrator | admin@inventory.test |

## MVC layout

- Models live in `app/Models`. Relationships follow the supply-chain schema.
- Controllers live in `app/Http/Controllers`. They validate through form requests and return views.
- Views live in `resources/views`. `layouts/app.blade.php` is the shared shell. Each role has its own dashboard under `resources/views/dashboards`.
- `app/Http/Middleware/EnsureUserHasRole.php` is the `role` middleware. Login and logout are supporting access, not a product feature.
- Reporting, notification, and barcode services belong in `app/Services` when those features are built. Controllers should stay thin.

## Coding conventions

- Follow PSR-12. Run `vendor/bin/pint` before sharing code.
- One migration per table. Keep foreign keys and indexes in that migration.
- Do not query the database from Blade. Pass data from the controller.
- Check roles in middleware. Do not scatter role string comparisons through views.
- Store passwords only through the `hashed` cast on `User`.
- Keep `.env` out of Git. Share settings through `.env.example`.

## Core tables

`users`, `warehouses`, `suppliers`, `categories`, `items`, `inventories`, `stock_transactions`, `barcode_labels`, `scan_logs`, `purchase_orders`, `purchase_order_items`, `supplier_catalogs`, `supplier_documents`, `vehicles`, `shipments`, `manifests`, `shipment_logs`, `workstations`, `shifts`, `workflows`, `fulfillment_tasks`, `purchase_requisitions`, `purchase_requisition_items`, `write_offs`, `attendances`, `activity_logs`, `expenses`, `broadcasts`, and `notifications`.

The SRS class diagram image was not included in the text export. These tables cover the entities named in the architecture section and features F1–F20.
