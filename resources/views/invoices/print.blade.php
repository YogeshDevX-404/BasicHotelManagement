<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tax Invoice {{ $booking->invoice?->invoice_number ?? $booking->booking_number }}</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <style>
        body { background: #f8fafc; color: #1e293b; }
        .print-sheet { max-width: 860px; margin: 24px auto; background: #fff; padding: 32px; border-radius: 8px; box-shadow: 0 2px 12px rgba(0,0,0,.06); }
        @media print {
            body { background: #fff !important; }
            .no-print { display: none !important; }
            .print-sheet { box-shadow: none !important; margin: 0 !important; padding: 0 !important; max-width: 100% !important; }
        }
    </style>
</head>
<body>
<div class="container py-3">
    <div class="d-flex justify-content-between align-items-center mb-3 no-print" style="max-width: 860px; margin: 0 auto;">
        <a href="{{ route('bookings.show', $booking) }}" class="btn btn-outline-secondary btn-sm"><i class="bi bi-arrow-left me-1"></i>Back to Booking</a>
        <div class="d-flex gap-2">
            <a href="{{ route('bookings.invoice-pdf', $booking) }}" class="btn btn-outline-danger btn-sm"><i class="bi bi-file-pdf me-1"></i>Download PDF</a>
            <button type="button" onclick="window.print()" class="btn btn-primary btn-sm"><i class="bi bi-printer me-1"></i>Print Invoice</button>
        </div>
    </div>

    <div class="print-sheet">
        <div class="d-flex justify-content-between align-items-start border-bottom pb-3 mb-4">
            <div>
                <h2 class="h4 fw-bold text-primary mb-1">{{ $globalHotel->name ?? 'GrandStay Heritage Hotel' }}</h2>
                <div class="small text-muted">{{ $globalHotel->address ?? '' }}</div>
                <div class="small text-muted">Phone: {{ $globalHotel->phone ?? '-' }} | GSTIN: {{ $globalHotel->gstin ?? 'N/A' }}</div>
            </div>
            <div class="text-end">
                <div class="text-uppercase small text-muted fw-semibold">Tax Invoice</div>
                <div class="h5 fw-bold mb-1">{{ $booking->invoice?->invoice_number ?? $booking->booking_number }}</div>
                <span class="badge bg-{{ ($booking->invoice?->status ?? 'unpaid') === 'paid' ? 'success' : 'warning text-dark' }}">
                    {{ strtoupper($booking->invoice?->status ?? 'unpaid') }}
                </span>
            </div>
        </div>

        <div class="row mb-4 small">
            <div class="col-sm-6">
                <div class="text-uppercase text-muted fw-semibold mb-1">Billed To</div>
                <div class="fw-bold">{{ $booking->customer->full_name }}@if($booking->customer?->trashed()) <span class="badge bg-secondary">Archived</span>@endif</div>
                <div>{{ $booking->customer->phone }} {{ $booking->customer->email ? '| '.$booking->customer->email : '' }}</div>
                @if($booking->customer->address)
                    <div class="text-muted">{{ $booking->customer->address }}</div>
                @endif
            </div>
            <div class="col-sm-6 text-sm-end mt-2 mt-sm-0">
                <div><strong>Booking #:</strong> {{ $booking->booking_number }}</div>
                <div><strong>Issued Date:</strong> {{ ($booking->invoice?->issued_at ?? $booking->created_at)->format('d M Y') }}</div>
                <div><strong>Stay Period:</strong> {{ $booking->check_in_date->format('d M Y') }} – {{ $booking->check_out_date->format('d M Y') }} ({{ $booking->nights }} Nights)</div>
            </div>
        </div>

        <div class="table-responsive mb-4">
            <table class="table table-bordered table-sm align-middle">
                <thead class="table-light">
                    <tr><th>Description</th><th class="text-end">Qty</th><th class="text-end">Unit Price</th><th class="text-end">Total</th></tr>
                </thead>
                <tbody>
                    @foreach($booking->invoice?->items ?? [] as $item)
                    <tr>
                        <td>{{ $item->description }}</td>
                        <td class="text-end">{{ $item->quantity }}</td>
                        <td class="text-end">{{ $currencySymbol }}{{ number_format($item->unit_price, 2) }}</td>
                        <td class="text-end">{{ $currencySymbol }}{{ number_format($item->total_price, 2) }}</td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <div class="row justify-content-end mb-4">
            <div class="col-md-6">
                <table class="table table-sm table-bordered mb-0">
                    <tr><th>Subtotal</th><td class="text-end">{{ $currencySymbol }}{{ number_format($booking->subtotal, 2) }}</td></tr>
                    <tr><th>Discount</th><td class="text-end">-{{ $currencySymbol }}{{ number_format($booking->discount_amount, 2) }}</td></tr>
                    <tr><th>Taxable Amount</th><td class="text-end">{{ $currencySymbol }}{{ number_format($booking->taxable_amount, 2) }}</td></tr>
                    @foreach($booking->taxes as $bt)
                    <tr><th>{{ $bt->tax_name }} ({{ $bt->rate }}%)</th><td class="text-end">{{ $currencySymbol }}{{ number_format($bt->tax_amount, 2) }}</td></tr>
                    @endforeach
                    <tr><th>Total GST</th><td class="text-end">{{ $currencySymbol }}{{ number_format($booking->tax_amount, 2) }}</td></tr>
                    <tr class="table-light"><th>Grand Total</th><td class="text-end fw-bold">{{ $currencySymbol }}{{ number_format($booking->total_amount, 2) }}</td></tr>
                    <tr><th>Paid Amount</th><td class="text-end text-success">{{ $currencySymbol }}{{ number_format($booking->paid_amount, 2) }}</td></tr>
                    <tr><th>Balance Due</th><td class="text-end fw-bold text-danger">{{ $currencySymbol }}{{ number_format($booking->balance_amount, 2) }}</td></tr>
                </table>
            </div>
        </div>

        @if($booking->payments->isNotEmpty())
        <h6 class="fw-semibold mb-2">Payment History</h6>
        <table class="table table-sm table-bordered small mb-4">
            <thead class="table-light"><tr><th>Receipt #</th><th>Date</th><th>Method</th><th class="text-end">Amount</th><th>Status</th></tr></thead>
            <tbody>
                @foreach($booking->payments as $p)
                <tr>
                    <td>{{ $p->receipt_number }}</td>
                    <td>{{ $p->paid_at->format('d M Y H:i') }}</td>
                    <td>{{ $p->paymentMethod->name }}</td>
                    <td class="text-end">{{ $currencySymbol }}{{ number_format($p->amount, 2) }}</td>
                    <td>{{ ucfirst($p->status) }}</td>
                </tr>
                @endforeach
            </tbody>
        </table>
        @endif

        <div class="border-top pt-3 small text-muted text-center">
            {{ $globalSetting->invoice_footer ?? 'Thank you for staying with us.' }}
        </div>
    </div>
</div>
</body>
</html>
