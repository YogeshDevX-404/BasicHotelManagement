<?php

namespace Database\Seeders;

use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class RbacSeeder extends Seeder
{
    public function run(): void
    {
        $modules = [
            'dashboard' => ['dashboard.view'],
            'bookings' => ['bookings.view', 'bookings.create', 'bookings.edit', 'bookings.checkin', 'bookings.checkout', 'bookings.cancel'],
            'rooms' => ['rooms.view', 'rooms.manage'],
            'customers' => ['customers.view', 'customers.manage'],
            'inventory' => ['inventory.view', 'inventory.manage'],
            'payments' => ['payments.view', 'payments.create', 'payments.refund'],
            'reports' => ['reports.view', 'reports.gst'],
            'master_data' => ['master_data.manage'],
            'taxes' => ['taxes.manage'],
            'users' => ['users.manage', 'roles.manage'],
            'settings' => ['settings.manage'],
        ];

        $allPermissionIds = [];
        foreach ($modules as $module => $slugs) {
            foreach ($slugs as $slug) {
                $perm = Permission::firstOrCreate(
                    ['slug' => $slug],
                    [
                        'name' => ucwords(str_replace('.', ' ', $slug)),
                        'module' => $module,
                    ]
                );
                $allPermissionIds[$slug] = $perm->id;
            }
        }

        $roleConfigs = [
            'admin' => [
                'name' => 'Admin',
                'description' => 'Full system administrator access',
                'permissions' => array_keys($allPermissionIds),
            ],
            'manager' => [
                'name' => 'Manager',
                'description' => 'Hotel operations, reports, taxes, and staff supervision',
                'permissions' => [
                    'dashboard.view', 'bookings.view', 'bookings.create', 'bookings.edit',
                    'bookings.checkin', 'bookings.checkout', 'bookings.cancel',
                    'rooms.view', 'rooms.manage', 'customers.view', 'customers.manage',
                    'inventory.view', 'inventory.manage', 'payments.view', 'payments.create',
                    'payments.refund', 'reports.view', 'reports.gst', 'master_data.manage', 'taxes.manage',
                ],
            ],
            'receptionist' => [
                'name' => 'Receptionist',
                'description' => 'Front desk bookings, check-in/out, rooms, customers, and payments',
                'permissions' => [
                    'dashboard.view', 'bookings.view', 'bookings.create', 'bookings.edit',
                    'bookings.checkin', 'bookings.checkout', 'rooms.view',
                    'customers.view', 'customers.manage', 'payments.view', 'payments.create',
                ],
            ],
            'accountant' => [
                'name' => 'Accountant',
                'description' => 'Payments, refunds, GST reports, and financial analytics',
                'permissions' => [
                    'dashboard.view', 'bookings.view', 'payments.view', 'payments.create',
                    'payments.refund', 'reports.view', 'reports.gst', 'taxes.manage',
                ],
            ],
            'inventory_staff' => [
                'name' => 'Inventory Staff',
                'description' => 'Stock, purchases, suppliers, and consumption logs',
                'permissions' => [
                    'dashboard.view', 'inventory.view', 'inventory.manage', 'reports.view',
                ],
            ],
        ];

        $roles = [];
        foreach ($roleConfigs as $slug => $cfg) {
            $role = Role::firstOrCreate(
                ['slug' => $slug],
                ['name' => $cfg['name'], 'description' => $cfg['description']]
            );
            $role->permissions()->sync(
                collect($cfg['permissions'])->map(fn ($p) => $allPermissionIds[$p])->all()
            );
            $roles[$slug] = $role;
        }

        $demoUsers = [
            ['name' => 'System Admin', 'email' => 'admin@grandstayhms.local', 'phone' => '+91-9876543210', 'role' => 'admin'],
            ['name' => 'Priya Sharma (Manager)', 'email' => 'manager@grandstayhms.local', 'phone' => '+91-9876543211', 'role' => 'manager'],
            ['name' => 'Arjun Mehta (Reception)', 'email' => 'reception@grandstayhms.local', 'phone' => '+91-9876543212', 'role' => 'receptionist'],
            ['name' => 'Neha Kapoor (Accounts)', 'email' => 'accounts@grandstayhms.local', 'phone' => '+91-9876543213', 'role' => 'accountant'],
            ['name' => 'Vikram Nair (Inventory)', 'email' => 'inventory@grandstayhms.local', 'phone' => '+91-9876543214', 'role' => 'inventory_staff'],
        ];

        $defaultPassword = env('SEED_DEFAULT_PASSWORD', 'ChangeMe@123!');

        foreach ($demoUsers as $u) {
            $user = User::firstOrCreate(
                ['email' => $u['email']],
                [
                    'name' => $u['name'],
                    'phone' => $u['phone'],
                    'password' => Hash::make($defaultPassword),
                    'is_active' => true,
                    'email_verified_at' => now(),
                ]
            );
            $user->roles()->sync([$roles[$u['role']]->id]);
        }
    }
}
