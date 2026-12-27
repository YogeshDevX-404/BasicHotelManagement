<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Room extends Model
{
    use SoftDeletes;

    public const STATUSES = ['available', 'occupied', 'reserved', 'cleaning', 'maintenance'];

    protected $fillable = [
        'room_category_id', 'room_number', 'floor', 'room_type',
        'price_per_night', 'status', 'description', 'image_path', 'is_active',
    ];

    protected function casts(): array
    {
        return [
            'price_per_night' => 'decimal:2',
            'is_active' => 'boolean',
        ];
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(RoomCategory::class, 'room_category_id')->withTrashed();
    }

    public function amenities(): BelongsToMany
    {
        return $this->belongsToMany(RoomAmenity::class, 'amenity_room');
    }

    public function bookingRooms(): HasMany
    {
        return $this->hasMany(BookingRoom::class);
    }

    public function outgoingTransfers(): HasMany
    {
        return $this->hasMany(BookingRoomTransfer::class, 'from_room_id');
    }

    public function incomingTransfers(): HasMany
    {
        return $this->hasMany(BookingRoomTransfer::class, 'to_room_id');
    }

    public function isAvailableForDates(string $checkIn, string $checkOut, ?int $ignoreBookingId = null): bool
    {
        if (! $this->is_active || $this->status === 'maintenance') {
            return false;
        }

        return ! BookingRoom::where('room_id', $this->id)
            ->whereHas('booking', function ($q) use ($checkIn, $checkOut, $ignoreBookingId) {
                $q->whereIn('status', ['pending', 'confirmed', 'checked_in'])
                    ->where('check_in_date', '<', $checkOut)
                    ->where('check_out_date', '>', $checkIn);

                if ($ignoreBookingId) {
                    $q->where('id', '!=', $ignoreBookingId);
                }
            })
            ->exists();
    }
}
