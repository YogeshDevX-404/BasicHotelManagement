<?php

namespace App\Services;

use App\Models\Booking;
use App\Models\HotelSetting;
use App\Models\Payment;
use App\Models\PaymentMethod;
use App\Models\Refund;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class PaymentService
{
    public function recordPayment(array $data, User $actor): Payment
    {
        return DB::transaction(function () use ($data, $actor) {
            $booking = Booking::where('id', $data['booking_id'])->lockForUpdate()->firstOrFail();

            if ($booking->status === 'cancelled') {
                throw ValidationException::withMessages(['booking_id' => 'Cannot record payment for a cancelled booking.']);
            }

            $paymentMethodId = $data['payment_method_id'] ?? null;
            $paymentMethod = $paymentMethodId === null
                ? null
                : PaymentMethod::whereKey($paymentMethodId)->lockForUpdate()->first();

            if (! $paymentMethod || ! $paymentMethod->is_active) {
                throw ValidationException::withMessages([
                    'payment_method_id' => 'The selected payment method is inactive or does not exist.',
                ]);
            }

            $amount = round((float) $data['amount'], 2);
            if ($amount <= 0) {
                throw ValidationException::withMessages(['amount' => 'Payment amount must be greater than zero.']);
            }

            $balance = round((float) $booking->balance_amount, 2);
            $amountPaise = (int) round($amount * 100);
            $balancePaise = (int) round($balance * 100);

            if ($amountPaise > $balancePaise) {
                throw ValidationException::withMessages([
                    'amount' => 'Payment amount cannot exceed remaining balance of '.number_format($balance, 2),
                ]);
            }

            $setting = HotelSetting::first();
            $prefix = $setting?->receipt_prefix ?? 'RCPT-';

            $payment = Payment::create([
                'receipt_number' => 'TMP-'.Str::uuid(),
                'booking_id' => $booking->id,
                'invoice_id' => $data['invoice_id'] ?? $booking->invoice?->id,
                'customer_id' => $booking->customer_id,
                'payment_method_id' => $data['payment_method_id'],
                'received_by' => $actor->id,
                'payment_type' => $data['payment_type'] ?? 'partial',
                'amount' => $amount,
                'reference_number' => $data['reference_number'] ?? null,
                'status' => 'completed',
                'paid_at' => $data['paid_at'] ?? now(),
                'notes' => $data['notes'] ?? null,
            ]);
            $payment->update([
                'receipt_number' => $prefix.now()->format('Ymd').'-'.str_pad((string) $payment->id, 4, '0', STR_PAD_LEFT),
            ]);

            $this->recalculateBookingTotals($booking);

            return $payment->fresh(['booking', 'paymentMethod', 'customer']);
        });
    }

    /**
     * Net amount currently held for a booking: completed/refunded payments minus all refunds.
     */
    public function netPaidAmount(Booking $booking): float
    {
        $completedPaid = (float) $booking->payments()->whereIn('status', ['completed', 'refunded'])->sum('amount');
        $totalRefunded = (float) $booking->refunds()->sum('amount');

        return max(0.00, round($completedPaid - $totalRefunded, 2));
    }

    public function processRefund(Payment $payment, float $amount, string $reason, User $actor, ?int $cancellationSettlementId = null): Refund
    {
        return DB::transaction(function () use ($payment, $amount, $reason, $actor, $cancellationSettlementId) {
            $payment = Payment::where('id', $payment->id)->lockForUpdate()->firstOrFail();
            $booking = Booking::where('id', $payment->booking_id)->lockForUpdate()->firstOrFail();

            // BUG-33: cancellation refunds of bookings with a settlement must go through the
            // accountant approval workflow instead of a direct refund.
            if ($cancellationSettlementId === null
                && $booking->status === 'cancelled'
                && $booking->cancellationSettlements()->exists()) {
                throw ValidationException::withMessages([
                    'amount' => 'This cancellation has a refund settlement. Use the accountant cancellation refund approval workflow instead of a direct refund.',
                ]);
            }

            $alreadyRefunded = (float) $payment->refunds()->sum('amount');
            $refundable = round((float) $payment->amount - $alreadyRefunded, 2);

            if ($amount <= 0 || $amount > $refundable) {
                throw ValidationException::withMessages([
                    'amount' => 'Refund amount exceeds refundable limit of '.number_format($refundable, 2),
                ]);
            }

            $refund = Refund::create([
                'refund_number' => 'TMP-'.Str::uuid(),
                'payment_id' => $payment->id,
                'booking_id' => $booking->id,
                'booking_cancellation_settlement_id' => $cancellationSettlementId,
                'processed_by' => $actor->id,
                'amount' => round($amount, 2),
                'reason' => $reason,
                'refunded_at' => now(),
            ]);
            $refund->update([
                'refund_number' => 'REF-'.now()->format('Ymd').'-'.str_pad((string) $refund->id, 4, '0', STR_PAD_LEFT),
            ]);

            if ($alreadyRefunded + $amount >= (float) $payment->amount) {
                $payment->update(['status' => 'refunded']);
            }

            $this->recalculateBookingTotals($booking);

            return $refund;
        });
    }

    protected function recalculateBookingTotals(Booking $booking): void
    {
        $netPaid = $this->netPaidAmount($booking);
        // A cancelled booking is closed: the customer no longer owes a balance (BUG-33).
        $balance = $booking->status === 'cancelled'
            ? 0.00
            : max(0.00, round((float) $booking->total_amount - $netPaid, 2));

        $booking->update([
            'paid_amount' => $netPaid,
            'balance_amount' => $balance,
        ]);

        if ($booking->invoice && $booking->invoice->status !== 'void') {
            $invStatus = $balance <= 0.00 ? 'paid' : ($netPaid > 0 ? 'partial' : 'unpaid');
            $booking->invoice->update(['status' => $invStatus]);
        }
    }
}
