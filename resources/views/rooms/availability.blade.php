@extends('layouts.app')
@section('title', 'Room Availability')
@section('page_title', 'Room Availability Checker')

@section('content')
<div class="card border-0 shadow-sm mb-4">
    <div class="card-body">
        <form method="GET" class="row g-2 align-items-end">
            <div class="col-md-3">
                <label class="form-label small fw-semibold">Check-in Date</label>
                <input type="date" name="check_in_date" value="{{ $checkIn }}" class="form-control form-control-sm" required>
            </div>
            <div class="col-md-3">
                <label class="form-label small fw-semibold">Check-out Date</label>
                <input type="date" name="check_out_date" value="{{ $checkOut }}" class="form-control form-control-sm" required>
            </div>
            <div class="col-md-3">
                <label class="form-label small fw-semibold">Category</label>
                <select name="category_id" class="form-select form-select-sm">
                    <option value="">All Categories</option>
                    @foreach($categories as $c)
                        <option value="{{ $c->id }}" @selected(request('category_id') == $c->id)>{{ $c->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-3">
                <button class="btn btn-primary btn-sm w-100">Check Availability</button>
            </div>
        </form>
    </div>
</div>

<div class="row g-3">
    @forelse($rooms as $room)
    <div class="col-md-6 col-lg-4 col-xl-3">
        <div class="card border-0 shadow-sm h-100 {{ $room->available_for_range ? 'border-start border-4 border-success' : 'opacity-75' }}">
            <div class="card-body d-flex flex-column">
                <div class="d-flex justify-content-between align-items-start mb-2">
                    <div>
                        <h6 class="fw-bold mb-0">Room {{ $room->room_number }}</h6>
                        <div class="small text-muted">{{ $room->category->name }}</div>
                    </div>
                    <span class="badge bg-{{ $room->available_for_range ? 'success' : 'danger' }}">
                        {{ $room->available_for_range ? 'Available' : 'Booked / Unavailable' }}
                    </span>
                </div>
                <div class="fw-semibold text-primary mb-2">{{ $currencySymbol }}{{ number_format($room->price_per_night, 2) }}/night</div>
                <div class="small text-muted mb-3 flex-grow-1">Current status: {{ ucfirst($room->status) }}</div>
                @if($room->available_for_range && auth()->user()->hasPermission('bookings.create'))
                    <a href="{{ route('bookings.create', ['room_id' => $room->id, 'check_in_date' => $checkIn, 'check_out_date' => $checkOut]) }}" class="btn btn-sm btn-primary w-100">
                        Book Room
                    </a>
                @else
                    <a href="{{ route('rooms.show', $room) }}" class="btn btn-sm btn-outline-secondary w-100">View Schedule</a>
                @endif
            </div>
        </div>
    </div>
    @empty
    <div class="col-12"><div class="alert alert-light text-center">No rooms found.</div></div>
    @endforelse
</div>
@endsection
