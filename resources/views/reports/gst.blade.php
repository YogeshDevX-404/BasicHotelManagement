@extends('layouts.app')
@section('title', 'GST Reports')
@section('page_title', 'GST Filing Preparation Report')

@section('content')
<div class="alert alert-info small no-print">
    <i class="bi bi-info-circle me-1"></i>
    This report summarizes taxable values and CGST/SGST/IGST splits for GST filing preparation. Review figures with your accountant prior to statutory portal submission.<br>
    <strong>GST Reporting Basis: Invoice Issued Date</strong><br>
    Pending bookings and void invoices are excluded. Unpaid and partially paid issued invoices are included.
</div>

<div class="card border-0 shadow-sm mb-4 no-print">
    <div class="card-body">
        <form method="GET" class="row g-2 align-items-end">
            <div class="col-6 col-md-3"><label class="form-label small fw-semibold">From Date</label><input type="date" name="from_date" value="{{ $from }}" class="form-control form-control-sm"></div>
            <div class="col-6 col-md-3"><label class="form-label small fw-semibold">To Date</label><input type="date" name="to_date" value="{{ $to }}" class="form-control form-control-sm"></div>
            <div class="col-12 col-md-2">
                <label class="form-label small fw-semibold">GST Mode</label>
                <select name="gst_type" class="form-select form-select-sm">
                    <option value="">All Modes</option>
                    <option value="intra_state" @selected(($gstType ?? '') === 'intra_state')>Intra-State (CGST/SGST)</option>
                    <option value="inter_state" @selected(($gstType ?? '') === 'inter_state')>Inter-State (IGST)</option>
                </select>
            </div>
            <div class="col-12 col-md-4 d-flex flex-wrap gap-2">
                <button class="btn btn-primary btn-sm"><i class="bi bi-funnel me-1"></i>Filter</button>
                <a href="{{ route('gst-reports.pdf', request()->query()) }}" class="btn btn-outline-danger btn-sm"><i class="bi bi-file-pdf me-1"></i>PDF</a>
                <a href="{{ route('gst-reports.excel', request()->query()) }}" class="btn btn-outline-success btn-sm"><i class="bi bi-file-excel me-1"></i>Excel</a>
                <button type="button" onclick="window.print()" class="btn btn-outline-secondary btn-sm"><i class="bi bi-printer me-1"></i>Print</button>
            </div>
        </form>
    </div>
</div>

<div class="row g-3 mb-4">
    <div class="col-6 col-md-2"><div class="card p-3 border-0 shadow-sm"><div class="small text-muted">Taxable</div><div class="fw-bold">{{ $currencySymbol }}{{ number_format($totals['taxable'], 2) }}</div></div></div>
    <div class="col-6 col-md-2"><div class="card p-3 border-0 shadow-sm"><div class="small text-muted">CGST</div><div class="fw-bold">{{ $currencySymbol }}{{ number_format($totals['cgst'], 2) }}</div></div></div>
    <div class="col-6 col-md-2"><div class="card p-3 border-0 shadow-sm"><div class="small text-muted">SGST</div><div class="fw-bold">{{ $currencySymbol }}{{ number_format($totals['sgst'], 2) }}</div></div></div>
    <div class="col-6 col-md-2"><div class="card p-3 border-0 shadow-sm"><div class="small text-muted">IGST</div><div class="fw-bold">{{ $currencySymbol }}{{ number_format($totals['igst'], 2) }}</div></div></div>
    <div class="col-6 col-md-2"><div class="card p-3 border-0 shadow-sm"><div class="small text-muted">Total GST</div><div class="fw-bold text-primary">{{ $currencySymbol }}{{ number_format($totals['total_tax'], 2) }}</div></div></div>
    <div class="col-6 col-md-2"><div class="card p-3 border-0 shadow-sm"><div class="small text-muted">Grand Total</div><div class="fw-bold text-success">{{ $currencySymbol }}{{ number_format($totals['grand_total'], 2) }}</div></div></div>
</div>

<div class="card border-0 shadow-sm">
    <div class="table-responsive">
        <table class="table table-sm table-hover align-middle mb-0">
            <thead class="table-light"><tr><th>Invoice Date</th><th>Booking #</th><th>Invoice #</th><th>Customer</th><th>Mode</th><th>Taxable</th><th>CGST</th><th>SGST</th><th>IGST</th><th>Total Tax</th><th>Total</th></tr></thead>
            <tbody>
                @forelse($bookings as $b)
                <tr>
                    <td>{{ $b->invoice?->issued_at?->format('d M Y') ?? '-' }}</td>
                    <td><a href="{{ route('bookings.show', $b) }}">{{ $b->booking_number }}</a></td>
                    <td>{{ $b->invoice?->invoice_number ?? '-' }}</td>
                    <td>{{ $b->customer->full_name }}@if($b->customer?->trashed()) <span class="badge bg-secondary">Archived</span>@endif</td>
                    <td><span class="badge bg-light text-dark border">{{ strtoupper(str_replace('_', '-', $b->gst_type)) }}</span></td>
                    <td>{{ number_format($b->taxable_amount, 2) }}</td>
                    <td>{{ number_format($b->taxes->where('tax_type', 'cgst')->sum('tax_amount'), 2) }}</td>
                    <td>{{ number_format($b->taxes->where('tax_type', 'sgst')->sum('tax_amount'), 2) }}</td>
                    <td>{{ number_format($b->taxes->where('tax_type', 'igst')->sum('tax_amount'), 2) }}</td>
                    <td class="fw-semibold">{{ number_format($b->tax_amount, 2) }}</td>
                    <td class="fw-bold">{{ number_format($b->total_amount, 2) }}</td>
                </tr>
                @empty
                <tr><td colspan="11" class="text-center text-muted py-4">No GST transactions found.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
