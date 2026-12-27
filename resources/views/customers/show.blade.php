@extends('layouts.app')
@section('title', $customer->full_name)
@section('page_title', $customer->full_name)

@section('content')
<div class="row g-4">
    <div class="col-lg-4">
        <div class="card border-0 shadow-sm">
            <div class="card-body">
                <h5 class="fw-bold">
                    {{ $customer->full_name }}
                    @if($customer->trashed())
                    <span class="badge bg-secondary ms-1">Archived</span>
                    @endif
                </h5>
                <p class="mb-1"><i class="bi bi-telephone me-2"></i>{{ $customer->phone }}</p>
                <p class="mb-1"><i class="bi bi-envelope me-2"></i>{{ $customer->email ?? '-' }}</p>
                <p class="mb-1"><i class="bi bi-card-text me-2"></i>{{ $customer->id_proof_type }} {{ $customer->id_proof_number }}</p>
                <p class="text-muted small mt-2">{{ $customer->address }} {{ $customer->city?->name }} {{ $customer->state?->name }} {{ $customer->country?->name }}</p>
                <div class="d-flex flex-wrap gap-2 mt-3">
                    @if($customer->trashed())
                    <div class="alert alert-warning small py-2 mb-0 w-100">This customer is archived. Historical bookings and payments remain accessible.</div>
                    @if(auth()->user()->hasPermission('customers.manage'))
                    <form method="POST" action="{{ route('customers.restore', $customer) }}" onsubmit="return confirm('Restore this customer?');">
                        @csrf
                        <button class="btn btn-sm btn-success">Restore Customer</button>
                    </form>
                    @endif
                    @else
                    @if(auth()->user()->hasPermission('bookings.create'))
                    <a href="{{ route('bookings.create', ['customer_id' => $customer->id]) }}" class="btn btn-sm btn-primary">New Booking</a>
                    @endif
                    @if(auth()->user()->hasPermission('customers.manage'))
                    <a href="{{ route('customers.edit', $customer) }}" class="btn btn-sm btn-outline-secondary">Edit</a>
                    <form method="POST" action="{{ route('customers.destroy', $customer) }}" onsubmit="return confirm('Archive this customer?');">
                        @csrf @method('DELETE')
                        <button class="btn btn-sm btn-outline-danger">Archive</button>
                    </form>
                    @endif
                    @endif
                </div>
            </div>
        </div>
    </div>
    <div class="col-lg-8">
        <div class="card border-0 shadow-sm mb-4">
            <div class="card-header bg-white fw-semibold">Previous Bookings</div>
            <div class="table-responsive">
                <table class="table table-sm mb-0">
                    <thead class="table-light"><tr><th>Booking #</th><th>Dates</th><th>Status</th><th class="text-end">Total</th></tr></thead>
                    <tbody>
                        @forelse($customer->bookings as $b)
                        <tr>
                            <td><a href="{{ route('bookings.show', $b) }}">{{ $b->booking_number }}</a></td>
                            <td>{{ $b->check_in_date->format('d M') }} - {{ $b->check_out_date->format('d M Y') }}</td>
                            <td>{{ ucfirst(str_replace('_', ' ', $b->status)) }}</td>
                            <td class="text-end">{{ $currencySymbol }}{{ number_format($b->total_amount, 2) }}</td>
                        </tr>
                        @empty
                        <tr><td colspan="4" class="text-center text-muted py-3">No bookings.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
        <div class="card border-0 shadow-sm">
            <div class="card-header bg-white fw-semibold">Payment History</div>
            <div class="table-responsive">
                <table class="table table-sm mb-0">
                    <thead class="table-light"><tr><th>Receipt #</th><th>Date</th><th>Method</th><th class="text-end">Amount</th></tr></thead>
                    <tbody>
                        @forelse($customer->payments as $p)
                        <tr>
                            <td>{{ $p->receipt_number }}</td>
                            <td>{{ $p->paid_at->format('d M Y') }}</td>
                            <td>{{ $p->paymentMethod->name }}</td>
                            <td class="text-end">{{ $currencySymbol }}{{ number_format($p->amount, 2) }}</td>
                        </tr>
                        @empty
                        <tr><td colspan="4" class="text-center text-muted py-3">No payments.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection
