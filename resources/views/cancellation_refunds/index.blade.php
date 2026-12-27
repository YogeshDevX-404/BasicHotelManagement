@extends('layouts.app')
@section('title', 'Cancellation Refund Approvals')
@section('page_title', 'Cancellation Refund Approvals')

@section('content')
<div class="alert alert-info small">
    Cancelling a confirmed booking never refunds automatically. Each cancellation records a proposed refund and a retained
    (forfeited) amount. Only an authorised accountant (permission <code>payments.refund</code>) who did not record the
    cancellation can approve the refund; approval executes the refund through the normal refund workflow.
</div>

<div class="card border-0 shadow-sm mb-4">
    <div class="card-header bg-white fw-semibold d-flex justify-content-between align-items-center">
        <span>Pending Accountant Review</span>
        <span class="badge bg-warning text-dark">{{ $pending->count() }} pending</span>
    </div>
    <div class="card-body">
        @forelse($pending as $s)
        @php($details = $s->details ?? [])
        @php($isOwnRequest = (int) $s->requested_by === (int) auth()->id())
        <div class="border rounded p-3 mb-3">
            <div class="d-flex flex-wrap justify-content-between gap-2">
                <div>
                    <a href="{{ route('bookings.show', $s->booking) }}" class="fw-semibold">{{ $s->booking->booking_number }}</a>
                    — {{ $s->booking->customer?->full_name ?? '-' }}@if($s->booking->customer?->trashed()) <span class="badge bg-secondary">Archived</span>@endif
                    <span class="badge bg-secondary ms-1">{{ $s->booking->status }}</span>
                    <div class="small text-muted">
                        Requested by {{ $s->requestedBy?->name ?? '-' }} on {{ $s->requested_at?->format('d M Y H:i') }}
                        @if($s->previous_settlement_id) · resubmission of request #{{ $s->previous_settlement_id }} @endif
                    </div>
                </div>
                <span class="badge bg-warning text-dark align-self-start">Pending</span>
            </div>

            <div class="row g-3 small mt-2">
                <div class="col-sm-6 col-lg-3">
                    <div class="border rounded p-2 h-100">
                        <div class="text-muted">Net Paid at Cancellation</div>
                        <div class="fw-semibold">{{ $currencySymbol }}{{ number_format($s->net_paid_amount, 2) }}</div>
                    </div>
                </div>
                <div class="col-sm-6 col-lg-3">
                    <div class="border rounded p-2 h-100">
                        <div class="text-muted">Proposed Refund</div>
                        <div class="fw-semibold text-success">{{ $currencySymbol }}{{ number_format($s->proposed_refund_amount, 2) }}</div>
                    </div>
                </div>
                <div class="col-sm-6 col-lg-3">
                    <div class="border rounded p-2 h-100">
                        <div class="text-muted">Retained (Forfeited)</div>
                        <div class="fw-semibold text-danger">{{ $currencySymbol }}{{ number_format($s->retained_amount, 2) }}</div>
                    </div>
                </div>
                <div class="col-sm-6 col-lg-3">
                    <div class="border rounded p-2 h-100">
                        <div class="text-muted">Existing Refunds on Booking</div>
                        <div class="fw-semibold">{{ $currencySymbol }}{{ number_format((float) $s->booking->refunds->sum('amount'), 2) }}</div>
                    </div>
                </div>
            </div>

            <div class="small mt-2"><strong>Cancellation reason:</strong> {{ $s->cancellation_reason }}</div>

            <details class="small mt-2">
                <summary class="text-primary">Review payments, refunds and decision history</summary>
                <div class="row g-3 mt-1">
                    <div class="col-lg-6">
                        <div class="fw-semibold">Payments at cancellation</div>
                        <table class="table table-sm mb-2">
                            <thead class="table-light"><tr><th>Receipt #</th><th>Type</th><th class="text-end">Amount</th><th>Status</th></tr></thead>
                            <tbody>
                                @forelse(($details['original_payments'] ?? []) as $p)
                                <tr>
                                    <td>{{ $p['receipt_number'] ?? '-' }}</td>
                                    <td>{{ ucfirst($p['payment_type'] ?? '-') }}</td>
                                    <td class="text-end">{{ $currencySymbol }}{{ number_format((float) ($p['amount'] ?? 0), 2) }}</td>
                                    <td>{{ ucfirst($p['status'] ?? '-') }}</td>
                                </tr>
                                @empty
                                <tr><td colspan="4" class="text-muted">No payments recorded.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                        <div class="fw-semibold">Refunds currently recorded</div>
                        <table class="table table-sm mb-0">
                            <thead class="table-light"><tr><th>Refund #</th><th class="text-end">Amount</th><th>Reason</th></tr></thead>
                            <tbody>
                                @forelse($s->booking->refunds as $r)
                                <tr>
                                    <td>{{ $r->refund_number }}</td>
                                    <td class="text-end">{{ $currencySymbol }}{{ number_format($r->amount, 2) }}</td>
                                    <td>{{ $r->reason }}</td>
                                </tr>
                                @empty
                                <tr><td colspan="3" class="text-muted">No refunds recorded yet.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                    <div class="col-lg-6">
                        <div class="fw-semibold">Decision history</div>
                        @if($s->previousSettlement)
                        <div class="border rounded p-2 mb-2">
                            <span class="badge bg-danger">Rejected</span>
                            #{{ $s->previousSettlement->id }} — proposed {{ $currencySymbol }}{{ number_format($s->previousSettlement->proposed_refund_amount, 2) }},
                            retained {{ $currencySymbol }}{{ number_format($s->previousSettlement->retained_amount, 2) }}
                            <div class="text-muted">
                                Requested by {{ $s->previousSettlement->requestedBy?->name ?? '-' }};
                                reviewed by {{ $s->previousSettlement->reviewedBy?->name ?? '-' }} on {{ $s->previousSettlement->reviewed_at?->format('d M Y H:i') }}
                            </div>
                            @if($s->previousSettlement->review_note)
                            <div><strong>Rejection note:</strong> {{ $s->previousSettlement->review_note }}</div>
                            @endif
                        </div>
                        @else
                        <div class="text-muted">No earlier decision for this booking.</div>
                        @endif
                    </div>
                </div>
            </details>

            @if($isOwnRequest)
            <div class="alert alert-secondary small mt-3 mb-0">
                You recorded this cancellation decision. A different authorised reviewer must approve or reject it.
            </div>
            @else
            <div class="row g-2 mt-2">
                <div class="col-lg-6">
                    <form method="POST" action="{{ route('cancellation-refunds.approve', $s) }}" class="d-flex gap-2">
                        @csrf
                        <input type="text" name="review_note" class="form-control form-control-sm" maxlength="500" placeholder="Approval note (optional)">
                        <button type="submit" class="btn btn-sm btn-success text-nowrap">Approve &amp; refund {{ $currencySymbol }}{{ number_format($s->proposed_refund_amount, 2) }}</button>
                    </form>
                </div>
                <div class="col-lg-6">
                    <form method="POST" action="{{ route('cancellation-refunds.reject', $s) }}" class="d-flex gap-2">
                        @csrf
                        <input type="text" name="review_note" class="form-control form-control-sm" maxlength="500" placeholder="Rejection reason (required)" required>
                        <button type="submit" class="btn btn-sm btn-outline-danger text-nowrap">Reject</button>
                    </form>
                </div>
            </div>
            @endif
        </div>
        @empty
        <div class="text-center text-muted py-4">No cancellation refund requests are awaiting review.</div>
        @endforelse
    </div>
</div>

<div class="card border-0 shadow-sm">
    <div class="card-header bg-white fw-semibold">Processed Cancellation Refund Requests</div>
    <div class="table-responsive">
        <table class="table table-sm align-middle mb-0">
            <thead class="table-light">
                <tr><th>Booking</th><th>Guest</th><th>Status</th><th class="text-end">Net Paid</th><th class="text-end">Proposed Refund</th><th class="text-end">Refunded</th><th class="text-end">Retained</th><th>Requested By</th><th>Reviewed By</th><th>Note</th></tr>
            </thead>
            <tbody>
                @forelse($history as $s)
                <tr>
                    <td><a href="{{ route('bookings.show', $s->booking) }}">{{ $s->booking->booking_number }}</a></td>
                    <td>{{ $s->booking->customer?->full_name ?? '-' }}</td>
                    <td>
                        <span class="badge bg-{{ $s->status === 'approved' ? 'success' : 'danger' }}">{{ ucfirst($s->status) }}</span>
                        @if($s->previous_settlement_id)
                        <div class="small text-muted">resubmission of #{{ $s->previous_settlement_id }}</div>
                        @endif
                    </td>
                    <td class="text-end">{{ $currencySymbol }}{{ number_format($s->net_paid_amount, 2) }}</td>
                    <td class="text-end">{{ $currencySymbol }}{{ number_format($s->proposed_refund_amount, 2) }}</td>
                    <td class="text-end text-success">{{ $currencySymbol }}{{ number_format($s->refunded_amount, 2) }}</td>
                    <td class="text-end text-danger">{{ $currencySymbol }}{{ number_format($s->retained_amount, 2) }}</td>
                    <td class="small">{{ $s->requestedBy?->name ?? '-' }}<div class="text-muted">{{ $s->requested_at?->format('d M Y H:i') }}</div></td>
                    <td class="small">{{ $s->reviewedBy?->name ?? '-' }}<div class="text-muted">{{ $s->reviewed_at?->format('d M Y H:i') }}</div></td>
                    <td class="small">{{ $s->review_note ?? '-' }}</td>
                </tr>
                @empty
                <tr><td colspan="10" class="text-center text-muted py-4">No processed cancellation refund requests yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
