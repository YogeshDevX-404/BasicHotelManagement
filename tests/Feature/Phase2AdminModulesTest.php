<?php

namespace Tests\Feature;

use App\Models\Country;
use App\Models\Currency;
use App\Models\Role;
use App\Models\Tax;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class Phase2AdminModulesTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_crud_users_roles_master_data_taxes_and_settings(): void
    {
        $this->seed(DatabaseSeeder::class);
        $admin = User::where('email', 'admin@grandstayhms.local')->firstOrFail();
        $this->actingAs($admin);

        // Dashboard loads with KPIs
        $this->get('/dashboard')->assertOk()->assertSee('Total Rooms');

        // User CRUD
        $role = Role::where('slug', 'receptionist')->firstOrFail();
        $this->post('/users', [
            'name' => 'Test Clerk',
            'email' => 'clerk@grandstayhms.local',
            'password' => 'SecurePass@123',
            'password_confirmation' => 'SecurePass@123',
            'role_id' => $role->id,
        ])->assertRedirect();

        $created = User::where('email', 'clerk@grandstayhms.local')->firstOrFail();
        $this->put("/users/{$created->id}", [
            'name' => 'Test Clerk Updated',
            'email' => 'clerk@grandstayhms.local',
            'role_id' => $role->id,
            'is_active' => 1,
        ])->assertRedirect();
        $this->assertDatabaseHas('users', ['id' => $created->id, 'name' => 'Test Clerk Updated']);

        // Master Data CRUD
        $this->post('/master-data/countries', ['name' => 'Japan', 'iso_code' => 'JP', 'phone_code' => '+81'])->assertRedirect();
        $country = Country::where('iso_code', 'JP')->firstOrFail();
        $this->put("/master-data/countries/{$country->id}", ['name' => 'Japan Updated', 'iso_code' => 'JP', 'phone_code' => '+81', 'is_active' => 1])->assertRedirect();
        $this->delete("/master-data/countries/{$country->id}")->assertRedirect();

        // Tax CRUD
        $this->post('/taxes', ['name' => 'Luxury Tax', 'code' => 'LUX_5', 'tax_type' => 'other', 'rate' => 5.00])->assertRedirect();
        $tax = Tax::where('code', 'LUX_5')->firstOrFail();
        $this->put("/taxes/{$tax->id}", ['name' => 'Luxury Tax Updated', 'code' => 'LUX_5', 'tax_type' => 'other', 'rate' => 7.50, 'is_active' => 1])->assertRedirect();
        $this->assertDatabaseHas('taxes', ['id' => $tax->id, 'rate' => 7.50]);

        // Settings update
        $currency = Currency::firstOrFail();
        $this->put('/settings', [
            'name' => 'GrandStay Palace',
            'currency_id' => $currency->id,
            'date_format' => 'd M Y',
            'time_format' => 'h:i A',
            'invoice_prefix' => 'INV-',
            'receipt_prefix' => 'RCPT-',
            'booking_prefix' => 'BK-',
            'tax_enabled' => 1,
            'default_gst_mode' => 'intra_state',
            'check_in_time' => '14:00',
            'check_out_time' => '11:00',
        ])->assertRedirect();
        $this->assertDatabaseHas('hotels', ['name' => 'GrandStay Palace']);
    }

    public function test_rbac_blocks_receptionist_from_admin_modules(): void
    {
        $this->seed(DatabaseSeeder::class);
        $receptionist = User::where('email', 'reception@grandstayhms.local')->firstOrFail();
        $this->actingAs($receptionist);

        $this->get('/dashboard')->assertOk();
        $this->get('/users')->assertForbidden();
        $this->get('/settings')->assertForbidden();
        $this->get('/taxes')->assertForbidden();
        $this->get('/master-data')->assertForbidden();
    }
}
