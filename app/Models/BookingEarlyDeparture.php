<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BookingEarlyDeparture extends Model
{
    protected $fillable = [
        'booking_id', 'original_check_out_date', 'departed_at',
        'booked_nights', 'actual_nights', 'unused_nights',
        'original_subtotal', 'original_discount_amount', 'original_tax_amount', 'original_total_amount',
        'used_room_amount', 'unused_room_amount',
        'allocated_discount_amount', 'unused_discount_amount',
        'used_nights_amount', 'unused_nights_amount',
        'departure_fee_rate', 'departure_fee_amount',
        'final_taxable_amount', 'final_tax_amount', 'final_total_amount',
        'paid_amount_before', 'refund_due_amount', 'refunded_amount', 'balance_due_amount',
        'reason', 'processed_by', 'details',
    ];

    protected function casts(): array
    {
        return [
            'original_check_out_date' => 'date',
            'departed_at' => 'datetime',
            'original_subtotal' => 'decimal:2',
            'original_discount_amount' => 'decimal:2',
            'original_tax_amount' => 'decimal:2',
            'original_total_amount' => 'decimal:2',
            'used_room_amount' => 'decimal:2',
            'unused_room_amount' => 'decimal:2',
            'allocated_discount_amount' => 'decimal:2',
            'unused_discount_amount' => 'decimal:2',
            'used_nights_amount' => 'decimal:2',
            'unused_nights_amount' => 'decimal:2',
            'departure_fee_rate' => 'decimal:2',
            'departure_fee_amount' => 'decimal:2',
            'final_taxable_amount' => 'decimal:2',
            'final_tax_amount' => 'decimal:2',
            'final_total_amount' => 'decimal:2',
            'paid_amount_before' => 'decimal:2',
            'refund_due_amount' => 'decimal:2',
            'refunded_amount' => 'decimal:2',
            'balance_due_amount' => 'decimal:2',
            'details' => 'array',
        ];
    }

    public function booking(): BelongsTo
    {
        return $this->belongsTo(Booking::class);
    }

    public function processedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'processed_by');
    }
}
