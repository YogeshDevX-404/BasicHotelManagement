@extends('layouts.app')
@section('title', 'Tax Management')
@section('page_title', 'Configurable GST & Tax Management')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-3">
    <div>
        Global Tax Status:
        <span class="badge bg-{{ $setting?->tax_enabled ? 'success' : 'secondary' }}">{{ $setting?->tax_enabled ? 'Enabled' : 'Disabled' }}</span>
    </div>
    <form method="POST" action="{{ route('taxes.toggle-global') }}">
        @csrf
        <button class="btn btn-sm btn-outline-primary">{{ $setting?->tax_enabled ? 'Disable All Taxes' : 'Enable Taxes' }}</button>
    </form>
</div>

<div class="row g-4">
    <div class="col-lg-8">
        <div class="card border-0 shadow-sm">
            <div class="table-responsive">
                <table class="table align-middle mb-0">
                    <thead class="table-light"><tr><th>Name</th><th>Code</th><th>Type</th><th>Rate (%)</th><th>Status</th><th class="text-end">Actions</th></tr></thead>
                    <tbody>
                        @foreach($taxes as $t)
                        <tr>
                            <td class="fw-semibold">{{ $t->name }}<div class="small text-muted">{{ $t->description }}</div></td>
                            <td><code>{{ $t->code }}</code></td>
                            <td>{{ strtoupper($t->tax_type) }}</td>
                            <td>{{ $t->rate }}%</td>
                            <td><span class="badge bg-{{ $t->is_active ? 'success' : 'secondary' }}">{{ $t->is_active ? 'Active' : 'Inactive' }}</span></td>
                            <td class="text-end">
                                <button class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#editTax{{ $t->id }}">Edit</button>
                                <form method="POST" action="{{ route('taxes.toggle', $t) }}" class="d-inline">
                                    @csrf @method('PATCH')
                                    <button class="btn btn-sm btn-outline-secondary">{{ $t->is_active ? 'Disable' : 'Enable' }}</button>
                                </form>
                                <form method="POST" action="{{ route('taxes.destroy', $t) }}" class="d-inline" onsubmit="return confirm('Archive this tax rule?');">
                                    @csrf @method('DELETE')
                                    <button class="btn btn-sm btn-outline-danger">Delete</button>
                                </form>
                            </td>
                        </tr>

                        <div class="modal fade" id="editTax{{ $t->id }}" tabindex="-1">
                            <div class="modal-dialog">
                                <form method="POST" action="{{ route('taxes.update', $t) }}" class="modal-content">
                                    @csrf @method('PUT')
                                    <div class="modal-header"><h6 class="modal-title">Edit Tax: {{ $t->name }}</h6><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
                                    <div class="modal-body row g-2">
                                        <div class="col-md-6"><label class="form-label small">Name *</label><input name="name" value="{{ $t->name }}" class="form-control form-control-sm" required></div>
                                        <div class="col-md-6"><label class="form-label small">Code *</label><input name="code" value="{{ $t->code }}" class="form-control form-control-sm" required></div>
                                        <div class="col-md-6">
                                            <label class="form-label small">Tax Type *</label>
                                            <select name="tax_type" class="form-select form-select-sm" required>
                                                <option value="cgst" @selected($t->tax_type === 'cgst')>CGST</option>
                                                <option value="sgst" @selected($t->tax_type === 'sgst')>SGST</option>
                                                <option value="igst" @selected($t->tax_type === 'igst')>IGST</option>
                                                <option value="other" @selected($t->tax_type === 'other')>Other</option>
                                            </select>
                                        </div>
                                        <div class="col-md-6"><label class="form-label small">Rate (%) *</label><input type="number" step="0.01" name="rate" value="{{ $t->rate }}" class="form-control form-control-sm" required></div>
                                        <div class="col-12"><label class="form-label small">Description</label><input name="description" value="{{ $t->description }}" class="form-control form-control-sm"></div>
                                        <div class="col-12">
                                            <input type="hidden" name="is_active" value="0">
                                            <div class="form-check">
                                                <input class="form-check-input" type="checkbox" name="is_active" value="1" @checked($t->is_active)>
                                                <label class="form-check-label small">Active</label>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="modal-footer"><button class="btn btn-primary btn-sm">Update Tax</button></div>
                                </form>
                            </div>
                        </div>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    <div class="col-lg-4">
        <div class="card border-0 shadow-sm">
            <div class="card-header bg-white fw-semibold">Add Tax Rule</div>
            <div class="card-body">
                <form method="POST" action="{{ route('taxes.store') }}">
                    @csrf
                    <div class="mb-2"><label class="form-label small">Name *</label><input name="name" placeholder="CGST 9%" class="form-control form-control-sm" required></div>
                    <div class="mb-2"><label class="form-label small">Code *</label><input name="code" placeholder="CGST_9" class="form-control form-control-sm" required></div>
                    <div class="mb-2">
                        <label class="form-label small">Tax Type *</label>
                        <select name="tax_type" class="form-select form-select-sm" required>
                            <option value="cgst">CGST</option>
                            <option value="sgst">SGST</option>
                            <option value="igst">IGST</option>
                            <option value="other">Other</option>
                        </select>
                    </div>
                    <div class="mb-2"><label class="form-label small">Rate (%) *</label><input type="number" step="0.01" name="rate" class="form-control form-control-sm" required></div>
                    <div class="mb-3"><label class="form-label small">Description</label><input name="description" class="form-control form-control-sm"></div>
                    <button class="btn btn-primary btn-sm w-100">Save Tax</button>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection
