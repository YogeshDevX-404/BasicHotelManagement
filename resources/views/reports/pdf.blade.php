<!DOCTYPE html>
<html>
<head>
<meta charset="utf-8">
<style>
body { font-family: DejaVu Sans, sans-serif; font-size: 10.5px; color: #1e293b; }
.header { border-bottom: 2px solid #0d6efd; padding-bottom: 8px; margin-bottom: 14px; }
.summary { background: #f8fafc; border: 1px solid #cbd5e1; padding: 8px; margin-bottom: 12px; }
table { width: 100%; border-collapse: collapse; margin-top: 8px; }
th, td { border: 1px solid #cbd5e1; padding: 5px 6px; text-align: left; }
th { background: #f1f5f9; font-weight: bold; }
</style>
</head>
<body>
<div class="header">
    <h2 style="margin:0 0 4px 0;">{{ $globalHotel->name ?? 'GrandStay Heritage Hotel' }}</h2>
    <div style="color:#475569;">{{ $globalHotel->address ?? '' }} | GSTIN: {{ $globalHotel->gstin ?? 'N/A' }}</div>
    <h3 style="margin:8px 0 0 0;">{{ $report['title'] }}</h3>
</div>
<p style="margin:0 0 8px 0;"><strong>Period:</strong> {{ $from }} to {{ $to }} | <strong>Generated:</strong> {{ now()->format('d M Y H:i') }}</p>
<div class="summary">
    @foreach($report['summary'] as $k => $v)
        <span style="margin-right:16px;"><strong>{{ $k }}:</strong> {{ $v }}</span>
    @endforeach
</div>
<table>
    <thead><tr>@foreach($report['headers'] as $h)<th>{{ $h }}</th>@endforeach</tr></thead>
    <tbody>
        @forelse($report['rows'] as $row)
        <tr>@foreach($row as $cell)<td>{{ $cell }}</td>@endforeach</tr>
        @empty
        <tr><td colspan="{{ count($report['headers']) }}" style="text-align:center;">No records found for selected period.</td></tr>
        @endforelse
    </tbody>
</table>
</body>
</html>
