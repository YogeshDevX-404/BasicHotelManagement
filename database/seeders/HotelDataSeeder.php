<?php

namespace Database\Seeders;

use App\Models\Customer;
use App\Models\InventoryCategory;
use App\Models\InventoryItem;
use App\Models\PaymentMethod;
use App\Models\Room;
use App\Models\RoomAmenity;
use App\Models\RoomCategory;
use App\Models\StockMovement;
use App\Models\Supplier;
use App\Models\User;
use App\Services\BookingService;
use App\Services\PaymentService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class HotelDataSeeder extends Seeder
{
    public function run(): void
    {
        $categories = [
            ['name' => 'Standard Room', 'slug' => 'standard-room', 'base_price' => 2800.00, 'max_adults' => 2, 'max_children' => 1, 'description' => 'Cozy queen room for solo & couple travelers.'],
            ['name' => 'Deluxe King', 'slug' => 'deluxe-king', 'base_price' => 4500.00, 'max_adults' => 2, 'max_children' => 2, 'description' => 'Spacious king room with city skyline view.'],
            ['name' => 'Executive Suite', 'slug' => 'executive-suite', 'base_price' => 7500.00, 'max_adults' => 3, 'max_children' => 2, 'description' => 'Separate living lounge, work desk & premium bath.'],
            ['name' => 'Family Suite', 'slug' => 'family-suite', 'base_price' => 9200.00, 'max_adults' => 4, 'max_children' => 2, 'description' => 'Two interconnected bedrooms ideal for families.'],
        ];

        $catMap = [];
        foreach ($categories as $c) {
            $catMap[$c['slug']] = RoomCategory::firstOrCreate(['slug' => $c['slug']], $c);
        }

        $amenityIds = RoomAmenity::pluck('id')->all();

        $rooms = [
            ['room_number' => '101', 'floor' => '1st Floor', 'cat' => 'standard-room', 'room_type' => 'Queen', 'price_per_night' => 2800.00, 'status' => 'available'],
            ['room_number' => '102', 'floor' => '1st Floor', 'cat' => 'standard-room', 'room_type' => 'Twin', 'price_per_night' => 2900.00, 'status' => 'available'],
            ['room_number' => '103', 'floor' => '1st Floor', 'cat' => 'standard-room', 'room_type' => 'Queen', 'price_per_night' => 2800.00, 'status' => 'cleaning'],
            ['room_number' => '201', 'floor' => '2nd Floor', 'cat' => 'deluxe-king', 'room_type' => 'King', 'price_per_night' => 4500.00, 'status' => 'available'],
            ['room_number' => '202', 'floor' => '2nd Floor', 'cat' => 'deluxe-king', 'room_type' => 'King Balcony', 'price_per_night' => 4900.00, 'status' => 'available'],
            ['room_number' => '203', 'floor' => '2nd Floor', 'cat' => 'deluxe-king', 'room_type' => 'King', 'price_per_night' => 4500.00, 'status' => 'maintenance'],
            ['room_number' => '301', 'floor' => '3rd Floor', 'cat' => 'executive-suite', 'room_type' => 'Suite', 'price_per_night' => 7500.00, 'status' => 'available'],
            ['room_number' => '302', 'floor' => '3rd Floor', 'cat' => 'family-suite', 'room_type' => 'Family Suite', 'price_per_night' => 9200.00, 'status' => 'available'],
        ];

        $roomModels = [];
        foreach ($rooms as $r) {
            $room = Room::firstOrCreate(
                ['room_number' => $r['room_number']],
                [
                    'room_category_id' => $catMap[$r['cat']]->id,
                    'floor' => $r['floor'],
                    'room_type' => $r['room_type'],
                    'price_per_night' => $r['price_per_night'],
                    'status' => $r['status'],
                    'description' => $catMap[$r['cat']]->description,
                    'is_active' => true,
                ]
            );
            $room->amenities()->sync(array_slice($amenityIds, 0, 5));
            $roomModels[$r['room_number']] = $room;
        }

        $customers = [
            ['full_name' => 'Rohan Deshmukh', 'phone' => '+91-9820112233', 'email' => 'rohan.d@example.com', 'address' => '18 Bandra West, Mumbai', 'id_proof_type' => 'Aadhaar', 'id_proof_number' => 'XXXX-XXXX-4521'],
            ['full_name' => 'Ananya Iyer', 'phone' => '+91-9845001122', 'email' => 'ananya.iyer@example.com', 'address' => 'Indiranagar, Bengaluru', 'id_proof_type' => 'Passport', 'id_proof_number' => 'P8841209'],
            ['full_name' => 'Siddharth Malhotra', 'phone' => '+91-9910223344', 'email' => 'siddharth.m@example.com', 'address' => 'Connaught Place, New Delhi', 'id_proof_type' => 'Driving License', 'id_proof_number' => 'DL-04201900112'],
        ];

        $custModels = [];
        foreach ($customers as $cust) {
            $custModels[] = Customer::firstOrCreate(['phone' => $cust['phone']], $cust);
        }

        // Seed sample bookings and payments if none exist
        $admin = User::first();
        $upi = PaymentMethod::where('code', 'upi')->first();
        if ($admin && $upi && \App\Models\Booking::count() === 0) {
            $bookingService = app(BookingService::class);
            $paymentService = app(PaymentService::class);

            $b1 = $bookingService->createBooking([
                'customer_id' => $custModels[0]->id,
                'room_ids' => [$roomModels['201']->id],
                'check_in_date' => now()->toDateString(),
                'check_out_date' => now()->addDays(2)->toDateString(),
                'adults' => 2,
                'children' => 0,
                'discount_amount' => 500,
                'gst_type' => 'intra_state',
                'status' => 'confirmed',
                'advance_amount' => 3000,
                'payment_method_id' => $upi->id,
                'reference_number' => 'UPI-DEMO-9012',
            ], $admin);
            $bookingService->checkIn($b1, $admin);

            $bookingService->createBooking([
                'customer_id' => $custModels[1]->id,
                'room_ids' => [$roomModels['301']->id],
                'check_in_date' => now()->addDays(1)->toDateString(),
                'check_out_date' => now()->addDays(4)->toDateString(),
                'adults' => 2,
                'children' => 1,
                'discount_amount' => 0,
                'gst_type' => 'inter_state',
                'status' => 'confirmed',
                'advance_amount' => 5000,
                'payment_method_id' => $upi->id,
                'reference_number' => 'UPI-DEMO-9045',
            ], $admin);
        }

        // Inventory seed
        $invCats = ['Housekeeping Supplies', 'Toiletries', 'Linens & Towels', 'Minibar & Beverages'];
        $invCatMap = [];
        foreach ($invCats as $ic) {
            $invCatMap[$ic] = InventoryCategory::firstOrCreate(
                ['slug' => Str::slug($ic)],
                ['name' => $ic]
            );
        }

        Supplier::firstOrCreate(
            ['name' => 'Apex Hospitality Supplies'],
            ['contact_person' => 'Ramesh Gupta', 'phone' => '+91-9822004455', 'email' => 'orders@apexhospitality.local', 'gstin' => '27AABCA9988K1Z2']
        );

        $items = [
            ['cat' => 'Toiletries', 'name' => 'Herbal Bath Soap 35g', 'sku' => 'INV-SOAP-35', 'unit' => 'pcs', 'current_stock' => 240, 'minimum_stock_level' => 50, 'unit_cost' => 18.00],
            ['cat' => 'Toiletries', 'name' => 'Shampoo Mini Bottle 50ml', 'sku' => 'INV-SHMP-50', 'unit' => 'bottles', 'current_stock' => 18, 'minimum_stock_level' => 30, 'unit_cost' => 24.00],
            ['cat' => 'Linens & Towels', 'name' => 'Egyptian Cotton Bath Towel', 'sku' => 'INV-TWL-01', 'unit' => 'pcs', 'current_stock' => 65, 'minimum_stock_level' => 20, 'unit_cost' => 420.00],
            ['cat' => 'Minibar & Beverages', 'name' => 'Mineral Water 500ml', 'sku' => 'INV-WTR-500', 'unit' => 'bottles', 'current_stock' => 12, 'minimum_stock_level' => 40, 'unit_cost' => 12.00],
        ];

        foreach ($items as $it) {
            $item = InventoryItem::firstOrCreate(
                ['sku' => $it['sku']],
                [
                    'inventory_category_id' => $invCatMap[$it['cat']]->id,
                    'name' => $it['name'],
                    'unit' => $it['unit'],
                    'current_stock' => $it['current_stock'],
                    'minimum_stock_level' => $it['minimum_stock_level'],
                    'unit_cost' => $it['unit_cost'],
                    'is_active' => true,
                ]
            );
            if ($admin && $item->stockMovements()->count() === 0) {
                StockMovement::create([
                    'inventory_item_id' => $item->id,
                    'user_id' => $admin->id,
                    'movement_type' => 'adjustment_in',
                    'quantity' => $item->current_stock,
                    'balance_after' => $item->current_stock,
                    'notes' => 'Initial opening stock',
                ]);
            }
        }
    }
}
