@extends('layouts.app')
@section('title', 'Room ' . $room->room_number)
@section('page_title', 'Room ' . $room->room_number . ' Details')

@section('content')
<div class="row g-4">
    <div class="col-lg-5">
        <div class="card border-0 shadow-sm">
            @if($room->image_path)
                <img src="{{ asset('storage/'.$room->image_path) }}" alt="Room {{ $room->room_number }}" class="card-img-top" style="max-height: 220px; object-fit: cover;">
            @endif
            <div class="card-body">
                <h5>{{ $room->category->name }} ({{ $room->room_type }})</h5>
                <p class="text-muted">{{ $room->floor }}</p>
                <div class="fs-4 fw-bold text-primary mb-3">{{ $currencySymbol }}{{ number_format($room->price_per_night, 2) }}/night</div>
                <p>{{ $room->description }}</p>
                <h6 class="fw-semibold">Amenities</h6>
                <div class="d-flex flex-wrap gap-2 mb-3">
                    @foreach($room->amenities as $am)
                        <span class="badge bg-light text-dark border">{{ $am->name }}</span>
                    @endforeach
                </div>
                @if(auth()->user()->hasPermission('rooms.manage'))
                <form method="POST" action="{{ route('rooms.status', $room) }}" class="d-flex gap-2 mb-2">
                    @csrf @method('PATCH')
                    <select name="status" class="form-select form-select-sm">
                        @foreach(\App\Models\Room::STATUSES as $st)
                            <option value="{{ $st }}" @selected($room->status === $st)>{{ ucfirst($st) }}</option>
                        @endforeach
                    </select>
                    <button class="btn btn-sm btn-primary">Update Status</button>
                </form>
                <div class="d-flex gap-2">
                    <a href="{{ route('rooms.edit', $room) }}" class="btn btn-sm btn-outline-secondary">Edit Room</a>
                    <form method="POST" action="{{ route('rooms.destroy', $room) }}" onsubmit="return confirm('Archive this room?');">
                        @csrf @method('DELETE')
                        <button class="btn btn-sm btn-outline-danger">Delete Room</button>
                    </form>
                </div>
                @endif
            </div>
        </div>
    </div>
    <div class="col-lg-7">
        <div class="card border-0 shadow-sm">
            <div class="card-header bg-white fw-semibold">Reservation History</div>
            <div class="table-responsive">
                <table class="table table-sm align-middle mb-0">
                    <thead class="table-light"><tr><th>Booking #</th><th>Customer</th><th>Dates</th><th>Status</th></tr></thead>
                    <tbody>
                        @forelse($room->bookingRooms as $br)
                        <tr>
                            <td><a href="{{ route('bookings.show', $br->booking) }}">{{ $br->booking->booking_number }}</a></td>
                            <td>{{ $br->booking->customer->full_name }}</td>
                            <td>{{ $br->booking->check_in_date->format('d M') }} - {{ $br->booking->check_out_date->format('d M Y') }}</td>
                            <td>{{ ucfirst(str_replace('_', ' ', $br->booking->status)) }}</td>
                        </tr>
                        @empty
                        <tr><td colspan="4" class="text-center text-muted py-3">No bookings yet.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection
