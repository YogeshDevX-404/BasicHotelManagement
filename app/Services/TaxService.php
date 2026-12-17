<?php

namespace App\Services;

use App\Models\HotelSetting;
use App\Models\Tax;
use Illuminate\Support\Collection;

class TaxService
{
    public function calculateForAmount(float $taxableAmount, string $gstType = 'intra_state'): array
    {
        $setting = HotelSetting::first();
        if (($setting && ! $setting->tax_enabled) || $gstType === 'none' || $taxableAmount <= 0) {
            return [
                'taxable_amount' => round($taxableAmount, 2),
                'total_tax' => 0.00,
                'lines' => [],
            ];
        }

        $taxes = $this->resolveApplicableTaxes($gstType);
        $lines = [];
        $totalTax = 0.00;

        foreach ($taxes as $tax) {
            $amount = round(($taxableAmount * (float) $tax->rate) / 100, 2);
            $totalTax += $amount;
            $lines[] = [
                'tax_id' => $tax->id,
                'tax_name' => $tax->name,
                'tax_type' => $tax->tax_type,
                'rate' => (float) $tax->rate,
                'taxable_amount' => round($taxableAmount, 2),
                'tax_amount' => $amount,
            ];
        }

        return [
            'taxable_amount' => round($taxableAmount, 2),
            'total_tax' => round($totalTax, 2),
            'lines' => $lines,
        ];
    }

    protected function resolveApplicableTaxes(string $gstType): Collection
    {
        if ($gstType === 'inter_state') {
            return Tax::active()->where('tax_type', 'igst')->get();
        }

        return Tax::active()->whereIn('tax_type', ['cgst', 'sgst', 'other'])->get();
    }
}
