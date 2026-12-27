<!DOCTYPE html>
<html>
<head>
<meta charset="utf-8">
<style>
body { font-family: DejaVu Sans, sans-serif; font-size: 12px; color: #1e293b; }
.header { border-bottom: 2px solid #0d6efd; padding-bottom: 10px; margin-bottom: 18px; }
table { width: 100%; border-collapse: collapse; margin-top: 12px; }
th, td { border: 1px solid #cbd5e1; padding: 7px; }
th { background: #f1f5f9; text-align: left; }
.right { text-align: right; }
</style>
</head>
<body>
<div class="header">
    <h2>{{ $globalHotel->name ?? 'GrandStay Heritage Hotel' }}</h2>
    <div>{{ $globalHotel->address ?? '' }} | GSTIN: {{ $globalHotel->gstin ?? 'N/A' }}</div>
    <h3>Tax Invoice: {{ $booking->invoice?->invoice_number ?? $booking->booking_number }} ({{ strtoupper($booking->invoice?->status ?? 'unpaid') }})</h3>
</div>
<p><strong>Billed To:</strong> {{ $booking->customer->full_name }}@if($booking->customer?->trashed()) (Archived)@endif ({{ $booking->customer->phone }})</p>
<p><strong>Booking #:</strong> {{ $booking->booking_number }} | <strong>Stay:</strong> {{ $booking->check_in_date->format('d M Y') }} to {{ $booking->check_out_date->format('d M Y') }}</p>
<table>
    <thead><tr><th>Description</th><th class="right">Qty</th><th class="right">Unit Price</th><th class="right">Total</th></tr></thead>
    <tbody>
        @foreach($booking->invoice?->items ?? [] as $item)
        <tr>
            <td>{{ $item->description }}</td>
            <td class="right">{{ $item->quantity }}</td>
            <td class="right">{{ $currencySymbol }}{{ number_format($item->unit_price, 2) }}</td>
            <td class="right">{{ $currencySymbol }}{{ number_format($item->total_price, 2) }}</td>
        </tr>
        @endforeach
    </tbody>
</table>
<table style="width: 50%; margin-left: auto; margin-top: 16px;">
    <tr><th>Subtotal</th><td class="right">{{ $currencySymbol }}{{ number_format($booking->subtotal, 2) }}</td></tr>
    <tr><th>Discount</th><td class="right">-{{ $currencySymbol }}{{ number_format($booking->discount_amount, 2) }}</td></tr>
    <tr><th>Taxable Amount</th><td class="right">{{ $currencySymbol }}{{ number_format($booking->taxable_amount, 2) }}</td></tr>
    @foreach($booking->taxes as $bt)
    <tr><th>{{ $bt->tax_name }} ({{ $bt->rate }}%)</th><td class="right">{{ $currencySymbol }}{{ number_format($bt->tax_amount, 2) }}</td></tr>
    @endforeach
    <tr><th>Total GST</th><td class="right">{{ $currencySymbol }}{{ number_format($booking->tax_amount, 2) }}</td></tr>
    <tr><th>Grand Total</th><td class="right"><strong>{{ $currencySymbol }}{{ number_format($booking->total_amount, 2) }}</strong></td></tr>
    <tr><th>Paid</th><td class="right">{{ $currencySymbol }}{{ number_format($booking->paid_amount, 2) }}</td></tr>
    <tr><th>Balance Due</th><td class="right"><strong>{{ $currencySymbol }}{{ number_format($booking->balance_amount, 2) }}</strong></td></tr>
</table>

@if($booking->payments->isNotEmpty())
<h4 style="margin-top: 20px; margin-bottom: 6px;">Payment Transactions</h4>
<table>
    <thead><tr><th>Receipt #</th><th>Date</th><th>Method</th><th class="right">Amount</th><th>Status</th></tr></thead>
    <tbody>
        @foreach($booking->payments as $p)
        <tr>
            <td>{{ $p->receipt_number }}</td>
            <td>{{ $p->paid_at->format('d M Y') }}</td>
            <td>{{ $p->paymentMethod->name }}</td>
            <td class="right">{{ $currencySymbol }}{{ number_format($p->amount, 2) }}</td>
            <td>{{ ucfirst($p->status) }}</td>
        </tr>
        @endforeach
    </tbody>
</table>
@endif

<p style="margin-top:24px;font-size:11px;color:#64748b;">{{ $globalSetting->invoice_footer ?? 'Thank you for your business.' }}</p>
</body>
</html>
