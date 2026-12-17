<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Customer;
use App\Models\Hotel;
use App\Models\HotelSetting;
use App\Models\Permission;
use App\Models\Role;
use App\Models\Room;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class Phase1AuthAndSchemaTest extends TestCase
{
    use RefreshDatabase;

    public function test_all_required_tables_exist_after_migration(): void
    {
        $expectedTables = [
            'roles', 'permissions', 'users', 'role_user', 'permission_role',
            'countries', 'states', 'cities', 'currencies', 'payment_methods',
            'hotels', 'hotel_settings', 'taxes', 'room_categories', 'room_amenities',
            'rooms', 'amenity_room', 'customers', 'bookings', 'booking_rooms',
            'booking_guests', 'booking_taxes', 'invoices', 'invoice_items',
            'payments', 'refunds', 'activity_logs', 'inventory_categories',
            'suppliers', 'inventory_items', 'purchases', 'purchase_items', 'stock_movements',
        ];

        foreach ($expectedTables as $table) {
            $this->assertTrue(Schema::hasTable($table), "Missing table: {$table}");
        }
    }

    public function test_seeder_creates_admin_user_roles_permissions_and_relationships(): void
    {
        $this->seed(DatabaseSeeder::class);

        $admin = User::where('email', 'admin@grandstayhms.local')->first();
        $this->assertNotNull($admin);
        $this->assertTrue($admin->hasRole('admin'));
        $this->assertTrue($admin->hasPermission('settings.manage'));
        $this->assertEquals(5, Role::count());
        $this->assertGreaterThan(15, Permission::count());

        $hotel = Hotel::with(['country', 'state', 'city', 'setting.currency'])->first();
        $this->assertNotNull($hotel?->setting?->currency);

        $room = Room::with(['category', 'amenities'])->first();
        $this->assertNotNull($room?->category);
        $this->assertGreaterThan(0, $room->amenities->count());

        $booking = Booking::with(['customer', 'bookingRooms.room', 'taxes', 'invoice.items', 'payments'])->first();
        $this->assertNotNull($booking?->customer);
        $this->assertNotNull($booking?->invoice);
    }

    public function test_admin_can_login_and_access_dashboard_and_inactive_user_is_blocked(): void
    {
        $this->seed(DatabaseSeeder::class);

        $response = $this->post('/login', [
            'email' => 'admin@grandstayhms.local',
            'password' => env('SEED_DEFAULT_PASSWORD', 'ChangeMe@123!'),
        ]);

        $response->assertRedirect('/dashboard');
        $this->get('/dashboard')->assertOk();

        $this->post('/logout')->assertRedirect('/login');

        $inactive = User::where('email', 'reception@grandstayhms.local')->first();
        $inactive->update(['is_active' => false]);

        $blocked = $this->post('/login', [
            'email' => 'reception@grandstayhms.local',
            'password' => env('SEED_DEFAULT_PASSWORD', 'ChangeMe@123!'),
        ]);

        $blocked->assertSessionHasErrors('email');
        $this->assertGuest();
    }
}
