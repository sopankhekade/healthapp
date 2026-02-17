<?php

namespace App\Modules\Orders\Http\Requests;

use App\Modules\Orders\OrderState;
use Illuminate\Foundation\Http\FormRequest;

class OrderTransitionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'to_status' => ['required', 'string', 'in:' . implode(',', OrderState::ALL)],
            'notes' => ['sometimes', 'nullable', 'string', 'max:500'],
        ];
    }
}
