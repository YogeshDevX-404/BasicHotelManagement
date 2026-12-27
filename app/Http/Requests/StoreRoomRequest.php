<?php

namespace App\Http\Requests;

use App\Models\Room;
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
        $room = $this->route('room');
        $roomId = $room?->id;
        $attachedInactiveAmenityIds = $room instanceof Room
            ? $room->amenities()
                ->where('room_amenities.is_active', false)
                ->pluck('room_amenities.id')
                ->map(fn ($id) => (int) $id)
                ->all()
            : [];

        $currentCategory = $room instanceof Room ? $room->category : null;
        $currentInactiveCategoryId = $currentCategory
            && ! $currentCategory->is_active
            && ! $currentCategory->trashed()
                ? (int) $currentCategory->id
                : null;
        $preserveInactiveCategory = $currentInactiveCategoryId !== null && ! $this->filled('room_category_id');

        $categoryRule = Rule::exists('room_categories', 'id')->whereNull('deleted_at');

        if ($currentInactiveCategoryId !== null) {
            $categoryRule->where(function ($query) use ($currentInactiveCategoryId) {
                $query->where('is_active', true)->orWhere('id', $currentInactiveCategoryId);
            });
        } else {
            $categoryRule->where('is_active', true);
        }

        return [
            'room_category_id' => $preserveInactiveCategory
                ? ['nullable', 'integer', $categoryRule]
                : ['required', 'integer', $categoryRule],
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
            'amenities.*' => [
                'integer',
                Rule::exists('room_amenities', 'id')->where(function ($query) use ($attachedInactiveAmenityIds) {
                    $query->where('is_active', true);

                    if ($attachedInactiveAmenityIds !== []) {
                        $query->orWhereIn('id', $attachedInactiveAmenityIds);
                    }
                }),
            ],
            'remove_inactive_amenities' => ['nullable', 'array'],
            'remove_inactive_amenities.*' => ['integer'],
            'image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'is_active' => ['nullable', 'boolean'],
        ];
    }
}
