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
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class CustomerController extends Controller
{
    public function index(Request $request): View
    {
        $archived = $request->boolean('archived');
        $query = Customer::with(['country', 'state', 'city'])->withCount('bookings')->latest();

        if ($archived) {
            $query->onlyTrashed();
        }

        if ($request->filled('search')) {
            $term = '%'.$request->string('search').'%';
            $query->where(fn ($q) => $q->whereLike('full_name', $term)
                ->orWhereLike('phone', $term)
                ->orWhereLike('email', $term)
                ->orWhereLike('id_proof_number', $term));
        }

        $customers = $query->paginate(15)->withQueryString();

        return view('customers.index', compact('customers', 'archived'));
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
        $customer->loadMissing(['country', 'state', 'city']);

        $countries = Country::where('is_active', true)->orderBy('name')->get();
        $states = State::where('is_active', true)->orderBy('name')->get();
        $cities = City::where('is_active', true)->orderBy('name')->get();

        if ($customer->country && ! $customer->country->is_active && ! $countries->contains('id', $customer->country->id)) {
            $countries->push($customer->country);
        }
        if ($customer->state && ! $customer->state->is_active && ! $states->contains('id', $customer->state->id)) {
            $states->push($customer->state);
        }
        if ($customer->city && ! $customer->city->is_active && ! $cities->contains('id', $customer->city->id)) {
            $cities->push($customer->city);
        }

        return view('customers.edit', compact('customer', 'countries', 'states', 'cities'));
    }

    public function update(StoreCustomerRequest $request, Customer $customer): RedirectResponse
    {
        $data = $this->preserveInactiveCustomerReferences($request, $customer, $request->validated());
        $customer->update($data);
        ActivityLogger::log('customer.updated', "Updated customer {$customer->full_name}", $customer);

        return redirect()->route('customers.show', $customer)->with('success', 'Customer updated successfully.');
    }

    protected function preserveInactiveCustomerReferences(StoreCustomerRequest $request, Customer $customer, array $data): array
    {
        $customer->loadMissing(['country', 'state', 'city']);

        $references = [
            'country_id' => [$customer->country, 'clear_inactive_country'],
            'state_id' => [$customer->state, 'clear_inactive_state'],
            'city_id' => [$customer->city, 'clear_inactive_city'],
        ];

        foreach ($references as $field => [$current, $clearFlag]) {
            if (! $current || $current->is_active) {
                continue;
            }

            if ($request->boolean($clearFlag)) {
                $data[$field] = null;
                continue;
            }

            if (! array_key_exists($field, $data) || $data[$field] === null) {
                $data[$field] = $current->id;
            }
        }

        return $data;
    }

    public function destroy(Customer $customer): RedirectResponse
    {
        $blocked = DB::transaction(function () use ($customer): bool {
            $locked = Customer::whereKey($customer->id)->lockForUpdate()->first();

            if (! $locked) {
                return true;
            }

            if ($locked->bookings()->whereIn('status', ['pending', 'confirmed', 'checked_in'])->exists()) {
                return true;
            }

            $locked->delete();

            return false;
        });

        if ($blocked) {
            return back()->withErrors([
                'error' => 'Cannot archive a customer with pending, confirmed or checked-in bookings. Cancel or complete those bookings first.',
            ]);
        }

        return redirect()->route('customers.index')->with('success', 'Customer archived.');
    }

    public function restore(string $customer): RedirectResponse
    {
        $customer = Customer::withTrashed()->findOrFail((int) $customer);

        if (! $customer->trashed()) {
            return redirect()->route('customers.show', $customer)
                ->with('success', "Customer {$customer->full_name} is already active.");
        }

        $customer->restore();

        return redirect()->route('customers.show', $customer)
            ->with('success', "Customer {$customer->full_name} restored successfully.");
    }
}
