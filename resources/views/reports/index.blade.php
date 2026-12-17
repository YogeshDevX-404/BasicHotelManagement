@extends('layouts.app')
@section('title', 'Reports')
@section('page_title', 'Reports & Analytics')

@section('content')
<div class="card border-0 shadow-sm mb-4 no-print">
    <div class="card-body">
        <form method="GET" class="row g-2 align-items-end">
            <div class="col-12 col-md-3">
                <label class="form-label small fw-semibold">Report Type</label>
                <select name="type" id="reportTypeSelect" class="form-select form-select-sm" onchange="this.form.submit()">
                    <option value="daily_revenue" @selected($type === 'daily_revenue')>Daily Revenue Report</option>
                    <option value="monthly_revenue" @selected($type === 'monthly_revenue')>Monthly Revenue Report</option>
                    <option value="sales" @selected($type === 'sales')>Sales & Billing Report</option>
                    <option value="occupancy" @selected($type === 'occupancy')>Room Occupancy Report</option>
                    <option value="bookings" @selected($type === 'bookings')>Booking Report</option>
                    <option value="customers" @selected($type === 'customers')>Customer Report</option>
                    <option value="payments" @selected($type === 'payments')>Payment Report</option>
                    <option value="pending_payments" @selected($type === 'pending_payments')>Pending Payment Report</option>
                    <option value="inventory" @selected($type === 'inventory')>Inventory Report</option>
                </select>
            </div>
            <div class="col-6 col-md-2">
                <label class="form-label small fw-semibold">From</label>
                <input type="date" name="from_date" value="{{ $from }}" class="form-control form-control-sm">
            </div>
            <div class="col-6 col-md-2">
                <label class="form-label small fw-semibold">To</label>
                <input type="date" name="to_date" value="{{ $to }}" class="form-control form-control-sm">
            </div>

            @if($type === 'bookings')
            <div class="col-12 col-md-2">
                <label class="form-label small fw-semibold">Booking Status</label>
                <select name="status" class="form-select form-select-sm">
                    <option value="">All Statuses</option>
                    @foreach(['pending', 'confirmed', 'checked_in', 'checked_out', 'cancelled'] as $st)
                        <option value="{{ $st }}" @selected(($filters['status'] ?? '') === $st)>{{ ucfirst(str_replace('_', ' ', $st)) }}</option>
                    @endforeach
                </select>
            </div>
            @elseif($type === 'payments')
            <div class="col-12 col-md-2">
                <label class="form-label small fw-semibold">Payment Method</label>
                <select name="payment_method_id" class="form-select form-select-sm">
                    <option value="">All Methods</option>
                    @foreach($paymentMethods as $pm)
                        <option value="{{ $pm->id }}" @selected((string) ($filters['payment_method_id'] ?? '') === (string) $pm->id)>{{ $pm->name }}</option>
                    @endforeach
                </select>
            </div>
            @elseif($type === 'inventory')
            <div class="col-12 col-md-2">
                <label class="form-label small fw-semibold">Category</label>
                <select name="category_id" class="form-select form-select-sm">
                    <option value="">All Categories</option>
                    @foreach($inventoryCategories as $cat)
                        <option value="{{ $cat->id }}" @selected((string) ($filters['category_id'] ?? '') === (string) $cat->id)>{{ $cat->name }}</option>
                    @endforeach
                </select>
            </div>
            @endif

            <div class="col-12 col-md d-flex flex-wrap gap-2">
                <button class="btn btn-primary btn-sm"><i class="bi bi-funnel me-1"></i>Generate</button>
                <a href="{{ route('reports.pdf', request()->query()) }}" class="btn btn-outline-danger btn-sm"><i class="bi bi-file-pdf me-1"></i>PDF</a>
                <a href="{{ route('reports.excel', request()->query()) }}" class="btn btn-outline-success btn-sm"><i class="bi bi-file-excel me-1"></i>Excel</a>
                <button type="button" onclick="window.print()" class="btn btn-outline-secondary btn-sm"><i class="bi bi-printer me-1"></i>Print</button>
                @if(auth()->user()->hasPermission('reports.gst'))
                    <a href="{{ route('gst-reports.index') }}" class="btn btn-outline-primary btn-sm ms-auto"><i class="bi bi-receipt-cutoff me-1"></i>GST Report</a>
                @endif
            </div>
        </form>
    </div>
</div>

<div class="row g-3 mb-4">
    @foreach($report['summary'] as $k => $v)
    <div class="col-6 col-md-3">
        <div class="card border-0 shadow-sm p-3 h-100">
            <div class="small text-muted">{{ $k }}</div>
            <div class="fs-5 fw-bold text-primary">{{ $v }}</div>
        </div>
    </div>
    @endforeach
</div>

<div class="card border-0 shadow-sm">
    <div class="card-header bg-white d-flex flex-wrap justify-content-between align-items-center gap-2">
        <div>
            <span class="fw-bold">{{ $report['title'] }}</span>
            <span class="text-muted small ms-2">{{ $from }} to {{ $to }}</span>
        </div>
        <span class="small text-muted">{{ $globalHotel->name ?? 'GrandStay HMS' }}</span>
    </div>
    <div class="table-responsive">
        <table class="table table-sm table-hover align-middle mb-0">
            <thead class="table-light">
                <tr>@foreach($report['headers'] as $h)<th>{{ $h }}</th>@endforeach</tr>
            </thead>
            <tbody>
                @forelse($report['rows'] as $row)
                <tr>@foreach($row as $cell)<td>{{ $cell }}</td>@endforeach</tr>
                @empty
                <tr><td colspan="{{ count($report['headers']) }}" class="text-center text-muted py-4">No records for selected filters.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
