@extends('layouts.app')
@section('title', 'Bookings')
@section('page_title', 'Bookings & Reservations')

@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <form class="d-flex flex-wrap gap-2" method="GET">
        <input type="text" name="search" value="{{ request('search') }}" class="form-control form-control-sm" placeholder="Booking # or customer...">
        <select name="status" class="form-select form-select-sm" style="width: 150px;">
            <option value="">All Statuses</option>
            @foreach(\App\Models\Booking::STATUSES as $st)
                <option value="{{ $st }}" @selected(request('status') === $st)>{{ ucfirst(str_replace('_', ' ', $st)) }}</option>
            @endforeach
        </select>
        <input type="date" name="from_date" value="{{ request('from_date') }}" class="form-control form-control-sm">
        <input type="date" name="to_date" value="{{ request('to_date') }}" class="form-control form-control-sm">
        <button class="btn btn-sm btn-outline-primary">Filter</button>
    </form>
    @if(auth()->user()->hasPermission('bookings.create'))
    <a href="{{ route('bookings.create') }}" class="btn btn-primary btn-sm">
        <i class="bi bi-plus-lg me-1"></i>New Booking
    </a>
    @endif
</div>

<div class="card border-0 shadow-sm">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
                <tr>
                    <th>Booking #</th>
                    <th>Customer</th>
                    <th>Rooms</th>
                    <th>Check-in</th>
                    <th>Check-out</th>
                    <th>Total</th>
                    <th>Balance</th>
                    <th>Status</th>
                    <th class="text-end">Actions</th>
                </tr>
            </thead>
            <tbody>
                @forelse($bookings as $b)
                <tr>
                    <td><a href="{{ route('bookings.show', $b) }}" class="fw-semibold text-decoration-none">{{ $b->booking_number }}</a></td>
                    <td>{{ $b->customer->full_name }}@if($b->customer?->trashed()) <span class="badge bg-secondary">Archived</span>@endif<div class="small text-muted">{{ $b->customer->phone }}</div></td>
                    <td>{{ $b->bookingRooms->pluck('room.room_number')->join(', ') }}</td>
                    <td>{{ $b->check_in_date->format('d M Y') }}</td>
                    <td>{{ $b->check_out_date->format('d M Y') }}</td>
                    <td>{{ $currencySymbol }}{{ number_format($b->total_amount, 2) }}</td>
                    <td class="{{ $b->balance_amount > 0 ? 'text-danger fw-semibold' : 'text-success' }}">
                        {{ $currencySymbol }}{{ number_format($b->balance_amount, 2) }}
                    </td>
                    <td><span class="badge bg-primary-subtle text-primary">{{ ucfirst(str_replace('_', ' ', $b->status)) }}</span></td>
                    <td class="text-end">
                        <a href="{{ route('bookings.show', $b) }}" class="btn btn-sm btn-outline-secondary">Details</a>
                    </td>
                </tr>
                @empty
                <tr><td colspan="9" class="text-center text-muted py-4">No bookings found.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="card-footer bg-white">{{ $bookings->links() }}</div>
</div>
@endsection
