<?php

namespace App\Http\Controllers;

use App\Models\City;
use App\Models\Country;
use App\Models\Currency;
use App\Models\Customer;
use App\Models\Hotel;
use App\Models\HotelSetting;
use App\Models\PaymentMethod;
use App\Models\RoomAmenity;
use App\Models\State;
use App\Services\ActivityLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class MasterDataController extends Controller
{
    public function index(): View
    {
        return view('master-data.index', [
            'countries' => Country::withCount('states')->orderBy('name')->get(),
            'states' => State::with('country')->withCount('cities')->orderBy('name')->get(),
            'cities' => City::with('state.country')->orderBy('name')->get(),
            'currencies' => Currency::orderByDesc('is_default')->orderBy('code')->get(),
            'paymentMethods' => PaymentMethod::orderBy('name')->get(),
            'amenities' => RoomAmenity::orderBy('name')->get(),
        ]);
    }

    public function storeCountry(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'iso_code' => ['required', 'string', 'max:10', 'unique:countries,iso_code'],
            'phone_code' => ['nullable', 'string', 'max:15'],
        ]);
        $data['iso_code'] = strtoupper($data['iso_code']);
        $country = Country::create($data);
        ActivityLogger::log('master.country.created', "Created country {$country->name}", $country);

        return back()->with('success', 'Country added.');
    }

    public function updateCountry(Request $request, Country $country): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'iso_code' => ['required', 'string', 'max:10', Rule::unique('countries', 'iso_code')->ignore($country->id)],
            'phone_code' => ['nullable', 'string', 'max:15'],
            'is_active' => ['nullable', 'boolean'],
        ]);
        $data['iso_code'] = strtoupper($data['iso_code']);
        $data['is_active'] = $request->boolean('is_active', true);
        $country->update($data);

        return back()->with('success', "Country {$country->name} updated.");
    }

    public function destroyCountry(Country $country): RedirectResponse
    {
        if ($country->states()->exists()
            || Customer::where('country_id', $country->id)->exists()
            || Hotel::where('country_id', $country->id)->exists()) {
            return back()->withErrors(['error' => 'Cannot delete country that is in use by states, customers or hotel settings.']);
        }
        $country->delete();

        return back()->with('success', 'Country deleted.');
    }

    public function storeState(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'country_id' => ['required', 'integer', 'exists:countries,id'],
            'name' => ['required', 'string', 'max:120'],
            'code' => ['nullable', 'string', 'max:20'],
        ]);
        State::create($data);

        return back()->with('success', 'State added.');
    }

    public function updateState(Request $request, State $state): RedirectResponse
    {
        $data = $request->validate([
            'country_id' => ['required', 'integer', 'exists:countries,id'],
            'name' => ['required', 'string', 'max:120'],
            'code' => ['nullable', 'string', 'max:20'],
            'is_active' => ['nullable', 'boolean'],
        ]);
        $data['is_active'] = $request->boolean('is_active', true);
        $state->update($data);

        return back()->with('success', "State {$state->name} updated.");
    }

    public function destroyState(State $state): RedirectResponse
    {
        if ($state->cities()->exists()
            || Customer::where('state_id', $state->id)->exists()
            || Hotel::where('state_id', $state->id)->exists()) {
            return back()->withErrors(['error' => 'Cannot delete state that is in use by cities, customers or hotel settings.']);
        }
        $state->delete();

        return back()->with('success', 'State deleted.');
    }

    public function storeCity(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'state_id' => ['required', 'integer', 'exists:states,id'],
            'name' => ['required', 'string', 'max:120'],
        ]);
        City::create($data);

        return back()->with('success', 'City added.');
    }

    public function updateCity(Request $request, City $city): RedirectResponse
    {
        $data = $request->validate([
            'state_id' => ['required', 'integer', 'exists:states,id'],
            'name' => ['required', 'string', 'max:120'],
            'is_active' => ['nullable', 'boolean'],
        ]);
        $data['is_active'] = $request->boolean('is_active', true);
        $city->update($data);

        return back()->with('success', "City {$city->name} updated.");
    }

    public function destroyCity(City $city): RedirectResponse
    {
        if (Customer::where('city_id', $city->id)->exists() || Hotel::where('city_id', $city->id)->exists()) {
            return back()->withErrors(['error' => 'Cannot delete city assigned to customers or hotel settings.']);
        }
        $city->delete();

        return back()->with('success', 'City deleted.');
    }

    public function storeCurrency(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'code' => ['required', 'string', 'max:10', 'unique:currencies,code'],
            'name' => ['required', 'string', 'max:80'],
            'symbol' => ['required', 'string', 'max:10'],
            'exchange_rate' => ['required', 'numeric', 'min:0.0001'],
            'is_default' => ['nullable', 'boolean'],
        ]);

        $data['code'] = strtoupper($data['code']);
        $isDefault = $request->boolean('is_default');

        DB::transaction(function () use ($data, $isDefault) {
            if ($isDefault) {
                Currency::query()->update(['is_default' => false]);
            }
            $data['is_default'] = $isDefault;
            Currency::create($data);
        });

        return back()->with('success', 'Currency added.');
    }

    public function updateCurrency(Request $request, Currency $currency): RedirectResponse
    {
        $data = $request->validate([
            'code' => ['required', 'string', 'max:10', Rule::unique('currencies', 'code')->ignore($currency->id)],
            'name' => ['required', 'string', 'max:80'],
            'symbol' => ['required', 'string', 'max:10'],
            'exchange_rate' => ['required', 'numeric', 'min:0.0001'],
            'is_default' => ['nullable', 'boolean'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $data['code'] = strtoupper($data['code']);
        $isDefault = $request->boolean('is_default');

        DB::transaction(function () use ($currency, $data, $isDefault, $request) {
            if ($isDefault) {
                Currency::where('id', '!=', $currency->id)->update(['is_default' => false]);
            }
            $currency->update([
                'code' => $data['code'],
                'name' => $data['name'],
                'symbol' => $data['symbol'],
                'exchange_rate' => $data['exchange_rate'],
                'is_default' => $isDefault || $currency->is_default,
                'is_active' => $request->boolean('is_active', true),
            ]);
        });

        return back()->with('success', "Currency {$currency->code} updated.");
    }

    public function destroyCurrency(Currency $currency): RedirectResponse
    {
        if ($currency->is_default) {
            return back()->withErrors(['error' => 'Cannot delete the default currency.']);
        }
        if (HotelSetting::where('currency_id', $currency->id)->exists()) {
            return back()->withErrors(['error' => 'Cannot delete a currency that is in use in hotel settings.']);
        }
        $currency->delete();

        return back()->with('success', 'Currency deleted.');
    }

    public function storePaymentMethod(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:80'],
            'code' => ['required', 'string', 'max:40', 'unique:payment_methods,code'],
        ]);
        PaymentMethod::create($data);

        return back()->with('success', 'Payment method added.');
    }

    public function updatePaymentMethod(Request $request, PaymentMethod $paymentMethod): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:80'],
            'code' => ['required', 'string', 'max:40', Rule::unique('payment_methods', 'code')->ignore($paymentMethod->id)],
            'is_active' => ['nullable', 'boolean'],
        ]);
        $data['is_active'] = $request->boolean('is_active', true);
        $paymentMethod->update($data);

        return back()->with('success', 'Payment method updated.');
    }

    public function destroyPaymentMethod(PaymentMethod $paymentMethod): RedirectResponse
    {
        if ($paymentMethod->payments()->exists()) {
            return back()->withErrors(['error' => 'Cannot delete a payment method with recorded transactions.']);
        }
        $paymentMethod->delete();

        return back()->with('success', 'Payment method deleted.');
    }

    public function storeAmenity(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100', 'unique:room_amenities,name'],
            'icon' => ['nullable', 'string', 'max:60'],
        ]);
        RoomAmenity::create($data);

        return back()->with('success', 'Room amenity added.');
    }

    public function updateAmenity(Request $request, RoomAmenity $amenity): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100', Rule::unique('room_amenities', 'name')->ignore($amenity->id)],
            'icon' => ['nullable', 'string', 'max:60'],
            'is_active' => ['nullable', 'boolean'],
        ]);
        $data['is_active'] = $request->boolean('is_active', true);
        $amenity->update($data);

        return back()->with('success', 'Room amenity updated.');
    }

    public function destroyAmenity(RoomAmenity $amenity): RedirectResponse
    {
        if ($amenity->rooms()->exists()) {
            return back()->withErrors(['error' => 'Cannot delete an amenity that is assigned to rooms.']);
        }
        $amenity->delete();

        return back()->with('success', 'Room amenity deleted.');
    }
}
