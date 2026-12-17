@extends('layouts.app')
@section('title', $booking->booking_number)
@section('page_title', 'Booking ' . $booking->booking_number)

@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3 no-print">
    <div>
        <span class="badge bg-primary fs-6">{{ ucfirst(str_replace('_', ' ', $booking->status)) }}</span>
        <span class="text-muted ms-2 small">{{ $booking->nights }} Night(s) | {{ $booking->check_in_date->format('d M Y') }} to {{ $booking->check_out_date->format('d M Y') }}</span>
    </div>
    <div class="d-flex flex-wrap gap-2">
        @if($booking->status === 'pending' && auth()->user()->hasPermission('bookings.edit'))
        <form method="POST" action="{{ route('bookings.confirm', $booking) }}">
            @csrf
            <button class="btn btn-primary btn-sm">Confirm Reservation</button>
        </form>
        @endif

        @if(in_array($booking->status, ['pending', 'confirmed']) && auth()->user()->hasPermission('bookings.edit'))
        <a href="{{ route('bookings.edit', $booking) }}" class="btn btn-outline-secondary btn-sm">Edit Booking</a>
        @endif

        @if(in_array($booking->status, ['pending', 'confirmed']) && auth()->user()->hasPermission('bookings.checkin'))
        <form method="POST" action="{{ route('bookings.check-in', $booking) }}">
            @csrf
            <button class="btn btn-success btn-sm"><i class="bi bi-box-arrow-in-right me-1"></i>Check-In</button>
        </form>
        @endif

        @if($booking->status === 'checked_in' && auth()->user()->hasPermission('bookings.checkout'))
        <form method="POST" action="{{ route('bookings.check-out', $booking) }}">
            @csrf
            <button class="btn btn-warning btn-sm"><i class="bi bi-box-arrow-right me-1"></i>Check-Out</button>
        </form>
        @endif

        <a href="{{ route('bookings.invoice-print', $booking) }}" target="_blank" class="btn btn-outline-secondary btn-sm">
            <i class="bi bi-printer me-1"></i>Print Invoice
        </a>
        <a href="{{ route('bookings.invoice-pdf', $booking) }}" class="btn btn-outline-primary btn-sm">
            <i class="bi bi-file-earmark-pdf me-1"></i>Download Invoice PDF
        </a>

        @if(!in_array($booking->status, ['checked_out', 'cancelled']) && auth()->user()->hasPermission('bookings.cancel'))
        <button class="btn btn-outline-danger btn-sm" data-bs-toggle="modal" data-bs-target="#cancelModal">Cancel Booking</button>
        @endif
    </div>
</div>

<div class="row g-4">
    <div class="col-lg-8">
        <div class="card border-0 shadow-sm mb-4">
            <div class="card-header bg-white fw-semibold">Customer &amp; Rooms</div>
            <div class="card-body">
                <p class="mb-1"><strong>Guest:</strong> <a href="{{ route('customers.show', $booking->customer) }}">{{ $booking->customer->full_name }}</a> ({{ $booking->adults }} Adults, {{ $booking->children }} Children)</p>
                <p class="mb-3 text-muted small">{{ $booking->customer->phone }} | {{ $booking->customer->email }}</p>
                @if($booking->actual_check_in_at)
                    <p class="small text-success mb-1"><strong>Checked-in At:</strong> {{ $booking->actual_check_in_at->format('d M Y h:i A') }}</p>
                @endif
                @if($booking->actual_check_out_at)
                    <p class="small text-muted mb-3"><strong>Checked-out At:</strong> {{ $booking->actual_check_out_at->format('d M Y h:i A') }}</p>
                @endif
                <table class="table table-sm table-bordered mb-0">
                    <thead class="table-light">
                        <tr><th>Room</th><th>Category</th><th>Rate/Night</th><th>Nights</th><th class="text-end">Total</th></tr>
                    </thead>
                    <tbody>
                        @foreach($booking->bookingRooms as $br)
                        <tr>
                            <td>Room {{ $br->room->room_number }}</td>
                            <td>{{ $br->room->category->name }}</td>
                            <td>{{ $currencySymbol }}{{ number_format($br->price_per_night, 2) }}</td>
                            <td>{{ $br->nights }}</td>
                            <td class="text-end">{{ $currencySymbol }}{{ number_format($br->line_total, 2) }}</td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>

                @if($booking->guests->isNotEmpty())
                <h6 class="fw-semibold mt-4 mb-2">Accompanying Guests</h6>
                <table class="table table-sm table-bordered mb-0">
                    <thead class="table-light"><tr><th>Name</th><th>Age</th><th>ID Proof</th></tr></thead>
                    <tbody>
                        @foreach($booking->guests as $g)
                        <tr><td>{{ $g->name }}</td><td>{{ $g->age ?? '-' }}</td><td>{{ $g->id_proof_type }} {{ $g->id_proof_number }}</td></tr>
                        @endforeach
                    </tbody>
                </table>
                @endif
            </div>
        </div>

        <div class="card border-0 shadow-sm">
            <div class="card-header bg-white fw-semibold">Payment History</div>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr><th>Receipt #</th><th>Date</th><th>Method</th><th>Type</th><th>Amount</th><th class="text-end">Receipt</th></tr>
                    </thead>
                    <tbody>
                        @forelse($booking->payments as $p)
                        <tr>
                            <td>{{ $p->receipt_number }}</td>
                            <td>{{ $p->paid_at->format('d M Y h:i A') }}</td>
                            <td>{{ $p->paymentMethod->name }}</td>
                            <td>{{ ucfirst($p->payment_type) }}</td>
                            <td class="fw-semibold text-success">{{ $currencySymbol }}{{ number_format($p->amount, 2) }}</td>
                            <td class="text-end text-nowrap">
                                <a href="{{ route('payments.receipt-print', $p) }}" target="_blank" class="btn btn-sm btn-outline-secondary">Print</a>
                                <a href="{{ route('payments.receipt-pdf', $p) }}" class="btn btn-sm btn-outline-secondary">PDF</a>
                            </td>
                        </tr>
                        @empty
                        <tr><td colspan="6" class="text-center text-muted py-3">No payments recorded yet.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="col-lg-4">
        <div class="card border-0 shadow-sm mb-4">
            <div class="card-header bg-white fw-semibold">Billing Summary</div>
            <div class="card-body">
                <div class="d-flex justify-content-between mb-1"><span>Subtotal</span><span>{{ $currencySymbol }}{{ number_format($booking->subtotal, 2) }}</span></div>
                <div class="d-flex justify-content-between mb-1"><span>Discount</span><span>-{{ $currencySymbol }}{{ number_format($booking->discount_amount, 2) }}</span></div>
                <div class="d-flex justify-content-between mb-1"><span>Taxable</span><span>{{ $currencySymbol }}{{ number_format($booking->taxable_amount, 2) }}</span></div>
                @foreach($booking->taxes as $bt)
                <div class="d-flex justify-content-between mb-1 small text-muted">
                    <span>{{ $bt->tax_name }} ({{ $bt->rate }}%)</span>
                    <span>{{ $currencySymbol }}{{ number_format($bt->tax_amount, 2) }}</span>
                </div>
                @endforeach
                <hr>
                <div class="d-flex justify-content-between fw-bold mb-1"><span>Total</span><span>{{ $currencySymbol }}{{ number_format($booking->total_amount, 2) }}</span></div>
                <div class="d-flex justify-content-between text-success mb-1"><span>Paid</span><span>{{ $currencySymbol }}{{ number_format($booking->paid_amount, 2) }}</span></div>
                <div class="d-flex justify-content-between fw-bold text-danger"><span>Balance</span><span>{{ $currencySymbol }}{{ number_format($booking->balance_amount, 2) }}</span></div>
            </div>
        </div>

        @if($booking->balance_amount > 0 && $booking->status !== 'cancelled' && auth()->user()->hasPermission('payments.create'))
        <div class="card border-0 shadow-sm">
            <div class="card-header bg-white fw-semibold">Record Payment</div>
            <div class="card-body">
                <form method="POST" action="{{ route('payments.store') }}">
                    @csrf
                    <input type="hidden" name="booking_id" value="{{ $booking->id }}">
                    <div class="mb-2">
                        <label class="form-label small">Amount *</label>
                        <input type="number" step="0.01" max="{{ $booking->balance_amount }}" name="amount" value="{{ $booking->balance_amount }}" class="form-control form-control-sm" required>
                    </div>
                    <div class="mb-2">
                        <label class="form-label small">Method *</label>
                        <select name="payment_method_id" class="form-select form-select-sm" required>
                            @foreach($paymentMethods as $pm)
                                <option value="{{ $pm->id }}">{{ $pm->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="mb-2">
                        <label class="form-label small">Type</label>
                        <select name="payment_type" class="form-select form-select-sm">
                            <option value="partial">Partial</option>
                            <option value="final">Final</option>
                            <option value="advance">Advance</option>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small">Reference / UTR</label>
                        <input type="text" name="reference_number" class="form-control form-control-sm">
                    </div>
                    <button class="btn btn-primary btn-sm w-100">Save Payment</button>
                </form>
            </div>
        </div>
        @endif
    </div>
</div>

<div class="modal fade" id="cancelModal" tabindex="-1">
    <div class="modal-dialog">
        <form method="POST" action="{{ route('bookings.cancel', $booking) }}" class="modal-content">
            @csrf
            <div class="modal-header"><h5 class="modal-title">Cancel Booking</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
            <div class="modal-body">
                <label class="form-label small fw-semibold">Cancellation Reason *</label>
                <textarea name="cancellation_reason" class="form-control" rows="3" required></textarea>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light" data-bs-dismiss="modal">Close</button>
                <button type="submit" class="btn btn-danger">Confirm Cancel</button>
            </div>
        </form>
    </div>
</div>
@endsection
