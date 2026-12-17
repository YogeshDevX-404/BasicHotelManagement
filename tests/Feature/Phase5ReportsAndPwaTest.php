<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Customer;
use App\Models\Payment;
use App\Models\PaymentMethod;
use App\Models\Room;
use App\Models\User;
use App\Services\BookingService;
use App\Services\PaymentService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class Phase5ReportsAndPwaTest extends TestCase
{
    use RefreshDatabase;

    public function test_all_reports_gst_reports_exports_and_print_views_work_with_real_data(): void
    {
        $this->seed(DatabaseSeeder::class);
        $admin = User::where('email', 'admin@grandstayhms.local')->firstOrFail();
        $this->actingAs($admin);

        $customer = Customer::firstOrFail();
        $room = Room::where('room_number', '102')->firstOrFail();
        $method = PaymentMethod::firstOrFail();

        $from = now()->toDateString();
        $to = now()->addDays(2)->toDateString();

        /** @var Booking $booking */
        $booking = app(BookingService::class)->createBooking([
            'customer_id' => $customer->id,
            'room_ids' => [$room->id],
            'check_in_date' => $from,
            'check_out_date' => $to,
            'adults' => 2,
            'gst_type' => 'intra_state',
            'status' => 'confirmed',
        ], $admin);

        /** @var Payment $payment */
        $payment = app(PaymentService::class)->recordPayment([
            'booking_id' => $booking->id,
            'payment_method_id' => $method->id,
            'payment_type' => 'partial',
            'amount' => 1000.00,
            'reference_number' => 'UTR-RPT-100',
        ], $admin);

        $reportTypes = [
            'daily_revenue',
            'monthly_revenue',
            'sales',
            'occupancy',
            'bookings',
            'customers',
            'payments',
            'pending_payments',
            'inventory',
        ];

        foreach ($reportTypes as $type) {
            $this->get("/reports?type={$type}&from_date={$from}&to_date={$to}")
                ->assertOk();

            $this->get("/reports/pdf?type={$type}&from_date={$from}&to_date={$to}")
                ->assertOk()
                ->assertHeader('content-type', 'application/pdf');

            $this->get("/reports/excel?type={$type}&from_date={$from}&to_date={$to}")
                ->assertOk();
        }

        // GST Reports + Filters + PDF/Excel Exports
        $this->get("/gst-reports?from_date={$from}&to_date={$to}&gst_type=intra_state")
            ->assertOk()
            ->assertSee($booking->booking_number);

        $this->get("/gst-reports/pdf?from_date={$from}&to_date={$to}&gst_type=intra_state")
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf');

        $this->get("/gst-reports/excel?from_date={$from}&to_date={$to}&gst_type=intra_state")
            ->assertOk();

        // Print-friendly Invoice & Receipt
        $this->get("/bookings/{$booking->id}/invoice-print")
            ->assertOk()
            ->assertSee('window.print()')
            ->assertSee($booking->booking_number);

        $this->get("/payments/{$payment->id}/receipt-print")
            ->assertOk()
            ->assertSee('window.print()')
            ->assertSee($payment->receipt_number);
    }

    public function test_reports_and_gst_authorization_by_role(): void
    {
        $this->seed(DatabaseSeeder::class);

        $receptionist = User::where('email', 'reception@grandstayhms.local')->firstOrFail();
        $this->actingAs($receptionist);
        $this->get('/reports')->assertForbidden();
        $this->get('/reports/pdf')->assertForbidden();
        $this->get('/reports/excel')->assertForbidden();
        $this->get('/gst-reports')->assertForbidden();
        $this->get('/gst-reports/pdf')->assertForbidden();
        $this->get('/gst-reports/excel')->assertForbidden();

        $inventoryStaff = User::where('email', 'inventory@grandstayhms.local')->firstOrFail();
        $this->actingAs($inventoryStaff);
        $this->get('/reports?type=inventory')->assertOk();
        $this->get('/gst-reports')->assertForbidden();

        $accountant = User::where('email', 'accounts@grandstayhms.local')->firstOrFail();
        $this->actingAs($accountant);
        $this->get('/reports?type=daily_revenue')->assertOk();
        $this->get('/gst-reports')->assertOk();
    }

    public function test_pwa_manifest_service_worker_and_icons_exist(): void
    {
        $manifestPath = public_path('manifest.json');
        $this->assertFileExists($manifestPath);

        $manifest = json_decode(file_get_contents($manifestPath), true);
        $this->assertIsArray($manifest);
        $this->assertSame('/dashboard', $manifest['id']);
        $this->assertSame('/dashboard', $manifest['start_url']);
        $this->assertSame('standalone', $manifest['display']);
        $this->assertLessThanOrEqual(12, strlen($manifest['short_name']));

        $this->assertFileExists(public_path('sw.js'));
        $this->assertFileExists(public_path('offline.html'));
        $this->assertFileExists(public_path('apple-touch-icon.png'));
        $this->assertFileExists(public_path('icons/pwa-192x192.png'));
        $this->assertFileExists(public_path('icons/pwa-512x512.png'));
        $this->assertFileExists(public_path('icons/pwa-maskable-512x512.png'));
    }
}
