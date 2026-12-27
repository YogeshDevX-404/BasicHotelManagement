<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Payment Receipt {{ $payment->receipt_number }}</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <style>
        body { background: #f8fafc; color: #1e293b; }
        .print-sheet { max-width: 720px; margin: 24px auto; background: #fff; padding: 28px; border-radius: 8px; box-shadow: 0 2px 12px rgba(0,0,0,.06); }
        @media print {
            body { background: #fff !important; }
            .no-print { display: none !important; }
            .print-sheet { box-shadow: none !important; margin: 0 !important; padding: 0 !important; max-width: 100% !important; }
        }
    </style>
</head>
<body>
<div class="container py-3">
    <div class="d-flex justify-content-between align-items-center mb-3 no-print" style="max-width: 720px; margin: 0 auto;">
        <a href="{{ route('payments.index') }}" class="btn btn-outline-secondary btn-sm"><i class="bi bi-arrow-left me-1"></i>Back to Payments</a>
        <div class="d-flex gap-2">
            <a href="{{ route('payments.receipt-pdf', $payment) }}" class="btn btn-outline-danger btn-sm"><i class="bi bi-file-pdf me-1"></i>Download PDF</a>
            <button type="button" onclick="window.print()" class="btn btn-primary btn-sm"><i class="bi bi-printer me-1"></i>Print Receipt</button>
        </div>
    </div>

    <div class="print-sheet">
        <div class="d-flex justify-content-between align-items-start border-bottom pb-3 mb-3">
            <div>
                <h2 class="h4 fw-bold text-primary mb-1">{{ $globalHotel->name ?? 'GrandStay Heritage Hotel' }}</h2>
                <div class="small text-muted">{{ $globalHotel->address ?? '' }}</div>
                <div class="small text-muted">GSTIN: {{ $globalHotel->gstin ?? 'N/A' }}</div>
            </div>
            <div class="text-end">
                <div class="text-uppercase small text-muted fw-semibold">Payment Receipt</div>
                <div class="h5 fw-bold mb-1">{{ $payment->receipt_number }}</div>
                <span class="badge bg-{{ $payment->status === 'completed' ? 'success' : 'warning text-dark' }}">{{ strtoupper($payment->status) }}</span>
            </div>
        </div>

        <div class="row small mb-3">
            <div class="col-sm-6">
                <div><strong>Received From:</strong> {{ $payment->customer->full_name }}@if($payment->customer?->trashed()) <span class="badge bg-secondary">Archived</span>@endif</div>
                <div class="text-muted">{{ $payment->customer->phone }}</div>
            </div>
            <div class="col-sm-6 text-sm-end mt-2 mt-sm-0">
                <div><strong>Date:</strong> {{ $payment->paid_at->format('d M Y h:i A') }}</div>
                <div><strong>Booking #:</strong> {{ $payment->booking->booking_number }}</div>
            </div>
        </div>

        <table class="table table-sm table-bordered mb-3">
            <tr><th style="width: 38%;" class="table-light">Payment Method</th><td>{{ $payment->paymentMethod->name }}</td></tr>
            <tr><th class="table-light">Payment Type</th><td>{{ ucfirst($payment->payment_type) }}</td></tr>
            <tr><th class="table-light">Reference / UTR</th><td>{{ $payment->reference_number ?? '-' }}</td></tr>
            <tr><th class="table-light">Rooms</th><td>{{ $payment->booking->bookingRooms->map(fn($br) => 'Room ' . $br->room->room_number)->join(', ') }}</td></tr>
            <tr><th class="table-light">Received By</th><td>{{ $payment->receiver?->name ?? 'Staff' }}</td></tr>
            <tr><th class="table-light">Amount Paid</th><td class="fw-bold text-success fs-6">{{ $currencySymbol }}{{ number_format($payment->amount, 2) }}</td></tr>
        </table>

        <table class="table table-sm table-bordered mb-4">
            <tr><th style="width: 38%;" class="table-light">Booking Total</th><td class="text-end">{{ $currencySymbol }}{{ number_format($payment->booking->total_amount, 2) }}</td></tr>
            <tr><th class="table-light">Total Paid To Date</th><td class="text-end">{{ $currencySymbol }}{{ number_format($payment->booking->paid_amount, 2) }}</td></tr>
            <tr><th class="table-light">Remaining Balance</th><td class="text-end fw-bold">{{ $currencySymbol }}{{ number_format($payment->booking->balance_amount, 2) }}</td></tr>
        </table>

        <div class="border-top pt-3 small text-muted text-center">
            {{ $globalSetting->receipt_footer ?? 'Computer-generated payment receipt.' }}
        </div>
    </div>
</div>
</body>
</html>
