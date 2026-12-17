<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreRoomRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $roomId = $this->route('room')?->id;

        return [
            'room_category_id' => ['required', 'integer', 'exists:room_categories,id'],
            'room_number' => [
                'required',
                'string',
                'max:30',
                Rule::unique('rooms', 'room_number')->ignore($roomId),
            ],
            'floor' => ['nullable', 'string', 'max:30'],
            'room_type' => ['required', 'string', 'max:60'],
            'price_per_night' => ['required', 'numeric', 'min:0'],
            'status' => ['required', 'in:available,occupied,reserved,cleaning,maintenance'],
            'description' => ['nullable', 'string', 'max:2000'],
            'amenities' => ['nullable', 'array'],
            'amenities.*' => ['integer', 'exists:room_amenities,id'],
            'image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'is_active' => ['nullable', 'boolean'],
        ];
    }
}
