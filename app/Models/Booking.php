<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

class Booking extends Model
{
    use SoftDeletes;

    public const STATUSES = ['pending', 'confirmed', 'checked_in', 'checked_out', 'cancelled'];

    protected $fillable = [
        'booking_number', 'customer_id', 'created_by',
        'check_in_date', 'check_out_date', 'actual_check_in_at', 'actual_check_out_at',
        'nights', 'adults', 'children', 'subtotal', 'discount_amount',
        'taxable_amount', 'tax_amount', 'total_amount', 'paid_amount', 'balance_amount',
        'status', 'gst_type', 'special_requests', 'cancellation_reason',
    ];

    protected function casts(): array
    {
        return [
            'check_in_date' => 'date',
            'check_out_date' => 'date',
            'actual_check_in_at' => 'datetime',
            'actual_check_out_at' => 'datetime',
            'subtotal' => 'decimal:2',
            'discount_amount' => 'decimal:2',
            'taxable_amount' => 'decimal:2',
            'tax_amount' => 'decimal:2',
            'total_amount' => 'decimal:2',
            'paid_amount' => 'decimal:2',
            'balance_amount' => 'decimal:2',
        ];
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class)->withTrashed();
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function bookingRooms(): HasMany
    {
        return $this->hasMany(BookingRoom::class);
    }

    public function guests(): HasMany
    {
        return $this->hasMany(BookingGuest::class);
    }

    public function taxes(): HasMany
    {
        return $this->hasMany(BookingTax::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    public function refunds(): HasMany
    {
        return $this->hasMany(Refund::class);
    }

    public function invoice(): HasOne
    {
        return $this->hasOne(Invoice::class);
    }

    public function roomTransfers(): HasMany
    {
        return $this->hasMany(BookingRoomTransfer::class);
    }

    public function earlyDeparture(): HasOne
    {
        return $this->hasOne(BookingEarlyDeparture::class);
    }

    public function cancellationSettlements(): HasMany
    {
        return $this->hasMany(BookingCancellationSettlement::class);
    }

    public function latestCancellationSettlement(): HasOne
    {
        return $this->hasOne(BookingCancellationSettlement::class)->latestOfMany();
    }
}
