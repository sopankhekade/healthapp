<?php

namespace App\Modules\Catalog\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ProductIndexRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        if ($this->has('brand_id') && ! is_array($this->brand_id)) {
            $this->merge(['brand_id' => array_filter([$this->brand_id])]);
        }
        if ($this->has('category_id') && ! is_array($this->category_id)) {
            $this->merge(['category_id' => array_filter([$this->category_id])]);
        }
    }

    public function rules(): array
    {
        return [
            'q' => ['sometimes', 'string', 'max:200'],
            'brand_id' => ['sometimes', 'array'],
            'brand_id.*' => ['integer', 'exists:brands,id'],
            'category_id' => ['sometimes', 'array'],
            'category_id.*' => ['integer', 'exists:categories,id'],
            'price_min' => ['sometimes', 'numeric', 'min:0'],
            'price_max' => ['sometimes', 'numeric', 'min:0', 'gte:price_min'],
            'prescription_required' => ['sometimes', 'boolean'],
            'in_stock' => ['sometimes', 'boolean'],
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:100'],
            'page' => ['sometimes', 'integer', 'min:1'],
        ];
    }

    public function filters(): array
    {
        $data = $this->only([
            'q', 'brand_id', 'category_id', 'price_min', 'price_max',
            'prescription_required', 'in_stock',
        ]);
        if (isset($data['brand_id']) && ! is_array($data['brand_id'])) {
            $data['brand_id'] = [$data['brand_id']];
        }
        if (isset($data['category_id']) && ! is_array($data['category_id'])) {
            $data['category_id'] = [$data['category_id']];
        }
        return array_filter($data, fn ($v) => $v !== null && $v !== '');
    }
}
