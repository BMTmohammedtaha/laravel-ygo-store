<?php

namespace App\Http\Requests\Admin;

use App\Models\Product;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class UpdateProductRequest extends StoreProductRequest
{
    protected function prepareForValidation(): void
    {
        parent::prepareForValidation();
    }

    /** @return array<string, array<int, mixed>> */
    public function rules(): array
    {
        $rules = parent::rules();
        $product = $this->route('product');
        $productId = $product instanceof Product ? $product->id : null;
        $rules['type'] = ['required', Rule::in([$product instanceof Product ? $product->type->value : ''])];
        $rules['slug'] = ['nullable', 'string', 'max:255', Rule::unique('products', 'slug')->ignore($productId)];
        $rules['sku'] = ['required', 'string', 'max:64', Rule::unique('products', 'sku')->ignore($productId)];
        unset($rules['initial_stock']);

        return $rules;
    }

    public function withValidator(Validator $validator): void
    {
        parent::withValidator($validator);
    }
}
