<?php

namespace App\Services;

use App\Models\Booking;
use App\Models\BookingGuest;
use App\Models\BookingRoom;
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
            $rooms = Room::whereIn('id', $roomIds)->orderBy('id')->lockForUpdate()->get();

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

    public function cancel(Booking $booking, string $reason, User $actor): Booking
    {
        return DB::transaction(function () use ($booking, $reason) {
            $booking = Booking::where('id', $booking->id)->lockForUpdate()->firstOrFail();

            if (in_array($booking->status, ['checked_out', 'cancelled'], true)) {
                throw ValidationException::withMessages([
                    'status' => 'This booking cannot be cancelled in its current status.',
                ]);
            }

            $booking->update([
                'status' => 'cancelled',
                'cancellation_reason' => $reason,
            ]);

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
