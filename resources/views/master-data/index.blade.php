@extends('layouts.app')
@section('title', 'Master Data')
@section('page_title', 'Master Data Management')

@section('content')
<ul class="nav nav-tabs mb-4" role="tablist">
    <li class="nav-item"><button class="nav-link active" data-bs-toggle="tab" data-bs-target="#geoTab" type="button">Countries, States &amp; Cities</button></li>
    <li class="nav-item"><button class="nav-link" data-bs-toggle="tab" data-bs-target="#currencyTab" type="button">Currencies</button></li>
    <li class="nav-item"><button class="nav-link" data-bs-toggle="tab" data-bs-target="#methodsTab" type="button">Payment Methods &amp; Amenities</button></li>
</ul>

<div class="tab-content">
    <!-- Geography Tab -->
    <div class="tab-pane fade show active" id="geoTab">
        <div class="row g-4">
            <!-- Countries -->
            <div class="col-lg-4">
                <div class="card border-0 shadow-sm h-100">
                    <div class="card-header bg-white fw-semibold">Countries ({{ $countries->count() }})</div>
                    <div class="card-body">
                        <form method="POST" action="{{ route('master-data.countries.store') }}" class="row g-2 mb-3">
                            @csrf
                            <div class="col-5"><input name="name" placeholder="Country" class="form-control form-control-sm" required></div>
                            <div class="col-3"><input name="iso_code" placeholder="ISO" class="form-control form-control-sm" required></div>
                            <div class="col-2"><input name="phone_code" placeholder="+91" class="form-control form-control-sm"></div>
                            <div class="col-2"><button class="btn btn-primary btn-sm w-100">Add</button></div>
                        </form>
                        <div class="table-responsive" style="max-height: 360px;">
                            <table class="table table-sm align-middle mb-0">
                                <tbody>
                                    @foreach($countries as $c)
                                    <tr>
                                        <td><strong>{{ $c->name }}</strong> <span class="text-muted small">({{ $c->iso_code }})</span>@if(! $c->is_active)<span class="badge bg-secondary ms-1">Inactive</span>@endif</td>
                                        <td class="text-end text-nowrap">
                                            <button class="btn btn-sm py-0 btn-outline-primary" data-bs-toggle="modal" data-bs-target="#editCountry{{ $c->id }}">Edit</button>
                                            <form method="POST" action="{{ route('master-data.countries.destroy', $c) }}" class="d-inline" onsubmit="return confirm('Delete country?');">
                                                @csrf @method('DELETE')
                                                <button class="btn btn-sm py-0 btn-outline-danger">Del</button>
                                            </form>
                                        </td>
                                    </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

                @foreach($countries as $c)
                <div class="modal fade" id="editCountry{{ $c->id }}" tabindex="-1">
                    <div class="modal-dialog modal-dialog-centered">
                        <form method="POST" action="{{ route('master-data.countries.update', $c) }}" class="modal-content">
                            @csrf @method('PUT')
                            <div class="modal-header"><h6 class="modal-title">Edit Country</h6><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
                            <div class="modal-body">
                                <div class="mb-2"><label class="form-label small">Name *</label><input name="name" value="{{ $c->name }}" class="form-control form-control-sm" required></div>
                                <div class="mb-2"><label class="form-label small">ISO Code *</label><input name="iso_code" value="{{ $c->iso_code }}" class="form-control form-control-sm" required></div>
                                <div class="mb-2"><label class="form-label small">Phone Code</label><input name="phone_code" value="{{ $c->phone_code }}" class="form-control form-control-sm"></div>
                                <input type="hidden" name="is_active" value="0">
                                <div class="form-check"><input class="form-check-input" type="checkbox" name="is_active" value="1" @checked($c->is_active)><label class="form-check-label small">Active</label></div>
                            </div>
                            <div class="modal-footer">
                                <button type="button" class="btn btn-light btn-sm" data-bs-dismiss="modal">Cancel</button>
                                <button class="btn btn-primary btn-sm">Save</button>
                            </div>
                        </form>
                    </div>
                </div>
                @endforeach
            </div>

            <!-- States -->
            <div class="col-lg-4">
                <div class="card border-0 shadow-sm h-100">
                    <div class="card-header bg-white fw-semibold">States ({{ $states->count() }})</div>
                    <div class="card-body">
                        <form method="POST" action="{{ route('master-data.states.store') }}" class="row g-2 mb-3">
                            @csrf
                            <div class="col-4"><select name="country_id" class="form-select form-select-sm">@foreach($countries as $c)<option value="{{ $c->id }}">{{ $c->name }}</option>@endforeach</select></div>
                            <div class="col-5"><input name="name" placeholder="State Name" class="form-control form-control-sm" required></div>
                            <div class="col-3"><button class="btn btn-primary btn-sm w-100">Add</button></div>
                        </form>
                        <div class="table-responsive" style="max-height: 360px;">
                            <table class="table table-sm align-middle mb-0">
                                <tbody>
                                    @foreach($states as $s)
                                    <tr>
                                        <td><strong>{{ $s->name }}</strong><div class="small text-muted">{{ $s->country->name }}@if(! $s->is_active) <span class="badge bg-secondary">Inactive</span>@endif</div></td>
                                        <td class="text-end text-nowrap">
                                            <button class="btn btn-sm py-0 btn-outline-primary" data-bs-toggle="modal" data-bs-target="#editState{{ $s->id }}">Edit</button>
                                            <form method="POST" action="{{ route('master-data.states.destroy', $s) }}" class="d-inline" onsubmit="return confirm('Delete state?');">
                                                @csrf @method('DELETE')
                                                <button class="btn btn-sm py-0 btn-outline-danger">Del</button>
                                            </form>
                                        </td>
                                    </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

                @foreach($states as $s)
                <div class="modal fade" id="editState{{ $s->id }}" tabindex="-1">
                    <div class="modal-dialog modal-dialog-centered">
                        <form method="POST" action="{{ route('master-data.states.update', $s) }}" class="modal-content">
                            @csrf @method('PUT')
                            <div class="modal-header"><h6 class="modal-title">Edit State</h6><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
                            <div class="modal-body">
                                <div class="mb-2"><label class="form-label small">Country *</label><select name="country_id" class="form-select form-select-sm">@foreach($countries as $c)<option value="{{ $c->id }}" @selected($s->country_id == $c->id)>{{ $c->name }}</option>@endforeach</select></div>
                                <div class="mb-2"><label class="form-label small">Name *</label><input name="name" value="{{ $s->name }}" class="form-control form-control-sm" required></div>
                                <div class="mb-2"><label class="form-label small">Code</label><input name="code" value="{{ $s->code }}" class="form-control form-control-sm"></div>
                                <input type="hidden" name="is_active" value="0">
                                <div class="form-check"><input class="form-check-input" type="checkbox" name="is_active" value="1" @checked($s->is_active)><label class="form-check-label small">Active</label></div>
                            </div>
                            <div class="modal-footer">
                                <button type="button" class="btn btn-light btn-sm" data-bs-dismiss="modal">Cancel</button>
                                <button class="btn btn-primary btn-sm">Save</button>
                            </div>
                        </form>
                    </div>
                </div>
                @endforeach
            </div>

            <!-- Cities -->
            <div class="col-lg-4">
                <div class="card border-0 shadow-sm h-100">
                    <div class="card-header bg-white fw-semibold">Cities ({{ $cities->count() }})</div>
                    <div class="card-body">
                        <form method="POST" action="{{ route('master-data.cities.store') }}" class="row g-2 mb-3">
                            @csrf
                            <div class="col-4"><select name="state_id" class="form-select form-select-sm">@foreach($states as $s)<option value="{{ $s->id }}">{{ $s->name }}</option>@endforeach</select></div>
                            <div class="col-5"><input name="name" placeholder="City Name" class="form-control form-control-sm" required></div>
                            <div class="col-3"><button class="btn btn-primary btn-sm w-100">Add</button></div>
                        </form>
                        <div class="table-responsive" style="max-height: 360px;">
                            <table class="table table-sm align-middle mb-0">
                                <tbody>
                                    @foreach($cities as $ct)
                                    <tr>
                                        <td><strong>{{ $ct->name }}</strong><div class="small text-muted">{{ $ct->state->name }}@if(! $ct->is_active) <span class="badge bg-secondary">Inactive</span>@endif</div></td>
                                        <td class="text-end text-nowrap">
                                            <button class="btn btn-sm py-0 btn-outline-primary" data-bs-toggle="modal" data-bs-target="#editCity{{ $ct->id }}">Edit</button>
                                            <form method="POST" action="{{ route('master-data.cities.destroy', $ct) }}" class="d-inline" onsubmit="return confirm('Delete city?');">
                                                @csrf @method('DELETE')
                                                <button class="btn btn-sm py-0 btn-outline-danger">Del</button>
                                            </form>
                                        </td>
                                    </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

                @foreach($cities as $ct)
                <div class="modal fade" id="editCity{{ $ct->id }}" tabindex="-1">
                    <div class="modal-dialog modal-dialog-centered">
                        <form method="POST" action="{{ route('master-data.cities.update', $ct) }}" class="modal-content">
                            @csrf @method('PUT')
                            <div class="modal-header"><h6 class="modal-title">Edit City</h6><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
                            <div class="modal-body">
                                <div class="mb-2"><label class="form-label small">State *</label><select name="state_id" class="form-select form-select-sm">@foreach($states as $s)<option value="{{ $s->id }}" @selected($ct->state_id == $s->id)>{{ $s->name }}</option>@endforeach</select></div>
                                <div class="mb-2"><label class="form-label small">Name *</label><input name="name" value="{{ $ct->name }}" class="form-control form-control-sm" required></div>
                                <input type="hidden" name="is_active" value="0">
                                <div class="form-check"><input class="form-check-input" type="checkbox" name="is_active" value="1" @checked($ct->is_active)><label class="form-check-label small">Active</label></div>
                            </div>
                            <div class="modal-footer">
                                <button type="button" class="btn btn-light btn-sm" data-bs-dismiss="modal">Cancel</button>
                                <button class="btn btn-primary btn-sm">Save</button>
                            </div>
                        </form>
                    </div>
                </div>
                @endforeach
            </div>
        </div>
    </div>

    <!-- Currency Tab -->
    <div class="tab-pane fade" id="currencyTab">
        <div class="row g-4">
            <div class="col-lg-8">
                <div class="card border-0 shadow-sm">
                    <div class="table-responsive">
                        <table class="table align-middle mb-0">
                            <thead class="table-light"><tr><th>Code</th><th>Name</th><th>Symbol</th><th>Rate</th><th>Default</th><th class="text-end">Actions</th></tr></thead>
                            <tbody>
                                @foreach($currencies as $cur)
                                <tr>
                                    <td class="fw-bold">{{ $cur->code }}</td>
                                    <td>{{ $cur->name }}</td>
                                    <td>{{ $cur->symbol }}</td>
                                    <td>{{ $cur->exchange_rate }}</td>
                                    <td>@if($cur->is_default)<span class="badge bg-success">Default</span>@endif</td>
                                    <td class="text-end">
                                        <button class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#editCur{{ $cur->id }}">Edit</button>
                                        @if(!$cur->is_default)
                                        <form method="POST" action="{{ route('master-data.currencies.destroy', $cur) }}" class="d-inline" onsubmit="return confirm('Delete currency?');">
                                            @csrf @method('DELETE')
                                            <button class="btn btn-sm btn-outline-danger">Delete</button>
                                        </form>
                                        @endif
                                    </td>
                                </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>

                    @foreach($currencies as $cur)
                    <div class="modal fade" id="editCur{{ $cur->id }}" tabindex="-1">
                        <div class="modal-dialog modal-dialog-centered">
                            <form method="POST" action="{{ route('master-data.currencies.update', $cur) }}" class="modal-content">
                                @csrf @method('PUT')
                                <div class="modal-header"><h6 class="modal-title">Edit {{ $cur->code }}</h6><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
                                <div class="modal-body">
                                    <div class="mb-2"><label class="form-label small">Code *</label><input name="code" value="{{ $cur->code }}" class="form-control form-control-sm" required></div>
                                    <div class="mb-2"><label class="form-label small">Name *</label><input name="name" value="{{ $cur->name }}" class="form-control form-control-sm" required></div>
                                    <div class="mb-2"><label class="form-label small">Symbol *</label><input name="symbol" value="{{ $cur->symbol }}" class="form-control form-control-sm" required></div>
                                    <div class="mb-2"><label class="form-label small">Exchange Rate *</label><input type="number" step="0.0001" name="exchange_rate" value="{{ $cur->exchange_rate }}" class="form-control form-control-sm" required></div>
                                    <input type="hidden" name="is_default" value="0">
                                    <div class="form-check mb-1"><input class="form-check-input" type="checkbox" name="is_default" value="1" @checked($cur->is_default)><label class="form-check-label small">Default Currency</label></div>
                                    <input type="hidden" name="is_active" value="0">
                                    <div class="form-check"><input class="form-check-input" type="checkbox" name="is_active" value="1" @checked($cur->is_active)><label class="form-check-label small">Active</label></div>
                                </div>
                                <div class="modal-footer">
                                    <button type="button" class="btn btn-light btn-sm" data-bs-dismiss="modal">Cancel</button>
                                    <button class="btn btn-primary btn-sm">Update</button>
                                </div>
                            </form>
                        </div>
                    </div>
                    @endforeach
                </div>
            </div>
            <div class="col-lg-4">
                <div class="card border-0 shadow-sm">
                    <div class="card-header bg-white fw-semibold">Add Currency</div>
                    <div class="card-body">
                        <form method="POST" action="{{ route('master-data.currencies.store') }}">
                            @csrf
                            <div class="mb-2"><label class="form-label small">Code *</label><input name="code" placeholder="EUR" class="form-control form-control-sm" required></div>
                            <div class="mb-2"><label class="form-label small">Name *</label><input name="name" placeholder="Euro" class="form-control form-control-sm" required></div>
                            <div class="mb-2"><label class="form-label small">Symbol *</label><input name="symbol" placeholder="€" class="form-control form-control-sm" required></div>
                            <div class="mb-2"><label class="form-label small">Exchange Rate *</label><input type="number" step="0.0001" name="exchange_rate" value="1.0000" class="form-control form-control-sm" required></div>
                            <div class="form-check mb-3"><input class="form-check-input" type="checkbox" name="is_default" value="1" id="curDefault"><label class="form-check-label small" for="curDefault">Set as Default</label></div>
                            <button class="btn btn-primary btn-sm w-100">Add Currency</button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Payment Methods & Amenities Tab -->
    <div class="tab-pane fade" id="methodsTab">
        <div class="row g-4">
            <div class="col-md-6">
                <div class="card border-0 shadow-sm h-100">
                    <div class="card-header bg-white fw-semibold">Payment Methods</div>
                    <div class="card-body">
                        <form method="POST" action="{{ route('master-data.payment-methods.store') }}" class="row g-2 mb-3">
                            @csrf
                            <div class="col-5"><input name="name" placeholder="Method Name" class="form-control form-control-sm" required></div>
                            <div class="col-4"><input name="code" placeholder="code" class="form-control form-control-sm" required></div>
                            <div class="col-3"><button class="btn btn-primary btn-sm w-100">Add</button></div>
                        </form>
                        <table class="table table-sm mb-0 align-middle">
                            <tbody>
                                @foreach($paymentMethods as $pm)
                                <tr>
                                    <td>
                                        {{ $pm->name }}
                                        @if(!$pm->is_active)<span class="badge bg-secondary ms-1">Inactive</span>@endif
                                    </td>
                                    <td class="text-end text-nowrap">
                                        <button class="btn btn-sm py-0 btn-outline-primary" data-bs-toggle="modal" data-bs-target="#editPm{{ $pm->id }}">Edit</button>
                                        <form method="POST" action="{{ route('master-data.payment-methods.destroy', $pm) }}" class="d-inline" onsubmit="return confirm('Delete payment method?');">
                                            @csrf @method('DELETE')
                                            <button class="btn btn-sm py-0 btn-outline-danger">Del</button>
                                        </form>
                                    </td>
                                </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>

                @foreach($paymentMethods as $pm)
                <div class="modal fade" id="editPm{{ $pm->id }}" tabindex="-1">
                    <div class="modal-dialog modal-dialog-centered">
                        <form method="POST" action="{{ route('master-data.payment-methods.update', $pm) }}" class="modal-content">
                            @csrf @method('PUT')
                            <div class="modal-header"><h6 class="modal-title">Edit Payment Method</h6><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
                            <div class="modal-body">
                                <div class="mb-2"><label class="form-label small">Name *</label><input name="name" value="{{ $pm->name }}" class="form-control form-control-sm" required></div>
                                <div class="mb-2"><label class="form-label small">Code *</label><input name="code" value="{{ $pm->code }}" class="form-control form-control-sm" required></div>
                                <input type="hidden" name="is_active" value="0">
                                <div class="form-check"><input class="form-check-input" type="checkbox" name="is_active" value="1" @checked($pm->is_active)><label class="form-check-label small">Active</label></div>
                            </div>
                            <div class="modal-footer">
                                <button type="button" class="btn btn-light btn-sm" data-bs-dismiss="modal">Cancel</button>
                                <button class="btn btn-primary btn-sm">Save</button>
                            </div>
                        </form>
                    </div>
                </div>
                @endforeach
            </div>

            <div class="col-md-6">
                <div class="card border-0 shadow-sm h-100">
                    <div class="card-header bg-white fw-semibold">Room Amenities</div>
                    <div class="card-body">
                        <form method="POST" action="{{ route('master-data.amenities.store') }}" class="row g-2 mb-3">
                            @csrf
                            <div class="col-5"><input name="name" placeholder="Amenity Name" class="form-control form-control-sm" required></div>
                            <div class="col-4"><input name="icon" placeholder="bi-wifi" class="form-control form-control-sm"></div>
                            <div class="col-3"><button class="btn btn-primary btn-sm w-100">Add</button></div>
                        </form>
                        <table class="table table-sm mb-0 align-middle">
                            <tbody>
                                @foreach($amenities as $am)
                                <tr>
                                    <td>
                                        <i class="bi {{ $am->icon }} me-1 text-primary"></i>{{ $am->name }}
                                        @if(!$am->is_active)<span class="badge bg-secondary ms-1">Inactive</span>@endif
                                    </td>
                                    <td class="text-end text-nowrap">
                                        <button class="btn btn-sm py-0 btn-outline-primary" data-bs-toggle="modal" data-bs-target="#editAm{{ $am->id }}">Edit</button>
                                        <form method="POST" action="{{ route('master-data.amenities.destroy', $am) }}" class="d-inline" onsubmit="return confirm('Delete amenity?');">
                                            @csrf @method('DELETE')
                                            <button class="btn btn-sm py-0 btn-outline-danger">Del</button>
                                        </form>
                                    </td>
                                </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>

                @foreach($amenities as $am)
                <div class="modal fade" id="editAm{{ $am->id }}" tabindex="-1">
                    <div class="modal-dialog modal-dialog-centered">
                        <form method="POST" action="{{ route('master-data.amenities.update', $am) }}" class="modal-content">
                            @csrf @method('PUT')
                            <div class="modal-header"><h6 class="modal-title">Edit Amenity</h6><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
                            <div class="modal-body">
                                <div class="mb-2"><label class="form-label small">Name *</label><input name="name" value="{{ $am->name }}" class="form-control form-control-sm" required></div>
                                <div class="mb-2"><label class="form-label small">Bootstrap Icon</label><input name="icon" value="{{ $am->icon }}" class="form-control form-control-sm"></div>
                                <input type="hidden" name="is_active" value="0">
                                <div class="form-check"><input class="form-check-input" type="checkbox" name="is_active" value="1" @checked($am->is_active)><label class="form-check-label small">Active</label></div>
                            </div>
                            <div class="modal-footer">
                                <button type="button" class="btn btn-light btn-sm" data-bs-dismiss="modal">Cancel</button>
                                <button class="btn btn-primary btn-sm">Save</button>
                            </div>
                        </form>
                    </div>
                </div>
                @endforeach
            </div>
        </div>
    </div>
</div>
@endsection
