<!DOCTYPE html>
<html>
<head>
<meta charset="utf-8">
<style>
body { font-family: DejaVu Sans, sans-serif; font-size: 10.5px; color: #1e293b; }
.header { border-bottom: 2px solid #0d6efd; padding-bottom: 8px; margin-bottom: 14px; }
table { width: 100%; border-collapse: collapse; margin-top: 10px; }
th, td { border: 1px solid #cbd5e1; padding: 5px; text-align: left; }
th { background: #f1f5f9; }
.right { text-align: right; }
</style>
</head>
<body>
<div class="header">
    <h2 style="margin:0 0 4px 0;">{{ $globalHotel->name ?? 'GrandStay Heritage Hotel' }} - GST Summary Report</h2>
    <div>GSTIN: {{ $globalHotel->gstin ?? 'N/A' }} | Period: {{ $from }} to {{ $to }} @if(!empty($gstType)) | Mode: {{ strtoupper(str_replace('_', '-', $gstType)) }} @endif</div>
    <div style="margin-top:4px;"><strong>GST Reporting Basis: Invoice Issued Date</strong></div>
    <div>Pending bookings and void invoices are excluded. Unpaid and partially paid issued invoices are included.</div>
</div>
<p>
    <strong>Taxable:</strong> {{ $currencySymbol }}{{ number_format($totals['taxable'], 2) }} &nbsp;|&nbsp;
    <strong>CGST:</strong> {{ $currencySymbol }}{{ number_format($totals['cgst'], 2) }} &nbsp;|&nbsp;
    <strong>SGST:</strong> {{ $currencySymbol }}{{ number_format($totals['sgst'], 2) }} &nbsp;|&nbsp;
    <strong>IGST:</strong> {{ $currencySymbol }}{{ number_format($totals['igst'], 2) }} &nbsp;|&nbsp;
    <strong>Total GST:</strong> {{ $currencySymbol }}{{ number_format($totals['total_tax'], 2) }} &nbsp;|&nbsp;
    <strong>Grand Total:</strong> {{ $currencySymbol }}{{ number_format($totals['grand_total'], 2) }}
</p>
<table>
    <thead><tr><th>Invoice Date</th><th>Booking #</th><th>Invoice #</th><th>Customer</th><th>Mode</th><th class="right">Taxable</th><th class="right">CGST</th><th class="right">SGST</th><th class="right">IGST</th><th class="right">Total</th></tr></thead>
    <tbody>
        @forelse($bookings as $b)
        <tr>
            <td>{{ $b->invoice?->issued_at?->format('Y-m-d') ?? '-' }}</td>
            <td>{{ $b->booking_number }}</td>
            <td>{{ $b->invoice?->invoice_number ?? '-' }}</td>
            <td>{{ $b->customer->full_name }}@if($b->customer?->trashed()) (Archived)@endif</td>
            <td>{{ strtoupper(str_replace('_', '-', $b->gst_type)) }}</td>
            <td class="right">{{ number_format($b->taxable_amount, 2) }}</td>
            <td class="right">{{ number_format($b->taxes->where('tax_type', 'cgst')->sum('tax_amount'), 2) }}</td>
            <td class="right">{{ number_format($b->taxes->where('tax_type', 'sgst')->sum('tax_amount'), 2) }}</td>
            <td class="right">{{ number_format($b->taxes->where('tax_type', 'igst')->sum('tax_amount'), 2) }}</td>
            <td class="right">{{ number_format($b->total_amount, 2) }}</td>
        </tr>
        @empty
        <tr><td colspan="10" style="text-align:center;">No GST records found for selected period.</td></tr>
        @endforelse
    </tbody>
</table>
</body>
</html>
