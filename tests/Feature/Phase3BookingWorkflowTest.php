<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Customer;
use App\Models\PaymentMethod;
use App\Models\Room;
use App\Models\RoomCategory;
use App\Models\User;
use App\Services\BookingService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class Phase3BookingWorkflowTest extends TestCase
{
    use RefreshDatabase;

    public function test_room_category_room_customer_and_availability_crud(): void
    {
        $this->seed(DatabaseSeeder::class);
        $admin = User::where('email', 'admin@grandstayhms.local')->firstOrFail();
        $this->actingAs($admin);

        // Create & Update Room Category
        $this->post('/rooms/categories', [
            'name' => 'Presidential Suite',
            'base_price' => 15000.00,
            'max_adults' => 4,
            'max_children' => 2,
        ])->assertRedirect();

        $cat = RoomCategory::where('name', 'Presidential Suite')->firstOrFail();
        $this->put("/rooms/categories/{$cat->id}", [
            'name' => 'Presidential Suite Updated',
            'base_price' => 16500.00,
            'max_adults' => 4,
            'max_children' => 2,
            'is_active' => 1,
        ])->assertRedirect();

        // Create Room
        $this->post('/rooms', [
            'room_category_id' => $cat->id,
            'room_number' => '401',
            'floor' => '4th Floor',
            'room_type' => 'Presidential',
            'price_per_night' => 16500.00,
            'status' => 'available',
            'is_active' => 1,
        ])->assertRedirect('/rooms');

        $room = Room::where('room_number', '401')->firstOrFail();
        $this->get('/rooms/availability')->assertOk()->assertSee('Room 401');

        // Create Customer
        $this->post('/customers', [
            'full_name' => 'Meera Nair',
            'phone' => '+91-9988776655',
            'email' => 'meera@example.com',
            'id_proof_type' => 'Passport',
            'id_proof_number' => 'P9922110',
        ])->assertRedirect();
        $customer = Customer::where('phone', '+91-9988776655')->firstOrFail();

        // Check-in / Check-out lifecycle via HTTP
        $method = PaymentMethod::firstOrFail();
        $this->post('/bookings', [
            'customer_id' => $customer->id,
            'room_ids' => [$room->id],
            'check_in_date' => now()->toDateString(),
            'check_out_date' => now()->addDays(2)->toDateString(),
            'adults' => 2,
            'children' => 0,
            'discount_amount' => 1000,
            'gst_type' => 'intra_state',
            'status' => 'confirmed',
            'advance_amount' => 5000,
            'payment_method_id' => $method->id,
        ])->assertRedirect();

        $booking = Booking::where('customer_id', $customer->id)->firstOrFail();
        $this->assertEquals(2, $booking->nights);
        $this->assertEquals(32000.00, (float) $booking->taxable_amount);
        $this->assertGreaterThan(0, (float) $booking->tax_amount);
        $this->assertEquals(5000.00, (float) $booking->paid_amount);

        // Check-in -> Room becomes occupied
        $this->post("/bookings/{$booking->id}/check-in")->assertRedirect();
        $this->assertEquals('checked_in', $booking->fresh()->status);
        $this->assertEquals('occupied', $room->fresh()->status);

        // Check-out -> Room becomes cleaning
        $this->post("/bookings/{$booking->id}/check-out")->assertRedirect();
        $this->assertEquals('checked_out', $booking->fresh()->status);
        $this->assertEquals('cleaning', $room->fresh()->status);
    }

    public function test_prevents_overlapping_bookings_and_supports_booking_update(): void
    {
        $this->seed(DatabaseSeeder::class);
        $user = User::where('email', 'reception@grandstayhms.local')->firstOrFail();
        $customer = Customer::firstOrFail();
        $room = Room::where('room_number', '102')->firstOrFail();
        $service = app(BookingService::class);

        $booking = $service->createBooking([
            'customer_id' => $customer->id,
            'room_ids' => [$room->id],
            'check_in_date' => now()->addDays(10)->toDateString(),
            'check_out_date' => now()->addDays(13)->toDateString(),
            'adults' => 2,
            'gst_type' => 'inter_state',
            'status' => 'pending',
        ], $user);

        // Update booking nights from 3 to 4
        $updated = $service->updateBooking($booking, [
            'customer_id' => $customer->id,
            'room_ids' => [$room->id],
            'check_in_date' => now()->addDays(10)->toDateString(),
            'check_out_date' => now()->addDays(14)->toDateString(),
            'adults' => 2,
            'gst_type' => 'inter_state',
        ], $user);
        $this->assertEquals(4, $updated->nights);

        // Overlapping reservation attempt must throw ValidationException
        $this->expectException(ValidationException::class);
        $service->createBooking([
            'customer_id' => $customer->id,
            'room_ids' => [$room->id],
            'check_in_date' => now()->addDays(12)->toDateString(),
            'check_out_date' => now()->addDays(15)->toDateString(),
            'adults' => 1,
            'gst_type' => 'inter_state',
        ], $user);
    }
}
