@extends('layouts.app')
@section('title', 'Dashboard')
@section('page_title', 'Hotel Operations Dashboard')

@section('content')
<div class="row g-3 mb-4">
    <div class="col-6 col-md-4 col-xl-2">
        <div class="card kpi-card bg-white p-3 h-100">
            <div class="text-muted small">Total Rooms</div>
            <div class="fs-3 fw-bold text-dark">{{ $totalRooms }}</div>
            <div class="small text-success">{{ $availableRooms }} available</div>
        </div>
    </div>
    <div class="col-6 col-md-4 col-xl-2">
        <div class="card kpi-card bg-white p-3 h-100">
            <div class="text-muted small">Occupied / Reserved</div>
            <div class="fs-3 fw-bold text-primary">{{ $occupiedRooms }} / {{ $reservedRooms }}</div>
            <div class="small text-muted">Live room status</div>
        </div>
    </div>
    <div class="col-6 col-md-4 col-xl-2">
        <div class="card kpi-card bg-white p-3 h-100">
            <div class="text-muted small">Today's Check-Ins</div>
            <div class="fs-3 fw-bold text-info">{{ $todayCheckIns }}</div>
            <div class="small text-muted">Check-outs: {{ $todayCheckOuts }}</div>
        </div>
    </div>
    <div class="col-6 col-md-4 col-xl-2">
        <div class="card kpi-card bg-white p-3 h-100">
            <div class="text-muted small">Total Customers</div>
            <div class="fs-3 fw-bold text-dark">{{ $totalCustomers }}</div>
            <div class="small text-muted">Registered guests</div>
        </div>
    </div>
    <div class="col-6 col-md-4 col-xl-2">
        <div class="card kpi-card bg-white p-3 h-100">
            <div class="text-muted small">Today's Revenue</div>
            <div class="fs-4 fw-bold text-success">{{ $currencySymbol }}{{ number_format($todayRevenue, 2) }}</div>
            <div class="small text-muted">Completed receipts</div>
        </div>
    </div>
    <div class="col-6 col-md-4 col-xl-2">
        <div class="card kpi-card bg-white p-3 h-100">
            <div class="text-muted small">Pending Payments</div>
            <div class="fs-4 fw-bold text-danger">{{ $currencySymbol }}{{ number_format($pendingPayments, 2) }}</div>
            <div class="small text-muted">Outstanding balance</div>
        </div>
    </div>
</div>

@if($lowStockItems->isNotEmpty())
<div class="alert alert-warning d-flex align-items-center justify-content-between shadow-sm mb-4">
    <div>
        <i class="bi bi-exclamation-triangle-fill me-2"></i>
        <strong>Low Stock Alert:</strong>
        {{ $lowStockItems->pluck('name')->join(', ') }}
    </div>
    @if(auth()->user()->hasPermission('inventory.view'))
        <a href="{{ route('inventory.index', ['low_stock' => 1]) }}" class="btn btn-sm btn-warning">Review Inventory</a>
    @endif
</div>
@endif

<div class="row g-3 mb-4">
    <div class="col-lg-8">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-header bg-white fw-semibold">Monthly Revenue (Last 6 Months)</div>
            <div class="card-body">
                <canvas id="revenueChart" height="110"></canvas>
            </div>
        </div>
    </div>
    <div class="col-lg-4">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-header bg-white fw-semibold">Room Occupancy Breakdown</div>
            <div class="card-body">
                <canvas id="occupancyChart" height="220"></canvas>
            </div>
        </div>
    </div>
</div>

<div class="row g-3">
    <div class="col-lg-7">
        <div class="card border-0 shadow-sm">
            <div class="card-header bg-white d-flex justify-content-between align-items-center">
                <span class="fw-semibold">Recent Bookings</span>
                @if(auth()->user()->hasPermission('bookings.view'))
                    <a href="{{ route('bookings.index') }}" class="btn btn-sm btn-outline-primary">View All</a>
                @endif
            </div>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>Booking #</th>
                            <th>Customer</th>
                            <th>Rooms</th>
                            <th>Status</th>
                            <th class="text-end">Total</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($recentBookings as $b)
                        <tr>
                            <td><a href="{{ route('bookings.show', $b) }}" class="fw-semibold text-decoration-none">{{ $b->booking_number }}</a></td>
                            <td>{{ $b->customer->full_name }}</td>
                            <td>{{ $b->bookingRooms->pluck('room.room_number')->join(', ') }}</td>
                            <td><span class="badge bg-secondary">{{ ucfirst(str_replace('_', ' ', $b->status)) }}</span></td>
                            <td class="text-end">{{ $currencySymbol }}{{ number_format($b->total_amount, 2) }}</td>
                        </tr>
                        @empty
                        <tr><td colspan="5" class="text-center text-muted py-4">No bookings yet.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    <div class="col-lg-5">
        <div class="card border-0 shadow-sm">
            <div class="card-header bg-white d-flex justify-content-between align-items-center">
                <span class="fw-semibold">Recent Transactions</span>
                @if(auth()->user()->hasPermission('payments.view'))
                    <a href="{{ route('payments.index') }}" class="btn btn-sm btn-outline-primary">View All</a>
                @endif
            </div>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>Receipt #</th>
                            <th>Method</th>
                            <th class="text-end">Amount</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($recentTransactions as $t)
                        <tr>
                            <td>{{ $t->receipt_number }}<div class="small text-muted">{{ $t->customer->full_name }}</div></td>
                            <td>{{ $t->paymentMethod->name }}</td>
                            <td class="text-end fw-semibold text-success">{{ $currencySymbol }}{{ number_format($t->amount, 2) }}</td>
                        </tr>
                        @empty
                        <tr><td colspan="3" class="text-center text-muted py-4">No transactions recorded.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
new Chart(document.getElementById('revenueChart'), {
    type: 'bar',
    data: {
        labels: @json($revenueLabels),
        datasets: [{
            label: 'Revenue',
            data: @json($revenueSeries),
            backgroundColor: '#0d6efd',
            borderRadius: 6
        }]
    },
    options: { responsive: true, plugins: { legend: { display: false } } }
});

new Chart(document.getElementById('occupancyChart'), {
    type: 'doughnut',
    data: {
        labels: @json(array_keys($occupancyData)),
        datasets: [{
            data: @json(array_values($occupancyData)),
            backgroundColor: ['#198754', '#0d6efd', '#ffc107', '#0dcaf0', '#dc3545']
        }]
    },
    options: { responsive: true }
});
</script>
@endpush
