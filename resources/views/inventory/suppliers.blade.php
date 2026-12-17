@extends('layouts.app')
@section('title', 'Suppliers')
@section('page_title', 'Inventory Suppliers')

@section('content')
<div class="d-flex justify-content-end gap-2 mb-3">
    <a href="{{ route('inventory.index') }}" class="btn btn-sm btn-outline-secondary">Inventory Items</a>
    <a href="{{ route('inventory.purchases') }}" class="btn btn-sm btn-outline-secondary">Purchases</a>
    <a href="{{ route('inventory.movements') }}" class="btn btn-sm btn-outline-secondary">Stock Movements</a>
</div>

<div class="row g-4">
    <div class="col-lg-8">
        <div class="card border-0 shadow-sm">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr><th>Supplier</th><th>Contact</th><th>Phone</th><th>GSTIN</th><th>Orders</th><th>Status</th><th class="text-end">Actions</th></tr>
                    </thead>
                    <tbody>
                        @forelse($suppliers as $s)
                        <tr>
                            <td>
                                <div class="fw-semibold">{{ $s->name }}</div>
                                @if($s->address)<div class="small text-muted">{{ $s->address }}</div>@endif
                            </td>
                            <td>
                                <div>{{ $s->contact_person ?: '-' }}</div>
                                @if($s->email)<div class="small text-muted">{{ $s->email }}</div>@endif
                            </td>
                            <td>{{ $s->phone ?: '-' }}</td>
                            <td>{{ $s->gstin ?: '-' }}</td>
                            <td><span class="badge bg-light text-dark border">{{ $s->purchases_count }}</span></td>
                            <td>
                                <span class="badge bg-{{ $s->is_active ? 'success' : 'secondary' }}">{{ $s->is_active ? 'Active' : 'Inactive' }}</span>
                            </td>
                            <td class="text-end text-nowrap">
                                @if(auth()->user()->hasPermission('inventory.manage'))
                                <button class="btn btn-sm btn-outline-secondary" data-bs-toggle="modal" data-bs-target="#editSupplierModal{{ $s->id }}">Edit</button>
                                <form method="POST" action="{{ route('inventory.suppliers.destroy', $s) }}" class="d-inline" onsubmit="return confirm('Delete supplier {{ $s->name }}?')">
                                    @csrf
                                    @method('DELETE')
                                    <button class="btn btn-sm btn-outline-danger" @disabled($s->purchases_count > 0)>Delete</button>
                                </form>

                                <div class="modal fade text-start" id="editSupplierModal{{ $s->id }}" tabindex="-1">
                                    <div class="modal-dialog">
                                        <form method="POST" action="{{ route('inventory.suppliers.update', $s) }}" class="modal-content">
                                            @csrf
                                            @method('PUT')
                                            <div class="modal-header"><h6 class="modal-title">Edit Supplier</h6><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
                                            <div class="modal-body row g-2">
                                                <div class="col-12"><label class="form-label small">Name *</label><input name="name" value="{{ $s->name }}" class="form-control form-control-sm" required></div>
                                                <div class="col-md-6"><label class="form-label small">Contact Person</label><input name="contact_person" value="{{ $s->contact_person }}" class="form-control form-control-sm"></div>
                                                <div class="col-md-6"><label class="form-label small">Phone</label><input name="phone" value="{{ $s->phone }}" class="form-control form-control-sm"></div>
                                                <div class="col-md-6"><label class="form-label small">Email</label><input type="email" name="email" value="{{ $s->email }}" class="form-control form-control-sm"></div>
                                                <div class="col-md-6"><label class="form-label small">GSTIN</label><input name="gstin" value="{{ $s->gstin }}" class="form-control form-control-sm"></div>
                                                <div class="col-12"><label class="form-label small">Address</label><textarea name="address" class="form-control form-control-sm" rows="2">{{ $s->address }}</textarea></div>
                                                <div class="col-12">
                                                    <input type="hidden" name="is_active" value="0">
                                                    <div class="form-check">
                                                        <input class="form-check-input" type="checkbox" name="is_active" value="1" id="supActive{{ $s->id }}" @checked($s->is_active)>
                                                        <label class="form-check-label small" for="supActive{{ $s->id }}">Active Supplier</label>
                                                    </div>
                                                </div>
                                            </div>
                                            <div class="modal-footer"><button class="btn btn-primary btn-sm">Update Supplier</button></div>
                                        </form>
                                    </div>
                                </div>
                                @endif
                            </td>
                        </tr>
                        @empty
                        <tr><td colspan="7" class="text-center text-muted py-4">No suppliers added yet.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div class="card-footer bg-white">{{ $suppliers->links() }}</div>
        </div>
    </div>
    <div class="col-lg-4">
        @if(auth()->user()->hasPermission('inventory.manage'))
        <div class="card border-0 shadow-sm">
            <div class="card-header bg-white fw-semibold">Add Supplier</div>
            <div class="card-body">
                <form method="POST" action="{{ route('inventory.suppliers.store') }}">
                    @csrf
                    <div class="mb-2"><label class="form-label small">Name *</label><input name="name" class="form-control form-control-sm" required></div>
                    <div class="mb-2"><label class="form-label small">Contact Person</label><input name="contact_person" class="form-control form-control-sm"></div>
                    <div class="mb-2"><label class="form-label small">Phone</label><input name="phone" class="form-control form-control-sm"></div>
                    <div class="mb-2"><label class="form-label small">Email</label><input type="email" name="email" class="form-control form-control-sm"></div>
                    <div class="mb-2"><label class="form-label small">GSTIN</label><input name="gstin" class="form-control form-control-sm"></div>
                    <div class="mb-3"><label class="form-label small">Address</label><textarea name="address" class="form-control form-control-sm" rows="2"></textarea></div>
                    <button class="btn btn-primary btn-sm w-100">Save Supplier</button>
                </form>
            </div>
        </div>
        @endif
    </div>
</div>
@endsection
