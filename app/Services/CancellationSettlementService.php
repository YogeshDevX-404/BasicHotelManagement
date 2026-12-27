<?php

namespace App\Services;

use App\Models\Booking;
use App\Models\BookingCancellationSettlement;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * BUG-33 — accountant review workflow for cancellation refund proposals.
 *
 * Lock order is always booking -> settlement (same as BookingService::cancel and
 * PaymentService::processRefund) so concurrent approvals/decisions serialize on the booking row.
 */
class CancellationSettlementService
{
    public function __construct(protected PaymentService $paymentService) {}

    public function approve(BookingCancellationSettlement $settlement, User $actor, ?string $note = null): BookingCancellationSettlement
    {
        return DB::transaction(function () use ($settlement, $actor, $note) {
            $booking = Booking::where('id', $settlement->booking_id)->lockForUpdate()->firstOrFail();
            $settlement = BookingCancellationSettlement::where('id', $settlement->id)->lockForUpdate()->firstOrFail();

            if ($settlement->status !== BookingCancellationSettlement::STATUS_PENDING) {
                throw ValidationException::withMessages([
                    'status' => 'Only a pending cancellation refund request can be approved. This request is already '.$settlement->status.'.',
                ]);
            }

            if ($booking->status !== 'cancelled') {
                throw ValidationException::withMessages([
                    'status' => 'The booking is not cancelled, so the cancellation refund request cannot be approved.',
                ]);
            }

            if ((int) $settlement->requested_by === (int) $actor->id) {
                throw new AuthorizationException('The user who recorded the cancellation decision cannot approve the refund request. Accountant approval is required.');
            }

            $netPaid = $this->paymentService->netPaidAmount($booking);
            $proposed = round((float) $settlement->proposed_refund_amount, 2);

            if ((int) round($proposed * 100) > (int) round($netPaid * 100)) {
                throw ValidationException::withMessages([
                    'status' => 'Proposed refund of '.number_format($proposed, 2).' exceeds the remaining refundable net paid amount of '.number_format($netPaid, 2).'.',
                ]);
            }

            $remaining = $proposed;

            if ($remaining > 0) {
                foreach ($booking->payments()->whereIn('status', ['completed', 'refunded'])->orderBy('id')->get() as $payment) {
                    if ($remaining <= 0) {
                        break;
                    }

                    $alreadyRefunded = (float) $payment->refunds()->sum('amount');
                    $refundable = round((float) $payment->amount - $alreadyRefunded, 2);
                    if ($refundable <= 0) {
                        continue;
                    }

                    $refundAmount = min($refundable, $remaining);

                    $this->paymentService->processRefund(
                        $payment,
                        $refundAmount,
                        'Approved cancellation refund: '.$settlement->cancellation_reason,
                        $actor,
                        $settlement->id
                    );

                    $remaining = round($remaining - $refundAmount, 2);
                }

                if ($remaining > 0) {
                    throw ValidationException::withMessages([
                        'status' => 'Unable to allocate the approved cancellation refund across the existing payments.',
                    ]);
                }
            }

            $settlement->update([
                'status' => BookingCancellationSettlement::STATUS_APPROVED,
                'reviewed_by' => $actor->id,
                'reviewed_at' => now(),
                'review_note' => $note,
                'refunded_amount' => $proposed,
            ]);

            // processRefund() already recalculated paid/balance; a cancelled booking never carries a balance.
            $booking->update(['balance_amount' => 0.00]);

            return $settlement->fresh(['booking', 'requestedBy', 'reviewedBy', 'refunds']);
        });
    }

    public function reject(BookingCancellationSettlement $settlement, User $actor, string $note): BookingCancellationSettlement
    {
        $note = trim($note);
        if ($note === '') {
            throw ValidationException::withMessages(['review_note' => 'A rejection reason is required.']);
        }

        return DB::transaction(function () use ($settlement, $actor, $note) {
            $booking = Booking::where('id', $settlement->booking_id)->lockForUpdate()->firstOrFail();
            $settlement = BookingCancellationSettlement::where('id', $settlement->id)->lockForUpdate()->firstOrFail();

            if ($settlement->status !== BookingCancellationSettlement::STATUS_PENDING) {
                throw ValidationException::withMessages([
                    'status' => 'Only a pending cancellation refund request can be rejected. This request is already '.$settlement->status.'.',
                ]);
            }

            if ((int) $settlement->requested_by === (int) $actor->id) {
                throw new AuthorizationException('The user who recorded the cancellation decision cannot review the refund request. Accountant approval is required.');
            }

            $settlement->update([
                'status' => BookingCancellationSettlement::STATUS_REJECTED,
                'reviewed_by' => $actor->id,
                'reviewed_at' => now(),
                'review_note' => $note,
                'refunded_amount' => 0.00,
            ]);

            // Rejection executes no refund: the net paid amount remains retained on the cancelled booking.
            $booking->update(['balance_amount' => 0.00]);

            return $settlement->fresh(['booking', 'requestedBy', 'reviewedBy', 'refunds']);
        });
    }

    /**
     * Explicit, auditable resubmission of a rejected proposal. Creates a new pending
     * settlement that points back to the rejected one (which stays immutable).
     */
    public function resubmit(BookingCancellationSettlement $settlement, float $proposedRefundAmount, User $actor, ?string $reason = null): BookingCancellationSettlement
    {
        return DB::transaction(function () use ($settlement, $proposedRefundAmount, $actor, $reason) {
            $booking = Booking::where('id', $settlement->booking_id)->lockForUpdate()->firstOrFail();
            $settlement = BookingCancellationSettlement::where('id', $settlement->id)->lockForUpdate()->firstOrFail();

            if ($settlement->status !== BookingCancellationSettlement::STATUS_REJECTED) {
                throw ValidationException::withMessages([
                    'status' => 'Only a rejected cancellation refund request can be resubmitted.',
                ]);
            }

            if ($booking->cancellationSettlements()->where('status', BookingCancellationSettlement::STATUS_PENDING)->exists()) {
                throw ValidationException::withMessages([
                    'status' => 'This booking already has a pending cancellation refund request.',
                ]);
            }

            $netPaid = $this->paymentService->netPaidAmount($booking);
            $proposed = round($proposedRefundAmount, 2);

            if ($proposed < 0 || (int) round($proposed * 100) > (int) round($netPaid * 100)) {
                throw ValidationException::withMessages([
                    'proposed_refund_amount' => 'Proposed refund amount must be between 0 and the remaining net paid amount of '.number_format($netPaid, 2).'.',
                ]);
            }

            $reason = $reason !== null && trim($reason) !== '' ? trim($reason) : $settlement->cancellation_reason;
            $retained = round($netPaid - $proposed, 2);

            return BookingCancellationSettlement::create([
                'booking_id' => $booking->id,
                'net_paid_amount' => $netPaid,
                'proposed_refund_amount' => $proposed,
                'retained_amount' => $retained,
                'status' => BookingCancellationSettlement::STATUS_PENDING,
                'cancellation_reason' => $reason,
                'requested_by' => $actor->id,
                'requested_at' => now(),
                'refunded_amount' => 0.00,
                'previous_settlement_id' => $settlement->id,
                'details' => [
                    'resubmission_of' => $settlement->id,
                    'net_paid_amount' => $netPaid,
                    'proposed_refund_amount' => $proposed,
                    'retained_amount' => $retained,
                    'original_payments' => $booking->payments()->orderBy('id')->get()->map(fn ($p) => [
                        'id' => $p->id,
                        'receipt_number' => $p->receipt_number,
                        'amount' => (string) $p->amount,
                        'status' => $p->status,
                        'payment_type' => $p->payment_type,
                    ])->all(),
                    'original_refunds' => $booking->refunds()->orderBy('id')->get()->map(fn ($r) => [
                        'id' => $r->id,
                        'refund_number' => $r->refund_number,
                        'amount' => (string) $r->amount,
                        'reason' => $r->reason,
                    ])->all(),
                ],
            ])->fresh(['booking', 'requestedBy', 'reviewedBy', 'refunds', 'previousSettlement']);
        });
    }
}
