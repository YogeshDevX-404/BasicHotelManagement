# Simple Hotel Management System (Laravel 12 + PostgreSQL 16+)

## 1. Architecture
- **Monolithic MVC + Service Layer**: Laravel 12 (PHP 8.3+) using Eloquent ORM, Form Requests, Middleware RBAC, Service classes (`BookingService`, `TaxService`, `PaymentService`, `InventoryService`), Blade Templates + Bootstrap 5 + Bootstrap Icons + Chart.js.
- **Database**: PostgreSQL 16+ with `NUMERIC(12,2)` / `NUMERIC(5,2)` for all monetary and tax values, row-level locking (`SELECT ... FOR UPDATE`) inside `DB::transaction()` for double-booking prevention, immutable financial records (`payments`, `refunds`, `stock_movements`), and soft deletes on master/operational entities.
- **Exports & Documents**: `barryvdh/laravel-dompdf` for Invoices, Payment Receipts, Reports, and GST Reports; `maatwebsite/excel` for Excel `.xlsx` exports.
- **Security**: Laravel Session Auth + bcrypt/Argon2 hashing, CSRF tokens, Blade auto-escaping (`{{ }}`), RBAC (`role` & `permission` middleware), Form Request validation, validated image uploads (MIME + size + randomized storage), and zero storage of card numbers or CVVs.
- **PWA**: Web App Manifest (`manifest.json`), Service Worker (`sw.js`) caching only static assets & offline notice (`offline.html`), keeping all bookings and payments strictly online and server-validated.

## 2. Database ER Diagram (Core Relationships)
```
roles >--< permission_role >--< permissions
users >--< role_user >--< roles

countries --< states --< cities
hotels >-- currencies (via hotel_settings)

room_categories --< rooms >--< amenity_room >--< room_amenities
customers --< bookings --< booking_rooms >-- rooms
bookings --< booking_guests
bookings --< booking_taxes >-- taxes
bookings --< invoices --< invoice_items
bookings --< payments --< refunds
payments >-- payment_methods

inventory_categories --< inventory_items --< stock_movements
suppliers --< purchases --< purchase_items >-- inventory_items
```

## 3. Setup & Run Commands
```bash
cd hotel-management-laravel
composer install
cp .env.example .env
php artisan key:generate
# Configure PostgreSQL credentials in .env (DB_CONNECTION=pgsql)
php artisan migrate --seed
php artisan storage:link
php artisan serve
```
