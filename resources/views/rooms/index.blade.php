@extends('layouts.app')
@section('title', 'Rooms')
@section('page_title', 'Room Management')

@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    @php
        $filterQuery = array_filter([
            'search' => request('search'),
            'category_id' => request('category_id'),
            'status' => request('status'),
        ], fn ($value) => $value !== null && $value !== '');
    @endphp
    <form class="d-flex flex-wrap gap-2" method="GET">
        @if($archived)
        <input type="hidden" name="archived" value="1">
        @endif
        <input type="text" name="search" value="{{ request('search') }}" class="form-control form-control-sm" placeholder="Room # or type...">
        <select name="category_id" class="form-select form-select-sm" style="width: 170px;">
            <option value="">All Categories</option>
            @foreach($categories as $cat)
                <option value="{{ $cat->id }}" @selected(request('category_id') == $cat->id)>{{ $cat->name }}</option>
            @endforeach
        </select>
        <select name="status" class="form-select form-select-sm" style="width: 150px;">
            <option value="">All Statuses</option>
            @foreach(\App\Models\Room::STATUSES as $st)
                <option value="{{ $st }}" @selected(request('status') === $st)>{{ ucfirst($st) }}</option>
            @endforeach
        </select>
        <button class="btn btn-sm btn-outline-primary">Filter</button>
    </form>
    <div class="d-flex flex-wrap gap-2">
        @if($archived)
        <a href="{{ route('rooms.index', $filterQuery) }}" class="btn btn-outline-secondary btn-sm">Active Rooms</a>
        @else
        <a href="{{ route('rooms.index', array_merge($filterQuery, ['archived' => 1])) }}" class="btn btn-outline-secondary btn-sm">Archived Rooms</a>
        @endif
        <a href="{{ route('rooms.availability') }}" class="btn btn-outline-success btn-sm"><i class="bi bi-calendar-check me-1"></i>Availability</a>
        <a href="{{ route('rooms.categories') }}" class="btn btn-outline-secondary btn-sm">Categories</a>
        @if(! $archived && auth()->user()->hasPermission('rooms.manage'))
        <a href="{{ route('rooms.create') }}" class="btn btn-primary btn-sm"><i class="bi bi-plus-lg me-1"></i>Add Room</a>
        @endif
    </div>
</div>

<div class="row g-3">
    @forelse($rooms as $room)
    <div class="col-md-6 col-lg-4 col-xl-3">
        <div class="card border-0 shadow-sm h-100">
            @if($room->image_path)
                <img src="{{ asset('storage/'.$room->image_path) }}" alt="Room {{ $room->room_number }}" class="card-img-top" style="height: 150px; object-fit: cover;">
            @endif
            <div class="card-body d-flex flex-column">
                <div class="d-flex justify-content-between align-items-start mb-2">
                    <div>
                        <h5 class="fw-bold mb-0">Room {{ $room->room_number }}@if($room->trashed()) <span class="badge bg-secondary ms-1">Archived</span>@endif</h5>
                        <div class="small text-muted">{{ $room->category->name }} • {{ $room->floor }}</div>
                    </div>
                    @php($badge = match($room->status) { 'available' => 'success', 'occupied' => 'primary', 'reserved' => 'warning', 'cleaning' => 'info', default => 'danger' })
                    <span class="badge bg-{{ $badge }}">{{ ucfirst($room->status) }}</span>
                </div>
                <div class="fs-5 fw-semibold text-primary mb-2">{{ $currencySymbol }}{{ number_format($room->price_per_night, 2) }} <span class="small text-muted fw-normal">/ night</span></div>
                <div class="small text-muted mb-3 flex-grow-1">{{ $room->amenities->pluck('name')->take(3)->join(' • ') }}</div>
                <div class="d-flex gap-2">
                    <a href="{{ route('rooms.show', $room) }}" class="btn btn-sm btn-outline-primary flex-grow-1">View</a>
                    @if(! $room->trashed() && auth()->user()->hasPermission('rooms.manage'))
                    <a href="{{ route('rooms.edit', $room) }}" class="btn btn-sm btn-outline-secondary">Edit</a>
                    @endif
                    @if($room->trashed() && auth()->user()->hasPermission('rooms.manage'))
                    <form method="POST" action="{{ route('rooms.restore', $room) }}" onsubmit="return confirm('Restore this room?');">
                        @csrf
                        <button class="btn btn-sm btn-outline-success">Restore</button>
                    </form>
                    @endif
                </div>
            </div>
        </div>
    </div>
    @empty
    <div class="col-12"><div class="alert alert-light text-center">{{ $archived ? 'No archived rooms found.' : 'No rooms match your filter.' }}</div></div>
    @endforelse
</div>
<div class="mt-3">{{ $rooms->links() }}</div>
@endsection
