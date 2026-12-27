<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BookingRoomTransfer extends Model
{
    protected $fillable = [
        'booking_id', 'from_room_id', 'to_room_id',
        'from_price_per_night', 'to_price_per_night',
        'rate_preserved', 'reason', 'transferred_by', 'transferred_at',
    ];

    protected function casts(): array
    {
        return [
            'from_price_per_night' => 'decimal:2',
            'to_price_per_night' => 'decimal:2',
            'rate_preserved' => 'boolean',
            'transferred_at' => 'datetime',
        ];
    }

    public function booking(): BelongsTo
    {
        return $this->belongsTo(Booking::class);
    }

    public function fromRoom(): BelongsTo
    {
        return $this->belongsTo(Room::class, 'from_room_id');
    }

    public function toRoom(): BelongsTo
    {
        return $this->belongsTo(Room::class, 'to_room_id');
    }

    public function transferredBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'transferred_by');
    }
}
