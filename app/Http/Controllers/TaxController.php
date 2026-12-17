<?php

namespace App\Http\Controllers;

use App\Models\HotelSetting;
use App\Models\Tax;
use App\Services\ActivityLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class TaxController extends Controller
{
    public function index(): View
    {
        $taxes = Tax::orderBy('tax_type')->orderBy('name')->get();
        $setting = HotelSetting::first();

        return view('taxes.index', compact('taxes', 'setting'));
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'code' => ['required', 'string', 'max:40', 'unique:taxes,code'],
            'tax_type' => ['required', 'in:cgst,sgst,igst,other'],
            'rate' => ['required', 'numeric', 'min:0', 'max:100'],
            'description' => ['nullable', 'string', 'max:255'],
        ]);
        $data['code'] = strtoupper($data['code']);
        $data['is_active'] = $request->boolean('is_active', true);
        $tax = Tax::create($data);

        ActivityLogger::log('tax.created', "Created tax {$tax->name} ({$tax->rate}%)", $tax);

        return back()->with('success', 'Tax configuration created.');
    }

    public function update(Request $request, Tax $tax): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'code' => ['required', 'string', 'max:40', Rule::unique('taxes', 'code')->ignore($tax->id)],
            'tax_type' => ['required', 'in:cgst,sgst,igst,other'],
            'rate' => ['required', 'numeric', 'min:0', 'max:100'],
            'description' => ['nullable', 'string', 'max:255'],
            'is_active' => ['nullable', 'boolean'],
        ]);
        $data['code'] = strtoupper($data['code']);
        $data['is_active'] = $request->boolean('is_active', true);
        $tax->update($data);

        ActivityLogger::log('tax.updated', "Updated tax {$tax->name} ({$tax->rate}%)", $tax);

        return back()->with('success', "Tax {$tax->name} updated.");
    }

    public function destroy(Tax $tax): RedirectResponse
    {
        $name = $tax->name;
        $tax->delete();
        ActivityLogger::log('tax.deleted', "Archived tax {$name}");

        return back()->with('success', "Tax {$name} deleted.");
    }

    public function toggle(Tax $tax): RedirectResponse
    {
        $tax->update(['is_active' => ! $tax->is_active]);
        ActivityLogger::log('tax.toggled', "Toggled tax {$tax->name}", $tax);

        return back()->with('success', "Tax {$tax->name} status updated.");
    }

    public function toggleGlobal(): RedirectResponse
    {
        $setting = HotelSetting::firstOrFail();
        $setting->update(['tax_enabled' => ! $setting->tax_enabled]);
        ActivityLogger::log('tax.global_toggled', 'Toggled global tax calculation');

        return back()->with('success', 'Global tax setting updated.');
    }
}
