<?php

namespace App\Http\Controllers;

use App\Http\Requests\StorePaymentRequest;
use App\Models\Booking;
use App\Models\Invoice;
use App\Models\Payment;
use App\Models\PaymentMethod;
use App\Models\Refund;
use App\Services\ActivityLogger;
use App\Services\PaymentService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class PaymentController extends Controller
{
    public function __construct(protected PaymentService $paymentService) {}

    public function index(Request $request): View
    {
        $query = Payment::with(['booking', 'customer', 'paymentMethod', 'receiver', 'refunds'])
            ->latest('paid_at');

        if ($request->filled('search')) {
            $term = '%'.$request->string('search').'%';
            $query->where(fn ($q) => $q->whereLike('receipt_number', $term)
                ->orWhereHas('customer', fn ($cq) => $cq->whereLike('full_name', $term))
                ->orWhereHas('booking', fn ($bq) => $bq->whereLike('booking_number', $term)));
        }

        if ($request->filled('payment_method_id')) {
            $query->where('payment_method_id', $request->integer('payment_method_id'));
        }

        if ($request->filled('status')) {
            $query->where('status', $request->string('status'));
        }

        $payments = $query->paginate(15)->withQueryString();

        $pendingBookings = Booking::with(['customer', 'invoice'])
            ->whereNotIn('status', ['cancelled'])
            ->where('balance_amount', '>', 0)
            ->orderByDesc('id')
            ->get();

        $refunds = Refund::with(['payment', 'booking.customer', 'processor'])
            ->latest('refunded_at')
            ->limit(25)
            ->get();

        $invoices = Invoice::with(['booking', 'customer'])
            ->latest('issued_at')
            ->limit(25)
            ->get();

        $paymentMethods = PaymentMethod::where('is_active', true)->orderBy('name')->get();

        $filterPaymentMethods = PaymentMethod::query()
            ->where(function ($query) {
                $query->where('is_active', true)
                    ->orWhereHas('payments');
            })
            ->orderBy('name')
            ->get();

        return view('payments.index', compact(
            'payments',
            'pendingBookings',
            'refunds',
            'invoices',
            'paymentMethods',
            'filterPaymentMethods'
        ));
    }

    public function store(StorePaymentRequest $request): RedirectResponse
    {
        $payment = $this->paymentService->recordPayment($request->validated(), Auth::user());
        ActivityLogger::log('payment.recorded', "Recorded payment {$payment->receipt_number} of {$payment->amount}", $payment);

        return back()->with('success', "Payment {$payment->receipt_number} recorded successfully.");
    }

    public function refund(Request $request, Payment $payment): RedirectResponse
    {
        $data = $request->validate([
            'amount' => ['required', 'numeric', 'min:0.01'],
            'reason' => ['required', 'string', 'max:500'],
        ]);

        $refund = $this->paymentService->processRefund($payment, (float) $data['amount'], $data['reason'], Auth::user());
        ActivityLogger::log('payment.refunded', "Processed refund {$refund->refund_number} of {$refund->amount}", $refund);

        return back()->with('success', "Refund {$refund->refund_number} processed.");
    }

    public function receiptPdf(Payment $payment)
    {
        $payment->load(['booking.bookingRooms.room', 'customer', 'paymentMethod', 'receiver']);
        $pdf = Pdf::loadView('payments.receipt_pdf', compact('payment'));

        return $pdf->download("Receipt-{$payment->receipt_number}.pdf");
    }

    public function receiptPrint(Payment $payment): View
    {
        $payment->load(['booking.bookingRooms.room', 'customer', 'paymentMethod', 'receiver']);

        return view('payments.receipt_print', compact('payment'));
    }
}
