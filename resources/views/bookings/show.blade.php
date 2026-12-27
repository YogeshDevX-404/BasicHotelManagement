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

        @if(in_array($booking->status, ['pending', 'confirmed', 'checked_in'], true) && auth()->user()->hasPermission('bookings.edit'))
        <button class="btn btn-outline-warning btn-sm" data-bs-toggle="modal" data-bs-target="#transferRoomModal">
            <i class="bi bi-arrow-left-right me-1"></i>Transfer Room
        </button>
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
        <a href="{{ route('bookings.early-departure.preview', $booking) }}" class="btn btn-outline-danger btn-sm">
            <i class="bi bi-door-open me-1"></i>Early Departure
        </a>
        @endif

        <a href="{{ route('bookings.invoice-print', $booking) }}" target="_blank" class="btn btn-outline-secondary btn-sm">
            <i class="bi bi-printer me-1"></i>Print Invoice
        </a>
        <a href="{{ route('bookings.invoice-pdf', $booking) }}" class="btn btn-outline-primary btn-sm">
            <i class="bi bi-file-earmark-pdf me-1"></i>Download Invoice PDF
        </a>

        @if(in_array($booking->status, ['pending', 'confirmed'], true) && auth()->user()->hasPermission('bookings.cancel'))
        <button class="btn btn-outline-danger btn-sm" data-bs-toggle="modal" data-bs-target="#cancelModal">Cancel Booking</button>
        @endif
    </div>
</div>

<div class="row g-4">
    <div class="col-lg-8">
        <div class="card border-0 shadow-sm mb-4">
            <div class="card-header bg-white fw-semibold">Customer &amp; Rooms</div>
            <div class="card-body">
                <p class="mb-1"><strong>Guest:</strong> <a href="{{ route('customers.show', $booking->customer) }}">{{ $booking->customer->full_name }}</a>
                    @if($booking->customer?->trashed())<span class="badge bg-secondary ms-1">Archived</span>@endif
                    ({{ $booking->adults }} Adults, {{ $booking->children }} Children)</p>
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

        <div class="card border-0 shadow-sm mt-4">
            <div class="card-header bg-white fw-semibold">Room Transfer History</div>
            <div class="table-responsive">
                <table class="table table-sm align-middle mb-0">
                    <thead class="table-light">
                        <tr><th>Date</th><th>From Room</th><th>To Room</th><th>Reason</th><th>Transferred By</th><th>Rate Preserved</th></tr>
                    </thead>
                    <tbody>
                        @forelse($booking->roomTransfers as $transfer)
                        <tr>
                            <td>{{ $transfer->transferred_at->format('d M Y h:i A') }}</td>
                            <td>
                                @if($transfer->fromRoom)
                                <a href="{{ route('rooms.show', $transfer->from_room_id) }}">Room {{ $transfer->fromRoom->room_number }}</a>
                                @else
                                <span>Room #{{ $transfer->from_room_id }} (archived)</span>
                                @endif
                                <div class="small text-muted">{{ $currencySymbol }}{{ number_format($transfer->from_price_per_night, 2) }}/night</div>
                            </td>
                            <td>
                                @if($transfer->toRoom)
                                <a href="{{ route('rooms.show', $transfer->to_room_id) }}">Room {{ $transfer->toRoom->room_number }}</a>
                                @else
                                <span>Room #{{ $transfer->to_room_id }} (archived)</span>
                                @endif
                                <div class="small text-muted">{{ $currencySymbol }}{{ number_format($transfer->to_price_per_night, 2) }}/night</div>
                            </td>
                            <td>{{ $transfer->reason }}</td>
                            <td>{{ $transfer->transferredBy?->name ?? 'System' }}</td>
                            <td>{{ $transfer->rate_preserved ? 'Yes' : 'No' }}</td>
                        </tr>
                        @empty
                        <tr><td colspan="6" class="text-center text-muted py-3">No room transfers recorded.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        @if($booking->earlyDeparture)
        <div class="card border-0 shadow-sm mt-4">
            <div class="card-header bg-white fw-semibold">Early Departure Record</div>
            <div class="card-body">
                <p class="small text-muted mb-2">
                    Departed {{ $booking->earlyDeparture->departed_at->format('d M Y h:i A') }}
                    (scheduled checkout {{ $booking->earlyDeparture->original_check_out_date->format('d M Y') }})
                    @if($booking->earlyDeparture->processedBy) | Processed by {{ $booking->earlyDeparture->processedBy->name }} @endif
                </p>
                <div class="row g-3 small">
                    <div class="col-sm-6">
                        <div class="d-flex justify-content-between"><span>Booked Nights</span><span>{{ $booking->earlyDeparture->booked_nights }}</span></div>
                        <div class="d-flex justify-content-between"><span>Actual Nights Stayed</span><span>{{ $booking->earlyDeparture->actual_nights }}</span></div>
                        <div class="d-flex justify-content-between"><span>Unused Nights</span><span>{{ $booking->earlyDeparture->unused_nights }}</span></div>
                        <div class="d-flex justify-content-between"><span>Unused Nights Amount</span><span>{{ $currencySymbol }}{{ number_format($booking->earlyDeparture->unused_nights_amount, 2) }}</span></div>
                    </div>
                    <div class="col-sm-6">
                        <div class="d-flex justify-content-between"><span>Early Departure Fee ({{ rtrim(rtrim(number_format($booking->earlyDeparture->departure_fee_rate, 2), '0'), '.') }}%)</span><span>{{ $currencySymbol }}{{ number_format($booking->earlyDeparture->departure_fee_amount, 2) }}</span></div>
                        <div class="d-flex justify-content-between fw-semibold"><span>Final Charge</span><span>{{ $currencySymbol }}{{ number_format($booking->earlyDeparture->final_total_amount, 2) }}</span></div>
                        <div class="d-flex justify-content-between"><span>Paid Before</span><span>{{ $currencySymbol }}{{ number_format($booking->earlyDeparture->paid_amount_before, 2) }}</span></div>
                        <div class="d-flex justify-content-between"><span>Refunded</span><span>{{ $currencySymbol }}{{ number_format($booking->earlyDeparture->refunded_amount, 2) }}</span></div>
                        <div class="d-flex justify-content-between"><span>Balance Due</span><span>{{ $currencySymbol }}{{ number_format($booking->earlyDeparture->balance_due_amount, 2) }}</span></div>
                    </div>
                </div>
                <div class="mt-2 small"><strong>Reason:</strong> {{ $booking->earlyDeparture->reason }}</div>
            </div>
        </div>
        @endif

        @if($booking->cancellationSettlements->isNotEmpty())
        @php($latestSettlement = $booking->cancellationSettlements->sortByDesc('id')->first())
        <div class="card border-0 shadow-sm mt-4">
            <div class="card-header bg-white fw-semibold d-flex flex-wrap justify-content-between align-items-center gap-2">
                <span>Cancellation &amp; Refund Settlement</span>
                @if($latestSettlement->status === 'pending')
                    <span class="badge bg-warning text-dark">Pending accountant approval</span>
                @elseif($latestSettlement->status === 'approved')
                    <span class="badge bg-success">Approved &amp; refunded</span>
                @else
                    <span class="badge bg-danger">Rejected</span>
                @endif
            </div>
            <div class="card-body">
                <div class="row g-3 small">
                    <div class="col-sm-6">
                        <div class="d-flex justify-content-between"><span>Net Paid at Cancellation</span><span>{{ $currencySymbol }}{{ number_format($latestSettlement->net_paid_amount, 2) }}</span></div>
                        <div class="d-flex justify-content-between"><span>Proposed Refund</span><span>{{ $currencySymbol }}{{ number_format($latestSettlement->proposed_refund_amount, 2) }}</span></div>
                        <div class="d-flex justify-content-between"><span>Retained (Forfeited)</span><span>{{ $currencySymbol }}{{ number_format($latestSettlement->retained_amount, 2) }}</span></div>
                    </div>
                    <div class="col-sm-6">
                        <div class="d-flex justify-content-between"><span>Refunded</span><span>{{ $currencySymbol }}{{ number_format($latestSettlement->refunded_amount, 2) }}</span></div>
                        <div class="d-flex justify-content-between"><span>Requested By</span><span>{{ $latestSettlement->requestedBy?->name ?? '-' }} <span class="text-muted">({{ $latestSettlement->requested_at?->format('d M Y H:i') }})</span></span></div>
                        @if($latestSettlement->reviewedBy)
                        <div class="d-flex justify-content-between"><span>Reviewed By</span><span>{{ $latestSettlement->reviewedBy->name }} <span class="text-muted">({{ $latestSettlement->reviewed_at?->format('d M Y H:i') }})</span></span></div>
                        @endif
                    </div>
                </div>
                <div class="mt-2 small"><strong>Cancellation reason:</strong> {{ $latestSettlement->cancellation_reason }}</div>
                @if($latestSettlement->review_note)
                <div class="mt-1 small"><strong>Review note:</strong> {{ $latestSettlement->review_note }}</div>
                @endif

                @if($latestSettlement->status === 'pending')
                <div class="alert alert-warning small mt-3 mb-0">
                    <i class="bi bi-hourglass-split me-1"></i>
                    No refund has been processed yet. The proposed refund of {{ $currencySymbol }}{{ number_format($latestSettlement->proposed_refund_amount, 2) }}
                    is awaiting accountant approval; {{ $currencySymbol }}{{ number_format($latestSettlement->retained_amount, 2) }} would be retained.
                    @if(auth()->user()->hasPermission('payments.refund') && (auth()->user()->hasRole('accountant') || auth()->user()->hasRole('admin')))
                    <div class="mt-2"><a href="{{ route('cancellation-refunds.index') }}" class="btn btn-sm btn-outline-primary">Open accountant review queue</a></div>
                    @endif
                </div>
                @elseif($latestSettlement->status === 'approved')
                <div class="alert alert-success small mt-3 mb-0">
                    Approved by {{ $latestSettlement->reviewedBy?->name ?? 'accountant' }}:
                    {{ $currencySymbol }}{{ number_format($latestSettlement->refunded_amount, 2) }} refunded and
                    {{ $currencySymbol }}{{ number_format($latestSettlement->retained_amount, 2) }} retained.
                </div>
                @else
                <div class="alert alert-danger small mt-3 mb-0">
                    Request rejected — no refund was processed. {{ $currencySymbol }}{{ number_format($latestSettlement->net_paid_amount, 2) }} remains retained.
                    @if(auth()->user()->hasPermission('bookings.cancel'))
                    <form method="POST" action="{{ route('cancellation-refunds.resubmit', $latestSettlement) }}" class="mt-2 d-flex flex-wrap gap-2 align-items-end">
                        @csrf
                        <div>
                            <label class="form-label small mb-0">Revised proposed refund ({{ $currencySymbol }})</label>
                            <input type="number" step="0.01" min="0" max="{{ number_format((float) $latestSettlement->net_paid_amount, 2, '.', '') }}"
                                   name="proposed_refund_amount" class="form-control form-control-sm" required>
                        </div>
                        <button type="submit" class="btn btn-sm btn-outline-primary">Resubmit for approval</button>
                    </form>
                    @endif
                </div>
                @endif

                @if($latestSettlement->refunds->isNotEmpty())
                <div class="table-responsive mt-3">
                    <table class="table table-sm align-middle mb-0">
                        <thead class="table-light"><tr><th>Refund #</th><th>Date</th><th>Amount</th><th>Reason</th></tr></thead>
                        <tbody>
                            @foreach($latestSettlement->refunds as $refund)
                            <tr>
                                <td class="fw-semibold">{{ $refund->refund_number }}</td>
                                <td>{{ $refund->refunded_at?->format('d M Y H:i') }}</td>
                                <td class="text-danger">-{{ $currencySymbol }}{{ number_format($refund->amount, 2) }}</td>
                                <td class="small">{{ $refund->reason }}</td>
                            </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                @endif

                @if($booking->cancellationSettlements->count() > 1)
                <div class="mt-3 small">
                    <div class="fw-semibold mb-1">Decision History</div>
                    <ul class="list-unstyled mb-0">
                        @foreach($booking->cancellationSettlements as $s)
                        <li class="mb-1">
                            <span class="badge bg-{{ $s->status === 'approved' ? 'success' : ($s->status === 'rejected' ? 'danger' : 'warning text-dark') }}">{{ ucfirst($s->status) }}</span>
                            #{{ $s->id }} — proposed {{ $currencySymbol }}{{ number_format($s->proposed_refund_amount, 2) }},
                            retained {{ $currencySymbol }}{{ number_format($s->retained_amount, 2) }}
                            (requested by {{ $s->requestedBy?->name ?? '-' }}@if($s->reviewedBy), reviewed by {{ $s->reviewedBy->name }}@endif)
                            @if($s->previous_settlement_id)
                            <span class="text-muted">— resubmission of #{{ $s->previous_settlement_id }}</span>
                            @endif
                        </li>
                        @endforeach
                    </ul>
                </div>
                @endif
            </div>
        </div>
        @endif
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

@if(in_array($booking->status, ['pending', 'confirmed'], true) && auth()->user()->hasPermission('bookings.cancel'))
<div class="modal fade" id="cancelModal" tabindex="-1">
    <div class="modal-dialog">
        <form method="POST" action="{{ route('bookings.cancel', $booking) }}" class="modal-content">
            @csrf
            <div class="modal-header"><h5 class="modal-title">Cancel Booking</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
            <div class="modal-body">
                <label class="form-label small fw-semibold">Cancellation Reason *</label>
                <textarea name="cancellation_reason" class="form-control" rows="3" required></textarea>

                @if($booking->status === 'confirmed')
                <hr>
                <div class="small text-muted mb-2">
                    Cancelling a confirmed booking does <strong>not</strong> refund automatically. Enter the refund amount you propose;
                    an accountant must approve it before any refund is processed.
                </div>
                <label class="form-label small fw-semibold">Proposed Refund Amount ({{ $currencySymbol }}) *</label>
                <input type="number" step="0.01" min="0" max="{{ number_format((float) $booking->paid_amount, 2, '.', '') }}"
                       name="proposed_refund_amount" id="proposedRefundAmount" class="form-control form-control-sm"
                       value="{{ old('proposed_refund_amount', number_format((float) $booking->paid_amount, 2, '.', '')) }}" required>
                <div class="form-text">
                    Net paid amount: {{ $currencySymbol }}{{ number_format((float) $booking->paid_amount, 2) }}.
                    Retained (forfeited) amount: {{ $currencySymbol }}<span id="retainedAmountPreview">{{ number_format((float) $booking->paid_amount, 2) }}</span>
                </div>
                <script>
                (function () {
                    var netPaid = {{ number_format((float) $booking->paid_amount, 2, '.', '') }};
                    var input = document.getElementById('proposedRefundAmount');
                    var preview = document.getElementById('retainedAmountPreview');
                    if (!input || !preview) { return; }
                    var update = function () {
                        var value = Math.max(0, Math.min(netPaid, parseFloat(input.value) || 0));
                        preview.textContent = (netPaid - value).toFixed(2);
                    };
                    input.addEventListener('input', update);
                    update();
                })();
                </script>
                @endif
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light" data-bs-dismiss="modal">Close</button>
                <button type="submit" class="btn btn-danger">Confirm Cancel</button>
            </div>
        </form>
    </div>
</div>
@endif

@if(in_array($booking->status, ['pending', 'confirmed', 'checked_in'], true) && auth()->user()->hasPermission('bookings.edit'))
<div class="modal fade" id="transferRoomModal" tabindex="-1">
    <div class="modal-dialog">
        <form method="POST" action="{{ route('bookings.transfer-room', $booking) }}" class="modal-content">
            @csrf
            <div class="modal-header">
                <h5 class="modal-title">Transfer Room</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Source Room *</label>
                    <select name="from_room_id" class="form-select" required>
                        @foreach($booking->bookingRooms as $br)
                        <option value="{{ $br->room_id }}" @selected(old('from_room_id') == $br->room_id)>
                            Room {{ $br->room->room_number }} — {{ $br->room->category->name }}
                        </option>
                        @endforeach
                    </select>
                </div>
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Destination Room *</label>
                    <select name="to_room_id" class="form-select" required>
                        <option value="">Select an available room...</option>
                        @foreach($transferableRooms as $room)
                        <option value="{{ $room->id }}" @selected(old('to_room_id') == $room->id)>
                            Room {{ $room->room_number }} — {{ $room->category->name }} ({{ $currencySymbol }}{{ number_format($room->price_per_night, 2) }}/night, {{ ucfirst($room->status) }})
                        </option>
                        @endforeach
                    </select>
                    @if($transferableRooms->isEmpty())
                    <div class="small text-danger mt-1">No available destination rooms for this booking's dates and status.</div>
                    @endif
                </div>
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Transfer Reason *</label>
                    <textarea name="reason" class="form-control" rows="3" maxlength="500" required>{{ old('reason') }}</textarea>
                </div>
                <div class="form-check">
                    <input type="checkbox" class="form-check-input" id="markSourceMaintenance" name="mark_source_maintenance" value="1" @checked(old('mark_source_maintenance', $booking->status === 'checked_in'))>
                    <label class="form-check-label small" for="markSourceMaintenance">Mark Original Room as Maintenance</label>
                </div>
                <div class="small text-muted mt-2">Room pricing, booking totals, payments, and invoice values are preserved during relocation.</div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light" data-bs-dismiss="modal">Close</button>
                <button type="submit" class="btn btn-warning" @disabled($transferableRooms->isEmpty())>Transfer Room</button>
            </div>
        </form>
    </div>
</div>
@endif
@endsection
