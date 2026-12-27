@extends('layouts.app')
@section('title', 'Settings')
@section('page_title', 'Hotel & Application Settings')

@section('content')
<div class="card border-0 shadow-sm">
    <div class="card-body">
        @php
            $inactiveSettingMasterData = collect([
                'Country' => $hotel->country,
                'State' => $hotel->state,
                'City' => $hotel->city,
                'Currency' => $setting->currency,
            ])->filter(fn ($item) => $item && ! $item->is_active);
        @endphp
        @if($inactiveSettingMasterData->isNotEmpty())
            <div class="alert alert-warning small">
                <strong>Inactive master data in use:</strong>
                {{ $inactiveSettingMasterData->map(fn ($item, $label) => $label.': '.($item->name ?? $item->code))->implode(', ') }}.
                Existing inactive selections are preserved on save unless you explicitly clear them or choose a different active value.
            </div>
        @endif
        <form method="POST" action="{{ route('settings.update') }}" enctype="multipart/form-data">
            @csrf @method('PUT')
            <div class="row g-3">
                <div class="col-md-6"><label class="form-label small fw-semibold">Hotel Name *</label><input name="name" value="{{ old('name', $hotel->name) }}" class="form-control" required></div>
                <div class="col-md-3"><label class="form-label small fw-semibold">Email</label><input type="email" name="email" value="{{ old('email', $hotel->email) }}" class="form-control"></div>
                <div class="col-md-3"><label class="form-label small fw-semibold">Phone</label><input name="phone" value="{{ old('phone', $hotel->phone) }}" class="form-control"></div>

                <div class="col-md-4">
                    <label class="form-label small fw-semibold">Country</label>
                    <select name="country_id" class="form-select">
                        <option value="">Select Country...</option>
                        @foreach($countries as $c)<option value="{{ $c->id }}" @selected(old('country_id', $hotel->country_id) == $c->id)>{{ $c->name }}@if(! $c->is_active) (Inactive)@endif</option>@endforeach
                    </select>
                    @if($hotel->country && ! $hotel->country->is_active)
                    <div class="form-check mt-1">
                        <input class="form-check-input" type="checkbox" name="clear_inactive_country" value="1" id="clearInactiveCountry" @checked(old('clear_inactive_country'))>
                        <label class="form-check-label small text-danger" for="clearInactiveCountry">Clear inactive Country selection</label>
                    </div>
                    @endif
                </div>
                <div class="col-md-4">
                    <label class="form-label small fw-semibold">State</label>
                    <select name="state_id" class="form-select">
                        <option value="">Select State...</option>
                        @foreach($states as $s)<option value="{{ $s->id }}" @selected(old('state_id', $hotel->state_id) == $s->id)>{{ $s->name }}@if(! $s->is_active) (Inactive)@endif</option>@endforeach
                    </select>
                    @if($hotel->state && ! $hotel->state->is_active)
                    <div class="form-check mt-1">
                        <input class="form-check-input" type="checkbox" name="clear_inactive_state" value="1" id="clearInactiveState" @checked(old('clear_inactive_state'))>
                        <label class="form-check-label small text-danger" for="clearInactiveState">Clear inactive State selection</label>
                    </div>
                    @endif
                </div>
                <div class="col-md-4">
                    <label class="form-label small fw-semibold">City</label>
                    <select name="city_id" class="form-select">
                        <option value="">Select City...</option>
                        @foreach($cities as $ct)<option value="{{ $ct->id }}" @selected(old('city_id', $hotel->city_id) == $ct->id)>{{ $ct->name }}@if(! $ct->is_active) (Inactive)@endif</option>@endforeach
                    </select>
                    @if($hotel->city && ! $hotel->city->is_active)
                    <div class="form-check mt-1">
                        <input class="form-check-input" type="checkbox" name="clear_inactive_city" value="1" id="clearInactiveCity" @checked(old('clear_inactive_city'))>
                        <label class="form-check-label small text-danger" for="clearInactiveCity">Clear inactive City selection</label>
                    </div>
                    @endif
                </div>

                <div class="col-md-4"><label class="form-label small fw-semibold">GSTIN</label><input name="gstin" value="{{ old('gstin', $hotel->gstin) }}" class="form-control"></div>
                <div class="col-md-4">
                    <label class="form-label small fw-semibold">Default Currency *</label>
                    <select name="currency_id" class="form-select" required>
                        @foreach($currencies as $cur)
                            <option value="{{ $cur->id }}" @selected(old('currency_id', $setting->currency_id) == $cur->id)>{{ $cur->code }} ({{ $cur->symbol }})@if(! $cur->is_active) (Inactive)@endif</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-4">
                    <label class="form-label small fw-semibold">Hotel Logo</label>
                    <input type="file" name="logo" accept="image/*" class="form-control">
                    @if($hotel->logo_path)
                    <div class="d-flex align-items-center gap-2 mt-2">
                        <img src="{{ asset('storage/'.$hotel->logo_path) }}" alt="Hotel Logo" height="36" class="rounded border">
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" name="remove_logo" value="1" id="removeLogo">
                            <label class="form-check-label small text-danger" for="removeLogo">Remove Logo</label>
                        </div>
                    </div>
                    @endif
                </div>

                <div class="col-md-3"><label class="form-label small fw-semibold">Booking Prefix</label><input name="booking_prefix" value="{{ $setting->booking_prefix }}" class="form-control" required></div>
                <div class="col-md-3"><label class="form-label small fw-semibold">Invoice Prefix</label><input name="invoice_prefix" value="{{ $setting->invoice_prefix }}" class="form-control" required></div>
                <div class="col-md-3"><label class="form-label small fw-semibold">Receipt Prefix</label><input name="receipt_prefix" value="{{ $setting->receipt_prefix }}" class="form-control" required></div>
                <div class="col-md-3">
                    <label class="form-label small fw-semibold">Default GST Mode</label>
                    <select name="default_gst_mode" class="form-select">
                        <option value="intra_state" @selected($setting->default_gst_mode === 'intra_state')>Intra-State</option>
                        <option value="inter_state" @selected($setting->default_gst_mode === 'inter_state')>Inter-State</option>
                        <option value="none" @selected($setting->default_gst_mode === 'none')>None</option>
                    </select>
                </div>
                <div class="col-md-3"><label class="form-label small fw-semibold">Date Format</label><input name="date_format" value="{{ $setting->date_format }}" class="form-control" required></div>
                <div class="col-md-3"><label class="form-label small fw-semibold">Time Format</label><input name="time_format" value="{{ $setting->time_format }}" class="form-control" required></div>
                <div class="col-md-3"><label class="form-label small fw-semibold">Check-In Time</label><input name="check_in_time" value="{{ $setting->check_in_time }}" class="form-control" required></div>
                <div class="col-md-3"><label class="form-label small fw-semibold">Check-Out Time</label><input name="check_out_time" value="{{ $setting->check_out_time }}" class="form-control" required></div>
                <div class="col-12"><label class="form-label small fw-semibold">Hotel Address</label><textarea name="address" rows="2" class="form-control">{{ $hotel->address }}</textarea></div>
                <div class="col-md-6"><label class="form-label small fw-semibold">Invoice Footer</label><input name="invoice_footer" value="{{ $setting->invoice_footer }}" class="form-control"></div>
                <div class="col-md-6"><label class="form-label small fw-semibold">Receipt Footer</label><input name="receipt_footer" value="{{ $setting->receipt_footer }}" class="form-control"></div>
                <div class="col-12">
                    <div class="form-check">
                        <input class="form-check-input" type="checkbox" name="tax_enabled" value="1" id="taxEnabled" @checked($setting->tax_enabled)>
                        <label class="form-check-label" for="taxEnabled">Enable GST / Tax Calculation</label>
                    </div>
                </div>
                <div class="col-12"><button class="btn btn-primary">Save Settings</button></div>
            </div>
        </form>
    </div>
</div>
@endsection
