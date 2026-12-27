<?php

namespace App\Http\Requests;

use App\Models\Customer;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreCustomerRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $customer = $this->route('customer');
        $customer = $customer instanceof Customer ? $customer : null;

        return [
            'full_name' => ['required', 'string', 'max:160'],
            'phone' => ['required', 'string', 'max:30'],
            'email' => ['nullable', 'email', 'max:160'],
            'address' => ['nullable', 'string', 'max:1000'],
            'country_id' => $this->masterDataRule('countries', 'country_id', $customer && $customer->country_id !== null ? (int) $customer->country_id : null),
            'state_id' => $this->masterDataRule('states', 'state_id', $customer && $customer->state_id !== null ? (int) $customer->state_id : null),
            'city_id' => $this->masterDataRule('cities', 'city_id', $customer && $customer->city_id !== null ? (int) $customer->city_id : null),
            'id_proof_type' => ['nullable', 'string', 'max:60'],
            'id_proof_number' => ['nullable', 'string', 'max:100'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ];
    }

    protected function masterDataRule(string $table, string $field, ?int $currentId): array
    {
        $rule = Rule::exists($table, 'id');
        $incoming = $this->input($field);
        $isCurrentReference = $currentId !== null
            && is_scalar($incoming)
            && $incoming !== ''
            && (int) $incoming === $currentId;

        if (! $isCurrentReference) {
            $rule->where('is_active', true);
        }

        return ['nullable', 'integer', $rule];
    }
}
