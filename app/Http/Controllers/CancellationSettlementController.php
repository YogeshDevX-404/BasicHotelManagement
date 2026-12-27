<?php

namespace App\Http\Controllers;

use App\Models\BookingCancellationSettlement;
use App\Services\ActivityLogger;
use App\Services\CancellationSettlementService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

/**
 * BUG-33 — accountant review queue for cancellation refund proposals.
 *
 * Authorization: the queue/approve/reject routes require `payments.refund` (a permission that
 * `bookings.cancel` does not imply); resubmission requires `bookings.cancel`. The service layer
 * additionally blocks the requester from reviewing their own proposal.
 */
class CancellationSettlementController extends Controller
{
    public function __construct(protected CancellationSettlementService $settlementService) {}

    /**
     * Only the accountant role (or an administrator) may review cancellation refund proposals;
     * `bookings.cancel` / `payments.refund` alone is not sufficient for the accountant approval step.
     */
    protected function ensureCanReview(): void
    {
        $user = Auth::user();

        if (! $user || (! $user->hasRole('accountant') && ! $user->hasRole('admin'))) {
            abort(403, 'Only an authorised accountant can review cancellation refund requests.');
        }
    }

    public function index(): View
    {
        $this->ensureCanReview();

        $pending = BookingCancellationSettlement::with([
            'booking.customer',
            'booking.payments.paymentMethod',
            'booking.refunds',
            'requestedBy',
            'reviewedBy',
            'refunds',
            'previousSettlement',
        ])
            ->where('status', BookingCancellationSettlement::STATUS_PENDING)
            ->orderBy('requested_at')
            ->get();

        $history = BookingCancellationSettlement::with([
            'booking.customer',
            'requestedBy',
            'reviewedBy',
            'refunds',
            'previousSettlement',
        ])
            ->whereIn('status', [
                BookingCancellationSettlement::STATUS_APPROVED,
                BookingCancellationSettlement::STATUS_REJECTED,
            ])
            ->orderByDesc('reviewed_at')
            ->limit(50)
            ->get();

        return view('cancellation_refunds.index', compact('pending', 'history'));
    }

    public function approve(Request $request, BookingCancellationSettlement $settlement): RedirectResponse
    {
        $this->ensureCanReview();

        $data = $request->validate([
            'review_note' => ['nullable', 'string', 'max:500'],
        ]);

        $settlement = $this->settlementService->approve($settlement, Auth::user(), $data['review_note'] ?? null);

        ActivityLogger::log(
            'cancellation.refund_approved',
            "Approved cancellation refund of {$settlement->refunded_amount} for booking {$settlement->booking->booking_number}",
            $settlement,
            [
                'booking_id' => $settlement->booking_id,
                'refunded_amount' => $settlement->refunded_amount,
                'retained_amount' => $settlement->retained_amount,
            ]
        );

        return back()->with('success', "Cancellation refund of {$settlement->refunded_amount} approved and processed for booking {$settlement->booking->booking_number}.");
    }

    public function reject(Request $request, BookingCancellationSettlement $settlement): RedirectResponse
    {
        $this->ensureCanReview();

        $data = $request->validate([
            'review_note' => ['required', 'string', 'max:500'],
        ]);

        $settlement = $this->settlementService->reject($settlement, Auth::user(), $data['review_note']);

        ActivityLogger::log(
            'cancellation.refund_rejected',
            "Rejected cancellation refund request for booking {$settlement->booking->booking_number}",
            $settlement,
            [
                'booking_id' => $settlement->booking_id,
                'retained_amount' => $settlement->retained_amount,
                'review_note' => $settlement->review_note,
            ]
        );

        return back()->with('success', "Cancellation refund request for booking {$settlement->booking->booking_number} rejected. No refund was processed.");
    }

    public function resubmit(Request $request, BookingCancellationSettlement $settlement): RedirectResponse
    {
        $data = $request->validate([
            'proposed_refund_amount' => ['required', 'numeric', 'min:0'],
            'cancellation_reason' => ['nullable', 'string', 'max:500'],
        ]);

        $new = $this->settlementService->resubmit(
            $settlement,
            (float) $data['proposed_refund_amount'],
            Auth::user(),
            $data['cancellation_reason'] ?? null
        );

        ActivityLogger::log(
            'cancellation.refund_resubmitted',
            "Resubmitted cancellation refund request for booking {$new->booking->booking_number}: proposed {$new->proposed_refund_amount}, retained {$new->retained_amount}",
            $new,
            [
                'booking_id' => $new->booking_id,
                'previous_settlement_id' => $settlement->id,
                'proposed_refund_amount' => $new->proposed_refund_amount,
                'retained_amount' => $new->retained_amount,
            ]
        );

        return back()->with('success', 'Cancellation refund request resubmitted for accountant approval.');
    }
}
