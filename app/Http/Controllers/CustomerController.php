<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreCustomerRequest;
use App\Models\City;
use App\Models\Country;
use App\Models\Customer;
use App\Models\State;
use App\Services\ActivityLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CustomerController extends Controller
{
    public function index(Request $request): View
    {
        $query = Customer::with(['country', 'state', 'city'])->withCount('bookings')->latest();

        if ($request->filled('search')) {
            $term = '%'.$request->string('search').'%';
            $query->where(fn ($q) => $q->whereLike('full_name', $term)
                ->orWhereLike('phone', $term)
                ->orWhereLike('email', $term)
                ->orWhereLike('id_proof_number', $term));
        }

        $customers = $query->paginate(15)->withQueryString();

        return view('customers.index', compact('customers'));
    }

    public function create(): View
    {
        $countries = Country::where('is_active', true)->orderBy('name')->get();
        $states = State::where('is_active', true)->orderBy('name')->get();
        $cities = City::where('is_active', true)->orderBy('name')->get();

        return view('customers.create', compact('countries', 'states', 'cities'));
    }

    public function store(StoreCustomerRequest $request): RedirectResponse
    {
        $customer = Customer::create($request->validated());
        ActivityLogger::log('customer.created', "Registered customer {$customer->full_name}", $customer);

        return redirect()->route('customers.show', $customer)->with('success', 'Customer registered successfully.');
    }

    public function show(Customer $customer): View
    {
        $customer->load([
            'country',
            'state',
            'city',
            'bookings' => fn ($q) => $q->with('bookingRooms.room')->latest(),
            'payments' => fn ($q) => $q->with(['paymentMethod', 'booking'])->latest('paid_at'),
        ]);

        return view('customers.show', compact('customer'));
    }

    public function edit(Customer $customer): View
    {
        $countries = Country::where('is_active', true)->orderBy('name')->get();
        $states = State::where('is_active', true)->orderBy('name')->get();
        $cities = City::where('is_active', true)->orderBy('name')->get();

        return view('customers.edit', compact('customer', 'countries', 'states', 'cities'));
    }

    public function update(StoreCustomerRequest $request, Customer $customer): RedirectResponse
    {
        $customer->update($request->validated());
        ActivityLogger::log('customer.updated', "Updated customer {$customer->full_name}", $customer);

        return redirect()->route('customers.show', $customer)->with('success', 'Customer updated successfully.');
    }

    public function destroy(Customer $customer): RedirectResponse
    {
        if ($customer->bookings()->whereIn('status', ['confirmed', 'checked_in'])->exists()) {
            return back()->withErrors(['error' => 'Cannot delete customer with active bookings.']);
        }

        $customer->delete();

        return redirect()->route('customers.index')->with('success', 'Customer archived.');
    }
}
