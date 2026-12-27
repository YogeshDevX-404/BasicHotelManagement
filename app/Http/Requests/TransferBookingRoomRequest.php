<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class TransferBookingRoomRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'from_room_id' => ['required', 'integer', 'exists:rooms,id'],
            'to_room_id' => ['required', 'integer', 'exists:rooms,id', 'different:from_room_id'],
            'reason' => ['required', 'string', 'max:500'],
            'mark_source_maintenance' => ['nullable', 'boolean'],
        ];
    }
}
