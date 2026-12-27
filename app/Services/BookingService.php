<?php

namespace App\Services;

use App\Models\Booking;
use App\Models\BookingCancellationSettlement;
use App\Models\BookingEarlyDeparture;
use App\Models\BookingGuest;
use App\Models\BookingRoom;
use App\Models\BookingRoomTransfer;
use App\Models\BookingTax;
use App\Models\HotelSetting;
use App\Models\Invoice;
use App\Models\InvoiceItem;
use App\Models\Room;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class BookingService
{
    public const EARLY_DEPARTURE_FEE_RATE = 0.20;

    public function __construct(
        protected TaxService $taxService,
        protected PaymentService $paymentService
    ) {}

    public function createBooking(array $data, User $actor): Booking
    {
        return DB::transaction(function () use ($data, $actor) {
            $checkIn = Carbon::parse($data['check_in_date'])->startOfDay();
            $checkOut = Carbon::parse($data['check_out_date'])->startOfDay();
            $nights = max(1, (int) $checkIn->diffInDays($checkOut));

            $roomIds = array_values(array_unique(array_map('intval', $data['room_ids'])));

            // Lock selected rooms in PostgreSQL to prevent race-condition double bookings
            $rooms = Room::whereIn('id', $roomIds)
                ->with('category')
                ->orderBy('id')
                ->lockForUpdate()
                ->get();

            if ($rooms->count() !== count($roomIds)) {
                throw ValidationException::withMessages(['room_ids' => 'One or more selected rooms do not exist.']);
            }

            foreach ($rooms as $room) {
                if (! $room->isAvailableForDates($checkIn->toDateString(), $checkOut->toDateString())) {
                    throw ValidationException::withMessages([
                        'room_ids' => "Room {$room->room_number} is not available for the selected dates.",
                    ]);
                }
            }

            $this->validateGuestCapacity(
                $rooms,
                (int) ($data['adults'] ?? 1),
                (int) ($data['children'] ?? 0)
            );

            $subtotal = 0.00;
            foreach ($rooms as $room) {
                $subtotal += round((float) $room->price_per_night * $nights, 2);
            }

            $discount = min($subtotal, max(0.00, round((float) ($data['discount_amount'] ?? 0), 2)));
            $taxableAmount = round($subtotal - $discount, 2);
            $gstType = $data['gst_type'] ?? 'intra_state';

            $taxResult = $this->taxService->calculateForAmount($taxableAmount, $gstType);
            $totalAmount = round($taxableAmount + $taxResult['total_tax'], 2);

            $setting = HotelSetting::first();
            $prefix = $setting?->booking_prefix ?? 'BK-';
            $status = $data['status'] ?? 'confirmed';

            $booking = Booking::create([
                'booking_number' => 'TMP-'.Str::uuid(),
                'customer_id' => $data['customer_id'],
                'created_by' => $actor->id,
                'check_in_date' => $checkIn->toDateString(),
                'check_out_date' => $checkOut->toDateString(),
                'nights' => $nights,
                'adults' => (int) ($data['adults'] ?? 1),
                'children' => (int) ($data['children'] ?? 0),
                'subtotal' => $subtotal,
                'discount_amount' => $discount,
                'taxable_amount' => $taxableAmount,
                'tax_amount' => $taxResult['total_tax'],
                'total_amount' => $totalAmount,
                'paid_amount' => 0.00,
                'balance_amount' => $totalAmount,
                'status' => $status,
                'gst_type' => $gstType,
                'special_requests' => $data['special_requests'] ?? null,
            ]);
            $booking->update([
                'booking_number' => $prefix.now()->format('Ymd').'-'.str_pad((string) $booking->id, 4, '0', STR_PAD_LEFT),
            ]);

            foreach ($rooms as $room) {
                $lineTotal = round((float) $room->price_per_night * $nights, 2);
                BookingRoom::create([
                    'booking_id' => $booking->id,
                    'room_id' => $room->id,
                    'price_per_night' => $room->price_per_night,
                    'nights' => $nights,
                    'line_total' => $lineTotal,
                ]);

                if (in_array($status, ['confirmed', 'pending'], true) && $room->status === 'available' && $checkIn->isToday()) {
                    $room->update(['status' => 'reserved']);
                }
            }

            foreach ($taxResult['lines'] as $taxLine) {
                BookingTax::create(array_merge(['booking_id' => $booking->id], $taxLine));
            }

            $this->syncGuests($booking, $data['guests'] ?? []);
            $invoice = $this->generateInvoice($booking, $rooms, $nights, $taxResult['lines']);

            $advanceAmount = round((float) ($data['advance_amount'] ?? 0), 2);
            if ($advanceAmount > 0 && ! empty($data['payment_method_id'])) {
                if ($advanceAmount > $totalAmount) {
                    throw ValidationException::withMessages([
                        'advance_amount' => 'Advance payment cannot exceed total booking amount.',
                    ]);
                }

                $this->paymentService->recordPayment([
                    'booking_id' => $booking->id,
                    'invoice_id' => $invoice->id,
                    'payment_method_id' => $data['payment_method_id'],
                    'payment_type' => 'advance',
                    'amount' => $advanceAmount,
                    'reference_number' => $data['reference_number'] ?? null,
                    'notes' => 'Advance payment at booking creation',
                ], $actor);
            }

            return $booking->fresh(['customer', 'bookingRooms.room', 'guests', 'taxes', 'payments', 'invoice']);
        });
    }

    public function updateBooking(Booking $booking, array $data, User $actor): Booking
    {
        return DB::transaction(function () use ($booking, $data) {
            $booking = Booking::where('id', $booking->id)->lockForUpdate()->firstOrFail();

            if (! in_array($booking->status, ['pending', 'confirmed'], true)) {
                throw ValidationException::withMessages([
                    'status' => 'Only pending or confirmed bookings can be modified.',
                ]);
            }

            $checkIn = Carbon::parse($data['check_in_date'])->startOfDay();
            $checkOut = Carbon::parse($data['check_out_date'])->startOfDay();
            $nights = max(1, (int) $checkIn->diffInDays($checkOut));

            $roomIds = array_values(array_unique(array_map('intval', $data['room_ids'])));
            $rooms = Room::whereIn('id', $roomIds)
                ->with('category')
                ->orderBy('id')
                ->lockForUpdate()
                ->get();

            if ($rooms->count() !== count($roomIds)) {
                throw ValidationException::withMessages(['room_ids' => 'One or more selected rooms do not exist.']);
            }

            foreach ($rooms as $room) {
                if (! $room->isAvailableForDates($checkIn->toDateString(), $checkOut->toDateString(), $booking->id)) {
                    throw ValidationException::withMessages([
                        'room_ids' => "Room {$room->room_number} is not available for the updated dates.",
                    ]);
                }
            }

            $this->validateGuestCapacity(
                $rooms,
                (int) ($data['adults'] ?? 1),
                (int) ($data['children'] ?? 0)
            );

            $subtotal = 0.00;
            foreach ($rooms as $room) {
                $subtotal += round((float) $room->price_per_night * $nights, 2);
            }

            $discount = min($subtotal, max(0.00, round((float) ($data['discount_amount'] ?? 0), 2)));
            $taxableAmount = round($subtotal - $discount, 2);
            $gstType = $data['gst_type'] ?? $booking->gst_type;
            $taxResult = $this->taxService->calculateForAmount($taxableAmount, $gstType);
            $totalAmount = round($taxableAmount + $taxResult['total_tax'], 2);

            if ($totalAmount < (float) $booking->paid_amount) {
                throw ValidationException::withMessages([
                    'discount_amount' => 'Updated booking total cannot be less than already paid amount.',
                ]);
            }

            // Release old rooms if no other active stay for today
            foreach ($booking->bookingRooms as $oldBr) {
                if ($oldBr->room && $oldBr->room->status === 'reserved') {
                    $hasOtherActive = BookingRoom::where('room_id', $oldBr->room->id)
                        ->where('booking_id', '!=', $booking->id)
                        ->whereHas('booking', fn ($q) => $q->whereIn('status', ['pending', 'confirmed', 'checked_in'])
                            ->where('check_in_date', '<=', now()->toDateString())
                            ->where('check_out_date', '>', now()->toDateString()))
                        ->exists();

                    if (! $hasOtherActive) {
                        $oldBr->room->update(['status' => 'available']);
                    }
                }
            }

            $booking->bookingRooms()->delete();
            $booking->taxes()->delete();

            $balance = max(0.00, round($totalAmount - (float) $booking->paid_amount, 2));

            $booking->update([
                'customer_id' => $data['customer_id'],
                'check_in_date' => $checkIn->toDateString(),
                'check_out_date' => $checkOut->toDateString(),
                'nights' => $nights,
                'adults' => (int) ($data['adults'] ?? 1),
                'children' => (int) ($data['children'] ?? 0),
                'subtotal' => $subtotal,
                'discount_amount' => $discount,
                'taxable_amount' => $taxableAmount,
                'tax_amount' => $taxResult['total_tax'],
                'total_amount' => $totalAmount,
                'balance_amount' => $balance,
                'gst_type' => $gstType,
                'special_requests' => $data['special_requests'] ?? null,
            ]);

            foreach ($rooms as $room) {
                BookingRoom::create([
                    'booking_id' => $booking->id,
                    'room_id' => $room->id,
                    'price_per_night' => $room->price_per_night,
                    'nights' => $nights,
                    'line_total' => round((float) $room->price_per_night * $nights, 2),
                ]);

                if ($room->status === 'available' && $checkIn->isToday()) {
                    $room->update(['status' => 'reserved']);
                }
            }

            foreach ($taxResult['lines'] as $taxLine) {
                BookingTax::create(array_merge(['booking_id' => $booking->id], $taxLine));
            }

            if (array_key_exists('guests', $data)) {
                $booking->guests()->delete();
                $this->syncGuests($booking, $data['guests'] ?? []);
            }

            $this->syncInvoice($booking, $rooms, $nights, $taxResult['lines']);

            return $booking->fresh(['customer', 'bookingRooms.room', 'guests', 'taxes', 'payments', 'invoice']);
        });
    }

    public function confirm(Booking $booking): Booking
    {
        return DB::transaction(function () use ($booking) {
            $booking = Booking::where('id', $booking->id)->lockForUpdate()->firstOrFail();

            if ($booking->status !== 'pending') {
                throw ValidationException::withMessages(['status' => 'Only pending bookings can be confirmed.']);
            }

            $booking->update(['status' => 'confirmed']);

            foreach ($booking->bookingRooms as $br) {
                if ($br->room && $br->room->status === 'available' && $booking->check_in_date->isToday()) {
                    $br->room->update(['status' => 'reserved']);
                }
            }

            return $booking->fresh();
        });
    }

    public function checkIn(Booking $booking, User $actor): Booking
    {
        return DB::transaction(function () use ($booking) {
            $booking = Booking::where('id', $booking->id)->lockForUpdate()->firstOrFail();

            if (! in_array($booking->status, ['pending', 'confirmed'], true)) {
                throw ValidationException::withMessages([
                    'status' => 'Only pending or confirmed bookings can be checked in.',
                ]);
            }

            if ($booking->check_in_date->toDateString() > now()->toDateString()) {
                throw ValidationException::withMessages([
                    'status' => 'Check-in is not allowed before the scheduled check-in date ('
                        .$booking->check_in_date->format('Y-m-d').').',
                ]);
            }

            if ($booking->check_out_date->toDateString() < now()->toDateString()) {
                throw ValidationException::withMessages([
                    'status' => 'Check-in is not allowed because the scheduled stay has already expired.',
                ]);
            }

            $roomIds = $booking->bookingRooms()->pluck('room_id')->all();
            $rooms = Room::whereIn('id', $roomIds)->orderBy('id')->lockForUpdate()->get();

            foreach ($rooms as $room) {
                if (in_array($room->status, ['occupied', 'maintenance'], true)) {
                    throw ValidationException::withMessages([
                        'status' => "Room {$room->room_number} is currently {$room->status} and cannot be checked in.",
                    ]);
                }

                $otherCheckedIn = BookingRoom::where('room_id', $room->id)
                    ->where('booking_id', '!=', $booking->id)
                    ->whereHas('booking', fn ($q) => $q->where('status', 'checked_in'))
                    ->exists();
                if ($otherCheckedIn) {
                    throw ValidationException::withMessages([
                        'status' => "Room {$room->room_number} already has an active checked-in booking.",
                    ]);
                }
            }

            $booking->update([
                'status' => 'checked_in',
                'actual_check_in_at' => now(),
            ]);

            foreach ($rooms as $room) {
                $room->update(['status' => 'occupied']);
            }

            return $booking->fresh();
        });
    }

    public function checkOut(Booking $booking, User $actor): Booking
    {
        return DB::transaction(function () use ($booking) {
            $booking = Booking::where('id', $booking->id)->lockForUpdate()->firstOrFail();

            if ($booking->status !== 'checked_in') {
                throw ValidationException::withMessages([
                    'status' => 'Only checked-in bookings can be checked out.',
                ]);
            }

            if (now()->toDateString() < $booking->check_out_date->toDateString()) {
                throw ValidationException::withMessages([
                    'status' => 'Early checkout before the scheduled checkout date must use the Early Departure workflow and apply the early departure fee.',
                ]);
            }

            $roomIds = $booking->bookingRooms()->pluck('room_id')->all();
            $rooms = Room::whereIn('id', $roomIds)->orderBy('id')->lockForUpdate()->get();

            $booking->update([
                'status' => 'checked_out',
                'actual_check_out_at' => now(),
            ]);

            foreach ($rooms as $room) {
                $room->update(['status' => 'cleaning']);
            }

            return $booking->fresh();
        });
    }

    public function cancel(Booking $booking, string $reason, User $actor, ?float $proposedRefundAmount = null): Booking
    {
        return DB::transaction(function () use ($booking, $reason, $actor, $proposedRefundAmount) {
            $booking = Booking::where('id', $booking->id)->lockForUpdate()->firstOrFail();

            if (in_array($booking->status, ['checked_in', 'checked_out', 'cancelled'], true)) {
                throw ValidationException::withMessages([
                    'status' => $booking->status === 'checked_in'
                        ? 'Checked-in bookings cannot be cancelled as an ordinary cancellation. Use the early departure or checkout workflow.'
                        : 'This booking cannot be cancelled in its current status.',
                ]);
            }

            // BUG-33: only confirmed bookings follow the manual refund-proposal workflow.
            // Pending bookings keep their existing cancellation behaviour.
            $isConfirmed = $booking->status === 'confirmed';

            $netPaid = 0.0;
            $proposedRefund = 0.0;
            $retained = 0.0;
            $originalPayments = [];
            $originalRefunds = [];
            $originalBooking = [];

            if ($isConfirmed) {
                $netPaid = $this->paymentService->netPaidAmount($booking);
                // When no explicit amount is supplied, propose the full net paid amount.
                // Nothing is refunded here — an accountant still has to approve the proposal.
                $proposedRefund = round((float) ($proposedRefundAmount ?? $netPaid), 2);

                if ($proposedRefund < 0) {
                    throw ValidationException::withMessages([
                        'proposed_refund_amount' => 'Proposed refund amount cannot be negative.',
                    ]);
                }

                if ((int) round($proposedRefund * 100) > (int) round($netPaid * 100)) {
                    throw ValidationException::withMessages([
                        'proposed_refund_amount' => 'Proposed refund amount cannot exceed the net paid amount of '.number_format($netPaid, 2).'.',
                    ]);
                }

                $retained = round($netPaid - $proposedRefund, 2);

                $originalPayments = $booking->payments()->orderBy('id')->get()->map(fn ($p) => [
                    'id' => $p->id,
                    'receipt_number' => $p->receipt_number,
                    'amount' => (string) $p->amount,
                    'status' => $p->status,
                    'payment_type' => $p->payment_type,
                    'paid_at' => optional($p->paid_at)->toDateTimeString(),
                ])->all();
                $originalRefunds = $booking->refunds()->orderBy('id')->get()->map(fn ($r) => [
                    'id' => $r->id,
                    'refund_number' => $r->refund_number,
                    'amount' => (string) $r->amount,
                    'reason' => $r->reason,
                    'refunded_at' => optional($r->refunded_at)->toDateTimeString(),
                ])->all();
                $originalBooking = [
                    'status' => $booking->status,
                    'total_amount' => (string) $booking->total_amount,
                    'paid_amount' => (string) $booking->paid_amount,
                    'balance_amount' => (string) $booking->balance_amount,
                ];
            }

            $booking->update([
                'status' => 'cancelled',
                'cancellation_reason' => $reason,
            ]);

            if ($isConfirmed) {
                // A cancelled booking is closed: nothing is owed by the customer anymore.
                $booking->update(['balance_amount' => 0.00]);

                if ($netPaid > 0) {
                    // Manual policy: record the proposal only. No refund is executed here —
                    // an accountant holding `payments.refund` must approve it first.
                    BookingCancellationSettlement::create([
                        'booking_id' => $booking->id,
                        'net_paid_amount' => $netPaid,
                        'proposed_refund_amount' => $proposedRefund,
                        'retained_amount' => $retained,
                        'status' => BookingCancellationSettlement::STATUS_PENDING,
                        'cancellation_reason' => $reason,
                        'requested_by' => $actor->id,
                        'requested_at' => now(),
                        'refunded_amount' => 0.00,
                        'details' => [
                            'original_booking' => $originalBooking,
                            'original_payments' => $originalPayments,
                            'original_refunds' => $originalRefunds,
                            'net_paid_amount' => $netPaid,
                            'proposed_refund_amount' => $proposedRefund,
                            'retained_amount' => $retained,
                        ],
                    ]);
                }
            }

            if ($booking->invoice) {
                $booking->invoice->update(['status' => 'void']);
            }

            foreach ($booking->bookingRooms as $br) {
                $room = $br->room;
                if ($room && in_array($room->status, ['reserved', 'occupied'], true)) {
                    $hasOtherActive = BookingRoom::where('room_id', $room->id)
                        ->where('booking_id', '!=', $booking->id)
                        ->whereHas('booking', fn ($q) => $q->whereIn('status', ['pending', 'confirmed', 'checked_in'])
                            ->where('check_in_date', '<=', now()->toDateString())
                            ->where('check_out_date', '>', now()->toDateString()))
                        ->exists();

                    if (! $hasOtherActive) {
                        $room->update(['status' => 'available']);
                    }
                }
            }

            return $booking->fresh();
        });
    }

    public function calculateEarlyDeparture(Booking $booking): array
    {
        return $this->buildEarlyDepartureCalculation($booking, now());
    }

    public function earlyDeparture(Booking $booking, string $reason, User $actor): Booking
    {
        $reason = trim($reason);
        if ($reason === '') {
            throw ValidationException::withMessages(['reason' => 'Early departure reason is required.']);
        }

        return DB::transaction(function () use ($booking, $reason, $actor) {
            $booking = Booking::where('id', $booking->id)->lockForUpdate()->firstOrFail();
            $departureAt = now();
            $calculation = $this->buildEarlyDepartureCalculation($booking, $departureAt);

            $originalRooms = $booking->bookingRooms()->with('room')->orderBy('id')->get();
            $originalTaxes = $booking->taxes()->orderBy('id')->get();
            $invoice = $booking->invoice()->first();
            $originalInvoiceItems = $invoice
                ? $invoice->items()->orderBy('id')->get()->map(fn ($item) => $item->toArray())->all()
                : [];
            $originalPayments = $booking->payments()->orderBy('id')->get()->map(fn ($payment) => $payment->toArray())->all();
            $originalRefunds = $booking->refunds()->orderBy('id')->get()->map(fn ($refund) => $refund->toArray())->all();

            $roomIds = $booking->bookingRooms()->pluck('room_id')->all();
            $rooms = Room::whereIn('id', $roomIds)->orderBy('id')->lockForUpdate()->get();

            $invoiceSubtotal = round($calculation['used_room_amount'] + $calculation['departure_fee_amount'], 2);

            $details = [
                'original_booking' => [
                    'check_in_date' => $booking->check_in_date?->toDateString(),
                    'check_out_date' => $booking->check_out_date?->toDateString(),
                    'nights' => (int) $booking->nights,
                    'subtotal' => (string) $booking->subtotal,
                    'discount_amount' => (string) $booking->discount_amount,
                    'taxable_amount' => (string) $booking->taxable_amount,
                    'tax_amount' => (string) $booking->tax_amount,
                    'total_amount' => (string) $booking->total_amount,
                    'paid_amount' => (string) $booking->paid_amount,
                    'balance_amount' => (string) $booking->balance_amount,
                    'status' => $booking->status,
                    'gst_type' => $booking->gst_type,
                ],
                'original_rooms' => $originalRooms->map(fn ($br) => [
                    'id' => $br->id,
                    'room_id' => $br->room_id,
                    'room_number' => $br->room?->room_number,
                    'price_per_night' => (string) $br->price_per_night,
                    'nights' => (int) $br->nights,
                    'line_total' => (string) $br->line_total,
                ])->all(),
                'original_taxes' => $originalTaxes->map(fn ($tax) => [
                    'tax_id' => $tax->tax_id,
                    'tax_name' => $tax->tax_name,
                    'tax_type' => $tax->tax_type,
                    'rate' => (string) $tax->rate,
                    'taxable_amount' => (string) $tax->taxable_amount,
                    'tax_amount' => (string) $tax->tax_amount,
                ])->all(),
                'original_invoice' => $invoice ? [
                    'id' => $invoice->id,
                    'invoice_number' => $invoice->invoice_number,
                    'subtotal' => (string) $invoice->subtotal,
                    'discount_amount' => (string) $invoice->discount_amount,
                    'tax_amount' => (string) $invoice->tax_amount,
                    'total_amount' => (string) $invoice->total_amount,
                    'status' => $invoice->status,
                ] : null,
                'original_invoice_items' => $originalInvoiceItems,
                'original_payments' => $originalPayments,
                'original_refunds' => $originalRefunds,
            ];

            $booking->update([
                'status' => 'checked_out',
                'actual_check_out_at' => $departureAt,
                'subtotal' => $invoiceSubtotal,
                'discount_amount' => $calculation['allocated_discount_amount'],
                'taxable_amount' => $calculation['final_taxable_amount'],
                'tax_amount' => $calculation['final_tax_amount'],
                'total_amount' => $calculation['final_total_amount'],
                'paid_amount' => $calculation['paid_amount'],
                'balance_amount' => $calculation['balance_due'],
            ]);

            $booking->taxes()->delete();
            foreach ($calculation['tax_lines'] as $taxLine) {
                BookingTax::create(array_merge(['booking_id' => $booking->id], $taxLine));
            }

            if ($invoice) {
                $invoice->update([
                    'subtotal' => $invoiceSubtotal,
                    'discount_amount' => $calculation['allocated_discount_amount'],
                    'tax_amount' => $calculation['final_tax_amount'],
                    'total_amount' => $calculation['final_total_amount'],
                ]);

                $invoice->items()->delete();
                $this->populateEarlyDepartureInvoiceItems($invoice, $calculation);
            }

            foreach ($rooms as $room) {
                $room->update(['status' => 'cleaning']);
            }

            $refundedAmount = 0.00;
            $remainingRefund = $calculation['refund_due'];
            if ($remainingRefund > 0) {
                foreach ($booking->payments()->whereIn('status', ['completed', 'refunded'])->orderBy('id')->get() as $payment) {
                    if ($remainingRefund <= 0) {
                        break;
                    }

                    $alreadyRefunded = (float) $payment->refunds()->sum('amount');
                    $refundable = round((float) $payment->amount - $alreadyRefunded, 2);
                    if ($refundable <= 0) {
                        continue;
                    }

                    $refundAmount = min($refundable, $remainingRefund);
                    $this->paymentService->processRefund(
                        $payment,
                        $refundAmount,
                        'Early departure refund: '.$reason,
                        $actor
                    );

                    $refundedAmount = round($refundedAmount + $refundAmount, 2);
                    $remainingRefund = round($remainingRefund - $refundAmount, 2);
                }

                if ($remainingRefund > 0) {
                    throw ValidationException::withMessages([
                        'status' => 'Unable to allocate the early departure refund across existing payments.',
                    ]);
                }
            }

            $completedPaid = (float) $booking->payments()->whereIn('status', ['completed', 'refunded'])->sum('amount');
            $totalRefunded = (float) $booking->refunds()->sum('amount');
            $netPaid = max(0.00, round($completedPaid - $totalRefunded, 2));
            $balance = max(0.00, round($calculation['final_total_amount'] - $netPaid, 2));
            $invoiceStatus = $balance <= 0.00 ? 'paid' : ($netPaid > 0 ? 'partial' : 'unpaid');

            $booking->update([
                'paid_amount' => $netPaid,
                'balance_amount' => $balance,
            ]);

            if ($invoice) {
                $invoice->refresh();
                if ($invoice->status !== 'void') {
                    $invoice->update(['status' => $invoiceStatus]);
                }
            }

            $details['final_invoice_status'] = $invoice ? $invoice->fresh()->status : null;
            $details['final_booking_status'] = 'checked_out';

            $record = BookingEarlyDeparture::create([
                'booking_id' => $booking->id,
                'original_check_out_date' => $booking->check_out_date->toDateString(),
                'departed_at' => $departureAt,
                'booked_nights' => $calculation['booked_nights'],
                'actual_nights' => $calculation['actual_nights'],
                'unused_nights' => $calculation['unused_nights'],
                'original_subtotal' => $calculation['original_subtotal'],
                'original_discount_amount' => $calculation['original_discount_amount'],
                'original_tax_amount' => $calculation['original_tax_amount'],
                'original_total_amount' => $calculation['original_total_amount'],
                'used_room_amount' => $calculation['used_room_amount'],
                'unused_room_amount' => $calculation['unused_room_amount'],
                'allocated_discount_amount' => $calculation['allocated_discount_amount'],
                'unused_discount_amount' => $calculation['unused_discount_amount'],
                'used_nights_amount' => $calculation['used_nights_amount'],
                'unused_nights_amount' => $calculation['unused_nights_amount'],
                'departure_fee_rate' => $calculation['departure_fee_rate'],
                'departure_fee_amount' => $calculation['departure_fee_amount'],
                'final_taxable_amount' => $calculation['final_taxable_amount'],
                'final_tax_amount' => $calculation['final_tax_amount'],
                'final_total_amount' => $calculation['final_total_amount'],
                'paid_amount_before' => $calculation['paid_amount'],
                'refund_due_amount' => $calculation['refund_due'],
                'refunded_amount' => $refundedAmount,
                'balance_due_amount' => $balance,
                'reason' => $reason,
                'processed_by' => $actor->id,
                'details' => $details,
            ]);

            ActivityLogger::log('booking.early_departure', "Early departure processed for booking {$booking->booking_number}", $booking, [
                'early_departure_id' => $record->id,
                'booked_nights' => $calculation['booked_nights'],
                'actual_nights' => $calculation['actual_nights'],
                'unused_nights' => $calculation['unused_nights'],
                'unused_nights_amount' => $calculation['unused_nights_amount'],
                'departure_fee_amount' => $calculation['departure_fee_amount'],
                'final_total_amount' => $calculation['final_total_amount'],
                'refund_due' => $calculation['refund_due'],
                'refunded_amount' => $refundedAmount,
                'balance_due' => $balance,
                'reason' => $reason,
            ]);

            return $booking->fresh([
                'bookingRooms.room',
                'earlyDeparture.processedBy',
                'invoice.items',
                'payments',
                'refunds',
            ]);
        });
    }

    protected function buildEarlyDepartureCalculation(Booking $booking, Carbon $departureAt): array
    {
        if ($booking->status !== 'checked_in') {
            throw ValidationException::withMessages([
                'status' => 'Only checked-in bookings can use the early departure workflow.',
            ]);
        }

        $bookedNights = (int) $booking->nights;
        $bookingRooms = $booking->bookingRooms()->with('room')->orderBy('id')->get();

        if ($bookedNights <= 0 || $bookingRooms->isEmpty()) {
            throw ValidationException::withMessages([
                'status' => 'Booking has no room nights available for early departure calculation.',
            ]);
        }

        $departureDate = $departureAt->copy()->startOfDay();
        $scheduledCheckOut = $booking->check_out_date->copy()->startOfDay();

        if ($departureDate->greaterThanOrEqualTo($scheduledCheckOut)) {
            throw ValidationException::withMessages([
                'status' => 'Early departure is only available before the scheduled checkout date. Use the normal checkout workflow.',
            ]);
        }

        $actualCheckInSource = ($booking->actual_check_in_at ?? $booking->check_in_date)->copy()->startOfDay();
        $calculatedCalendarNights = $actualCheckInSource->lt($departureDate)
            ? (int) round($actualCheckInSource->diffInDays($departureDate))
            : 0;
        $actualNights = min($bookedNights, max(1, $calculatedCalendarNights));
        $unusedNights = $bookedNights - $actualNights;

        $originalRoomSubtotal = 0.00;
        $usedRoomAmount = 0.00;
        $unusedRoomAmount = 0.00;
        $usedRoomLines = [];

        foreach ($bookingRooms as $bookingRoom) {
            $rate = (float) $bookingRoom->price_per_night;
            $lineTotal = round((float) $bookingRoom->line_total, 2);
            $usedAmount = min($lineTotal, round($rate * $actualNights, 2));
            $unusedAmount = max(0.00, round($lineTotal - $usedAmount, 2));

            $originalRoomSubtotal = round($originalRoomSubtotal + $lineTotal, 2);
            $usedRoomAmount = round($usedRoomAmount + $usedAmount, 2);
            $unusedRoomAmount = round($unusedRoomAmount + $unusedAmount, 2);

            $usedRoomLines[] = [
                'room_number' => $bookingRoom->room?->room_number ?? 'Room #'.$bookingRoom->room_id,
                'room_type' => $bookingRoom->room?->room_type ?? '',
                'nights' => $actualNights,
                'unit_price' => $rate,
                'total_price' => $usedAmount,
            ];
        }

        $originalDiscount = round((float) $booking->discount_amount, 2);
        $allocatedDiscount = $originalRoomSubtotal > 0
            ? min($usedRoomAmount, round($originalDiscount * ($usedRoomAmount / $originalRoomSubtotal), 2))
            : 0.00;
        $unusedDiscount = max(0.00, round($originalDiscount - $allocatedDiscount, 2));

        $usedNightsAmount = max(0.00, round($usedRoomAmount - $allocatedDiscount, 2));
        $unusedNightsAmount = max(0.00, round($unusedRoomAmount - $unusedDiscount, 2));
        $departureFee = round($unusedNightsAmount * self::EARLY_DEPARTURE_FEE_RATE, 2);
        $finalTaxable = round($usedNightsAmount + $departureFee, 2);

        $taxLines = [];
        $finalTaxAmount = 0.00;
        foreach ($booking->taxes()->orderBy('id')->get() as $tax) {
            $taxAmount = round($finalTaxable * (float) $tax->rate / 100, 2);
            $taxLines[] = [
                'tax_id' => $tax->tax_id,
                'tax_name' => $tax->tax_name,
                'tax_type' => $tax->tax_type,
                'rate' => (float) $tax->rate,
                'taxable_amount' => $finalTaxable,
                'tax_amount' => $taxAmount,
            ];
            $finalTaxAmount = round($finalTaxAmount + $taxAmount, 2);
        }

        $finalTotal = round($finalTaxable + $finalTaxAmount, 2);
        $paidAmount = round((float) $booking->paid_amount, 2);
        $refundDue = max(0.00, round($paidAmount - $finalTotal, 2));
        $balanceDue = max(0.00, round($finalTotal - $paidAmount, 2));

        return [
            'departure_at' => $departureAt,
            'booked_nights' => $bookedNights,
            'actual_nights' => $actualNights,
            'unused_nights' => $unusedNights,
            'original_subtotal' => round((float) $booking->subtotal, 2),
            'original_discount_amount' => $originalDiscount,
            'original_tax_amount' => round((float) $booking->tax_amount, 2),
            'original_total_amount' => round((float) $booking->total_amount, 2),
            'used_room_amount' => $usedRoomAmount,
            'unused_room_amount' => $unusedRoomAmount,
            'allocated_discount_amount' => $allocatedDiscount,
            'unused_discount_amount' => $unusedDiscount,
            'used_nights_amount' => $usedNightsAmount,
            'unused_nights_amount' => $unusedNightsAmount,
            'departure_fee_rate' => self::EARLY_DEPARTURE_FEE_RATE * 100,
            'departure_fee_amount' => $departureFee,
            'final_taxable_amount' => $finalTaxable,
            'final_tax_amount' => $finalTaxAmount,
            'final_total_amount' => $finalTotal,
            'paid_amount' => $paidAmount,
            'refund_due' => $refundDue,
            'balance_due' => $balanceDue,
            'tax_lines' => $taxLines,
            'used_room_lines' => $usedRoomLines,
        ];
    }

    protected function populateEarlyDepartureInvoiceItems(Invoice $invoice, array $calculation): void
    {
        foreach ($calculation['used_room_lines'] as $line) {
            if ($line['nights'] <= 0) {
                continue;
            }

            InvoiceItem::create([
                'invoice_id' => $invoice->id,
                'description' => "Room {$line['room_number']} ({$line['room_type']}) - {$line['nights']} night(s) (early departure)",
                'quantity' => $line['nights'],
                'unit_price' => $line['unit_price'],
                'total_price' => $line['total_price'],
            ]);
        }

        if ($calculation['departure_fee_amount'] > 0) {
            InvoiceItem::create([
                'invoice_id' => $invoice->id,
                'description' => 'Early departure fee (20% of unused nights)',
                'quantity' => 1,
                'unit_price' => $calculation['departure_fee_amount'],
                'total_price' => $calculation['departure_fee_amount'],
            ]);
        }

        foreach ($calculation['tax_lines'] as $taxLine) {
            InvoiceItem::create([
                'invoice_id' => $invoice->id,
                'description' => "{$taxLine['tax_name']} ({$taxLine['rate']}%)",
                'quantity' => 1,
                'unit_price' => $taxLine['tax_amount'],
                'total_price' => $taxLine['tax_amount'],
            ]);
        }
    }

    public function transferRoom(Booking $booking, int $fromRoomId, int $toRoomId, string $reason, User $actor, bool $markSourceMaintenance = false): Booking
    {
        return DB::transaction(function () use ($booking, $fromRoomId, $toRoomId, $reason, $actor, $markSourceMaintenance) {
            $booking = Booking::where('id', $booking->id)->lockForUpdate()->firstOrFail();

            if (! in_array($booking->status, ['pending', 'confirmed', 'checked_in'], true)) {
                throw ValidationException::withMessages([
                    'status' => 'Only pending, confirmed, or checked-in bookings can be transferred.',
                ]);
            }

            if ($fromRoomId === $toRoomId) {
                throw ValidationException::withMessages([
                    'to_room_id' => 'Destination room must be different from the source room.',
                ]);
            }

            $bookingRoom = $booking->bookingRooms()->where('room_id', $fromRoomId)->first();
            if (! $bookingRoom) {
                throw ValidationException::withMessages([
                    'from_room_id' => 'The selected source room is not assigned to this booking.',
                ]);
            }

            if ($booking->bookingRooms()->where('room_id', $toRoomId)->exists()) {
                throw ValidationException::withMessages([
                    'to_room_id' => 'The destination room is already assigned to this booking.',
                ]);
            }

            $lockedRooms = Room::whereIn('id', [$fromRoomId, $toRoomId])
                ->orderBy('id')
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            $fromRoom = $lockedRooms->get($fromRoomId);
            $toRoom = $lockedRooms->get($toRoomId);

            if (! $fromRoom || ! $toRoom) {
                throw ValidationException::withMessages([
                    'to_room_id' => 'One or more selected rooms do not exist.',
                ]);
            }

            $checkIn = $booking->check_in_date->toDateString();
            $checkOut = $booking->check_out_date->toDateString();

            if (! $toRoom->is_active || $toRoom->status === 'maintenance') {
                throw ValidationException::withMessages([
                    'to_room_id' => "Room {$toRoom->room_number} is not active or is under maintenance.",
                ]);
            }

            if ($booking->status === 'checked_in' && $toRoom->status !== 'available') {
                throw ValidationException::withMessages([
                    'to_room_id' => "Room {$toRoom->room_number} is currently {$toRoom->status} and cannot be used for an immediate transfer.",
                ]);
            }

            if (! $toRoom->isAvailableForDates($checkIn, $checkOut, $booking->id)) {
                throw ValidationException::withMessages([
                    'to_room_id' => "Room {$toRoom->room_number} is not available for the booking dates.",
                ]);
            }

            $hasOtherActiveStay = BookingRoom::where('room_id', $fromRoom->id)
                ->where('booking_id', '!=', $booking->id)
                ->whereHas('booking', fn ($q) => $q->whereIn('status', ['pending', 'confirmed', 'checked_in'])
                    ->where('check_in_date', '<=', now()->toDateString())
                    ->where('check_out_date', '>', now()->toDateString()))
                ->exists();

            if ($markSourceMaintenance && $hasOtherActiveStay) {
                throw ValidationException::withMessages([
                    'from_room_id' => "Room {$fromRoom->room_number} has another active stay and cannot be marked as maintenance.",
                ]);
            }

            $fromPrice = $bookingRoom->price_per_night;
            $toPrice = $toRoom->price_per_night;

            // Preserve original pricing and booking financials; only the room assignment moves.
            $bookingRoom->update(['room_id' => $toRoom->id]);

            if ($booking->status === 'checked_in') {
                $toRoom->update(['status' => 'occupied']);

                if (! $hasOtherActiveStay) {
                    $fromRoom->update(['status' => $markSourceMaintenance ? 'maintenance' : 'cleaning']);
                }
            } else {
                if ($booking->check_in_date->isToday() && $toRoom->status === 'available') {
                    $toRoom->update(['status' => 'reserved']);
                }

                if ($markSourceMaintenance) {
                    $fromRoom->update(['status' => 'maintenance']);
                } elseif ($fromRoom->status === 'reserved' && ! $hasOtherActiveStay) {
                    $fromRoom->update(['status' => 'available']);
                }
            }

            $transfer = BookingRoomTransfer::create([
                'booking_id' => $booking->id,
                'from_room_id' => $fromRoom->id,
                'to_room_id' => $toRoom->id,
                'from_price_per_night' => $fromPrice,
                'to_price_per_night' => $toPrice,
                'rate_preserved' => true,
                'reason' => $reason,
                'transferred_by' => $actor->id,
                'transferred_at' => now(),
            ]);

            ActivityLogger::log('booking.room_transferred', "Transferred booking {$booking->booking_number} from Room {$fromRoom->room_number} to Room {$toRoom->room_number}", $booking, [
                'transfer_id' => $transfer->id,
                'from_room_id' => $fromRoom->id,
                'from_room_number' => $fromRoom->room_number,
                'to_room_id' => $toRoom->id,
                'to_room_number' => $toRoom->room_number,
                'from_price_per_night' => $fromPrice,
                'to_price_per_night' => $toPrice,
                'rate_preserved' => true,
                'reason' => $reason,
                'mark_source_maintenance' => $markSourceMaintenance,
                'booking_status' => $booking->status,
            ]);

            return $booking->fresh(['bookingRooms.room', 'roomTransfers']);
        });
    }

    protected function validateGuestCapacity($rooms, int $adults, int $children): void
    {
        $adultCapacity = 0;
        $childCapacity = 0;

        foreach ($rooms as $room) {
            $adultCapacity += (int) ($room->category?->max_adults ?? 0);
            $childCapacity += (int) ($room->category?->max_children ?? 0);
        }

        $errors = [];

        if ($adults > $adultCapacity) {
            $errors['adults'] = "Selected rooms accommodate at most {$adultCapacity} adults.";
        }

        if ($children > $childCapacity) {
            $errors['children'] = "Selected rooms accommodate at most {$childCapacity} children.";
        }

        if ($errors !== []) {
            throw ValidationException::withMessages($errors);
        }
    }

    protected function syncGuests(Booking $booking, array $guests): void
    {
        foreach ($guests as $guest) {
            if (! empty($guest['name'])) {
                BookingGuest::create([
                    'booking_id' => $booking->id,
                    'name' => $guest['name'],
                    'age' => $guest['age'] ?? null,
                    'id_proof_type' => $guest['id_proof_type'] ?? null,
                    'id_proof_number' => $guest['id_proof_number'] ?? null,
                ]);
            }
        }
    }

    protected function generateInvoice(Booking $booking, $rooms, int $nights, array $taxLines): Invoice
    {
        $setting = HotelSetting::first();
        $prefix = $setting?->invoice_prefix ?? 'INV-';

        $invoice = Invoice::create([
            'invoice_number' => 'TMP-'.Str::uuid(),
            'booking_id' => $booking->id,
            'customer_id' => $booking->customer_id,
            'issued_at' => now(),
            'due_at' => $booking->check_out_date,
            'subtotal' => $booking->subtotal,
            'discount_amount' => $booking->discount_amount,
            'tax_amount' => $booking->tax_amount,
            'total_amount' => $booking->total_amount,
            'status' => 'unpaid',
        ]);
        $invoice->update([
            'invoice_number' => $prefix.now()->format('Ymd').'-'.str_pad((string) $invoice->id, 4, '0', STR_PAD_LEFT),
        ]);

        $this->populateInvoiceItems($invoice, $rooms, $nights, $taxLines);

        return $invoice;
    }

    protected function syncInvoice(Booking $booking, $rooms, int $nights, array $taxLines): void
    {
        $invoice = $booking->invoice;
        if (! $invoice) {
            $this->generateInvoice($booking, $rooms, $nights, $taxLines);

            return;
        }

        $balance = max(0.00, round((float) $booking->total_amount - (float) $booking->paid_amount, 2));
        $status = $balance <= 0.00 ? 'paid' : ((float) $booking->paid_amount > 0 ? 'partial' : 'unpaid');

        $invoice->update([
            'customer_id' => $booking->customer_id,
            'due_at' => $booking->check_out_date,
            'subtotal' => $booking->subtotal,
            'discount_amount' => $booking->discount_amount,
            'tax_amount' => $booking->tax_amount,
            'total_amount' => $booking->total_amount,
            'status' => $status,
        ]);

        $invoice->items()->delete();
        $this->populateInvoiceItems($invoice, $rooms, $nights, $taxLines);
    }

    protected function populateInvoiceItems(Invoice $invoice, $rooms, int $nights, array $taxLines): void
    {
        foreach ($rooms as $room) {
            InvoiceItem::create([
                'invoice_id' => $invoice->id,
                'description' => "Room {$room->room_number} ({$room->room_type}) - {$nights} night(s)",
                'quantity' => $nights,
                'unit_price' => $room->price_per_night,
                'total_price' => round((float) $room->price_per_night * $nights, 2),
            ]);
        }

        foreach ($taxLines as $line) {
            InvoiceItem::create([
                'invoice_id' => $invoice->id,
                'description' => "{$line['tax_name']} ({$line['rate']}%)",
                'quantity' => 1,
                'unit_price' => $line['tax_amount'],
                'total_price' => $line['tax_amount'],
            ]);
        }
    }
}
