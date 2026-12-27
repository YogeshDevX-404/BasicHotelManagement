<?php

namespace App\Http\Requests;

use App\Models\Room;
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
            'customer_id' => ['required', 'integer', Rule::exists('customers', 'id')->whereNull('deleted_at')],
            'room_ids' => ['required', 'array', 'min:1'],
            'room_ids.*' => ['required', 'integer', 'exists:rooms,id'],
            'check_in_date' => ['required', 'date'],
            'check_out_date' => ['required', 'date', 'after:check_in_date'],
            'adults' => [
                'required',
                'integer',
                'min:1',
                'max:20',
                function (string $attribute, mixed $value, \Closure $fail): void {
                    $roomIds = array_values(array_unique(array_map('intval', (array) $this->input('room_ids', []))));
                    if ($roomIds === []) {
                        return;
                    }

                    $rooms = Room::with('category')->whereIn('id', $roomIds)->get();
                    if ($rooms->count() !== count($roomIds)) {
                        return;
                    }

                    $capacity = (int) $rooms->sum(fn (Room $room): int => (int) ($room->category?->max_adults ?? 0));
                    if ((int) $value > $capacity) {
                        $fail("Selected rooms accommodate at most {$capacity} adults.");
                    }
                },
            ],
            'children' => [
                'nullable',
                'integer',
                'min:0',
                'max:20',
                function (string $attribute, mixed $value, \Closure $fail): void {
                    $roomIds = array_values(array_unique(array_map('intval', (array) $this->input('room_ids', []))));
                    if ($roomIds === []) {
                        return;
                    }

                    $rooms = Room::with('category')->whereIn('id', $roomIds)->get();
                    if ($rooms->count() !== count($roomIds)) {
                        return;
                    }

                    $capacity = (int) $rooms->sum(fn (Room $room): int => (int) ($room->category?->max_children ?? 0));
                    if ((int) $value > $capacity) {
                        $fail("Selected rooms accommodate at most {$capacity} children.");
                    }
                },
            ],
            'discount_amount' => ['nullable', 'numeric', 'min:0'],
            'gst_type' => ['required', 'in:intra_state,inter_state,none'],
            'status' => ['nullable', 'in:pending,confirmed'],
            'advance_amount' => ['nullable', 'numeric', 'min:0'],
            'payment_method_id' => [
                'nullable',
                Rule::requiredIf(fn () => (float) $this->input('advance_amount', 0) > 0),
                'integer',
                Rule::exists('payment_methods', 'id')->where('is_active', true),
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
