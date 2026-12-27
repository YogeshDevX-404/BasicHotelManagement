@extends('layouts.app')
@section('title', 'Payments')
@section('page_title', 'Payments, Pending Balances, Refunds & Invoices')

@section('content')
<div class="row g-4">
    <div class="col-lg-8">
        <ul class="nav nav-tabs mb-3" role="tablist">
            <li class="nav-item">
                <button class="nav-link active" data-bs-toggle="tab" data-bs-target="#transactionsTab" type="button">Transactions</button>
            </li>
            <li class="nav-item">
                <button class="nav-link" data-bs-toggle="tab" data-bs-target="#pendingTab" type="button">
                    Pending Payments
                    @if($pendingBookings->isNotEmpty())
                        <span class="badge bg-danger ms-1">{{ $pendingBookings->count() }}</span>
                    @endif
                </button>
            </li>
            <li class="nav-item">
                <button class="nav-link" data-bs-toggle="tab" data-bs-target="#refundsTab" type="button">Refunds ({{ $refunds->count() }})</button>
            </li>
            <li class="nav-item">
                <button class="nav-link" data-bs-toggle="tab" data-bs-target="#invoicesTab" type="button">Invoices ({{ $invoices->count() }})</button>
            </li>
        </ul>

        <div class="tab-content">
            <div class="tab-pane fade show active" id="transactionsTab">
                <div class="card border-0 shadow-sm">
                    <div class="card-header bg-white d-flex flex-wrap justify-content-between gap-2">
                        <form class="d-flex flex-wrap gap-2" method="GET">
                            <input name="search" value="{{ request('search') }}" class="form-control form-control-sm" style="width: 190px;" placeholder="Receipt #, booking #, guest...">
                            <select name="payment_method_id" class="form-select form-select-sm" style="width: 150px;">
                                <option value="">All Methods</option>
                                @foreach($filterPaymentMethods as $pm)
                                    <option value="{{ $pm->id }}" @selected((string) request('payment_method_id') === (string) $pm->id)>{{ $pm->name }}@if(! $pm->is_active) (Inactive)@endif</option>
                                @endforeach
                            </select>
                            <select name="status" class="form-select form-select-sm" style="width: 130px;">
                                <option value="">All Statuses</option>
                                <option value="completed" @selected(request('status') === 'completed')>Completed</option>
                                <option value="refunded" @selected(request('status') === 'refunded')>Refunded</option>
                            </select>
                            <button class="btn btn-sm btn-outline-primary">Filter</button>
                        </form>
                    </div>
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead class="table-light">
                                <tr><th>Receipt #</th><th>Booking</th><th>Customer</th><th>Method</th><th>Amount</th><th>Status</th><th class="text-end">Actions</th></tr>
                            </thead>
                            <tbody>
                                @forelse($payments as $p)
                                @php
                                    $refundedSum = (float) $p->refunds->sum('amount');
                                    $refundable = round((float) $p->amount - $refundedSum, 2);
                                @endphp
                                <tr>
                                    <td class="fw-semibold">
                                        {{ $p->receipt_number }}
                                        <div class="small text-muted">{{ $p->paid_at->format('d M Y H:i') }}</div>
                                    </td>
                                    <td><a href="{{ route('bookings.show', $p->booking) }}">{{ $p->booking->booking_number }}</a></td>
                                    <td>{{ $p->customer->full_name }}@if($p->customer?->trashed()) <span class="badge bg-secondary">Archived</span>@endif</td>
                                    <td>
                                        {{ $p->paymentMethod->name }}
                                        <div class="small text-muted">{{ ucfirst($p->payment_type) }}</div>
                                    </td>
                                    <td class="fw-semibold text-success">
                                        {{ $currencySymbol }}{{ number_format($p->amount, 2) }}
                                        @if($refundedSum > 0)
                                            <div class="small text-danger">Refunded: {{ $currencySymbol }}{{ number_format($refundedSum, 2) }}</div>
                                        @endif
                                    </td>
                                    <td><span class="badge bg-{{ $p->status === 'completed' ? 'success' : 'warning text-dark' }}">{{ ucfirst($p->status) }}</span></td>
                                    <td class="text-end text-nowrap">
                                        <a href="{{ route('payments.receipt-print', $p) }}" target="_blank" class="btn btn-sm btn-outline-secondary">Print</a>
                                        <a href="{{ route('payments.receipt-pdf', $p) }}" class="btn btn-sm btn-outline-secondary">PDF</a>
                                        @if($refundable > 0 && auth()->user()->hasPermission('payments.refund'))
                                            <button class="btn btn-sm btn-outline-danger" data-bs-toggle="modal" data-bs-target="#refundModal{{ $p->id }}">Refund</button>
                                            <div class="modal fade text-start" id="refundModal{{ $p->id }}" tabindex="-1">
                                                <div class="modal-dialog">
                                                    <form method="POST" action="{{ route('payments.refund', $p) }}" class="modal-content">
                                                        @csrf
                                                        <div class="modal-header"><h6 class="modal-title">Issue Refund: {{ $p->receipt_number }}</h6><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
                                                        <div class="modal-body">
                                                            <div class="alert alert-light border small py-2">Max Refundable Balance: <strong>{{ $currencySymbol }}{{ number_format($refundable, 2) }}</strong></div>
                                                            <div class="mb-2">
                                                                <label class="form-label small">Refund Amount *</label>
                                                                <input type="number" step="0.01" min="0.01" max="{{ $refundable }}" value="{{ $refundable }}" name="amount" class="form-control form-control-sm" required>
                                                            </div>
                                                            <div class="mb-2">
                                                                <label class="form-label small">Refund Reason *</label>
                                                                <textarea name="reason" class="form-control form-control-sm" rows="2" required></textarea>
                                                            </div>
                                                        </div>
                                                        <div class="modal-footer"><button class="btn btn-danger btn-sm">Process Refund</button></div>
                                                    </form>
                                                </div>
                                            </div>
                                        @endif
                                    </td>
                                </tr>
                                @empty
                                <tr><td colspan="7" class="text-center text-muted py-4">No payments recorded.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                    <div class="card-footer bg-white">{{ $payments->links() }}</div>
                </div>
            </div>

            <div class="tab-pane fade" id="pendingTab">
                <div class="card border-0 shadow-sm">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead class="table-light">
                                <tr><th>Booking #</th><th>Guest</th><th>Invoice #</th><th>Total</th><th>Paid</th><th>Balance</th><th class="text-end">Action</th></tr>
                            </thead>
                            <tbody>
                                @forelse($pendingBookings as $b)
                                <tr>
                                    <td class="fw-semibold"><a href="{{ route('bookings.show', $b) }}">{{ $b->booking_number }}</a></td>
                                    <td>{{ $b->customer->full_name }}@if($b->customer?->trashed()) <span class="badge bg-secondary">Archived</span>@endif</td>
                                    <td>{{ $b->invoice?->invoice_number ?? '-' }}</td>
                                    <td>{{ $currencySymbol }}{{ number_format($b->total_amount, 2) }}</td>
                                    <td class="text-success">{{ $currencySymbol }}{{ number_format($b->paid_amount, 2) }}</td>
                                    <td class="fw-bold text-danger">{{ $currencySymbol }}{{ number_format($b->balance_amount, 2) }}</td>
                                    <td class="text-end">
                                        @if(auth()->user()->hasPermission('payments.create'))
                                            <button class="btn btn-sm btn-primary" data-bs-toggle="modal" data-bs-target="#collectModal{{ $b->id }}">Collect</button>
                                            <div class="modal fade text-start" id="collectModal{{ $b->id }}" tabindex="-1">
                                                <div class="modal-dialog">
                                                    <form method="POST" action="{{ route('payments.store') }}" class="modal-content">
                                                        @csrf
                                                        <input type="hidden" name="booking_id" value="{{ $b->id }}">
                                                        <div class="modal-header"><h6 class="modal-title">Collect Payment: {{ $b->booking_number }}</h6><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
                                                        <div class="modal-body">
                                                            <div class="mb-2">
                                                                <label class="form-label small">Amount (Due: {{ $currencySymbol }}{{ number_format($b->balance_amount, 2) }}) *</label>
                                                                <input type="number" step="0.01" min="0.01" max="{{ $b->balance_amount }}" name="amount" value="{{ $b->balance_amount }}" class="form-control form-control-sm" required>
                                                            </div>
                                                            <div class="mb-2">
                                                                <label class="form-label small">Method *</label>
                                                                <select name="payment_method_id" class="form-select form-select-sm" required>
                                                                    @foreach($paymentMethods as $pm)<option value="{{ $pm->id }}">{{ $pm->name }}</option>@endforeach
                                                                </select>
                                                            </div>
                                                            <div class="mb-2">
                                                                <label class="form-label small">Payment Type *</label>
                                                                <select name="payment_type" class="form-select form-select-sm" required>
                                                                    <option value="final">Final Settlement</option>
                                                                    <option value="partial">Partial Payment</option>
                                                                    <option value="advance">Advance Payment</option>
                                                                </select>
                                                            </div>
                                                            <div class="mb-2">
                                                                <label class="form-label small">Reference / UTR / Approval Code</label>
                                                                <input name="reference_number" class="form-control form-control-sm" placeholder="Never store card numbers or CVVs">
                                                            </div>
                                                            <div class="mb-2"><label class="form-label small">Notes</label><input name="notes" class="form-control form-control-sm"></div>
                                                        </div>
                                                        <div class="modal-footer"><button class="btn btn-primary btn-sm">Save Payment</button></div>
                                                    </form>
                                                </div>
                                            </div>
                                        @endif
                                    </td>
                                </tr>
                                @empty
                                <tr><td colspan="7" class="text-center text-muted py-4">No pending balances.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <div class="tab-pane fade" id="refundsTab">
                <div class="card border-0 shadow-sm">
                    <div class="table-responsive">
                        <table class="table table-sm align-middle mb-0">
                            <thead class="table-light">
                                <tr><th>Refund #</th><th>Receipt #</th><th>Booking</th><th>Guest</th><th>Amount</th><th>Reason</th><th>Processed By</th></tr>
                            </thead>
                            <tbody>
                                @forelse($refunds as $r)
                                <tr>
                                    <td class="fw-semibold">
                                        {{ $r->refund_number }}
                                        <div class="small text-muted">{{ $r->refunded_at->format('d M Y H:i') }}</div>
                                    </td>
                                    <td>{{ $r->payment?->receipt_number ?? '-' }}</td>
                                    <td><a href="{{ route('bookings.show', $r->booking) }}">{{ $r->booking->booking_number }}</a></td>
                                    <td>{{ $r->booking->customer->full_name }}@if($r->booking->customer?->trashed()) <span class="badge bg-secondary">Archived</span>@endif</td>
                                    <td class="fw-semibold text-danger">-{{ $currencySymbol }}{{ number_format($r->amount, 2) }}</td>
                                    <td class="small">{{ $r->reason }}</td>
                                    <td>{{ $r->processor?->name ?? 'System' }}</td>
                                </tr>
                                @empty
                                <tr><td colspan="7" class="text-center text-muted py-4">No refunds recorded.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <div class="tab-pane fade" id="invoicesTab">
                <div class="card border-0 shadow-sm">
                    <div class="table-responsive">
                        <table class="table table-sm align-middle mb-0">
                            <thead class="table-light">
                                <tr><th>Invoice #</th><th>Booking</th><th>Guest</th><th>Total</th><th>Status</th><th class="text-end">PDF</th></tr>
                            </thead>
                            <tbody>
                                @forelse($invoices as $inv)
                                <tr>
                                    <td class="fw-semibold">
                                        {{ $inv->invoice_number }}
                                        <div class="small text-muted">{{ $inv->issued_at->format('d M Y') }}</div>
                                    </td>
                                    <td><a href="{{ route('bookings.show', $inv->booking) }}">{{ $inv->booking->booking_number }}</a></td>
                                    <td>{{ $inv->customer->full_name }}@if($inv->customer?->trashed()) <span class="badge bg-secondary">Archived</span>@endif</td>
                                    <td class="fw-semibold">{{ $currencySymbol }}{{ number_format($inv->total_amount, 2) }}</td>
                                    <td>
                                        @php($badge = match($inv->status) { 'paid' => 'success', 'partial' => 'warning text-dark', 'void' => 'secondary', default => 'danger' })
                                        <span class="badge bg-{{ $badge }}">{{ ucfirst($inv->status) }}</span>
                                    </td>
                                    <td class="text-end">
                                        <a href="{{ route('bookings.invoice-pdf', $inv->booking) }}" class="btn btn-sm btn-outline-primary">Invoice PDF</a>
                                    </td>
                                </tr>
                                @empty
                                <tr><td colspan="6" class="text-center text-muted py-4">No invoices generated yet.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="col-lg-4">
        @if(auth()->user()->hasPermission('payments.create'))
        <div class="card border-0 shadow-sm">
            <div class="card-header bg-white fw-semibold">Record New Payment</div>
            <div class="card-body">
                <form method="POST" action="{{ route('payments.store') }}">
                    @csrf
                    <div class="mb-2">
                        <label class="form-label small">Booking (Pending Balance) *</label>
                        <select name="booking_id" class="form-select form-select-sm" required>
                            <option value="">Select booking...</option>
                            @foreach($pendingBookings as $b)
                                <option value="{{ $b->id }}">{{ $b->booking_number }} - {{ $b->customer->full_name }}@if($b->customer?->trashed()) (Archived)@endif (Bal: {{ $currencySymbol }}{{ number_format($b->balance_amount, 2) }})</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="mb-2">
                        <label class="form-label small">Payment Method *</label>
                        <select name="payment_method_id" class="form-select form-select-sm" required>
                            @foreach($paymentMethods as $pm)<option value="{{ $pm->id }}">{{ $pm->name }}</option>@endforeach
                        </select>
                    </div>
                    <div class="mb-2">
                        <label class="form-label small">Payment Type *</label>
                        <select name="payment_type" class="form-select form-select-sm" required>
                            <option value="partial">Partial Payment</option>
                            <option value="advance">Advance Payment</option>
                            <option value="final">Final Settlement</option>
                        </select>
                    </div>
                    <div class="mb-2"><label class="form-label small">Amount *</label><input type="number" step="0.01" min="0.01" name="amount" class="form-control form-control-sm" required></div>
                    <div class="mb-2"><label class="form-label small">Reference / UTR / Approval Code</label><input name="reference_number" class="form-control form-control-sm" placeholder="Never store card numbers or CVVs"></div>
                    <div class="mb-3"><label class="form-label small">Notes</label><input name="notes" class="form-control form-control-sm"></div>
                    <button class="btn btn-primary btn-sm w-100">Record Payment</button>
                </form>
            </div>
        </div>
        @endif
    </div>
</div>
@endsection
