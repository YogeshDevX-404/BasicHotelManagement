<?php

namespace Database\Seeders;

use App\Models\City;
use App\Models\Country;
use App\Models\Currency;
use App\Models\Hotel;
use App\Models\HotelSetting;
use App\Models\PaymentMethod;
use App\Models\RoomAmenity;
use App\Models\State;
use App\Models\Tax;
use Illuminate\Database\Seeder;

class MasterDataSeeder extends Seeder
{
    public function run(): void
    {
        $india = Country::firstOrCreate(['iso_code' => 'IN'], ['name' => 'India', 'phone_code' => '+91', 'is_active' => true]);
        $usa = Country::firstOrCreate(['iso_code' => 'US'], ['name' => 'United States', 'phone_code' => '+1', 'is_active' => true]);

        $maharashtra = State::firstOrCreate(['country_id' => $india->id, 'name' => 'Maharashtra'], ['code' => 'MH', 'is_active' => true]);
        $karnataka = State::firstOrCreate(['country_id' => $india->id, 'name' => 'Karnataka'], ['code' => 'KA', 'is_active' => true]);
        $california = State::firstOrCreate(['country_id' => $usa->id, 'name' => 'California'], ['code' => 'CA', 'is_active' => true]);

        $mumbai = City::firstOrCreate(['state_id' => $maharashtra->id, 'name' => 'Mumbai'], ['is_active' => true]);
        City::firstOrCreate(['state_id' => $maharashtra->id, 'name' => 'Pune'], ['is_active' => true]);
        City::firstOrCreate(['state_id' => $karnataka->id, 'name' => 'Bengaluru'], ['is_active' => true]);
        City::firstOrCreate(['state_id' => $california->id, 'name' => 'San Francisco'], ['is_active' => true]);

        $inr = Currency::firstOrCreate(['code' => 'INR'], ['name' => 'Indian Rupee', 'symbol' => '₹', 'exchange_rate' => 1.0000, 'is_default' => true, 'is_active' => true]);
        Currency::firstOrCreate(['code' => 'USD'], ['name' => 'US Dollar', 'symbol' => '$', 'exchange_rate' => 0.0120, 'is_default' => false, 'is_active' => true]);

        $methods = [
            ['name' => 'Cash', 'code' => 'cash'],
            ['name' => 'UPI', 'code' => 'upi'],
            ['name' => 'Debit / Credit Card', 'code' => 'card'],
            ['name' => 'Bank Transfer', 'code' => 'bank_transfer'],
            ['name' => 'Other', 'code' => 'other'],
        ];
        foreach ($methods as $m) {
            PaymentMethod::firstOrCreate(['code' => $m['code']], ['name' => $m['name'], 'is_active' => true]);
        }

        $amenities = [
            ['name' => 'High-Speed Wi-Fi', 'icon' => 'bi-wifi'],
            ['name' => 'Air Conditioning', 'icon' => 'bi-snow'],
            ['name' => 'Smart TV', 'icon' => 'bi-tv'],
            ['name' => 'Breakfast Included', 'icon' => 'bi-cup-hot'],
            ['name' => 'Mini Bar', 'icon' => 'bi-cup-straw'],
            ['name' => 'Ocean / City Balcony', 'icon' => 'bi-sun'],
            ['name' => 'Work Desk', 'icon' => 'bi-laptop'],
            ['name' => '24x7 Room Service', 'icon' => 'bi-bell'],
        ];
        foreach ($amenities as $a) {
            RoomAmenity::firstOrCreate(['name' => $a['name']], ['icon' => $a['icon'], 'is_active' => true]);
        }

        $taxes = [
            ['code' => 'CGST_6', 'name' => 'CGST 6%', 'tax_type' => 'cgst', 'rate' => 6.00, 'is_active' => true, 'description' => 'Central GST for intra-state hotel tariff'],
            ['code' => 'SGST_6', 'name' => 'SGST 6%', 'tax_type' => 'sgst', 'rate' => 6.00, 'is_active' => true, 'description' => 'State GST for intra-state hotel tariff'],
            ['code' => 'IGST_12', 'name' => 'IGST 12%', 'tax_type' => 'igst', 'rate' => 12.00, 'is_active' => true, 'description' => 'Integrated GST for inter-state bookings'],
        ];
        foreach ($taxes as $t) {
            Tax::firstOrCreate(['code' => $t['code']], $t);
        }

        $hotel = Hotel::firstOrCreate(
            ['name' => 'GrandStay Heritage Hotel'],
            [
                'email' => 'frontdesk@grandstayhms.local',
                'phone' => '+91-22-4000-8800',
                'address' => '42 Marine Drive, Churchgate',
                'country_id' => $india->id,
                'state_id' => $maharashtra->id,
                'city_id' => $mumbai->id,
                'gstin' => '27AABCG1234M1Z5',
            ]
        );

        HotelSetting::firstOrCreate(
            ['hotel_id' => $hotel->id],
            [
                'currency_id' => $inr->id,
                'date_format' => 'd M Y',
                'time_format' => 'h:i A',
                'invoice_prefix' => 'INV-',
                'receipt_prefix' => 'RCPT-',
                'booking_prefix' => 'BK-',
                'tax_enabled' => true,
                'default_gst_mode' => 'intra_state',
                'check_in_time' => '14:00',
                'check_out_time' => '11:00',
                'invoice_footer' => 'Thank you for staying with GrandStay Heritage Hotel. Subject to Mumbai jurisdiction.',
                'receipt_footer' => 'Computer-generated receipt. No signature required.',
            ]
        );
    }
}
