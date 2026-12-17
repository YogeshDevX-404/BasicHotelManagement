<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreBookingRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'customer_id' => ['required', 'integer', 'exists:customers,id'],
            'room_ids' => ['required', 'array', 'min:1'],
            'room_ids.*' => ['required', 'integer', 'exists:rooms,id'],
            'check_in_date' => ['required', 'date'],
            'check_out_date' => ['required', 'date', 'after:check_in_date'],
            'adults' => ['required', 'integer', 'min:1', 'max:20'],
            'children' => ['nullable', 'integer', 'min:0', 'max:20'],
            'discount_amount' => ['nullable', 'numeric', 'min:0'],
            'gst_type' => ['required', 'in:intra_state,inter_state,none'],
            'status' => ['nullable', 'in:pending,confirmed'],
            'advance_amount' => ['nullable', 'numeric', 'min:0'],
            'payment_method_id' => [
                'nullable',
                Rule::requiredIf(fn () => (float) $this->input('advance_amount', 0) > 0),
                'integer',
                'exists:payment_methods,id',
            ],
            'reference_number' => ['nullable', 'string', 'max:100'],
            'special_requests' => ['nullable', 'string', 'max:1000'],
            'guests' => ['nullable', 'array'],
            'guests.*.name' => ['nullable', 'string', 'max:160'],
            'guests.*.age' => ['nullable', 'integer', 'min:0', 'max:120'],
            'guests.*.id_proof_type' => ['nullable', 'string', 'max:60'],
            'guests.*.id_proof_number' => ['nullable', 'string', 'max:100'],
        ];
    }
}
