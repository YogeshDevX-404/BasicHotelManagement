<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreBookingRequest;
use App\Http\Requests\TransferBookingRoomRequest;
use App\Models\Booking;
use App\Models\BookingCancellationSettlement;
use App\Models\Customer;
use App\Models\PaymentMethod;
use App\Models\Room;
use App\Models\RoomCategory;
use App\Models\Tax;
use App\Services\ActivityLogger;
use App\Services\BookingService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class BookingController extends Controller
{
    public function __construct(protected BookingService $bookingService) {}

    public function index(Request $request): View
    {
        $query = Booking::with(['customer', 'bookingRooms.room'])->latest();

        if ($request->filled('search')) {
            $term = '%'.$request->string('search').'%';
            $query->where(function ($q) use ($term) {
                $q->whereLike('booking_number', $term)
                    ->orWhereHas('customer', fn ($cq) => $cq->whereLike('full_name', $term)->orWhereLike('phone', $term));
            });
        }

        if ($request->filled('status')) {
            $query->where('status', $request->string('status'));
        }

        if ($request->filled('from_date')) {
            $query->whereDate('check_in_date', '>=', $request->date('from_date'));
        }

        if ($request->filled('to_date')) {
            $query->whereDate('check_out_date', '<=', $request->date('to_date'));
        }

        $bookings = $query->paginate(15)->withQueryString();

        return view('bookings.index', compact('bookings'));
    }

    public function create(Request $request): View
    {
        $customers = Customer::orderBy('full_name')->get();
        $categories = RoomCategory::where('is_active', true)->orderBy('name')->get();
        $checkIn = $request->string('check_in_date', now()->toDateString())->toString();
        $checkOut = $request->string('check_out_date', now()->addDay()->toDateString())->toString();
        $preselectedRoomId = $request->integer('room_id');
        $preselectedCustomerId = $request->integer('customer_id');

        $rooms = Room::with('category')
            ->where('is_active', true)
            ->where('status', '!=', 'maintenance')
            ->orderBy('room_number')
            ->get()
            ->filter(fn (Room $r) => $r->isAvailableForDates($checkIn, $checkOut))
            ->values();

        $paymentMethods = PaymentMethod::where('is_active', true)->orderBy('name')->get();
        $taxes = Tax::active()->get();

        return view('bookings.create', compact(
            'customers',
            'categories',
            'rooms',
            'paymentMethods',
            'taxes',
            'checkIn',
            'checkOut',
            'preselectedRoomId',
            'preselectedCustomerId'
        ));
    }

    public function availableRooms(Request $request): JsonResponse
    {
        $request->validate([
            'check_in_date' => ['required', 'date'],
            'check_out_date' => ['required', 'date', 'after:check_in_date'],
            'category_id' => ['nullable', 'integer'],
            'ignore_booking_id' => ['nullable', 'integer'],
        ]);

        $checkIn = $request->string('check_in_date')->toString();
        $checkOut = $request->string('check_out_date')->toString();
        $ignoreId = $request->filled('ignore_booking_id') ? $request->integer('ignore_booking_id') : null;

        $rooms = Room::with('category')
            ->where('is_active', true)
            ->where('status', '!=', 'maintenance')
            ->when($request->filled('category_id'), fn ($q) => $q->where('room_category_id', $request->integer('category_id')))
            ->orderBy('room_number')
            ->get()
            ->filter(fn (Room $r) => $r->isAvailableForDates($checkIn, $checkOut, $ignoreId))
            ->values();

        return response()->json(['rooms' => $rooms]);
    }

    public function store(StoreBookingRequest $request): RedirectResponse
    {
        $booking = $this->bookingService->createBooking($request->validated(), Auth::user());

        ActivityLogger::log('booking.created', "Created booking {$booking->booking_number}", $booking);

        return redirect()->route('bookings.show', $booking)
            ->with('success', "Booking {$booking->booking_number} created successfully.");
    }

    public function show(Booking $booking): View
    {
        $booking->load([
            'customer',
            'creator',
            'bookingRooms.room.category',
            'guests',
            'taxes',
            'payments.paymentMethod',
            'refunds' => fn ($q) => $q->with('processor')->orderBy('id'),
            'invoice.items',
            'earlyDeparture.processedBy',
            'cancellationSettlements' => fn ($q) => $q->with(['requestedBy', 'reviewedBy', 'refunds', 'previousSettlement'])->orderBy('id'),
            'roomTransfers' => fn ($q) => $q->with(['fromRoom', 'toRoom', 'transferredBy'])->latest('transferred_at'),
        ]);

        $paymentMethods = PaymentMethod::where('is_active', true)->get();

        $transferableRooms = collect();
        if (in_array($booking->status, ['pending', 'confirmed', 'checked_in'], true)) {
            $assignedRoomIds = $booking->bookingRooms->pluck('room_id')->all();
            $query = Room::with('category')
                ->where('is_active', true)
                ->where('status', '!=', 'maintenance');

            if ($booking->status === 'checked_in') {
                $query->where('status', 'available');
            }

            $transferableRooms = $query->orderBy('room_number')->get()
                ->filter(fn (Room $room) => ! in_array($room->id, $assignedRoomIds, true))
                ->filter(fn (Room $room) => $room->isAvailableForDates(
                    $booking->check_in_date->toDateString(),
                    $booking->check_out_date->toDateString(),
                    $booking->id
                ))
                ->values();
        }

        return view('bookings.show', compact('booking', 'paymentMethods', 'transferableRooms'));
    }

    public function edit(Booking $booking): View|RedirectResponse
    {
        if (! in_array($booking->status, ['pending', 'confirmed'], true)) {
            return redirect()->route('bookings.show', $booking)
                ->withErrors(['error' => 'Only pending or confirmed bookings can be edited.']);
        }

        $booking->load(['bookingRooms.room', 'guests']);
        $customers = Customer::orderBy('full_name')->get();
        $categories = RoomCategory::where('is_active', true)->orderBy('name')->get();
        $taxes = Tax::active()->get();

        $rooms = Room::with('category')
            ->where('is_active', true)
            ->where('status', '!=', 'maintenance')
            ->orderBy('room_number')
            ->get()
            ->filter(fn (Room $r) => $r->isAvailableForDates(
                $booking->check_in_date->toDateString(),
                $booking->check_out_date->toDateString(),
                $booking->id
            ))
            ->values();

        return view('bookings.edit', compact('booking', 'customers', 'categories', 'rooms', 'taxes'));
    }

    public function update(StoreBookingRequest $request, Booking $booking): RedirectResponse
    {
        $booking = $this->bookingService->updateBooking($booking, $request->validated(), Auth::user());
        ActivityLogger::log('booking.updated', "Updated booking {$booking->booking_number}", $booking);

        return redirect()->route('bookings.show', $booking)
            ->with('success', "Booking {$booking->booking_number} updated.");
    }

    public function confirm(Booking $booking): RedirectResponse
    {
        $this->bookingService->confirm($booking);
        ActivityLogger::log('booking.confirmed', "Confirmed booking {$booking->booking_number}", $booking);

        return back()->with('success', "Booking {$booking->booking_number} confirmed.");
    }

    public function checkIn(Booking $booking): RedirectResponse
    {
        $this->bookingService->checkIn($booking, Auth::user());
        ActivityLogger::log('booking.checkin', "Checked in booking {$booking->booking_number}", $booking);

        return back()->with('success', "Booking {$booking->booking_number} checked in.");
    }

    public function checkOut(Booking $booking): RedirectResponse
    {
        $this->bookingService->checkOut($booking, Auth::user());
        ActivityLogger::log('booking.checkout', "Checked out booking {$booking->booking_number}", $booking);

        return back()->with('success', "Booking {$booking->booking_number} checked out. Room marked for cleaning.");
    }

    public function cancel(Request $request, Booking $booking): RedirectResponse
    {
        $data = $request->validate([
            'cancellation_reason' => ['required', 'string', 'max:500'],
            'proposed_refund_amount' => ['nullable', 'numeric', 'min:0'],
        ]);

        $proposedRefund = array_key_exists('proposed_refund_amount', $data) && $data['proposed_refund_amount'] !== null
            ? (float) $data['proposed_refund_amount']
            : null;

        $booking = $this->bookingService->cancel($booking, $data['cancellation_reason'], Auth::user(), $proposedRefund);
        ActivityLogger::log('booking.cancelled', "Cancelled booking {$booking->booking_number}", $booking);

        $pendingSettlement = $booking->cancellationSettlements()
            ->where('status', BookingCancellationSettlement::STATUS_PENDING)
            ->latest('id')
            ->first();

        if ($pendingSettlement) {
            ActivityLogger::log(
                'cancellation.refund_requested',
                "Cancellation refund request for booking {$booking->booking_number}: proposed {$pendingSettlement->proposed_refund_amount}, retained {$pendingSettlement->retained_amount}",
                $pendingSettlement,
                [
                    'booking_id' => $booking->id,
                    'net_paid_amount' => $pendingSettlement->net_paid_amount,
                    'proposed_refund_amount' => $pendingSettlement->proposed_refund_amount,
                    'retained_amount' => $pendingSettlement->retained_amount,
                ]
            );

            return back()->with('success', "Booking {$booking->booking_number} has been cancelled. Refund request of {$pendingSettlement->proposed_refund_amount} is pending accountant approval.");
        }

        return back()->with('success', "Booking {$booking->booking_number} has been cancelled.");
    }

    public function earlyDeparturePreview(Booking $booking): View|RedirectResponse
    {
        if ($booking->status !== 'checked_in') {
            return redirect()->route('bookings.show', $booking)
                ->withErrors(['status' => 'Only checked-in bookings can use the early departure workflow.']);
        }

        try {
            $calculation = $this->bookingService->calculateEarlyDeparture($booking);
        } catch (ValidationException $e) {
            return redirect()->route('bookings.show', $booking)->withErrors($e->errors());
        }

        $booking->load(['customer', 'bookingRooms.room', 'taxes', 'payments.paymentMethod', 'earlyDeparture']);

        return view('bookings.early_departure', compact('booking', 'calculation'));
    }

    public function earlyDeparture(Request $request, Booking $booking): RedirectResponse
    {
        $data = $request->validate([
            'reason' => ['required', 'string', 'max:500'],
        ]);

        $booking = $this->bookingService->earlyDeparture($booking, $data['reason'], Auth::user());

        return redirect()->route('bookings.show', $booking)
            ->with('success', "Early departure processed for booking {$booking->booking_number}.");
    }

    public function transferRoom(TransferBookingRoomRequest $request, Booking $booking): RedirectResponse
    {
        $data = $request->validated();

        $this->bookingService->transferRoom(
            $booking,
            (int) $data['from_room_id'],
            (int) $data['to_room_id'],
            $data['reason'],
            Auth::user(),
            (bool) ($data['mark_source_maintenance'] ?? false)
        );

        return back()->with('success', 'Room transfer recorded successfully.');
    }

    public function invoicePdf(Booking $booking)
    {
        $booking->load(['customer.city', 'customer.state', 'customer.country', 'bookingRooms.room', 'taxes', 'invoice.items', 'payments.paymentMethod']);
        $pdf = Pdf::loadView('invoices.pdf', compact('booking'));

        return $pdf->download("Invoice-{$booking->booking_number}.pdf");
    }

    public function invoicePrint(Booking $booking): View
    {
        $booking->load(['customer.city', 'customer.state', 'customer.country', 'bookingRooms.room.category', 'taxes', 'invoice.items', 'payments.paymentMethod']);

        return view('invoices.print', compact('booking'));
    }
}
