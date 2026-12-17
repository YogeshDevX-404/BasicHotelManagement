<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BookingGuest extends Model
{
    protected $fillable = ['booking_id', 'name', 'age', 'id_proof_type', 'id_proof_number'];

    public function booking(): BelongsTo
    {
        return $this->belongsTo(Booking::class);
    }
}
