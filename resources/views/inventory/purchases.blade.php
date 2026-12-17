@extends('layouts.app')
@section('title', 'Purchases')
@section('page_title', 'Inventory Purchases')

@section('content')
<div class="d-flex justify-content-end gap-2 mb-3">
    <a href="{{ route('inventory.index') }}" class="btn btn-sm btn-outline-secondary">Inventory Items</a>
    <a href="{{ route('inventory.suppliers') }}" class="btn btn-sm btn-outline-secondary">Suppliers</a>
    <a href="{{ route('inventory.movements') }}" class="btn btn-sm btn-outline-secondary">Stock Movements</a>
</div>

<div class="row g-4">
    <div class="col-lg-7">
        <div class="card border-0 shadow-sm">
            <div class="card-header bg-white fw-semibold">Purchase Records</div>
            <div class="table-responsive">
                <table class="table table-sm align-middle mb-0">
                    <thead class="table-light">
                        <tr><th>PO #</th><th>Supplier</th><th>Date</th><th>Line Items</th><th class="text-end">Total</th></tr>
                    </thead>
                    <tbody>
                        @forelse($purchases as $p)
                        <tr>
                            <td class="fw-semibold">
                                {{ $p->purchase_number }}
                                <div class="small text-muted">{{ $p->creator?->name ?? 'System' }}</div>
                            </td>
                            <td>{{ $p->supplier?->name ?? '-' }}</td>
                            <td>{{ $p->purchase_date->format('d M Y') }}</td>
                            <td class="small">
                                @foreach($p->items as $pi)
                                    <div>{{ $pi->item?->name ?? 'Item' }} &times; {{ $pi->quantity }} @ {{ $currencySymbol }}{{ number_format($pi->unit_cost, 2) }}</div>
                                @endforeach
                            </td>
                            <td class="text-end fw-semibold">{{ $currencySymbol }}{{ number_format($p->total_amount, 2) }}</td>
                        </tr>
                        @empty
                        <tr><td colspan="5" class="text-center text-muted py-3">No purchases recorded.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div class="card-footer bg-white">{{ $purchases->links() }}</div>
        </div>
    </div>
    <div class="col-lg-5">
        @if(auth()->user()->hasPermission('inventory.manage'))
        <div class="card border-0 shadow-sm">
            <div class="card-header bg-white fw-semibold d-flex justify-content-between align-items-center">
                <span>Record New Purchase</span>
                <button type="button" id="addPurchaseRow" class="btn btn-sm btn-outline-primary">+ Add Item</button>
            </div>
            <div class="card-body">
                <form method="POST" action="{{ route('inventory.purchases.store') }}">
                    @csrf
                    <div class="mb-2">
                        <label class="form-label small">Supplier *</label>
                        <select name="supplier_id" class="form-select form-select-sm" required>
                            @foreach($suppliers as $s)<option value="{{ $s->id }}">{{ $s->name }}</option>@endforeach
                        </select>
                    </div>
                    <div class="mb-3"><label class="form-label small">Purchase Date *</label><input type="date" name="purchase_date" value="{{ now()->toDateString() }}" class="form-control form-control-sm" required></div>

                    <div id="purchaseItemsContainer">
                        <div class="purchase-row border rounded p-2 mb-2 bg-light-subtle">
                            <div class="d-flex justify-content-between align-items-center mb-1">
                                <span class="small fw-semibold">Item #1</span>
                            </div>
                            <div class="mb-2">
                                <select name="items[0][inventory_item_id]" class="form-select form-select-sm" required>
                                    @foreach($items as $it)<option value="{{ $it->id }}">{{ $it->name }} ({{ $it->sku }})</option>@endforeach
                                </select>
                            </div>
                            <div class="row g-2">
                                <div class="col"><label class="form-label small">Quantity *</label><input type="number" step="0.01" min="0.01" name="items[0][quantity]" class="form-control form-control-sm qty-input" required></div>
                                <div class="col"><label class="form-label small">Unit Cost *</label><input type="number" step="0.01" min="0" name="items[0][unit_cost]" class="form-control form-control-sm cost-input" required></div>
                            </div>
                        </div>
                    </div>

                    <div class="d-flex justify-content-between align-items-center small fw-semibold mb-2">
                        <span>Estimated Total</span>
                        <span id="purchaseEstimate">{{ $currencySymbol }}0.00</span>
                    </div>

                    <div class="mb-3"><label class="form-label small">Notes</label><input name="notes" class="form-control form-control-sm"></div>
                    <button class="btn btn-primary btn-sm w-100">Record Purchase &amp; Stock In</button>
                </form>
            </div>
        </div>
        @endif
    </div>
</div>
@endsection

@push('scripts')
<script>
(() => {
    const container = document.getElementById('purchaseItemsContainer');
    const addBtn = document.getElementById('addPurchaseRow');
    const estimateEl = document.getElementById('purchaseEstimate');
    const currency = @json($currencySymbol);
    if (!container || !addBtn) return;

    const itemsList = @json($items->map(fn ($it) => ['id' => $it->id, 'label' => "{$it->name} ({$it->sku})"])->values());
    let rowIdx = 1;

    function recalc() {
        let total = 0;
        container.querySelectorAll('.purchase-row').forEach(row => {
            const qty = parseFloat(row.querySelector('.qty-input')?.value || '0') || 0;
            const cost = parseFloat(row.querySelector('.cost-input')?.value || '0') || 0;
            total += qty * cost;
        });
        if (estimateEl) estimateEl.textContent = currency + total.toFixed(2);
    }

    container.addEventListener('input', recalc);
    addBtn.addEventListener('click', () => {
        const div = document.createElement('div');
        div.className = 'purchase-row border rounded p-2 mb-2 bg-light-subtle';

        const header = document.createElement('div');
        header.className = 'd-flex justify-content-between align-items-center mb-1';
        const title = document.createElement('span');
        title.className = 'small fw-semibold';
        title.textContent = `Item #${rowIdx + 1}`;
        const removeBtn = document.createElement('button');
        removeBtn.type = 'button';
        removeBtn.className = 'btn btn-sm btn-link text-danger p-0 remove-row';
        removeBtn.textContent = 'Remove';
        removeBtn.addEventListener('click', () => {
            div.remove();
            recalc();
        });
        header.append(title, removeBtn);

        const selectWrap = document.createElement('div');
        selectWrap.className = 'mb-2';
        const select = document.createElement('select');
        select.name = `items[${rowIdx}][inventory_item_id]`;
        select.className = 'form-select form-select-sm';
        select.required = true;
        itemsList.forEach(it => {
            const opt = new Option(it.label, String(it.id));
            select.add(opt);
        });
        selectWrap.appendChild(select);

        const inputsRow = document.createElement('div');
        inputsRow.className = 'row g-2';

        const qtyCol = document.createElement('div');
        qtyCol.className = 'col';
        const qtyLabel = document.createElement('label');
        qtyLabel.className = 'form-label small';
        qtyLabel.textContent = 'Quantity *';
        const qtyInput = document.createElement('input');
        qtyInput.type = 'number';
        qtyInput.step = '0.01';
        qtyInput.min = '0.01';
        qtyInput.name = `items[${rowIdx}][quantity]`;
        qtyInput.className = 'form-control form-control-sm qty-input';
        qtyInput.required = true;
        qtyCol.append(qtyLabel, qtyInput);

        const costCol = document.createElement('div');
        costCol.className = 'col';
        const costLabel = document.createElement('label');
        costLabel.className = 'form-label small';
        costLabel.textContent = 'Unit Cost *';
        const costInput = document.createElement('input');
        costInput.type = 'number';
        costInput.step = '0.01';
        costInput.min = '0';
        costInput.name = `items[${rowIdx}][unit_cost]`;
        costInput.className = 'form-control form-control-sm cost-input';
        costInput.required = true;
        costCol.append(costLabel, costInput);

        inputsRow.append(qtyCol, costCol);
        div.append(header, selectWrap, inputsRow);
        container.appendChild(div);
        rowIdx++;
    });
})();
</script>
@endpush
