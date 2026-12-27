<?php

namespace App\Http\Controllers;

use App\Models\City;
use App\Models\Country;
use App\Models\Currency;
use App\Models\Hotel;
use App\Models\HotelSetting;
use App\Models\State;
use App\Services\ActivityLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class SettingController extends Controller
{
    public function index(): View
    {
        $hotel = Hotel::with(['country', 'state', 'city'])->firstOrFail();
        $setting = HotelSetting::with('currency')->firstOrFail();
        $currencies = Currency::where('is_active', true)->orderBy('code')->get();
        $countries = Country::where('is_active', true)->orderBy('name')->get();
        $states = State::where('is_active', true)->orderBy('name')->get();
        $cities = City::where('is_active', true)->orderBy('name')->get();

        if ($hotel->country && ! $hotel->country->is_active && ! $countries->contains('id', $hotel->country->id)) {
            $countries->push($hotel->country);
        }
        if ($hotel->state && ! $hotel->state->is_active && ! $states->contains('id', $hotel->state->id)) {
            $states->push($hotel->state);
        }
        if ($hotel->city && ! $hotel->city->is_active && ! $cities->contains('id', $hotel->city->id)) {
            $cities->push($hotel->city);
        }
        if ($setting->currency && ! $setting->currency->is_active && ! $currencies->contains('id', $setting->currency->id)) {
            $currencies->push($setting->currency);
        }

        return view('settings.index', compact('hotel', 'setting', 'currencies', 'countries', 'states', 'cities'));
    }

    public function update(Request $request): RedirectResponse
    {
        $hotel = Hotel::with(['country', 'state', 'city'])->firstOrFail();
        $setting = HotelSetting::with('currency')->firstOrFail();

        $data = $request->validate([
            'name' => ['required', 'string', 'max:160'],
            'email' => ['nullable', 'email', 'max:160'],
            'phone' => ['nullable', 'string', 'max:40'],
            'address' => ['nullable', 'string', 'max:500'],
            'country_id' => ['nullable', 'integer', $this->activeOrCurrentExists('countries', $hotel->country_id, $request->input('country_id'))],
            'state_id' => ['nullable', 'integer', $this->activeOrCurrentExists('states', $hotel->state_id, $request->input('state_id'))],
            'city_id' => ['nullable', 'integer', $this->activeOrCurrentExists('cities', $hotel->city_id, $request->input('city_id'))],
            'gstin' => ['nullable', 'string', 'max:30'],
            'logo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'remove_logo' => ['nullable', 'boolean'],
            'currency_id' => ['required', 'integer', $this->activeOrCurrentExists('currencies', $setting->currency_id, $request->input('currency_id'))],
            'date_format' => ['required', 'string', 'max:30'],
            'time_format' => ['required', 'string', 'max:30'],
            'invoice_prefix' => ['required', 'string', 'max:20'],
            'receipt_prefix' => ['required', 'string', 'max:20'],
            'booking_prefix' => ['required', 'string', 'max:20'],
            'tax_enabled' => ['nullable', 'boolean'],
            'default_gst_mode' => ['required', 'in:intra_state,inter_state,none'],
            'check_in_time' => ['required', 'string', 'max:10'],
            'check_out_time' => ['required', 'string', 'max:10'],
            'invoice_footer' => ['nullable', 'string', 'max:500'],
            'receipt_footer' => ['nullable', 'string', 'max:500'],
        ]);

        $data = $this->preserveInactiveHotelReferences($request, $hotel, $data);

        $logoPath = $hotel->logo_path;
        if ($request->boolean('remove_logo') && $logoPath) {
            Storage::disk('public')->delete($logoPath);
            $logoPath = null;
        }
        if ($request->hasFile('logo')) {
            if ($logoPath) {
                Storage::disk('public')->delete($logoPath);
            }
            $logoPath = $request->file('logo')->store('logos', 'public');
        }

        $hotel->update([
            'name' => $data['name'],
            'email' => $data['email'] ?? null,
            'phone' => $data['phone'] ?? null,
            'address' => $data['address'] ?? null,
            'country_id' => $data['country_id'] ?? null,
            'state_id' => $data['state_id'] ?? null,
            'city_id' => $data['city_id'] ?? null,
            'gstin' => $data['gstin'] ?? null,
            'logo_path' => $logoPath,
        ]);

        $setting->update([
            'currency_id' => $data['currency_id'],
            'date_format' => $data['date_format'],
            'time_format' => $data['time_format'],
            'invoice_prefix' => $data['invoice_prefix'],
            'receipt_prefix' => $data['receipt_prefix'],
            'booking_prefix' => $data['booking_prefix'],
            'tax_enabled' => $request->boolean('tax_enabled'),
            'default_gst_mode' => $data['default_gst_mode'],
            'check_in_time' => $data['check_in_time'],
            'check_out_time' => $data['check_out_time'],
            'invoice_footer' => $data['invoice_footer'] ?? null,
            'receipt_footer' => $data['receipt_footer'] ?? null,
        ]);

        ActivityLogger::log('settings.updated', 'Updated hotel and application settings', $hotel);

        return back()->with('success', 'Application settings saved.');
    }

    protected function activeOrCurrentExists(string $table, mixed $currentId, mixed $incoming): \Illuminate\Validation\Rules\Exists
    {
        $rule = Rule::exists($table, 'id');
        $currentId = $currentId !== null ? (int) $currentId : null;
        $isCurrentReference = $currentId !== null
            && is_scalar($incoming)
            && $incoming !== ''
            && (int) $incoming === $currentId;

        if (! $isCurrentReference) {
            $rule->where('is_active', true);
        }

        return $rule;
    }

    protected function preserveInactiveHotelReferences(Request $request, Hotel $hotel, array $data): array
    {
        $hotel->loadMissing(['country', 'state', 'city']);

        $references = [
            'country_id' => [$hotel->country, 'clear_inactive_country'],
            'state_id' => [$hotel->state, 'clear_inactive_state'],
            'city_id' => [$hotel->city, 'clear_inactive_city'],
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
}
