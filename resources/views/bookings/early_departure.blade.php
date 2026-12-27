@extends('layouts.app')
@section('title', 'Early Departure - ' . $booking->booking_number)
@section('page_title', 'Early Departure - ' . $booking->booking_number)

@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <div>
        <span class="badge bg-primary fs-6">{{ ucfirst(str_replace('_', ' ', $booking->status)) }}</span>
        <span class="text-muted ms-2 small">
            {{ $booking->check_in_date->format('d M Y') }} to {{ $booking->check_out_date->format('d M Y') }}
            | {{ $booking->customer?->full_name }}
        </span>
    </div>
    <a href="{{ route('bookings.show', $booking) }}" class="btn btn-outline-secondary btn-sm">Back to Booking</a>
</div>

@if($errors->any())
<div class="alert alert-danger">
    <ul class="mb-0">
        @foreach($errors->all() as $error)
        <li>{{ $error }}</li>
        @endforeach
    </ul>
</div>
@endif

<div class="row g-4">
    <div class="col-lg-7">
        <div class="card border-0 shadow-sm">
            <div class="card-header bg-white fw-semibold">Early Departure Calculation Preview</div>
            <div class="card-body">
                <table class="table table-sm mb-0">
                    <tbody>
                        <tr><th>Original Booked Nights</th><td class="text-end">{{ $calculation['booked_nights'] }}</td></tr>
                        <tr><th>Actual Nights Stayed</th><td class="text-end">{{ $calculation['actual_nights'] }}</td></tr>
                        <tr><th>Unused Nights</th><td class="text-end">{{ $calculation['unused_nights'] }}</td></tr>
                        <tr><th>Used Nights Room Amount</th><td class="text-end">{{ $currencySymbol }}{{ number_format($calculation['used_room_amount'], 2) }}</td></tr>
                        <tr><th>Allocated Discount on Used Nights</th><td class="text-end">-{{ $currencySymbol }}{{ number_format($calculation['allocated_discount_amount'], 2) }}</td></tr>
                        <tr><th>Used Nights Amount</th><td class="text-end">{{ $currencySymbol }}{{ number_format($calculation['used_nights_amount'], 2) }}</td></tr>
                        <tr><th>Unused Nights Room Amount</th><td class="text-end">{{ $currencySymbol }}{{ number_format($calculation['unused_room_amount'], 2) }}</td></tr>
                        <tr><th>Unused Nights Discount Adjustment</th><td class="text-end">-{{ $currencySymbol }}{{ number_format($calculation['unused_discount_amount'], 2) }}</td></tr>
                        <tr><th>Unused Nights Amount</th><td class="text-end">{{ $currencySymbol }}{{ number_format($calculation['unused_nights_amount'], 2) }}</td></tr>
                        <tr><th>Early Departure Fee (20%)</th><td class="text-end">{{ $currencySymbol }}{{ number_format($calculation['departure_fee_amount'], 2) }}</td></tr>
                        <tr><th>Final Taxable Amount</th><td class="text-end">{{ $currencySymbol }}{{ number_format($calculation['final_taxable_amount'], 2) }}</td></tr>
                        @foreach($calculation['tax_lines'] as $taxLine)
                        <tr class="small text-muted">
                            <th>{{ $taxLine['tax_name'] }} ({{ number_format($taxLine['rate'], 2) }}%)</th>
                            <td class="text-end">{{ $currencySymbol }}{{ number_format($taxLine['tax_amount'], 2) }}</td>
                        </tr>
                        @endforeach
                        <tr class="fw-bold"><th>Final Stay Charge</th><td class="text-end">{{ $currencySymbol }}{{ number_format($calculation['final_total_amount'], 2) }}</td></tr>
                        <tr><th>Amount Already Paid</th><td class="text-end">{{ $currencySymbol }}{{ number_format($calculation['paid_amount'], 2) }}</td></tr>
                        @if($calculation['refund_due'] > 0)
                        <tr class="fw-bold text-success"><th>Refund Due</th><td class="text-end">{{ $currencySymbol }}{{ number_format($calculation['refund_due'], 2) }}</td></tr>
                        @else
                        <tr class="fw-bold text-danger"><th>Remaining Balance</th><td class="text-end">{{ $currencySymbol }}{{ number_format($calculation['balance_due'], 2) }}</td></tr>
                        @endif
                    </tbody>
                </table>
                <div class="small text-muted mt-3">
                    Confirming early departure checks the guest out early, applies the 20% early departure fee on the unused nights amount,
                    records the departure calculation for audit, moves the currently assigned occupied room(s) to cleaning, and
                    refunds any overpayment through the existing refund workflow. Existing payments, refund history, and room transfer history are preserved.
                </div>
            </div>
        </div>
    </div>

    <div class="col-lg-5">
        <div class="card border-0 shadow-sm">
            <div class="card-header bg-white fw-semibold">Confirm Early Departure</div>
            <div class="card-body">
                <form method="POST" action="{{ route('bookings.early-departure', $booking) }}">
                    @csrf
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Early Departure Reason *</label>
                        <textarea name="reason" class="form-control" rows="3" maxlength="500" required>{{ old('reason') }}</textarea>
                    </div>
                    <button type="submit" class="btn btn-danger w-100">Confirm Early Departure</button>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection
