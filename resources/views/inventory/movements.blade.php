@extends('layouts.app')
@section('title', 'Stock Movements')
@section('page_title', 'Stock Movement History')

@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <form class="d-flex gap-2" method="GET">
        <select name="movement_type" class="form-select form-select-sm" style="width: 210px;">
            <option value="">All Movement Types</option>
            <option value="purchase" @selected(request('movement_type') === 'purchase')>Purchase (Stock In)</option>
            <option value="consumption" @selected(request('movement_type') === 'consumption')>Consumption (Stock Out)</option>
            <option value="adjustment_in" @selected(request('movement_type') === 'adjustment_in')>Adjustment In (+)</option>
            <option value="adjustment_out" @selected(request('movement_type') === 'adjustment_out')>Adjustment Out (-)</option>
        </select>
        <button class="btn btn-sm btn-outline-primary">Filter</button>
        @if(request('movement_type'))
            <a href="{{ route('inventory.movements') }}" class="btn btn-sm btn-outline-secondary">Reset</a>
        @endif
    </form>
    <div class="d-flex gap-2">
        <a href="{{ route('inventory.index') }}" class="btn btn-sm btn-outline-secondary">Inventory Items</a>
        <a href="{{ route('inventory.purchases') }}" class="btn btn-sm btn-outline-secondary">Purchases</a>
        <a href="{{ route('inventory.suppliers') }}" class="btn btn-sm btn-outline-secondary">Suppliers</a>
    </div>
</div>

<div class="card border-0 shadow-sm">
    <div class="table-responsive">
        <table class="table table-sm align-middle mb-0">
            <thead class="table-light"><tr><th>Date</th><th>Item</th><th>Type</th><th>Qty</th><th>Balance After</th><th>User</th><th>Notes</th></tr></thead>
            <tbody>
                @forelse($movements as $m)
                @php($isIn = in_array($m->movement_type, ['purchase', 'adjustment_in'], true))
                <tr>
                    <td>{{ $m->created_at->format('d M Y H:i') }}</td>
                    <td class="fw-semibold">{{ $m->item?->name ?? 'Archived Item' }}</td>
                    <td><span class="badge bg-light text-dark border">{{ ucfirst(str_replace('_', ' ', $m->movement_type)) }}</span></td>
                    <td class="fw-semibold text-{{ $isIn ? 'success' : 'danger' }}">{{ $isIn ? '+' : '-' }}{{ $m->quantity }}</td>
                    <td>{{ $m->balance_after }}</td>
                    <td>{{ $m->user?->name ?? 'System' }}</td>
                    <td class="small text-muted">{{ $m->notes }}</td>
                </tr>
                @empty
                <tr><td colspan="7" class="text-center text-muted py-3">No movements recorded.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="card-footer bg-white">{{ $movements->links() }}</div>
</div>
@endsection
