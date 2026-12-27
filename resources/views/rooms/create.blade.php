@extends('layouts.app')
@section('title', isset($room) ? 'Edit Room' : 'Add Room')
@section('page_title', isset($room) ? 'Edit Room ' . $room->room_number : 'Add New Room')

@section('content')
<div class="card border-0 shadow-sm">
    <div class="card-body">
        <form method="POST" action="{{ isset($room) ? route('rooms.update', $room) : route('rooms.store') }}" enctype="multipart/form-data">
            @csrf
            @if(isset($room)) @method('PUT') @endif
            @php
                $inactiveRoomCategory = isset($room)
                    && $room->category
                    && ! $room->category->is_active
                    && ! $room->category->trashed()
                        ? $room->category
                        : null;
                $currentRoomCategoryId = isset($room) ? (string) $room->room_category_id : '';
                $categoryIds = $categories->pluck('id')->map(fn ($id) => (string) $id)->all();
                $oldRoomCategoryId = old('room_category_id');
                $selectedRoomCategoryId = is_scalar($oldRoomCategoryId)
                    && in_array((string) $oldRoomCategoryId, $categoryIds, true)
                        ? (string) $oldRoomCategoryId
                        : $currentRoomCategoryId;
            @endphp
            @if($inactiveRoomCategory)
                <div class="alert alert-warning small">
                    <strong>Inactive room category in use:</strong>
                    {{ $inactiveRoomCategory->name }} (Inactive). This category is preserved on save unless you select another active category.
                </div>
            @endif
            <div class="row g-3">
                <div class="col-md-4">
                    <label class="form-label small fw-semibold">Room Number *</label>
                    <input type="text" name="room_number" value="{{ old('room_number', $room->room_number ?? '') }}" class="form-control" required>
                </div>
                <div class="col-md-4">
                    <label class="form-label small fw-semibold">Category *</label>
                    <select name="room_category_id" class="form-select" required>
                        @foreach($categories as $cat)
                            <option value="{{ $cat->id }}" @selected($selectedRoomCategoryId === (string) $cat->id)>{{ $cat->name }}@if(! $cat->is_active) (Inactive)@endif</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-4">
                    <label class="form-label small fw-semibold">Room Type *</label>
                    <input type="text" name="room_type" value="{{ old('room_type', $room->room_type ?? 'Queen') }}" class="form-control" required>
                </div>
                <div class="col-md-4">
                    <label class="form-label small fw-semibold">Floor</label>
                    <input type="text" name="floor" value="{{ old('floor', $room->floor ?? '') }}" class="form-control">
                </div>
                <div class="col-md-4">
                    <label class="form-label small fw-semibold">Price Per Night *</label>
                    <input type="number" step="0.01" min="0" name="price_per_night" value="{{ old('price_per_night', $room->price_per_night ?? '') }}" class="form-control" required>
                </div>
                <div class="col-md-4">
                    <label class="form-label small fw-semibold">Status *</label>
                    <select name="status" class="form-select" required>
                        @foreach(\App\Models\Room::STATUSES as $st)
                            <option value="{{ $st }}" @selected(old('status', $room->status ?? 'available') === $st)>{{ ucfirst($st) }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-12">
                    <label class="form-label small fw-semibold">Amenities</label>
                    @php
                        $activeAmenities = $amenities->where('is_active', true);
                        $inactiveAttachedAmenities = isset($room) ? $room->amenities->where('is_active', false) : collect();
                        $selectedAmenities = old('amenities', isset($room) ? $room->amenities->pluck('id')->all() : []);
                    @endphp
                    @if($inactiveAttachedAmenities->isNotEmpty())
                    <div class="alert alert-warning small">
                        This room has inactive amenities attached. They are preserved on save unless you explicitly tick <strong>Remove</strong> for them below.
                    </div>
                    @endif
                    <div class="d-flex flex-wrap gap-3">
                        @foreach($activeAmenities as $am)
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" name="amenities[]" value="{{ $am->id }}" id="am{{ $am->id }}" @checked(in_array($am->id, $selectedAmenities))>
                            <label class="form-check-label small" for="am{{ $am->id }}">{{ $am->name }}</label>
                        </div>
                        @endforeach
                    </div>
                    @if($inactiveAttachedAmenities->isNotEmpty())
                    <div class="mt-2">
                        <div class="small fw-semibold text-warning-emphasis">Inactive attached amenities</div>
                        <div class="d-flex flex-wrap gap-3 mt-1">
                            @foreach($inactiveAttachedAmenities as $am)
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" disabled checked>
                                <label class="form-check-label small">{{ $am->name }} (Inactive)</label>
                                <div class="form-check ms-4">
                                    <input class="form-check-input" type="checkbox" name="remove_inactive_amenities[]" value="{{ $am->id }}" id="removeInactiveAm{{ $am->id }}" @checked(in_array($am->id, (array) old('remove_inactive_amenities', [])))>
                                    <label class="form-check-label small text-danger" for="removeInactiveAm{{ $am->id }}">Remove</label>
                                </div>
                            </div>
                            @endforeach
                        </div>
                    </div>
                    @endif
                </div>
                <div class="col-md-6">
                    <label class="form-label small fw-semibold">Room Image (Optional)</label>
                    <input type="file" name="image" accept="image/*" class="form-control">
                </div>
                <div class="col-12">
                    <label class="form-label small fw-semibold">Description</label>
                    <textarea name="description" rows="3" class="form-control">{{ old('description', $room->description ?? '') }}</textarea>
                </div>
                @if(isset($room))
                <div class="col-12">
                    <input type="hidden" name="is_active" value="0">
                    <div class="form-check">
                        <input class="form-check-input" type="checkbox" name="is_active" value="1" id="roomIsActive" @checked((bool) old('is_active', $room->is_active))>
                        <label class="form-check-label small" for="roomIsActive">Room Active (available for reservations)</label>
                    </div>
                </div>
                @endif
                <div class="col-12">
                    <button class="btn btn-primary">Save Room</button>
                    <a href="{{ route('rooms.index') }}" class="btn btn-light">Cancel</a>
                </div>
            </div>
        </form>
    </div>
</div>
@endsection
