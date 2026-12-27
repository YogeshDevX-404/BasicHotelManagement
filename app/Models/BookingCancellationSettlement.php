<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * BUG-33 cancellation settlement.
 *
 * Convention: the settlement is the auditable record of a confirmed-booking cancellation.
 * `retained_amount` (net paid - proposed refund) is a cancellation forfeiture/retention and is
 * never stored as a refund. Refund rows are only created when an accountant approves the proposal.
 */
class BookingCancellationSettlement extends Model
{
    public const STATUS_PENDING = 'pending';

    public const STATUS_APPROVED = 'approved';

    public const STATUS_REJECTED = 'rejected';

    public const STATUSES = [self::STATUS_PENDING, self::STATUS_APPROVED, self::STATUS_REJECTED];

    protected $fillable = [
        'booking_id', 'net_paid_amount', 'proposed_refund_amount', 'retained_amount',
        'status', 'cancellation_reason', 'requested_by', 'requested_at',
        'reviewed_by', 'reviewed_at', 'review_note', 'refunded_amount',
        'previous_settlement_id', 'details',
    ];

    protected function casts(): array
    {
        return [
            'net_paid_amount' => 'decimal:2',
            'proposed_refund_amount' => 'decimal:2',
            'retained_amount' => 'decimal:2',
            'refunded_amount' => 'decimal:2',
            'requested_at' => 'datetime',
            'reviewed_at' => 'datetime',
            'details' => 'array',
        ];
    }

    public function booking(): BelongsTo
    {
        return $this->belongsTo(Booking::class);
    }

    public function requestedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'requested_by');
    }

    public function reviewedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    public function previousSettlement(): BelongsTo
    {
        return $this->belongsTo(self::class, 'previous_settlement_id');
    }

    public function refunds(): HasMany
    {
        return $this->hasMany(Refund::class, 'booking_cancellation_settlement_id');
    }
}
