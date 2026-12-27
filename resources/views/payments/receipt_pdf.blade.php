<!DOCTYPE html>
<html>
<head>
<meta charset="utf-8">
<style>
body { font-family: DejaVu Sans, sans-serif; font-size: 12px; color: #1e293b; }
.header { border-bottom: 2px solid #0d6efd; padding-bottom: 10px; margin-bottom: 20px; }
table { width: 100%; border-collapse: collapse; margin-top: 12px; }
th, td { border: 1px solid #cbd5e1; padding: 8px; text-align: left; }
th { background: #f1f5f9; width: 35%; }
.right { text-align: right; }
</style>
</head>
<body>
<div class="header">
    <h2>{{ $globalHotel->name ?? 'GrandStay Heritage Hotel' }}</h2>
    <div>{{ $globalHotel->address ?? '' }} | GSTIN: {{ $globalHotel->gstin ?? 'N/A' }}</div>
    <h3>Payment Receipt: {{ $payment->receipt_number }}</h3>
</div>
<p><strong>Date:</strong> {{ $payment->paid_at->format('d M Y h:i A') }} | <strong>Status:</strong> {{ strtoupper($payment->status) }}</p>
<p><strong>Received From:</strong> {{ $payment->customer->full_name }}@if($payment->customer?->trashed()) (Archived)@endif ({{ $payment->customer->phone }})</p>
<p><strong>Booking #:</strong> {{ $payment->booking->booking_number }} | <strong>Rooms:</strong> {{ $payment->booking->bookingRooms->map(fn($br) => 'Room ' . $br->room->room_number)->join(', ') }}</p>
<table>
    <tr><th>Payment Method</th><td>{{ $payment->paymentMethod->name }}</td></tr>
    <tr><th>Payment Type</th><td>{{ ucfirst($payment->payment_type) }}</td></tr>
    <tr><th>Reference / UTR</th><td>{{ $payment->reference_number ?? '-' }}</td></tr>
    <tr><th>Received By</th><td>{{ $payment->receiver?->name ?? 'Staff' }}</td></tr>
    <tr><th>Amount Paid</th><td><strong>{{ $currencySymbol }}{{ number_format($payment->amount, 2) }}</strong></td></tr>
</table>
<table style="margin-top: 18px;">
    <tr><th>Booking Total</th><td class="right">{{ $currencySymbol }}{{ number_format($payment->booking->total_amount, 2) }}</td></tr>
    <tr><th>Total Paid To Date</th><td class="right">{{ $currencySymbol }}{{ number_format($payment->booking->paid_amount, 2) }}</td></tr>
    <tr><th>Remaining Balance</th><td class="right"><strong>{{ $currencySymbol }}{{ number_format($payment->booking->balance_amount, 2) }}</strong></td></tr>
</table>
<p style="margin-top:24px;font-size:11px;color:#64748b;">{{ $globalSetting->receipt_footer ?? 'Computer-generated receipt.' }}</p>
</body>
</html>
