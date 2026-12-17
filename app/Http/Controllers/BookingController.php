<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreBookingRequest;
use App\Models\Booking;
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
            'refunds',
            'invoice.items',
        ]);

        $paymentMethods = PaymentMethod::where('is_active', true)->get();

        return view('bookings.show', compact('booking', 'paymentMethods'));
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
        ]);

        $this->bookingService->cancel($booking, $data['cancellation_reason'], Auth::user());
        ActivityLogger::log('booking.cancelled', "Cancelled booking {$booking->booking_number}", $booking);

        return back()->with('success', "Booking {$booking->booking_number} has been cancelled.");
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
