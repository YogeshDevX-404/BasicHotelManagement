<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BookingTax extends Model
{
    protected $fillable = [
        'booking_id', 'tax_id', 'tax_name', 'tax_type', 'rate', 'taxable_amount', 'tax_amount',
    ];

    protected function casts(): array
    {
        return [
            'rate' => 'decimal:2',
            'taxable_amount' => 'decimal:2',
            'tax_amount' => 'decimal:2',
        ];
    }

    public function booking(): BelongsTo
    {
        return $this->belongsTo(Booking::class);
    }

    public function tax(): BelongsTo
    {
        return $this->belongsTo(Tax::class);
    }
}
