<?php

namespace App\Modules\Cart\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class AddCartItemRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'product_id' => ['required', 'integer', 'exists:products,id'],
            'qty' => ['required', 'integer', 'min:1'],
            'pharmacy_inventory_batch_id' => ['sometimes', 'nullable', 'integer', 'exists:pharmacy_inventory_batches,id'],
            'pharmacy_id' => ['sometimes', 'nullable', 'integer', 'exists:pharmacies,id'],
        ];
    }
}
