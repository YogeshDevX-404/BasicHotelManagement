@extends('layouts.app')
@section('title', 'New Booking')
@section('page_title', 'Create Reservation')

@section('content')
<form method="POST" action="{{ route('bookings.store') }}" id="bookingForm">
    @csrf
    <div class="row g-4">
        <div class="col-lg-8">
            <div class="card border-0 shadow-sm mb-4">
                <div class="card-header bg-white fw-semibold">1. Guest &amp; Stay Dates</div>
                <div class="card-body row g-3">
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Customer *</label>
                        <select name="customer_id" class="form-select" required>
                            <option value="">Select customer...</option>
                            @foreach($customers as $c)
                                <option value="{{ $c->id }}" @selected(old('customer_id', $preselectedCustomerId) == $c->id)>{{ $c->full_name }} ({{ $c->phone }})</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label small fw-semibold">Check-in Date *</label>
                        <input type="date" name="check_in_date" id="checkInDate" value="{{ old('check_in_date', $checkIn) }}" class="form-control" required>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label small fw-semibold">Check-out Date *</label>
                        <input type="date" name="check_out_date" id="checkOutDate" value="{{ old('check_out_date', $checkOut) }}" class="form-control" required>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label small fw-semibold">Adults *</label>
                        <input type="number" name="adults" min="1" value="{{ old('adults', 1) }}" class="form-control" required>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label small fw-semibold">Children</label>
                        <input type="number" name="children" min="0" value="{{ old('children', 0) }}" class="form-control">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label small fw-semibold">GST Mode *</label>
                        @php($selectedGstMode = old('gst_type', $globalSetting?->default_gst_mode ?? 'intra_state'))
                        <select name="gst_type" id="gstType" class="form-select" required>
                            <option value="intra_state" @selected($selectedGstMode === 'intra_state')>Intra-State (CGST + SGST)</option>
                            <option value="inter_state" @selected($selectedGstMode === 'inter_state')>Inter-State (IGST)</option>
                            <option value="none" @selected($selectedGstMode === 'none')>No Tax / Exempt</option>
                        </select>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label small fw-semibold">Room Category Filter</label>
                        <select id="categoryFilter" class="form-select">
                            <option value="">All Categories</option>
                            @foreach($categories as $cat)
                                <option value="{{ $cat->id }}">{{ $cat->name }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>
            </div>

            <div class="card border-0 shadow-sm mb-4">
                <div class="card-header bg-white d-flex justify-content-between align-items-center">
                    <span class="fw-semibold">2. Select Available Rooms *</span>
                    <button type="button" id="refreshRoomsBtn" class="btn btn-sm btn-outline-primary">Check Availability</button>
                </div>
                <div class="card-body">
                    <div class="row g-2" id="roomsContainer">
                        @foreach($rooms as $room)
                        <div class="col-md-4 room-option" data-category="{{ $room->room_category_id }}">
                            <label class="border rounded-3 p-2 w-100 d-flex align-items-start gap-2 cursor-pointer">
                                <input type="checkbox" class="form-check-input mt-1 room-checkbox" name="room_ids[]" value="{{ $room->id }}" data-price="{{ $room->price_per_night }}" @checked($preselectedRoomId === $room->id || in_array($room->id, old('room_ids', [])))>
                                <div>
                                    <div class="fw-semibold">Room {{ $room->room_number }}</div>
                                    <div class="small text-muted">{{ $room->category->name }}</div>
                                    <div class="small text-primary fw-semibold">{{ $currencySymbol }}{{ number_format($room->price_per_night, 2) }}/night</div>
                                </div>
                            </label>
                        </div>
                        @endforeach
                    </div>
                </div>
            </div>

            <div class="card border-0 shadow-sm mb-4">
                <div class="card-header bg-white d-flex justify-content-between align-items-center">
                    <span class="fw-semibold">3. Accompanying Guests (Optional)</span>
                    <button type="button" id="addGuestBtn" class="btn btn-sm btn-outline-secondary">+ Add Guest</button>
                </div>
                <div class="card-body" id="guestsList">
                    <div class="row g-2 guest-row mb-2">
                        <div class="col-md-4"><input name="guests[0][name]" placeholder="Guest Full Name" class="form-control form-control-sm"></div>
                        <div class="col-md-2"><input type="number" name="guests[0][age]" placeholder="Age" class="form-control form-control-sm"></div>
                        <div class="col-md-3"><input name="guests[0][id_proof_type]" placeholder="ID Type" class="form-control form-control-sm"></div>
                        <div class="col-md-3"><input name="guests[0][id_proof_number]" placeholder="ID Number" class="form-control form-control-sm"></div>
                    </div>
                </div>
            </div>

            <div class="card border-0 shadow-sm">
                <div class="card-header bg-white fw-semibold">4. Special Requests</div>
                <div class="card-body">
                    <textarea name="special_requests" rows="2" class="form-control" placeholder="Early check-in, extra bed, airport pickup...">{{ old('special_requests') }}</textarea>
                </div>
            </div>
        </div>

        <div class="col-lg-4">
            <div class="card border-0 shadow-sm">
                <div class="card-header bg-white fw-semibold">Pricing &amp; Advance Payment</div>
                <div class="card-body">
                    <div class="d-flex justify-content-between mb-2">
                        <span class="text-muted">Nights:</span>
                        <strong id="summaryNights">1</strong>
                    </div>
                    <div class="d-flex justify-content-between mb-2">
                        <span class="text-muted">Room Subtotal:</span>
                        <strong id="summarySubtotal">0.00</strong>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Discount</label>
                        <input type="number" step="0.01" min="0" name="discount_amount" id="discountInput" value="{{ old('discount_amount', 0) }}" class="form-control form-control-sm">
                    </div>
                    <div class="d-flex justify-content-between mb-2">
                        <span class="text-muted">Estimated GST:</span>
                        <strong id="summaryTax">0.00</strong>
                    </div>
                    <hr>
                    <div class="d-flex justify-content-between fs-5 fw-bold mb-3">
                        <span>Estimated Total:</span>
                        <span class="text-primary" id="summaryTotal">0.00</span>
                    </div>

                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Booking Status</label>
                        <select name="status" class="form-select form-select-sm">
                            <option value="confirmed" @selected(old('status', 'confirmed') === 'confirmed')>Confirmed</option>
                            <option value="pending" @selected(old('status') === 'pending')>Pending</option>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Advance Payment (Optional)</label>
                        <input type="number" step="0.01" min="0" name="advance_amount" value="{{ old('advance_amount', 0) }}" class="form-control form-control-sm">
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Payment Method</label>
                        <select name="payment_method_id" class="form-select form-select-sm">
                            <option value="">Select method...</option>
                            @foreach($paymentMethods as $pm)
                                <option value="{{ $pm->id }}" @selected(old('payment_method_id') == $pm->id)>{{ $pm->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="mb-4">
                        <label class="form-label small fw-semibold">Payment Reference / UTR</label>
                        <input type="text" name="reference_number" value="{{ old('reference_number') }}" class="form-control form-control-sm">
                    </div>
                    <button type="submit" class="btn btn-primary w-100 fw-semibold">Confirm Booking</button>
                </div>
            </div>
        </div>
    </div>
</form>
@endsection

@push('scripts')
<script>
const taxRates = @json($taxes->map(fn($t) => ['type' => $t->tax_type, 'rate' => (float) $t->rate]));
let guestIdx = 1;

document.getElementById('addGuestBtn').addEventListener('click', () => {
    const row = document.createElement('div');
    row.className = 'row g-2 guest-row mb-2';
    const fields = [
        { col: 'col-md-4', name: `guests[${guestIdx}][name]`, type: 'text', placeholder: 'Guest Full Name' },
        { col: 'col-md-2', name: `guests[${guestIdx}][age]`, type: 'number', placeholder: 'Age' },
        { col: 'col-md-3', name: `guests[${guestIdx}][id_proof_type]`, type: 'text', placeholder: 'ID Type' },
        { col: 'col-md-3', name: `guests[${guestIdx}][id_proof_number]`, type: 'text', placeholder: 'ID Number' },
    ];
    fields.forEach(f => {
        const col = document.createElement('div');
        col.className = f.col;
        const input = document.createElement('input');
        input.type = f.type;
        input.name = f.name;
        input.placeholder = f.placeholder;
        input.className = 'form-control form-control-sm';
        col.appendChild(input);
        row.appendChild(col);
    });
    document.getElementById('guestsList').appendChild(row);
    guestIdx++;
});

function recalculateSummary() {
    const ci = new Date(document.getElementById('checkInDate').value);
    const co = new Date(document.getElementById('checkOutDate').value);
    const diff = Math.max(1, Math.round((co - ci) / (1000 * 60 * 60 * 24)) || 1);
    let perNight = 0;
    document.querySelectorAll('.room-checkbox:checked').forEach(cb => perNight += parseFloat(cb.dataset.price || 0));
    const subtotal = perNight * diff;
    const discount = Math.min(subtotal, Math.max(0, parseFloat(document.getElementById('discountInput').value || 0)));
    const taxable = subtotal - discount;
    const gstType = document.getElementById('gstType').value;
    let rateSum = 0;
    if (gstType === 'intra_state') {
        rateSum = taxRates.filter(t => t.type === 'cgst' || t.type === 'sgst').reduce((a, b) => a + b.rate, 0);
    } else if (gstType === 'inter_state') {
        rateSum = taxRates.filter(t => t.type === 'igst').reduce((a, b) => a + b.rate, 0);
    }
    const tax = (taxable * rateSum) / 100;
    document.getElementById('summaryNights').textContent = diff;
    document.getElementById('summarySubtotal').textContent = subtotal.toFixed(2);
    document.getElementById('summaryTax').textContent = tax.toFixed(2);
    document.getElementById('summaryTotal').textContent = (taxable + tax).toFixed(2);
}

const currencySymbol = @json($currencySymbol);

async function refreshRooms() {
    const ci = document.getElementById('checkInDate').value;
    const co = document.getElementById('checkOutDate').value;
    const cat = document.getElementById('categoryFilter').value;
    const selectedIds = new Set(Array.from(document.querySelectorAll('.room-checkbox:checked')).map(cb => String(cb.value)));
    const url = `{{ route('bookings.available-rooms') }}?check_in_date=${encodeURIComponent(ci)}&check_out_date=${encodeURIComponent(co)}&category_id=${encodeURIComponent(cat)}`;
    const res = await fetch(url);
    if (!res.ok) return;
    const json = await res.json();
    const container = document.getElementById('roomsContainer');
    container.replaceChildren();

    if (!json.rooms || json.rooms.length === 0) {
        const empty = document.createElement('div');
        empty.className = 'col-12 text-muted small';
        empty.textContent = 'No available rooms for selected dates.';
        container.appendChild(empty);
        recalculateSummary();
        return;
    }

    json.rooms.forEach(r => {
        const col = document.createElement('div');
        col.className = 'col-md-4 room-option';

        const label = document.createElement('label');
        label.className = 'border rounded-3 p-2 w-100 d-flex align-items-start gap-2 cursor-pointer';

        const checkbox = document.createElement('input');
        checkbox.type = 'checkbox';
        checkbox.className = 'form-check-input mt-1 room-checkbox';
        checkbox.name = 'room_ids[]';
        checkbox.value = String(r.id);
        checkbox.dataset.price = String(r.price_per_night);
        checkbox.checked = selectedIds.has(String(r.id));

        const details = document.createElement('div');

        const title = document.createElement('div');
        title.className = 'fw-semibold';
        title.textContent = `Room ${r.room_number ?? ''}`;

        const category = document.createElement('div');
        category.className = 'small text-muted';
        category.textContent = r.category ? r.category.name : '';

        const price = document.createElement('div');
        price.className = 'small text-primary fw-semibold';
        price.textContent = `${currencySymbol}${Number(r.price_per_night).toFixed(2)}/night`;

        details.append(title, category, price);
        label.append(checkbox, details);
        col.appendChild(label);
        container.appendChild(col);
    });
    recalculateSummary();
}

document.querySelectorAll('#checkInDate, #checkOutDate, #categoryFilter').forEach(el => el.addEventListener('change', refreshRooms));
document.querySelectorAll('#discountInput, #gstType').forEach(el => el.addEventListener('change', recalculateSummary));
document.getElementById('roomsContainer').addEventListener('change', recalculateSummary);
document.getElementById('refreshRoomsBtn').addEventListener('click', refreshRooms);
recalculateSummary();
</script>
@endpush
