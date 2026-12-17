@extends('layouts.app')
@section('title', isset($customer) ? 'Edit Customer' : 'New Customer')
@section('page_title', isset($customer) ? 'Edit ' . $customer->full_name : 'Register Customer')

@section('content')
<div class="card border-0 shadow-sm">
    <div class="card-body">
        <form method="POST" action="{{ isset($customer) ? route('customers.update', $customer) : route('customers.store') }}">
            @csrf
            @if(isset($customer)) @method('PUT') @endif
            <div class="row g-3">
                <div class="col-md-4"><label class="form-label small fw-semibold">Full Name *</label><input name="full_name" value="{{ old('full_name', $customer->full_name ?? '') }}" class="form-control" required></div>
                <div class="col-md-4"><label class="form-label small fw-semibold">Phone *</label><input name="phone" value="{{ old('phone', $customer->phone ?? '') }}" class="form-control" required></div>
                <div class="col-md-4"><label class="form-label small fw-semibold">Email</label><input type="email" name="email" value="{{ old('email', $customer->email ?? '') }}" class="form-control"></div>
                <div class="col-md-4">
                    <label class="form-label small fw-semibold">Country</label>
                    <select name="country_id" class="form-select">
                        <option value="">Select...</option>
                        @foreach($countries as $country)
                            <option value="{{ $country->id }}" @selected(old('country_id', $customer->country_id ?? '') == $country->id)>{{ $country->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-4">
                    <label class="form-label small fw-semibold">State</label>
                    <select name="state_id" class="form-select">
                        <option value="">Select...</option>
                        @foreach($states as $state)
                            <option value="{{ $state->id }}" @selected(old('state_id', $customer->state_id ?? '') == $state->id)>{{ $state->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-4">
                    <label class="form-label small fw-semibold">City</label>
                    <select name="city_id" class="form-select">
                        <option value="">Select...</option>
                        @foreach($cities as $city)
                            <option value="{{ $city->id }}" @selected(old('city_id', $customer->city_id ?? '') == $city->id)>{{ $city->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-4"><label class="form-label small fw-semibold">ID Proof Type</label><input name="id_proof_type" value="{{ old('id_proof_type', $customer->id_proof_type ?? '') }}" placeholder="Passport, Aadhaar, Driving License" class="form-control"></div>
                <div class="col-md-4"><label class="form-label small fw-semibold">ID Proof Number</label><input name="id_proof_number" value="{{ old('id_proof_number', $customer->id_proof_number ?? '') }}" class="form-control"></div>
                <div class="col-12"><label class="form-label small fw-semibold">Address</label><textarea name="address" rows="2" class="form-control">{{ old('address', $customer->address ?? '') }}</textarea></div>
                <div class="col-12"><button class="btn btn-primary">Save Customer</button> <a href="{{ route('customers.index') }}" class="btn btn-light">Cancel</a></div>
            </div>
        </form>
    </div>
</div>
@endsection
