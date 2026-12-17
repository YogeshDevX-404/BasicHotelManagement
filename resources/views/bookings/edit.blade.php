@extends('layouts.app')
@section('title', 'Edit Booking ' . $booking->booking_number)
@section('page_title', 'Edit Booking ' . $booking->booking_number)

@section('content')
<form method="POST" action="{{ route('bookings.update', $booking) }}">
    @csrf @method('PUT')
    <div class="row g-4">
        <div class="col-lg-8">
            <div class="card border-0 shadow-sm mb-4">
                <div class="card-header bg-white fw-semibold">Guest &amp; Stay Details</div>
                <div class="card-body row g-3">
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Customer *</label>
                        <select name="customer_id" class="form-select" required>
                            @foreach($customers as $c)
                                <option value="{{ $c->id }}" @selected(old('customer_id', $booking->customer_id) == $c->id)>{{ $c->full_name }} ({{ $c->phone }})</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label small fw-semibold">Check-in *</label>
                        <input type="date" name="check_in_date" value="{{ old('check_in_date', $booking->check_in_date->toDateString()) }}" class="form-control" required>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label small fw-semibold">Check-out *</label>
                        <input type="date" name="check_out_date" value="{{ old('check_out_date', $booking->check_out_date->toDateString()) }}" class="form-control" required>
                    </div>
                    <div class="col-md-4"><label class="form-label small fw-semibold">Adults *</label><input type="number" name="adults" min="1" value="{{ old('adults', $booking->adults) }}" class="form-control" required></div>
                    <div class="col-md-4"><label class="form-label small fw-semibold">Children</label><input type="number" name="children" min="0" value="{{ old('children', $booking->children) }}" class="form-control"></div>
                    <div class="col-md-4">
                        <label class="form-label small fw-semibold">GST Mode</label>
                        @php($selectedGstType = old('gst_type', $booking->gst_type))
                        <select name="gst_type" class="form-select">
                            <option value="intra_state" @selected($selectedGstType === 'intra_state')>Intra-State</option>
                            <option value="inter_state" @selected($selectedGstType === 'inter_state')>Inter-State</option>
                            <option value="none" @selected($selectedGstType === 'none')>None</option>
                        </select>
                    </div>
                    <div class="col-md-4"><label class="form-label small fw-semibold">Discount</label><input type="number" step="0.01" min="0" name="discount_amount" value="{{ old('discount_amount', $booking->discount_amount) }}" class="form-control"></div>
                    <div class="col-md-8"><label class="form-label small fw-semibold">Special Requests</label><input name="special_requests" value="{{ old('special_requests', $booking->special_requests) }}" class="form-control"></div>
                </div>
            </div>

            <div class="card border-0 shadow-sm">
                <div class="card-header bg-white fw-semibold">Assigned / Available Rooms *</div>
                <div class="card-body">
                    <div class="row g-2">
                        @php($selectedRooms = old('room_ids', $booking->bookingRooms->pluck('room_id')->all()))
                        @foreach($rooms as $room)
                        <div class="col-md-4">
                            <label class="border rounded-3 p-2 w-100 d-flex align-items-start gap-2">
                                <input type="checkbox" class="form-check-input mt-1" name="room_ids[]" value="{{ $room->id }}" @checked(in_array($room->id, $selectedRooms))>
                                <div>
                                    <div class="fw-semibold">Room {{ $room->room_number }}</div>
                                    <div class="small text-muted">{{ $room->category->name }}</div>
                                    <div class="small text-primary">{{ $currencySymbol }}{{ number_format($room->price_per_night, 2) }}/night</div>
                                </div>
                            </label>
                        </div>
                        @endforeach
                    </div>
                </div>
            </div>
        </div>
        <div class="col-lg-4">
            <div class="card border-0 shadow-sm">
                <div class="card-body">
                    <p class="small text-muted">Saving recalculates nights, GST breakdown, invoice items, and remaining balance atomically inside a PostgreSQL transaction.</p>
                    <button class="btn btn-primary w-100 mb-2">Update Booking</button>
                    <a href="{{ route('bookings.show', $booking) }}" class="btn btn-light w-100">Cancel</a>
                </div>
            </div>
        </div>
    </div>
</form>
@endsection
