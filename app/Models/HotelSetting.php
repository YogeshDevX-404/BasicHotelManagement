<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class HotelSetting extends Model
{
    protected $fillable = [
        'hotel_id', 'currency_id', 'date_format', 'time_format',
        'invoice_prefix', 'receipt_prefix', 'booking_prefix',
        'tax_enabled', 'default_gst_mode', 'check_in_time',
        'check_out_time', 'invoice_footer', 'receipt_footer',
    ];

    protected function casts(): array
    {
        return ['tax_enabled' => 'boolean'];
    }

    public function hotel(): BelongsTo
    {
        return $this->belongsTo(Hotel::class);
    }

    public function currency(): BelongsTo
    {
        return $this->belongsTo(Currency::class);
    }
}
