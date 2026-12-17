# Simple Hotel Management System (GrandStay HMS)

A production-ready Hotel Management System MVP built with **PHP 8.3+**, **Laravel 12**, **PostgreSQL 16+**, **Eloquent ORM**, **Blade Templates**, **Bootstrap 5**, **Chart.js**, **Laravel DomPDF**, **Laravel Excel**, and **Progressive Web App (PWA)** support.

---

## 1. Final Project Structure

```text
hotel-management-laravel/
├── app/
│   ├── Exports/
│   │   └── GenericArrayExport.php
│   ├── Http/
│   │   ├── Controllers/
│   │   │   ├── AuthController.php
│   │   │   ├── BookingController.php
│   │   │   ├── CustomerController.php
│   │   │   ├── DashboardController.php
│   │   │   ├── GstReportController.php
│   │   │   ├── InventoryController.php
│   │   │   ├── MasterDataController.php
│   │   │   ├── PaymentController.php
│   │   │   ├── ReportController.php
│   │   │   ├── RoomController.php
│   │   │   ├── SettingController.php
│   │   │   ├── TaxController.php
│   │   │   └── UserManagementController.php
│   │   ├── Middleware/
│   │   │   ├── CheckPermission.php
│   │   │   ├── CheckRole.php
│   │   │   └── EnsureUserIsActive.php
│   │   └── Requests/
│   │       ├── StoreBookingRequest.php
│   │       ├── StoreCustomerRequest.php
│   │       ├── StorePaymentRequest.php
│   │       └── StoreRoomRequest.php
│   ├── Models/ (30 Eloquent Models)
│   ├── Providers/AppServiceProvider.php
│   └── Services/
│       ├── ActivityLogger.php
│       ├── BookingService.php
│       ├── InventoryService.php
│       ├── PaymentService.php
│       └── TaxService.php
├── bootstrap/
│   ├── app.php
│   └── providers.php
├── config/
│   ├── app.php, auth.php, cache.php, database.php, dompdf.php, excel.php,
│   │   filesystems.php, mail.php, queue.php, session.php, view.php
├── database/
│   ├── migrations/ (6 Normalized PostgreSQL Migrations — 40 tables total)
│   └── seeders/
│       ├── DatabaseSeeder.php
│       ├── RbacSeeder.php
│       ├── MasterDataSeeder.php
│       └── HotelDataSeeder.php
├── public/
│   ├── css/app.css
│   ├── icons/ (pwa-192x192.png, pwa-512x512.png, pwa-maskable-512x512.png)
│   ├── apple-touch-icon.png
│   ├── index.php
│   ├── manifest.json
│   ├── offline.html
│   └── sw.js
├── resources/views/
│   ├── auth/ (login, forgot-password, reset-password)
│   ├── bookings/ (index, create, show, edit)
│   ├── customers/ (index, create, show, edit)
│   ├── dashboard/ (index)
│   ├── inventory/ (index, purchases, suppliers, movements)
│   ├── invoices/ (pdf, print)
│   ├── layouts/ (app, guest)
│   ├── master-data/ (index)
│   ├── payments/ (index, receipt_pdf, receipt_print)
│   ├── reports/ (index, pdf, gst, gst_pdf)
│   ├── rooms/ (index, availability, categories, create, edit, show)
│   ├── settings/ (index)
│   ├── taxes/ (index)
│   └── users/ (index)
├── routes/
│   ├── console.php
│   └── web.php
├── storage/ (app/public, framework, logs)
├── tests/Feature/
│   ├── Phase1AuthAndSchemaTest.php
│   ├── Phase2AdminModulesTest.php
│   ├── Phase3BookingWorkflowTest.php
│   ├── Phase4InventoryAndPaymentsTest.php
│   └── Phase5ReportsAndPwaTest.php
├── .env.example
├── artisan
├── composer.json
└── phpunit.xml
```

---

## 2. Requirements & Installation Instructions

### Prerequisites
- PHP **8.3+** with extensions: `pdo_pgsql`, `pgsql`, `mbstring`, `xml`, `bcmath`, `gd`, `zip`, `curl`, `fileinfo`
- Composer **2.x**
- PostgreSQL **16+**

### Installation
```bash
cd hotel-management-laravel
composer install
cp .env.example .env
php artisan key:generate
php artisan storage:link
```

---

## 3. PostgreSQL Setup Instructions

Create the database and role in PostgreSQL 16+:

```bash
psql -U postgres
```

```sql
CREATE USER hms_user WITH PASSWORD 'your_strong_password';
CREATE DATABASE hotel_management OWNER hms_user;
GRANT ALL PRIVILEGES ON DATABASE hotel_management TO hms_user;
\c hotel_management
GRANT ALL ON SCHEMA public TO hms_user;
```

*(If running locally with the default `postgres` superuser, update `DB_USERNAME` and `DB_PASSWORD` accordingly.)*

---

## 4. `.env` Configuration Example

```dotenv
APP_NAME="GrandStay HMS"
APP_ENV=local
APP_KEY=base64:GENERATED_BY_ARTISAN_KEY_GENERATE
APP_DEBUG=true
APP_URL=http://127.0.0.1:8000

APP_LOCALE=en
APP_FALLBACK_LOCALE=en
APP_FAKER_LOCALE=en_US

BCRYPT_ROUNDS=12

LOG_CHANNEL=stack
LOG_STACK=single
LOG_LEVEL=debug

DB_CONNECTION=pgsql
DB_HOST=127.0.0.1
DB_PORT=5432
DB_DATABASE=hotel_management
DB_USERNAME=postgres
DB_PASSWORD=your_strong_password

SESSION_DRIVER=database
SESSION_LIFETIME=120
SESSION_ENCRYPT=false
SESSION_PATH=/
SESSION_DOMAIN=null

CACHE_STORE=database
QUEUE_CONNECTION=database
FILESYSTEM_DISK=public

MAIL_MAILER=log
MAIL_FROM_ADDRESS="noreply@grandstayhms.local"
MAIL_FROM_NAME="${APP_NAME}"

# Optional override for seeded demo staff accounts (defaults to ChangeMe@123!)
SEED_DEFAULT_PASSWORD=ChangeMe@123!
```

---

## 5. Migration & Seeding Commands

Run all 6 normalized PostgreSQL migrations and seed RBAC roles, permissions, master data, GST rules, rooms, customers, sample bookings, and inventory:

```bash
php artisan migrate --seed
```

To reset and re-seed from scratch in local development:

```bash
php artisan migrate:fresh --seed
```

Start the local server:

```bash
php artisan serve
```

Visit `http://127.0.0.1:8000`.

---

## 6. Local Development Login Credentials

All seeded accounts read `SEED_DEFAULT_PASSWORD` from `.env` (default: `ChangeMe@123!`):

| Role | Email | Password |
|---|---|---|
| **Admin** | `admin@grandstayhms.local` | `ChangeMe@123!` |
| **Manager** | `manager@grandstayhms.local` | `ChangeMe@123!` |
| **Receptionist** | `reception@grandstayhms.local` | `ChangeMe@123!` |
| **Accountant** | `accounts@grandstayhms.local` | `ChangeMe@123!` |
| **Inventory Staff** | `inventory@grandstayhms.local` | `ChangeMe@123!` |

*(Change passwords immediately before deploying outside local development.)*

---

## 7. Automated Testing

Run the full PHPUnit feature suite (all 5 phases) against PostgreSQL:

```bash
php artisan test
```

Individual suites:
- `php artisan test tests/Feature/Phase1AuthAndSchemaTest.php`
- `php artisan test tests/Feature/Phase2AdminModulesTest.php`
- `php artisan test tests/Feature/Phase3BookingWorkflowTest.php`
- `php artisan test tests/Feature/Phase4InventoryAndPaymentsTest.php`
- `php artisan test tests/Feature/Phase5ReportsAndPwaTest.php`
