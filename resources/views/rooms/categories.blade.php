@extends('layouts.app')
@section('title', 'Room Categories')
@section('page_title', 'Room Categories')

@section('content')
<div class="row g-4">
    <div class="col-lg-8">
        <div class="card border-0 shadow-sm">
            <div class="table-responsive">
                <table class="table align-middle mb-0">
                    <thead class="table-light"><tr><th>Name</th><th>Base Price</th><th>Max Guests</th><th>Rooms</th><th>Status</th><th class="text-end">Actions</th></tr></thead>
                    <tbody>
                        @foreach($categories as $c)
                        <tr>
                            <td class="fw-semibold">{{ $c->name }}<div class="small text-muted">{{ $c->description }}</div></td>
                            <td>{{ $currencySymbol }}{{ number_format($c->base_price, 2) }}</td>
                            <td>{{ $c->max_adults }} Adults, {{ $c->max_children }} Children</td>
                            <td>{{ $c->rooms_count }}</td>
                            <td><span class="badge bg-{{ $c->is_active ? 'success' : 'secondary' }}">{{ $c->is_active ? 'Active' : 'Inactive' }}</span></td>
                            <td class="text-end">
                                @if(auth()->user()->hasPermission('rooms.manage'))
                                <button class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#editCat{{ $c->id }}">Edit</button>
                                @if($c->rooms_count === 0)
                                <form method="POST" action="{{ route('rooms.categories.destroy', $c) }}" class="d-inline" onsubmit="return confirm('Delete this category?');">
                                    @csrf @method('DELETE')
                                    <button class="btn btn-sm btn-outline-danger">Del</button>
                                </form>
                                @endif
                                <div class="modal fade text-start" id="editCat{{ $c->id }}" tabindex="-1">
                                    <div class="modal-dialog">
                                        <form method="POST" action="{{ route('rooms.categories.update', $c) }}" class="modal-content">
                                            @csrf @method('PUT')
                                            <div class="modal-header"><h6 class="modal-title">Edit {{ $c->name }}</h6><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
                                            <div class="modal-body">
                                                <div class="mb-2"><label class="form-label small">Name *</label><input name="name" value="{{ $c->name }}" class="form-control form-control-sm" required></div>
                                                <div class="mb-2"><label class="form-label small">Base Price *</label><input type="number" step="0.01" name="base_price" value="{{ $c->base_price }}" class="form-control form-control-sm" required></div>
                                                <div class="row g-2 mb-2">
                                                    <div class="col"><label class="form-label small">Max Adults</label><input type="number" name="max_adults" value="{{ $c->max_adults }}" class="form-control form-control-sm" required></div>
                                                    <div class="col"><label class="form-label small">Max Children</label><input type="number" name="max_children" value="{{ $c->max_children }}" class="form-control form-control-sm" required></div>
                                                </div>
                                                <div class="mb-2"><label class="form-label small">Description</label><textarea name="description" class="form-control form-control-sm">{{ $c->description }}</textarea></div>
                                                <input type="hidden" name="is_active" value="0">
                                                <div class="form-check"><input class="form-check-input" type="checkbox" name="is_active" value="1" @checked($c->is_active)><label class="form-check-label small">Active</label></div>
                                            </div>
                                            <div class="modal-footer"><button class="btn btn-primary btn-sm">Update Category</button></div>
                                        </form>
                                    </div>
                                </div>
                                @endif
                            </td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    @if(auth()->user()->hasPermission('rooms.manage'))
    <div class="col-lg-4">
        <div class="card border-0 shadow-sm">
            <div class="card-header bg-white fw-semibold">Add Room Category</div>
            <div class="card-body">
                <form method="POST" action="{{ route('rooms.categories.store') }}">
                    @csrf
                    <div class="mb-2"><label class="form-label small">Name *</label><input name="name" class="form-control form-control-sm" required></div>
                    <div class="mb-2"><label class="form-label small">Base Price *</label><input type="number" step="0.01" name="base_price" class="form-control form-control-sm" required></div>
                    <div class="row g-2 mb-2">
                        <div class="col"><label class="form-label small">Max Adults</label><input type="number" name="max_adults" value="2" class="form-control form-control-sm" required></div>
                        <div class="col"><label class="form-label small">Max Children</label><input type="number" name="max_children" value="1" class="form-control form-control-sm" required></div>
                    </div>
                    <div class="mb-3"><label class="form-label small">Description</label><textarea name="description" class="form-control form-control-sm"></textarea></div>
                    <button class="btn btn-primary btn-sm w-100">Create Category</button>
                </form>
            </div>
        </div>
    </div>
    @endif
</div>
@endsection
