<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Customer;
use App\Models\InventoryCategory;
use App\Models\InventoryItem;
use App\Models\Payment;
use App\Models\PaymentMethod;
use App\Models\Purchase;
use App\Models\Room;
use App\Models\StockMovement;
use App\Models\Supplier;
use App\Models\User;
use App\Services\BookingService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class Phase4InventoryAndPaymentsTest extends TestCase
{
    use RefreshDatabase;

    public function test_inventory_categories_items_suppliers_purchases_and_stock_movements(): void
    {
        $this->seed(DatabaseSeeder::class);
        $admin = User::where('email', 'admin@grandstayhms.local')->firstOrFail();
        $this->actingAs($admin);

        // Category Create & Update
        $this->post('/inventory/categories', [
            'name' => 'Laundry Supplies',
            'description' => 'Detergents and softeners',
        ])->assertRedirect();

        $category = InventoryCategory::where('name', 'Laundry Supplies')->firstOrFail();
        $this->put("/inventory/categories/{$category->id}", [
            'name' => 'Laundry & Linen Care',
            'description' => 'Updated description',
        ])->assertRedirect();
        $this->assertEquals('Laundry & Linen Care', $category->fresh()->name);

        // Item Create with Opening Stock
        $this->post('/inventory/items', [
            'inventory_category_id' => $category->id,
            'name' => 'Liquid Detergent',
            'sku' => 'LAU-DET-01',
            'unit' => 'ltr',
            'current_stock' => 5,
            'minimum_stock_level' => 10,
            'unit_cost' => 180.00,
        ])->assertRedirect();

        $item = InventoryItem::where('sku', 'LAU-DET-01')->firstOrFail();
        $this->assertTrue($item->isLowStock());
        $this->assertDatabaseHas('stock_movements', [
            'inventory_item_id' => $item->id,
            'movement_type' => 'adjustment_in',
            'quantity' => 5.00,
        ]);

        // Category cannot be deleted while it has items
        $this->delete("/inventory/categories/{$category->id}")->assertSessionHasErrors('error');

        // Item Update
        $this->put("/inventory/items/{$item->id}", [
            'inventory_category_id' => $category->id,
            'name' => 'Liquid Detergent Pro',
            'sku' => 'LAU-DET-01',
            'unit' => 'ltr',
            'minimum_stock_level' => 10,
            'unit_cost' => 195.00,
            'is_active' => 1,
        ])->assertRedirect();
        $this->assertEquals('Liquid Detergent Pro', $item->fresh()->name);

        // Supplier Create & Update
        $this->post('/inventory/suppliers', [
            'name' => 'CleanCo Distributors',
            'contact_person' => 'Rohan Shah',
            'phone' => '9876543210',
            'email' => 'sales@cleanco.test',
            'gstin' => '27AABCC1234F1Z5',
        ])->assertRedirect();

        $supplier = Supplier::where('name', 'CleanCo Distributors')->firstOrFail();
        $this->put("/inventory/suppliers/{$supplier->id}", [
            'name' => 'CleanCo Distributors Pvt Ltd',
            'contact_person' => 'Rohan Shah',
            'is_active' => 1,
        ])->assertRedirect();

        // Multi-item Purchase (Stock In)
        $existingItem = InventoryItem::where('id', '!=', $item->id)->firstOrFail();
        $this->post('/inventory/purchases', [
            'supplier_id' => $supplier->id,
            'purchase_date' => now()->toDateString(),
            'notes' => 'Monthly replenishment',
            'items' => [
                ['inventory_item_id' => $item->id, 'quantity' => 20, 'unit_cost' => 200.00],
                ['inventory_item_id' => $existingItem->id, 'quantity' => 10, 'unit_cost' => 50.00],
            ],
        ])->assertRedirect();

        $purchase = Purchase::where('supplier_id', $supplier->id)->firstOrFail();
        $this->assertEquals(4500.00, (float) $purchase->total_amount);
        $this->assertEquals(25.00, (float) $item->fresh()->current_stock);
        $this->assertEquals(200.00, (float) $item->fresh()->unit_cost);
        $this->assertFalse($item->fresh()->isLowStock());

        // Supplier with purchases cannot be deleted
        $this->delete("/inventory/suppliers/{$supplier->id}")->assertSessionHasErrors('error');

        // Stock Consumption & Adjustment Out/In
        $this->post("/inventory/items/{$item->id}/adjust", [
            'movement_type' => 'consumption',
            'quantity' => 8,
            'notes' => 'Housekeeping laundry run',
        ])->assertRedirect();
        $this->assertEquals(17.00, (float) $item->fresh()->current_stock);

        // Reject excessive Stock Out
        $this->post("/inventory/items/{$item->id}/adjust", [
            'movement_type' => 'adjustment_out',
            'quantity' => 50,
            'notes' => 'Invalid deduction',
        ])->assertSessionHasErrors('quantity');

        // Views render cleanly
        $this->get('/inventory')->assertOk()->assertSee('Liquid Detergent Pro');
        $this->get('/inventory/purchases')->assertOk()->assertSee($purchase->purchase_number);
        $this->get('/inventory/suppliers')->assertOk()->assertSee('CleanCo Distributors Pvt Ltd');
        $this->get('/inventory/movements?movement_type=consumption')->assertOk()->assertSee('Housekeeping laundry run');
        $this->assertGreaterThan(0, StockMovement::where('inventory_item_id', $item->id)->count());
    }

    public function test_partial_payments_pending_balances_refunds_receipts_and_invoices(): void
    {
        $this->seed(DatabaseSeeder::class);
        $admin = User::where('email', 'admin@grandstayhms.local')->firstOrFail();
        $this->actingAs($admin);

        $customer = Customer::firstOrFail();
        $room = Room::where('room_number', '102')->firstOrFail();
        $method = PaymentMethod::firstOrFail();

        /** @var Booking $booking */
        $booking = app(BookingService::class)->createBooking([
            'customer_id' => $customer->id,
            'room_ids' => [$room->id],
            'check_in_date' => now()->addDays(5)->toDateString(),
            'check_out_date' => now()->addDays(7)->toDateString(),
            'adults' => 2,
            'gst_type' => 'intra_state',
            'status' => 'confirmed',
        ], $admin);

        $this->assertEquals('unpaid', $booking->invoice->status);
        $total = (float) $booking->total_amount;
        $firstInstallment = round($total / 2, 2);
        $remaining = round($total - $firstInstallment, 2);

        // Partial Payment
        $this->post('/payments', [
            'booking_id' => $booking->id,
            'payment_method_id' => $method->id,
            'payment_type' => 'partial',
            'amount' => $firstInstallment,
            'reference_number' => 'UTR-PART-001',
        ])->assertRedirect();

        $booking->refresh();
        $this->assertEquals($firstInstallment, (float) $booking->paid_amount);
        $this->assertEquals($remaining, (float) $booking->balance_amount);
        $this->assertEquals('partial', $booking->invoice->fresh()->status);

        // Overpayment rejected
        $this->post('/payments', [
            'booking_id' => $booking->id,
            'payment_method_id' => $method->id,
            'payment_type' => 'final',
            'amount' => $remaining + 500,
        ])->assertSessionHasErrors('amount');

        // Final Settlement
        $this->post('/payments', [
            'booking_id' => $booking->id,
            'payment_method_id' => $method->id,
            'payment_type' => 'final',
            'amount' => $remaining,
            'reference_number' => 'UTR-FINAL-002',
        ])->assertRedirect();

        $booking->refresh();
        $this->assertEquals(0.00, (float) $booking->balance_amount);
        $this->assertEquals('paid', $booking->invoice->fresh()->status);

        // Refund partial amount on first payment
        $firstPayment = Payment::where('booking_id', $booking->id)->orderBy('id')->firstOrFail();
        $this->post("/payments/{$firstPayment->id}/refund", [
            'amount' => 100.00,
            'reason' => 'Complimentary discount adjustment',
        ])->assertRedirect();

        $booking->refresh();
        $this->assertEquals(100.00, (float) $booking->balance_amount);
        $this->assertEquals('partial', $booking->invoice->fresh()->status);

        // Over-refund rejected
        $this->post("/payments/{$firstPayment->id}/refund", [
            'amount' => $firstInstallment,
            'reason' => 'Exceeds refundable',
        ])->assertSessionHasErrors('amount');

        // Payments dashboard, Receipt PDF, and Invoice PDF
        $this->get('/payments')->assertOk()->assertSee($firstPayment->receipt_number);
        $this->get("/payments/{$firstPayment->id}/receipt-pdf")
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf');
        $this->get("/bookings/{$booking->id}/invoice-pdf")
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf');
    }
}
