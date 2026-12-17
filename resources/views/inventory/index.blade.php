@extends('layouts.app')
@section('title', 'Inventory')
@section('page_title', 'Inventory Management')

@section('content')
@if($lowStockItems->isNotEmpty())
<div class="alert alert-warning d-flex flex-wrap justify-content-between align-items-center gap-2 shadow-sm">
    <div>
        <i class="bi bi-exclamation-triangle-fill me-2"></i>
        <strong>Low Stock Alert:</strong> {{ $lowStockItems->count() }} active item(s) at or below minimum stock level:
        <span class="small">
            {{ $lowStockItems->take(4)->map(fn($i) => "{$i->name} ({$i->current_stock}/{$i->minimum_stock_level} {$i->unit})")->join(', ') }}
            @if($lowStockItems->count() > 4) and {{ $lowStockItems->count() - 4 }} more @endif
        </span>
    </div>
    <a href="{{ route('inventory.index', ['low_stock' => 1]) }}" class="btn btn-sm btn-warning">View Low Stock</a>
</div>
@endif

<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <form class="d-flex flex-wrap align-items-center gap-2" method="GET">
        <input name="search" value="{{ request('search') }}" class="form-control form-control-sm" style="width: 210px;" placeholder="Item name or SKU...">
        <select name="category_id" class="form-select form-select-sm" style="width: 180px;">
            <option value="">All Categories</option>
            @foreach($categories as $cat)
                <option value="{{ $cat->id }}" @selected((string) request('category_id') === (string) $cat->id)>{{ $cat->name }}</option>
            @endforeach
        </select>
        <div class="form-check d-flex align-items-center ms-1">
            <input class="form-check-input me-1" type="checkbox" name="low_stock" value="1" id="lowStock" @checked(request('low_stock')) onchange="this.form.submit()">
            <label class="form-check-label small" for="lowStock">Low Stock ({{ $lowStockItems->count() }})</label>
        </div>
        <button class="btn btn-sm btn-outline-primary">Filter</button>
        @if(request()->hasAny(['search', 'category_id', 'low_stock']))
            <a href="{{ route('inventory.index') }}" class="btn btn-sm btn-outline-secondary">Reset</a>
        @endif
    </form>
    <div class="d-flex flex-wrap gap-2">
        <a href="{{ route('inventory.purchases') }}" class="btn btn-sm btn-outline-secondary"><i class="bi bi-cart-plus me-1"></i>Purchases</a>
        <a href="{{ route('inventory.suppliers') }}" class="btn btn-sm btn-outline-secondary"><i class="bi bi-truck me-1"></i>Suppliers</a>
        <a href="{{ route('inventory.movements') }}" class="btn btn-sm btn-outline-secondary"><i class="bi bi-arrow-left-right me-1"></i>Stock Movements</a>
        @if(auth()->user()->hasPermission('inventory.manage'))
            <button class="btn btn-sm btn-primary" data-bs-toggle="modal" data-bs-target="#addItemModal"><i class="bi bi-plus-lg me-1"></i>Add Item</button>
        @endif
    </div>
</div>

<ul class="nav nav-tabs mb-3" role="tablist">
    <li class="nav-item">
        <button class="nav-link active" data-bs-toggle="tab" data-bs-target="#itemsTab" type="button">Inventory Items</button>
    </li>
    <li class="nav-item">
        <button class="nav-link" data-bs-toggle="tab" data-bs-target="#categoriesTab" type="button">Categories ({{ $categories->count() }})</button>
    </li>
</ul>

<div class="tab-content">
    <div class="tab-pane fade show active" id="itemsTab">
        <div class="card border-0 shadow-sm">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>SKU</th>
                            <th>Item</th>
                            <th>Category</th>
                            <th>Current Stock</th>
                            <th>Min Level</th>
                            <th>Unit Cost</th>
                            <th>Status</th>
                            <th class="text-end">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($items as $item)
                        <tr>
                            <td><code>{{ $item->sku }}</code></td>
                            <td class="fw-semibold">
                                {{ $item->name }}
                                @if(!$item->is_active)<span class="badge bg-secondary ms-1">Inactive</span>@endif
                            </td>
                            <td>{{ $item->category?->name ?? '-' }}</td>
                            <td class="fw-semibold">{{ $item->current_stock }} {{ $item->unit }}</td>
                            <td>{{ $item->minimum_stock_level }} {{ $item->unit }}</td>
                            <td>{{ $currencySymbol }}{{ number_format($item->unit_cost, 2) }}</td>
                            <td>
                                @if($item->isLowStock())
                                    <span class="badge bg-danger">Low Stock</span>
                                @else
                                    <span class="badge bg-success">Healthy</span>
                                @endif
                            </td>
                            <td class="text-end text-nowrap">
                                @if(auth()->user()->hasPermission('inventory.manage'))
                                <button class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#adjustModal{{ $item->id }}">Stock In/Out</button>
                                <button class="btn btn-sm btn-outline-secondary" data-bs-toggle="modal" data-bs-target="#editItemModal{{ $item->id }}">Edit</button>
                                <form method="POST" action="{{ route('inventory.items.destroy', $item) }}" class="d-inline" onsubmit="return confirm('Archive {{ $item->name }}?')">
                                    @csrf
                                    @method('DELETE')
                                    <button class="btn btn-sm btn-outline-danger">Archive</button>
                                </form>

                                <div class="modal fade text-start" id="adjustModal{{ $item->id }}" tabindex="-1">
                                    <div class="modal-dialog">
                                        <form method="POST" action="{{ route('inventory.items.adjust', $item) }}" class="modal-content">
                                            @csrf
                                            <div class="modal-header"><h6 class="modal-title">Stock Adjustment / Consumption: {{ $item->name }}</h6><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
                                            <div class="modal-body">
                                                <div class="alert alert-light border small py-2 mb-2">Available Stock: <strong>{{ $item->current_stock }} {{ $item->unit }}</strong></div>
                                                <div class="mb-2">
                                                    <label class="form-label small">Movement Type *</label>
                                                    <select name="movement_type" class="form-select form-select-sm" required>
                                                        <option value="consumption">Stock Consumption (-)</option>
                                                        <option value="adjustment_out">Stock Out / Damage (-)</option>
                                                        <option value="adjustment_in">Stock In / Return (+)</option>
                                                    </select>
                                                </div>
                                                <div class="mb-2"><label class="form-label small">Quantity ({{ $item->unit }}) *</label><input type="number" step="0.01" min="0.01" name="quantity" class="form-control form-control-sm" required></div>
                                                <div class="mb-2"><label class="form-label small">Reason / Department Notes *</label><input name="notes" class="form-control form-control-sm" placeholder="e.g., Housekeeping floor 2 replenishment" required></div>
                                            </div>
                                            <div class="modal-footer"><button class="btn btn-primary btn-sm">Apply Stock Movement</button></div>
                                        </form>
                                    </div>
                                </div>

                                <div class="modal fade text-start" id="editItemModal{{ $item->id }}" tabindex="-1">
                                    <div class="modal-dialog">
                                        <form method="POST" action="{{ route('inventory.items.update', $item) }}" class="modal-content">
                                            @csrf
                                            @method('PUT')
                                            <div class="modal-header"><h6 class="modal-title">Edit Item: {{ $item->name }}</h6><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
                                            <div class="modal-body row g-2">
                                                <div class="col-12">
                                                    <label class="form-label small">Category *</label>
                                                    <select name="inventory_category_id" class="form-select form-select-sm" required>
                                                        @foreach($categories as $cat)
                                                            <option value="{{ $cat->id }}" @selected($item->inventory_category_id == $cat->id)>{{ $cat->name }}</option>
                                                        @endforeach
                                                    </select>
                                                </div>
                                                <div class="col-md-6"><label class="form-label small">Name *</label><input name="name" value="{{ $item->name }}" class="form-control form-control-sm" required></div>
                                                <div class="col-md-6"><label class="form-label small">SKU *</label><input name="sku" value="{{ $item->sku }}" class="form-control form-control-sm" required></div>
                                                <div class="col-md-4"><label class="form-label small">Unit *</label><input name="unit" value="{{ $item->unit }}" class="form-control form-control-sm" required></div>
                                                <div class="col-md-4"><label class="form-label small">Min Level *</label><input type="number" step="0.01" min="0" name="minimum_stock_level" value="{{ $item->minimum_stock_level }}" class="form-control form-control-sm" required></div>
                                                <div class="col-md-4"><label class="form-label small">Unit Cost *</label><input type="number" step="0.01" min="0" name="unit_cost" value="{{ $item->unit_cost }}" class="form-control form-control-sm" required></div>
                                                <div class="col-12 mt-2">
                                                    <input type="hidden" name="is_active" value="0">
                                                    <div class="form-check">
                                                        <input class="form-check-input" type="checkbox" name="is_active" value="1" id="itemActive{{ $item->id }}" @checked($item->is_active)>
                                                        <label class="form-check-label small" for="itemActive{{ $item->id }}">Active Item</label>
                                                    </div>
                                                </div>
                                            </div>
                                            <div class="modal-footer"><button class="btn btn-primary btn-sm">Update Item</button></div>
                                        </form>
                                    </div>
                                </div>
                                @endif
                            </td>
                        </tr>
                        @empty
                        <tr><td colspan="8" class="text-center text-muted py-4">No items found.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div class="card-footer bg-white">{{ $items->links() }}</div>
        </div>
    </div>

    <div class="tab-pane fade" id="categoriesTab">
        <div class="row g-4">
            <div class="col-lg-8">
                <div class="card border-0 shadow-sm">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead class="table-light"><tr><th>Category</th><th>Description</th><th>Items</th><th class="text-end">Actions</th></tr></thead>
                            <tbody>
                                @forelse($categories as $cat)
                                <tr>
                                    <td class="fw-semibold">{{ $cat->name }}</td>
                                    <td class="small text-muted">{{ $cat->description ?: '-' }}</td>
                                    <td><span class="badge bg-light text-dark border">{{ $cat->items_count }}</span></td>
                                    <td class="text-end text-nowrap">
                                        @if(auth()->user()->hasPermission('inventory.manage'))
                                        <button class="btn btn-sm btn-outline-secondary" data-bs-toggle="modal" data-bs-target="#editCatModal{{ $cat->id }}">Edit</button>
                                        <form method="POST" action="{{ route('inventory.categories.destroy', $cat) }}" class="d-inline" onsubmit="return confirm('Delete category {{ $cat->name }}?')">
                                            @csrf
                                            @method('DELETE')
                                            <button class="btn btn-sm btn-outline-danger" @disabled($cat->items_count > 0)>Delete</button>
                                        </form>
                                        <div class="modal fade text-start" id="editCatModal{{ $cat->id }}" tabindex="-1">
                                            <div class="modal-dialog">
                                                <form method="POST" action="{{ route('inventory.categories.update', $cat) }}" class="modal-content">
                                                    @csrf
                                                    @method('PUT')
                                                    <div class="modal-header"><h6 class="modal-title">Edit Category</h6><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
                                                    <div class="modal-body">
                                                        <div class="mb-2"><label class="form-label small">Name *</label><input name="name" value="{{ $cat->name }}" class="form-control form-control-sm" required></div>
                                                        <div class="mb-2"><label class="form-label small">Description</label><textarea name="description" class="form-control form-control-sm" rows="2">{{ $cat->description }}</textarea></div>
                                                    </div>
                                                    <div class="modal-footer"><button class="btn btn-primary btn-sm">Save Changes</button></div>
                                                </form>
                                            </div>
                                        </div>
                                        @endif
                                    </td>
                                </tr>
                                @empty
                                <tr><td colspan="4" class="text-center text-muted py-4">No categories found.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
            <div class="col-lg-4">
                @if(auth()->user()->hasPermission('inventory.manage'))
                <div class="card border-0 shadow-sm">
                    <div class="card-header bg-white fw-semibold">Add Inventory Category</div>
                    <div class="card-body">
                        <form method="POST" action="{{ route('inventory.categories.store') }}">
                            @csrf
                            <div class="mb-2"><label class="form-label small">Name *</label><input name="name" class="form-control form-control-sm" required></div>
                            <div class="mb-3"><label class="form-label small">Description</label><textarea name="description" class="form-control form-control-sm" rows="2"></textarea></div>
                            <button class="btn btn-primary btn-sm w-100">Add Category</button>
                        </form>
                    </div>
                </div>
                @endif
            </div>
        </div>
    </div>
</div>

@if(auth()->user()->hasPermission('inventory.manage'))
<div class="modal fade" id="addItemModal" tabindex="-1">
    <div class="modal-dialog">
        <form method="POST" action="{{ route('inventory.items.store') }}" class="modal-content">
            @csrf
            <div class="modal-header"><h5 class="modal-title">Add Inventory Item</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
            <div class="modal-body row g-2">
                <div class="col-12">
                    <label class="form-label small">Category *</label>
                    <select name="inventory_category_id" class="form-select form-select-sm" required>
                        @foreach($categories as $cat)<option value="{{ $cat->id }}">{{ $cat->name }}</option>@endforeach
                    </select>
                </div>
                <div class="col-md-6"><label class="form-label small">Name *</label><input name="name" class="form-control form-control-sm" required></div>
                <div class="col-md-6"><label class="form-label small">SKU *</label><input name="sku" class="form-control form-control-sm" required></div>
                <div class="col-md-4"><label class="form-label small">Unit *</label><input name="unit" value="pcs" class="form-control form-control-sm" required></div>
                <div class="col-md-4"><label class="form-label small">Opening Stock *</label><input type="number" step="0.01" min="0" name="current_stock" value="0" class="form-control form-control-sm" required></div>
                <div class="col-md-4"><label class="form-label small">Min Level *</label><input type="number" step="0.01" min="0" name="minimum_stock_level" value="10" class="form-control form-control-sm" required></div>
                <div class="col-md-6"><label class="form-label small">Unit Cost *</label><input type="number" step="0.01" min="0" name="unit_cost" value="0" class="form-control form-control-sm" required></div>
            </div>
            <div class="modal-footer"><button class="btn btn-primary btn-sm">Save Item</button></div>
        </form>
    </div>
</div>
@endif
@endsection
