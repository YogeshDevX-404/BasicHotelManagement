# Simple Hotel Management System (Laravel 12 + PostgreSQL 16+)

## 1. Architecture
- **Monolithic MVC + Service Layer**: Laravel 12 (PHP 8.3+) using Eloquent ORM, Form Requests, Middleware RBAC, Service classes (`BookingService`, `TaxService`, `PaymentService`), Blade Templates + Bootstrap 5 + Bootstrap Icons + Chart.js.
- **Database**: PostgreSQL 16+ with `NUMERIC(12,2)` / `NUMERIC(5,2)` for all monetary and tax values, row-level locking (`SELECT ... FOR UPDATE`) inside `DB::transaction()` for double-booking prevention, immutable financial records (`payments`, `refunds`), and soft deletes on master/operational entities.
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
bookings --< booking_cancellation_settlements --< refunds (nullable link)
```

## 2A. Cancellation Refund Settlement Convention (BUG-33)

- Cancelling a **confirmed** booking never executes a refund automatically. `BookingService::cancel()` stores a
  `booking_cancellation_settlements` row with `net_paid_amount` (payments minus existing refunds),
  `proposed_refund_amount` (entered manually by the cancelling user) and
  `retained_amount = net_paid_amount - proposed_refund_amount` (cancellation forfeiture/retention).
  If no amount is supplied on a direct request, the proposal defaults to the full net paid amount
  (nothing is refunded until accountant approval).
- The proposal starts as `pending`. Only a user holding the separate `payments.refund` permission who is **not** the
  requester may `approve` or `reject` it (`/cancellation-refunds/*`). Rejection creates no refund and keeps the audit
  trail; a rejected proposal can be resubmitted explicitly (`previous_settlement_id` links the chain).
- Approval executes the refund through `PaymentService::processRefund()`; the created `refunds` rows carry
  `booking_cancellation_settlement_id`. Historical `payments` rows are never edited or deleted. Direct refunds of a
  cancelled booking that has a settlement are blocked and must use the approval workflow.
- A cancelled booking always has `balance_amount = 0`. After approval `paid_amount` equals the amount still held
  (the retained amount, or 0 after a full refund). Retained amounts exist only on the settlement, never in `refunds`.
- Revenue basis (net): payments belonging to cancelled bookings are excluded from the dashboard revenue KPIs and the
  daily/monthly revenue reports, and refunds linked to those excluded payments are not deducted again. Partial refunds
  on active (non-cancelled) bookings remain the separate BUG-11 scope.
- Pending-booking cancellation keeps its previous behaviour (no settlement row).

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
